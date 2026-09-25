<?php
/**
 * SAMS Child Management API
 *
 * CRUD responsibilities:
 * - READ children
 * - CREATE child + Applicant relationship
 * - UPDATE child + relationship
 * - SOFT DELETE child
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once ROOT_PATH . '/api.php';
require_once ROOT_PATH . '/db.php';

try {
    $conn = samsDbConnect();
    require_once ROOT_PATH . '/auth.php';

    // ========================================================
    // READ: LIST CHILDREN
    // ========================================================
    if (
        $_SERVER['REQUEST_METHOD'] === 'GET' &&
        ($_GET['action'] ?? '') === 'list'
    ) {
        $sql = "
            SELECT
                c.id,
                c.first_name,
                c.last_name,

                CASE c.gender
                    WHEN 'M' THEN 'Male'
                    WHEN 'F' THEN 'Female'
                    ELSE c.gender
                END AS gender,

                c.religion,
                c.birth_certificate_no,
                c.dob,

                CASE ac.relationship
                    WHEN 'M' THEN 'Mother'
                    WHEN 'F' THEN 'Father'
                    WHEN 'G' THEN 'Guardian'
                    ELSE ac.relationship
                END AS relationship,

                ac.is_primary_guardian,

                app.application_id,
                app.submitted_at,
                app.enrolled_institution_id

            FROM child c
            INNER JOIN applicant_child ac
                ON c.id = ac.child_id

            LEFT JOIN application app
                ON app.application_id = (
                    SELECT a2.application_id
                    FROM application a2
                    WHERE a2.child_id = c.id
                      AND a2.is_deleted = 0
                    ORDER BY
                        a2.created_at DESC,
                        a2.application_id DESC
                    LIMIT 1
                )

            WHERE ac.applicant_id = ?
              AND c.is_deleted = 0

            ORDER BY c.created_at DESC, c.id DESC
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $applicantId);
        $stmt->execute();

        $result = $stmt->get_result();
        $children = [];

        while ($row = $result->fetch_assoc()) {
            $applicationStatus = 'No Application';

            if ($row['application_id'] !== null) {
                if ($row['enrolled_institution_id'] !== null) {
                    $applicationStatus = 'Enrolled';
                } elseif ($row['submitted_at'] !== null) {
                    $applicationStatus = 'Under Review';
                } else {
                    $applicationStatus = 'Application Draft';
                }
            }

            $row['id'] = (int) $row['id'];
            $row['is_primary_guardian'] =
                (int) $row['is_primary_guardian'];

            if ($row['application_id'] !== null) {
                $row['application_id'] =
                    (int) $row['application_id'];
            }

            $row['application_status'] = $applicationStatus;
            $children[] = $row;
        }

        $stmt->close();

        samsJsonSuccess($children);
    }

    // ========================================================
    // CREATE / UPDATE / DELETE
    // ========================================================
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        $childId = (int) ($_POST['child_id'] ?? 0);
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $dob = trim((string) ($_POST['dob'] ?? ''));
        $genderInput = trim((string) ($_POST['gender'] ?? ''));
        $religion = trim((string) ($_POST['religion'] ?? ''));
        $bcNumber = trim(
            (string) ($_POST['birth_certificate_no'] ?? '')
        );
        $relationshipInput = trim(
            (string) ($_POST['relationship'] ?? '')
        );

        $isPrimary = (
            isset($_POST['is_primary_guardian']) &&
            $_POST['is_primary_guardian'] === '1'
        ) ? 1 : 0;

        // The current HTML sends display words, while the schema stores
        // one-character codes. Normalize them here.
        $genderMap = [
            'Male' => 'M',
            'Female' => 'F',
            'M' => 'M',
            'F' => 'F'
        ];

        $relationshipMap = [
            'Mother' => 'M',
            'Father' => 'F',
            'Guardian' => 'G',
            'M' => 'M',
            'F' => 'F',
            'G' => 'G'
        ];

        $gender = $genderMap[$genderInput] ?? '';
        $relationship =
            $relationshipMap[$relationshipInput] ?? '';

        $allowedReligions = ['B', 'C', 'M', 'H', 'O'];

        if ($action === 'add' || $action === 'edit') {
            if (
                $firstName === '' ||
                $lastName === '' ||
                $dob === '' ||
                $gender === '' ||
                !in_array($religion, $allowedReligions, true) ||
                $bcNumber === '' ||
                $relationship === ''
            ) {
                samsJsonError(
                    'Please fill all required fields.',
                    422
                );
            }

            if (strlen($firstName) > 25 || strlen($lastName) > 30) {
                samsJsonError(
                    'Child name is longer than the database allows.',
                    422
                );
            }

            // Current schema stores a maximum of 6 characters.
            if (strlen($bcNumber) > 6) {
                samsJsonError(
                    'Birth certificate number cannot exceed 6 characters.',
                    422
                );
            }

            $dobDate = DateTime::createFromFormat('Y-m-d', $dob);

            if (
                !$dobDate ||
                $dobDate->format('Y-m-d') !== $dob
            ) {
                samsJsonError(
                    'Invalid date of birth.',
                    422
                );
            }
        }

        // ----------------------------------------------------
        // CREATE
        // ----------------------------------------------------
        if ($action === 'add') {
            $conn->begin_transaction();

            try {
                $stmtChild = $conn->prepare("
                    INSERT INTO child
                    (
                        first_name,
                        last_name,
                        gender,
                        religion,
                        birth_certificate_no,
                        dob,
                        is_deleted,
                        created_at
                    )
                    VALUES (?, ?, ?, ?, ?, ?, 0, NOW())
                ");

                $stmtChild->bind_param(
                    'ssssss',
                    $firstName,
                    $lastName,
                    $gender,
                    $religion,
                    $bcNumber,
                    $dob
                );

                $stmtChild->execute();
                $newChildId = $stmtChild->insert_id;
                $stmtChild->close();

                $stmtRelation = $conn->prepare("
                    INSERT INTO applicant_child
                    (
                        child_id,
                        applicant_id,
                        relationship,
                        is_primary_guardian
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $stmtRelation->bind_param(
                    'iisi',
                    $newChildId,
                    $applicantId,
                    $relationship,
                    $isPrimary
                );

                $stmtRelation->execute();
                $stmtRelation->close();

                $conn->commit();

                samsJsonSuccess(
                    null,
                    'Child added successfully.',
                    ['child_id' => $newChildId]
                );

            } catch (Throwable $e) {
                $conn->rollback();

                if (
                    $e instanceof mysqli_sql_exception &&
                    (int) $e->getCode() === 1062
                ) {
                    samsJsonError(
                        'A child with this birth certificate number already exists.',
                        409
                    );
                }

                throw $e;
            }
        }

        // ----------------------------------------------------
        // UPDATE
        // ----------------------------------------------------
        if ($action === 'edit') {
            if ($childId <= 0) {
                samsJsonError('Invalid child ID.', 422);
            }

            $checkStmt = $conn->prepare("
                SELECT 1
                FROM applicant_child ac
                INNER JOIN child c
                    ON ac.child_id = c.id
                WHERE ac.child_id = ?
                  AND ac.applicant_id = ?
                  AND c.is_deleted = 0
                LIMIT 1
            ");

            $checkStmt->bind_param(
                'ii',
                $childId,
                $applicantId
            );

            $checkStmt->execute();
            $isOwner =
                $checkStmt->get_result()->num_rows > 0;
            $checkStmt->close();

            if (!$isOwner) {
                samsJsonError('Unauthorized action.', 403);
            }

            $conn->begin_transaction();

            try {
                $stmtChild = $conn->prepare("
                    UPDATE child
                    SET
                        first_name = ?,
                        last_name = ?,
                        gender = ?,
                        religion = ?,
                        birth_certificate_no = ?,
                        dob = ?,
                        updated_at = NOW()
                    WHERE id = ?
                      AND is_deleted = 0
                ");

                $stmtChild->bind_param(
                    'ssssssi',
                    $firstName,
                    $lastName,
                    $gender,
                    $religion,
                    $bcNumber,
                    $dob,
                    $childId
                );

                $stmtChild->execute();
                $stmtChild->close();

                $stmtRelation = $conn->prepare("
                    UPDATE applicant_child
                    SET
                        relationship = ?,
                        is_primary_guardian = ?
                    WHERE child_id = ?
                      AND applicant_id = ?
                ");

                $stmtRelation->bind_param(
                    'siii',
                    $relationship,
                    $isPrimary,
                    $childId,
                    $applicantId
                );

                $stmtRelation->execute();
                $stmtRelation->close();

                $conn->commit();

                samsJsonSuccess(
                    null,
                    'Child updated successfully.'
                );

            } catch (Throwable $e) {
                $conn->rollback();

                if (
                    $e instanceof mysqli_sql_exception &&
                    (int) $e->getCode() === 1062
                ) {
                    samsJsonError(
                        'Another child already uses this birth certificate number.',
                        409
                    );
                }

                throw $e;
            }
        }

        // ----------------------------------------------------
        // SOFT DELETE
        // ----------------------------------------------------
        if ($action === 'delete') {
            if ($childId <= 0) {
                samsJsonError('Invalid child ID.', 422);
            }

            $checkStmt = $conn->prepare("
                SELECT
                    COUNT(*) AS guardian_count
                FROM applicant_child ac
                INNER JOIN child c
                    ON ac.child_id = c.id
                WHERE ac.child_id = ?
                  AND c.is_deleted = 0
            ");

            $checkStmt->bind_param('i', $childId);
            $checkStmt->execute();

            $guardianCount = (int) (
                $checkStmt
                    ->get_result()
                    ->fetch_assoc()['guardian_count'] ?? 0
            );

            $checkStmt->close();

            $ownerStmt = $conn->prepare("
                SELECT 1
                FROM applicant_child
                WHERE child_id = ?
                  AND applicant_id = ?
                LIMIT 1
            ");

            $ownerStmt->bind_param(
                'ii',
                $childId,
                $applicantId
            );

            $ownerStmt->execute();
            $isOwner =
                $ownerStmt->get_result()->num_rows > 0;
            $ownerStmt->close();

            if (!$isOwner) {
                samsJsonError('Unauthorized action.', 403);
            }

            // !! STUDY NOTE !!
            // child.is_deleted belongs to the child globally.
            // If multiple guardians are linked, soft-deleting the child
            // would hide it from every guardian. The current schema has
            // no soft-delete column on applicant_child, so we prevent
            // that unsafe global deletion.
            if ($guardianCount > 1) {
                samsJsonError(
                    'This child is linked to another guardian and cannot be removed globally with the current schema.',
                    409
                );
            }

            $stmt = $conn->prepare("
                UPDATE child
                SET
                    is_deleted = 1,
                    deleted_at = NOW(),
                    updated_at = NOW()
                WHERE id = ?
                  AND is_deleted = 0
            ");

            $stmt->bind_param('i', $childId);
            $stmt->execute();
            $stmt->close();

            samsJsonSuccess(
                null,
                'Child removed successfully.'
            );
        }
    }

    samsJsonError('Invalid request endpoint.', 400);

} catch (mysqli_sql_exception $e) {
    error_log('Children database error: ' . $e->getMessage());
    samsJsonError('Unable to process child data.', 500);

} catch (Throwable $e) {
    error_log('Children error: ' . $e->getMessage());
    samsJsonError('An unexpected error occurred.', 500);
}
