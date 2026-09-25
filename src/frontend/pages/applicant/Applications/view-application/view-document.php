<?php
/**
 * SAMS Secure Document Viewer
 *
 * Validates ownership and streams a stored Applicant document
 * without exposing an arbitrary server file path to the browser.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config.php';
require_once ROOT_PATH . '/db.php';

try {
    $conn = samsDbConnect();

    // auth.php returns JSON errors, which is acceptable for an
    // unauthenticated protected document request.
    require_once ROOT_PATH . '/auth.php';

    $applicationId = filter_input(
        INPUT_GET,
        'application_id',
        FILTER_VALIDATE_INT
    );

    $fieldId = filter_input(
        INPUT_GET,
        'field_id',
        FILTER_VALIDATE_INT
    );

    if (
        !$applicationId ||
        !$fieldId ||
        $applicationId <= 0 ||
        $fieldId <= 0
    ) {
        http_response_code(400);
        exit('Invalid request parameters.');
    }

    // ========================================================
    // VERIFY APPLICATION OWNERSHIP
    // ========================================================
    $stmt = $conn->prepare("
        SELECT 1
        FROM application a
        INNER JOIN child c
            ON a.child_id = c.id
        INNER JOIN applicant_child ac
            ON a.child_id = ac.child_id
        WHERE a.application_id = ?
          AND ac.applicant_id = ?
          AND a.is_deleted = 0
          AND c.is_deleted = 0
        LIMIT 1
    ");

    $stmt->bind_param(
        'ii',
        $applicationId,
        $applicantId
    );

    $stmt->execute();

    $authorized =
        $stmt->get_result()->num_rows > 0;

    $stmt->close();

    if (!$authorized) {
        http_response_code(404);
        exit('Document not found or access denied.');
    }

    // ========================================================
    // GET DOCUMENT RECORD
    // ========================================================
    $stmt = $conn->prepare("
        SELECT
            dr.file_path,
            dr.mime_type,
            f.label
        FROM document_response dr
        INNER JOIN field f
            ON dr.field_id = f.field_id
        WHERE dr.application_id = ?
          AND dr.field_id = ?
          AND f.field_type = 'document'
          AND f.is_deleted = 0
        LIMIT 1
    ");

    $stmt->bind_param(
        'ii',
        $applicationId,
        $fieldId
    );

    $stmt->execute();

    $document = $stmt
        ->get_result()
        ->fetch_assoc();

    $stmt->close();

    if (
        !$document ||
        empty($document['file_path'])
    ) {
        http_response_code(404);
        exit('Document record not found.');
    }

    // ========================================================
    // BUILD + VALIDATE PHYSICAL PATH
    // ========================================================
    $relativePath = ltrim(
        str_replace(
            ['/', '\\'],
            DIRECTORY_SEPARATOR,
            (string) $document['file_path']
        ),
        DIRECTORY_SEPARATOR
    );

    $requestedPath =
        ROOT_PATH .
        DIRECTORY_SEPARATOR .
        $relativePath;

    $absolutePath = realpath($requestedPath);
    $uploadsRoot = realpath(SAMS_UPLOADS_PATH);

    if (
        !$absolutePath ||
        !$uploadsRoot ||
        !is_file($absolutePath)
    ) {
        http_response_code(404);
        exit('Physical document file is missing.');
    }

    $allowedPrefix =
        rtrim(
            $uploadsRoot,
            DIRECTORY_SEPARATOR
        ) . DIRECTORY_SEPARATOR;

    if (
        !str_starts_with(
            $absolutePath,
            $allowedPrefix
        )
    ) {
        http_response_code(403);
        exit('Invalid document path.');
    }

    // ========================================================
    // VERIFY MIME TYPE FROM ACTUAL FILE
    // ========================================================
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file($absolutePath);

    $allowedMimeTypes = [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];

    $mimeType = in_array(
        $detectedMime,
        $allowedMimeTypes,
        true
    )
        ? $detectedMime
        : 'application/octet-stream';

    $fileName = basename($absolutePath);

    $fileName = str_replace(
        ['"', "\r", "\n"],
        '',
        $fileName
    );

    $conn->close();

    // ========================================================
    // STREAM FILE
    // ========================================================
    header('Content-Type: ' . $mimeType);
    header(
        'Content-Length: ' .
        filesize($absolutePath)
    );
    header(
        'Content-Disposition: inline; filename="' .
        $fileName .
        '"'
    );
    header('X-Content-Type-Options: nosniff');
    header(
        'Cache-Control: private, no-store, no-cache, must-revalidate'
    );
    header('Pragma: no-cache');

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    readfile($absolutePath);
    exit;

} catch (mysqli_sql_exception $e) {
    error_log(
        'Document viewer database error: ' .
        $e->getMessage()
    );

    http_response_code(500);
    exit('Unable to load the requested document.');

} catch (Throwable $e) {
    error_log(
        'Document viewer error: ' .
        $e->getMessage()
    );

    http_response_code(500);
    exit('Unable to load the requested document.');
}
