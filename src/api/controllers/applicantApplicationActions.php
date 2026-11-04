<?php
declare(strict_types=1);

/**
 * SAMS Applicant application lifecycle.
 * !! Ownership and CSRF are always enforced on the server.
 * !! Missing official-result publication/offer states are NOT fabricated here.
 */
final class ApplicantApplicationActions
{
    private static function authenticatedApplicant(): ?int
    {
        $payload = AuthMiddleware::requireRole('applicant');
        return $payload === null ? null : (int) $payload['sub'];
    }

    private static function applicationId(string $method): ?int
    {
        $raw = $method === 'GET' ? ($_GET['application_id'] ?? null) : ($_POST['application_id'] ?? null);
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            Response::json(422, false, null, 'Invalid application ID.');
            return null;
        }
        return (int) $id;
    }

    private static function owned(PDO $pdo, int $applicantId, int $id, bool $lock): ?array
    {
        $sql = 'SELECT a.application_id, a.child_id, a.submitted_at,
                       a.is_marked_fraud, a.enrolled_institution_id,
                       ar.is_admission_round_complete, ar.applications_open_date,
                       ar.applications_close_date, ar.application_template_id,
                       (CURRENT_DATE BETWEEN ar.applications_open_date AND ar.applications_close_date) AS is_open_now,
                       DATE_ADD(a.submitted_at, INTERVAL 24 HOUR) AS editable_until,
                       EXISTS(SELECT 1 FROM application_board_allocation ba WHERE ba.application_id = a.application_id) AS has_board_allocation,
                       EXISTS(SELECT 1 FROM session_verifies_field sv WHERE sv.application_id = a.application_id) AS has_verification,
                       TIMESTAMPDIFF(SECOND, a.submitted_at, NOW()) AS seconds_since_submission,
                       EXISTS(SELECT 1 FROM enrollment e WHERE e.application_id = a.application_id) AS has_enrollment,
                       EXISTS(SELECT 1 FROM enlisted_applications ea WHERE ea.application_id = a.application_id) AS has_list_entry
                FROM application a
                INNER JOIN child c ON c.id = a.child_id
                INNER JOIN applicant_child ac ON ac.child_id = c.id
                INNER JOIN admission_round ar ON ar.admission_round_id = a.admission_round_id
                WHERE a.application_id = :id AND ac.applicant_id = :applicant_id
                  AND a.is_deleted = 0 AND c.is_deleted = 0 AND ar.is_deleted = 0
                LIMIT 1';
        if ($lock) $sql .= ' FOR UPDATE';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id, 'applicant_id' => $applicantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    private static function rules(array $row): array
    {
        // !! Conservative policy while withdrawal's final cut-off is undecided:
        //     allow only during an open round and before any official result/offer.
        $open = (int) $row['is_open_now'] === 1 &&
                (int) $row['is_admission_round_complete'] === 0;
        $untouched = (int) $row['has_enrollment'] === 0 &&
                     (int) $row['has_list_entry'] === 0 &&
                     (int) $row['has_board_allocation'] === 0 &&
                     (int) $row['has_verification'] === 0 &&
                     $row['enrolled_institution_id'] === null &&
                     (int) $row['is_marked_fraud'] === 0;
        $age = $row['seconds_since_submission'];
        $within24h = $age !== null && (int) $age >= 0 && (int) $age <= 86400;
        return [
            'can_edit_answers' => $open && $untouched && $within24h,
            'can_withdraw' => $open && $untouched,
            'editable_until' => $row['editable_until'],
            'note' => 'Answer edits: within 24 hours of submission. Withdrawal: open round only, before assessment or enrollment. Final withdrawal policy requires team approval.',
        ];
    }

    public function availability(): void
    {
        $applicantId = self::authenticatedApplicant();
        if ($applicantId === null) return;
        $id = self::applicationId('GET');
        if ($id === null) return;
        try {
            $pdo = Database::connect();
            $row = self::owned($pdo, $applicantId, $id, false);
            if (!$row) {
                Response::json(404, false, null, 'Application not found or access denied.');
                return;
            }
            Response::json(200, true, self::rules($row), 'Available actions retrieved.');
        } catch (PDOException $e) {
            error_log('Applicant action availability: ' . $e->getMessage());
            Response::json(500, false, null, 'Unable to load application actions.');
        }
    }

    public function withdraw(): void
    {
        $applicantId = self::authenticatedApplicant();
        if ($applicantId === null) return;
        $id = self::applicationId('POST');
        if ($id === null) return;
        $pdo = Database::connect();
        try {
            $pdo->beginTransaction();
            $row = self::owned($pdo, $applicantId, $id, true);
            if (!$row) {
                $pdo->rollBack();
                Response::json(404, false, null, 'Application not found or access denied.');
                return;
            }
            if (!self::rules($row)['can_withdraw']) {
                $pdo->rollBack();
                Response::json(409, false, null, 'This application can no longer be withdrawn.');
                return;
            }
            // !! Soft-delete retains historical responses, notifications and FK references.
            // The original submission can be replaced while the round remains open.
            $stmt = $pdo->prepare(
                'UPDATE application SET is_deleted = 1, deleted_at = NOW(), updated_at = NOW()
                 WHERE application_id = :id AND is_deleted = 0'
            );
            $stmt->execute(['id' => $id]);
            $pdo->commit();
            Response::json(200, true, ['application_id' => $id], 'Application withdrawn.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Applicant withdrawal failed: ' . $e->getMessage());
            Response::json(500, false, null, 'Unable to withdraw application.');
        }
    }

    public function editAnswers(): void
    {
        $applicantId = self::authenticatedApplicant();
        if ($applicantId === null) return;
        $id = self::applicationId('POST');
        if ($id === null) return;

        $details = json_decode((string) ($_POST['details'] ?? ''), true);
        if (!is_array($details) || array_is_list($details) || !$details) {
            Response::json(422, false, null, 'Submit a non-empty object of application answers.');
            return;
        }
        $pdo = Database::connect();
        try {
            $pdo->beginTransaction();
            $row = self::owned($pdo, $applicantId, $id, true);
            if (!$row) {
                $pdo->rollBack();
                Response::json(404, false, null, 'Application not found or access denied.');
                return;
            }
            if (!self::rules($row)['can_edit_answers']) {
                $pdo->rollBack();
                Response::json(409, false, null, 'The 24-hour answer editing window has closed.');
                return;
            }
            $stmt = $pdo->prepare(
                'SELECT DISTINCT f.field_id
                 FROM form frm
                 INNER JOIN form_field ff ON frm.form_id = ff.form_id
                 INNER JOIN field f ON ff.field_id = f.field_id
                 INNER JOIN data_field df ON df.field_id = f.field_id
                 WHERE frm.application_template_id = :template_id
                   AND frm.is_deleted = 0 AND f.is_deleted = 0 AND f.field_type = \'data\''
            );
            $stmt->execute(['template_id' => $row['application_template_id']]);
            $valid = array_fill_keys(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), true);
            $insertResponse = $pdo->prepare(
                'INSERT INTO response (application_id, field_id)
                 VALUES (:application_id, :field_id)
                 ON DUPLICATE KEY UPDATE field_id = field_id'
            );
            $upsert = $pdo->prepare(
                'INSERT INTO data_response (application_id, field_id, value)
                 VALUES (:application_id, :field_id, :value)
                 ON DUPLICATE KEY UPDATE value = :updated_value'
            );
            foreach ($details as $rawFieldId => $value) {
                if (!preg_match('/^[1-9][0-9]*$/', (string) $rawFieldId)) {
                    $pdo->rollBack();
                    Response::json(422, false, null, 'Invalid field ID.');
                    return;
                }
                $fieldId = (int) $rawFieldId;
                if (!isset($valid[$fieldId]) || !is_string($value) ||
                    strlen($value) > 500 || trim($value) === '') {
                    $pdo->rollBack();
                    Response::json(422, false, null, 'Invalid application answer.');
                    return;
                }
                $insertResponse->execute(['application_id' => $id, 'field_id' => $fieldId]);
                $upsert->execute([
                    'application_id' => $id, 'field_id' => $fieldId,
                    'value' => trim($value), 'updated_value' => trim($value),
                ]);
            }
            $pdo->prepare('UPDATE application SET updated_at = NOW() WHERE application_id = :id')
                ->execute(['id' => $id]);
            $pdo->commit();
            Response::json(200, true, ['application_id' => $id], 'Application answers updated.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Applicant edit failed: ' . $e->getMessage());
            Response::json(500, false, null, 'Unable to update application answers.');
        }
    }
}
