<?php
/**
 * SAMS Applications List API
 *
 * Retrieves all admission applications belonging to the
 * authenticated Applicant.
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
            a.application_id,
            a.created_at,
            a.submitted_at,
            a.updated_at,
            a.enrolled_institution_id,
            c.first_name,
            c.last_name,
            at.title AS round_name,
            ar.is_admission_round_complete,

            EXISTS (
                SELECT 1
                FROM enrollment e
                WHERE e.application_id = a.application_id
            ) AS has_enrollment

        FROM application a
        INNER JOIN child c
            ON a.child_id = c.id
        INNER JOIN applicant_child ac
            ON c.id = ac.child_id
        INNER JOIN admission_round ar
            ON a.admission_round_id = ar.admission_round_id
        INNER JOIN application_template at
            ON ar.application_template_id = at.id

        WHERE ac.applicant_id = ?
          AND a.is_deleted = 0
          AND c.is_deleted = 0
          AND ar.is_deleted = 0
          AND at.is_deleted = 0

        ORDER BY a.created_at DESC, a.application_id DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $applicantId);
    $stmt->execute();

    $result = $stmt->get_result();
    $applications = [];

    while ($row = $result->fetch_assoc()) {
        $applicationId = (int) $row['application_id'];

        $status = 'Under Review';

        if ($row['submitted_at'] === null) {
            $status = 'Draft';

        } elseif (
            !empty($row['enrolled_institution_id']) ||
            (int) $row['has_enrollment'] === 1
        ) {
            $status = 'Enrolled';

        } elseif ((int) $row['is_admission_round_complete'] === 1) {
            $status = 'Completed';
        }

        $prefSql = "
            SELECT i.name
            FROM institution_preference ip
            INNER JOIN institution i
                ON ip.institution_id = i.institution_id
            WHERE ip.application_id = ?
              AND i.is_deleted = 0
            ORDER BY ip.preference_number ASC
        ";

        $prefStmt = $conn->prepare($prefSql);
        $prefStmt->bind_param('i', $applicationId);
        $prefStmt->execute();

        $prefResult = $prefStmt->get_result();
        $preferences = [];

        while ($prefRow = $prefResult->fetch_assoc()) {
            $preferences[] = (string) $prefRow['name'];
        }

        $prefStmt->close();

        $submittedDate = $row['submitted_at']
            ? date('d M Y', strtotime((string) $row['submitted_at']))
            : null;

        $updatedSource = $row['updated_at'] ?: $row['created_at'];

        $updatedDate = $updatedSource
            ? date('d M Y, h:i A', strtotime((string) $updatedSource))
            : null;

        $applications[] = [
            'application_id' => $applicationId,
            'child_name' => trim(
                (string) $row['first_name'] . ' ' .
                (string) $row['last_name']
            ),
            'round_name' => (string) $row['round_name'],
            'submitted_date' => $submittedDate,
            'last_updated' => $updatedDate,
            'status' => $status,
            'preferences' => $preferences
        ];
    }

    $stmt->close();

    samsJsonSuccess($applications);

} catch (mysqli_sql_exception $e) {
    error_log('Applications database error: ' . $e->getMessage());
    samsJsonError('Unable to load applications.', 500);

} catch (Throwable $e) {
    error_log('Applications error: ' . $e->getMessage());
    samsJsonError('An unexpected error occurred.', 500);
}
