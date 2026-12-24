<?php
declare(strict_types=1);

class SessionModel {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getAllSessions(): array {
        $stmt = $this->pdo->query("
            SELECT s.session_id, s.board_id, rb.name AS board_name, s.opened_at, s.signed_off_at,
                   ou.name AS opened_by_name, w.name AS writer_name, sw.board_member_id AS writer_id
            FROM session s
            JOIN review_board rb ON s.board_id = rb.board_id
            JOIN board_member bm ON s.opened_by = bm.id
            JOIN official_user ou ON bm.id = ou.id
            LEFT JOIN session_writers sw ON sw.session_id = s.session_id
            LEFT JOIN official_user w ON w.id = sw.board_member_id
            WHERE s.signed_off_at IS NULL
        ");
        return $stmt->fetchAll();
    }

    public function getBoardMembers(int $boardId): array {
        $stmt = $this->pdo->prepare("
            SELECT bm.id, ou.name
            FROM review_board_members rbm
            JOIN board_member bm ON rbm.board_member_id = bm.id
            JOIN official_user ou ON bm.id = ou.id
            WHERE rbm.board_id = ? AND rbm.removed_at IS NULL
            ORDER BY ou.name ASC
        ");
        $stmt->execute([$boardId]);
        return $stmt->fetchAll();
    }

    public function getSessionLogs(): array {
        $stmt = $this->pdo->query("
            SELECT rh.session_id, a.application_id AS applicant_id, f.label AS field_name,
                   rh.action AS verification, rh.reason AS note
            FROM review_history rh
            JOIN application a ON rh.application_id = a.application_id
            LEFT JOIN field f ON rh.field_id = f.field_id
        ");
        return $stmt->fetchAll();
    }

    public function createSession(int $boardId, int $evaluationLevelId, int $openedBy): bool {
        $stmt = $this->pdo->prepare("
            INSERT INTO session (opened_at, opened_by, board_id, evaluation_level_id)
            VALUES (NOW(), ?, ?, ?)
        ");
        return $stmt->execute([$openedBy, $boardId, $evaluationLevelId]);
    }

    public function closeSession(int $sessionId, int $signedOffBy): bool {
        $stmt = $this->pdo->prepare("
            UPDATE session
            SET signed_off_at = NOW(), signed_off_by = ?
            WHERE session_id = ?
        ");
        return $stmt->execute([$signedOffBy, $sessionId]);
    }

    public function softDeleteSession(int $sessionId): bool {
        $stmt = $this->pdo->prepare("DELETE FROM session WHERE session_id = ?");
        return $stmt->execute([$sessionId]);
    }

    public function setWriter(int $sessionId, int $writerId): bool {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("DELETE FROM session_writers WHERE session_id = ?")->execute([$sessionId]);
            $stmt = $this->pdo->prepare("INSERT INTO session_writers (session_id, board_member_id) VALUES (?, ?)");
            $result = $stmt->execute([$sessionId, $writerId]);
            $this->pdo->commit();
            return $result;
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
?>
