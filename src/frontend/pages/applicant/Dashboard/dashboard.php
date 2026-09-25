<?php
/**
 * SAMS Applicant Dashboard API
 *
 * The Dashboard page itself is now Dashboard/index.php.
 * This file is API-only and serves dashboard data to dashboard.js.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once ROOT_PATH . '/api.php';
require_once ROOT_PATH . '/db.php';

try {
    $conn = samsDbConnect();
    require_once ROOT_PATH . '/auth.php';

    if (
        $_SERVER['REQUEST_METHOD'] !== 'GET' ||
        ($_GET['action'] ?? '') !== 'get_data'
    ) {
        samsJsonError('Invalid dashboard action.', 400);
    }

    $dashboardData = [
        'applicant' => [
            'id' => $applicantId,
            'full_name' => $applicantName,
            'email' => $applicantEmail
        ],
        'applications' => [],
        'action_required' => [],
        'children' => [],
        'notifications' => []
    ];

    // ========================================================
    // CHILDREN
    // ========================================================
    $sqlChildren = "
        SELECT
            c.id,
            c.first_name,
            c.last_name,
            c.dob,
            r.label AS religion
        FROM child c
        INNER JOIN applicant_child ac
            ON c.id = ac.child_id
        LEFT JOIN religion r
            ON c.religion = r.code
        WHERE ac.applicant_id = ?
          AND c.is_deleted = 0
        ORDER BY c.dob DESC
        LIMIT 3
    ";

    $stmt = $conn->prepare($sqlChildren);
    $stmt->bind_param('i', $applicantId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $row['id'] = (int) $row['id'];
        $dashboardData['children'][] = $row;
    }

    $stmt->close();

    // ========================================================
    // APPLICATIONS + ACTION REQUIRED
    // ========================================================
    $sqlApplications = "
        SELECT
            a.application_id,
            c.first_name AS child_name,
            at.title AS round_name,
            a.submitted_at,
            a.enrolled_institution_id,

            EXISTS (
                SELECT 1
                FROM enrollment e
                WHERE e.application_id = a.application_id
            ) AS has_enrollment

        FROM application a
        INNER JOIN child c
            ON a.child_id = c.id
        INNER JOIN admission_round ar
            ON a.admission_round_id = ar.admission_round_id
        INNER JOIN application_template at
            ON ar.application_template_id = at.id
        INNER JOIN applicant_child ac
            ON c.id = ac.child_id

        WHERE ac.applicant_id = ?
          AND a.is_deleted = 0
          AND c.is_deleted = 0
          AND ar.is_deleted = 0
          AND at.is_deleted = 0

        ORDER BY a.created_at DESC, a.application_id DESC
    ";

    $stmt = $conn->prepare($sqlApplications);
    $stmt->bind_param('i', $applicantId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($app = $result->fetch_assoc()) {
        $status = 'Under Review';

        if ($app['submitted_at'] === null) {
            $status = 'Draft';

            $dashboardData['action_required'][] = [
                'application_id' =>
                    (int) $app['application_id'],
                'child_name' =>
                    (string) $app['child_name'],
                'type' => 'incomplete'
            ];

        } elseif (
            !empty($app['enrolled_institution_id']) ||
            (int) $app['has_enrollment'] === 1
        ) {
            $status = 'Enrolled';
        }

        $dashboardData['applications'][] = [
            'application_id' =>
                (int) $app['application_id'],
            'child_name' =>
                (string) $app['child_name'],
            'round_name' =>
                (string) $app['round_name'],
            'submitted_at' =>
                $app['submitted_at']
                    ? date(
                        'd M Y',
                        strtotime((string) $app['submitted_at'])
                    )
                    : null,
            'status' => $status
        ];
    }

    $stmt->close();

    // ========================================================
    // RECENT NOTIFICATIONS
    // ========================================================
    $sqlNotifications = "
        SELECT
            n.id AS notification_id,
            n.message,
            n.timestamp,
            n.application_id
        FROM notification_log n
        INNER JOIN application a
            ON n.application_id = a.application_id
        INNER JOIN child c
            ON a.child_id = c.id
        INNER JOIN applicant_child ac
            ON c.id = ac.child_id
        WHERE ac.applicant_id = ?
          AND a.is_deleted = 0
          AND c.is_deleted = 0
        ORDER BY n.timestamp DESC
        LIMIT 4
    ";

    $stmt = $conn->prepare($sqlNotifications);
    $stmt->bind_param('i', $applicantId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $row['notification_id'] =
            (int) $row['notification_id'];

        $row['application_id'] =
            (int) $row['application_id'];

        $row['timestamp'] = date(
            'd M Y, H:i',
            strtotime((string) $row['timestamp'])
        );

        $dashboardData['notifications'][] = $row;
    }

    $stmt->close();

    samsJsonSuccess($dashboardData);

} catch (mysqli_sql_exception $e) {
    error_log('Dashboard database error: ' . $e->getMessage());
    samsJsonError('Unable to load dashboard data.', 500);

} catch (Throwable $e) {
    error_log('Dashboard error: ' . $e->getMessage());
    samsJsonError('An unexpected error occurred.', 500);
}
