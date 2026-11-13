<?php
declare(strict_types=1);

/** All Child CRUD SQL lives here; the authenticated applicant ID comes from JWT. */
final class ApplicantChild
{
    public static function listForApplicant(int $applicantId): array
    {
        $stmt = Database::connect()->prepare(
            'SELECT c.id, c.first_name, c.last_name,
                    CASE c.gender WHEN \'M\' THEN \'Male\' WHEN \'F\' THEN \'Female\' ELSE c.gender END AS gender,
                    c.religion, c.birth_certificate_no, c.dob,
                    CASE ac.relationship WHEN \'M\' THEN \'Mother\' WHEN \'F\' THEN \'Father\' WHEN \'G\' THEN \'Guardian\' ELSE ac.relationship END AS relationship,
                    ac.is_primary_guardian,
                    a.application_id, a.submitted_at, a.enrolled_institution_id
             FROM child c
             INNER JOIN applicant_child ac ON ac.child_id = c.id
             LEFT JOIN application a ON a.application_id = (
                 SELECT a2.application_id FROM application a2
                 WHERE a2.child_id = c.id AND a2.is_deleted = FALSE
                 ORDER BY a2.created_at DESC, a2.application_id DESC LIMIT 1
             )
             WHERE ac.applicant_id = :applicant_id AND c.is_deleted = FALSE
             ORDER BY c.created_at DESC, c.id DESC'
        );
        $stmt->execute(['applicant_id' => $applicantId]);
        $children = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['id'] = (int) $row['id'];
            $row['is_primary_guardian'] = (int) $row['is_primary_guardian'];
            $row['application_id'] = $row['application_id'] === null ? null : (int) $row['application_id'];
            $row['application_status'] = $row['application_id'] === null
                ? 'No Application'
                : ($row['enrolled_institution_id'] !== null ? 'Enrolled'
                    : ($row['submitted_at'] !== null ? 'Under Review' : 'Application Draft'));
            $children[] = $row;
        }
        return $children;
    }
}
