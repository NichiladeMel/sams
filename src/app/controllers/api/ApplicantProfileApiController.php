<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantProfile.php';
require_once __DIR__ . '/../../models/ApplicantContactVerification.php';
/** Applicant-only profile routes; shared Auth and official account endpoints stay unchanged. */
final class ApplicantProfileApiController
{
    public function show(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            $record = ApplicantProfile::find((int)$user['sub']);
            if ($record === null) { Response::json(404, false, null, 'Account not found.'); return; }
            header('X-CSRF-Token: ' . $this->csrfToken('profile'));
            Response::json(200, true, $record, 'Profile loaded.');
        } catch (Throwable $exception) {
            error_log('Applicant profile: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to retrieve profile.');
        }
    }

    public function save(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            if (!$this->validCsrf('profile')) { Response::json(403, false, null, 'Invalid CSRF token. Reload profile.'); return; }
            $body = json_decode(file_get_contents('php://input'), true);
            if (!is_array($body)) { Response::json(400, false, null, 'Invalid JSON body.'); return; }
            $record = ApplicantProfile::update((int)$user['sub'], $body);
            if ($record === null) { Response::json(404, false, null, 'Account not found.'); return; }
            Response::json(200, true, $record, 'Profile updated. Changed contacts require re-verification.');
        } catch (InvalidArgumentException $exception) {
            Response::json(422, false, null, $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Applicant profile update: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to update profile.');
        }
    }

    /** Confirms a pending email change with its OTP; writes the new email as already verified. */
    public function confirmEmailChange(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            if (!$this->validCsrf('profile')) { Response::json(403, false, null, 'Invalid CSRF token. Reload profile.'); return; }
            $body = json_decode(file_get_contents('php://input'), true);
            if (!is_array($body)) { Response::json(400, false, null, 'Invalid JSON body.'); return; }
            $code = trim((string) ($body['code'] ?? ''));
            if ($code === '') { Response::json(400, false, null, 'Verification code is required.'); return; }
            $record = ApplicantProfile::confirmEmailChange((int)$user['sub'], $code);
            if ($record === null) { Response::json(404, false, null, 'Account not found.'); return; }
            Response::json(200, true, $record, 'Email address updated and verified.');
        } catch (InvalidArgumentException $exception) {
            Response::json(422, false, null, $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Applicant email change confirm: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to confirm email change.');
        }
    }

    /** Resends the OTP for a pending email change, to the new (not yet verified) address. */
    public function resendEmailChange(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            if (!$this->validCsrf('profile')) { Response::json(403, false, null, 'Invalid CSRF token. Reload profile.'); return; }
            $applicantId = (int) $user['sub'];
            $pendingEmail = ApplicantContactVerification::pendingValue($applicantId, 'email');
            if ($pendingEmail === null) { Response::json(404, false, null, 'No pending email change to resend.'); return; }
            if (!ApplicantContactVerification::canResend($applicantId, 'email')) {
                Response::json(429, false, null, 'Please wait a minute before requesting another code.'); return;
            }
            ApplicantContactVerification::issue($applicantId, 'email', $pendingEmail, $pendingEmail);
            Response::json(200, true, null, 'A new confirmation code has been sent to your new email address.');
        } catch (Throwable $exception) {
            error_log('Applicant email change resend: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to resend confirmation code.');
        }
    }

    /** GET CSRF bootstrap for password changes; never exposes a stored hash. */
    public function passwordConfiguration(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            if (ApplicantProfile::find((int)$user['sub']) === null) {
                Response::json(404, false, null, 'Account not found.'); return;
            }
            header('X-CSRF-Token: ' . $this->csrfToken('password'));
            Response::json(200, true, ['available' => true,
                'warning' => 'Changing your password signs out this browser. Other issued sessions may remain valid.'],
                'Password change configuration retrieved.');
        } catch (Throwable $exception) {
            error_log('Applicant password configuration: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load password settings.');
        }
    }

    public function changePassword(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            if (!$this->validCsrf('password')) {
                Response::json(403, false, null, 'Invalid CSRF token. Reload account settings.'); return;
            }
            $body = json_decode(file_get_contents('php://input'), true);
            if (!is_array($body)) { Response::json(400, false, null, 'Invalid JSON body.'); return; }
            require_once __DIR__ . '/../../models/ApplicantPassword.php';
            $current = $body['current_password'] ?? null;
            $next = $body['new_password'] ?? null;
            $confirm = $body['confirm_password'] ?? null;
            if (!is_string($current) || !is_string($next) || !is_string($confirm)) {
                Response::json(422, false, null, 'Invalid password field types.'); return;
            }
            if (!ApplicantPassword::change((int)$user['sub'], $current, $next, $confirm)) {
                Response::json(403, false, null, 'Current password is incorrect or account unavailable.'); return;
            }
            // Only clears THIS browser's cookie. Auth::user() still accepts previously issued JWTs.
            $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            setcookie('auth_token', '', ['expires' => time() - 3600, 'path' => '/',
                'httponly' => true, 'secure' => $secure, 'samesite' => 'Lax']);
            Response::json(200, true, ['sign_in_required' => true, 'other_sessions_revoked' => false],
                'Password changed. Sign in again. Other sessions may remain active.');
        } catch (InvalidArgumentException $exception) {
            Response::json(422, false, null, $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Applicant password change: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to update password.');
        }
    }

    private function csrfToken(string $purpose): string
    {
        $secret = getenv('JWT_SECRET');
        $cookie = $_COOKIE['auth_token'] ?? null;
        if (!is_string($secret) || $secret === '' || !is_string($cookie) || $cookie === '') {
            throw new RuntimeException('Profile CSRF configuration unavailable.');
        }
        return hash_hmac('sha256', 'applicant-' . $purpose . ':' . $cookie, $secret);
    }

    private function validCsrf(string $purpose): bool
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        return is_string($token) && hash_equals($this->csrfToken($purpose), $token);
    }
}
