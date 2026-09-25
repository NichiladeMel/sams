<?php
/**
 * ============================================================
 * SAMS - Applicant Authentication Guard
 * ============================================================
 *
 * This guard is intended for Applicant JSON API endpoints.
 *
 * After this file is successfully required:
 *
 * $applicantId
 * $applicantName
 * $applicantEmail
 *
 * are available to the endpoint.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/db.php';

// ============================================================
// 1. START SESSION
// ============================================================

// !! STUDY NOTE !!
// Sessions let PHP remember the authenticated Applicant between
// separate browser requests.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ============================================================
// 2. DETERMINE APPLICANT ID
// ============================================================

if (isset($_SESSION['applicant_id'])) {
    if (
        !is_numeric($_SESSION['applicant_id']) ||
        (int) $_SESSION['applicant_id'] <= 0
    ) {
        $_SESSION = [];
        session_destroy();

        samsJsonError(
            'Invalid authentication session. Please log in again.',
            401
        );
    }

    $applicantId = (int) $_SESSION['applicant_id'];

} elseif (SAMS_DEV_AUTH_BYPASS === true) {

    // !! DEVELOPMENT ONLY !!
    // One centralized fallback replaces the many hard-coded IDs
    // that previously existed in different backend files.
    $applicantId = SAMS_DEV_APPLICANT_ID;

} else {

    samsJsonError(
        'Authentication required. Please log in.',
        401,
        ['redirect' => '/login']
    );
}

// ============================================================
// 3. ENSURE DATABASE CONNECTION EXISTS
// ============================================================

if (!isset($conn) || !($conn instanceof mysqli)) {
    try {
        $conn = samsDbConnect();
    } catch (mysqli_sql_exception $e) {
        error_log('SAMS auth database error: ' . $e->getMessage());

        samsJsonError(
            'Unable to connect to the database.',
            500
        );
    }
}

// ============================================================
// 4. VERIFY APPLICANT ACCOUNT
// ============================================================

$sql = "
    SELECT
        id,
        full_name,
        email,
        is_active,
        is_deleted
    FROM applicant
    WHERE id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $applicantId);
$stmt->execute();

$applicant = $stmt
    ->get_result()
    ->fetch_assoc();

$stmt->close();

if (!$applicant) {
    samsJsonError(
        'Your account could not be found. Please log in again.',
        401
    );
}

if ((int) $applicant['is_deleted'] === 1) {
    samsJsonError(
        'This account is no longer available.',
        403
    );
}

if ((int) $applicant['is_active'] !== 1) {
    samsJsonError(
        'This account has been disabled.',
        403
    );
}

// ============================================================
// 5. SAFE AUTHENTICATED VARIABLES
// ============================================================

$applicantId = (int) $applicant['id'];
$applicantName = (string) $applicant['full_name'];
$applicantEmail = (string) ($applicant['email'] ?? '');
