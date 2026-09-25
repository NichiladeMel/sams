<?php
/**
 * ============================================================
 * SAMS - Shared Database Connection
 * ============================================================
 *
 * Provides one reusable function for creating the MariaDB
 * connection used by all Applicant backend endpoints.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Create and return a MySQLi connection.
 *
 * @throws mysqli_sql_exception when the connection fails.
 */
function samsDbConnect(): mysqli
{
    // !! STUDY NOTE !!
    // Strict MySQLi reporting turns database warnings/errors into
    // exceptions, which lets each endpoint handle them safely.
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conn = new mysqli(
        DB_HOST,
        DB_USER,
        DB_PASS,
        DB_NAME,
        DB_PORT
    );

    // utf8mb4 supports Sinhala, Tamil, emoji and full Unicode.
    $conn->set_charset('utf8mb4');

    return $conn;
}
