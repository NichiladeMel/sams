<?php
declare(strict_types=1);

class Session
{
    public static function verificationSummary(int $boardId, ?int $evaluationLevelId = null): array
    {
        $pdo = Database::connect();
        $sql = 'SELECT aba.application_id, aba.evaluation_level_id
                FROM application_board_allocation aba
                JOIN application a ON a.application_id = aba.application_id
                WHERE aba.board_id = :board_id AND a.is_deleted = FALSE';
        $params = ['board_id' => $boardId];
        if ($evaluationLevelId !== null) {
            $sql .= ' AND aba.evaluation_level_id = :evaluation_level_id';
            $params['evaluation_level_id'] = $evaluationLevelId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $summary = [
            'assigned' => 0,
            'not_reviewed' => 0,
            'pending_signoff' => 0,
            'verified' => 0,
            'rejected' => 0,
        ];

        foreach ($stmt->fetchAll() as $allocation) {
            $summary['assigned']++;
            $result = self::applicationLane(
                $boardId,
                (int) $allocation['evaluation_level_id'],
                (int) $allocation['application_id']
            );

            if ($result['lane'] === 'not_reviewed') {
                $summary['not_reviewed']++;
            } elseif ($result['lane'] === 'pending_verification') {
                $summary['pending_signoff']++;
            } elseif ($result['lane'] === 'rejected') {
                $summary['rejected']++;
            } else {
                $summary['verified']++;
            }
        }

        return $summary;
    }

    /** Return the lane and currently open flag count across every session of a board/level. */
    public static function applicationLane(int $boardId, int $evaluationLevelId, int $applicationId): array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM review_history h
                 JOIN session s ON s.session_id = h.session_id
                 WHERE h.application_id = :application_id AND h.field_id IS NOT NULL
                   AND s.board_id = :board_id AND s.evaluation_level_id = :evaluation_level_id
                   AND h.action = "flagged"
                   AND NOT EXISTS (
                       SELECT 1 FROM review_history newer
                       JOIN session ns ON ns.session_id = newer.session_id
                       WHERE newer.application_id = h.application_id AND newer.field_id = h.field_id
                         AND ns.board_id = s.board_id AND ns.evaluation_level_id = s.evaluation_level_id
                         AND newer.history_id > h.history_id
                         AND newer.action IN ("flagged", "flag_removed", "dismissed")
                   )) AS flag_count,
                EXISTS (SELECT 1 FROM review_history h JOIN session s ON s.session_id = h.session_id
                        WHERE h.application_id = :application_id_2 AND h.field_id IS NULL
                          AND h.action = "review_completed" AND s.board_id = :board_id_2
                          AND s.evaluation_level_id = :evaluation_level_id_2) AS reviewed,
                (SELECT MAX(h.history_id) FROM review_history h JOIN session s ON s.session_id = h.session_id
                 WHERE h.application_id = :application_id_3 AND s.board_id = :board_id_3
                   AND s.evaluation_level_id = :evaluation_level_id_3) AS latest_change,
                (SELECT MAX(sas.last_history_id) FROM session_application_signoff sas JOIN session s ON s.session_id = sas.session_id
                 WHERE sas.application_id = :application_id_4 AND s.board_id = :board_id_4
                   AND s.evaluation_level_id = :evaluation_level_id_4) AS latest_signoff'
        );

        $params = [
            'application_id' => $applicationId,
            'board_id' => $boardId,
            'evaluation_level_id' => $evaluationLevelId,
            'application_id_2' => $applicationId,
            'board_id_2' => $boardId,
            'evaluation_level_id_2' => $evaluationLevelId,
            'application_id_3' => $applicationId,
            'board_id_3' => $boardId,
            'evaluation_level_id_3' => $evaluationLevelId,
            'application_id_4' => $applicationId,
            'board_id_4' => $boardId,
            'evaluation_level_id_4' => $evaluationLevelId,
        ];

        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];
        $flags = (int) ($row['flag_count'] ?? 0);

        if (!(bool) ($row['reviewed'] ?? false)) {
            $lane = 'not_reviewed';
        }
        elseif ($row['latest_signoff'] !== null && $row['latest_signoff'] >= $row['latest_change']) {
            $lane = $flags > 0 ? 'rejected' : 'verified';
        }
        else {
            $lane = 'pending_verification';
        }

        return ['lane' => $lane, 'flag_count' => $flags];
    }

    /** Highest review_history id for an application, scoped to one board + evaluation level. */
    public static function lastHistoryId(PDO $pdo, int $boardId, int $evaluationLevelId, int $applicationId): ?int
    {
        $stmt = $pdo->prepare(
            'SELECT MAX(h.history_id) FROM review_history h
             JOIN session s ON s.session_id = h.session_id
             WHERE h.application_id = :application_id
               AND s.board_id = :board_id
               AND s.evaluation_level_id = :evaluation_level_id'
        );
        $stmt->execute([
            'application_id' => $applicationId,
            'board_id' => $boardId,
            'evaluation_level_id' => $evaluationLevelId,
        ]);
        $id = $stmt->fetchColumn();
        return $id !== null && $id !== false ? (int) $id : null;
    }

    /** Latest review_history row for one field, scoped to one board + evaluation level. */
    public static function latestFieldHistory(PDO $pdo, int $boardId, int $evaluationLevelId, int $applicationId, int $fieldId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT h.* FROM review_history h
             JOIN session s ON s.session_id = h.session_id
             WHERE h.application_id = :application_id
               AND h.field_id = :field_id
               AND s.board_id = :board_id
               AND s.evaluation_level_id = :evaluation_level_id
             ORDER BY h.history_id DESC
             LIMIT 1'
        );
        $stmt->execute([
            'application_id' => $applicationId,
            'field_id' => $fieldId,
            'board_id' => $boardId,
            'evaluation_level_id' => $evaluationLevelId,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function allForBoard(int $boardId): array
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT
                s.session_id,
                s.title,
                s.scheduled_for,
                s.scheduled_by,
                s.opened_at,
                s.ended_at,
                s.signed_off_at,
                s.board_id,
                s.evaluation_level_id,
                GROUP_CONCAT(DISTINCT sw.board_member_id ORDER BY sw.board_member_id SEPARATOR \',\') AS writer_ids,
                GROUP_CONCAT(DISTINCT ou.name ORDER BY ou.name SEPARATOR \', \') AS writer_name
            FROM session s
            LEFT JOIN session_writers sw
                ON sw.session_id = s.session_id
            LEFT JOIN official_user ou
                ON ou.id = sw.board_member_id
            WHERE s.board_id = :board_id
            AND s.is_deleted = FALSE
            GROUP BY s.session_id, s.title, s.scheduled_for, s.scheduled_by,
                     s.opened_at, s.ended_at, s.signed_off_at,
                     s.board_id, s.evaluation_level_id
            ORDER BY s.scheduled_for DESC'
        );

        $stmt->execute(['board_id' => $boardId]);

        return $stmt->fetchAll();
    }

    public static function find(int $sessionId, int $boardId): ?array
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT
                s.session_id,
                s.title,
                s.scheduled_for,
                s.scheduled_by,
                s.opened_at,
                s.ended_at,
                s.signed_off_at,
                s.board_id,
                s.evaluation_level_id,
                GROUP_CONCAT(DISTINCT sw.board_member_id ORDER BY sw.board_member_id SEPARATOR \',\') AS writer_ids,
                GROUP_CONCAT(DISTINCT ou.name ORDER BY ou.name SEPARATOR \', \') AS writer_name
             FROM session s
             LEFT JOIN session_writers sw
                ON sw.session_id = s.session_id
             LEFT JOIN official_user ou
                ON ou.id = sw.board_member_id
             WHERE s.session_id = :session_id
               AND s.board_id = :board_id
               AND s.is_deleted = FALSE
             GROUP BY s.session_id, s.title, s.scheduled_for, s.scheduled_by,
                      s.opened_at, s.ended_at, s.signed_off_at,
                      s.board_id, s.evaluation_level_id
             LIMIT 1'
        );

        $stmt->execute([
            'session_id' => $sessionId,
            'board_id' => $boardId,
        ]);

        $session = $stmt->fetch();

        return $session ?: null;
    }

    public static function create(
        int $boardId,
        string $title,
        string $scheduledFor,
        int $scheduledBy,
        int $evaluationLevelId,
        ?int $writerId = null
    ): int {
        $pdo = Database::connect();

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO session
                    (title, scheduled_for, scheduled_by, board_id, evaluation_level_id)
                 VALUES
                    (:title, :scheduled_for, :scheduled_by, :board_id, :evaluation_level_id)'
            );

            $stmt->execute([
                'title' => $title,
                'scheduled_for' => $scheduledFor,
                'scheduled_by' => $scheduledBy,
                'board_id' => $boardId,
                'evaluation_level_id' => $evaluationLevelId,
            ]);

            $sessionId = (int) $pdo->lastInsertId();

            if ($writerId !== null) {
                self::setWriter($pdo, $sessionId, $writerId);
            }

            $pdo->commit();

            return $sessionId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function update(
        int $sessionId,
        int $boardId,
        string $title,
        string $scheduledFor,
        int $evaluationLevelId,
        ?int $writerId = null,
        int $updatedBy = 0
    ): bool {
        $pdo = Database::connect();

        if (!self::isPresident($pdo, $boardId, $updatedBy)) return false;

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'UPDATE session
                 SET title = :title,
                     scheduled_for = :scheduled_for,
                     evaluation_level_id = :evaluation_level_id
                 WHERE session_id = :session_id
                   AND board_id = :board_id
                 AND is_deleted = FALSE
                 AND opened_at IS NULL AND ended_at IS NULL AND signed_off_at IS NULL'
            );

            $stmt->execute([
                'title' => $title,
                'scheduled_for' => $scheduledFor,
                'evaluation_level_id' => $evaluationLevelId,
                'session_id' => $sessionId,
                'board_id' => $boardId,
            ]);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                return false;
            }

            self::setWriter($pdo, $sessionId, $writerId);

            $pdo->commit();

            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function softDelete(
        int $sessionId,
        int $boardId,
        int $deletedBy
    ): bool {
        $pdo = Database::connect();

        if (!self::isPresident($pdo, $boardId, $deletedBy)) return false;

        $stmt = $pdo->prepare(
            'UPDATE session
             SET is_deleted = TRUE,
                 deleted_at = NOW(),
                 deleted_by = :deleted_by
             WHERE session_id = :session_id
               AND board_id = :board_id
               AND is_deleted = FALSE
               AND opened_at IS NULL AND ended_at IS NULL AND signed_off_at IS NULL'
        );

        $stmt->execute([
            'deleted_by' => $deletedBy,
            'session_id' => $sessionId,
            'board_id' => $boardId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public static function start(int $sessionId, int $boardId, int $memberId): bool
    {
        $pdo = Database::connect();
        if (!self::isBoardMember($pdo, $boardId, $memberId)
            || (!self::isPresident($pdo, $boardId, $memberId)
                && !self::isSessionWriter($pdo, $sessionId, $memberId))) {
            return false;
        }

        $level = $pdo->prepare(
            'SELECT evaluation_level_id FROM session WHERE session_id = ? AND board_id = ?'
        );
        $level->execute([$sessionId, $boardId]);
        $sessionLevel = $level->fetchColumn();
        $currentLevel = self::currentLevelForBoard($boardId);

        if ($sessionLevel === false || $currentLevel === null || (int) $sessionLevel > $currentLevel) {
            return false;
        }

        $stmt = $pdo->prepare(
            'UPDATE session
             SET opened_at = NOW(),
                 ended_at = NULL
             WHERE session_id = :session_id
               AND board_id = :board_id
               AND is_deleted = FALSE
               AND opened_at IS NULL
               AND ended_at IS NULL'
        );
        $stmt->execute(['session_id' => $sessionId, 'board_id' => $boardId]);
        return $stmt->rowCount() > 0;
    }

    public static function end(int $sessionId, int $boardId, int $memberId): array
    {
        $pdo = Database::connect();
        if (!self::isBoardMember($pdo, $boardId, $memberId)) return ['ok' => false, 'message' => 'You are not a member of this board.'];
        if (!self::isPresident($pdo, $boardId, $memberId)) return ['ok' => false, 'message' => 'Only the board president can end a session.'];

        $state = $pdo->prepare(
            'SELECT opened_at, ended_at, signed_off_at, evaluation_level_id
             FROM session
             WHERE session_id = ?
               AND board_id = ?
               AND is_deleted = FALSE'
        );

        $state->execute([$sessionId, $boardId]);
        $session = $state->fetch();

        if (!$session || !$session['opened_at'] || $session['ended_at'] || $session['signed_off_at']) {
            return ['ok' => false, 'message' => 'Session is not live.'];
        }

        $allocations = $pdo->prepare(
            'SELECT application_id
             FROM application_board_allocation
             WHERE board_id = ?
               AND evaluation_level_id = (
                   SELECT evaluation_level_id
                   FROM session
                   WHERE session_id = ?
               )'
        );

        $allocations->execute([$boardId, $sessionId]);
        $pendingCount = 0;

        foreach ($allocations->fetchAll() as $allocation) {
            $lane = self::applicationLane(
                $boardId,
                (int) $session['evaluation_level_id'],
                (int) $allocation['application_id']
            )['lane'];

            if ($lane === 'pending_verification') {
                $pendingCount++;
            }
        }

        if ($pendingCount > 0) {
            return [
                'ok' => false,
                'message' => "$pendingCount reviewed application(s) still require president sign-off.",
                'pending' => $pendingCount,
            ];
        }

        $stmt = $pdo->prepare(
            'UPDATE session
             SET ended_at = NOW()
             WHERE session_id = :session_id
               AND board_id = :board_id
               AND is_deleted = FALSE
               AND opened_at IS NOT NULL
               AND ended_at IS NULL'
        );
        $stmt->execute(['session_id' => $sessionId, 'board_id' => $boardId]);
        return ['ok' => $stmt->rowCount() > 0, 'message' => $stmt->rowCount() > 0 ? '' : 'Session cannot be ended.'];
    }

    public static function signOffApplication(
        int $sessionId,
        int $boardId,
        int $applicationId,
        int $memberId,
        string $decision,
        int $expectedHistoryId
    ): bool
    {
        $pdo = Database::connect();
        if (!self::isBoardMember($pdo, $boardId, $memberId)
            || !self::isPresident($pdo, $boardId, $memberId)
            || !in_array($decision, ['verified', 'rejected'], true)) {
            return false;
        }

        $session = self::openSession($pdo, $sessionId, $boardId);
        if ($session === null) return false;

        $allocation = $pdo->prepare(
            'SELECT 1
             FROM application_board_allocation
             WHERE board_id = ? AND evaluation_level_id = ? AND application_id = ?'
        );
        $allocation->execute([$boardId, $session['evaluation_level_id'], $applicationId]);

        if (!$allocation->fetchColumn()) {
            return false;
        }

        $lane = self::applicationLane($boardId, (int) $session['evaluation_level_id'], $applicationId);

        if ($lane['lane'] !== 'pending_verification') {
            return false;
        }

        $expectedDecision = $lane['flag_count'] > 0 ? 'rejected' : 'verified';

        if ($decision !== $expectedDecision) {
            return false;
        }

        $lastHistoryId = self::lastHistoryId($pdo, $boardId, (int) $session['evaluation_level_id'], $applicationId);

        if ($lastHistoryId === null || $lastHistoryId !== $expectedHistoryId) {
            return false;
        }

        return self::recordSignoff($pdo, $sessionId, $applicationId, $lastHistoryId, $memberId);
    }

    /** Verify every application in the session's board/level that is pending verification with no open flag. Returns how many were verified. */
    public static function signOffAllVerified(int $sessionId, int $boardId, int $memberId): int
    {
        $pdo = Database::connect();
        if (!self::isBoardMember($pdo, $boardId, $memberId) || !self::isPresident($pdo, $boardId, $memberId)) {
            return 0;
        }

        $session = self::openSession($pdo, $sessionId, $boardId);
        if ($session === null) return 0;
        $evaluationLevelId = (int) $session['evaluation_level_id'];

        $applications = $pdo->prepare(
            'SELECT a.application_id
             FROM application_board_allocation aba
             JOIN application a ON a.application_id = aba.application_id
             WHERE aba.board_id = ? AND aba.evaluation_level_id = ? AND a.is_deleted = FALSE'
        );
        $applications->execute([$boardId, $evaluationLevelId]);

        $verified = 0;
        foreach ($applications->fetchAll(PDO::FETCH_COLUMN) as $applicationId) {
            $applicationId = (int) $applicationId;
            $lane = self::applicationLane($boardId, $evaluationLevelId, $applicationId);
            if ($lane['lane'] !== 'pending_verification' || $lane['flag_count'] > 0) {
                continue;
            }

            $lastHistoryId = self::lastHistoryId($pdo, $boardId, $evaluationLevelId, $applicationId);
            if ($lastHistoryId !== null
                && self::recordSignoff($pdo, $sessionId, $applicationId, $lastHistoryId, $memberId)) {
                $verified++;
            }
        }

        return $verified;
    }

    /** The session row, or null unless it is currently open (started, not ended, not signed off). */
    private static function openSession(PDO $pdo, int $sessionId, int $boardId): ?array
    {
        $state = $pdo->prepare(
            'SELECT opened_at, ended_at, signed_off_at, evaluation_level_id
             FROM session
             WHERE session_id = ? AND board_id = ? AND is_deleted = FALSE'
        );
        $state->execute([$sessionId, $boardId]);
        $session = $state->fetch();

        if (!$session || !$session['opened_at'] || $session['ended_at'] || $session['signed_off_at']) {
            return null;
        }
        return $session;
    }

    private static function recordSignoff(PDO $pdo, int $sessionId, int $applicationId, int $lastHistoryId, int $memberId): bool
    {
        $stmt = $pdo->prepare(
            'INSERT INTO session_application_signoff
                (session_id, application_id, last_history_id, signed_off_at, signed_off_by)
             VALUES
                (:session_id, :application_id, :last_history_id, NOW(), :signed_off_by)'
        );
        return $stmt->execute([
            'session_id' => $sessionId,
            'application_id' => $applicationId,
            'last_history_id' => $lastHistoryId,
            'signed_off_by' => $memberId,
        ]);
    }

    public static function isBoardMember(PDO $pdo, int $boardId, int $memberId): bool
    {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM review_board_members
             WHERE board_id = :board_id
               AND board_member_id = :member_id
               AND removed_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['board_id' => $boardId, 'member_id' => $memberId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function memberOfBoard(int $boardId, int $memberId): bool
    {
        return self::isBoardMember(Database::connect(), $boardId, $memberId);
    }

    public static function isPresident(PDO $pdo, int $boardId, int $memberId): bool
    {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM review_board
             WHERE board_id = :board_id
               AND president_id = :member_id
               AND is_deleted = FALSE
             LIMIT 1'
        );
        $stmt->execute(['board_id' => $boardId, 'member_id' => $memberId]);
        return (bool) $stmt->fetchColumn();
    }

    private static function isSessionWriter(PDO $pdo, int $sessionId, int $memberId): bool
    {
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM session_writers sw JOIN session s
                ON s.session_id = sw.session_id
            WHERE sw.session_id = :session_id
                AND sw.board_member_id = :member_id
                AND s.is_deleted = FALSE
            LIMIT 1'
        );
        $stmt->execute(['session_id' => $sessionId, 'member_id' => $memberId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function reschedule(
        int $sessionId,
        int $boardId,
        string $scheduledFor,
        int $rescheduledBy
    ): bool
    {
        $pdo = Database::connect();
        if (!self::isPresident($pdo, $boardId, $rescheduledBy)) return false;
        $stmt = $pdo->prepare(
            'UPDATE session
             SET scheduled_for = :scheduled_for
             WHERE session_id = :session_id
               AND board_id = :board_id
               AND is_deleted = FALSE
               AND opened_at IS NULL
               AND ended_at IS NULL'
        );
        $stmt->execute(['scheduled_for' => $scheduledFor, 'session_id' => $sessionId, 'board_id' => $boardId]);
        return $stmt->rowCount() > 0;
    }

    public static function assignWriter(int $sessionId, int $boardId, int $writerId, int $assignedBy): bool
    {
        $pdo = Database::connect();
        if (!self::isBoardMember($pdo, $boardId, $assignedBy)
            || !self::isPresident($pdo, $boardId, $assignedBy)) {
            return false;
        }
        $check = $pdo->prepare(
            'SELECT session_id
             FROM session
             WHERE session_id = :session_id
               AND board_id = :board_id
               AND is_deleted = FALSE'
        );
        $check->execute(['session_id' => $sessionId, 'board_id' => $boardId]);
        if (!$check->fetch()) return false;
        if (!self::isBoardMember($pdo, $boardId, $writerId)) return false;
        self::setWriter($pdo, $sessionId, $writerId);
        return true;
    }

    /** The institution+admission round a board belongs to, via its institution_admission_round. */
    private static function institutionContextForBoard(int $boardId): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT iar.institution_id, iar.admission_round_id
             FROM review_board rb
             JOIN institution_admission_round iar
               ON iar.institution_admission_round_id = rb.institution_admission_round_id
             WHERE rb.board_id = :board_id
               AND rb.is_deleted = FALSE'
        );
        $stmt->execute(['board_id' => $boardId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * A level is complete when every board of the institution with applications allocated at that
     * level has completed its verification round there. A level nobody has been assigned work at
     * is not complete.
     */
    public static function isLevelCompleteForInstitution(int $institutionId, int $admissionRoundId, int $evaluationLevelId): bool
    {
        $stmt = Database::connect()->prepare(
            'SELECT
                EXISTS (
                    SELECT 1 FROM application_board_allocation aba
                    WHERE aba.board_id = rb.board_id AND aba.evaluation_level_id = :level_id
                ) AS has_work,
                EXISTS (
                    SELECT 1 FROM review_board_assignment rba
                    WHERE rba.board_id = rb.board_id
                      AND rba.evaluation_level_id = :level_id_2
                      AND rba.completed_at IS NOT NULL
                ) AS is_done
             FROM review_board rb
             JOIN institution_admission_round iar
               ON iar.institution_admission_round_id = rb.institution_admission_round_id
             WHERE iar.institution_id = :institution_id
               AND iar.admission_round_id = :admission_round_id
               AND rb.is_deleted = FALSE'
        );
        $stmt->execute([
            'level_id' => $evaluationLevelId,
            'level_id_2' => $evaluationLevelId,
            'institution_id' => $institutionId,
            'admission_round_id' => $admissionRoundId,
        ]);

        $boardsWithWork = array_filter($stmt->fetchAll(), static fn(array $row): bool => (bool) $row['has_work']);

        if ($boardsWithWork === []) {
            return false;
        }

        foreach ($boardsWithWork as $row) {
            if (!$row['is_done']) {
                return false;
            }
        }

        return true;
    }

    /** The earliest evaluation level of this admission round that is not yet complete for the institution. */
    public static function currentLevelForInstitution(int $institutionId, int $admissionRoundId): ?int
    {
        $stmt = Database::connect()->prepare(
            'SELECT evaluation_level_id
             FROM evaluation_level
             WHERE admission_round_id = :admission_round_id
               AND is_deleted = FALSE
             ORDER BY level_order ASC'
        );
        $stmt->execute(['admission_round_id' => $admissionRoundId]);

        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $levelId) {
            if (!self::isLevelCompleteForInstitution($institutionId, $admissionRoundId, (int) $levelId)) {
                return (int) $levelId;
            }
        }

        return null;
    }

    /** The current evaluation level for this board's institution, or null once every level is complete. */
    public static function currentLevelForBoard(int $boardId): ?int
    {
        $context = self::institutionContextForBoard($boardId);
        if ($context === null) {
            return null;
        }

        return self::currentLevelForInstitution((int) $context['institution_id'], (int) $context['admission_round_id']);
    }

    /**
     * Ordered stage names for a board's admission round, plus the index of the current
     * (first incomplete) stage. The index equals count($names) once every stage is complete.
     */
    public static function stagesForBoard(int $boardId): array
    {
        $context = self::institutionContextForBoard($boardId);
        if ($context === null) {
            return ['names' => [], 'currentIndex' => 0];
        }

        $stmt = Database::connect()->prepare(
            'SELECT evaluation_level_id, name
             FROM evaluation_level
             WHERE admission_round_id = :admission_round_id
               AND is_deleted = FALSE
             ORDER BY level_order ASC'
        );
        $stmt->execute(['admission_round_id' => $context['admission_round_id']]);
        $levels = $stmt->fetchAll();

        $currentLevelId = self::currentLevelForInstitution(
            (int) $context['institution_id'],
            (int) $context['admission_round_id']
        );

        $names = array_column($levels, 'name');
        $currentIndex = count($names);

        foreach ($levels as $index => $level) {
            if ((int) $level['evaluation_level_id'] === $currentLevelId) {
                $currentIndex = $index;
                break;
            }
        }

        return ['names' => $names, 'currentIndex' => $currentIndex];
    }

    /** Whether flags, comments and values for this board/level are locked by a completed verification round. */
    public static function roundLocked(int $boardId, int $evaluationLevelId): bool
    {
        return self::roundCompletion($boardId, $evaluationLevelId) !== null;
    }

    public static function roundCompletion(int $boardId, int $evaluationLevelId): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT rba.completed_at, rba.completed_by, ou.name AS completed_by_name
             FROM review_board_assignment rba
             LEFT JOIN official_user ou ON ou.id = rba.completed_by
             WHERE rba.board_id = :board_id AND rba.evaluation_level_id = :evaluation_level_id'
        );
        $stmt->execute(['board_id' => $boardId, 'evaluation_level_id' => $evaluationLevelId]);
        $row = $stmt->fetch();
        return ($row && $row['completed_at'] !== null) ? $row : null;
    }

    /** True only when every application allocated to this board at this level is Verified or Rejected. */
    public static function roundReadyToComplete(int $boardId, int $evaluationLevelId): bool
    {
        $applicationIds = self::allocatedApplicationIds($boardId, $evaluationLevelId);

        if ($applicationIds === []) {
            return false;
        }

        return self::roundUndecidedCount($boardId, $evaluationLevelId) === 0;
    }

    /** Count of allocated applications at this board/level that are neither Verified nor Rejected. */
    public static function roundUndecidedCount(int $boardId, int $evaluationLevelId): int
    {
        $count = 0;

        foreach (self::allocatedApplicationIds($boardId, $evaluationLevelId) as $applicationId) {
            $lane = self::applicationLane($boardId, $evaluationLevelId, (int) $applicationId);
            if (!in_array($lane['lane'], ['verified', 'rejected'], true)) {
                $count++;
            }
        }

        return $count;
    }

    private static function allocatedApplicationIds(int $boardId, int $evaluationLevelId): array
    {
        $stmt = Database::connect()->prepare(
            'SELECT aba.application_id
             FROM application_board_allocation aba
             JOIN application a ON a.application_id = aba.application_id
             WHERE aba.board_id = :board_id
               AND aba.evaluation_level_id = :evaluation_level_id
               AND a.is_deleted = FALSE'
        );
        $stmt->execute(['board_id' => $boardId, 'evaluation_level_id' => $evaluationLevelId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function completeRound(int $boardId, int $evaluationLevelId, int $memberId): bool
    {
        $pdo = Database::connect();

        if (!self::isPresident($pdo, $boardId, $memberId)
            || self::roundLocked($boardId, $evaluationLevelId)
            || !self::roundReadyToComplete($boardId, $evaluationLevelId)) {
            return false;
        }

        $stmt = $pdo->prepare(
            'UPDATE review_board_assignment
             SET completed_by = :member_id, completed_at = NOW()
             WHERE board_id = :board_id
               AND evaluation_level_id = :evaluation_level_id
               AND completed_at IS NULL'
        );
        $stmt->execute([
            'member_id' => $memberId,
            'board_id' => $boardId,
            'evaluation_level_id' => $evaluationLevelId,
        ]);

        return $stmt->rowCount() > 0;
    }

    private static function setWriter(
        PDO $pdo,
        int $sessionId,
        ?int $writerId
    ): void {
        $delete = $pdo->prepare(
            'DELETE FROM session_writers WHERE session_id = :session_id'
        );

        $delete->execute(['session_id' => $sessionId]);

        if ($writerId !== null) {
            $insert = $pdo->prepare(
                'INSERT INTO session_writers
                    (session_id, board_member_id)
                 VALUES
                    (:session_id, :writer_id)'
            );

            $insert->execute([
                'session_id' => $sessionId,
                'writer_id' => $writerId,
            ]);
        }
    }
}
