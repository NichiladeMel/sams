<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantLifecycle.php';

/** Lifecycle API belongs to the Applicant stakeholder; official boards remain read-only. */
final class ApplicantLifecycleApiController
{
    public function show(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        $id = $this->positiveId($params['id'] ?? null);
        if ($id === null) {
            Response::json(400, false, null, 'Invalid application ID.');
            return;
        }
        try {
            $data = ApplicantLifecycle::read((int)$user['sub'], $id);
            if ($data === null) {
                Response::json(404, false, null, 'Application not found.');
                return;
            }
            header('X-CSRF-Token: ' . $this->csrfToken());
            Response::json(200, true, $data, 'Recorded application stages retrieved.');
        } catch (Throwable $exception) {
            error_log('Applicant lifecycle read: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load application stages.');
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
            throw new RuntimeException('Applicant CSRF configuration is unavailable.');
        }
        return hash_hmac('sha256', 'applicant-withdraw:' . $cookie, $secret);
    }
    /** Withdraw action is independent of 24-hour full-edit permission. */
    public function withdraw(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        $id = $this->positiveId($params['id'] ?? null);
        if ($id === null) {
            Response::json(400, false, null, 'Invalid application ID.');
            return;
        }
        try {
            $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!is_string($provided) || !hash_equals($this->csrfToken(), $provided)) {
                Response::json(403, false, null, 'Invalid CSRF token. Refresh application details.');
                return;
            }
            $result = ApplicantLifecycle::withdraw((int)$user['sub'], $id);
            Response::json(200, true, $result, 'Application withdrawn successfully.');
        } catch (ApplicantLifecycleError $exception) {
            Response::json($exception->getCode(), false, null, $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Applicant withdrawal: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to withdraw application.');
        }
    }

}
