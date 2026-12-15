<?php
declare(strict_types=1);

class Session
{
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
                sw.board_member_id AS writer_id,
                ou.name AS writer_name
            FROM session s
            LEFT JOIN session_writers sw
                ON sw.session_id = s.session_id
            LEFT JOIN official_user ou
                ON ou.id = sw.board_member_id
            WHERE s.board_id = :board_id
            AND s.is_deleted = FALSE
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
                sw.board_member_id AS writer_id
             FROM session s
             LEFT JOIN session_writers sw
                ON sw.session_id = s.session_id
             WHERE s.session_id = :session_id
               AND s.board_id = :board_id
               AND s.is_deleted = FALSE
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
        ?int $writerId = null
    ): bool {
        $pdo = Database::connect();

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'UPDATE session
                 SET title = :title,
                     scheduled_for = :scheduled_for,
                     evaluation_level_id = :evaluation_level_id
                 WHERE session_id = :session_id
                   AND board_id = :board_id
                   AND is_deleted = FALSE'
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

        $stmt = $pdo->prepare(
            'UPDATE session
             SET is_deleted = TRUE,
                 deleted_at = NOW(),
                 deleted_by = :deleted_by
             WHERE session_id = :session_id
               AND board_id = :board_id
               AND is_deleted = FALSE'
        );

        $stmt->execute([
            'deleted_by' => $deletedBy,
            'session_id' => $sessionId,
            'board_id' => $boardId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public static function start(int $sessionId, int $boardId): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE session SET opened_at = NOW(), ended_at = NULL WHERE session_id = :session_id AND board_id = :board_id AND is_deleted = FALSE AND opened_at IS NULL AND ended_at IS NULL');
        $stmt->execute(['session_id' => $sessionId, 'board_id' => $boardId]);
        return $stmt->rowCount() > 0;
    }

    public static function end(int $sessionId, int $boardId): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE session SET ended_at = NOW() WHERE session_id = :session_id AND board_id = :board_id AND is_deleted = FALSE AND opened_at IS NOT NULL AND ended_at IS NULL');
        $stmt->execute(['session_id' => $sessionId, 'board_id' => $boardId]);
        return $stmt->rowCount() > 0;
    }

    public static function reschedule(int $sessionId, int $boardId, string $scheduledFor): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE session SET scheduled_for = :scheduled_for WHERE session_id = :session_id AND board_id = :board_id AND is_deleted = FALSE AND opened_at IS NULL AND ended_at IS NULL');
        $stmt->execute(['scheduled_for' => $scheduledFor, 'session_id' => $sessionId, 'board_id' => $boardId]);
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
