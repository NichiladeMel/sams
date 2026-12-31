<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/ValidatesId.php';
require_once __DIR__ . '/../../models/ApplicantAppeal.php';

/** Applicant-only appeal API. No official decision mutations live here. */
final class ApplicantAppealApiController
{
    use ValidatesId;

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


    /** Foreign and unknown appeal IDs both return 404. */
    public function details(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        $id = $this->positiveId($params['id'] ?? null);
        if ($id === null) {
            Response::json(400, false, null, 'Invalid appeal ID.');
            return;
        }
        try {
            $record = ApplicantAppeal::detailsForApplicant((int)$user['sub'], (int)$id);
            if ($record === null) {
                Response::json(404, false, null, 'Appeal not found.');
                return;
            }
            Response::json(200, true, $record, 'Appeal details retrieved successfully.');
        } catch (Throwable $exception) {
            error_log('Applicant appeal details: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load appeal details.');
        }
    }


    /** Only the signed-in applicant may create a pending appeal. */
    public function submit(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        try {
            if (!is_string($token) || !hash_equals($this->csrfToken(), $token)) {
                Response::json(403, false, null, 'Invalid CSRF token. Reload this form.');
                return;
            }
            if (!empty($_FILES)) {
                throw new ApplicantAppealError('Appeal document uploads are not supported.', 422);
            }
            [$listId, $type, $body] = ApplicantAppeal::validateSubmission(
                $_POST['list_id'] ?? null, $_POST['type'] ?? null, $_POST['body'] ?? null
            );
            $appealId = ApplicantAppeal::submit((int)$user['sub'], $listId, $type, $body);
            Response::json(201, true, ['appeal_id' => $appealId], 'Appeal submitted successfully.');
        } catch (ApplicantAppealError $exception) {
            Response::json($exception->getCode(), false, null, $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Applicant appeal submission: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to submit appeal.');
        }
    }

}
