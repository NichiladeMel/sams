<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantApplication.php';

/** Read-only Applicant application APIs. */
final class ApplicantApplicationApiController
{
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
