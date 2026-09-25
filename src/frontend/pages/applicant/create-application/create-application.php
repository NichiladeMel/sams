<?php
/**
 * SAMS Create Application API
 *
 * Handles:
 * 1. Loading the current admission-round configuration
 * 2. Validating Applicant selections
 * 3. Submitting an application in one MariaDB transaction
 * 4. Securely processing document uploads
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once ROOT_PATH . '/api.php';
require_once ROOT_PATH . '/db.php';

try {
    $conn = samsDbConnect();
    require_once ROOT_PATH . '/auth.php';

    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    // ========================================================
    // ACTION 1: INITIAL WIZARD DATA
    // ========================================================
    if (
        $action === 'get_init_data' &&
        $_SERVER['REQUEST_METHOD'] === 'GET'
    ) {
        $payload = [
            'round_config' => null,
            'children' => [],
            'schools' => [],
            'categories' => [],
            'form_fields' => [],
            'document_fields' => []
        ];

        // ----------------------------------------------------
        // A. Current / upcoming admission round
        // ----------------------------------------------------
        $roundSql = "
            SELECT
                ar.admission_round_id,
                ar.max_school_preferences,
                ar.cutoff_dob_lower,
                ar.cutoff_dob_upper,
                ar.applications_open_date,
                ar.applications_close_date,
                ar.application_template_id,
                at.title AS name

            FROM admission_round ar

            INNER JOIN application_template at
                ON ar.application_template_id = at.id

            WHERE ar.is_admission_round_complete = 0
              AND ar.is_deleted = 0
              AND at.is_deleted = 0

            ORDER BY
                CASE
                    WHEN CURRENT_DATE BETWEEN
                        ar.applications_open_date
                        AND ar.applications_close_date
                    THEN 0

                    WHEN ar.applications_open_date > CURRENT_DATE
                    THEN 1

                    ELSE 2
                END,

                CASE
                    WHEN ar.applications_open_date >= CURRENT_DATE
                    THEN ar.applications_open_date
                END ASC,

                ar.applications_open_date DESC

            LIMIT 1
        ";

        $roundResult = $conn->query($roundSql);
        $round = $roundResult->fetch_assoc();

        if (!$round) {
            samsJsonError(
                'No active or upcoming admission round is available.',
                404
            );
        }

        $roundId =
            (int) $round['admission_round_id'];

        $templateId =
            (int) $round['application_template_id'];

        $payload['round_config'] = [
            'admission_round_id' => $roundId,
            'name' => (string) $round['name'],
            'max_school_preferences' =>
                (int) $round['max_school_preferences']
        ];

        // ----------------------------------------------------
        // B. Applicant children
        // ----------------------------------------------------
        $childSql = "
            SELECT
                c.id,
                c.first_name,
                c.last_name,
                c.dob,

                CASE c.gender
                    WHEN 'M' THEN 'Male'
                    WHEN 'F' THEN 'Female'
                    ELSE c.gender
                END AS gender,

                r.label AS religion

            FROM child c

            INNER JOIN applicant_child ac
                ON c.id = ac.child_id

            LEFT JOIN religion r
                ON c.religion = r.code

            WHERE ac.applicant_id = ?
              AND c.is_deleted = 0

            ORDER BY c.first_name, c.last_name
        ";

        $stmt = $conn->prepare($childSql);
        $stmt->bind_param('i', $applicantId);
        $stmt->execute();

        $childResult = $stmt->get_result();

        while ($row = $childResult->fetch_assoc()) {
            $row['id'] = (int) $row['id'];
            $payload['children'][] = $row;
        }

        $stmt->close();

        // ----------------------------------------------------
        // C. Schools participating in this round
        // ----------------------------------------------------
        $schoolSql = "
            SELECT DISTINCT
                i.institution_id AS id,
                i.name,
                i.address

            FROM institution i

            INNER JOIN institution_admission_round iar
                ON i.institution_id = iar.institution_id

            WHERE iar.admission_round_id = ?
              AND iar.is_deleted = 0
              AND i.is_deleted = 0

            ORDER BY i.name
        ";

        $stmt = $conn->prepare($schoolSql);
        $stmt->bind_param('i', $roundId);
        $stmt->execute();

        $schoolResult = $stmt->get_result();

        while ($row = $schoolResult->fetch_assoc()) {
            $row['id'] = (int) $row['id'];
            $payload['schools'][] = $row;
        }

        $stmt->close();

        // ----------------------------------------------------
        // D. Categories belonging to the round template
        // ----------------------------------------------------
        $categorySql = "
            SELECT DISTINCT
                c.id,
                c.name

            FROM category c

            INNER JOIN form frm
                ON c.form_id = frm.form_id

            WHERE frm.application_template_id = ?
              AND c.is_deleted = 0
              AND frm.is_deleted = 0

            ORDER BY c.id
        ";

        $stmt = $conn->prepare($categorySql);
        $stmt->bind_param('i', $templateId);
        $stmt->execute();

        $categoryResult = $stmt->get_result();

        while ($row = $categoryResult->fetch_assoc()) {
            $row['id'] = (int) $row['id'];
            $payload['categories'][] = $row;
        }

        $stmt->close();

        // ----------------------------------------------------
        // E. Data fields for the template
        // ----------------------------------------------------
        $dataFieldSql = "
            SELECT DISTINCT
                f.field_id AS id,
                f.label,
                df.data_type AS type,
                frm.is_required

            FROM form frm

            INNER JOIN form_field ff
                ON frm.form_id = ff.form_id

            INNER JOIN field f
                ON ff.field_id = f.field_id

            INNER JOIN data_field df
                ON f.field_id = df.field_id

            WHERE frm.application_template_id = ?
              AND frm.is_deleted = 0
              AND f.is_deleted = 0
              AND f.field_type = 'data'

            ORDER BY f.field_order, f.field_id
        ";

        $stmt = $conn->prepare($dataFieldSql);
        $stmt->bind_param('i', $templateId);
        $stmt->execute();

        $fieldResult = $stmt->get_result();

        while ($row = $fieldResult->fetch_assoc()) {
            $payload['form_fields'][] = [
                'id' => (int) $row['id'],
                'label' => (string) $row['label'],
                'type' => (string) $row['type'],
                'is_required' =>
                    (bool) $row['is_required']
            ];
        }

        $stmt->close();

        // ----------------------------------------------------
        // F. Document fields for the template
        // ----------------------------------------------------
        $documentFieldSql = "
            SELECT DISTINCT
                f.field_id AS id,
                f.label,
                df.document_type,
                frm.is_required

            FROM form frm

            INNER JOIN form_field ff
                ON frm.form_id = ff.form_id

            INNER JOIN field f
                ON ff.field_id = f.field_id

            INNER JOIN document_field df
                ON f.field_id = df.field_id

            WHERE frm.application_template_id = ?
              AND frm.is_deleted = 0
              AND f.is_deleted = 0
              AND f.field_type = 'document'

            ORDER BY f.field_order, f.field_id
        ";

        $stmt = $conn->prepare($documentFieldSql);
        $stmt->bind_param('i', $templateId);
        $stmt->execute();

        $documentResult = $stmt->get_result();

        while ($row = $documentResult->fetch_assoc()) {
            $extensions = array_filter(
                array_map(
                    'trim',
                    explode(
                        ',',
                        (string) $row['document_type']
                    )
                )
            );

            $acceptedTypes = implode(
                ',',
                array_map(
                    static fn(string $ext): string =>
                        '.' . ltrim($ext, '.'),
                    $extensions
                )
            );

            $payload['document_fields'][] = [
                'id' => (int) $row['id'],
                'label' => (string) $row['label'],
                'accepted_types' => $acceptedTypes,
                'is_required' =>
                    (bool) $row['is_required']
            ];
        }

        $stmt->close();

        samsJsonSuccess($payload);
    }

    // ========================================================
    // ACTION 2: SUBMIT APPLICATION
    // ========================================================
    if (
        $action === 'submit_application' &&
        $_SERVER['REQUEST_METHOD'] === 'POST'
    ) {
        $roundId =
            (int) ($_POST['round_id'] ?? 0);

        $childId =
            (int) ($_POST['child_id'] ?? 0);

        $preferences = json_decode(
            (string) ($_POST['preferences'] ?? '[]'),
            true
        );

        $categories = json_decode(
            (string) ($_POST['categories'] ?? '[]'),
            true
        );

        $details = json_decode(
            (string) ($_POST['details'] ?? '{}'),
            true
        );

        if (
            $roundId <= 0 ||
            $childId <= 0 ||
            !is_array($preferences) ||
            !is_array($categories) ||
            !is_array($details) ||
            count($preferences) === 0 ||
            count($categories) === 0
        ) {
            samsJsonError(
                'Missing required application data.',
                422
            );
        }

        $preferences = array_values(
            array_unique(
                array_map('intval', $preferences)
            )
        );

        $categories = array_values(
            array_unique(
                array_map('intval', $categories)
            )
        );

        if (
            in_array(0, $preferences, true) ||
            in_array(0, $categories, true)
        ) {
            samsJsonError(
                'Invalid application selection.',
                422
            );
        }

        // ----------------------------------------------------
        // Verify round and obtain configuration
        // ----------------------------------------------------
        $roundStmt = $conn->prepare("
            SELECT
                admission_round_id,
                max_school_preferences,
                application_template_id,
                is_admission_round_complete

            FROM admission_round

            WHERE admission_round_id = ?
              AND is_deleted = 0

            LIMIT 1
        ");

        $roundStmt->bind_param('i', $roundId);
        $roundStmt->execute();

        $round = $roundStmt
            ->get_result()
            ->fetch_assoc();

        $roundStmt->close();

        if (
            !$round ||
            (int) $round['is_admission_round_complete'] === 1
        ) {
            samsJsonError(
                'This admission round is not available.',
                422
            );
        }

        $templateId =
            (int) $round['application_template_id'];

        $maxPreferences =
            (int) $round['max_school_preferences'];

        if (count($preferences) > $maxPreferences) {
            samsJsonError(
                'Too many school preferences were selected.',
                422
            );
        }

        // ----------------------------------------------------
        // Verify selected child belongs to Applicant
        // ----------------------------------------------------
        $childStmt = $conn->prepare("
            SELECT 1
            FROM applicant_child ac
            INNER JOIN child c
                ON ac.child_id = c.id
            WHERE ac.applicant_id = ?
              AND ac.child_id = ?
              AND c.is_deleted = 0
            LIMIT 1
        ");

        $childStmt->bind_param(
            'ii',
            $applicantId,
            $childId
        );

        $childStmt->execute();

        $childIsOwned =
            $childStmt->get_result()->num_rows > 0;

        $childStmt->close();

        if (!$childIsOwned) {
            samsJsonError(
                'Unauthorized child selection.',
                403
            );
        }

        // Prevent duplicate application for the same child/round.
        $duplicateStmt = $conn->prepare("
            SELECT application_id
            FROM application
            WHERE child_id = ?
              AND admission_round_id = ?
              AND is_deleted = 0
            LIMIT 1
        ");

        $duplicateStmt->bind_param(
            'ii',
            $childId,
            $roundId
        );

        $duplicateStmt->execute();

        if ($duplicateStmt->get_result()->num_rows > 0) {
            $duplicateStmt->close();

            samsJsonError(
                'An application already exists for this child in this admission round.',
                409
            );
        }

        $duplicateStmt->close();

        // ----------------------------------------------------
        // Verify every institution participates in the round
        // ----------------------------------------------------
        $schoolCheckStmt = $conn->prepare("
            SELECT 1
            FROM institution_admission_round iar
            INNER JOIN institution i
                ON iar.institution_id = i.institution_id
            WHERE iar.admission_round_id = ?
              AND iar.institution_id = ?
              AND iar.is_deleted = 0
              AND i.is_deleted = 0
            LIMIT 1
        ");

        foreach ($preferences as $institutionId) {
            $schoolCheckStmt->bind_param(
                'ii',
                $roundId,
                $institutionId
            );

            $schoolCheckStmt->execute();

            if (
                $schoolCheckStmt
                    ->get_result()
                    ->num_rows === 0
            ) {
                $schoolCheckStmt->close();

                samsJsonError(
                    'One or more selected schools are not available for this admission round.',
                    422
                );
            }
        }

        $schoolCheckStmt->close();

        // ----------------------------------------------------
        // Verify categories belong to this template
        // ----------------------------------------------------
        $categoryCheckStmt = $conn->prepare("
            SELECT 1
            FROM category c
            INNER JOIN form frm
                ON c.form_id = frm.form_id
            WHERE c.id = ?
              AND frm.application_template_id = ?
              AND c.is_deleted = 0
              AND frm.is_deleted = 0
            LIMIT 1
        ");

        foreach ($categories as $categoryId) {
            $categoryCheckStmt->bind_param(
                'ii',
                $categoryId,
                $templateId
            );

            $categoryCheckStmt->execute();

            if (
                $categoryCheckStmt
                    ->get_result()
                    ->num_rows === 0
            ) {
                $categoryCheckStmt->close();

                samsJsonError(
                    'One or more selected categories are invalid.',
                    422
                );
            }
        }

        $categoryCheckStmt->close();

        // ----------------------------------------------------
        // Get valid fields for this template
        // ----------------------------------------------------
        $validFieldStmt = $conn->prepare("
            SELECT DISTINCT
                f.field_id,
                f.field_type,
                frm.is_required,
                df.document_type

            FROM form frm

            INNER JOIN form_field ff
                ON frm.form_id = ff.form_id

            INNER JOIN field f
                ON ff.field_id = f.field_id

            LEFT JOIN document_field df
                ON f.field_id = df.field_id

            WHERE frm.application_template_id = ?
              AND frm.is_deleted = 0
              AND f.is_deleted = 0
        ");

        $validFieldStmt->bind_param(
            'i',
            $templateId
        );

        $validFieldStmt->execute();

        $fieldResult =
            $validFieldStmt->get_result();

        $validFields = [];

        while ($field = $fieldResult->fetch_assoc()) {
            $validFields[(int) $field['field_id']] = [
                'type' => (string) $field['field_type'],
                'required' => (bool) $field['is_required'],
                'document_type' =>
                    (string) ($field['document_type'] ?? '')
            ];
        }

        $validFieldStmt->close();

        foreach ($details as $fieldId => $value) {
            $fieldId = (int) $fieldId;

            if (
                !isset($validFields[$fieldId]) ||
                $validFields[$fieldId]['type'] !== 'data'
            ) {
                samsJsonError(
                    'Invalid application data field.',
                    422
                );
            }

            if (strlen((string) $value) > 500) {
                samsJsonError(
                    'One of the application answers is too long.',
                    422
                );
            }
        }

        // ----------------------------------------------------
        // Validate uploaded documents before starting DB work
        // ----------------------------------------------------
        $allowedMimeToExtension = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png'
        ];

        $validatedUploads = [];

        foreach ($_FILES as $key => $file) {
            if (!str_starts_with($key, 'document_')) {
                continue;
            }

            $fieldId =
                (int) str_replace('document_', '', $key);

            if (
                !isset($validFields[$fieldId]) ||
                $validFields[$fieldId]['type'] !== 'document'
            ) {
                samsJsonError(
                    'Invalid document field.',
                    422
                );
            }

            if ($file['error'] !== UPLOAD_ERR_OK) {
                samsJsonError(
                    'A document upload failed.',
                    422
                );
            }

            if ((int) $file['size'] > SAMS_MAX_UPLOAD_BYTES) {
                samsJsonError(
                    'A document exceeds the 5 MB upload limit.',
                    422
                );
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file(
                (string) $file['tmp_name']
            );

            if (
                !$mimeType ||
                !isset($allowedMimeToExtension[$mimeType])
            ) {
                samsJsonError(
                    'Only PDF, JPG and PNG documents are allowed.',
                    422
                );
            }

            $validatedUploads[$fieldId] = [
                'tmp_name' =>
                    (string) $file['tmp_name'],
                'mime_type' => $mimeType,
                'extension' =>
                    $allowedMimeToExtension[$mimeType]
            ];
        }

        // Ensure every required document field has a file.
        foreach ($validFields as $fieldId => $fieldInfo) {
            if (
                $fieldInfo['type'] === 'document' &&
                $fieldInfo['required'] === true &&
                !isset($validatedUploads[$fieldId])
            ) {
                samsJsonError(
                    'Please upload all required documents.',
                    422
                );
            }
        }

        // ====================================================
        // DATABASE TRANSACTION
        // ====================================================
        $movedFiles = [];

        $conn->begin_transaction();

        try {
            // A. Main application
            $stmtApp = $conn->prepare("
                INSERT INTO application
                (
                    child_id,
                    admission_round_id,
                    is_marked_fraud,
                    is_deleted,
                    created_at,
                    submitted_at,
                    updated_at
                )
                VALUES (?, ?, 0, 0, NOW(), NOW(), NOW())
            ");

            $stmtApp->bind_param(
                'ii',
                $childId,
                $roundId
            );

            $stmtApp->execute();

            $applicationId =
                $stmtApp->insert_id;

            $stmtApp->close();

            // B. Institution preferences
            $stmtPref = $conn->prepare("
                INSERT INTO institution_preference
                (
                    application_id,
                    institution_id,
                    preference_number,
                    status
                )
                VALUES (?, ?, ?, 'pending')
            ");

            foreach ($preferences as $index => $institutionId) {
                $preferenceNumber = $index + 1;

                $stmtPref->bind_param(
                    'iii',
                    $applicationId,
                    $institutionId,
                    $preferenceNumber
                );

                $stmtPref->execute();
            }

            $stmtPref->close();

            // C. Categories
            $stmtCategory = $conn->prepare("
                INSERT INTO application_category
                    (application_id, category_id)
                VALUES (?, ?)
            ");

            foreach ($categories as $categoryId) {
                $stmtCategory->bind_param(
                    'ii',
                    $applicationId,
                    $categoryId
                );

                $stmtCategory->execute();
            }

            $stmtCategory->close();

            // D. Data responses
            $stmtResponse = $conn->prepare("
                INSERT INTO response
                    (application_id, field_id)
                VALUES (?, ?)
            ");

            $stmtData = $conn->prepare("
                INSERT INTO data_response
                    (application_id, field_id, value)
                VALUES (?, ?, ?)
            ");

            foreach ($details as $fieldId => $value) {
                $fieldId = (int) $fieldId;
                $cleanValue = trim((string) $value);

                $stmtResponse->bind_param(
                    'ii',
                    $applicationId,
                    $fieldId
                );

                $stmtResponse->execute();

                $stmtData->bind_param(
                    'iis',
                    $applicationId,
                    $fieldId,
                    $cleanValue
                );

                $stmtData->execute();
            }

            $stmtData->close();

            // E. Documents
            $applicationUploadDir =
                SAMS_UPLOADS_PATH .
                '/applications/' .
                $applicationId;

            if (
                !is_dir($applicationUploadDir) &&
                !mkdir(
                    $applicationUploadDir,
                    0755,
                    true
                ) &&
                !is_dir($applicationUploadDir)
            ) {
                throw new RuntimeException(
                    'Could not create application upload directory.'
                );
            }

            $stmtDocument = $conn->prepare("
                INSERT INTO document_response
                (
                    application_id,
                    field_id,
                    file_path,
                    mime_type,
                    uploaded_at
                )
                VALUES (?, ?, ?, ?, NOW())
            ");

            foreach (
                $validatedUploads as
                $fieldId => $upload
            ) {
                $safeFileName = sprintf(
                    'field_%d_%s.%s',
                    $fieldId,
                    bin2hex(random_bytes(8)),
                    $upload['extension']
                );

                $absolutePath =
                    $applicationUploadDir .
                    DIRECTORY_SEPARATOR .
                    $safeFileName;

                if (
                    !move_uploaded_file(
                        $upload['tmp_name'],
                        $absolutePath
                    )
                ) {
                    throw new RuntimeException(
                        'Failed to move uploaded document.'
                    );
                }

                $movedFiles[] = $absolutePath;

                $dbPath = sprintf(
                    '/uploads/applications/%d/%s',
                    $applicationId,
                    $safeFileName
                );

                $stmtResponse->bind_param(
                    'ii',
                    $applicationId,
                    $fieldId
                );

                $stmtResponse->execute();

                $stmtDocument->bind_param(
                    'iiss',
                    $applicationId,
                    $fieldId,
                    $dbPath,
                    $upload['mime_type']
                );

                $stmtDocument->execute();
            }

            $stmtDocument->close();
            $stmtResponse->close();

            $conn->commit();

            samsJsonResponse([
                'status' => 'success',
                'application_id' => $applicationId,
                'message' =>
                    'Application submitted successfully.'
            ]);

        } catch (Throwable $e) {
            $conn->rollback();

            foreach ($movedFiles as $filePath) {
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }

            throw $e;
        }
    }

    samsJsonError('Invalid action requested.', 400);

} catch (mysqli_sql_exception $e) {
    error_log(
        'Create application database error: ' .
        $e->getMessage()
    );

    samsJsonError(
        'Unable to save the application.',
        500
    );

} catch (Throwable $e) {
    error_log(
        'Create application error: ' .
        $e->getMessage()
    );

    samsJsonError(
        'An unexpected error occurred while processing the application.',
        500
    );
}
