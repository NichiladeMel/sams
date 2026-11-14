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
}
