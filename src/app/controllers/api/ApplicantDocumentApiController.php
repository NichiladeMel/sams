<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicantApplication.php';

/** Streams Applicant-owned documents from private src/uploads only. */
final class ApplicantDocumentApiController
{
    public function view(array $params): void
    {
        header('Cache-Control: private, no-store');
        $user = Auth::requireApiRole(['applicant']);
        $appId = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $fieldId = filter_var($_GET['field_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$appId || !$fieldId) {
            Response::json(400, false, null, 'Invalid document request.');
            return;
        }
        try {
            $document = ApplicantApplication::documentForApplicant((int)$user['sub'], (int)$appId, (int)$fieldId);
        } catch (PDOException $exception) {
            error_log('Applicant document query: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to retrieve document.');
            return;
        }
        if (!$document || !$document['file_path']) {
            Response::json(404, false, null, 'Document not found.');
            return;
        }
        $uploadsRoot = realpath(dirname(__DIR__, 3) . '/uploads');
        $relative = str_replace('\\', '/', (string)$document['file_path']);
        // Stored paths must be uploads/...; reject traversal and absolute paths.
        if (!$uploadsRoot || !preg_match('~^uploads/(?!/)[A-Za-z0-9_./-]+$~D', $relative)
            || in_array('..', explode('/', $relative), true)) {
            Response::json(404, false, null, 'Document not available.');
            return;
        }
        $filename = realpath(dirname(__DIR__, 3) . '/' . $relative);
        $allowedRoot = rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!$filename || !str_starts_with($filename, $allowedRoot) || !is_file($filename) || !is_readable($filename)) {
            Response::json(404, false, null, 'Document not available.');
            return;
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($filename);
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            Response::json(404, false, null, 'Unsupported document type.');
            return;
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filename));
        header('Content-Disposition: inline; filename="application-document"');
        header('X-Content-Type-Options: nosniff');
        header('Pragma: no-cache');
        while (ob_get_level() > 0) ob_end_clean();
        readfile($filename);
    }
}
