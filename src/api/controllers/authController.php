<?php
declare(strict_types=1);

class AuthController
{
    public function register(): void
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $nic = trim((string)($body['nic'] ?? ''));
        $fullName = trim((string)($body['fullName'] ?? ''));
        $phone = trim((string)($body['phone'] ?? ''));
        $address = trim((string)($body['address'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        $errors = [];

        if (!preg_match('/^([0-9]{9}[VvXx]|[0-9]{12})$/', $nic)) {
            $errors['nic'] = 'Invalid NIC format.';
        }
        if ($fullName === '') {
            $errors['fullName'] = 'Full name is required.';
        }
        if ($phone !== '' && !preg_match('/^07[0-9]{8}$/', $phone)) {
            $errors['phone'] = 'Invalid mobile number format.';
        }
        if ($address === '') {
            $errors['address'] = 'Address is required.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format.';
        }
        if ($phone === '' && $email === '') {
            $errors['contact'] = 'Provide a phone number or an email address.';
        }
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)){
            $errors['password'] = 'Password must be atleast 8 characters including both letters and numbers';
        }

        if (!empty($errors)) {
            Response::json(422, false, null, 'Validation failed.', $errors);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $now = date('Y-m-d H:i:s');

        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO applicant (nic, full_name, phone, address, email, password_hash, is_active, is_deleted, created_at, updated_at)
                VALUES (:nic, :full_name, :phone, :address, :email, :password_hash, TRUE, FALSE, :created_at, :updated_at)'
            );
            $stmt->execute([
                'nic' => $nic,
                'full_name' => $fullName,
                'phone' => $phone !== '' ? $phone : null,
                'address' => $address,
                'email' => $email !== '' ? $email: null,
                'password_hash' => $passwordHash,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::json(409, false, null, 'An account with this NIC already exists.');
                return;
            }
            Response::json(500, false, null, 'Registration failed. Please try again.');
            return;
        }

        Response::json(201, true, null, 'Account created successfully.');
    }

    public function login(): void
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $nic = trim((string)($body['nic'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $loginType = trim((string)($body['loginType'] ?? ''));

        if ($nic === '' || $password === '') {
            Response::json(400, false, null, 'NIC and password are required.');
            return;
        }
        if ($loginType === 'applicant') {
            $this->loginApplicant($nic, $password);
            return;
        }
        if ($loginType === 'official') {
            $this->loginOfficial($nic, $password);
            return;
        }

        Response::json(400, false, null, 'loginType must be "applicant" or "official".');
}

    public function logout(): void
    {
        setcookie('auth_token', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'secure'   => false,
            'samesite' => 'Lax',
        ]);
        Response::json(200, true, null, 'Logged out.');
    }

private function loginApplicant(string $nic, string $password): void 
{
    $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, password_hash, is_active
            FROM applicant
            WHERE nic = :nic AND is_deleted = FALSE'
        );
        $stmt->execute(['nic' => $nic]);
        $applicant = $stmt->fetch();

        if (!$applicant || !password_verify($password, $applicant['password_hash'])) {
            Response::json(401, false, null, 'Invalid credentials.');
            return;
        }

        if (!$applicant['is_active']) {
            Response::json(403, false, null, 'This account has been deactivated.');
            return;
        }

        $this->issueTokenAndRespond([
            'sub'   => $applicant['id'],
            'roles' => ['applicant'],
        ], ['applicantId' => $applicant['id']]);
}

private function loginOfficial(string $nic, string $password): void 
{
    $pdo = Database::connect();
    $stmt = $pdo->prepare(
        'SELECT id, name, email, phone, password_hash, role_id, is_active
         FROM official_user
         WHERE nic = :nic AND is_deleted = FALSE'
    );
    $stmt->execute(['nic' => $nic]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        Response::json(401, false, null, 'Invalid credentials.');
        return;
    }
    if (!$user['is_active']) {
        Response::json(403, false, null, 'This account has been deactivated.');
        return;
    }

    $roles = [];
    $institutionId = null;

    // role_id = 1 means an Admin (as per database)
    if ((int)$user['role_id'] ===1) {
        //check if they are a platform admin
        $stmt = $pdo->prepare(
            'SELECT id 
            FROM platform_admin 
            WHERE id = :id'
        );
        $stmt->execute(['id' => $user['id']]);
        if ($stmt->fetch()) {
            $roles[] = 'platform_admin';
        }
        //check if they are a institution admin
        $stmt = $pdo->prepare(
            'SELECT institution_id 
            FROM institution_admin 
            WHERE id = :id'
            );
        $stmt->execute(['id' => $user['id']]);
        $row = $stmt->fetch();
        if ($row) {
            $roles[] = 'institution_admin';
            $institutionId = $row['institution_id'];
        }
    }
    // role_id = 2 means a Board-member (as per database)
    elseif ((int)$user['role_id'] === 2) {
        $stmt = $pdo->prepare(
            'SELECT institution_id
            FROM board_member
            WHERE id = :id'
            );
        $stmt->execute(['id' => $user['id']]);
        $row = $stmt->fetch();
        if ($row) {
            $roles[] = 'board_member';
            $institutionId = $row['institution_id'];
        }
    }

    if (empty($roles)) {
        Response::json(500, false, null, 'Account has no assigned role. Contact an administrator.');
        return;
    }

    $payload = ['sub' => $user['id'], 'roles' => $roles];
    $responseData = [
        'userId' => $user['id'],
        'roles' => $roles,
        'name' => $user['name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
    ];

    // A board_member's role (president vs member) is per-board, not global, so it is
    // returned to the frontend here rather than baked into the JWT.
    if (in_array('board_member', $roles, true)) {
        $stmt = $pdo->prepare(
            'SELECT rb.board_id AS boardId, rb.name AS boardName,
                    CASE WHEN rb.president_id = :memberId THEN "president" ELSE "member" END AS role
             FROM review_board_members rbm
             JOIN review_board rb ON rb.board_id = rbm.board_id
             WHERE rbm.board_member_id = :memberId2 AND rbm.removed_at IS NULL AND rb.is_deleted = FALSE'
        );
        $stmt->execute(['memberId' => $user['id'], 'memberId2' => $user['id']]);
        $responseData['boards'] = $stmt->fetchAll();
    }

    if ($institutionId !== null) {
        $payload['institutionId'] = $institutionId;
    }

    $this->issueTokenAndRespond($payload, $responseData);

}

private function issueTokenAndRespond(array $tokenPayload, array $responseData): void
{
    $jwtSecret = getenv('JWT_SECRET');
        if ($jwtSecret === false) {
            Response::json(500, false, null, 'Server misconfiguration.');
            return;
        }

        $token = Jwt::encode($tokenPayload, $jwtSecret, 3600);

        setcookie('auth_token', $token, [
            'expires' => time() + 3600,
            'path' => '/',
            'httponly' => true,
            'secure' => false,
            'samesite' => 'Lax',
        ]);

        Response::json(200, true, $responseData, 'Login successful.');
    }

    // Returns the currently authenticated official's editable profile fields.
    // Backs the "Profile" tab of the shared Settings popup on the board,
    // institution-admin and platform-admin frontends.
    public function me(): void
    {
        $payload = AuthMiddleware::check();
        if ($payload === null) {
            return;
        }

        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT name, email, phone
             FROM official_user
             WHERE id = :id AND is_deleted = FALSE'
        );
        $stmt->execute(['id' => $payload['sub']]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::json(404, false, null, 'Account not found.');
            return;
        }

        Response::json(200, true, $user, 'OK');
    }

    // Updates the name/email/phone fields an official can change about themselves.
    public function updateProfile(): void
    {
        $payload = AuthMiddleware::check();
        if ($payload === null) {
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $name = trim((string)($body['name'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $phone = trim((string)($body['phone'] ?? ''));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        }
        if ($phone !== '' && !preg_match('/^07[0-9]{8}$/', $phone)) {
            $errors['phone'] = 'Invalid mobile number format.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format.';
        }

        if (!empty($errors)) {
            Response::json(422, false, null, 'Validation failed.', $errors);
            return;
        }

        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE official_user
             SET name = :name, email = :email, phone = :phone, updated_at = :updated_at
             WHERE id = :id AND is_deleted = FALSE'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $payload['sub'],
        ]);

        Response::json(200, true, ['name' => $name, 'email' => $email, 'phone' => $phone], 'Profile updated.');
    }

    // Lets an official change their own password from the Security tab.
    public function changePassword(): void
    {
        $payload = AuthMiddleware::check();
        if ($payload === null) {
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $currentPassword = (string)($body['currentPassword'] ?? '');
        $newPassword = (string)($body['newPassword'] ?? '');

        if ($currentPassword === '' || $newPassword === '') {
            Response::json(400, false, null, 'Current and new password are required.');
            return;
        }
        if (strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            Response::json(422, false, null, 'Password must be atleast 8 characters including both letters and numbers');
            return;
        }

        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT password_hash FROM official_user WHERE id = :id AND is_deleted = FALSE'
        );
        $stmt->execute(['id' => $payload['sub']]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            Response::json(401, false, null, 'Current password is incorrect.');
            return;
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare(
            'UPDATE official_user SET password_hash = :hash, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            'hash' => $newHash,
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $payload['sub'],
        ]);

        Response::json(200, true, null, 'Password changed successfully.');
    }
}
?>