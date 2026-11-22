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

    public function submit(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!is_string($token) || !hash_equals($this->csrfToken(), $token)) {
            Response::json(403, false, null, 'Invalid CSRF token. Reload the form.');
            return;
        }
        try {
            $roundId = $this->positiveId($_POST['round_id'] ?? null);
            $childId = $this->positiveId($_POST['child_id'] ?? null);
            $preferences = $this->idList('preferences');
            $categories = $this->idList('categories');
            $details = $this->details();
            if (!$roundId || !$childId || !$preferences || !$categories) {
                throw new ApplicantSubmissionError(422, 'Choose a child, school and category before submitting.');
            }
            $applicationId = ApplicantApplicationSubmission::submit(
                (int)$user['sub'], $roundId, $childId,
                $preferences, $categories, $details, $_FILES
            );
            Response::json(201, true, ['application_id' => $applicationId], 'Application submitted successfully.');
        } catch (ApplicantSubmissionError $exception) {
            Response::json($exception->getCode(), false, null, $exception->getMessage());
        } catch (PDOException $exception) {
            error_log('Applicant submission SQL: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to submit the application.');
        } catch (Throwable $exception) {
            error_log('Applicant submission: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to submit the application.');
        }
    }

    private function positiveId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false || $id === null ? null : (int)$id;
    }

    private function idList(string $name): array
    {
        $raw = $_POST[$name] ?? null;
        if (!is_string($raw) || strlen($raw) > 5000) {
            throw new ApplicantSubmissionError(422, 'Invalid application selection.');
        }
        $list = json_decode($raw, true);
        if (!is_array($list) || !array_is_list($list) || count($list) > 100) {
            throw new ApplicantSubmissionError(422, 'Invalid application selection.');
        }
        $ids = [];
        foreach ($list as $id) {
            if (!is_int($id) || $id <= 0 || isset($ids[$id])) {
                throw new ApplicantSubmissionError(422, 'Invalid or repeated selection.');
            }
            $ids[$id] = true;
        }
        return array_keys($ids);
    }

    private function details(): array
    {
        $raw = $_POST['details'] ?? null;
        if (!is_string($raw) || strlen($raw) > 20000) {
            throw new ApplicantSubmissionError(422, 'Invalid application answers.');
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || count($data) > 100) {
            throw new ApplicantSubmissionError(422, 'Invalid application answers.');
        }
        $answers = [];
        foreach ($data as $key => $value) {
            $id = $this->positiveId($key);
            if (!$id || !is_string($value) || strlen($value) > 500) {
                throw new ApplicantSubmissionError(422, 'Invalid application answer or field ID.');
            }
            $answers[$id] = trim($value);
        }
        return $answers;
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
