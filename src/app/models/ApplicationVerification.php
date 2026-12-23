<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

/** Database CRUD for the board application-verification workspace. */
class ApplicationVerification
{
    public static function queue(int $boardId, int $sessionId, int $memberId): ?array
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId)) return null;
        $stmt = $pdo->prepare(
            'SELECT DISTINCT a.application_id, ac.applicant_id,
                    COALESCE(ap.full_name, CONCAT("Applicant #", ac.applicant_id))
                        AS applicant_name,
                    COUNT(DISTINCT r.field_id) AS response_count,
                    SUM(svf.verification IS NOT NULL) AS verified_field_count,
                    MAX(sas.application_id IS NOT NULL) AS signed_off
             FROM session s
             JOIN application_board_allocation aba
               ON aba.board_id = s.board_id AND aba.evaluation_level_id = s.evaluation_level_id
             JOIN application a
               ON a.application_id = aba.application_id
             LEFT JOIN applicant_child ac
               ON ac.child_id = a.child_id AND ac.is_primary_guardian = TRUE
             LEFT JOIN applicant ap
               ON ap.id = ac.applicant_id
             LEFT JOIN response r
               ON r.application_id = a.application_id
             LEFT JOIN session_verifies_field svf
               ON svf.session_id = s.session_id AND svf.application_id = a.application_id AND svf.field_id = r.field_id
             LEFT JOIN session_application_signoff sas
               ON sas.session_id = s.session_id AND sas.application_id = a.application_id
             WHERE s.session_id = ? AND s.board_id = ? AND s.is_deleted = FALSE AND a.is_deleted = FALSE
             GROUP BY a.application_id, ac.applicant_id, ap.full_name
             ORDER BY applicant_name, a.application_id'
        );
        $stmt->execute([$sessionId, $boardId]);
        return $stmt->fetchAll();
    }
    public static function workspace(int $boardId, int $sessionId, int $applicationId, int $memberId): ?array
    {
        $pdo = Database::connect();
        if (!self::canRead($pdo, $boardId, $sessionId, $applicationId, $memberId)) return null;

        $app = $pdo->prepare(
            'SELECT a.application_id,
                    ac.applicant_id,
                    COALESCE(ap.full_name, CONCAT("Applicant #", ac.applicant_id))
                        AS applicant_name
             FROM application a
             LEFT JOIN applicant_child ac
               ON ac.child_id = a.child_id AND ac.is_primary_guardian = TRUE
             LEFT JOIN applicant ap 
               ON ap.id = ac.applicant_id
             JOIN application_board_allocation aba
               ON aba.application_id = a.application_id
             JOIN session s
               ON s.board_id = aba.board_id AND s.evaluation_level_id = aba.evaluation_level_id
             WHERE a.application_id = :application_id
               AND s.session_id = :session_id
               AND aba.board_id = :board_id
               AND s.is_deleted = FALSE
             LIMIT 1'
        );
        $app->execute(['application_id' => $applicationId, 'session_id' => $sessionId, 'board_id' => $boardId]);
        $application = $app->fetch();
        if (!$application) return null;

        $fields = $pdo->prepare(
            'SELECT r.field_id, f.label, f.field_type, dr.value, doc.file_path, doc.mime_type, svf.verification, svf.note, svf.note_visibility
             FROM response r
             JOIN field f
               ON f.field_id = r.field_id
             LEFT JOIN data_response dr
               ON dr.application_id = r.application_id AND dr.field_id = r.field_id
             LEFT JOIN document_response doc
               ON doc.application_id = r.application_id AND doc.field_id = r.field_id
             LEFT JOIN session_verifies_field svf
               ON svf.session_id = :session_id
              AND svf.application_id = r.application_id
              AND svf.field_id = r.field_id
             WHERE r.application_id = :application_id
             ORDER BY f.field_order, r.field_id'
        );
        $fields->execute(['session_id' => $sessionId, 'application_id' => $applicationId]);

        return ['application' => $application, 'fields' => $fields->fetchAll(),
                'remarks' => self::remarksFor($pdo, $boardId, $applicationId, $memberId)];
    }

    public static function saveField(int $boardId, int $sessionId, int $applicationId, int $fieldId, int $memberId, string $verification, ?string $note, string $visibility): bool
    {
        $pdo = Database::connect();
        $note = $note !== null ? trim($note) : null;
        if (!in_array($verification, ['pending', 'verified', 'rejected', 'fraud'], true)
            || !in_array($visibility, ['private', 'board'], true)
            || (in_array($verification, ['rejected', 'fraud'], true) && $note === '')) {
            return false;
        }
        if (!self::canWrite($pdo, $boardId, $sessionId, $applicationId, $memberId)) return false;
        $check = $pdo->prepare(
            'SELECT 1
             FROM response
             WHERE application_id = :application_id
               AND field_id = :field_id'
        );
        $check->execute(['application_id' => $applicationId, 'field_id' => $fieldId]);
        if (!$check->fetchColumn()) return false;
        $stmt = $pdo->prepare(
            'INSERT INTO session_verifies_field
                (session_id, application_id, field_id, verification, note, note_visibility)
             VALUES
                (:session_id, :application_id, :field_id, :verification, :note, :visibility)
             ON DUPLICATE KEY UPDATE
                verification = VALUES(verification),
                note = VALUES(note),
                note_visibility = VALUES(note_visibility)'
        );
        $saved = $stmt->execute([
            'session_id' => $sessionId,
            'application_id' => $applicationId,
            'field_id' => $fieldId,
            'verification' => $verification,
            'note' => $note,
            'visibility' => $visibility,
        ]);
        if ($saved) {
            $pdo->prepare(
                'DELETE FROM session_application_signoff
                 WHERE session_id = ?
                   AND application_id = ?'
            )
                ->execute([$sessionId, $applicationId]);
        }
        return $saved;
    }

    public static function remarks(int $boardId, int $sessionId, int $applicationId, int $memberId): array
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId)
            || !self::sessionApplication($pdo, $boardId, $sessionId, $applicationId)) return [];
        return self::remarksFor($pdo, $boardId, $applicationId, $memberId);
    }

    public static function createRemark(int $boardId, int $sessionId, int $applicationId, int $memberId, string $text, string $visibility): ?int
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId, true)
            || !self::sessionApplication($pdo, $boardId, $sessionId, $applicationId)) return null;
        $stmt = $pdo->prepare(
            'INSERT INTO comments
                (board_id, application_id, created_by, comment, visibility, created_at, updated_at)
             VALUES
                (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([$boardId, $applicationId, $memberId, $text, $visibility]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateRemark(int $id, int $boardId, int $sessionId, int $applicationId, int $memberId, string $text, string $visibility): bool
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId, true)
            || !self::sessionApplication($pdo, $boardId, $sessionId, $applicationId)) return false;
        $stmt = $pdo->prepare(
            'UPDATE comments
             SET comment = ?,
                 visibility = ?,
                 updated_at = NOW()
             WHERE id = ?
               AND board_id = ?
               AND application_id = ?
               AND created_by = ?
               AND is_deleted = FALSE'
        );
        $stmt->execute([$text, $visibility, $id, $boardId, $applicationId, $memberId]);
        return $stmt->rowCount() > 0;
    }

    public static function deleteRemark(int $id, int $boardId, int $sessionId, int $applicationId, int $memberId): bool
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId, true)
            || !self::sessionApplication($pdo, $boardId, $sessionId, $applicationId)) return false;
        $stmt = $pdo->prepare(
            'UPDATE comments
             SET is_deleted = TRUE,
                 deleted_at = NOW()
             WHERE id = ?
               AND board_id = ?
               AND application_id = ?
               AND created_by = ?
               AND is_deleted = FALSE'
        );
        $stmt->execute([$id, $boardId, $applicationId, $memberId]);
        return $stmt->rowCount() > 0;
    }

    private static function remarksFor(PDO $pdo, int $boardId, int $applicationId, int $memberId): array
    {
        $stmt = $pdo->prepare(
            'SELECT id, application_id, created_by, comment, visibility, created_at, updated_at
             FROM comments
             WHERE board_id = ?
               AND application_id = ?
               AND is_deleted = FALSE
               AND (visibility = "board" OR created_by = ?)
             ORDER BY created_at ASC, id ASC'
        );
        $stmt->execute([$boardId, $applicationId, $memberId]);
        return $stmt->fetchAll();
    }
    private static function canRead(PDO $pdo, int $boardId, int $sessionId, int $applicationId, int $memberId): bool
    {
        return self::sessionAccess($pdo, $boardId, $sessionId, $memberId)
            && self::sessionApplication($pdo, $boardId, $sessionId, $applicationId);
    }
    private static function canWrite(PDO $pdo, int $boardId, int $sessionId, int $applicationId, int $memberId): bool
    {
        return self::canRead($pdo, $boardId, $sessionId, $applicationId, $memberId)
            && self::sessionAccess($pdo, $boardId, $sessionId, $memberId, true);
    }
    private static function sessionAccess(PDO $pdo, int $boardId, int $sessionId, int $memberId, bool $writerOnly = false): bool
    {
        $sql = 'SELECT 1 FROM session s JOIN review_board_members rbm
                    ON rbm.board_id = s.board_id AND rbm.board_member_id = :member_id
                    AND rbm.removed_at IS NULL
                WHERE s.session_id = :session_id AND s.board_id = :board_id
                  AND s.opened_at IS NOT NULL AND s.ended_at IS NULL
                  AND s.signed_off_at IS NULL AND s.is_deleted = FALSE';
        if ($writerOnly) {
            $sql .= ' AND EXISTS (SELECT 1 FROM session_writers sw
                                  WHERE sw.session_id = s.session_id
                                    AND sw.board_member_id = :writer_id)';
        }
        $statement = $pdo->prepare($sql);
        $params = ['member_id' => $memberId, 'session_id' => $sessionId, 'board_id' => $boardId];
        if ($writerOnly) $params['writer_id'] = $memberId;
        $statement->execute($params);
        return (bool) $statement->fetchColumn();
    }
    private static function boardMember(PDO $pdo, int $boardId, int $memberId): bool
    {
        $statement = $pdo->prepare(
            'SELECT 1 FROM review_board_members
             WHERE board_id = ? AND board_member_id = ? AND removed_at IS NULL'
        );
        $statement->execute([$boardId, $memberId]);
        return (bool) $statement->fetchColumn();
    }
    private static function applicationOnBoard(PDO $pdo, int $boardId, int $applicationId): bool
    {
        $statement = $pdo->prepare(
            'SELECT 1 FROM application_board_allocation
             WHERE board_id = ? AND application_id = ?'
        );
        $statement->execute([$boardId, $applicationId]);
        return (bool) $statement->fetchColumn();
    }
    private static function sessionApplication(PDO $pdo, int $boardId, int $sessionId, int $applicationId): bool
    {
        $statement = $pdo->prepare(
            'SELECT 1 FROM session s
             JOIN application_board_allocation a
               ON a.board_id = s.board_id
              AND a.evaluation_level_id = s.evaluation_level_id
             WHERE s.session_id = ? AND s.board_id = ?
               AND a.application_id = ? AND s.is_deleted = FALSE'
        );
        $statement->execute([$sessionId, $boardId, $applicationId]);
        return (bool) $statement->fetchColumn();
    }
}
