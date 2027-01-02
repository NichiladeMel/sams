<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/ScoreCalculator.php';

class InstitutionIntake
{
    public static function capacity(int $institutionId): ?array
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT total_seats, armed_forces_seats
             FROM institution
             WHERE institution_id = :id
               AND is_deleted = 0'
        );

        $stmt->execute(['id' => $institutionId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function updateCapacity(
        int $institutionId,
        int $totalSeats
    ): ?array {
        $pdo = Database::connect();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT total_seats, armed_forces_seats
                 FROM institution
                 WHERE institution_id = :id
                   AND is_deleted = 0
                 FOR UPDATE'
            );

            $stmt->execute(['id' => $institutionId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $pdo->rollBack();
                return null;
            }

            $armedForcesSeats = (int) (
                $row['armed_forces_seats'] ?? 0
            );

            if ($totalSeats < $armedForcesSeats) {
                throw new \DomainException(
                    'Total seats cannot be less than Armed Forces seats.'
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE institution
                 SET total_seats = :total_seats,
                     updated_at = NOW()
                 WHERE institution_id = :id
                   AND is_deleted = 0'
            );

            $stmt->execute([
                'total_seats' => $totalSeats,
                'id' => $institutionId,
            ]);

            $pdo->commit();

            return [
                'total_seats' => $totalSeats,
                'armed_forces_seats' => $row['armed_forces_seats'],
            ];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

        private static function openQuotaRound(
        PDO $pdo,
        int $institutionId,
        bool $lock = false
    ): array {
        $sql = 'SELECT iar.institution_admission_round_id,
                       iar.admission_round_id
                FROM institution_admission_round iar
                JOIN admission_round ar
                  ON ar.admission_round_id = iar.admission_round_id
                WHERE iar.institution_id = :institution_id
                  AND iar.status = :status
                  AND iar.is_deleted = 0
                  AND ar.is_deleted = 0
                  AND ar.is_admission_round_complete = 0';

        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'institution_id' => $institutionId,
            'status' => 'open',
        ]);

        $rounds = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($rounds) !== 1) {
            throw new \DomainException(
                'Quota configuration requires exactly one open admission round.'
            );
        }

        return $rounds[0];
    }

    public static function religiousQuotas(int $institutionId): array
    {
        $pdo = Database::connect();
        $round = self::openQuotaRound($pdo, $institutionId);

        $stmt = $pdo->prepare(
            'SELECT religion, percentage
             FROM institution_religious_quota
             WHERE institution_admission_round_id = :round_id
               AND is_deleted = 0'
        );

        $stmt->execute([
            'round_id' => $round['institution_admission_round_id'],
        ]);

        return $round + [
            'quotas' => $stmt->fetchAll(PDO::FETCH_KEY_PAIR),
        ];
    }

    public static function saveReligiousQuotas(
        int $institutionId,
        int $expectedRoundId,
        array $quotas
    ): void {
        $pdo = Database::connect();
        $pdo->beginTransaction();

        try {
            $round = self::openQuotaRound($pdo, $institutionId, true);
            $roundId = (int) $round['institution_admission_round_id'];

            if ($roundId !== $expectedRoundId) {
                throw new \DomainException(
                    'The open admission round changed. Reload the page and try again.'
                );
            }

            $stmt = $pdo->prepare(
                'INSERT INTO institution_religious_quota
                    (institution_admission_round_id, religion, percentage,
                     is_deleted, created_at, updated_at)
                 VALUES (:round_id, :religion, :percentage, 0, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE
                    percentage = :updated_percentage,
                    is_deleted = 0,
                    deleted_at = NULL,
                    updated_at = NOW()'
            );

            foreach ($quotas as $religion => $percentage) {
                $stmt->execute([
                    'round_id' => $roundId,
                    'religion' => $religion,
                    'percentage' => $percentage,
                    'updated_percentage' => $percentage,
                ]);
            }

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    /** Value-prompt fields on the open round's template, with this
     *  institution's configured distance entry mode for each (defaults to
     *  "assist" when never set). */
    public static function distanceFieldSettings(int $institutionId): array
    {
        $pdo = Database::connect();
        $round = self::openQuotaRound($pdo, $institutionId);
        $roundId = (int) $round['institution_admission_round_id'];
        $admissionRoundId = (int) $round['admission_round_id'];

        $stmt = $pdo->prepare(
            'SELECT f.field_id, f.label, f.value_prompt,
                    COALESCE(rfs.distance_mode, "assist") AS distance_mode
             FROM admission_round ar
             JOIN application_template apt ON apt.id = ar.application_template_id
             JOIN form fo ON fo.application_template_id = apt.id
             JOIN form_field ff ON ff.form_id = fo.form_id
             JOIN field f ON f.field_id = ff.field_id
             LEFT JOIN round_field_settings rfs
               ON rfs.field_id = f.field_id
              AND rfs.institution_admission_round_id = :round_id
             WHERE ar.admission_round_id = :admission_round_id
               AND f.value_prompt IS NOT NULL AND f.value_prompt <> ""
               AND f.is_deleted = 0
             GROUP BY f.field_id, f.label, f.value_prompt, rfs.distance_mode
             ORDER BY f.field_order, f.field_id'
        );
        $stmt->execute(['round_id' => $roundId, 'admission_round_id' => $admissionRoundId]);

        return $round + ['fields' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    public static function saveDistanceFieldMode(
        int $institutionId,
        int $expectedRoundId,
        int $fieldId,
        string $mode
    ): void {
        if (!in_array($mode, ['assist', 'authoritative'], true)) {
            throw new \DomainException('Invalid distance mode.');
        }

        $pdo = Database::connect();
        $pdo->beginTransaction();

        try {
            $round = self::openQuotaRound($pdo, $institutionId, true);
            $roundId = (int) $round['institution_admission_round_id'];

            if ($roundId !== $expectedRoundId) {
                throw new \DomainException(
                    'The open admission round changed. Reload the page and try again.'
                );
            }

            $field = $pdo->prepare(
                'SELECT 1
                 FROM admission_round ar
                 JOIN application_template apt ON apt.id = ar.application_template_id
                 JOIN form fo ON fo.application_template_id = apt.id
                 JOIN form_field ff ON ff.form_id = fo.form_id
                 JOIN field f ON f.field_id = ff.field_id
                 WHERE ar.admission_round_id = :admission_round_id
                   AND f.field_id = :field_id
                   AND f.value_prompt IS NOT NULL AND f.value_prompt <> ""
                   AND f.is_deleted = 0
                 LIMIT 1'
            );
            $field->execute([
                'admission_round_id' => $round['admission_round_id'],
                'field_id' => $fieldId,
            ]);

            if (!$field->fetchColumn()) {
                throw new \DomainException('That field is not a distance field on the open round.');
            }

            if ($mode === 'authoritative') {
                $location = $pdo->prepare(
                    'SELECT lat, lng FROM institution WHERE institution_id = :id AND is_deleted = 0'
                );
                $location->execute(['id' => $institutionId]);
                $row = $location->fetch(PDO::FETCH_ASSOC);

                if (!$row || $row['lat'] === null || $row['lng'] === null) {
                    throw new \DomainException(
                        'Pin the school\'s own location in Institution Profile before enabling map-authoritative mode.'
                    );
                }
            }

            $stmt = $pdo->prepare(
                'INSERT INTO round_field_settings
                    (institution_admission_round_id, field_id, distance_mode, updated_at)
                 VALUES (:round_id, :field_id, :mode, NOW())
                 ON DUPLICATE KEY UPDATE
                    distance_mode = :updated_mode,
                    updated_at = NOW()'
            );
            $stmt->execute([
                'round_id' => $roundId,
                'field_id' => $fieldId,
                'mode' => $mode,
                'updated_mode' => $mode,
            ]);

            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

                public static function clearReligiousQuotas(
                int $institutionId,
                int $expectedRoundId
            ): void {
                $pdo = Database::connect();
                $pdo->beginTransaction();

                try {
                    $round = self::openQuotaRound($pdo, $institutionId, true);
                    $roundId = (int) $round['institution_admission_round_id'];

                    if ($roundId !== $expectedRoundId) {
                        throw new \DomainException(
                            'The open admission round changed. Reload the page.'
                        );
                    }

                    $stmt = $pdo->prepare(
                        'UPDATE institution_religious_quota
                        SET is_deleted = 1,
                            deleted_at = NOW(),
                            updated_at = NOW()
                        WHERE institution_admission_round_id = :round_id
                        AND is_deleted = 0'
                    );

                    $stmt->execute(['round_id' => $roundId]);
                    $pdo->commit();
                } catch (\Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    throw $exception;
                }
            }

                  public static function updateInterviewSlot(
                        int $institutionRoundId,
                        int $slotId,
                        int $boardId,
                        string $scheduledAt,
                        int $applicantLimit
                    ): bool {
                        $db = Database::connect();
                        $db->beginTransaction();

                        try {
                            $eligibleSlot = $db->prepare(
                                "SELECT s.interview_slot_id
                                FROM interview_slot AS s
                                JOIN review_board AS current_board ON current_board.board_id = s.board_id
                                JOIN review_board AS new_board
                                ON new_board.institution_admission_round_id = current_board.institution_admission_round_id
                                JOIN institution_admission_round AS iar
                                ON iar.institution_admission_round_id = current_board.institution_admission_round_id
                                WHERE s.interview_slot_id = :slot_id
                                AND iar.institution_admission_round_id = :round_id
                                AND iar.is_deleted = 0
                                AND new_board.board_id = :board_id
                                AND new_board.is_deleted = 0
                                AND EXISTS (
                                    SELECT 1
                                    FROM review_board_assignment AS a
                                    JOIN evaluation_level AS e
                                        ON e.evaluation_level_id = a.evaluation_level_id
                                    WHERE a.board_id = new_board.board_id
                                        AND e.admission_round_id = iar.admission_round_id
                                        AND e.is_deleted = 0
                                        AND e.interview_allocation_mode IN ('M', 'A')
                                )
                                FOR UPDATE"
                            );
                            $eligibleSlot->execute([
                                'slot_id' => $slotId,
                                'round_id' => $institutionRoundId,
                                'board_id' => $boardId,
                            ]);

                            if ($eligibleSlot->fetchColumn() === false) {
                                $db->rollBack();
                                return false;
                            }

                            $countStatement = $db->prepare(
                                'SELECT COUNT(*)
                                FROM interview_slot_assignment
                                WHERE interview_slot_id = :slot_id'
                            );

                            $countStatement->execute([
                                'slot_id' => $slotId,
                            ]);

                            $assignedCount = (int) $countStatement->fetchColumn();

                            if ($applicantLimit < $assignedCount) {
                                throw new DomainException(
                                    "Capacity cannot be less than {$assignedCount} assigned applicants."
                                );
                            }

                            $update = $db->prepare(
                                "UPDATE interview_slot
                                SET board_id = :board_id,
                                    scheduled_at = :scheduled_at,
                                    applicant_limit = :applicant_limit
                                WHERE interview_slot_id = :slot_id"
                            );
                            $update->execute([
                                'board_id' => $boardId,
                                'scheduled_at' => $scheduledAt,
                                'applicant_limit' => $applicantLimit,
                                'slot_id' => $slotId,
                            ]);

                            $db->commit();
                            return true;
                        } catch (\Throwable $exception) {
                            if ($db->inTransaction()) {
                                $db->rollBack();
                            }
                            throw $exception;
                        }
                    }


                  public static function deleteInterviewSlot(int $institutionRoundId, int $slotId): bool
                    {
                        $statement = Database::connect()->prepare(
                            "DELETE s
                            FROM interview_slot AS s
                            JOIN review_board AS b ON b.board_id = s.board_id
                            WHERE s.interview_slot_id = :slot_id
                            AND b.institution_admission_round_id = :round_id"
                        );

                        $statement->execute([
                            'slot_id' => $slotId,
                            'round_id' => $institutionRoundId,
                        ]);

                        return $statement->rowCount() === 1;
                    }


                public static function createInterviewSlot(
                int $institutionRoundId,
                int $boardId,
                string $scheduledAt,
                int $applicantLimit
            ): ?int {
                $db = Database::connect();
                $statement = $db->prepare(
                    "INSERT INTO interview_slot (board_id, scheduled_at, applicant_limit)
                    SELECT b.board_id, :scheduled_at, :applicant_limit
                    FROM review_board AS b
                    JOIN institution_admission_round AS iar
                    ON iar.institution_admission_round_id = b.institution_admission_round_id
                    WHERE b.board_id = :board_id
                    AND iar.institution_admission_round_id = :round_id
                    AND iar.is_deleted = 0
                    AND b.is_deleted = 0
                    AND EXISTS (
                        SELECT 1
                        FROM review_board_assignment AS a
                        JOIN evaluation_level AS e
                            ON e.evaluation_level_id = a.evaluation_level_id
                        WHERE a.board_id = b.board_id
                            AND e.admission_round_id = iar.admission_round_id
                            AND e.is_deleted = 0
                            AND e.interview_allocation_mode IN ('M', 'A')
                    )"
                );

                $statement->execute([
                    'scheduled_at' => $scheduledAt,
                    'applicant_limit' => $applicantLimit,
                    'board_id' => $boardId,
                    'round_id' => $institutionRoundId,
                ]);

                return $statement->rowCount() === 1 ? (int) $db->lastInsertId() : null;
            }
                 
                    public static function countApplicantsAwaitingSlot(int $institutionRoundId): int
                {
                    $statement = Database::connect()->prepare(
                        'SELECT COUNT(*)
                        FROM interview_shortlist AS s
                        JOIN application AS a ON a.application_id = s.application_id
                        WHERE s.institution_admission_round_id = :round_id
                        AND a.is_deleted = 0
                        AND a.is_marked_fraud = 0
                        AND NOT EXISTS (
                            SELECT 1
                            FROM interview_slot_assignment AS x
                            WHERE x.institution_admission_round_id = s.institution_admission_round_id
                                AND x.application_id = s.application_id
                        )'
                    );

                    $statement->execute(['round_id' => $institutionRoundId]);

                    return (int) $statement->fetchColumn();
                }

                    public static function awaitingApplications(int $roundId): array
                {
                    $statement = Database::connect()->prepare(
                        'SELECT s.application_id
                        FROM interview_shortlist AS s
                        JOIN institution_admission_round AS iar
                            ON iar.institution_admission_round_id =
                                s.institution_admission_round_id
                        JOIN application AS a
                            ON a.application_id = s.application_id
                            AND a.admission_round_id = iar.admission_round_id
                        JOIN institution_preference AS ip
                            ON ip.application_id = a.application_id
                            AND ip.institution_id = iar.institution_id
                        WHERE s.institution_admission_round_id = :round_id
                        AND iar.is_deleted = 0
                        AND a.is_deleted = 0
                        AND a.is_marked_fraud = 0
                        AND a.submitted_at IS NOT NULL
                        AND NOT EXISTS (
                            SELECT 1
                            FROM interview_slot_assignment AS x
                            WHERE x.institution_admission_round_id =
                                    s.institution_admission_round_id
                                AND x.application_id = s.application_id
                        )
                        ORDER BY s.application_id'
                    );

                    $statement->execute(['round_id' => $roundId]);

                    return $statement->fetchAll(PDO::FETCH_ASSOC);
                }

                public static function unassignInterviewApplicant(
                    int $institutionId,
                    int $applicationId,
                    int $slotId
                ): void {
                    $db = Database::connect();
                    $db->beginTransaction();

                    try {
                        $rounds = self::activePipelineRounds($institutionId, $db);

                        if (count($rounds) !== 1) {
                            throw new DomainException('One active admission round is required.');
                        }

                        $roundId = (int) $rounds[0]['institution_admission_round_id'];

                        $statement = $db->prepare(
                            'DELETE FROM interview_slot_assignment
                            WHERE institution_admission_round_id = :round_id
                            AND application_id = :application_id
                            AND interview_slot_id = :slot_id'
                        );

                        $statement->execute([
                            'round_id' => $roundId,
                            'application_id' => $applicationId,
                            'slot_id' => $slotId,
                        ]);

                        if ($statement->rowCount() !== 1) {
                            throw new DomainException('Interview assignment not found.');
                        }

                        $db->commit();

                    } catch (Throwable $exception) {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }

                        throw $exception;
                    }
                }

                public static function assignApplicantToSlot(
                    int $institutionId,
                    int $applicationId,
                    int $slotId
                ): void {
                    $db = Database::connect();
                    $db->beginTransaction();

                    try {
                        $rounds = self::activePipelineRounds($institutionId, $db);

                        if (count($rounds) !== 1) {
                            throw new DomainException('One active admission round is required.');
                        }

                        $roundId = (int) $rounds[0]['institution_admission_round_id'];

                        $stmt = $db->prepare(
                            "SELECT s.applicant_limit
                            FROM interview_slot AS s
                            JOIN review_board AS b ON b.board_id = s.board_id
                            WHERE s.interview_slot_id = :slot_id
                            AND b.institution_admission_round_id = :round_id
                            AND b.is_deleted = 0
                            FOR UPDATE"
                        );

                        $stmt->execute([
                            'slot_id' => $slotId,
                            'round_id' => $roundId,
                        ]);

                        $limit = $stmt->fetchColumn();

                        if ($limit === false) {
                            throw new DomainException('Interview slot is unavailable.');
                        }

                        $waiting = self::awaitingApplications($roundId);
                        $waitingIds = array_map('intval', array_column($waiting, 'application_id'));

                        if (!in_array($applicationId, $waitingIds, true)) {
                            throw new DomainException('Applicant is not eligible or is already assigned.');
                        }

                        $stmt = $db->prepare(
                            'SELECT COUNT(*)
                            FROM interview_slot_assignment
                            WHERE interview_slot_id = :slot_id'
                        );

                        $stmt->execute(['slot_id' => $slotId]);

                        if ((int) $stmt->fetchColumn() >= (int) $limit) {
                            throw new DomainException('This interview slot is full.');
                        }

                        $stmt = $db->prepare(
                            'INSERT INTO interview_slot_assignment
                                (institution_admission_round_id,
                                application_id, interview_slot_id)
                            VALUES (:round_id, :application_id, :slot_id)'
                        );

                        $stmt->execute([
                            'round_id' => $roundId,
                            'application_id' => $applicationId,
                            'slot_id' => $slotId,
                        ]);

                        $db->commit();

                    } catch (Throwable $exception) {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }

                        throw $exception;
                    }
                }

                    public static function assignedApplicantsBySlot(int $roundId): array
                {
                    $statement = Database::connect()->prepare(
                        'SELECT x.interview_slot_id, x.application_id
                        FROM interview_slot_assignment AS x
                        JOIN interview_slot AS s
                            ON s.interview_slot_id = x.interview_slot_id
                        JOIN review_board AS b
                            ON b.board_id = s.board_id
                        WHERE b.institution_admission_round_id = :round_id
                        AND x.institution_admission_round_id =
                            b.institution_admission_round_id
                        AND b.is_deleted = 0
                        ORDER BY x.interview_slot_id, x.application_id'
                    );

                    $statement->execute(['round_id' => $roundId]);

                    $assignments = [];

                    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        $assignments[$row['interview_slot_id']][] =
                            (int) $row['application_id'];
                    }

                    return $assignments;
                }
         
                    public static function interviewSchedule(int $institutionRoundId): array
                {
                    $statement = Database::connect()->prepare(
                        "SELECT b.board_id,
                                COALESCE(NULLIF(b.name, ''), CONCAT('Panel ', b.board_id)) AS panel_name,
                                s.interview_slot_id,
                                s.scheduled_at,
                                s.applicant_limit
                        FROM review_board AS b
                        JOIN institution_admission_round AS iar
                        ON iar.institution_admission_round_id = b.institution_admission_round_id
                        LEFT JOIN interview_slot AS s
                        ON s.board_id = b.board_id
                        WHERE b.institution_admission_round_id = :round_id
                        AND iar.is_deleted = 0
                        AND b.is_deleted = 0
                        AND EXISTS (
                            SELECT 1
                            FROM review_board_assignment AS a
                            JOIN evaluation_level AS e
                                ON e.evaluation_level_id = a.evaluation_level_id
                            WHERE a.board_id = b.board_id
                                AND e.admission_round_id = iar.admission_round_id
                                AND e.is_deleted = 0
                                AND e.interview_allocation_mode IN ('M', 'A')
                        )
                        ORDER BY b.board_id, s.scheduled_at"
                    );

                    $statement->execute(['round_id' => $institutionRoundId]);

                    return $statement->fetchAll(PDO::FETCH_ASSOC);
                }

                    public static function deleteListDraft(int $institutionId, int $roundId, int $listId): bool
                            {
                                $statement = Database::connect()->prepare(
                                    "UPDATE `list` AS l
                                    INNER JOIN institution_admission_round AS iar
                                        ON iar.institution_admission_round_id = l.institution_admission_round_id
                                    SET l.is_deleted = 1, l.deleted_at = NOW(), l.updated_at = NOW()
                                    WHERE l.list_id = :list_id
                                    AND iar.institution_id = :institution_id
                                    AND iar.institution_admission_round_id = :round_id
                                    AND iar.is_deleted = 0
                                    AND l.is_draft = 1
                                    AND l.is_deleted = 0"
                                );

                                $statement->execute([
                                    'list_id' => $listId,
                                    'institution_id' => $institutionId,
                                    'round_id' => $roundId,
                                ]);

                                return $statement->rowCount() === 1;
                            }
                 
                       public static function renameListDraft(
                            int $institutionId,
                            int $roundId,
                            int $listId,
                            string $name
                        ): bool {
                            $statement = Database::connect()->prepare(
                                "UPDATE `list` AS l
                                INNER JOIN institution_admission_round AS iar
                                    ON iar.institution_admission_round_id = l.institution_admission_round_id
                                SET l.list_name = :name, l.updated_at = NOW()
                                WHERE l.list_id = :list_id
                                AND iar.institution_id = :institution_id
                                AND iar.institution_admission_round_id = :round_id
                                AND iar.is_deleted = 0
                                AND l.is_draft = 1
                                AND l.is_deleted = 0"
                            );

                            $statement->execute([
                                'name' => $name,
                                'list_id' => $listId,
                                'institution_id' => $institutionId,
                                'round_id' => $roundId,
                            ]);

                            return $statement->rowCount() === 1;
                        }

                    public static function createListDraft(int $institutionId, int $roundId, string $name): bool
                        {
                            $statement = Database::connect()->prepare(
                                "INSERT INTO `list`
                                    (list_name, institution_admission_round_id, is_draft, created_at, updated_at)
                                SELECT :name, institution_admission_round_id, 1, NOW(), NOW()
                                FROM institution_admission_round
                                WHERE institution_admission_round_id = :round_id
                                AND institution_id = :institution_id
                                AND is_deleted = 0"
                            );

                            $statement->execute([
                                'name' => $name,
                                'round_id' => $roundId,
                                'institution_id' => $institutionId,
                            ]);

                            return $statement->rowCount() === 1;
                        }

                            public static function readDraftRanking(
                                    int $institutionId,
                                    int $roundId,
                                    int $listId
                                ): ?array {
                                    $statement = Database::connect()->prepare(
                                        "SELECT r.application_id, r.category_id, c.name AS quota_category,
                                                r.list_rank, r.category_score
                                        FROM `list` AS l
                                        JOIN institution_admission_round AS iar
                                            ON iar.institution_admission_round_id = l.institution_admission_round_id
                                        LEFT JOIN list_draft_ranking AS r ON r.list_id = l.list_id
                                        LEFT JOIN category AS c ON c.id = r.category_id
                                        WHERE l.list_id = :list_id
                                        AND iar.institution_id = :institution_id
                                        AND iar.institution_admission_round_id = :round_id
                                        AND iar.is_deleted = 0
                                        AND l.is_draft = 1
                                        AND l.is_deleted = 0
                                        ORDER BY r.category_id, r.list_rank, r.application_id"
                                    );

                                    $statement->execute([
                                        'list_id' => $listId,
                                        'institution_id' => $institutionId,
                                        'round_id' => $roundId,
                                    ]);

                                    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

                                    if ($rows === []) {
                                        return null;
                                    }

                                    return $rows[0]['application_id'] === null ? [] : $rows;
                                }
                                 
                                    public static function publishDraftRanking(
                                        int $institutionId,
                                        int $roundId,
                                        int $listId
                                    ): ?int {
                                        $pdo = Database::connect();
                                        $pdo->beginTransaction();

                                        try {
                                            $draft = $pdo->prepare(
                                                'SELECT l.list_id
                                                FROM `list` AS l
                                                JOIN institution_admission_round AS r
                                                ON r.institution_admission_round_id = l.institution_admission_round_id
                                                WHERE l.list_id = ?
                                                AND l.institution_admission_round_id = ?
                                                AND r.institution_id = ?
                                                AND l.is_draft = 1
                                                AND l.is_deleted = 0
                                                FOR UPDATE'
                                            );
                                            $draft->execute([$listId, $roundId, $institutionId]);

                                            if ($draft->fetchColumn() === false) {
                                                $pdo->rollBack();
                                                return null;
                                            }

                                            $copy = $pdo->prepare(
                                                'INSERT INTO enlisted_applications
                                                    (list_id, application_id, category_id, list_rank)
                                                SELECT list_id, application_id, category_id, list_rank
                                                FROM list_draft_ranking
                                                WHERE list_id = ?'
                                            );
                                            $copy->execute([$listId]);
                                            $publishedCount = $copy->rowCount();

                                            if ($publishedCount === 0) {
                                                $pdo->rollBack();
                                                return 0;
                                            }

                                            $publish = $pdo->prepare(
                                                'UPDATE `list`
                                                SET is_draft = 0, updated_at = NOW()
                                                WHERE list_id = ?'
                                            );
                                            $publish->execute([$listId]);

                                            $pdo->commit();
                                            return $publishedCount;
                                        } catch (\Throwable $error) {
                                            if ($pdo->inTransaction()) {
                                                $pdo->rollBack();
                                            }

                                            throw $error;
                                        }
                                    }

                         
                            public static function saveDraftRanking(
                                int $institutionId,
                                int $roundId,
                                int $listId,
                                int $categoryId
                            ): ?int {
                                $connection = Database::connect();
                                $connection->beginTransaction();

                                try {
                                    $draft = $connection->prepare(
                                        "SELECT l.list_id
                                        FROM `list` AS l
                                        JOIN institution_admission_round AS iar
                                        ON iar.institution_admission_round_id = l.institution_admission_round_id
                                        WHERE l.list_id = :list_id
                                        AND iar.institution_id = :institution_id
                                        AND iar.institution_admission_round_id = :round_id
                                        AND iar.is_deleted = 0
                                        AND l.is_draft = 1
                                        AND l.is_deleted = 0
                                        FOR UPDATE"
                                    );
                                    $draft->execute([
                                        'list_id' => $listId,
                                        'institution_id' => $institutionId,
                                        'round_id' => $roundId,
                                    ]);

                                    if ($draft->fetchColumn() === false) {
                                        $connection->rollBack();
                                        return null;
                                    }

                                    $rows = array_filter(
                                        self::listRankingPreview($institutionId, $roundId, $connection),
                                        static fn(array $row): bool => (int) $row['category_id'] === $categoryId
                                    );

                                    if ($rows === []) {
                                        $connection->rollBack();
                                        return 0;
                                    }

                                    $delete = $connection->prepare(
                                        "DELETE FROM list_draft_ranking
                                        WHERE list_id = :list_id AND category_id = :category_id"
                                    );
                                    $delete->execute(['list_id' => $listId, 'category_id' => $categoryId]);

                                    $insert = $connection->prepare(
                                        "INSERT INTO list_draft_ranking
                                            (list_id, application_id, category_id, list_rank, category_score)
                                        VALUES (:list_id, :application_id, :category_id, :list_rank, :score)"
                                    );

                                    foreach ($rows as $row) {
                                        $insert->execute([
                                            'list_id' => $listId,
                                            'application_id' => $row['application_id'],
                                            'category_id' => $categoryId,
                                            'list_rank' => $row['preview_rank'],
                                            'score' => $row['category_score'],
                                        ]);
                                    }

                                    $connection->commit();
                                    return count($rows);
                                } catch (\Throwable $error) {
                                    if ($connection->inTransaction()) {
                                        $connection->rollBack();
                                    }
                                    throw $error;
                                }
                            }

                              
                        public static function listRankingPreview(int $institutionId, int $roundId, ?PDO $connection = null): array
                        {
                           $statement = ($connection ?? Database::connect())->prepare(
                                        "SELECT
                                            c.id AS category_id,
                                            c.name AS quota_category,
                                            a.application_id,
                                            ac.score AS category_score,
                                            RANK() OVER (
                                                PARTITION BY c.id
                                                ORDER BY ac.score DESC
                                            ) AS preview_rank
                                        FROM institution_admission_round AS iar
                                        JOIN institution_preference AS ip
                                            ON ip.institution_id = iar.institution_id
                                        JOIN application AS a
                                            ON a.application_id = ip.application_id
                                            AND a.admission_round_id = iar.admission_round_id
                                        JOIN application_category AS ac
                                            ON ac.application_id = a.application_id
                                        JOIN category AS c
                                            ON c.id = ac.category_id
                                        WHERE iar.institution_id = :institution_id
                                        AND iar.institution_admission_round_id = :round_id
                                        AND iar.is_deleted = 0
                                        AND a.is_deleted = 0
                                        AND a.is_marked_fraud = 0
                                        AND a.submitted_at IS NOT NULL
                                        AND c.is_deleted = 0
                                        AND ac.score IS NOT NULL
                                        ORDER BY c.id, preview_rank, a.application_id"
                                    );

                                    $statement->execute([
                                        'institution_id' => $institutionId,
                                        'round_id' => $roundId,
                                    ]);

                                    return $statement->fetchAll(PDO::FETCH_ASSOC);
                                }

                public static function listsForRound(int $institutionId, int $institutionRoundId): array
                    {
                        $statement = Database::connect()->prepare(
                            'SELECT l.list_id, l.list_name, l.created_at, l.updated_at, l.is_draft
                            FROM `list` AS l
                            JOIN institution_admission_round AS iar
                                ON iar.institution_admission_round_id = l.institution_admission_round_id
                            WHERE iar.institution_id = :institution_id
                            AND iar.institution_admission_round_id = :round_id
                            AND iar.is_deleted = 0
                            AND l.is_deleted = 0
                            ORDER BY l.list_id DESC'
                        );

                        $statement->execute([
                            'institution_id' => $institutionId,
                            'round_id' => $institutionRoundId,
                        ]);

                        return $statement->fetchAll(PDO::FETCH_ASSOC);
                    }

                    public static function readPublishedRanking(
                        int $institutionId,
                        int $roundId,
                        int $listId
                    ): ?array {
                        $statement = Database::connect()->prepare(
                            'SELECT e.application_id, e.category_id, c.name AS quota_category, e.list_rank
                            FROM `list` AS l
                            JOIN institution_admission_round AS iar
                                ON iar.institution_admission_round_id = l.institution_admission_round_id
                            LEFT JOIN enlisted_applications AS e ON e.list_id = l.list_id
                            LEFT JOIN category AS c ON c.id = e.category_id
                            WHERE l.list_id = :list_id
                            AND iar.institution_id = :institution_id
                            AND iar.institution_admission_round_id = :round_id
                            AND iar.is_deleted = 0
                            AND l.is_draft = 0
                            AND l.is_deleted = 0
                            ORDER BY e.category_id, e.list_rank, e.application_id'
                        );

                        $statement->execute([
                            'list_id' => $listId,
                            'institution_id' => $institutionId,
                            'round_id' => $roundId,
                        ]);

                        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

                        if ($rows === []) {
                            return null;
                        }

                        return $rows[0]['application_id'] === null ? [] : $rows;
                    }
        public static function countSubmittedApplications(int $institutionId, int $roundId): int
        {
            $statement = Database::connect()->prepare(
                'SELECT COUNT(*)
                FROM institution_preference AS ip
                JOIN application AS a ON a.application_id = ip.application_id
                WHERE ip.institution_id = :institution_id
                AND a.admission_round_id = :round_id
                AND a.submitted_at IS NOT NULL
                AND a.is_deleted = 0'
            );

            $statement->execute([
                'institution_id' => $institutionId,
                'round_id' => $roundId,
            ]);

            return (int) $statement->fetchColumn();
        }
            public static function recentDashboardActivity(
                int $institutionId,
                int $roundId,
                int $institutionRoundId
            ): array {
                $statement = Database::connect()->prepare(
                    "SELECT 'Application submitted',
                            CONCAT('Application #', a.application_id),
                            a.submitted_at AS activity_time
                    FROM application AS a
                    JOIN institution_preference AS ip ON ip.application_id = a.application_id
                    WHERE ip.institution_id = :application_institution_id
                    AND a.admission_round_id = :round_id
                    AND a.submitted_at IS NOT NULL
                    AND a.is_deleted = 0

                    UNION ALL

                    SELECT 'Ranking published',
                            CONCAT(COALESCE(NULLIF(l.list_name, ''), 'Untitled list'),
                                ' (ID ', l.list_id, ')'),
                            l.updated_at
                    FROM `list` AS l
                    JOIN institution_admission_round AS iar
                        ON iar.institution_admission_round_id = l.institution_admission_round_id
                    WHERE iar.institution_id = :list_institution_id
                    AND iar.institution_admission_round_id = :institution_round_id
                    AND iar.is_deleted = 0
                    AND l.is_draft = 0
                    AND l.is_deleted = 0
                    AND l.updated_at IS NOT NULL

                    ORDER BY activity_time DESC
                    LIMIT 5"
                );

                $statement->execute([
                    'application_institution_id' => $institutionId,
                    'round_id' => $roundId,
                    'list_institution_id' => $institutionId,
                    'institution_round_id' => $institutionRoundId,
                ]);

                return $statement->fetchAll(PDO::FETCH_NUM);
            }
            
                    public static function recalculateScores(int $institutionId, int $roundId): array
            {
                $pdo = Database::connect();
                $pdo->beginTransaction();

                try {
                    $rounds = self::activePipelineRounds($institutionId, $pdo);

                    if (count($rounds) !== 1 || (int) $rounds[0]['admission_round_id'] !== $roundId) {
                        throw new \DomainException('The active admission round changed. Refresh the page.');
                    }

                    $read = $pdo->prepare(
                        'SELECT ac.application_id, ac.category_id,
                                f.max_score, f.scoring_type, r.final_verification
                        FROM application_category ac
                        JOIN application a ON a.application_id = ac.application_id
                        JOIN institution_preference ip ON ip.application_id = a.application_id
                        JOIN category c ON c.id = ac.category_id AND c.is_deleted = 0
                        JOIN form frm ON frm.form_id = c.form_id AND frm.is_deleted = 0
                        JOIN form_field ff ON ff.form_id = frm.form_id
                        JOIN field f ON f.field_id = ff.field_id AND f.is_deleted = 0
                        LEFT JOIN response r
                            ON r.application_id = a.application_id AND r.field_id = f.field_id
                        WHERE ip.institution_id = :institution_id
                        AND a.admission_round_id = :round_id
                        AND a.is_deleted = 0
                        AND a.is_marked_fraud = 0
                        AND a.submitted_at IS NOT NULL
                        AND f.max_score IS NOT NULL
                        ORDER BY ac.application_id, ac.category_id, f.field_id
                        FOR UPDATE'
                    );
                    $read->execute(['institution_id' => $institutionId, 'round_id' => $roundId]);

                    $groups = [];
                    foreach ($read->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        $groups[$row['application_id']][$row['category_id']][] = $row;
                    }

                    $save = $pdo->prepare(
                        'UPDATE application_category
                        SET score = :score
                        WHERE application_id = :application_id AND category_id = :category_id'
                    );

                    $counts = ['calculated' => 0, 'pending' => 0, 'unsupported' => 0];

                    foreach ($groups as $applicationId => $categories) {
                        foreach ($categories as $categoryId => $fields) {
                            if (array_unique(array_column($fields, 'scoring_type')) !== ['verified_points']) {
                                $counts['unsupported']++;
                                continue;
                            }

                            $score = ScoreCalculator::calculate($fields);
                            $save->execute([
                                'score' => $score,
                                'application_id' => $applicationId,
                                'category_id' => $categoryId,
                            ]);
                            $counts[$score === null ? 'pending' : 'calculated']++;
                        }
                    }

                    $pdo->commit();
                    return $counts;
                } catch (\Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $exception;
                }
            }

            public static function activePipelineRounds(
                

                int $institutionId,
                ?PDO $transaction = null
            ): array {
                $pdo = $transaction ?? Database::connect();

                $sql = 'SELECT iar.institution_admission_round_id,
                            iar.admission_round_id, iar.status, iar.pipeline_stage
                        FROM institution_admission_round iar
                        JOIN admission_round ar
                        ON ar.admission_round_id = iar.admission_round_id
                        WHERE iar.institution_id = :institution_id
                        AND iar.is_deleted = 0
                        AND ar.is_deleted = 0
                        AND ar.is_admission_round_complete = 0
                        LIMIT 2';

                if ($transaction !== null) {
                    $sql .= ' FOR UPDATE';
                }

                $stmt = $pdo->prepare($sql);
                $stmt->execute(['institution_id' => $institutionId]);
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
                public static function stageNotifications(int $institutionRoundId): array
            {
                $statement = Database::connect()->prepare(
                    "SELECT event_trigger, message, `timestamp` AS created_at,
                            COUNT(*) AS notification_count
                    FROM notification_log
                    WHERE institution_admission_round_id = :round_id
                    AND event_trigger IN (
                        'stage_applications_open',
                        'stage_verification',
                        'stage_interviews',
                        'stage_list_generation',
                        'stage_enrollment'
                    )
                    GROUP BY event_trigger, message, `timestamp`
                    ORDER BY created_at DESC, event_trigger
                    LIMIT 20"
                );

                $statement->execute(['round_id' => $institutionRoundId]);

                return $statement->fetchAll(PDO::FETCH_ASSOC);
            }

            public static function savePipelineStage(
                int $institutionId,
                int $roundId,
                ?string $stage
            ): array {
                $pdo = Database::connect();
                $pdo->beginTransaction();

                try {
                    $rounds = self::activePipelineRounds($institutionId, $pdo);

                    if (count($rounds) !== 1 || (int) $rounds[0]['admission_round_id'] !== $roundId) {
                        throw new \DomainException('The active admission round changed. Refresh the page.');
                    }

                    $round = $rounds[0];
                    $stmt = $pdo->prepare(
                        'UPDATE institution_admission_round
                        SET pipeline_stage = :stage
                        WHERE institution_admission_round_id = :id
                        AND institution_id = :institution_id'
                    );
                    $stmt->execute([
                        'stage' => $stage,
                        'id' => $round['institution_admission_round_id'],
                        'institution_id' => $institutionId,
                    ]);

                                    $notificationMessages = [
                        'applications_open' => 'The applications stage is now open.',
                        'verification' => 'Application verification is in progress.',
                        'interviews' => 'The interview stage has started.',
                        'list_generation' => 'Admission list generation is in progress.',
                        'enrollment' => 'The enrollment stage has started.',
                    ];

                    if ($stage !== null
                        && $stage !== $round['pipeline_stage']
                        && isset($notificationMessages[$stage])
                    ) {
                        $notification = $pdo->prepare(
                            "INSERT INTO notification_log
                                (institution_admission_round_id, application_id,
                                `timestamp`, event_trigger, message)
                            SELECT :institution_round_id, a.application_id, NOW(),
                                    :event_trigger, CONCAT(i.name, ': ', :message)
                            FROM application AS a
                            JOIN institution_preference AS ip
                                ON ip.application_id = a.application_id
                            JOIN institution AS i
                                ON i.institution_id = ip.institution_id
                            WHERE ip.institution_id = :institution_id
                            AND a.admission_round_id = :admission_round_id
                            AND i.is_deleted = 0
                            AND a.is_deleted = 0
                            AND a.is_marked_fraud = 0
                            AND a.submitted_at IS NOT NULL"
                        );

                        $notification->execute([
                            'institution_round_id' => $round['institution_admission_round_id'],
                            'event_trigger' => 'stage_' . $stage,
                            'message' => $notificationMessages[$stage],
                            'institution_id' => $institutionId,
                            'admission_round_id' => $round['admission_round_id'],
                        ]);
                    }

                    $round['pipeline_stage'] = $stage;
                    $pdo->commit();
                    return $round;
                } catch (\Throwable $exception) {
                    $pdo->rollBack();
                    throw $exception;
                }
            }
}
