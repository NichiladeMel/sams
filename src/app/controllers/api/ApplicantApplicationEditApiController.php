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

    /** Validate identity and CSRF before accepting multipart input. */
    public function save(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        $id = $this->positiveId($params['id'] ?? null);
        if ($id === null) {
            Response::json(400, false, null, 'Invalid application ID.');
            return;
        }
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!is_string($token) || !hash_equals($this->csrfToken(), $token)) {
            Response::json(403, false, null, 'Invalid CSRF token. Reload the form.');
            return;
        }
        try {
            $preferences = $this->ids($_POST['preferences'] ?? null);
            $categories = $this->ids($_POST['categories'] ?? null);
            $details = $this->answers($_POST['details'] ?? null);
            ApplicantApplicationEdit::save((int)$user['sub'], $id, $preferences, $categories, $details, $_FILES);
            Response::json(200, true, ['application_id' => $id], 'Application updated successfully.');
        } catch (ApplicantSubmissionError $exception) {
            Response::json($exception->getCode(), false, null, $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Applicant full edit: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to update application.');
        }
    }

    /** Strict JSON array of unique positive integer IDs. */
    private function ids(mixed $raw): array
    {
        if (!is_string($raw) || strlen($raw) > 5000) throw new ApplicantSubmissionError(422, 'Invalid selection.');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !array_is_list($decoded) || !$decoded || count($decoded) > 100) {
            throw new ApplicantSubmissionError(422, 'Select at least one valid item.');
        }
        $items = [];
        foreach ($decoded as $id) {
            if (!is_int($id) || $id < 1 || isset($items[$id])) {
                throw new ApplicantSubmissionError(422, 'Invalid or repeated selection.');
            }
            $items[$id] = true;
        }
        return array_keys($items);
    }

    /** Strict field-id mapping; no unvalidated JSON objects or nested payloads. */
    private function answers(mixed $raw): array
    {
        if (!is_string($raw) || strlen($raw) > 20000) throw new ApplicantSubmissionError(422, 'Invalid answers.');
        $data = json_decode($raw, true);
        if (!is_array($data) || count($data) > 100) throw new ApplicantSubmissionError(422, 'Invalid answers.');
        $values = [];
        foreach ($data as $key => $value) {
            $id = $this->positiveId($key);
            if (!$id || !is_string($value) || strlen($value) > 500) {
                throw new ApplicantSubmissionError(422, 'Invalid answer field.');
            }
            $values[$id] = trim($value);
        }
        return $values;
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
