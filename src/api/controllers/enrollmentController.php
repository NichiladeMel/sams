<?php
declare(strict_types=1);

class EnrollmentController
{
    // No create/update/delete on this controller at all — enrolment records
    // are written by SAMS's own admission logic, never by an MIS consumer.
    private function respond(array $consumer, string $endpoint, int $status, bool $success, $data, string $message, array $errors = []): void
    {
        Response::json($status, $success, $data, $message, $errors);
        MisConsumerAccessLog::record((int)$consumer['mis_id'], $endpoint, $status);
    }

    public function list(): void
    {
        $consumer = ApiKeyMiddleware::authenticate();
        if ($consumer === null) return;

        $since = isset($_GET['since']) && trim((string)$_GET['since']) !== '' ? trim((string)$_GET['since']) : null;
        if ($since !== null && strtotime($since) === false) {
            $this->respond($consumer, '/enrollments', 422, false, null, 'Validation failed.', ['since' => 'since must be a valid timestamp.']);
            return;
        }

        try {
            $rows = Enrollment::listForInstitution((int)$consumer['institution_id'], $since);
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            $this->respond($consumer, '/enrollments', 500, false, null, 'Failed to retrieve enrolments.');
            return;
        }

        $this->respond($consumer, '/enrollments', 200, true, $rows, 'Enrolments retrieved.');
    }

    public function view(?string $rawId): void
    {
        $consumer = ApiKeyMiddleware::authenticate();
        if ($consumer === null) return;

        $id = (int)$rawId;
        $endpoint = '/enrollments/' . $rawId;

        if ($id <= 0) {
            $this->respond($consumer, $endpoint, 422, false, null, 'Validation failed.', ['id' => 'A valid enrolment id is required.']);
            return;
        }

        try {
            $row = Enrollment::findByIdForInstitution($id, (int)$consumer['institution_id']);
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            $this->respond($consumer, $endpoint, 500, false, null, 'Failed to retrieve enrolment.');
            return;
        }

        if (!$row) {
            $this->respond($consumer, $endpoint, 404, false, null, 'Enrolment not found.');
            return;
        }

        $this->respond($consumer, $endpoint, 200, true, $row, 'Enrolment retrieved.');
    }
}
?>
