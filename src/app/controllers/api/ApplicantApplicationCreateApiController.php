<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantApplicationSubmission.php';

/** Logged-in Applicant creation endpoint; mutation is protected by an auth-cookie-bound token. */
final class ApplicantApplicationCreateApiController
{
    public function configuration(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            $result = ApplicantApplicationSubmission::configurationForApplicant((int)$user['sub']);
            if ($result === null) {
                Response::json(404, false, null, 'There is no available admission round.');
                return;
            }
            header('X-CSRF-Token: ' . $this->csrfToken());
            Response::json(200, true, $result, 'Application form configuration retrieved.');
        } catch (PDOException $exception) {
            error_log('Applicant submission configuration: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load application form.');
        }
    }

    private function csrfToken(): string
    {
        $secret = getenv('JWT_SECRET');
        $cookie = $_COOKIE['auth_token'] ?? null;
        if (!is_string($secret) || $secret === '' || !is_string($cookie) || $cookie === '') {
            throw new RuntimeException('Application CSRF configuration is missing.');
        }
        return hash_hmac('sha256', 'applicant-application-create:' . $cookie, $secret);
    }
}
