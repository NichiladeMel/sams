<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantInstitution.php';

/** Applicant-only, read-only directory. No personal data is accepted from clients. */
final class ApplicantInstitutionApiController
{
    public function institutions(array $params): void
    {
        header('Cache-Control: no-store');
        Auth::requireApiRole(['applicant']);

        try {
            Response::json(200, true, ApplicantInstitution::all(), 'Institutions retrieved successfully.');
        } catch (PDOException $exception) {
            error_log('Applicant institutions: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load institutions.');
        }
    }
}
