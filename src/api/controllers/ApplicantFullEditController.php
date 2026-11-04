<?php
declare(strict_types=1);

/**
 * M12 extension: complete submitted-application editing within the existing
 * 24-hour admission policy. The child profile remains a distinct global entity.
 *
 * !! Authorization and CSRF are checked through the EXISTING M12 middleware.
 * !! Every field, institution and category is independently validated server-side.
 * !! File replacements are non-destructive: prior files stay on disk for recovery.
 * !! Historical-version policy still needs approval from the database team.
 */
final class ApplicantFullEditController
{
    private const MAX_UPLOAD_BYTES = 5242880;
    private const MIME_EXTENSION = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    private static function applicantId(): ?int
    {
        $claims = AuthMiddleware::requireRole('applicant');
        return $claims === null ? null : (int) $claims['sub'];
    }

    private static function requestId(bool $post): ?int
    {
        $value = $post ? ($_POST['application_id'] ?? null) : ($_GET['application_id'] ?? null);
        $result = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($result === false || $result === null) {
            Response::json(422, false, null, 'A valid application ID is required.');
            return null;
        }
        return (int) $result;
    }

    /**
     * !! Do not use an Applicant-supplied child ID to authorize an application.
     * First confirm the existing application's child is linked to that Applicant.
     * MySQL/MariaDB `FOR UPDATE` serializes concurrent edits of the same record.
     */
    private static function owned(PDO $pdo, int $id, int $applicantId, bool $lock): ?array
    {
        $sql = <<<'SQL'
SELECT a.application_id, a.child_id, a.submitted_at,
       a.enrolled_institution_id, a.is_marked_fraud,
       c.first_name, c.last_name, c.dob,
       ar.admission_round_id, ar.application_template_id,
       ar.max_school_preferences, ar.is_admission_round_complete,
       ar.applications_open_date, ar.applications_close_date,
       at.title AS round_name,
       DATE_ADD(a.submitted_at, INTERVAL 24 HOUR) AS editable_until,
       (NOW() >= a.submitted_at AND NOW() <= DATE_ADD(a.submitted_at, INTERVAL 24 HOUR)) AS within_edit_window,
       (CURRENT_DATE BETWEEN ar.applications_open_date AND ar.applications_close_date) AS round_open,
       EXISTS (SELECT 1 FROM enrollment e WHERE e.application_id = a.application_id) AS has_enrollment,
       EXISTS (SELECT 1 FROM enlisted_applications ea WHERE ea.application_id = a.application_id) AS has_list_entry,
       EXISTS (SELECT 1 FROM application_board_allocation ba WHERE ba.application_id = a.application_id) AS has_board_allocation,
       EXISTS (SELECT 1 FROM session_verifies_field sv WHERE sv.application_id = a.application_id) AS has_verification,
       EXISTS (SELECT 1 FROM response r WHERE r.application_id = a.application_id AND r.final_verification IS NOT NULL) AS has_final_verification,
       EXISTS (SELECT 1 FROM application_category acat WHERE acat.application_id = a.application_id AND acat.score IS NOT NULL) AS has_category_scores,
       EXISTS (SELECT 1 FROM institution_preference ip WHERE ip.application_id = a.application_id
                AND (ip.score IS NOT NULL OR (ip.status IS NOT NULL AND ip.status NOT IN ('pending', '')))) AS has_preference_decisions
FROM application a
INNER JOIN child c ON c.id = a.child_id
INNER JOIN applicant_child ac ON ac.child_id = c.id
INNER JOIN admission_round ar ON ar.admission_round_id = a.admission_round_id
INNER JOIN application_template at ON at.id = ar.application_template_id
WHERE a.application_id = :application_id
  AND ac.applicant_id = :applicant_id
  AND a.is_deleted = 0 AND c.is_deleted = 0
  AND ar.is_deleted = 0 AND at.is_deleted = 0
LIMIT 1
SQL;
        if ($lock) $sql .= ' FOR UPDATE';
        $statement = $pdo->prepare($sql);
        $statement->execute(['application_id' => $id, 'applicant_id' => $applicantId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    private static function permission(array $row): array
    {
        $reason = null;
        if ($row['submitted_at'] === null) {
            $reason = 'This application has not been submitted.';
        } elseif ((int) $row['within_edit_window'] !== 1) {
            $reason = 'The 24-hour editing window has expired.';
        } elseif ((int) $row['round_open'] !== 1 || (int) $row['is_admission_round_complete'] === 1) {
            $reason = 'The admission round is closed.';
        } elseif ($row['enrolled_institution_id'] !== null || (int) $row['has_enrollment'] === 1) {
            $reason = 'An enrollment has already been recorded.';
        } elseif ((int) $row['is_marked_fraud'] === 1) {
            $reason = 'This application has a recorded integrity restriction.';
        } else {
            foreach (['has_list_entry', 'has_board_allocation', 'has_verification',
                      'has_final_verification', 'has_category_scores', 'has_preference_decisions'] as $field) {
                if ((int) $row[$field] !== 0) {
                    $reason = 'This application has already entered official assessment or results processing.';
                    break;
                }
            }
        }
        return [
            'can_edit_full' => $reason === null,
            'reason' => $reason,
            'editable_until' => $row['editable_until'],
        ];
    }

    private static function dataFields(PDO $pdo, int $templateId): array
    {
        $stmt = $pdo->prepare(<<<'SQL'
SELECT f.field_id, f.label, f.description, f.field_order, df.data_type,
       MAX(frm.is_required) AS is_required
FROM form frm
INNER JOIN form_field ff ON ff.form_id = frm.form_id
INNER JOIN field f ON f.field_id = ff.field_id
INNER JOIN data_field df ON df.field_id = f.field_id
WHERE frm.application_template_id = :template_id
  AND frm.is_deleted = 0 AND f.is_deleted = 0 AND f.field_type = 'data'
GROUP BY f.field_id, f.label, f.description, f.field_order, df.data_type
ORDER BY f.field_order ASC, f.field_id ASC
SQL);
        $stmt->execute(['template_id' => $templateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function documentFields(PDO $pdo, int $templateId): array
    {
        $stmt = $pdo->prepare(<<<'SQL'
SELECT f.field_id, f.label, df.document_type, MAX(frm.is_required) AS is_required
FROM form frm
INNER JOIN form_field ff ON ff.form_id = frm.form_id
INNER JOIN field f ON f.field_id = ff.field_id
INNER JOIN document_field df ON df.field_id = f.field_id
WHERE frm.application_template_id = :template_id
  AND frm.is_deleted = 0 AND f.is_deleted = 0 AND f.field_type = 'document'
GROUP BY f.field_id, f.label, df.document_type
ORDER BY f.field_id
SQL);
        $stmt->execute(['template_id' => $templateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function schoolChoices(PDO $pdo, int $roundId): array
    {
        $stmt = $pdo->prepare(<<<'SQL'
SELECT DISTINCT i.institution_id AS id, i.name, i.address
FROM institution i
INNER JOIN institution_admission_round iar ON iar.institution_id = i.institution_id
WHERE iar.admission_round_id = :round_id
  AND iar.is_deleted = 0 AND i.is_deleted = 0
ORDER BY i.name
SQL);
        $stmt->execute(['round_id' => $roundId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function categoryChoices(PDO $pdo, int $templateId): array
    {
        $stmt = $pdo->prepare(<<<'SQL'
SELECT DISTINCT cat.id, cat.name, cat.description
FROM category cat
INNER JOIN form frm ON frm.form_id = cat.form_id
WHERE frm.application_template_id = :template_id
  AND cat.is_deleted = 0 AND frm.is_deleted = 0
ORDER BY cat.id
SQL);
        $stmt->execute(['template_id' => $templateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function selected(PDO $pdo, int $id): array
    {
        $p = $pdo->prepare('SELECT institution_id FROM institution_preference WHERE application_id = :id ORDER BY preference_number ASC, institution_id ASC');
        $p->execute(['id' => $id]);
        $c = $pdo->prepare('SELECT category_id FROM application_category WHERE application_id = :id ORDER BY category_id ASC');
        $c->execute(['id' => $id]);
        $d = $pdo->prepare('SELECT field_id, value FROM data_response WHERE application_id = :id');
        $d->execute(['id' => $id]);
        $documents = $pdo->prepare('SELECT field_id, mime_type, uploaded_at FROM document_response WHERE application_id = :id AND file_path IS NOT NULL AND file_path <> \'\'');
        $documents->execute(['id' => $id]);
        $values = [];
        foreach ($d->fetchAll(PDO::FETCH_ASSOC) as $field) $values[(int) $field['field_id']] = (string) ($field['value'] ?? '');
        $files = [];
        foreach ($documents->fetchAll(PDO::FETCH_ASSOC) as $field) {
            $files[(int) $field['field_id']] = [
                'has_file' => true,
                'mime_type' => $field['mime_type'],
                'uploaded_at' => $field['uploaded_at'],
            ];
        }
        return [
            'preferences' => array_map('intval', $p->fetchAll(PDO::FETCH_COLUMN)),
            'categories' => array_map('intval', $c->fetchAll(PDO::FETCH_COLUMN)),
            'details' => $values,
            'documents' => $files,
        ];
    }

    public function show(): void
    {
        $applicantId = self::applicantId();
        if ($applicantId === null) return;
        $id = self::requestId(false);
        if ($id === null) return;
        try {
            $pdo = Database::connect();
            $row = self::owned($pdo, $id, $applicantId, false);
            if ($row === null) {
                Response::json(404, false, null, 'Application not found or access denied.');
                return;
            }
            $permission = self::permission($row);
            $roundId = (int) $row['admission_round_id'];
            $templateId = (int) $row['application_template_id'];
            Response::json(200, true, [
                'application_id' => $id,
                'round_name' => $row['round_name'],
                'child_name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'child_dob' => $row['dob'],
                'max_school_preferences' => (int) $row['max_school_preferences'],
                'permissions' => $permission,
                'schools' => self::schoolChoices($pdo, $roundId),
                'categories' => self::categoryChoices($pdo, $templateId),
                'data_fields' => self::dataFields($pdo, $templateId),
                'document_fields' => self::documentFields($pdo, $templateId),
                'selected' => self::selected($pdo, $id),
            ], 'Application edit data retrieved.');
        } catch (PDOException $exception) {
            error_log('Full applicant edit metadata error: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load application edit data.');
        }
    }

    /** @return list<int> */
    private static function ids(mixed $raw, string $label): array
    {
        if (!is_array($raw) || !array_is_list($raw) || count($raw) === 0 || count($raw) > 100) {
            throw new InvalidArgumentException('Please select valid ' . $label . '.');
        }
        $ids = [];
        foreach ($raw as $item) {
            if (!is_int($item) && !(is_string($item) && preg_match('/^[1-9][0-9]*$/D', $item))) {
                throw new InvalidArgumentException('Invalid ' . $label . ' selection.');
            }
            $id = filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || in_array((int) $id, $ids, true)) {
                throw new InvalidArgumentException('Duplicate or invalid ' . $label . ' selection.');
            }
            $ids[] = (int) $id;
        }
        return $ids;
    }

    /** @return array<string,string> */
    private static function inputAnswers(mixed $raw): array
    {
        if (!is_array($raw) || count($raw) > 200) {
            throw new InvalidArgumentException('Invalid application answers.');
        }
        $clean = [];
        foreach ($raw as $fieldId => $value) {
            if (!preg_match('/^[1-9][0-9]*$/D', (string) $fieldId) || !is_string($value) || strlen($value) > 500) {
                throw new InvalidArgumentException('Invalid application answer field.');
            }
            $clean[(string) $fieldId] = trim($value);
        }
        return $clean;
    }

    /** @return array<int,array<string,mixed>> */
    private static function validateUploads(array $allowedDocuments): array
    {
        $uploads = [];
        foreach ($_FILES as $key => $file) {
            if (!preg_match('/^document_([1-9][0-9]*)$/D', (string) $key, $parts)) {
                throw new InvalidArgumentException('Unknown document input.');
            }
            $fieldId = (int) $parts[1];
            if (!isset($allowedDocuments[$fieldId]) || !is_array($file) || is_array($file['tmp_name'] ?? null)) {
                throw new InvalidArgumentException('Invalid document field.');
            }
            $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            if ($error !== UPLOAD_ERR_OK) throw new InvalidArgumentException('A document upload failed.');
            $tmp = (string) ($file['tmp_name'] ?? '');
            $size = (int) ($file['size'] ?? 0);
            if ($tmp === '' || $size <= 0 || $size > self::MAX_UPLOAD_BYTES || !is_uploaded_file($tmp)) {
                throw new InvalidArgumentException('Document is invalid or exceeds the 5 MB limit.');
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            if (!is_string($mime) || !isset(self::MIME_EXTENSION[$mime])) {
                throw new InvalidArgumentException('Only PDF, JPG and PNG documents are supported.');
            }
            $ext = self::MIME_EXTENSION[$mime];
            $allowed = strtolower((string) ($allowedDocuments[$fieldId]['document_type'] ?? ''));
            $allowed = array_map(static fn(string $e): string => ltrim(trim($e), '.'), explode(',', $allowed));
            if (count(array_filter($allowed)) > 0 && !in_array($ext, $allowed, true) && !($ext === 'jpg' && in_array('jpeg', $allowed, true))) {
                throw new InvalidArgumentException('Document format is not accepted for this field.');
            }
            $uploads[$fieldId] = ['tmp' => $tmp, 'mime' => $mime, 'ext' => $ext];
        }
        return $uploads;
    }

    public function save(): void
    {
        $applicantId = self::applicantId();
        if ($applicantId === null) return;
        $id = self::requestId(true);
        if ($id === null) return;

        $preferences = json_decode((string) ($_POST['preferences'] ?? ''), true);
        $categories = json_decode((string) ($_POST['categories'] ?? ''), true);
        $details = json_decode((string) ($_POST['details'] ?? ''), true);

        try {
            $preferences = self::ids($preferences, 'school preferences');
            $categories = self::ids($categories, 'admission categories');
            $details = self::inputAnswers($details);
        } catch (InvalidArgumentException $exception) {
            Response::json(422, false, null, $exception->getMessage());
            return;
        }

        $pdo = Database::connect();
        $movedFiles = [];
        try {
            $pdo->beginTransaction();
            $row = self::owned($pdo, $id, $applicantId, true);
            if ($row === null) throw new RuntimeException('Application not found or access denied.', 404);
            $permission = self::permission($row);
            if (!$permission['can_edit_full']) throw new DomainException($permission['reason'] ?? 'Application editing is unavailable.', 409);

            $max = (int) $row['max_school_preferences'];
            if ($max < 1 || count($preferences) > $max) throw new InvalidArgumentException('Too many school preferences.');
            $schools = array_fill_keys(array_map(static fn(array $s): int => (int) $s['id'], self::schoolChoices($pdo, (int) $row['admission_round_id'])), true);
            foreach ($preferences as $schoolId) {
                if (!isset($schools[$schoolId])) throw new InvalidArgumentException('A selected school is not participating in this round.');
            }
            $validCategories = array_fill_keys(array_map(static fn(array $c): int => (int) $c['id'], self::categoryChoices($pdo, (int) $row['application_template_id'])), true);
            foreach ($categories as $categoryId) {
                if (!isset($validCategories[$categoryId])) throw new InvalidArgumentException('Invalid admission category for this round.');
            }
            $validData = [];
            foreach (self::dataFields($pdo, (int) $row['application_template_id']) as $field) $validData[(int) $field['field_id']] = $field;
            foreach ($details as $fieldId => $value) {
                $fieldId = (int) $fieldId;
                if (!isset($validData[$fieldId])) throw new InvalidArgumentException('Invalid application answer field.');
                $type = strtolower((string) $validData[$fieldId]['data_type']);
                if ($value !== '' && $type === 'number' && !is_numeric($value)) throw new InvalidArgumentException('Invalid numeric application answer.');
                if ($value !== '' && $type === 'date') {
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Invalid date answer.');
                }
            }
            foreach ($validData as $fieldId => $field) {
                if ((int) $field['is_required'] === 1 && trim($details[(string) $fieldId] ?? '') === '') {
                    throw new InvalidArgumentException('Complete the required answer: ' . $field['label']);
                }
            }
            $validDocs = [];
            foreach (self::documentFields($pdo, (int) $row['application_template_id']) as $field) $validDocs[(int) $field['field_id']] = $field;
            $uploads = self::validateUploads($validDocs);
            $current = self::selected($pdo, $id);
            foreach ($validDocs as $fieldId => $field) {
                if ((int) $field['is_required'] === 1 && !isset($uploads[$fieldId]) && !isset($current['documents'][$fieldId])) {
                    throw new InvalidArgumentException('Required document missing: ' . $field['label']);
                }
            }

            // Editing is authorized and validated. Keep all relational replacements
            // in the transaction; any thrown error rolls them back together.
            $pdo->prepare('DELETE FROM institution_preference WHERE application_id = :id')->execute(['id' => $id]);
            $schoolInsert = $pdo->prepare('INSERT INTO institution_preference (application_id, institution_id, preference_number, status) VALUES (:id, :school, :priority, \'pending\')');
            foreach ($preferences as $index => $schoolId) $schoolInsert->execute(['id' => $id, 'school' => $schoolId, 'priority' => $index + 1]);

            $pdo->prepare('DELETE FROM application_category WHERE application_id = :id')->execute(['id' => $id]);
            $categoryInsert = $pdo->prepare('INSERT INTO application_category (application_id, category_id) VALUES (:id, :category)');
            foreach ($categories as $categoryId) $categoryInsert->execute(['id' => $id, 'category' => $categoryId]);

            $response = $pdo->prepare('INSERT INTO response (application_id, field_id) VALUES (:id, :field) ON DUPLICATE KEY UPDATE field_id = field_id');
            $answer = $pdo->prepare('INSERT INTO data_response (application_id, field_id, value) VALUES (:id, :field, :value) ON DUPLICATE KEY UPDATE value = :new_value');
            foreach ($details as $fieldId => $value) {
                $fieldId = (int) $fieldId;
                $response->execute(['id' => $id, 'field' => $fieldId]);
                $answer->execute(['id' => $id, 'field' => $fieldId, 'value' => $value, 'new_value' => $value]);
            }

            // !! Use the same project storage root and /uploads/... DB path
            // convention as existing submitApplication() and viewDocument().
            $projectRoot = dirname(__DIR__, 2);
            $dir = $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'applications' . DIRECTORY_SEPARATOR . $id;
            if ($uploads && !is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new RuntimeException('Failed to create document storage.');
            }
            $document = $pdo->prepare('INSERT INTO document_response (application_id, field_id, file_path, mime_type, uploaded_at) VALUES (:id, :field, :path, :mime, NOW()) ON DUPLICATE KEY UPDATE file_path = :new_path, mime_type = :new_mime, uploaded_at = NOW()');
            foreach ($uploads as $fieldId => $upload) {
                $name = sprintf('field_%d_%s.%s', $fieldId, bin2hex(random_bytes(16)), $upload['ext']);
                $absolute = $dir . DIRECTORY_SEPARATOR . $name;
                if (!move_uploaded_file($upload['tmp'], $absolute)) throw new RuntimeException('Unable to store uploaded document.');
                $movedFiles[] = $absolute;
                $dbPath = sprintf('/uploads/applications/%d/%s', $id, $name);
                $response->execute(['id' => $id, 'field' => $fieldId]);
                $document->execute(['id' => $id, 'field' => $fieldId, 'path' => $dbPath, 'mime' => $upload['mime'], 'new_path' => $dbPath, 'new_mime' => $upload['mime']]);
            }

            $pdo->prepare('UPDATE application SET updated_at = NOW() WHERE application_id = :id')->execute(['id' => $id]);
            $pdo->commit();
            Response::json(200, true, ['application_id' => $id], 'Application updated successfully.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach ($movedFiles as $filePath) {
                if (is_file($filePath)) @unlink($filePath);
            }
            if ($exception instanceof DomainException) {
                Response::json(409, false, null, $exception->getMessage());
            } elseif ($exception instanceof InvalidArgumentException) {
                Response::json(422, false, null, $exception->getMessage());
            } elseif ($exception->getCode() === 404 && $exception instanceof RuntimeException) {
                Response::json(404, false, null, 'Application not found or access denied.');
            } else {
                error_log('SAMS full application edit failed: ' . $exception->getMessage());
                Response::json(500, false, null, 'Unable to update application.');
            }
        }
    }
}
