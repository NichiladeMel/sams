<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/ApplicantDashboard.php';

class ApplicantController
{
    public function me(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, nic, full_name, phone, address, email
             FROM applicant
             WHERE id = :id AND is_deleted = FALSE'
        );
        $stmt->execute(['id' => $payload['sub']]);
        $applicant = $stmt->fetch();

        if (!$applicant) {
            // Token was valid, but the account behind it no longer exists — deleted after the token was issued.
            Response::json(404, false, null, 'Applicant not found.');
            return;
        }

        Response::json(200, true, $applicant, 'Applicant profile retrieved.');
    }

    public function getDashboard(): void
    {
        // Require a valid Applicant account.
        $payload = AuthMiddleware::requireRole('applicant');

        if ($payload === null) {
            return;
        }

        // Validate the applicant ID supplied by the verified token.
        $applicantId = filter_var(
            $payload['sub'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($applicantId === false || $applicantId === null) {
            Response::json(
                401,
                false,
                null,
                'Invalid applicant session.'
            );
            return;
        }

        try {
            // Delegate all Dashboard database queries to the Model.
            $dashboard = ApplicantDashboard::findByApplicantId(
                $applicantId
            );

            if ($dashboard === null) {
                Response::json(
                    404,
                    false,
                    null,
                    'Applicant not found.'
                );
                return;
            }

            // Return the standard SAMS API response.
            Response::json(
                200,
                true,
                $dashboard,
                'Dashboard data retrieved.'
            );

        } catch (PDOException $exception) {
            // Log technical information without exposing SQL errors.
            error_log(
                'Applicant dashboard query failed: ' .
                $exception->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load dashboard data.'
            );
        }
    }


    // ============================================================
    // PROFILE - GET
    // ============================================================
    public function getProfile(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = $payload['sub'];
        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'SELECT
                    nic,
                    full_name,
                    phone,
                    address,
                    email,
                    is_active,
                    verification_status,
                    email_verified_at,
                    phone_verified_at,
                    created_at,
                    updated_at
                 FROM applicant
                 WHERE id = :id
                   AND is_deleted = FALSE
                 LIMIT 1'
            );

            $stmt->execute(['id' => $applicantId]);
            $applicant = $stmt->fetch();

            if (!$applicant) {
                Response::json(404, false, null, 'Profile not found.');
                return;
            }

            $applicant['is_active'] = (int) $applicant['is_active'];

            $applicant['created_at'] = $applicant['created_at']
                ? date('d F Y', strtotime((string) $applicant['created_at']))
                : '-';

            $applicant['updated_at'] = $applicant['updated_at']
                ? date('d F Y', strtotime((string) $applicant['updated_at']))
                : 'Never updated';

            Response::json(200, true, $applicant, 'Profile retrieved successfully.');

        } catch (\PDOException $e) {
            error_log('Profile database error: ' . $e->getMessage());
            Response::json(500, false, null, 'Unable to load profile data.');
        }
    }

    // ============================================================
    // PROFILE - UPDATE
    // ============================================================
    public function updateProfile(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = $payload['sub'];

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));

        if (
            $fullName === '' ||
            $phone === '' ||
            $email === '' ||
            $address === ''
        ) {
            Response::json(422, false, null, 'All fields are required.');
            return;
        }

        if (strlen($fullName) > 150) {
            Response::json(422, false, null, 'Full name is too long.');
            return;
        }

        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            Response::json(422, false, null, 'Phone number must contain exactly 10 digits.');
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::json(422, false, null, 'Invalid email format.');
            return;
        }

        if (strlen($email) > 150 || strlen($address) > 255) {
            Response::json(422, false, null, 'Email or address is longer than the database allows.');
            return;
        }

        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'UPDATE applicant
                 SET
                    full_name = :full_name,
                    phone = :phone,
                    email = :email,
                    address = :address,
                    updated_at = NOW()
                 WHERE id = :id
                   AND is_deleted = FALSE'
            );

            $stmt->execute([
                'full_name' => $fullName,
                'phone' => $phone,
                'email' => $email,
                'address' => $address,
                'id' => $applicantId,
            ]);

            Response::json(200, true, null, 'Profile updated successfully.');

        } catch (\PDOException $e) {
            error_log('Profile update database error: ' . $e->getMessage());
            Response::json(500, false, null, 'Unable to update profile.');
        }
    }

    // ============================================================
    // PROFILE - CHANGE PASSWORD
    // ============================================================
    public function changePassword(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = $payload['sub'];

        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (
            $currentPassword === '' ||
            $newPassword === '' ||
            $confirmPassword === ''
        ) {
            Response::json(422, false, null, 'Passwords cannot be empty.');
            return;
        }

        if ($newPassword !== $confirmPassword) {
            Response::json(422, false, null, 'New passwords do not match.');
            return;
        }

        if (strlen($newPassword) < 8) {
            Response::json(422, false, null, 'New password must be at least 8 characters.');
            return;
        }

        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'SELECT password_hash
                 FROM applicant
                 WHERE id = :id
                   AND is_deleted = FALSE
                 LIMIT 1'
            );

            $stmt->execute(['id' => $applicantId]);
            $applicant = $stmt->fetch();

            if (
                !$applicant ||
                !password_verify(
                    $currentPassword,
                    (string) $applicant['password_hash']
                )
            ) {
                Response::json(403, false, null, 'Incorrect current password.');
                return;
            }

            $newHash = password_hash(
                $newPassword,
                PASSWORD_BCRYPT,
                ['cost' => 12]
            );

            $stmt = $pdo->prepare(
                'UPDATE applicant
                 SET
                    password_hash = :password_hash,
                    updated_at = NOW()
                 WHERE id = :id
                   AND is_deleted = FALSE'
            );

            $stmt->execute([
                'password_hash' => $newHash,
                'id' => $applicantId,
            ]);

            // !! Clear this browser's tokens; all old JWTs are now invalid.
            $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            foreach (['auth_token' => true, 'sams_csrf' => false] as $name => $httpOnly) {
                setcookie($name, '', [
                    'expires' => time() - 3600,
                    'path' => '/',
                    'httponly' => $httpOnly,
                    'secure' => $secure,
                    'samesite' => 'Lax',
                ]);
            }
            Response::json(200, true, null, 'Password changed. Please sign in again.');

        } catch (\PDOException $e) {
            error_log('Password change database error: ' . $e->getMessage());
            Response::json(500, false, null, 'Unable to change password.');
        }
    }

    // ============================================================
    // CHILDREN - GET LIST
    // ============================================================
    public function getChildren(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = (int) $payload['sub'];
        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'SELECT
                    c.id,
                    c.first_name,
                    c.last_name,

                    CASE c.gender
                        WHEN \'M\' THEN \'Male\'
                        WHEN \'F\' THEN \'Female\'
                        ELSE c.gender
                    END AS gender,

                    c.religion,
                    c.birth_certificate_no,
                    c.dob,

                    CASE ac.relationship
                        WHEN \'M\' THEN \'Mother\'
                        WHEN \'F\' THEN \'Father\'
                        WHEN \'G\' THEN \'Guardian\'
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

                 WHERE ac.applicant_id = :applicant_id
                   AND c.is_deleted = 0

                 ORDER BY c.created_at DESC, c.id DESC'
            );

            $stmt->execute([
                'applicant_id' => $applicantId,
            ]);

            $children = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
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

            Response::json(
                200,
                true,
                $children,
                'Children retrieved successfully.'
            );

        } catch (\PDOException $e) {
            error_log('Children database error: ' . $e->getMessage());
            Response::json(
                500,
                false,
                null,
                'Unable to load children.'
            );
        }
    }

    // ============================================================
    // CHILDREN - CREATE / UPDATE / DELETE
    // ============================================================
    public function manageChild(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = (int) $payload['sub'];
        $action = trim((string) ($_POST['action'] ?? ''));
        $childId = (int) ($_POST['child_id'] ?? 0);

        if (!in_array($action, ['add', 'edit', 'delete'], true)) {
            Response::json(400, false, null, 'Invalid child action.');
            return;
        }

        $pdo = Database::connect();

        // --------------------------------------------------------
        // DELETE
        // --------------------------------------------------------
        if ($action === 'delete') {
            if ($childId <= 0) {
                Response::json(422, false, null, 'Invalid child ID.');
                return;
            }

            try {
                // Verify that this child belongs to the logged-in Applicant.
                $ownerStmt = $pdo->prepare(
                    'SELECT 1
                     FROM applicant_child
                     WHERE child_id = :child_id
                       AND applicant_id = :applicant_id
                     LIMIT 1'
                );

                $ownerStmt->execute([
                    'child_id' => $childId,
                    'applicant_id' => $applicantId,
                ]);

                if (!$ownerStmt->fetchColumn()) {
                    Response::json(403, false, null, 'Unauthorized action.');
                    return;
                }

                // child.is_deleted belongs to the child globally. If more than
                // one guardian is linked, deleting it would hide the child from
                // every guardian, so preserve the old safety rule.
                $countStmt = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM applicant_child ac
                     INNER JOIN child c
                        ON ac.child_id = c.id
                     WHERE ac.child_id = :child_id
                       AND c.is_deleted = 0'
                );

                $countStmt->execute([
                    'child_id' => $childId,
                ]);

                // !! Preserve submitted application history. Removing a child
                // would hide its applications from applicant-facing queries.
                $applicationStmt = $pdo->prepare(
                    'SELECT 1
                     FROM application
                     WHERE child_id = :child_id
                       AND is_deleted = 0
                     LIMIT 1'
                );
                $applicationStmt->execute(['child_id' => $childId]);
                if ($applicationStmt->fetchColumn()) {
                    Response::json(
                        409,
                        false,
                        null,
                        'This child has an existing application and cannot be removed.'
                    );
                    return;
                }

                $guardianCount = (int) $countStmt->fetchColumn();

                if ($guardianCount > 1) {
                    Response::json(
                        409,
                        false,
                        null,
                        'This child is linked to another guardian and cannot be removed globally with the current schema.'
                    );
                    return;
                }

                $stmt = $pdo->prepare(
                    'UPDATE child
                     SET
                        is_deleted = 1,
                        deleted_at = NOW(),
                        updated_at = NOW()
                     WHERE id = :child_id
                       AND is_deleted = 0'
                );

                $stmt->execute([
                    'child_id' => $childId,
                ]);

                Response::json(
                    200,
                    true,
                    null,
                    'Child removed successfully.'
                );

            } catch (\PDOException $e) {
                error_log('Child delete database error: ' . $e->getMessage());
                Response::json(
                    500,
                    false,
                    null,
                    'Unable to remove child.'
                );
            }

            return;
        }

        // --------------------------------------------------------
        // ADD / EDIT INPUT + VALIDATION
        // --------------------------------------------------------
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $dob = trim((string) ($_POST['dob'] ?? ''));
        $genderInput = trim((string) ($_POST['gender'] ?? ''));
        $religion = trim((string) ($_POST['religion'] ?? ''));
        $bcNumber = trim((string) ($_POST['birth_certificate_no'] ?? ''));
        $relationshipInput = trim((string) ($_POST['relationship'] ?? ''));

        $isPrimary = (
            isset($_POST['is_primary_guardian']) &&
            $_POST['is_primary_guardian'] === '1'
        ) ? 1 : 0;

        // The UI sends display words; the database stores one-character codes.
        $genderMap = [
            'Male' => 'M',
            'Female' => 'F',
            'M' => 'M',
            'F' => 'F',
        ];

        $relationshipMap = [
            'Mother' => 'M',
            'Father' => 'F',
            'Guardian' => 'G',
            'M' => 'M',
            'F' => 'F',
            'G' => 'G',
        ];

        $gender = $genderMap[$genderInput] ?? '';
        $relationship = $relationshipMap[$relationshipInput] ?? '';
        $allowedReligions = ['B', 'C', 'M', 'H', 'O'];

        if (
            $firstName === '' ||
            $lastName === '' ||
            $dob === '' ||
            $gender === '' ||
            !in_array($religion, $allowedReligions, true) ||
            $bcNumber === '' ||
            $relationship === ''
        ) {
            Response::json(
                422,
                false,
                null,
                'Please fill all required fields.'
            );
            return;
        }

        if (strlen($firstName) > 25 || strlen($lastName) > 30) {
            Response::json(
                422,
                false,
                null,
                'Child name is longer than the database allows.'
            );
            return;
        }

        if (strlen($bcNumber) > 6) {
            Response::json(
                422,
                false,
                null,
                'Birth certificate number cannot exceed 6 characters.'
            );
            return;
        }

        $dobDate = \DateTime::createFromFormat('Y-m-d', $dob);

        if (
            !$dobDate ||
            $dobDate->format('Y-m-d') !== $dob
        ) {
            Response::json(422, false, null, 'Invalid date of birth.');
            return;
        }

        // --------------------------------------------------------
        // CREATE
        // --------------------------------------------------------
        if ($action === 'add') {
            try {
                $pdo->beginTransaction();

                $stmtChild = $pdo->prepare(
                    'INSERT INTO child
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
                    VALUES
                    (
                        :first_name,
                        :last_name,
                        :gender,
                        :religion,
                        :birth_certificate_no,
                        :dob,
                        0,
                        NOW()
                    )'
                );

                $stmtChild->execute([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'gender' => $gender,
                    'religion' => $religion,
                    'birth_certificate_no' => $bcNumber,
                    'dob' => $dob,
                ]);

                $newChildId = (int) $pdo->lastInsertId();

                $stmtRelation = $pdo->prepare(
                    'INSERT INTO applicant_child
                    (
                        child_id,
                        applicant_id,
                        relationship,
                        is_primary_guardian
                    )
                    VALUES
                    (
                        :child_id,
                        :applicant_id,
                        :relationship,
                        :is_primary_guardian
                    )'
                );

                $stmtRelation->execute([
                    'child_id' => $newChildId,
                    'applicant_id' => $applicantId,
                    'relationship' => $relationship,
                    'is_primary_guardian' => $isPrimary,
                ]);

                $pdo->commit();

                Response::json(
                    201,
                    true,
                    ['child_id' => $newChildId],
                    'Child added successfully.'
                );

            } catch (\PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $driverCode = (int) ($e->errorInfo[1] ?? 0);

                if ($driverCode === 1062) {
                    Response::json(
                        409,
                        false,
                        null,
                        'A child with this birth certificate number already exists.'
                    );
                    return;
                }

                error_log('Child create database error: ' . $e->getMessage());
                Response::json(
                    500,
                    false,
                    null,
                    'Unable to add child.'
                );
            }

            return;
        }

        // --------------------------------------------------------
        // UPDATE
        // --------------------------------------------------------
        if ($childId <= 0) {
            Response::json(422, false, null, 'Invalid child ID.');
            return;
        }

        try {
            $checkStmt = $pdo->prepare(
                'SELECT 1
                 FROM applicant_child ac
                 INNER JOIN child c
                    ON ac.child_id = c.id
                 WHERE ac.child_id = :child_id
                   AND ac.applicant_id = :applicant_id
                   AND c.is_deleted = 0
                 LIMIT 1'
            );

            $checkStmt->execute([
                'child_id' => $childId,
                'applicant_id' => $applicantId,
            ]);

            if (!$checkStmt->fetchColumn()) {
                Response::json(403, false, null, 'Unauthorized action.');
                return;
            }

            $pdo->beginTransaction();

            $stmtChild = $pdo->prepare(
                'UPDATE child
                 SET
                    first_name = :first_name,
                    last_name = :last_name,
                    gender = :gender,
                    religion = :religion,
                    birth_certificate_no = :birth_certificate_no,
                    dob = :dob,
                    updated_at = NOW()
                 WHERE id = :child_id
                   AND is_deleted = 0'
            );

            $stmtChild->execute([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'gender' => $gender,
                'religion' => $religion,
                'birth_certificate_no' => $bcNumber,
                'dob' => $dob,
                'child_id' => $childId,
            ]);

            $stmtRelation = $pdo->prepare(
                'UPDATE applicant_child
                 SET
                    relationship = :relationship,
                    is_primary_guardian = :is_primary_guardian
                 WHERE child_id = :child_id
                   AND applicant_id = :applicant_id'
            );

            $stmtRelation->execute([
                'relationship' => $relationship,
                'is_primary_guardian' => $isPrimary,
                'child_id' => $childId,
                'applicant_id' => $applicantId,
            ]);

            $pdo->commit();

            Response::json(
                200,
                true,
                null,
                'Child updated successfully.'
            );

        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $driverCode = (int) ($e->errorInfo[1] ?? 0);

            if ($driverCode === 1062) {
                Response::json(
                    409,
                    false,
                    null,
                    'Another child already uses this birth certificate number.'
                );
                return;
            }

            error_log('Child update database error: ' . $e->getMessage());
            Response::json(
                500,
                false,
                null,
                'Unable to update child.'
            );
        }
    }


    // ============================================================
    // NOTIFICATIONS - GET LIST
    // ============================================================
    public function getNotifications(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = (int) $payload['sub'];
        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'SELECT
                    n.id AS notification_id,
                    n.timestamp,
                    n.event_trigger,
                    n.message,
                    n.application_id,
                    c.first_name,
                    c.last_name

                 FROM notification_log n

                 INNER JOIN application a
                    ON n.application_id = a.application_id

                 INNER JOIN child c
                    ON a.child_id = c.id

                 INNER JOIN applicant_child ac
                    ON c.id = ac.child_id

                 WHERE ac.applicant_id = :applicant_id
                   AND a.is_deleted = 0
                   AND c.is_deleted = 0

                 ORDER BY n.timestamp DESC'
            );

            $stmt->execute([
                'applicant_id' => $applicantId,
            ]);

            $notifications = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $rawTrigger = strtolower(
                    (string) ($row['event_trigger'] ?? '')
                );

                $friendlyType = 'General';

                if (
                    str_contains($rawTrigger, 'submit') ||
                    str_contains($rawTrigger, 'application')
                ) {
                    $friendlyType = 'Application';

                } elseif (
                    str_contains($rawTrigger, 'document') ||
                    str_contains($rawTrigger, 'verif')
                ) {
                    $friendlyType = 'Document Verification';

                } elseif (str_contains($rawTrigger, 'interview')) {
                    $friendlyType = 'Interview';

                } elseif (
                    str_contains($rawTrigger, 'result') ||
                    str_contains($rawTrigger, 'list')
                ) {
                    $friendlyType = 'Result';

                } elseif (str_contains($rawTrigger, 'enroll')) {
                    $friendlyType = 'Enrollment';

                } elseif (str_contains($rawTrigger, 'appeal')) {
                    $friendlyType = 'Appeal';
                }

                $notifications[] = [
                    'notification_id' =>
                        (int) $row['notification_id'],

                    'message' =>
                        (string) $row['message'],

                    'event_trigger' =>
                        (string) $row['event_trigger'],

                    'friendly_type' => $friendlyType,

                    'formatted_date' => date(
                        'd M Y, h:i A',
                        strtotime((string) $row['timestamp'])
                    ),

                    // !! Machine-readable timestamp for reliable date filters.
                    'timestamp' => (string) $row['timestamp'],

                    'application_id' =>
                        (int) $row['application_id'],

                    'child_name' => trim(
                        (string) $row['first_name'] . ' ' .
                        (string) $row['last_name']
                    ),
                ];
            }

            Response::json(
                200,
                true,
                $notifications,
                'Notifications retrieved successfully.'
            );

        } catch (\PDOException $e) {
            error_log(
                'Notifications database error: ' . $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load notifications.'
            );
        }
    }


    // ============================================================
    // APPLICATIONS - GET LIST
    // ============================================================
    public function getApplications(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = (int) $payload['sub'];
        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'SELECT
                    a.application_id,
                    a.created_at,
                    a.submitted_at,
                    a.updated_at,
                    a.enrolled_institution_id,
                    c.first_name,
                    c.last_name,
                    at.title AS round_name,
                    ar.is_admission_round_complete,

                    EXISTS (
                        SELECT 1
                        FROM enrollment e
                        WHERE e.application_id = a.application_id
                    ) AS has_enrollment

                 FROM application a
                 INNER JOIN child c
                    ON a.child_id = c.id
                 INNER JOIN applicant_child ac
                    ON c.id = ac.child_id
                 INNER JOIN admission_round ar
                    ON a.admission_round_id = ar.admission_round_id
                 INNER JOIN application_template at
                    ON ar.application_template_id = at.id

                 WHERE ac.applicant_id = :applicant_id
                   AND a.is_deleted = 0
                   AND c.is_deleted = 0
                   AND ar.is_deleted = 0
                   AND at.is_deleted = 0

                 ORDER BY a.created_at DESC, a.application_id DESC'
            );

            $stmt->execute([
                'applicant_id' => $applicantId,
            ]);

            $applications = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $applicationId = (int) $row['application_id'];
                $status = 'Under Review';

                if ($row['submitted_at'] === null) {
                    $status = 'Draft';

                } elseif (
                    !empty($row['enrolled_institution_id']) ||
                    (int) $row['has_enrollment'] === 1
                ) {
                    $status = 'Enrolled';

                } elseif ((int) $row['is_admission_round_complete'] === 1) {
                    $status = 'Completed';
                }

                $prefStmt = $pdo->prepare(
                    'SELECT i.name
                     FROM institution_preference ip
                     INNER JOIN institution i
                        ON ip.institution_id = i.institution_id
                     WHERE ip.application_id = :application_id
                       AND i.is_deleted = 0
                     ORDER BY ip.preference_number ASC'
                );

                $prefStmt->execute([
                    'application_id' => $applicationId,
                ]);

                $preferences = [];

                foreach ($prefStmt->fetchAll(PDO::FETCH_ASSOC) as $prefRow) {
                    $preferences[] = (string) $prefRow['name'];
                }

                $submittedDate = $row['submitted_at']
                    ? date('d M Y', strtotime((string) $row['submitted_at']))
                    : null;

                $updatedSource = $row['updated_at'] ?: $row['created_at'];

                $updatedDate = $updatedSource
                    ? date('d M Y, h:i A', strtotime((string) $updatedSource))
                    : null;

                $applications[] = [
                    'application_id' => $applicationId,
                    'child_name' => trim(
                        (string) $row['first_name'] . ' ' .
                        (string) $row['last_name']
                    ),
                    'round_name' => (string) $row['round_name'],
                    'submitted_date' => $submittedDate,
                    'last_updated' => $updatedDate,
                    'status' => $status,
                    'preferences' => $preferences,
                ];
            }

            Response::json(
                200,
                true,
                $applications,
                'Applications retrieved successfully.'
            );

        } catch (\PDOException $e) {
            error_log(
                'Applications database error: ' . $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load applications.'
            );
        }
    }

    /**
     * Return one complete application owned by the authenticated Applicant.
     */
    public function viewApplication(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return;
        }

        $applicantId = (int) ($payload['sub'] ?? 0);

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
            Response::json(
                400,
                false,
                null,
                'Invalid Application ID.'
            );
            return;
        }

        $pdo = Database::connect();

        try {
            // Confirm that this application belongs to a child linked to
            // the currently authenticated Applicant.
            $ownershipStmt = $pdo->prepare(
                'SELECT 1
                 FROM application a
                 INNER JOIN child c
                    ON a.child_id = c.id
                 INNER JOIN applicant_child ac
                    ON c.id = ac.child_id
                 WHERE a.application_id = :application_id
                   AND ac.applicant_id = :applicant_id
                   AND a.is_deleted = 0
                   AND c.is_deleted = 0
                 LIMIT 1'
            );

            $ownershipStmt->execute([
                'application_id' => $applicationId,
                'applicant_id' => $applicantId,
            ]);

            if (!$ownershipStmt->fetchColumn()) {
                Response::json(
                    404,
                    false,
                    null,
                    'Application not found or access denied.'
                );
                return;
            }

            $result = [
                'summary' => [],
                'child' => [],
                'preferences' => [],
                'categories' => [],
                'responses' => [
                    'data_fields' => [],
                    'document_fields' => [],
                ],
            ];

            // ------------------------------------------------------------
            // Application summary + child information
            // ------------------------------------------------------------
            $infoStmt = $pdo->prepare(
                'SELECT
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
                 WHERE a.application_id = :application_id
                   AND a.is_deleted = 0
                 LIMIT 1'
            );

            $infoStmt->execute([
                'application_id' => $applicationId,
            ]);

            $info = $infoStmt->fetch(PDO::FETCH_ASSOC);

            if (!$info) {
                Response::json(
                    404,
                    false,
                    null,
                    'Application details could not be found.'
                );
                return;
            }

            $status = 'Under Review';

            if (empty($info['submitted_at'])) {
                $status = 'Draft';

            } elseif (!empty($info['enrolled_institution_id'])) {
                $status = 'Enrolled';

            } elseif ((int) $info['is_admission_round_complete'] === 1) {
                $status = 'Round Completed';
            }

            $result['summary'] = [
                'application_id' => (int) $info['application_id'],
                'admission_round_id' => (int) $info['admission_round_id'],
                'round_name' => (string) ($info['round_name'] ?? ''),
                'status' => $status,
                'created_at' => $info['created_at'],
                'submitted_at' => $info['submitted_at'],
                'updated_at' => $info['updated_at'],
                'applications_open_date' => $info['applications_open_date'],
                'applications_close_date' => $info['applications_close_date'],
            ];

            $gender = $info['gender'];

            if ($gender === 'M') {
                $gender = 'Male';
            } elseif ($gender === 'F') {
                $gender = 'Female';
            }

            $result['child'] = [
                'first_name' => (string) $info['first_name'],
                'last_name' => (string) $info['last_name'],
                'full_name' => trim(
                    (string) $info['first_name'] . ' ' .
                    (string) $info['last_name']
                ),
                'dob' => $info['dob'],
                'gender' => $gender,
                'religion_code' => $info['religion_code'],
                'religion' => $info['religion_label'],
                'birth_certificate_no' => $info['birth_certificate_no'],
            ];

            // ------------------------------------------------------------
            // School preferences
            // ------------------------------------------------------------
            $preferenceStmt = $pdo->prepare(
                'SELECT
                    p.institution_id,
                    p.preference_number,
                    p.status,
                    i.name AS institution_name
                 FROM institution_preference p
                 INNER JOIN institution i
                    ON p.institution_id = i.institution_id
                 WHERE p.application_id = :application_id
                   AND i.is_deleted = 0
                 ORDER BY p.preference_number ASC'
            );

            $preferenceStmt->execute([
                'application_id' => $applicationId,
            ]);

            foreach ($preferenceStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result['preferences'][] = [
                    'institution_id' => (int) $row['institution_id'],
                    'preference_number' => (int) $row['preference_number'],
                    'institution_name' => (string) $row['institution_name'],
                    'status' => $row['status'],
                ];
            }

            // ------------------------------------------------------------
            // Selected application categories
            // ------------------------------------------------------------
            $categoryStmt = $pdo->prepare(
                'SELECT
                    c.id AS category_id,
                    c.name,
                    c.description,
                    ac.score
                 FROM application_category ac
                 INNER JOIN category c
                    ON ac.category_id = c.id
                 WHERE ac.application_id = :application_id
                   AND c.is_deleted = 0
                 ORDER BY c.id ASC'
            );

            $categoryStmt->execute([
                'application_id' => $applicationId,
            ]);

            foreach ($categoryStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result['categories'][] = [
                    'category_id' => (int) $row['category_id'],
                    'name' => (string) $row['name'],
                    'description' => $row['description'],
                    'score' => $row['score'],
                ];
            }

            // ------------------------------------------------------------
            // Application responses
            // ------------------------------------------------------------
            // The current schema uses the composite key
            // (application_id, field_id). There is no response_id column.
            $responseStmt = $pdo->prepare(
                'SELECT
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
                 WHERE res.application_id = :application_id
                   AND f.is_deleted = 0
                 ORDER BY
                    f.field_order ASC,
                    f.field_id ASC'
            );

            $responseStmt->execute([
                'application_id' => $applicationId,
            ]);

            foreach ($responseStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if ($row['field_type'] === 'data') {
                    $result['responses']['data_fields'][] = [
                        'field_id' => (int) $row['field_id'],
                        'label' => (string) $row['label'],
                        'description' => $row['description'],
                        'value' => $row['data_value'],
                    ];

                } elseif ($row['field_type'] === 'document') {
                    $hasFile = !empty($row['file_path']);

                    $result['responses']['document_fields'][] = [
                        'field_id' => (int) $row['field_id'],
                        'label' => (string) $row['label'],
                        'description' => $row['description'],
                        'has_file' => $hasFile,
                        'mime_type' => $hasFile
                            ? $row['mime_type']
                            : null,
                        'uploaded_at' => $hasFile
                            ? $row['uploaded_at']
                            : null,
                    ];
                }
            }

            Response::json(
                200,
                true,
                $result,
                'Application details retrieved successfully.'
            );

        } catch (\PDOException $e) {
            error_log(
                'View application database error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load application details.'
            );
        }
    }


    /**
     * Securely stream one uploaded document belonging to an application
     * owned by the authenticated Applicant.
     *
     * Successful responses are binary file responses, so Response::json()
     * is only used for error responses in this method.
     */
    public function viewDocument(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return;
        }

        $applicantId = (int) ($payload['sub'] ?? 0);

        $applicationId = filter_input(
            INPUT_GET,
            'application_id',
            FILTER_VALIDATE_INT
        );

        $fieldId = filter_input(
            INPUT_GET,
            'field_id',
            FILTER_VALIDATE_INT
        );

        if (
            $applicationId === false ||
            $applicationId === null ||
            $applicationId <= 0 ||
            $fieldId === false ||
            $fieldId === null ||
            $fieldId <= 0
        ) {
            Response::json(
                400,
                false,
                null,
                'Invalid document request parameters.'
            );
            return;
        }

        $pdo = Database::connect();

        try {
            // Verify that the application belongs to this Applicant.
            $ownershipStmt = $pdo->prepare(
                'SELECT 1
                 FROM application a
                 INNER JOIN child c
                    ON a.child_id = c.id
                 INNER JOIN applicant_child ac
                    ON a.child_id = ac.child_id
                 WHERE a.application_id = :application_id
                   AND ac.applicant_id = :applicant_id
                   AND a.is_deleted = 0
                   AND c.is_deleted = 0
                 LIMIT 1'
            );

            $ownershipStmt->execute([
                'application_id' => $applicationId,
                'applicant_id' => $applicantId,
            ]);

            if (!$ownershipStmt->fetchColumn()) {
                Response::json(
                    404,
                    false,
                    null,
                    'Document not found or access denied.'
                );
                return;
            }

            $documentStmt = $pdo->prepare(
                'SELECT
                    dr.file_path,
                    dr.mime_type,
                    f.label
                 FROM document_response dr
                 INNER JOIN field f
                    ON dr.field_id = f.field_id
                 WHERE dr.application_id = :application_id
                   AND dr.field_id = :field_id
                   AND f.field_type = \'document\'
                   AND f.is_deleted = 0
                 LIMIT 1'
            );

            $documentStmt->execute([
                'application_id' => $applicationId,
                'field_id' => $fieldId,
            ]);

            $document = $documentStmt->fetch(PDO::FETCH_ASSOC);

            if (!$document || empty($document['file_path'])) {
                Response::json(
                    404,
                    false,
                    null,
                    'Document record not found.'
                );
                return;
            }

            // Documents are stored under the project-level /uploads folder.
            // The Docker document root is /var/www/html (= src/).
            // Two dirname levels return the same path in local deployments.
            $projectRoot = dirname(__DIR__, 2);
            $uploadsRoot = realpath(
                $projectRoot . DIRECTORY_SEPARATOR . 'uploads'
            );

            $relativePath = ltrim(
                str_replace(
                    ['/', '\\'],
                    DIRECTORY_SEPARATOR,
                    (string) $document['file_path']
                ),
                DIRECTORY_SEPARATOR
            );

            $requestedPath =
                $projectRoot .
                DIRECTORY_SEPARATOR .
                $relativePath;

            $absolutePath = realpath($requestedPath);

            if (
                !$absolutePath ||
                !$uploadsRoot ||
                !is_file($absolutePath)
            ) {
                Response::json(
                    404,
                    false,
                    null,
                    'Physical document file is missing.'
                );
                return;
            }

            $allowedPrefix =
                rtrim(
                    $uploadsRoot,
                    DIRECTORY_SEPARATOR
                ) . DIRECTORY_SEPARATOR;

            if (!str_starts_with($absolutePath, $allowedPrefix)) {
                Response::json(
                    403,
                    false,
                    null,
                    'Invalid document path.'
                );
                return;
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo->file($absolutePath);

            $allowedMimeTypes = [
                'application/pdf',
                'image/jpeg',
                'image/png',
            ];

            $mimeType = in_array(
                $detectedMime,
                $allowedMimeTypes,
                true
            )
                ? $detectedMime
                : 'application/octet-stream';

            $fileName = str_replace(
                ['"', "\r", "\n"],
                '',
                basename($absolutePath)
            );

            // Replace the JSON content type set by the API router with the
            // real file type for this binary response.
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . filesize($absolutePath));
            header(
                'Content-Disposition: inline; filename="' .
                $fileName .
                '"'
            );
            header('X-Content-Type-Options: nosniff');
            header(
                'Cache-Control: private, no-store, no-cache, must-revalidate'
            );
            header('Pragma: no-cache');

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            readfile($absolutePath);
            exit;

        } catch (\PDOException $e) {
            error_log(
                'Document viewer database error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load the requested document.'
            );
        }
    }

    // ============================================================
    // CREATE APPLICATION - INITIAL DATA
    // ============================================================
    public function getCreateApplicationData(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return;
        }

        $applicantId = (int) ($payload['sub'] ?? 0);
        $pdo = Database::connect();

        try {
            $result = [
                'round_config' => null,
                'children' => [],
                'schools' => [],
                'categories' => [],
                'form_fields' => [],
                'document_fields' => [],
            ];

            // ----------------------------------------------------
            // A. Current / upcoming admission round
            // ----------------------------------------------------
            $roundStmt = $pdo->query(
                'SELECT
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
                 LIMIT 1'
            );

            $round = $roundStmt->fetch(PDO::FETCH_ASSOC);

            if (!$round) {
                Response::json(
                    404,
                    false,
                    null,
                    'No active or upcoming admission round is available.'
                );
                return;
            }

            $roundId = (int) $round['admission_round_id'];
            $templateId = (int) $round['application_template_id'];

            $result['round_config'] = [
                'admission_round_id' => $roundId,
                'name' => (string) $round['name'],
                'max_school_preferences' =>
                    (int) $round['max_school_preferences'],
                'applications_open_date' => $round['applications_open_date'],
                'applications_close_date' => $round['applications_close_date'],
                'cutoff_dob_lower' => $round['cutoff_dob_lower'],
                'cutoff_dob_upper' => $round['cutoff_dob_upper'],
            ];

            // ----------------------------------------------------
            // B. Applicant children
            // ----------------------------------------------------
            $childStmt = $pdo->prepare(
                'SELECT
                    c.id,
                    c.first_name,
                    c.last_name,
                    c.dob,
                    CASE c.gender
                        WHEN \'M\' THEN \'Male\'
                        WHEN \'F\' THEN \'Female\'
                        ELSE c.gender
                    END AS gender,
                    r.label AS religion
                 FROM child c
                 INNER JOIN applicant_child ac
                    ON c.id = ac.child_id
                 LEFT JOIN religion r
                    ON c.religion = r.code
                 WHERE ac.applicant_id = :applicant_id
                   AND c.is_deleted = 0
                 ORDER BY c.first_name, c.last_name'
            );

            $childStmt->execute([
                'applicant_id' => $applicantId,
            ]);

            foreach ($childStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $row['id'] = (int) $row['id'];
                $result['children'][] = $row;
            }

            // ----------------------------------------------------
            // C. Schools participating in this round
            // ----------------------------------------------------
            $schoolStmt = $pdo->prepare(
                'SELECT DISTINCT
                    i.institution_id AS id,
                    i.name,
                    i.address
                 FROM institution i
                 INNER JOIN institution_admission_round iar
                    ON i.institution_id = iar.institution_id
                 WHERE iar.admission_round_id = :round_id
                   AND iar.is_deleted = 0
                   AND i.is_deleted = 0
                 ORDER BY i.name'
            );

            $schoolStmt->execute([
                'round_id' => $roundId,
            ]);

            foreach ($schoolStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $row['id'] = (int) $row['id'];
                $result['schools'][] = $row;
            }

            // ----------------------------------------------------
            // D. Categories belonging to the round template
            // ----------------------------------------------------
            $categoryStmt = $pdo->prepare(
                'SELECT DISTINCT
                    c.id,
                    c.name
                 FROM category c
                 INNER JOIN form frm
                    ON c.form_id = frm.form_id
                 WHERE frm.application_template_id = :template_id
                   AND c.is_deleted = 0
                   AND frm.is_deleted = 0
                 ORDER BY c.id'
            );

            $categoryStmt->execute([
                'template_id' => $templateId,
            ]);

            foreach ($categoryStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $row['id'] = (int) $row['id'];
                $result['categories'][] = $row;
            }

            // ----------------------------------------------------
            // E. Data fields for the template
            // ----------------------------------------------------
            $dataFieldStmt = $pdo->prepare(
                'SELECT DISTINCT
                    f.field_id AS id,
                    f.label,
                    df.data_type AS type,
                    frm.is_required,
                    f.field_order
                 FROM form frm
                 INNER JOIN form_field ff
                    ON frm.form_id = ff.form_id
                 INNER JOIN field f
                    ON ff.field_id = f.field_id
                 INNER JOIN data_field df
                    ON f.field_id = df.field_id
                 WHERE frm.application_template_id = :template_id
                   AND frm.is_deleted = 0
                   AND f.is_deleted = 0
                   AND f.field_type = \'data\'
                 ORDER BY f.field_order, f.field_id'
            );

            $dataFieldStmt->execute([
                'template_id' => $templateId,
            ]);

            foreach ($dataFieldStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result['form_fields'][] = [
                    'id' => (int) $row['id'],
                    'label' => (string) $row['label'],
                    'type' => (string) $row['type'],
                    'is_required' => (bool) $row['is_required'],
                ];
            }

            // ----------------------------------------------------
            // F. Document fields for the template
            // ----------------------------------------------------
            $documentFieldStmt = $pdo->prepare(
                'SELECT DISTINCT
                    f.field_id AS id,
                    f.label,
                    df.document_type,
                    frm.is_required,
                    f.field_order
                 FROM form frm
                 INNER JOIN form_field ff
                    ON frm.form_id = ff.form_id
                 INNER JOIN field f
                    ON ff.field_id = f.field_id
                 INNER JOIN document_field df
                    ON f.field_id = df.field_id
                 WHERE frm.application_template_id = :template_id
                   AND frm.is_deleted = 0
                   AND f.is_deleted = 0
                   AND f.field_type = \'document\'
                 ORDER BY f.field_order, f.field_id'
            );

            $documentFieldStmt->execute([
                'template_id' => $templateId,
            ]);

            foreach (
                $documentFieldStmt->fetchAll(PDO::FETCH_ASSOC) as $row
            ) {
                $extensions = array_filter(
                    array_map(
                        'trim',
                        explode(',', (string) $row['document_type'])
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

                $result['document_fields'][] = [
                    'id' => (int) $row['id'],
                    'label' => (string) $row['label'],
                    'accepted_types' => $acceptedTypes,
                    'is_required' => (bool) $row['is_required'],
                ];
            }

            Response::json(
                200,
                true,
                $result,
                'Application form data retrieved successfully.'
            );

        } catch (\PDOException $e) {
            error_log(
                'Create application init database error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load application data.'
            );
        }
    }


    // ============================================================
    // CREATE APPLICATION - SUBMIT
    // ============================================================
    public function submitApplication(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return;
        }

        $applicantId = (int) ($payload['sub'] ?? 0);

        $roundId = (int) ($_POST['round_id'] ?? 0);
        $childId = (int) ($_POST['child_id'] ?? 0);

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
            Response::json(
                422,
                false,
                null,
                'Missing required application data.'
            );
            return;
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
            Response::json(
                422,
                false,
                null,
                'Invalid application selection.'
            );
            return;
        }

        $pdo = Database::connect();
        $movedFiles = [];

        try {
            // ----------------------------------------------------
            // Verify round and obtain configuration
            // ----------------------------------------------------
            $roundStmt = $pdo->prepare(
                'SELECT
                    admission_round_id,
                    max_school_preferences,
                    application_template_id,
                    applications_open_date,
                    applications_close_date,
                    cutoff_dob_lower,
                    cutoff_dob_upper,
                    is_admission_round_complete
                 FROM admission_round
                 WHERE admission_round_id = :round_id
                   AND is_deleted = 0
                 LIMIT 1'
            );

            $roundStmt->execute([
                'round_id' => $roundId,
            ]);

            $round = $roundStmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$round ||
                (int) $round['is_admission_round_complete'] === 1
            ) {
                Response::json(
                    422,
                    false,
                    null,
                    'This admission round is not available.'
                );
                return;
            }

            // !! Validate the submission window on the server, not only in JS.
            $today = date('Y-m-d');
            if (
                empty($round['applications_open_date']) ||
                empty($round['applications_close_date']) ||
                $today < $round['applications_open_date'] ||
                $today > $round['applications_close_date']
            ) {
                Response::json(422, false, null, 'Applications are not currently open for this admission round.');
                return;
            }

            $templateId = (int) $round['application_template_id'];
            $maxPreferences = (int) $round['max_school_preferences'];

            if (count($preferences) > $maxPreferences) {
                Response::json(
                    422,
                    false,
                    null,
                    'Too many school preferences were selected.'
                );
                return;
            }

            // ----------------------------------------------------
            // Verify selected child belongs to Applicant
            // ----------------------------------------------------
            $childStmt = $pdo->prepare(
                'SELECT c.dob
                 FROM applicant_child ac
                 INNER JOIN child c
                    ON ac.child_id = c.id
                 WHERE ac.applicant_id = :applicant_id
                   AND ac.child_id = :child_id
                   AND c.is_deleted = 0
                 LIMIT 1'
            );

            $childStmt->execute([
                'applicant_id' => $applicantId,
                'child_id' => $childId,
            ]);

            $childRecord = $childStmt->fetch(PDO::FETCH_ASSOC);
            if (!$childRecord) {
                Response::json(403, false, null, 'Unauthorized child selection.');
                return;
            }

            // !! Check DOB eligibility using round cutoffs, never trust the UI.
            if (
                (isset($round['cutoff_dob_lower']) && $round['cutoff_dob_lower'] !== null && $childRecord['dob'] < $round['cutoff_dob_lower']) ||
                (isset($round['cutoff_dob_upper']) && $round['cutoff_dob_upper'] !== null && $childRecord['dob'] > $round['cutoff_dob_upper'])
            ) {
                Response::json(422, false, null, 'This child does not meet the admission round date-of-birth requirements.');
                return;
            }

            // Prevent duplicate application for same child/round.
            $duplicateStmt = $pdo->prepare(
                'SELECT application_id
                 FROM application
                 WHERE child_id = :child_id
                   AND admission_round_id = :round_id
                   AND is_deleted = 0
                 LIMIT 1'
            );

            $duplicateStmt->execute([
                'child_id' => $childId,
                'round_id' => $roundId,
            ]);

            if ($duplicateStmt->fetchColumn()) {
                Response::json(
                    409,
                    false,
                    null,
                    'An application already exists for this child in this admission round.'
                );
                return;
            }

            // ----------------------------------------------------
            // Verify selected schools
            // ----------------------------------------------------
            $schoolCheckStmt = $pdo->prepare(
                'SELECT 1
                 FROM institution_admission_round iar
                 INNER JOIN institution i
                    ON iar.institution_id = i.institution_id
                 WHERE iar.admission_round_id = :round_id
                   AND iar.institution_id = :institution_id
                   AND iar.is_deleted = 0
                   AND i.is_deleted = 0
                 LIMIT 1'
            );

            foreach ($preferences as $institutionId) {
                $schoolCheckStmt->execute([
                    'round_id' => $roundId,
                    'institution_id' => $institutionId,
                ]);

                if (!$schoolCheckStmt->fetchColumn()) {
                    Response::json(
                        422,
                        false,
                        null,
                        'One or more selected schools are not available for this admission round.'
                    );
                    return;
                }
            }

            // ----------------------------------------------------
            // Verify selected categories
            // ----------------------------------------------------
            $categoryCheckStmt = $pdo->prepare(
                'SELECT 1
                 FROM category c
                 INNER JOIN form frm
                    ON c.form_id = frm.form_id
                 WHERE c.id = :category_id
                   AND frm.application_template_id = :template_id
                   AND c.is_deleted = 0
                   AND frm.is_deleted = 0
                 LIMIT 1'
            );

            foreach ($categories as $categoryId) {
                $categoryCheckStmt->execute([
                    'category_id' => $categoryId,
                    'template_id' => $templateId,
                ]);

                if (!$categoryCheckStmt->fetchColumn()) {
                    Response::json(
                        422,
                        false,
                        null,
                        'One or more selected categories are invalid.'
                    );
                    return;
                }
            }

            // ----------------------------------------------------
            // Get valid fields for this template
            // ----------------------------------------------------
            $validFieldStmt = $pdo->prepare(
                'SELECT DISTINCT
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
                 WHERE frm.application_template_id = :template_id
                   AND frm.is_deleted = 0
                   AND f.is_deleted = 0'
            );

            $validFieldStmt->execute([
                'template_id' => $templateId,
            ]);

            $validFields = [];

            foreach (
                $validFieldStmt->fetchAll(PDO::FETCH_ASSOC) as $field
            ) {
                $validFields[(int) $field['field_id']] = [
                    'type' => (string) $field['field_type'],
                    'required' => (bool) $field['is_required'],
                    'document_type' =>
                        (string) ($field['document_type'] ?? ''),
                ];
            }

            foreach ($details as $fieldId => $value) {
                $fieldId = (int) $fieldId;

                if (
                    !isset($validFields[$fieldId]) ||
                    $validFields[$fieldId]['type'] !== 'data'
                ) {
                    Response::json(
                        422,
                        false,
                        null,
                        'Invalid application data field.'
                    );
                    return;
                }

                if (strlen((string) $value) > 500) {
                    Response::json(
                        422,
                        false,
                        null,
                        'One of the application answers is too long.'
                    );
                    return;
                }
            }

            // ----------------------------------------------------
            // Validate uploaded documents before DB transaction
            // ----------------------------------------------------
            $allowedMimeToExtension = [
                'application/pdf' => 'pdf',
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
            ];

            $maxUploadBytes = 5 * 1024 * 1024;
            $validatedUploads = [];

            foreach ($_FILES as $key => $file) {
                if (!str_starts_with($key, 'document_')) {
                    continue;
                }

                $fieldId = (int) str_replace(
                    'document_',
                    '',
                    $key
                );

                if (
                    !isset($validFields[$fieldId]) ||
                    $validFields[$fieldId]['type'] !== 'document'
                ) {
                    Response::json(
                        422,
                        false,
                        null,
                        'Invalid document field.'
                    );
                    return;
                }

                if (
                    !is_array($file) ||
                    ($file['error'] ?? UPLOAD_ERR_NO_FILE)
                        !== UPLOAD_ERR_OK
                ) {
                    Response::json(
                        422,
                        false,
                        null,
                        'A document upload failed.'
                    );
                    return;
                }

                if ((int) ($file['size'] ?? 0) > $maxUploadBytes) {
                    Response::json(
                        422,
                        false,
                        null,
                        'A document exceeds the 5 MB upload limit.'
                    );
                    return;
                }

                $tmpName = (string) ($file['tmp_name'] ?? '');

                if ($tmpName === '' || !is_uploaded_file($tmpName)) {
                    Response::json(
                        422,
                        false,
                        null,
                        'A document upload is invalid.'
                    );
                    return;
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($tmpName);

                if (
                    !$mimeType ||
                    !isset($allowedMimeToExtension[$mimeType])
                ) {
                    Response::json(
                        422,
                        false,
                        null,
                        'Only PDF, JPG and PNG documents are allowed.'
                    );
                    return;
                }

                $validatedUploads[$fieldId] = [
                    'tmp_name' => $tmpName,
                    'mime_type' => $mimeType,
                    'extension' =>
                        $allowedMimeToExtension[$mimeType],
                ];
            }

            foreach ($validFields as $fieldId => $fieldInfo) {
                if (
                    $fieldInfo['type'] === 'document' &&
                    $fieldInfo['required'] === true &&
                    !isset($validatedUploads[$fieldId])
                ) {
                    Response::json(
                        422,
                        false,
                        null,
                        'Please upload all required documents.'
                    );
                    return;
                }
            }

            // ====================================================
            // DATABASE TRANSACTION
            // ====================================================
            $pdo->beginTransaction();

            try {
                // !! Serialize active applications per child, including concurrent
                // submissions from separate sessions sharing a guardian.
                $lockChildStmt = $pdo->prepare(
                    'SELECT id FROM child WHERE id = :child_id AND is_deleted = 0 FOR UPDATE'
                );
                $lockChildStmt->execute(['child_id' => $childId]);
                if (!$lockChildStmt->fetchColumn()) {
                    $pdo->rollBack();
                    Response::json(422, false, null, 'Child is no longer available.');
                    return;
                }
                $repeatStmt = $pdo->prepare(
                    'SELECT application_id FROM application
                     WHERE child_id = :child_id AND admission_round_id = :round_id
                       AND is_deleted = 0 LIMIT 1 FOR UPDATE'
                );
                $repeatStmt->execute(['child_id' => $childId, 'round_id' => $roundId]);
                if ($repeatStmt->fetchColumn()) {
                    $pdo->rollBack();
                    Response::json(409, false, null,
                        'An active application already exists for this child and round.');
                    return;
                }

                // A. Main application
                $stmtApp = $pdo->prepare(
                    'INSERT INTO application
                    (
                        child_id,
                        admission_round_id,
                        is_marked_fraud,
                        is_deleted,
                        created_at,
                        submitted_at,
                        updated_at
                    )
                    VALUES
                    (
                        :child_id,
                        :round_id,
                        0,
                        0,
                        NOW(),
                        NOW(),
                        NOW()
                    )'
                );

                $stmtApp->execute([
                    'child_id' => $childId,
                    'round_id' => $roundId,
                ]);

                $applicationId =
                    (int) $pdo->lastInsertId();

                // B. Institution preferences
                $stmtPref = $pdo->prepare(
                    'INSERT INTO institution_preference
                    (
                        application_id,
                        institution_id,
                        preference_number,
                        status
                    )
                    VALUES
                    (
                        :application_id,
                        :institution_id,
                        :preference_number,
                        \'pending\'
                    )'
                );

                foreach (
                    $preferences as $index => $institutionId
                ) {
                    $stmtPref->execute([
                        'application_id' => $applicationId,
                        'institution_id' => $institutionId,
                        'preference_number' => $index + 1,
                    ]);
                }

                // C. Categories
                $stmtCategory = $pdo->prepare(
                    'INSERT INTO application_category
                        (application_id, category_id)
                     VALUES
                        (:application_id, :category_id)'
                );

                foreach ($categories as $categoryId) {
                    $stmtCategory->execute([
                        'application_id' => $applicationId,
                        'category_id' => $categoryId,
                    ]);
                }

                // D. Data responses
                $stmtResponse = $pdo->prepare(
                    'INSERT INTO response
                        (application_id, field_id)
                     VALUES
                        (:application_id, :field_id)'
                );

                $stmtData = $pdo->prepare(
                    'INSERT INTO data_response
                        (application_id, field_id, value)
                     VALUES
                        (:application_id, :field_id, :value)'
                );

                foreach ($details as $fieldId => $value) {
                    $fieldId = (int) $fieldId;
                    $cleanValue = trim((string) $value);

                    $stmtResponse->execute([
                        'application_id' => $applicationId,
                        'field_id' => $fieldId,
                    ]);

                    $stmtData->execute([
                        'application_id' => $applicationId,
                        'field_id' => $fieldId,
                        'value' => $cleanValue,
                    ]);
                }

                // E. Documents
                $projectRoot = dirname(__DIR__, 2);
                $applicationUploadDir =
                    $projectRoot .
                    DIRECTORY_SEPARATOR .
                    'uploads' .
                    DIRECTORY_SEPARATOR .
                    'applications' .
                    DIRECTORY_SEPARATOR .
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

                $stmtDocument = $pdo->prepare(
                    'INSERT INTO document_response
                    (
                        application_id,
                        field_id,
                        file_path,
                        mime_type,
                        uploaded_at
                    )
                    VALUES
                    (
                        :application_id,
                        :field_id,
                        :file_path,
                        :mime_type,
                        NOW()
                    )'
                );

                foreach (
                    $validatedUploads as $fieldId => $upload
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

                    $stmtResponse->execute([
                        'application_id' => $applicationId,
                        'field_id' => $fieldId,
                    ]);

                    $stmtDocument->execute([
                        'application_id' => $applicationId,
                        'field_id' => $fieldId,
                        'file_path' => $dbPath,
                        'mime_type' => $upload['mime_type'],
                    ]);
                }

                $pdo->commit();

                Response::json(
                    201,
                    true,
                    [
                        'application_id' => $applicationId,
                    ],
                    'Application submitted successfully.'
                );

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                foreach ($movedFiles as $filePath) {
                    if (is_file($filePath)) {
                        @unlink($filePath);
                    }
                }

                throw $e;
            }

        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            foreach ($movedFiles as $filePath) {
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }

            error_log(
                'Create application database error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to save the application.'
            );

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            foreach ($movedFiles as $filePath) {
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }

            error_log(
                'Create application error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'An unexpected error occurred while processing the application.'
            );
        }
    }


    // ============================================================
    // APPEALS - LIST
    // ============================================================
    public function getAppeals(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = (int) $payload['sub'];
        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'SELECT
                    a.appeal_id,
                    a.type,
                    a.status,
                    a.body,
                    l.list_name
                 FROM appeal a
                 INNER JOIN list l
                    ON a.list_id = l.list_id
                 WHERE a.applicant_id = :applicant_id
                   AND l.is_deleted = 0
                 ORDER BY a.appeal_id DESC'
            );

            $stmt->execute([
                'applicant_id' => $applicantId,
            ]);

            $appeals = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $rawBody = (string) ($row['body'] ?? '');

                $shortBody = strlen($rawBody) > 50
                    ? substr($rawBody, 0, 50) . '...'
                    : $rawBody;

                $appeals[] = [
                    'appeal_id' => (int) $row['appeal_id'],
                    'list_name' => (string) ($row['list_name'] ?? ''),
                    'type' => ucwords(
                        str_replace(
                            '_',
                            ' ',
                            (string) ($row['type'] ?? '')
                        )
                    ),
                    'status' => ucwords(
                        str_replace(
                            '_',
                            ' ',
                            (string) ($row['status'] ?? '')
                        )
                    ),
                    // Current schema has no appeal created_at column.
                    'submitted_date' => 'Recent',
                    'body' => $rawBody,
                    'short_body' => $shortBody,
                ];
            }

            Response::json(
                200,
                true,
                $appeals,
                'Appeals retrieved successfully.'
            );

        } catch (\PDOException $e) {
            error_log(
                'Appeal database error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load appeals.'
            );
        }
    }


    // ============================================================
    // APPEALS - ELIGIBLE LISTS
    // ============================================================
    public function getEligibleAppealLists(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = (int) $payload['sub'];
        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'SELECT DISTINCT
                    l.list_id,
                    l.list_name
                 FROM list l
                 INNER JOIN enlisted_applications ea
                    ON l.list_id = ea.list_id
                 INNER JOIN application app
                    ON ea.application_id = app.application_id
                 INNER JOIN child c
                    ON app.child_id = c.id
                 INNER JOIN applicant_child ac
                    ON c.id = ac.child_id
                 WHERE ac.applicant_id = :applicant_id
                   AND l.is_deleted = 0
                   AND app.is_deleted = 0
                   AND c.is_deleted = 0
                 ORDER BY l.list_id DESC'
            );

            $stmt->execute([
                'applicant_id' => $applicantId,
            ]);

            $lists = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $lists[] = [
                    'list_id' => (int) $row['list_id'],
                    'list_name' => (string) ($row['list_name'] ?? ''),
                ];
            }

            Response::json(
                200,
                true,
                $lists,
                'Eligible appeal lists retrieved successfully.'
            );

        } catch (\PDOException $e) {
            error_log(
                'Appeal list database error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load eligible appeal lists.'
            );
        }
    }


    // ============================================================
    // APPEALS - SUBMIT
    // ============================================================
    public function submitAppeal(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = (int) $payload['sub'];
        $pdo = Database::connect();

        $listId = (int) ($_POST['list_id'] ?? 0);
        $type = trim((string) ($_POST['type'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));

        if ($listId <= 0 || $type === '' || $body === '') {
            Response::json(
                422,
                false,
                null,
                'All fields are required.'
            );
            return;
        }

        $allowedTypes = [
            'Ranking' => 'ranking',
            'Information' => 'information',
            'Other' => 'other',
        ];

        if (!isset($allowedTypes[$type])) {
            Response::json(
                422,
                false,
                null,
                'Invalid appeal type.'
            );
            return;
        }

        if (strlen($body) > 5000) {
            Response::json(
                422,
                false,
                null,
                'Appeal reason is too long.'
            );
            return;
        }

        try {
            // Verify that the Applicant has an application enlisted
            // on the selected admission list before accepting an appeal.
            $stmt = $pdo->prepare(
                'SELECT 1
                 FROM list l
                 INNER JOIN enlisted_applications ea
                    ON l.list_id = ea.list_id
                 INNER JOIN application app
                    ON ea.application_id = app.application_id
                 INNER JOIN child c
                    ON app.child_id = c.id
                 INNER JOIN applicant_child ac
                    ON c.id = ac.child_id
                 WHERE ac.applicant_id = :applicant_id
                   AND l.list_id = :list_id
                   AND l.is_deleted = 0
                   AND app.is_deleted = 0
                   AND c.is_deleted = 0
                 LIMIT 1'
            );

            $stmt->execute([
                'applicant_id' => $applicantId,
                'list_id' => $listId,
            ]);

            if (!$stmt->fetchColumn()) {
                Response::json(
                    403,
                    false,
                    null,
                    'You are not eligible to appeal this admission list.'
                );
                return;
            }

            $normalizedType = $allowedTypes[$type];

            $insertStmt = $pdo->prepare(
                'INSERT INTO appeal
                    (applicant_id, list_id, type, status, body)
                 VALUES
                    (:applicant_id, :list_id, :type, :status, :body)'
            );

            $insertStmt->execute([
                'applicant_id' => $applicantId,
                'list_id' => $listId,
                'type' => $normalizedType,
                'status' => 'pending',
                'body' => $body,
            ]);

            $appealId = (int) $pdo->lastInsertId();

            Response::json(
                201,
                true,
                [
                    'appeal_id' => $appealId,
                ],
                'Appeal submitted successfully.'
            );

        } catch (\PDOException $e) {
            error_log(
                'Appeal submission database error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to submit the appeal.'
            );
        }
    }


    /**
     * Return the schools/institutions visible to an authenticated Applicant.
     *
     * The current schema does not store district, school type, website,
     * latitude/longitude, or descriptive profile text, so this endpoint only
     * returns fields that actually exist in the SAMS database.
     */
    public function getInstitutions(): void
    {
        $payload = AuthMiddleware::requireRole('applicant');
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'SELECT
                    i.institution_id,
                    i.name,
                    i.email,
                    i.address,
                    i.phone,
                    i.applications_editable_period,
                    i.total_seats,
                    i.armed_forces_seats,

                    iar.institution_admission_round_id,
                    iar.status AS institution_round_status,

                    ar.admission_round_id,
                    ar.applications_open_date,
                    ar.applications_close_date,
                    ar.is_admission_round_complete,

                    at.title AS round_name

                 FROM institution i

                 LEFT JOIN institution_admission_round iar
                    ON i.institution_id = iar.institution_id
                    AND iar.is_deleted = 0

                 LEFT JOIN admission_round ar
                    ON iar.admission_round_id = ar.admission_round_id
                    AND ar.is_deleted = 0

                 LEFT JOIN application_template at
                    ON ar.application_template_id = at.id
                    AND at.is_deleted = 0

                 WHERE i.is_deleted = 0

                 ORDER BY
                    i.name ASC,
                    ar.applications_open_date DESC,
                    ar.admission_round_id DESC'
            );

            $stmt->execute();

            $institutions = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $institutionId = (int) $row['institution_id'];

                if (!isset($institutions[$institutionId])) {
                    $institutions[$institutionId] = [
                        'institution_id' => $institutionId,
                        'name' => (string) $row['name'],
                        'email' => $row['email'],
                        'address' => $row['address'],
                        'phone' => $row['phone'],
                        'applications_editable_period' =>
                            $row['applications_editable_period'] !== null
                                ? (int) $row['applications_editable_period']
                                : null,
                        'total_seats' =>
                            $row['total_seats'] !== null
                                ? (int) $row['total_seats']
                                : null,
                        'armed_forces_seats' =>
                            $row['armed_forces_seats'] !== null
                                ? (int) $row['armed_forces_seats']
                                : null,
                        'admission_rounds' => [],
                    ];
                }

                if ($row['institution_admission_round_id'] !== null) {
                    $institutions[$institutionId]['admission_rounds'][] = [
                        'institution_admission_round_id' =>
                            (int) $row['institution_admission_round_id'],
                        'admission_round_id' =>
                            $row['admission_round_id'] !== null
                                ? (int) $row['admission_round_id']
                                : null,
                        'round_name' => $row['round_name'],
                        'status' => $row['institution_round_status'],
                        'applications_open_date' =>
                            $row['applications_open_date'],
                        'applications_close_date' =>
                            $row['applications_close_date'],
                        'is_complete' =>
                            (bool) $row['is_admission_round_complete'],
                    ];
                }
            }

            Response::json(
                200,
                true,
                array_values($institutions),
                'Institutions retrieved successfully.'
            );

        } catch (\PDOException $e) {
            error_log(
                'Institution directory database error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load institutions.'
            );
        }
    }

}
