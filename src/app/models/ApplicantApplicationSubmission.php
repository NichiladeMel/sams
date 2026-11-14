<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

/**
 * Application creation only. Shared Router/Auth/Database remain unchanged.
 * All submission SQL is intentionally contained in this PDO model.
 */
final class ApplicantApplicationSubmission
{
    /** Prefer an open round, then an upcoming one, then the most recently closed. */
    private static function currentRound(PDO $pdo): ?array
    {
        $stmt = $pdo->query(
            'SELECT ar.admission_round_id, ar.max_school_preferences,
                    ar.cutoff_dob_lower, ar.cutoff_dob_upper,
                    ar.applications_open_date, ar.applications_close_date,
                    ar.application_template_id, at.title AS name,
                    CASE WHEN CURRENT_DATE BETWEEN ar.applications_open_date AND ar.applications_close_date
                              THEN 1 ELSE 0 END AS submission_open
             FROM admission_round ar
             INNER JOIN application_template at ON at.id = ar.application_template_id
             WHERE ar.is_deleted = FALSE AND at.is_deleted = FALSE
               AND ar.is_admission_round_complete = FALSE
             ORDER BY CASE
                 WHEN CURRENT_DATE BETWEEN ar.applications_open_date AND ar.applications_close_date THEN 0
                 WHEN ar.applications_open_date > CURRENT_DATE THEN 1 ELSE 2 END,
                 CASE WHEN ar.applications_open_date > CURRENT_DATE THEN ar.applications_open_date END ASC,
                 ar.applications_open_date DESC
             LIMIT 1'
        );
        $round = $stmt->fetch(PDO::FETCH_ASSOC);
        return $round ?: null;
    }

    /** Only children linked to the caller; age eligibility is displayed and rechecked on submit. */
    private static function ownedChildren(PDO $pdo, int $applicantId, array $round): array
    {
        $stmt = $pdo->prepare(
            'SELECT c.id, c.first_name, c.last_name, c.dob,
                    CASE WHEN (:lower_dob IS NULL OR c.dob >= :lower_cmp)
                           AND (:upper_dob IS NULL OR c.dob <= :upper_cmp)
                         THEN 1 ELSE 0 END AS eligible
             FROM child c
             INNER JOIN applicant_child ac ON ac.child_id = c.id
             WHERE ac.applicant_id = :applicant_id AND c.is_deleted = FALSE
             ORDER BY c.first_name, c.last_name, c.id'
        );
        $stmt->execute([
            'applicant_id' => $applicantId,
            'lower_dob' => $round['cutoff_dob_lower'], 'lower_cmp' => $round['cutoff_dob_lower'],
            'upper_dob' => $round['cutoff_dob_upper'], 'upper_cmp' => $round['cutoff_dob_upper'],
        ]);
        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $child) {
            $child['id'] = (int)$child['id'];
            $child['eligible'] = (bool)$child['eligible'];
            $result[] = $child;
        }
        return $result;
    }

    /** Only active schools participating in the selected round may be preferred. */
    private static function schoolsForRound(PDO $pdo, int $roundId): array
    {
        $stmt = $pdo->prepare(
            'SELECT DISTINCT i.institution_id AS id, i.name, i.address
             FROM institution i
             INNER JOIN institution_admission_round iar
                ON iar.institution_id = i.institution_id
             WHERE iar.admission_round_id = :round_id
               AND iar.is_deleted = FALSE AND i.is_deleted = FALSE
             ORDER BY i.name, i.institution_id'
        );
        $stmt->execute(['round_id' => $roundId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) $row['id'] = (int)$row['id'];
        unset($row);
        return $rows;
    }

    /** Each selectable category belongs to a non-deleted form in the round's template. */
    private static function categoriesForTemplate(PDO $pdo, int $templateId): array
    {
        $stmt = $pdo->prepare(
            'SELECT c.id, c.name, c.description, c.form_id
             FROM category c
             INNER JOIN form frm ON frm.form_id = c.form_id
             WHERE frm.application_template_id = :template_id
               AND frm.is_deleted = FALSE AND c.is_deleted = FALSE
             ORDER BY c.id'
        );
        $stmt->execute(['template_id' => $templateId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            $row['form_id'] = (int)$row['form_id'];
        }
        unset($row);
        return $rows;
    }

    private static function publicRound(array $round): array
    {
        return [
            'admission_round_id' => (int)$round['admission_round_id'],
            'name' => (string)$round['name'],
            'max_school_preferences' => (int)$round['max_school_preferences'],
            'cutoff_dob_lower' => $round['cutoff_dob_lower'],
            'cutoff_dob_upper' => $round['cutoff_dob_upper'],
            'applications_open_date' => $round['applications_open_date'],
            'applications_close_date' => $round['applications_close_date'],
            'submission_open' => (bool)$round['submission_open'],
        ];
    }
}
