<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantApplication.php';

/** Read-only Applicant application APIs. */
final class ApplicantApplicationApiController
{
    public function details(array $params): void
    {
        header('Cache-Control: no-store');
        $user = Auth::requireApiRole(['applicant']);
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            Response::json(400, false, null, 'Invalid application ID.');
            return;
        }
        try {
            $data = ApplicantApplication::detailsForApplicant((int)$user['sub'], (int)$id);
            if ($data === null) {
                Response::json(404, false, null, 'Application not found.');
                return;
            }
            Response::json(200, true, $data, 'Application details retrieved successfully.');
        } catch (PDOException $exception) {
            error_log('Applicant application details: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load application details.');
        }
    }

    public function applications(array $params): void
    {
        header('Cache-Control: no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            Response::json(200, true, ApplicantApplication::listForApplicant((int)$user['sub']), 'Applications retrieved successfully.');
        } catch (PDOException $exception) {
            error_log('Applicant applications list: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load applications.');
        }
    }
}
