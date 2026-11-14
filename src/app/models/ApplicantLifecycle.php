<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';

/** Applicant-owned lifecycle reads and conservative application withdrawal. */
final class ApplicantLifecycle
{
    /** Always find the applicant through the application's child, never a posted applicant ID. */
    private static function owned(PDO $pdo, int $applicantId, int $applicationId, bool $lock = false): ?array
    {
        $sql = <<<'SQL'
SELECT a.application_id, a.submitted_at, a.created_at, a.updated_at, a.is_marked_fraud,
       a.enrolled_institution_id, ar.admission_round_id, ar.applications_close_date,
       ar.is_admission_round_complete,
       (CURRENT_DATE BETWEEN ar.applications_open_date AND ar.applications_close_date) AS round_open,
       EXISTS(SELECT 1 FROM application_board_allocation ba WHERE ba.application_id = a.application_id) AS has_board_allocation,
       EXISTS(SELECT 1 FROM session_verifies_field sv WHERE sv.application_id = a.application_id) AS has_verification,
       EXISTS(SELECT 1 FROM response r WHERE r.application_id = a.application_id AND r.final_verification IS NOT NULL) AS has_final_verification,
       EXISTS(SELECT 1 FROM application_category acat WHERE acat.application_id = a.application_id AND acat.score IS NOT NULL) AS has_category_scores,
       EXISTS(SELECT 1 FROM institution_preference ip WHERE ip.application_id = a.application_id AND
              (ip.score IS NOT NULL OR (ip.status IS NOT NULL AND LOWER(TRIM(ip.status)) NOT IN ('', 'pending')))) AS has_preference_decisions,
       EXISTS(SELECT 1 FROM enlisted_applications ea WHERE ea.application_id = a.application_id) AS has_list_entry,
       EXISTS(SELECT 1 FROM enrollment e WHERE e.application_id = a.application_id) AS has_enrollment
FROM application a
INNER JOIN child c ON c.id = a.child_id AND c.is_deleted = FALSE
INNER JOIN applicant_child ac ON ac.child_id = c.id AND ac.applicant_id = :applicant_id
INNER JOIN admission_round ar ON ar.admission_round_id = a.admission_round_id AND ar.is_deleted = FALSE
WHERE a.application_id = :application_id AND a.is_deleted = FALSE
LIMIT 1
SQL;
        if ($lock) $sql .= ' FOR UPDATE';
        $query = $pdo->prepare($sql);
        $query->execute(['applicant_id' => $applicantId, 'application_id' => $applicationId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }
}
