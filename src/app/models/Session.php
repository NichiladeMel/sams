<?php
declare(strict_types=1);

class Session
{
    public static function verificationSummary(int $boardId): array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT
                COUNT(*) AS assigned,
                SUM(CASE WHEN NOT EXISTS (
                    SELECT 1
                    FROM session_verifies_field svf
                    JOIN session vs ON vs.session_id = svf.session_id
                    WHERE svf.application_id = aba.application_id
                      AND vs.board_id = aba.board_id
                      AND vs.evaluation_level_id = aba.evaluation_level_id
                ) THEN 1 ELSE 0 END) AS not_reviewed,
                SUM(CASE WHEN EXISTS (
                    SELECT 1
                    FROM session_verifies_field svf
                    JOIN session vs ON vs.session_id = svf.session_id
                    WHERE svf.application_id = aba.application_id
                      AND vs.board_id = aba.board_id
                      AND vs.evaluation_level_id = aba.evaluation_level_id
                ) AND NOT EXISTS (
                    SELECT 1
                    FROM session_application_signoff sas
                    JOIN session ss ON ss.session_id = sas.session_id
                    WHERE sas.application_id = aba.application_id
                      AND ss.board_id = aba.board_id
                      AND ss.evaluation_level_id = aba.evaluation_level_id
                ) THEN 1 ELSE 0 END) AS pending_signoff,
                SUM(CASE WHEN EXISTS (
                    SELECT 1
                    FROM session_application_signoff sas
                    JOIN session ss ON ss.session_id = sas.session_id
                    WHERE sas.application_id = aba.application_id
                      AND ss.board_id = aba.board_id
                      AND ss.evaluation_level_id = aba.evaluation_level_id
                ) THEN 1 ELSE 0 END) AS verified
             FROM application_board_allocation aba
             JOIN application a ON a.application_id = aba.application_id
             WHERE aba.board_id = :board_id
               AND a.is_deleted = FALSE'
        );
        $stmt->execute(['board_id' => $boardId]);
        $summary = $stmt->fetch() ?: [];

        return [
            'assigned' => (int) ($summary['assigned'] ?? 0),
            'not_reviewed' => (int) ($summary['not_reviewed'] ?? 0),
            'pending_signoff' => (int) ($summary['pending_signoff'] ?? 0),
            'verified' => (int) ($summary['verified'] ?? 0),
        ];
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

        $state = $pdo->prepare('SELECT opened_at, ended_at, signed_off_at FROM session WHERE session_id = ? AND board_id = ? AND is_deleted = FALSE');
        $state->execute([$sessionId, $boardId]);
        $session = $state->fetch();
        if (!$session || !$session['opened_at'] || $session['ended_at'] || $session['signed_off_at']) return ['ok' => false, 'message' => 'Session is not live.'];

        $pending = $pdo->prepare(
            'SELECT COUNT(*) FROM (
                SELECT DISTINCT aba.application_id
                FROM session s
                JOIN application_board_allocation aba
                  ON aba.board_id = s.board_id AND aba.evaluation_level_id = s.evaluation_level_id
                LEFT JOIN session_application_signoff sas
                  ON sas.session_id = s.session_id AND sas.application_id = aba.application_id
                WHERE s.session_id = :session_id AND sas.application_id IS NULL
            ) pending'
        );
        $pending->execute(['session_id' => $sessionId]);
        $pendingCount = (int) $pending->fetchColumn();
        if ($pendingCount > 0) return ['ok' => false, 'message' => "$pendingCount reviewed application(s) still require president sign-off.", 'pending' => $pendingCount];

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

    public static function signOffApplication(int $sessionId, int $boardId, int $applicationId, int $memberId): bool
    {
        $pdo = Database::connect();
        if (!self::isBoardMember($pdo, $boardId, $memberId) || !self::isPresident($pdo, $boardId, $memberId)) return false;
        $check = $pdo->prepare(
            'SELECT 1
             FROM session_verifies_field
             WHERE session_id = :session_id
               AND application_id = :application_id
             LIMIT 1'
        );
        $check->execute(['session_id' => $sessionId, 'application_id' => $applicationId]);
        if (!$check->fetch()) return false;
        $stmt = $pdo->prepare(
            'INSERT INTO session_application_signoff
                (session_id, application_id, signed_off_at, signed_off_by)
             VALUES
                (:session_id, :application_id, NOW(), :signed_off_by)
             ON DUPLICATE KEY UPDATE
                signed_off_at = NOW(),
                signed_off_by = VALUES(signed_off_by)'
        );
        return $stmt->execute(['session_id' => $sessionId, 'application_id' => $applicationId, 'signed_off_by' => $memberId]);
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

    private static function isPresident(PDO $pdo, int $boardId, int $memberId): bool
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
        $stmt = $pdo->prepare('SELECT 1 FROM session_writers sw JOIN session s ON s.session_id = sw.session_id WHERE sw.session_id = :session_id AND sw.board_member_id = :member_id AND s.is_deleted = FALSE LIMIT 1');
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

    public static function evaluationLevelForBoard(int $boardId): ?int
    {
        $stmt = Database::connect()->prepare(
            'SELECT evaluation_level_id
             FROM review_board_assignment
             WHERE board_id = :board_id
             LIMIT 1'
        );
        $stmt->execute(['board_id' => $boardId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['evaluation_level_id'] : null;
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
