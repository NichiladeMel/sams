<?php
/**
 * SAMS Applicant Notifications API
 *
 * Read/unread state remains a frontend localStorage feature because
 * the current notification_log schema has no is_read column.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once ROOT_PATH . '/api.php';
require_once ROOT_PATH . '/db.php';

try {
    $conn = samsDbConnect();
    require_once ROOT_PATH . '/auth.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        samsJsonError('Method not allowed.', 405);
    }

    $sql = "
        SELECT
            n.id AS notification_id,
            n.timestamp,
            n.event_trigger,
            n.message,
            n.application_id,
            c.first_name,
            c.last_name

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
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $applicantId);
    $stmt->execute();

    $result = $stmt->get_result();
    $notifications = [];

    while ($row = $result->fetch_assoc()) {
        $rawTrigger = strtolower(
            (string) ($row['event_trigger'] ?? '')
        );

        $friendlyType = 'General';

        if (
            str_contains($rawTrigger, 'submit') ||
            str_contains($rawTrigger, 'application')
        ) {
            $friendlyType = 'Application';

        } elseif (
            str_contains($rawTrigger, 'document') ||
            str_contains($rawTrigger, 'verif')
        ) {
            $friendlyType = 'Document Verification';

        } elseif (str_contains($rawTrigger, 'interview')) {
            $friendlyType = 'Interview';

        } elseif (
            str_contains($rawTrigger, 'result') ||
            str_contains($rawTrigger, 'list')
        ) {
            $friendlyType = 'Result';

        } elseif (str_contains($rawTrigger, 'enroll')) {
            $friendlyType = 'Enrollment';

        } elseif (str_contains($rawTrigger, 'appeal')) {
            $friendlyType = 'Appeal';
        }

        // The current notifications.js inserts these values using
        // innerHTML, so user/display text is escaped here for now.
        $notifications[] = [
            'notification_id' =>
                (int) $row['notification_id'],

            'message' => htmlspecialchars(
                (string) $row['message'],
                ENT_QUOTES,
                'UTF-8'
            ),

            'event_trigger' =>
                (string) $row['event_trigger'],

            'friendly_type' => $friendlyType,

            'formatted_date' => date(
                'd M Y, h:i A',
                strtotime((string) $row['timestamp'])
            ),

            'application_id' =>
                (int) $row['application_id'],

            'child_name' => htmlspecialchars(
                trim(
                    (string) $row['first_name'] . ' ' .
                    (string) $row['last_name']
                ),
                ENT_QUOTES,
                'UTF-8'
            )
        ];
    }

    $stmt->close();

    samsJsonSuccess($notifications);

} catch (mysqli_sql_exception $e) {
    error_log('Notifications database error: ' . $e->getMessage());
    samsJsonError('Unable to load notifications.', 500);

} catch (Throwable $e) {
    error_log('Notifications error: ' . $e->getMessage());
    samsJsonError('An unexpected error occurred.', 500);
}
