<?php
/**
 * SAMS View Application API
 *
 * Retrieves one complete application after verifying that the
 * authenticated Applicant owns the child/application.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config.php';
require_once ROOT_PATH . '/api.php';
require_once ROOT_PATH . '/db.php';

try {
    $conn = samsDbConnect();
    require_once ROOT_PATH . '/auth.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        samsJsonResponse(
            [
                'success' => false,
                'message' => 'Method not allowed.'
            ],
            405
        );
    }

    $applicationId = filter_input(
        INPUT_GET,
        'application_id',
        FILTER_VALIDATE_INT
    );

    if (
        $applicationId === false ||
        $applicationId === null ||
        $applicationId <= 0
    ) {
        samsJsonResponse(
            [
                'success' => false,
                'message' => 'Invalid Application ID.'
            ],
            400
        );
    }

    // ========================================================
    // OWNERSHIP
    // ========================================================
    $ownershipStmt = $conn->prepare("
        SELECT 1
        FROM application a
        INNER JOIN child c
            ON a.child_id = c.id
        INNER JOIN applicant_child ac
            ON c.id = ac.child_id
        WHERE a.application_id = ?
          AND ac.applicant_id = ?
          AND a.is_deleted = 0
          AND c.is_deleted = 0
        LIMIT 1
    ");

    $ownershipStmt->bind_param(
        'ii',
        $applicationId,
        $applicantId
    );

    $ownershipStmt->execute();

    $authorized =
        $ownershipStmt->get_result()->num_rows > 0;

    $ownershipStmt->close();

    if (!$authorized) {
        samsJsonResponse(
            [
                'success' => false,
                'message' =>
                    'Application not found or access denied.'
            ],
            404
        );
    }

    $payload = [
        'summary' => [],
        'child' => [],
        'preferences' => [],
        'categories' => [],
        'responses' => [
            'data_fields' => [],
            'document_fields' => []
        ]
    ];

    // ========================================================
    // SUMMARY + CHILD
    // ========================================================
    $infoStmt = $conn->prepare("
        SELECT
            a.application_id,
            a.created_at,
            a.submitted_at,
            a.updated_at,
            a.enrolled_institution_id,

            c.first_name,
            c.last_name,
            c.dob,
            c.gender,
            c.birth_certificate_no,

            r.code AS religion_code,
            r.label AS religion_label,

            ar.admission_round_id,
            ar.applications_open_date,
            ar.applications_close_date,
            ar.is_admission_round_complete,

            at.title AS round_name

        FROM application a

        INNER JOIN child c
            ON a.child_id = c.id

        LEFT JOIN religion r
            ON c.religion = r.code

        INNER JOIN admission_round ar
            ON a.admission_round_id = ar.admission_round_id

        LEFT JOIN application_template at
            ON ar.application_template_id = at.id

        WHERE a.application_id = ?
          AND a.is_deleted = 0

        LIMIT 1
    ");

    $infoStmt->bind_param(
        'i',
        $applicationId
    );

    $infoStmt->execute();

    $info = $infoStmt
        ->get_result()
        ->fetch_assoc();

    $infoStmt->close();

    if (!$info) {
        samsJsonResponse(
            [
                'success' => false,
                'message' =>
                    'Application details could not be found.'
            ],
            404
        );
    }

    $status = 'Under Review';

    if (empty($info['submitted_at'])) {
        $status = 'Draft';

    } elseif (!empty($info['enrolled_institution_id'])) {
        $status = 'Enrolled';

    } elseif (
        (int) $info['is_admission_round_complete'] === 1
    ) {
        $status = 'Round Completed';
    }

    $payload['summary'] = [
        'application_id' =>
            (int) $info['application_id'],
        'admission_round_id' =>
            (int) $info['admission_round_id'],
        'round_name' =>
            (string) ($info['round_name'] ?? ''),
        'status' => $status,
        'created_at' => $info['created_at'],
        'submitted_at' => $info['submitted_at'],
        'updated_at' => $info['updated_at'],
        'applications_open_date' =>
            $info['applications_open_date'],
        'applications_close_date' =>
            $info['applications_close_date']
    ];

    $payload['child'] = [
        'first_name' =>
            (string) $info['first_name'],
        'last_name' =>
            (string) $info['last_name'],
        'full_name' => trim(
            (string) $info['first_name'] . ' ' .
            (string) $info['last_name']
        ),
        'dob' => $info['dob'],
        'gender' =>
            $info['gender'] === 'M'
                ? 'Male'
                : (
                    $info['gender'] === 'F'
                        ? 'Female'
                        : $info['gender']
                ),
        'religion_code' =>
            $info['religion_code'],
        'religion' =>
            $info['religion_label'],
        'birth_certificate_no' =>
            $info['birth_certificate_no']
    ];

    // ========================================================
    // PREFERENCES
    // ========================================================
    $stmt = $conn->prepare("
        SELECT
            p.institution_id,
            p.preference_number,
            p.status,
            i.name AS institution_name
        FROM institution_preference p
        INNER JOIN institution i
            ON p.institution_id = i.institution_id
        WHERE p.application_id = ?
          AND i.is_deleted = 0
        ORDER BY p.preference_number ASC
    ");

    $stmt->bind_param('i', $applicationId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $payload['preferences'][] = [
            'institution_id' =>
                (int) $row['institution_id'],
            'preference_number' =>
                (int) $row['preference_number'],
            'institution_name' =>
                (string) $row['institution_name'],
            'status' => $row['status']
        ];
    }

    $stmt->close();

    // ========================================================
    // CATEGORIES
    // ========================================================
    $stmt = $conn->prepare("
        SELECT
            c.id AS category_id,
            c.name,
            c.description,
            ac.score
        FROM application_category ac
        INNER JOIN category c
            ON ac.category_id = c.id
        WHERE ac.application_id = ?
          AND c.is_deleted = 0
        ORDER BY c.id ASC
    ");

    $stmt->bind_param('i', $applicationId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $payload['categories'][] = [
            'category_id' =>
                (int) $row['category_id'],
            'name' =>
                (string) $row['name'],
            'description' =>
                $row['description'],
            'score' =>
                $row['score']
        ];
    }

    $stmt->close();

    // ========================================================
    // RESPONSES
    // ========================================================
    // !! STUDY NOTE !!
    // Current schema uses the composite key:
    // (application_id, field_id)
    // There is no response_id column.
    $stmt = $conn->prepare("
        SELECT
            f.field_id,
            f.field_type,
            f.label,
            f.description,
            f.field_order,

            dr.value AS data_value,

            doc.file_path,
            doc.mime_type,
            doc.uploaded_at

        FROM response res

        INNER JOIN field f
            ON res.field_id = f.field_id

        LEFT JOIN data_response dr
            ON res.application_id = dr.application_id
            AND res.field_id = dr.field_id

        LEFT JOIN document_response doc
            ON res.application_id = doc.application_id
            AND res.field_id = doc.field_id

        WHERE res.application_id = ?
          AND f.is_deleted = 0

        ORDER BY
            f.field_order ASC,
            f.field_id ASC
    ");

    $stmt->bind_param('i', $applicationId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        if ($row['field_type'] === 'data') {
            $payload['responses']['data_fields'][] = [
                'field_id' =>
                    (int) $row['field_id'],
                'label' =>
                    (string) $row['label'],
                'description' =>
                    $row['description'],
                'value' =>
                    $row['data_value']
            ];

        } elseif ($row['field_type'] === 'document') {
            $hasFile = !empty($row['file_path']);

            $payload['responses']['document_fields'][] = [
                'field_id' =>
                    (int) $row['field_id'],
                'label' =>
                    (string) $row['label'],
                'description' =>
                    $row['description'],
                'has_file' => $hasFile,
                'mime_type' =>
                    $hasFile
                        ? $row['mime_type']
                        : null,
                'uploaded_at' =>
                    $hasFile
                        ? $row['uploaded_at']
                        : null
            ];
        }
    }

    $stmt->close();

    samsJsonResponse([
        'success' => true,
        'data' => $payload
    ]);

} catch (mysqli_sql_exception $e) {
    error_log(
        'View application database error: ' .
        $e->getMessage()
    );

    samsJsonResponse(
        [
            'success' => false,
            'message' =>
                'Unable to load application details.'
        ],
        500
    );

} catch (Throwable $e) {
    error_log(
        'View application error: ' .
        $e->getMessage()
    );

    samsJsonResponse(
        [
            'success' => false,
            'message' => 'An unexpected error occurred.'
        ],
        500
    );
}
