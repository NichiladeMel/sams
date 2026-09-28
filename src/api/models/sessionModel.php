<?php
declare(strict_types=1);

class SessionModel {
    private $pdo;

    public function __construct() {
        $dsn = "mysql:host=localhost;dbname=sams;charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $this->pdo = new PDO($dsn, 'root', '', $options);
    }

    public function getAllSessions(): array {
        $stmt = $this->pdo->query("
            SELECT s.session_id, rb.name AS board_name, s.opened_at, s.signed_off_at, ou.name AS opened_by_name
            FROM session s
            JOIN review_board rb ON s.board_id = rb.board_id
            JOIN board_member bm ON s.opened_by = bm.id
            JOIN official_user ou ON bm.id = ou.id
            WHERE s.is_deleted = 0 AND (s.signed_off_at IS NULL OR s.signed_off_at = '0000-00-00 00:00:00')
        ");
        return $stmt->fetchAll();
    }

    public function getSessionLogs(): array {
        $stmt = $this->pdo->query("
            SELECT svf.session_id, a.id AS applicant_id, f.label AS field_name, svf.verification, svf.note
            FROM session_verifies_field svf
            JOIN application a ON svf.application_id = a.application_id
            JOIN field f ON svf.field_id = f.field_id
        ");
        return $stmt->fetchAll();
    }

    public function createSession(int $boardId, int $evaluationLevelId, int $openedBy): bool {
        $stmt = $this->pdo->prepare("
            INSERT INTO session (opened_at, opened_by, board_id, evaluation_level_id, is_deleted) 
            VALUES (NOW(), ?, ?, ?, 0)
        ");
        return $stmt->execute([$openedBy, $boardId, $evaluationLevelId]);
    }

    public function closeSession(int $sessionId, int $signedOffBy): bool {
        $stmt = $this->pdo->prepare("
            UPDATE session 
            SET signed_off_at = NOW(), signed_off_by = ? 
            WHERE session_id = ? AND is_deleted = 0
        ");
        return $stmt->execute([$signedOffBy, $sessionId]);
    }

    public function softDeleteSession(int $sessionId): bool {
        $stmt = $this->pdo->prepare("
            UPDATE session 
            SET is_deleted = 1, deleted_at = NOW() 
            WHERE session_id = ?
        ");
        return $stmt->execute([$sessionId]);
    }

    public function setWriter(int $sessionId, int $writerId): bool {
        $stmt = $this->pdo->prepare("UPDATE session SET writer_id = ? WHERE session_id = ?");
        return $stmt->execute([$writerId, $sessionId]);
    }
}
?>