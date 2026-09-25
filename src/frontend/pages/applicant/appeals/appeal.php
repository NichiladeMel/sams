<?php
/**
 * SAMS Appeal Backend API
 *
 * Handles:
 * 1. Retrieving Applicant appeals
 * 2. Fetching eligible admission lists
 * 3. Submitting a new appeal
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once ROOT_PATH . '/api.php';
require_once ROOT_PATH . '/db.php';

try {
    $conn = samsDbConnect();
    require_once ROOT_PATH . '/auth.php';

    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    // ========================================================
    // ACTION 1: GET APPEALS
    // ========================================================
    if ($action === 'get_appeals' && $_SERVER['REQUEST_METHOD'] === 'GET') {

        $sql = "
            SELECT
                a.appeal_id,
                a.type,
                a.status,
                a.body,
                l.list_name
            FROM appeal a
            INNER JOIN list l
                ON a.list_id = l.list_id
            WHERE a.applicant_id = ?
              AND l.is_deleted = 0
            ORDER BY a.appeal_id DESC
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $applicantId);
        $stmt->execute();

        $result = $stmt->get_result();
        $appeals = [];

        while ($row = $result->fetch_assoc()) {

            // !! STUDY NOTE !!
            // The details modal uses textContent, so the full body is
            // returned as plain data. The current card renderer uses
            // innerHTML, so the shortened preview is HTML-escaped.
            $rawBody = (string) ($row['body'] ?? '');

            $shortRawBody = strlen($rawBody) > 50
                ? substr($rawBody, 0, 50) . '...'
                : $rawBody;

            $appeals[] = [
                'appeal_id' => (int) $row['appeal_id'],
                'list_name' => htmlspecialchars(
                    (string) $row['list_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ),
                'type' => htmlspecialchars(
                    ucwords(str_replace('_', ' ', (string) $row['type'])),
                    ENT_QUOTES,
                    'UTF-8'
                ),
                'status' => ucwords(
                    str_replace('_', ' ', (string) $row['status'])
                ),
                // Current schema has no appeal created_at column.
                'submitted_date' => 'Recent',
                'body' => $rawBody,
                'short_body' => htmlspecialchars(
                    $shortRawBody,
                    ENT_QUOTES,
                    'UTF-8'
                )
            ];
        }

        $stmt->close();

        samsJsonSuccess($appeals);
    }

    // ========================================================
    // ACTION 2: GET ELIGIBLE ADMISSION LISTS
    // ========================================================
    if ($action === 'get_lists' && $_SERVER['REQUEST_METHOD'] === 'GET') {

        $sql = "
            SELECT DISTINCT
                l.list_id,
                l.list_name
            FROM list l
            INNER JOIN enlisted_applications ea
                ON l.list_id = ea.list_id
            INNER JOIN application app
                ON ea.application_id = app.application_id
            INNER JOIN child c
                ON app.child_id = c.id
            INNER JOIN applicant_child ac
                ON c.id = ac.child_id
            WHERE ac.applicant_id = ?
              AND l.is_deleted = 0
              AND app.is_deleted = 0
              AND c.is_deleted = 0
            ORDER BY l.list_id DESC
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $applicantId);
        $stmt->execute();

        $result = $stmt->get_result();
        $lists = [];

        while ($row = $result->fetch_assoc()) {
            $lists[] = [
                'list_id' => (int) $row['list_id'],
                'list_name' => (string) $row['list_name']
            ];
        }

        $stmt->close();

        samsJsonSuccess($lists);
    }

    // ========================================================
    // ACTION 3: SUBMIT APPEAL
    // ========================================================
    if (
        $action === 'submit_appeal' &&
        $_SERVER['REQUEST_METHOD'] === 'POST'
    ) {
        $listId = (int) ($_POST['list_id'] ?? 0);
        $type = trim((string) ($_POST['type'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));

        if ($listId <= 0 || $type === '' || $body === '') {
            samsJsonError('All fields are required.', 422);
        }

        $allowedTypes = [
            'Ranking' => 'ranking',
            'Information' => 'information',
            'Other' => 'other'
        ];

        if (!isset($allowedTypes[$type])) {
            samsJsonError('Invalid appeal type.', 422);
        }

        if (strlen($body) > 5000) {
            samsJsonError(
                'Appeal reason is too long.',
                422
            );
        }

        // Security: verify that this Applicant actually has an
        // application enlisted on the selected list.
        $checkSql = "
            SELECT 1
            FROM list l
            INNER JOIN enlisted_applications ea
                ON l.list_id = ea.list_id
            INNER JOIN application app
                ON ea.application_id = app.application_id
            INNER JOIN child c
                ON app.child_id = c.id
            INNER JOIN applicant_child ac
                ON c.id = ac.child_id
            WHERE ac.applicant_id = ?
              AND l.list_id = ?
              AND l.is_deleted = 0
              AND app.is_deleted = 0
              AND c.is_deleted = 0
            LIMIT 1
        ";

        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param('ii', $applicantId, $listId);
        $checkStmt->execute();

        $isEligible = $checkStmt
            ->get_result()
            ->num_rows > 0;

        $checkStmt->close();

        if (!$isEligible) {
            samsJsonError(
                'You are not eligible to appeal this admission list.',
                403
            );
        }

        $normalizedType = $allowedTypes[$type];
        $status = 'pending';

        $insertSql = "
            INSERT INTO appeal
                (applicant_id, list_id, type, status, body)
            VALUES
                (?, ?, ?, ?, ?)
        ";

        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param(
            'iisss',
            $applicantId,
            $listId,
            $normalizedType,
            $status,
            $body
        );
        $insertStmt->execute();

        $newAppealId = $insertStmt->insert_id;
        $insertStmt->close();

        samsJsonSuccess(
            null,
            'Appeal submitted successfully.',
            ['appeal_id' => $newAppealId]
        );
    }

    samsJsonError('Invalid action requested.', 400);

} catch (mysqli_sql_exception $e) {
    error_log('Appeal database error: ' . $e->getMessage());
    samsJsonError('Unable to process the appeal request.', 500);

} catch (Throwable $e) {
    error_log('Appeal error: ' . $e->getMessage());
    samsJsonError('An unexpected error occurred.', 500);
}
