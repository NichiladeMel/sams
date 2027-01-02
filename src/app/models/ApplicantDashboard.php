<?php

declare(strict_types=1);

/**
 * Applicant Dashboard Model.
 *
 * Retrieves dashboard information belonging to a particular
 * authenticated applicant.
 *
 * Database access is handled through the shared PDO connection.
 * HTTP responses and authentication are handled by the controller.
 */
final class ApplicantDashboard
{
    /**
     * Retrieve dashboard data for a single applicant.
     *
     * @param int $applicantId Authenticated applicant ID.
     * @return array|null Dashboard data, or null if applicant is invalid.
     */
    public static function findByApplicantId(
        int $applicantId
    ): ?array {
        $pdo = Database::connect();

        // Find the active applicant.
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email
             FROM applicant
             WHERE id = :applicant_id
               AND is_active = TRUE
               AND is_deleted = FALSE'
        );

        $stmt->execute([
            'applicant_id' => $applicantId
        ]);

        $applicant = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($applicant === false) {
            return null;
        }

        // Preserve the response structure used by the Dashboard API.
        $data = [
            'applicant' => [
                'id' => (int) $applicant['id'],
                'full_name' => $applicant['full_name'],
                'email' => $applicant['email'],
            ],
            'children' => [],
            'applications' => [],
            'action_required' => [],
            'notifications' => [],
        ];

        // --------------------------------------------------------
        // CHILDREN
        // --------------------------------------------------------

        // Retrieve a preview of up to three linked children.
        $stmt = $pdo->prepare(
            'SELECT
                c.id,
                c.first_name,
                c.last_name,
                c.dob,
                r.label AS religion
             FROM child c
             INNER JOIN applicant_child ac
                ON ac.child_id = c.id
             LEFT JOIN religion r
                ON r.code = c.religion
             WHERE ac.applicant_id = :applicant_id
               AND c.is_deleted = FALSE
             ORDER BY c.dob DESC
             LIMIT 3'
        );

        $stmt->execute([
            'applicant_id' => $applicantId
        ]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $child) {
            $child['id'] = (int) $child['id'];
            $data['children'][] = $child;
        }

        // --------------------------------------------------------
        // APPLICATIONS
        // --------------------------------------------------------

        $stmt = $pdo->prepare(
            'SELECT
                a.application_id,
                c.first_name AS child_name,
                t.title AS round_name,
                a.submitted_at,
                a.enrolled_institution_id,

                EXISTS (
                    SELECT 1
                    FROM enrollment e
                    WHERE e.application_id = a.application_id
                ) AS has_enrollment

             FROM application a

             INNER JOIN child c
                ON c.id = a.child_id

             INNER JOIN applicant_child ac
                ON ac.child_id = c.id

             INNER JOIN admission_round ar
                ON ar.admission_round_id = a.admission_round_id

             INNER JOIN application_template t
                ON t.id = ar.application_template_id

             WHERE ac.applicant_id = :applicant_id
               AND a.is_deleted = FALSE
               AND c.is_deleted = FALSE
               AND ar.is_deleted = FALSE
               AND t.is_deleted = FALSE

             ORDER BY a.created_at DESC, a.application_id DESC'
        );

        $stmt->execute([
            'applicant_id' => $applicantId
        ]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $application) {
            $id = (int) $application['application_id'];

            $isDraft = $application['submitted_at'] === null;

            $isEnrolled =
                $application['enrolled_institution_id'] !== null
                || (int) $application['has_enrollment'] === 1;

            // These labels reflect submission/enrollment facts,
            // not the complete admission review pipeline.
            $status = $isDraft
                ? 'Draft'
                : ($isEnrolled ? 'Enrolled' : 'Submitted');

            if ($isDraft) {
                $data['action_required'][] = [
                    'application_id' => $id,
                    'child_name' => $application['child_name'],
                    'type' => 'incomplete',
                ];
            }

            $data['applications'][] = [
                'application_id' => $id,
                'child_name' => $application['child_name'],
                'round_name' => $application['round_name'],
                'submitted_at' => $isDraft
                    ? null
                    : date(
                        'd M Y',
                        strtotime($application['submitted_at'])
                    ),
                'status' => $status,
            ];
        }

        // --------------------------------------------------------
        // NOTIFICATIONS
        // --------------------------------------------------------

        // Retrieve the four most recent relevant notifications.
        $stmt = $pdo->prepare(
            'SELECT
                n.id AS notification_id,
                n.message,
                n.timestamp,
                n.application_id

             FROM notification_log n

             INNER JOIN application a
                ON a.application_id = n.application_id

             INNER JOIN child c
                ON c.id = a.child_id

             INNER JOIN applicant_child ac
                ON ac.child_id = c.id

             WHERE ac.applicant_id = :applicant_id
               AND a.is_deleted = FALSE
               AND c.is_deleted = FALSE

             ORDER BY n.timestamp DESC
             LIMIT 4'
        );

        $stmt->execute([
            'applicant_id' => $applicantId
        ]);

        foreach (
            $stmt->fetchAll(PDO::FETCH_ASSOC) as $notification
        ) {
            $notification['notification_id'] =
                (int) $notification['notification_id'];

            $notification['application_id'] =
                (int) $notification['application_id'];

            $notification['timestamp'] = date(
                'd M Y, H:i',
                strtotime($notification['timestamp'])
            );

            $data['notifications'][] = $notification;
        }

        return $data;
    }
}
