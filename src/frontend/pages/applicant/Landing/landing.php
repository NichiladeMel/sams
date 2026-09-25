<?php
/**
 * SAMS Public Landing Page API
 *
 * Returns admission-round information from MariaDB.
 * No Applicant authentication is required for this public endpoint.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once ROOT_PATH . '/api.php';
require_once ROOT_PATH . '/db.php';

try {
    if (
        $_SERVER['REQUEST_METHOD'] !== 'GET' ||
        ($_GET['action'] ?? '') !== 'get_active_round'
    ) {
        samsJsonError('Invalid action requested.', 400);
    }

    $conn = samsDbConnect();

    $sql = "
        SELECT
            ar.admission_round_id,
            ar.max_school_preferences,
            ar.cutoff_dob_lower,
            ar.cutoff_dob_upper,
            ar.applications_open_date,
            ar.applications_close_date,
            at.title AS round_name

        FROM admission_round ar

        INNER JOIN application_template at
            ON ar.application_template_id = at.id

        WHERE ar.is_admission_round_complete = 0
          AND ar.is_deleted = 0
          AND at.is_deleted = 0

        ORDER BY
            CASE
                WHEN CURRENT_DATE BETWEEN
                    ar.applications_open_date
                    AND ar.applications_close_date
                THEN 0

                WHEN ar.applications_open_date > CURRENT_DATE
                THEN 1

                ELSE 2
            END,

            CASE
                WHEN ar.applications_open_date >= CURRENT_DATE
                THEN ar.applications_open_date
            END ASC,

            ar.applications_open_date DESC

        LIMIT 1
    ";

    $result = $conn->query($sql);
    $round = $result->fetch_assoc();

    if (!$round) {
        samsJsonError(
            'No active or upcoming admission round is available.',
            404
        );
    }

    $data = [
        'round_name' => (string) $round['round_name'],
        'open_date' => date(
            'd F Y',
            strtotime((string) $round['applications_open_date'])
        ),
        'close_date' => date(
            'd F Y',
            strtotime((string) $round['applications_close_date'])
        ),
        'dob_lower' => date(
            'd M Y',
            strtotime((string) $round['cutoff_dob_lower'])
        ),
        'dob_upper' => date(
            'd M Y',
            strtotime((string) $round['cutoff_dob_upper'])
        ),
        'max_preferences' =>
            (int) $round['max_school_preferences']
    ];

    // Landing JS currently expects "data", not "payload".
    samsJsonResponse([
        'status' => 'success',
        'data' => $data
    ]);

} catch (mysqli_sql_exception $e) {
    error_log('Landing database error: ' . $e->getMessage());
    samsJsonError(
        'Unable to load admission information.',
        500
    );

} catch (Throwable $e) {
    error_log('Landing error: ' . $e->getMessage());
    samsJsonError('An unexpected error occurred.', 500);
}
