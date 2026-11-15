<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

/**
 * Application creation only. Shared Router/Auth/Database remain unchanged.
 * All submission SQL is intentionally contained in this PDO model.
 */
final class ApplicantSubmissionError extends RuntimeException
{
    public function __construct(int $httpStatus, string $message)
    {
        parent::__construct($message, $httpStatus);
    }
}

final class ApplicantApplicationSubmission
{
    /**
     * Called inside a transaction. Serializes requests for the same child,
     * including submissions by two different guardians of that child.
     */
    private static function lockedEligibility(PDO $pdo, int $applicantId, int $roundId, int $childId): array
    {
        $roundQuery = $pdo->prepare(
            'SELECT ar.admission_round_id, ar.application_template_id, ar.max_school_preferences,
                    ar.cutoff_dob_lower, ar.cutoff_dob_upper,
                    ar.is_admission_round_complete,
                    CASE WHEN CURRENT_DATE BETWEEN ar.applications_open_date AND ar.applications_close_date
                         THEN 1 ELSE 0 END AS submission_open
             FROM admission_round ar
             INNER JOIN application_template t ON t.id = ar.application_template_id
             WHERE ar.admission_round_id = :round_id AND ar.is_deleted = FALSE AND t.is_deleted = FALSE
             LIMIT 1'
        );
        $roundQuery->execute(['round_id' => $roundId]);
        $round = $roundQuery->fetch(PDO::FETCH_ASSOC);
        if (!$round || (int)$round['is_admission_round_complete'] === 1
            || (int)$round['submission_open'] !== 1) {
            throw new ApplicantSubmissionError(422, 'Applications are not currently open for this admission round.');
        }
        $childQuery = $pdo->prepare(
            'SELECT c.id, c.dob, ac.applicant_id
             FROM child c
             INNER JOIN applicant_child ac ON ac.child_id = c.id AND ac.applicant_id = :applicant_id
             WHERE c.id = :child_id AND c.is_deleted = FALSE FOR UPDATE'
        );
        $childQuery->execute(['applicant_id' => $applicantId, 'child_id' => $childId]);
        $child = $childQuery->fetch(PDO::FETCH_ASSOC);
        if (!$child) {
            throw new ApplicantSubmissionError(403, 'This child is not linked to your Applicant account.');
        }
        if (($round['cutoff_dob_lower'] && $child['dob'] < $round['cutoff_dob_lower'])
            || ($round['cutoff_dob_upper'] && $child['dob'] > $round['cutoff_dob_upper'])) {
            throw new ApplicantSubmissionError(422, 'This child is outside the date-of-birth limits for the round.');
        }
        $duplicate = $pdo->prepare(
            'SELECT application_id FROM application
             WHERE child_id = :child_id AND admission_round_id = :round_id
               AND is_deleted = FALSE LIMIT 1'
        );
        $duplicate->execute(['child_id' => $childId, 'round_id' => $roundId]);
        if ($duplicate->fetchColumn()) {
            throw new ApplicantSubmissionError(409, 'An active application already exists for this child and round.');
        }
        return $round;
    }

    /** Validate selected schools, categories, form answers and perform an atomic submission. */
    public static function submit(
        int $applicantId, int $roundId, int $childId,
        array $preferences, array $categories, array $details, array $files
    ): int {
        $pdo = Database::connect();
        $moved = [];
        $pdo->beginTransaction();
        try {
            $round = self::lockedEligibility($pdo, $applicantId, $roundId, $childId);
            if (count($preferences) > (int)$round['max_school_preferences'] || (int)$round['max_school_preferences'] < 1) {
                throw new ApplicantSubmissionError(422, 'Too many school preferences for this round.');
            }
            $schools = array_column(self::schoolsForRound($pdo, $roundId), 'id');
            foreach ($preferences as $id) {
                if (!in_array($id, $schools, true)) throw new ApplicantSubmissionError(422, 'A selected school is not participating in the round.');
            }
            $templateId = (int)$round['application_template_id'];
            $validCategories = self::categoriesForTemplate($pdo, $templateId);
            $categoriesById = array_column($validCategories, null, 'id');
            $selectedForms = [];
            foreach ($categories as $id) {
                if (!isset($categoriesById[$id])) throw new ApplicantSubmissionError(422, 'Invalid admission category.');
                $selectedForms[$categoriesById[$id]['form_id']] = true;
            }
            $config = self::fieldsForTemplate($pdo, $templateId);
            $fields = [];
            foreach (array_merge($config['form_fields'], $config['document_fields']) as $field) {
                $activeForms = array_filter($field['forms'], static fn($form) => $form['is_common'] || isset($selectedForms[$form['id']]));
                if (!$activeForms) continue;
                $field['required'] = count(array_filter($activeForms, static fn($form) => $form['is_required'])) > 0;
                $fields[$field['id']] = $field;
            }
            foreach ($details as $id => $value) {
                if (!isset($fields[$id]) || $fields[$id]['type'] !== 'data') {
                    throw new ApplicantSubmissionError(422, 'An application answer does not belong to the selected template.');
                }
                $limit = 500;
                if (preg_match('/(?:^|,)max:(\d+)(?:,|$)/', $fields[$id]['constraints'], $match)) {
                    $limit = min($limit, (int)$match[1]);
                }
                if (strlen($value) > $limit) throw new ApplicantSubmissionError(422, 'An application answer exceeds its allowed length.');
                if ($value !== '' && $fields[$id]['data_type'] === 'email'
                    && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    throw new ApplicantSubmissionError(422, 'An email answer is invalid.');
                }
                if ($value !== '' && $fields[$id]['data_type'] === 'number'
                    && filter_var($value, FILTER_VALIDATE_FLOAT) === false) {
                    throw new ApplicantSubmissionError(422, 'A numeric answer is invalid.');
                }
                if ($value !== '' && $fields[$id]['data_type'] === 'date') {
                    if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value) !== 1) {
                        throw new ApplicantSubmissionError(422, 'An application date is invalid.');
                    }
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    if (!$date || $date->format('Y-m-d') !== $value) {
                        throw new ApplicantSubmissionError(422, 'An application date is invalid.');
                    }
                }
                if ($fields[$id]['data_type'] === 'select' && $value !== ''
                    && $fields[$id]['options'] && !in_array($value, $fields[$id]['options'], true)) {
                    throw new ApplicantSubmissionError(422, 'An application choice is not valid.');
                }
            }
            foreach ($fields as $id => $field) {
                if ($field['type'] === 'data' && $field['required'] && trim($details[$id] ?? '') === '') {
                    throw new ApplicantSubmissionError(422, 'Required answer missing: ' . $field['label']);
                }
            }
            $uploads = self::validateUploads($files, $fields);

            $insert = $pdo->prepare(
                'INSERT INTO application (child_id, admission_round_id, is_marked_fraud,
                  is_deleted, created_at, submitted_at, updated_at)
                 VALUES (:child_id, :round_id, FALSE, FALSE, NOW(), NOW(), NOW())'
            );
            $insert->execute(['child_id' => $childId, 'round_id' => $roundId]);
            $applicationId = (int)$pdo->lastInsertId();

            $pref = $pdo->prepare(
                'INSERT INTO institution_preference
                  (application_id, institution_id, preference_number, status)
                 VALUES (:application_id, :institution_id, :position, \'pending\')'
            );
            foreach ($preferences as $index => $schoolId) {
                $pref->execute(['application_id' => $applicationId, 'institution_id' => $schoolId, 'position' => $index + 1]);
            }
            $cat = $pdo->prepare('INSERT INTO application_category (application_id, category_id) VALUES (:app_id, :category_id)');
            foreach ($categories as $id) $cat->execute(['app_id' => $applicationId, 'category_id' => $id]);

            $response = $pdo->prepare('INSERT INTO response (application_id, field_id) VALUES (:app_id, :field_id)');
            $valueInsert = $pdo->prepare('INSERT INTO data_response (application_id, field_id, value) VALUES (:app_id, :field_id, :value)');
            foreach ($details as $id => $value) {
                if ($value === '') continue;
                $response->execute(['app_id' => $applicationId, 'field_id' => $id]);
                $valueInsert->execute(['app_id' => $applicationId, 'field_id' => $id, 'value' => $value]);
            }
            self::storeUploads($pdo, $applicationId, $uploads, $response, $moved);
            $pdo->commit();
            return $applicationId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach ($moved as $file) if (is_file($file)) @unlink($file);
            throw $exception;
        }
    }

    /** Validate a document upload against its selected, active template field. */
    private static function validateUploads(array $files, array $fields): array
    {
        $mimeExtensions = [
            'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png',
        ];
        $uploads = [];
        foreach ($files as $key => $file) {
            if (!preg_match('/^document_([1-9][0-9]*)$/D', (string)$key, $match)) {
                throw new ApplicantSubmissionError(422, 'Unexpected document field.');
            }
            $id = (int)$match[1];
            if (!isset($fields[$id]) || $fields[$id]['type'] !== 'document' || !is_array($file)) {
                throw new ApplicantSubmissionError(422, 'Document field is not part of your selected application form.');
            }
            $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
                || !is_int($file['size'] ?? null)
                || $file['size'] < 1 || $file['size'] > 5 * 1024 * 1024
                || !is_uploaded_file($file['tmp_name'])) {
                throw new ApplicantSubmissionError(422, 'Document upload failed or exceeds the 5 MB limit.');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $extension = $mimeExtensions[$mime] ?? null;
            if (!$extension || !in_array($extension, $fields[$id]['allowed_extensions'], true)) {
                throw new ApplicantSubmissionError(422, 'Upload a permitted PDF, JPEG or PNG document.');
            }
            $uploads[$id] = ['tmp' => $file['tmp_name'], 'mime' => $mime, 'extension' => $extension];
        }
        foreach ($fields as $id => $field) {
            if ($field['type'] === 'document' && $field['required'] && !isset($uploads[$id])) {
                throw new ApplicantSubmissionError(422, 'Required document missing: ' . $field['label']);
            }
        }
        return $uploads;
    }

    /** Files are private (outside src/public). Database paths match the authenticated viewer. */
    private static function storeUploads(PDO $pdo, int $applicationId, array $uploads, PDOStatement $response, array &$moved): void
    {
        if (!$uploads) return;
        $root = dirname(__DIR__, 2) . '/uploads/applications/' . $applicationId;
        if (!is_dir($root) && !mkdir($root, 0750, true) && !is_dir($root)) {
            throw new RuntimeException('Private application upload folder is unavailable.');
        }
        $document = $pdo->prepare(
            'INSERT INTO document_response (application_id, field_id, file_path, mime_type, uploaded_at)
             VALUES (:app_id, :field_id, :file_path, :mime, NOW())'
        );
        foreach ($uploads as $fieldId => $upload) {
            $filename = 'field_' . $fieldId . '_' . bin2hex(random_bytes(16)) . '.' . $upload['extension'];
            $target = $root . '/' . $filename;
            if (!move_uploaded_file($upload['tmp'], $target)) {
                throw new RuntimeException('Unable to store uploaded document.');
            }
            $moved[] = $target; // Transaction rollback also removes any files already moved.
            $response->execute(['app_id' => $applicationId, 'field_id' => $fieldId]);
            $document->execute([
                'app_id' => $applicationId, 'field_id' => $fieldId,
                'file_path' => 'uploads/applications/' . $applicationId . '/' . $filename,
                'mime' => $upload['mime'],
            ]);
        }
    }

    /** Prefer an open round, then an upcoming one, then the most recently closed. */
    private static function currentRound(PDO $pdo): ?array
    {
        $stmt = $pdo->query(
            'SELECT ar.admission_round_id, ar.max_school_preferences,
                    ar.cutoff_dob_lower, ar.cutoff_dob_upper,
                    ar.applications_open_date, ar.applications_close_date,
                    ar.application_template_id, at.title AS name,
                    CASE WHEN CURRENT_DATE BETWEEN ar.applications_open_date AND ar.applications_close_date
                              THEN 1 ELSE 0 END AS submission_open
             FROM admission_round ar
             INNER JOIN application_template at ON at.id = ar.application_template_id
             WHERE ar.is_deleted = FALSE AND at.is_deleted = FALSE
               AND ar.is_admission_round_complete = FALSE
             ORDER BY CASE
                 WHEN CURRENT_DATE BETWEEN ar.applications_open_date AND ar.applications_close_date THEN 0
                 WHEN ar.applications_open_date > CURRENT_DATE THEN 1 ELSE 2 END,
                 CASE WHEN ar.applications_open_date > CURRENT_DATE THEN ar.applications_open_date END ASC,
                 ar.applications_open_date DESC
             LIMIT 1'
        );
        $round = $stmt->fetch(PDO::FETCH_ASSOC);
        return $round ?: null;
    }

    /** Only children linked to the caller; age eligibility is displayed and rechecked on submit. */
    private static function ownedChildren(PDO $pdo, int $applicantId, array $round): array
    {
        $stmt = $pdo->prepare(
            'SELECT c.id, c.first_name, c.last_name, c.dob,
                    CASE WHEN (:lower_dob IS NULL OR c.dob >= :lower_cmp)
                           AND (:upper_dob IS NULL OR c.dob <= :upper_cmp)
                         THEN 1 ELSE 0 END AS eligible
             FROM child c
             INNER JOIN applicant_child ac ON ac.child_id = c.id
             WHERE ac.applicant_id = :applicant_id AND c.is_deleted = FALSE
             ORDER BY c.first_name, c.last_name, c.id'
        );
        $stmt->execute([
            'applicant_id' => $applicantId,
            'lower_dob' => $round['cutoff_dob_lower'], 'lower_cmp' => $round['cutoff_dob_lower'],
            'upper_dob' => $round['cutoff_dob_upper'], 'upper_cmp' => $round['cutoff_dob_upper'],
        ]);
        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $child) {
            $child['id'] = (int)$child['id'];
            $child['eligible'] = (bool)$child['eligible'];
            $result[] = $child;
        }
        return $result;
    }

    /** Only active schools participating in the selected round may be preferred. */
    private static function schoolsForRound(PDO $pdo, int $roundId): array
    {
        $stmt = $pdo->prepare(
            'SELECT DISTINCT i.institution_id AS id, i.name, i.address
             FROM institution i
             INNER JOIN institution_admission_round iar
                ON iar.institution_id = i.institution_id
             WHERE iar.admission_round_id = :round_id
               AND iar.is_deleted = FALSE AND i.is_deleted = FALSE
             ORDER BY i.name, i.institution_id'
        );
        $stmt->execute(['round_id' => $roundId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) $row['id'] = (int)$row['id'];
        unset($row);
        return $rows;
    }

    /** Each selectable category belongs to a non-deleted form in the round's template. */
    private static function categoriesForTemplate(PDO $pdo, int $templateId): array
    {
        $stmt = $pdo->prepare(
            'SELECT c.id, c.name, c.description, c.form_id
             FROM category c
             INNER JOIN form frm ON frm.form_id = c.form_id
             WHERE frm.application_template_id = :template_id
               AND frm.is_deleted = FALSE AND c.is_deleted = FALSE
             ORDER BY c.id'
        );
        $stmt->execute(['template_id' => $templateId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            $row['form_id'] = (int)$row['form_id'];
        }
        unset($row);
        return $rows;
    }

    /** Field configuration carries all associated forms, required flags and select options. */
    private static function fieldsForTemplate(PDO $pdo, int $templateId): array
    {
        $stmt = $pdo->prepare(
            'SELECT f.field_id AS id, f.label, f.field_type, f.description,
                    f.field_order, frm.form_id, frm.is_common, frm.is_required,
                    df.data_type, df.data_constraints, doc.document_type
             FROM form frm
             INNER JOIN form_field ff ON ff.form_id = frm.form_id
             INNER JOIN field f ON f.field_id = ff.field_id
             LEFT JOIN data_field df ON df.field_id = f.field_id AND f.field_type = \'data\'
             LEFT JOIN document_field doc ON doc.field_id = f.field_id AND f.field_type = \'document\'
             WHERE frm.application_template_id = :template_id
               AND frm.is_deleted = FALSE AND f.is_deleted = FALSE
             ORDER BY f.field_order, f.field_id, frm.form_id'
        );
        $stmt->execute(['template_id' => $templateId]);
        $fields = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int)$row['id'];
            if (!isset($fields[$id])) {
                $allowedExtensions = array_values(array_intersect(
                    ['pdf', 'jpg', 'png'],
                    array_map('strtolower', array_map('trim', explode(',', (string)($row['document_type'] ?? ''))))
                ));
                $fields[$id] = [
                    'id' => $id, 'label' => (string)$row['label'],
                    'description' => (string)($row['description'] ?? ''),
                    'type' => (string)$row['field_type'],
                    'data_type' => (string)($row['data_type'] ?? 'text'),
                    'constraints' => (string)($row['data_constraints'] ?? ''),
                    'accepted_types' => implode(',', array_map(static fn($x) => '.' . $x, $allowedExtensions)),
                    'allowed_extensions' => $allowedExtensions,
                    'forms' => [], 'options' => [],
                ];
            }
            $fields[$id]['forms'][] = [
                'id' => (int)$row['form_id'],
                'is_common' => (bool)$row['is_common'],
                'is_required' => (bool)$row['is_required'],
            ];
        }
        $options = $pdo->prepare(
            'SELECT o.field_id, o.text FROM options o
             INNER JOIN field f ON f.field_id = o.field_id
             INNER JOIN form_field ff ON ff.field_id = f.field_id
             INNER JOIN form frm ON frm.form_id = ff.form_id
             WHERE frm.application_template_id = :template_id
               AND frm.is_deleted = FALSE AND f.is_deleted = FALSE
             GROUP BY o.option_id, o.field_id, o.text, o.display_order
             ORDER BY o.field_id, o.display_order, o.option_id'
        );
        $options->execute(['template_id' => $templateId]);
        foreach ($options->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int)$row['field_id'];
            if (isset($fields[$id])) $fields[$id]['options'][] = (string)$row['text'];
        }
        $data = []; $documents = [];
        foreach ($fields as $field) {
            if ($field['type'] === 'data') $data[] = $field;
            if ($field['type'] === 'document') $documents[] = $field;
        }
        return ['form_fields' => $data, 'document_fields' => $documents];
    }

    /** Share validated dynamic field definitions with the edit screen. */
    public static function templateFields(PDO $pdo, int $templateId): array
    {
        return self::fieldsForTemplate($pdo, $templateId);
    }

    /** Read-only creation configuration; submission eligibility remains server-enforced. */
    public static function configurationForApplicant(int $applicantId): ?array
    {
        $pdo = Database::connect();
        $round = self::currentRound($pdo);
        if ($round === null) return null;
        $roundId = (int)$round['admission_round_id'];
        $templateId = (int)$round['application_template_id'];
        return array_merge([
            'round_config' => self::publicRound($round),
            'children' => self::ownedChildren($pdo, $applicantId, $round),
            'schools' => self::schoolsForRound($pdo, $roundId),
            'categories' => self::categoriesForTemplate($pdo, $templateId),
        ], self::fieldsForTemplate($pdo, $templateId));
    }

    private static function publicRound(array $round): array
    {
        return [
            'admission_round_id' => (int)$round['admission_round_id'],
            'name' => (string)$round['name'],
            'max_school_preferences' => (int)$round['max_school_preferences'],
            'cutoff_dob_lower' => $round['cutoff_dob_lower'],
            'cutoff_dob_upper' => $round['cutoff_dob_upper'],
            'applications_open_date' => $round['applications_open_date'],
            'applications_close_date' => $round['applications_close_date'],
            'submission_open' => (bool)$round['submission_open'],
        ];
    }
}
