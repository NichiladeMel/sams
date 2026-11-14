<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantAppeal.php';

/** Applicant-only appeal API. No official decision mutations live here. */
final class ApplicantAppealApiController
{
    public function index(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            Response::json(200, true, ApplicantAppeal::listForApplicant((int)$user['sub']), 'Appeals retrieved successfully.');
        } catch (Throwable $exception) {
            error_log('Applicant appeal list: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load appeals.');
        }
    }

    /** Eligible-list response provides the session-bound anti-CSRF token. */
    public function eligibleLists(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            $data = ApplicantAppeal::eligibleLists((int)$user['sub']);
            header('X-CSRF-Token: ' . $this->csrfToken());
            Response::json(200, true, $data, 'Eligible appeal lists retrieved successfully.');
        } catch (Throwable $exception) {
            error_log('Applicant eligible appeal lists: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load appeal eligibility.');
        }
    }

    private function csrfToken(): string
    {
        $secret = getenv('JWT_SECRET');
        $cookie = $_COOKIE['auth_token'] ?? null;
        if (!is_string($secret) || $secret === '' || !is_string($cookie) || $cookie === '') {
            throw new RuntimeException('Appeal CSRF configuration missing.');
        }
        return hash_hmac('sha256', 'applicant-appeal-submit:' . $cookie, $secret);
    }

}
