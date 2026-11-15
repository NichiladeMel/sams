<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/ApplicantApplicationSubmission.php';

/** Full submitted-application editing; keeps SQL outside web and API controllers. */
final class ApplicantApplicationEdit
{
    /** Application edits must be owned through its actual linked child, never a posted child ID. */
    private static function owned(PDO $pdo, int $applicantId, int $applicationId, bool $lock = false): ?array
    {
        $sql = <<<'SQL'
SELECT a.application_id, a.child_id, a.submitted_at, a.updated_at, a.is_marked_fraud,
       a.enrolled_institution_id, ar.admission_round_id, ar.application_template_id,
       ar.max_school_preferences, ar.applications_open_date, ar.applications_close_date,
       ar.is_admission_round_complete, at.title AS round_name,
       c.first_name, c.last_name, c.dob,
       DATE_ADD(a.submitted_at, INTERVAL 24 HOUR) AS editable_until,
       (NOW() >= a.submitted_at AND NOW() < DATE_ADD(a.submitted_at, INTERVAL 24 HOUR)) AS within_edit_window,
       (CURRENT_DATE BETWEEN ar.applications_open_date AND ar.applications_close_date) AS round_open,
       EXISTS(SELECT 1 FROM enrollment e WHERE e.application_id = a.application_id) AS has_enrollment,
       EXISTS(SELECT 1 FROM enlisted_applications ea WHERE ea.application_id = a.application_id) AS has_list_entry,
       EXISTS(SELECT 1 FROM application_board_allocation ba WHERE ba.application_id = a.application_id) AS has_board_allocation,
       EXISTS(SELECT 1 FROM session_verifies_field sv WHERE sv.application_id = a.application_id) AS has_verification,
       EXISTS(SELECT 1 FROM response r WHERE r.application_id = a.application_id AND r.final_verification IS NOT NULL) AS has_final_verification,
       EXISTS(SELECT 1 FROM application_category cat WHERE cat.application_id = a.application_id AND cat.score IS NOT NULL) AS has_category_scores,
       EXISTS(SELECT 1 FROM institution_preference p WHERE p.application_id = a.application_id AND
                (p.score IS NOT NULL OR (p.status IS NOT NULL AND p.status NOT IN ('pending', '')))) AS has_preference_decisions
FROM application a
INNER JOIN child c ON c.id = a.child_id AND c.is_deleted = FALSE
INNER JOIN applicant_child ac ON ac.child_id = c.id AND ac.applicant_id = :applicant_id
INNER JOIN admission_round ar ON ar.admission_round_id = a.admission_round_id AND ar.is_deleted = FALSE
INNER JOIN application_template at ON at.id = ar.application_template_id AND at.is_deleted = FALSE
WHERE a.application_id = :application_id AND a.is_deleted = FALSE
LIMIT 1
SQL;
        if ($lock) $sql .= ' FOR UPDATE';
        $query = $pdo->prepare($sql);
        $query->execute(['applicant_id' => $applicantId, 'application_id' => $applicationId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

/** The server computes permission on every GET and again under row lock on POST. */
private static function permission(array $row): array
{
    $reason = null;
    if (empty($row['submitted_at'])) {
        $reason = 'The application is not submitted.';
    } elseif ((int)$row['within_edit_window'] !== 1) {
        $reason = 'The 24-hour application editing period has expired.';
    } elseif ((int)$row['round_open'] !== 1 || (int)$row['is_admission_round_complete'] === 1) {
        $reason = 'The admission round is closed.';
    } elseif ($row['enrolled_institution_id'] !== null || (int)$row['has_enrollment'] === 1) {
        $reason = 'An enrollment has already been recorded.';
    } elseif ((int)$row['is_marked_fraud'] === 1) {
        $reason = 'An application integrity restriction is active.';
    } else {
        foreach (['has_list_entry', 'has_board_allocation', 'has_verification',
                  'has_final_verification', 'has_category_scores', 'has_preference_decisions'] as $flag) {
            if ((int)$row[$flag] !== 0) {
                $reason = 'The application has entered official assessment or results processing.';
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

/** Participating, active schools only. */
private static function schools(PDO $pdo, int $roundId): array
{
    $query = $pdo->prepare('SELECT DISTINCT i.institution_id AS id, i.name, i.address
        FROM institution i INNER JOIN institution_admission_round iar
            ON iar.institution_id = i.institution_id
        WHERE iar.admission_round_id = :round_id AND iar.is_deleted = FALSE AND i.is_deleted = FALSE
        ORDER BY i.name, i.institution_id');
    $query->execute(['round_id' => $roundId]);
    return array_map(static function (array $row): array {
        $row['id'] = (int)$row['id']; return $row;
    }, $query->fetchAll(PDO::FETCH_ASSOC));
}

/** Categories must belong to the application's original template. */
private static function categories(PDO $pdo, int $templateId): array
{
    $query = $pdo->prepare('SELECT cat.id, cat.name, cat.description, cat.form_id
        FROM category cat INNER JOIN form frm ON frm.form_id = cat.form_id
        WHERE frm.application_template_id = :template_id
          AND frm.is_deleted = FALSE AND cat.is_deleted = FALSE ORDER BY cat.id');
    $query->execute(['template_id' => $templateId]);
    $rows = $query->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        $row['id'] = (int)$row['id'];
        $row['form_id'] = (int)$row['form_id'];
    }
    unset($row);
    return $rows;
}

/** Reuse the creation wizard's form-field and document rules. */
private static function fieldConfiguration(PDO $pdo, int $templateId): array
{
    return ApplicantApplicationSubmission::templateFields($pdo, $templateId);
}

/** Return ordered school preferences, selected categories, recorded answers and file metadata. */
private static function selected(PDO $pdo, int $applicationId): array
{
    $prefs = $pdo->prepare('SELECT institution_id FROM institution_preference WHERE application_id = :id ORDER BY preference_number, institution_id');
    $prefs->execute(['id' => $applicationId]);
    $categories = $pdo->prepare('SELECT category_id FROM application_category WHERE application_id = :id ORDER BY category_id');
    $categories->execute(['id' => $applicationId]);
    $answers = $pdo->prepare('SELECT field_id, value FROM data_response WHERE application_id = :id');
    $answers->execute(['id' => $applicationId]);
    $documents = $pdo->prepare('SELECT field_id, mime_type, uploaded_at FROM document_response
        WHERE application_id = :id AND file_path IS NOT NULL AND LENGTH(file_path) > 0');
    $documents->execute(['id' => $applicationId]);
    $values = []; $files = [];
    foreach ($answers->fetchAll(PDO::FETCH_ASSOC) as $row) $values[(int)$row['field_id']] = (string)($row['value'] ?? '');
    foreach ($documents->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $files[(int)$row['field_id']] = [
            'has_file' => true, 'mime_type' => $row['mime_type'], 'uploaded_at' => $row['uploaded_at'],
        ];
    }
    return [
        'preferences' => array_map('intval', $prefs->fetchAll(PDO::FETCH_COLUMN)),
        'categories' => array_map('intval', $categories->fetchAll(PDO::FETCH_COLUMN)),
        'details' => $values, 'documents' => $files,
    ];
}

/** Never reveal configuration for an application the caller does not own. */
public static function read(int $applicantId, int $applicationId): ?array
{
    $pdo = Database::connect();
    $row = self::owned($pdo, $applicantId, $applicationId);
    if (!$row) return null;
    return [
        'application_id' => (int)$row['application_id'],
        'child_name' => trim($row['first_name'] . ' ' . $row['last_name']),
        'child_dob' => $row['dob'],
        'round_name' => $row['round_name'],
        'max_school_preferences' => (int)$row['max_school_preferences'],
        'permissions' => self::permission($row),
        'schools' => self::schools($pdo, (int)$row['admission_round_id']),
        'categories' => self::categories($pdo, (int)$row['application_template_id']),
        'fields' => self::fieldConfiguration($pdo, (int)$row['application_template_id']),
        'selected' => self::selected($pdo, $applicationId),
    ];
}

/** Validate school/category selections against this exact round/template. */
private static function selections(PDO $pdo, array $row, array $preferences, array $categories): array
{
    $max = (int)$row['max_school_preferences'];
    if (!$preferences || $max < 1 || count($preferences) > $max || !$categories) {
        throw new ApplicantSubmissionError(422, 'Choose schools and categories within the round limits.');
    }
    $allowedSchools = array_fill_keys(array_column(self::schools($pdo, (int)$row['admission_round_id']), 'id'), true);
    foreach ($preferences as $schoolId) {
        if (!isset($allowedSchools[$schoolId])) throw new ApplicantSubmissionError(422, 'A school does not belong to this round.');
    }
    $allCategories = self::categories($pdo, (int)$row['application_template_id']);
    $allowed = array_column($allCategories, null, 'id');
    $selectedForms = [];
    foreach ($categories as $categoryId) {
        if (!isset($allowed[$categoryId])) throw new ApplicantSubmissionError(422, 'Invalid admission category.');
        $selectedForms[$allowed[$categoryId]['form_id']] = true;
    }
    return $selectedForms;
}

/** Select only common forms and forms activated by selected categories. */
private static function activeFields(array $config, array $selectedForms): array
{
    $fields = [];
    foreach (array_merge($config['form_fields'], $config['document_fields']) as $field) {
        $active = array_filter($field['forms'], static fn($form) => $form['is_common'] || isset($selectedForms[$form['id']]));
        if (!$active) continue;
        $field['required'] = count(array_filter($active, static fn($form) => $form['is_required'])) > 0;
        $fields[$field['id']] = $field;
    }
    return $fields;
}

/** Server validates each answer using the field type and template options. */
private static function validateAnswers(array $answers, array $fields): void
{
    foreach ($answers as $id => $value) {
        if (!isset($fields[$id]) || $fields[$id]['type'] !== 'data') {
            throw new ApplicantSubmissionError(422, 'An answer does not belong to the selected form.');
        }
        $field = $fields[$id];
        $limit = 500;
        if (preg_match('/(?:^|,)max:(\d+)(?:,|$)/', $field['constraints'], $matches)) {
            $limit = min(500, (int)$matches[1]);
        }
        if (strlen($value) > $limit) throw new ApplicantSubmissionError(422, 'An answer exceeds its maximum length.');
        if ($value === '') continue;
        switch ($field['data_type']) {
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) throw new ApplicantSubmissionError(422, 'Invalid email answer.');
                break;
            case 'number':
                if (filter_var($value, FILTER_VALIDATE_FLOAT) === false) throw new ApplicantSubmissionError(422, 'Invalid numeric answer.');
                break;
            case 'date':
                if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value) !== 1) {
                    throw new ApplicantSubmissionError(422, 'Invalid date answer.');
                }
                $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                if (!$date || $date->format('Y-m-d') !== $value) throw new ApplicantSubmissionError(422, 'Invalid date answer.');
                break;
            case 'select':
                if ($field['options'] && !in_array($value, $field['options'], true)) {
                    throw new ApplicantSubmissionError(422, 'Invalid selection answer.');
                }
                break;
        }
    }
    foreach ($fields as $id => $field) {
        if ($field['type'] === 'data' && $field['required'] && trim($answers[$id] ?? '') === '') {
            throw new ApplicantSubmissionError(422, 'Required answer missing: ' . $field['label']);
        }
    }
}

/** Accept only actual uploaded files and MIME types permitted by the active field. */
private static function validateUploads(array $files, array $fields, array $existing): array
{
    $types = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    $uploads = [];
    foreach ($files as $key => $file) {
        if (!preg_match('/^document_([1-9][0-9]*)$/D', (string)$key, $match)) {
            throw new ApplicantSubmissionError(422, 'Unexpected document input.');
        }
        $id = (int)$match[1];
        if (!isset($fields[$id]) || $fields[$id]['type'] !== 'document' || !is_array($file)
            || is_array($file['tmp_name'] ?? null)) {
            throw new ApplicantSubmissionError(422, 'Document field is not active.');
        }
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) continue;
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_int($file['size'] ?? null) || $file['size'] < 1 || $file['size'] > 5242880
            || !is_uploaded_file($file['tmp_name'])) {
            throw new ApplicantSubmissionError(422, 'Document invalid or exceeds the 5 MB limit.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = $types[$mime] ?? null;
        if (!$ext || !in_array($ext, $fields[$id]['allowed_extensions'], true)) {
            throw new ApplicantSubmissionError(422, 'Document format is not permitted for this field.');
        }
        $uploads[$id] = ['tmp' => $file['tmp_name'], 'mime' => $mime, 'extension' => $ext];
    }
    foreach ($fields as $id => $field) {
        if ($field['type'] === 'document' && $field['required']
            && !isset($uploads[$id]) && !isset($existing[$id])) {
            throw new ApplicantSubmissionError(422, 'Required document missing: ' . $field['label']);
        }
    }
    return $uploads;
}

/** Replace only Applicant-owned preferences, preserving strict priority order. */
private static function writePreferences(PDO $pdo, int $applicationId, array $ids): void
{
    $pdo->prepare('DELETE FROM institution_preference WHERE application_id = :id')->execute(['id' => $applicationId]);
    $insert = $pdo->prepare('INSERT INTO institution_preference
        (application_id, institution_id, preference_number, status) VALUES (:id, :school, :priority, :status)');
    foreach ($ids as $index => $schoolId) {
        $insert->execute(['id' => $applicationId, 'school' => $schoolId, 'priority' => $index + 1, 'status' => 'pending']);
    }
}

/** All category updates are performed under the same transaction. */
private static function writeCategories(PDO $pdo, int $applicationId, array $ids): void
{
    $pdo->prepare('DELETE FROM application_category WHERE application_id = :id')->execute(['id' => $applicationId]);
    $insert = $pdo->prepare('INSERT INTO application_category (application_id, category_id)
        VALUES (:application, :category)');
    foreach ($ids as $categoryId) $insert->execute(['application' => $applicationId, 'category' => $categoryId]);
}

/** Replace recorded active data; remove inactive/cleared answers without orphaning response parent rows. */
private static function writeAnswers(PDO $pdo, int $applicationId, array $answers, array $fields): void
{
    $current = $pdo->prepare('SELECT field_id FROM data_response WHERE application_id = :id');
    $current->execute(['id' => $applicationId]);
    $remove = $pdo->prepare('DELETE FROM data_response WHERE application_id = :id AND field_id = :field');
    foreach ($current->fetchAll(PDO::FETCH_COLUMN) as $fieldId) {
        $fieldId = (int)$fieldId;
        if (!isset($fields[$fieldId]) || $fields[$fieldId]['type'] !== 'data' || ($answers[$fieldId] ?? '') === '') {
            $remove->execute(['id' => $applicationId, 'field' => $fieldId]);
        }
    }
    $parent = $pdo->prepare('INSERT INTO response (application_id, field_id) VALUES (:id, :field)
        ON DUPLICATE KEY UPDATE field_id = field_id');
    $upsert = $pdo->prepare('INSERT INTO data_response (application_id, field_id, value)
        VALUES (:id, :field, :value) ON DUPLICATE KEY UPDATE value = VALUES(value)');
    foreach ($answers as $fieldId => $value) {
        if ($value === '') continue;
        $parent->execute(['id' => $applicationId, 'field' => $fieldId]);
        $upsert->execute(['id' => $applicationId, 'field' => $fieldId, 'value' => $value]);
    }
}

/** Files live outside public web root; DB holds private relative paths. */
private static function writeDocuments(PDO $pdo, int $applicationId, array $uploads, array $fields,
    array &$moved, array &$superseded): void
{
    $root = dirname(__DIR__, 2) . '/uploads/applications/' . $applicationId;
    if ($uploads && !is_dir($root) && !mkdir($root, 0750, true) && !is_dir($root)) {
        throw new RuntimeException('Unable to prepare private document storage.');
    }
    $current = $pdo->prepare('SELECT field_id, file_path FROM document_response
        WHERE application_id = :id FOR UPDATE');
    $current->execute(['id' => $applicationId]);
    $old = [];
    foreach ($current->fetchAll(PDO::FETCH_ASSOC) as $row) $old[(int)$row['field_id']] = (string)$row['file_path'];
    // Any document deactivated by a category change must not stay attached as an active answer.
    $remove = $pdo->prepare('DELETE FROM document_response WHERE application_id = :id AND field_id = :field');
    foreach ($old as $fieldId => $path) {
        if (!isset($fields[$fieldId]) || $fields[$fieldId]['type'] !== 'document') {
            $remove->execute(['id' => $applicationId, 'field' => $fieldId]);
            if ($path !== '') $superseded[$fieldId] = $path;
        }
    }
    $parent = $pdo->prepare('INSERT INTO response (application_id, field_id) VALUES (:id, :field)
        ON DUPLICATE KEY UPDATE field_id = field_id');
    $upsert = $pdo->prepare('INSERT INTO document_response
        (application_id, field_id, file_path, mime_type, uploaded_at)
        VALUES (:id, :field, :path, :mime, NOW())
        ON DUPLICATE KEY UPDATE file_path = VALUES(file_path), mime_type = VALUES(mime_type), uploaded_at = NOW()');
    foreach ($uploads as $fieldId => $upload) {
        $filename = 'field_' . $fieldId . '_' . bin2hex(random_bytes(16)) . '.' . $upload['extension'];
        $target = $root . '/' . $filename;
        if (!move_uploaded_file($upload['tmp'], $target)) {
            throw new RuntimeException('Unable to store replacement document.');
        }
        $moved[] = $target;
        $path = 'uploads/applications/' . $applicationId . '/' . $filename;
        $parent->execute(['id' => $applicationId, 'field' => $fieldId]);
        $upsert->execute(['id' => $applicationId, 'field' => $fieldId, 'path' => $path, 'mime' => $upload['mime']]);
        if (!empty($old[$fieldId])) $superseded[$fieldId] = $old[$fieldId];
    }
}

/** Delete only unreferenced generated files after DB commit, never the old file before commit. */
private static function cleanupOldFiles(PDO $pdo, int $applicationId, array $paths): void
{
    if (!$paths) return;
    $directory = dirname(__DIR__, 2) . '/uploads/applications/' . $applicationId;
    $realDirectory = realpath($directory);
    if ($realDirectory === false) return;
    $stillUsed = $pdo->prepare('SELECT 1 FROM document_response WHERE file_path = :path LIMIT 1');
    foreach ($paths as $fieldId => $path) {
        $prefix = 'uploads/applications/' . $applicationId . '/';
        if (!str_starts_with($path, $prefix)) continue;
        $filename = substr($path, strlen($prefix));
        if (!preg_match('/^field_([1-9][0-9]*)_[a-f0-9]{32}\.(pdf|jpg|png)$/D', $filename, $matches)
            || (int)$matches[1] !== (int)$fieldId) continue;
        $stillUsed->execute(['path' => $path]);
        if ($stillUsed->fetchColumn() !== false) continue;
        $absolute = $directory . '/' . $filename;
        if (is_link($absolute) || !is_file($absolute) || dirname(realpath($absolute)) !== $realDirectory) continue;
        if (!@unlink($absolute)) error_log('Unable to clean superseded Applicant document.');
    }
}

/** Lock, recheck permissions, validate, then atomically update selected application records. */
public static function save(int $applicantId, int $applicationId, array $preferences, array $categories,
    array $details, array $files): void
{
    $pdo = Database::connect();
    $moved = []; $superseded = [];
    $pdo->beginTransaction();
    try {
        $row = self::owned($pdo, $applicantId, $applicationId, true);
        if (!$row) throw new ApplicantSubmissionError(404, 'Application not found.');
        $permission = self::permission($row);
        if (!$permission['can_edit_full']) {
            throw new ApplicantSubmissionError(409, $permission['reason'] ?? 'Application editing is not available.');
        }
        $selectedForms = self::selections($pdo, $row, $preferences, $categories);
        $config = self::fieldConfiguration($pdo, (int)$row['application_template_id']);
        $fields = self::activeFields($config, $selectedForms);
        self::validateAnswers($details, $fields);
        $current = self::selected($pdo, $applicationId);
        $uploads = self::validateUploads($files, $fields, $current['documents']);
        self::writePreferences($pdo, $applicationId, $preferences);
        self::writeCategories($pdo, $applicationId, $categories);
        self::writeAnswers($pdo, $applicationId, $details, $fields);
        self::writeDocuments($pdo, $applicationId, $uploads, $fields, $moved, $superseded);
        $pdo->prepare('UPDATE application SET updated_at = NOW() WHERE application_id = :id')
            ->execute(['id' => $applicationId]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($moved as $path) if (is_file($path)) @unlink($path);
        throw $exception;
    }
    try {
        self::cleanupOldFiles($pdo, $applicationId, $superseded);
    } catch (Throwable $exception) {
        error_log('Applicant old document cleanup: ' . $exception->getMessage());
    }
}
}
