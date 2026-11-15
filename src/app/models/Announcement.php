<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

class Announcement
{
    public static function createForBoard(
        int $boardId,
        int $authorId,
        string $title,
        string $body
    ): ?int {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            "INSERT INTO announcement (board_id, author_id, audience, title, body)
             SELECT board.board_id, board.president_id, 'board_members', :title, :body
             FROM review_board AS board
             JOIN review_board_members AS membership
                 ON membership.board_id = board.board_id
                 AND membership.board_member_id = board.president_id
             JOIN official_user AS author ON author.id = board.president_id
             WHERE board.board_id = :board_id
                 AND board.president_id = :author_id
                 AND board.is_deleted = FALSE
                 AND membership.removed_at IS NULL
                 AND author.is_active = TRUE
                 AND author.is_deleted = FALSE"
        );

        $stmt->execute([
            'board_id' => $boardId,
            'author_id' => $authorId,
            'title' => $title,
            'body' => $body,
        ]);

        if ($stmt->rowCount() === 0) {
            return null;
        }

        return (int) $pdo->lastInsertId();
    }

    public static function findForBoardMember(?int $boardId, int $viewerId): array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            "SELECT a.announcement_id, a.author_id, a.title, a.body, a.created_at,
                    author.name AS author_name, board.name AS board_name,
                    'President' AS source
            FROM announcement AS a
            JOIN review_board AS board ON board.board_id = a.board_id
            JOIN review_board_members AS membership
              ON membership.board_id = board.board_id
             AND membership.board_member_id = :viewer_id
             AND membership.removed_at IS NULL
            JOIN official_user AS viewer ON viewer.id = membership.board_member_id
            JOIN official_user AS author ON author.id = a.author_id
            WHERE board.board_id = COALESCE(:board_id, board.board_id)
              AND board.is_deleted = FALSE
              AND viewer.is_active = TRUE
              AND viewer.is_deleted = FALSE
              AND a.audience = 'board_members'
              AND a.is_deleted = FALSE

            UNION ALL

            SELECT a.announcement_id, a.author_id, a.title, a.body, a.created_at,
                author.name AS author_name, '' AS board_name,
                'Institution Admin' AS source
            FROM announcement AS a
            JOIN official_user AS author ON author.id = a.author_id
            JOIN official_user AS viewer ON viewer.id = :president_viewer_id
            WHERE a.board_id IS NULL
            AND a.audience IN ('board_presidents', 'board_presidents_and_members')
            AND a.is_deleted = FALSE
            AND viewer.is_active = TRUE
            AND viewer.is_deleted = FALSE
            AND EXISTS (
                SELECT 1
                FROM review_board AS board
                JOIN institution_admission_round AS institution_round
                    ON institution_round.institution_admission_round_id = board.institution_admission_round_id
                JOIN review_board_members AS membership
                    ON membership.board_id = board.board_id
                AND membership.board_member_id = viewer.id
                AND membership.removed_at IS NULL
                WHERE board.president_id = viewer.id
                    AND board.is_deleted = FALSE
                    AND institution_round.is_deleted = FALSE
                    AND institution_round.institution_id = a.institution_id
                    AND board.board_id = COALESCE(:president_board_id, board.board_id)
            )

            ORDER BY created_at DESC, announcement_id DESC"
        );

        $stmt->execute([
            'board_id' => $boardId,
            'viewer_id' => $viewerId,
            'president_viewer_id' => $viewerId,
            'president_board_id' => $boardId,
        ]);

        return $stmt->fetchAll();
    }

    public static function deleteForAuthor(int $boardId, int $announcementId, int $authorId): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            "UPDATE announcement AS a
             JOIN review_board AS board ON board.board_id = a.board_id
             JOIN review_board_members AS membership
               ON membership.board_id = board.board_id
              AND membership.board_member_id = a.author_id
             JOIN official_user AS author ON author.id = a.author_id
             SET a.is_deleted = TRUE, a.deleted_at = CURRENT_TIMESTAMP
             WHERE a.announcement_id = :announcement_id
               AND a.board_id = :board_id
               AND a.author_id = :author_id
               AND a.audience = 'board_members'
               AND a.is_deleted = FALSE
               AND board.is_deleted = FALSE
               AND membership.removed_at IS NULL
               AND author.is_active = TRUE
               AND author.is_deleted = FALSE"
        );
        $stmt->execute([
            'announcement_id' => $announcementId,
            'board_id' => $boardId,
            'author_id' => $authorId,
        ]);

        return $stmt->rowCount() === 1;
    }
}
