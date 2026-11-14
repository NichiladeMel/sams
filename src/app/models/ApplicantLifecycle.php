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
    /** Pure permission policy; the same rules are re-evaluated under lock on POST. */
    public static function permissionFromFacts(array $row): array
    {
        $reason = null;
        if (empty($row['submitted_at'])) {
            $reason = 'The application has not been submitted.';
        } elseif ((int)$row['round_open'] !== 1 || (int)$row['is_admission_round_complete'] !== 0) {
            $reason = 'The admission round is no longer open.';
        } elseif ($row['enrolled_institution_id'] !== null || (int)$row['has_enrollment'] === 1) {
            $reason = 'Enrollment has already been recorded.';
        } elseif ((int)$row['is_marked_fraud'] === 1) {
            $reason = 'An application integrity restriction is active.';
        } else {
            foreach (['has_board_allocation', 'has_verification', 'has_final_verification',
                      'has_category_scores', 'has_preference_decisions', 'has_list_entry'] as $key) {
                if ((int)$row[$key] !== 0) {
                    $reason = 'The application has entered official processing or results.';
                    break;
                }
            }
        }
        return [
            'can_withdraw' => $reason === null,
            'withdraw_reason' => $reason,
            'round_closes_on' => $row['applications_close_date'],
            // No approved offer-response state or reconsideration workflow in current DB contract.
            'can_accept_offer' => false,
            'can_decline_offer' => false,
            'can_request_reconsideration' => false,
        ];
    }

    /** Only expose stages supported by existing rows, without guessing official decisions. */
    private static function recordedStages(array $row): array
    {
        return [
            ['key' => 'submission', 'label' => 'Application submitted', 'recorded' => !empty($row['submitted_at']), 'timestamp' => $row['submitted_at']],
            ['key' => 'allocation', 'label' => 'Board allocation recorded', 'recorded' => (int)$row['has_board_allocation'] === 1, 'timestamp' => null],
            ['key' => 'verification', 'label' => 'Verification activity recorded', 'recorded' => (int)$row['has_verification'] === 1 || (int)$row['has_final_verification'] === 1, 'timestamp' => null],
            ['key' => 'assessment', 'label' => 'Assessment data recorded', 'recorded' => (int)$row['has_category_scores'] === 1 || (int)$row['has_preference_decisions'] === 1, 'timestamp' => null],
            ['key' => 'list', 'label' => 'Admission list entry recorded', 'recorded' => (int)$row['has_list_entry'] === 1, 'timestamp' => null],
            ['key' => 'enrollment', 'label' => 'Enrollment recorded', 'recorded' => $row['enrolled_institution_id'] !== null || (int)$row['has_enrollment'] === 1, 'timestamp' => null],
        ];
    }

    /** Applicant-visible lifecycle summary; deleted/foreign applications return null. */
    public static function read(int $applicantId, int $applicationId): ?array
    {
        $pdo = Database::connect();
        $row = self::owned($pdo, $applicantId, $applicationId);
        if ($row === null) return null;
        return [
            'application_id' => (int)$row['application_id'],
            'round_id' => (int)$row['admission_round_id'],
            'round_complete' => (int)$row['is_admission_round_complete'] === 1,
            'stages' => self::recordedStages($row),
            'preferences' => self::preferences($pdo, $applicationId),
            'permissions' => self::permissionFromFacts($row),
            'notice' => 'Recorded stages are not an offer, acceptance, publication, or final admission decision.',
        ];
    }

    /** Raw preference statuses are informational, never treated as an offer response. */
    private static function preferences(PDO $pdo, int $applicationId): array
    {
        $query = $pdo->prepare('SELECT p.institution_id, p.preference_number, p.status, i.name AS institution_name
            FROM institution_preference p
            INNER JOIN institution i ON i.institution_id = p.institution_id AND i.is_deleted = FALSE
            WHERE p.application_id = :id ORDER BY p.preference_number, p.institution_id');
        $query->execute(['id' => $applicationId]);
        return array_map(static function (array $record): array {
            return [
                'institution_id' => (int)$record['institution_id'],
                'preference_number' => (int)$record['preference_number'],
                'institution_name' => $record['institution_name'],
                'recorded_status' => $record['status'],
            ];
        }, $query->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Soft-delete only after repeating ownership and eligibility checks under row lock. */
    public static function withdraw(int $applicantId, int $applicationId): array
    {
        $pdo = Database::connect();
        try {
            $pdo->beginTransaction();
            $row = self::owned($pdo, $applicantId, $applicationId, true);
            if ($row === null) {
                throw new ApplicantLifecycleError('Application not found.', 404);
            }
            $permission = self::permissionFromFacts($row);
            if (!$permission['can_withdraw']) {
                throw new ApplicantLifecycleError($permission['withdraw_reason'] ?? 'Withdrawal is not permitted.', 409);
            }
            $update = $pdo->prepare('UPDATE application
                SET is_deleted = TRUE, deleted_at = NOW(), updated_at = NOW()
                WHERE application_id = :id AND is_deleted = FALSE');
            $update->execute(['id' => $applicationId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('The application changed during withdrawal.');
            }
            $pdo->commit();
            return ['application_id' => $applicationId, 'withdrawn' => true];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

}

/** HTTP-safe business error; constructor order matches PHP's (message, code). */
final class ApplicantLifecycleError extends RuntimeException {}
