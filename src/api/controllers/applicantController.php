<?php
declare(strict_types=1);

class ApplicantController
{
    public function me(): void
    {
        $payload = AuthMiddleware::check();
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, nic, full_name, phone, address, email
             FROM applicant
             WHERE id = :id AND is_deleted = FALSE'
        );
        $stmt->execute(['id' => $payload['sub']]);
        $applicant = $stmt->fetch();

        if (!$applicant) {
            // Token was valid, but the account behind it no longer exists — deleted after the token was issued.
            Response::json(404, false, null, 'Applicant not found.');
            return;
        }

        Response::json(200, true, $applicant, 'Applicant profile retrieved.');
    }

    public function getDashboard(): void
    {
        $payload = AuthMiddleware::check();
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $applicantId = $payload['sub'];
        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'SELECT id, full_name, email
                 FROM applicant
                 WHERE id = :id AND is_deleted = FALSE'
            );
            $stmt->execute(['id' => $applicantId]);
            $applicant = $stmt->fetch();

            if (!$applicant) {
                Response::json(404, false, null, 'Applicant not found.');
                return;
            }

            $dashboardData = [
                'applicant' => [
                    'id' => (int) $applicant['id'],
                    'full_name' => $applicant['full_name'],
                    'email' => $applicant['email'],
                ],
                'applications' => [],
                'action_required' => [],
                'children' => [],
                'notifications' => [],
            ];

            // ========================================================
            // CHILDREN
            // ========================================================
            $stmt = $pdo->prepare(
                'SELECT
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
                 WHERE ac.applicant_id = :applicant_id
                   AND c.is_deleted = 0
                 ORDER BY c.dob DESC
                 LIMIT 3'
            );
            $stmt->execute(['applicant_id' => $applicantId]);

            foreach ($stmt->fetchAll() as $row) {
                $row['id'] = (int) $row['id'];
                $dashboardData['children'][] = $row;
            }

            // ========================================================
            // APPLICATIONS + ACTION REQUIRED
            // ========================================================
            $stmt = $pdo->prepare(
                'SELECT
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

                 WHERE ac.applicant_id = :applicant_id
                   AND a.is_deleted = 0
                   AND c.is_deleted = 0
                   AND ar.is_deleted = 0
                   AND at.is_deleted = 0

                 ORDER BY a.created_at DESC, a.application_id DESC'
            );
            $stmt->execute(['applicant_id' => $applicantId]);

            foreach ($stmt->fetchAll() as $app) {
                $status = 'Under Review';

                if ($app['submitted_at'] === null) {
                    $status = 'Draft';

                    $dashboardData['action_required'][] = [
                        'application_id' => (int) $app['application_id'],
                        'child_name' => (string) $app['child_name'],
                        'type' => 'incomplete',
                    ];
                } elseif (
                    !empty($app['enrolled_institution_id']) ||
                    (int) $app['has_enrollment'] === 1
                ) {
                    $status = 'Enrolled';
                }

                $dashboardData['applications'][] = [
                    'application_id' => (int) $app['application_id'],
                    'child_name' => (string) $app['child_name'],
                    'round_name' => (string) $app['round_name'],
                    'submitted_at' => $app['submitted_at']
                        ? date('d M Y', strtotime((string) $app['submitted_at']))
                        : null,
                    'status' => $status,
                ];
            }

            // ========================================================
            // RECENT NOTIFICATIONS
            // ========================================================
            $stmt = $pdo->prepare(
                'SELECT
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
                 WHERE ac.applicant_id = :applicant_id
                   AND a.is_deleted = 0
                   AND c.is_deleted = 0
                 ORDER BY n.timestamp DESC
                 LIMIT 4'
            );
            $stmt->execute(['applicant_id' => $applicantId]);

            foreach ($stmt->fetchAll() as $row) {
                $row['notification_id'] = (int) $row['notification_id'];
                $row['application_id'] = (int) $row['application_id'];
                $row['timestamp'] = date('d M Y, H:i', strtotime((string) $row['timestamp']));

                $dashboardData['notifications'][] = $row;
            }

            Response::json(200, true, $dashboardData, 'Dashboard data retrieved.');
        } catch (\PDOException $e) {
            error_log('Dashboard database error: ' . $e->getMessage());
            Response::json(500, false, null, 'Unable to load dashboard data.');
        }
    }
}