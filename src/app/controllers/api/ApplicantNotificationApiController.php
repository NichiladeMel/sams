<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantNotification.php';
/** Applicant-only read API; no mark-as-read mutation is supported by the schema. */
final class ApplicantNotificationApiController
{
    public function index(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        try {
            $result = ApplicantNotification::listForApplicant((int)$user['sub'], $_GET);
            Response::json(200, true, $result, 'Notifications retrieved.');
        } catch (InvalidArgumentException $exception) {
            Response::json(422, false, null, $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Applicant notifications: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to retrieve notifications.');
        }
    }
}
