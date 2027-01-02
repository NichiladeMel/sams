<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Jwt.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Csrf.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../../models/OfficialUser.php';
require_once __DIR__ . '/../../models/Applicant.php';
require_once __DIR__ . '/../../models/ApplicantContactVerification.php';
require_once __DIR__ . '/../../models/PlatformAdmin.php';
require_once __DIR__ . '/../../models/InstitutionAdmin.php';
require_once __DIR__ . '/../../models/BoardMember.php';
require_once __DIR__ . '/../../models/ReviewBoard.php';

class AuthApiController {
    /*
     * Session length, used for both the JWT's own expiry and the cookie carrying it.
     * No refresh-token flow exists (deliberately skipped for MVP - see the note on
     * logout() below for why that also means logout can't revoke a token early), so
     * this single value IS the full session length, not a short-lived access token.
     * 8 hours ~ one working session for board members reviewing applications; change
     * this one constant to adjust it.
     */
    private const TOKEN_TTL_SECONDS = 8 * 60 * 60;

    public function login(array $params): void {
        Csrf::requireSameOrigin();

        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }

        $nic       = trim((string) ($body['nic'] ?? ''));
        $password  = (string) ($body['password'] ?? '');
        $loginType = trim((string) ($body['loginType'] ?? ''));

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

    /*
     * Logout is best-effort: it only clears this browser's cookie. The JWT itself has
     * no server-side revocation list (deliberately skipped for MVP, same decision as not
     * having refresh tokens - see TOKEN_TTL_SECONDS above), so a copy of the token taken
     * before logout stays valid until it naturally expires, regardless of this call.
     */
    public function logout(array $params): void {
        Csrf::requireSameOrigin();

        setcookie('auth_token', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'secure'   => false,
            'samesite' => 'Lax',
        ]);
        Response::json(200, true, null, 'Logged out.');
    }

    public function me(array $params): void {
        $payload = Auth::requireApiRole(['board_member', 'institution_admin', 'platform_admin']);

        $user = OfficialUser::findById((int) $payload['sub']);
        if (!$user) {
            Response::json(404, false, null, 'Account not found.');
            return;
        }

        Response::json(200, true, [
            'name'  => $user['name'],
            'nic'   => $user['nic'],
            'email' => $user['email'],
            'phone' => $user['phone'],
        ], 'OK');
    }

        public function register(array $params): void {
        Csrf::requireSameOrigin();
        // Registration rate limit: 5 attempts per 15 minutes per IP; change here if too tight/loose.
        RateLimiter::enforce('register:ip:' . RateLimiter::clientIp(), 5, 15 * 60);

        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }

        $nic      = trim((string) ($body['nic'] ?? ''));
        $fullName = trim((string) ($body['fullName'] ?? ''));
        $phone    = trim((string) ($body['phone'] ?? ''));
        $address  = trim((string) ($body['address'] ?? ''));
        $email    = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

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
        if ($email === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'Invalid email format.';
        }
        if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Password must be between 8 and 72 characters, including both letters and numbers';
        }

        if (!empty($errors)) {
            Response::json(422, false, null, 'Validation failed.', $errors);
            return;
        }

        if (Applicant::nicExists($nic)) {
            Response::json(409, false, null, 'An account with this NIC already exists.');
            return;
        }
        if (Applicant::emailExists($email)) {
            Response::json(409, false, null, 'An account with this email address already exists.');
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        try {
            $applicantId = Applicant::create(
                $nic,
                $fullName,
                $phone !== '' ? $phone : null,
                $address,
                $email,
                $passwordHash
            );
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::json(409, false, null, 'An account with this NIC or email already exists.');
                return;
            }
            Response::json(500, false, null, 'Registration failed. Please try again.');
            return;
        }

        ApplicantContactVerification::issue($applicantId, 'email', $email);

        Response::json(201, true, ['nic' => $nic], 'Account created successfully. Check your email for a verification code.');
    }

    public function verifyEmail(array $params): void {
        Csrf::requireSameOrigin();

        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }

        $nic  = trim((string) ($body['nic'] ?? ''));
        $code = trim((string) ($body['code'] ?? ''));

        if ($nic === '' || $code === '') {
            Response::json(400, false, null, 'NIC and verification code are required.');
            return;
        }

        $applicant = Applicant::findByNic($nic);
        if (!$applicant) {
            Response::json(404, false, null, 'Account not found.');
            return;
        }
        if ($applicant['verification_status'] === 'verified') {
            Response::json(200, true, null, 'This account is already verified.');
            return;
        }

        $result = ApplicantContactVerification::attemptVerify((int) $applicant['id'], 'email', $code);
        if (!$result['ok']) {
            if ($result['reason'] === 'expired') {
                Response::json(410, false, null, 'This code has expired or is no longer valid. Request a new one.');
            } else {
                Response::json(401, false, null, 'Incorrect verification code.');
            }
            return;
        }

        Applicant::markEmailVerified((int) $applicant['id']);

        Response::json(200, true, null, 'Email verified successfully. You can now log in.');
    }

    public function resendVerification(array $params): void {
        Csrf::requireSameOrigin();

        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }

        $nic = trim((string) ($body['nic'] ?? ''));
        if ($nic === '') {
            Response::json(400, false, null, 'NIC is required.');
            return;
        }

        $applicant = Applicant::findByNic($nic);
        if (!$applicant) {
            Response::json(404, false, null, 'Account not found.');
            return;
        }
        if ($applicant['verification_status'] === 'verified') {
            Response::json(200, true, null, 'This account is already verified.');
            return;
        }

        if (!ApplicantContactVerification::canResend((int) $applicant['id'], 'email')) {
            Response::json(429, false, null, 'Please wait a minute before requesting another code.');
            return;
        }

        ApplicantContactVerification::issue((int) $applicant['id'], 'email', $applicant['email']);

        Response::json(200, true, null, 'A new verification code has been sent to your email.');
    }
    
    public function updateProfile(array $params): void {
        $payload = Auth::requireApiRole(['board_member', 'institution_admin', 'platform_admin']);

        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }

        $name  = trim((string) ($body['name'] ?? ''));
        $email = trim((string) ($body['email'] ?? ''));
        $phone = trim((string) ($body['phone'] ?? ''));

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

        OfficialUser::updateProfile(
            (int) $payload['sub'],
            $name,
            $email !== '' ? $email : null,
            $phone !== '' ? $phone : null
        );

        Response::json(200, true, ['name' => $name, 'email' => $email, 'phone' => $phone], 'Profile updated.');
    }

    public function changePassword(array $params): void {
        $payload = Auth::requireApiRole(['board_member', 'institution_admin', 'platform_admin']);

        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }

        $currentPassword = (string) ($body['currentPassword'] ?? '');
        $newPassword     = (string) ($body['newPassword'] ?? '');

        if ($currentPassword === '' || $newPassword === '') {
            Response::json(400, false, null, 'Current and new password are required.');
            return;
        }
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            Response::json(422, false, null, 'Password must be 8-72 characters, including both letters and numbers');
            return;
        }

        $user = OfficialUser::findById((int) $payload['sub']);
        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            Response::json(401, false, null, 'Current password is incorrect.');
            return;
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        OfficialUser::updatePasswordHash((int) $payload['sub'], $newHash);

        Response::json(200, true, null, 'Password changed successfully.');
    }

    private function loginApplicant(string $nic, string $password): void {
        $applicant = Applicant::findByNic($nic);

        if (!$applicant || !password_verify($password, $applicant['password_hash'])) {
            Response::json(401, false, null, 'Invalid credentials.');
            return;
        }
        if (!$applicant['is_active']) {
            Response::json(403, false, null, 'This account has been deactivated.');
            return;
        }
        if ($applicant['verification_status'] !== 'verified') {
            Response::json(403, false, ['nic' => $nic, 'verification' => 'pending'], 'Please verify your email address before logging in.');
            return;
        }

        $this->issueTokenAndRespond([
            'sub'   => $applicant['id'],
            'roles' => ['applicant'],
        ], ['applicantId' => $applicant['id']]);
    }

    private function loginOfficial(string $nic, string $password): void {
        $user = OfficialUser::findByNic($nic);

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

        // role_id 1 = admin, role_id 2 = board member (per the database)
        if ((int) $user['role_id'] === 1) {
            if (PlatformAdmin::exists($user['id'])) {
                $roles[] = 'platform_admin';
            }

            $adminInstitutionId = InstitutionAdmin::findInstitutionId($user['id']);
            if ($adminInstitutionId !== null) {
                $roles[] = 'institution_admin';
                $institutionId = $adminInstitutionId;
            }
        } elseif ((int) $user['role_id'] === 2) {
            $memberInstitutionId = BoardMember::findInstitutionId($user['id']);
            if ($memberInstitutionId !== null) {
                $roles[] = 'board_member';
                $institutionId = $memberInstitutionId;
            }
        }

        if (empty($roles)) {
            Response::json(500, false, null, 'Account has no assigned role. Contact an administrator.');
            return;
        }

        $payload = ['sub' => $user['id'], 'roles' => $roles];
        $responseData = [
            'userId' => $user['id'],
            'roles'  => $roles,
            'name'   => $user['name'],
            'email'  => $user['email'],
            'phone'  => $user['phone'],
        ];

        if (in_array('board_member', $roles, true)) {
            $responseData['boards'] = ReviewBoard::findBoardsForMember($user['id']);
        }
        if ($institutionId !== null) {
            $payload['institutionId'] = $institutionId;
        }

        $this->issueTokenAndRespond($payload, $responseData);
    }

    private function issueTokenAndRespond(array $tokenPayload, array $responseData): void {
        $jwtSecret = getenv('JWT_SECRET');
        if ($jwtSecret === false) {
            Response::json(500, false, null, 'Server misconfiguration.');
            return;
        }

        $token = Jwt::encode($tokenPayload, $jwtSecret, self::TOKEN_TTL_SECONDS);

        setcookie('auth_token', $token, [
            'expires'  => time() + self::TOKEN_TTL_SECONDS,
            'path'     => '/',
            'httponly' => true,
            'secure'   => false,
            'samesite' => 'Lax',
        ]);

        Response::json(200, true, $responseData, 'Login successful.');
    }
}
