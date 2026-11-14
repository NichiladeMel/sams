<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../models/ApplicantDashboard.php';

/** Read-only dashboard endpoint; the client never supplies applicant_id. */
final class ApplicantDashboardApiController
{
    public function dashboard(array $params): void
    {
        header('Cache-Control: no-store');
        $user = Auth::requireApiRole(['applicant']);
        $applicantId = filter_var($user['sub'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($applicantId === false || $applicantId === null) {
            Response::json(401, false, null, 'Invalid applicant session.');
            return;
        }

        try {
            $data = ApplicantDashboard::findByApplicantId((int) $applicantId);
            if ($data === null) {
                Response::json(404, false, null, 'Applicant not found.');
                return;
            }
            Response::json(200, true, $data, 'Dashboard data retrieved.');
        } catch (PDOException $exception) {
            error_log('Applicant dashboard database error: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load dashboard data.');
        }
    }
}
