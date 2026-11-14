<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantProfile.php';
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
