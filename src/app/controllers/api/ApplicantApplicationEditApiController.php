<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantApplicationEdit.php';

/** Applicant-only Full Edit endpoint. The request never chooses the applicant ID. */
final class ApplicantApplicationEditApiController
{
    public function configuration(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        $id = $this->positiveId($params['id'] ?? null);
        if ($id === null) {
            Response::json(400, false, null, 'Invalid application ID.');
            return;
        }
        try {
            $data = ApplicantApplicationEdit::read((int)$user['sub'], $id);
            if ($data === null) {
                Response::json(404, false, null, 'Application not found.');
                return;
            }
            header('X-CSRF-Token: ' . $this->csrfToken());
            Response::json(200, true, $data, 'Application editing configuration retrieved.');
        } catch (Throwable $exception) {
            error_log('Applicant edit configuration: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load application editing configuration.');
        }
    }

    private function positiveId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return ($id === false || $id === null) ? null : (int)$id;
    }

    private function csrfToken(): string
    {
        $secret = getenv('JWT_SECRET');
        $cookie = $_COOKIE['auth_token'] ?? null;
        if (!is_string($secret) || $secret === '' || !is_string($cookie) || $cookie === '') {
            throw new RuntimeException('Application CSRF configuration is missing.');
        }
        return hash_hmac('sha256', 'applicant-application-edit:' . $cookie, $secret);
    }
}
