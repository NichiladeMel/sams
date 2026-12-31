<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Csrf.php';
require_once __DIR__ . '/../../core/RateLimiter.php';
require_once __DIR__ . '/../../models/Applicant.php';
require_once __DIR__ . '/../../models/OfficialUser.php';
require_once __DIR__ . '/../../models/PasswordResetRequest.php';

/** Self-service "forgot password" for both applicants and officials, by registered email. */
class PasswordResetApiController {

    public function forgotPassword(array $params): void {
        Csrf::requireSameOrigin();
        // Same budget as registration: 5 attempts per 15 minutes per IP; change here if needed.
        RateLimiter::enforce('forgot-password:ip:' . RateLimiter::clientIp(), 5, 15 * 60);

        $email = $this->readEmail();
        if ($email === null) {
            Response::json(400, false, null, 'Email address is required.');
            return;
        }

        $account = $this->resolveAccount($email);
        // Also gated by canResend so this entry point can't be used to bypass the resend cooldown.
        if ($account !== null && $account['isActive'] && PasswordResetRequest::canResend($account['userType'], $account['userId'])) {
            PasswordResetRequest::issue($account['userType'], $account['userId'], $email);
        }

        // Always the same response, whether or not an account exists, to avoid confirming
        // which email addresses are registered.
        Response::json(200, true, null, 'If an account exists for this email, a reset code has been sent.');
    }

    public function resendPasswordReset(array $params): void {
        Csrf::requireSameOrigin();

        $email = $this->readEmail();
        if ($email === null) {
            Response::json(400, false, null, 'Email address is required.');
            return;
        }

        $account = $this->resolveAccount($email);
        if ($account !== null && $account['isActive']) {
            if (!PasswordResetRequest::canResend($account['userType'], $account['userId'])) {
                Response::json(429, false, null, 'Please wait a minute before requesting another code.');
                return;
            }
            PasswordResetRequest::issue($account['userType'], $account['userId'], $email);
        }

        Response::json(200, true, null, 'If an account exists for this email, a new reset code has been sent.');
    }

    public function verifyResetCode(array $params): void {
        Csrf::requireSameOrigin();

        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }

        $email = trim((string) ($body['email'] ?? ''));
        $code  = trim((string) ($body['code'] ?? ''));
        if ($email === '' || $code === '') {
            Response::json(400, false, null, 'Email and verification code are required.');
            return;
        }

        $account = $this->resolveAccount($email);
        $valid = $account !== null && $account['isActive']
            && PasswordResetRequest::checkCode($account['userType'], $account['userId'], $code);

        if (!$valid) {
            Response::json(401, false, null, 'Incorrect or expired code.');
            return;
        }

        Response::json(200, true, null, 'Code verified.');
    }

    public function resetPassword(array $params): void {
        Csrf::requireSameOrigin();

        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }

        $email           = trim((string) ($body['email'] ?? ''));
        $code            = trim((string) ($body['code'] ?? ''));
        $newPassword     = (string) ($body['newPassword'] ?? '');
        $confirmPassword = (string) ($body['confirmPassword'] ?? '');

        if ($email === '' || $code === '' || $newPassword === '' || $confirmPassword === '') {
            Response::json(400, false, null, 'Email, code and new password are required.');
            return;
        }
        if ($newPassword !== $confirmPassword) {
            Response::json(422, false, null, 'Password confirmation does not match.');
            return;
        }
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72
            || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            Response::json(422, false, null, 'Password must be 8-72 characters, including both letters and numbers.');
            return;
        }

        $account = $this->resolveAccount($email);
        $verified = $account !== null && $account['isActive']
            && PasswordResetRequest::attemptVerify($account['userType'], $account['userId'], $code);

        if (!$verified) {
            Response::json(401, false, null, 'Incorrect or expired code.');
            return;
        }

        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        if ($account['userType'] === 'applicant') {
            Applicant::updatePasswordHash($account['userId'], $hash);
        } else {
            OfficialUser::updatePasswordHash($account['userId'], $hash);
        }

        Response::json(200, true, null, 'Password reset successfully. You can now sign in.');
    }

    private function readEmail(): ?string {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }
        $email = trim((string) ($body['email'] ?? ''));
        return $email !== '' ? $email : null;
    }

    /** @return array{userType: 'applicant'|'official', userId: int, isActive: bool}|null */
    private function resolveAccount(string $email): ?array {
        $applicant = Applicant::findByEmail($email);
        if ($applicant !== null) {
            return ['userType' => 'applicant', 'userId' => (int) $applicant['id'], 'isActive' => (bool) $applicant['is_active']];
        }

        $official = OfficialUser::findByEmail($email);
        if ($official !== null) {
            return ['userType' => 'official', 'userId' => (int) $official['id'], 'isActive' => (bool) $official['is_active']];
        }

        return null;
    }
}
