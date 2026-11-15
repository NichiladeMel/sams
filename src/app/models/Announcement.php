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
            "SELECT a.announcement_id, a.title, a.body, a.created_at,
                    author.name AS author_name, board.name AS board_name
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
            ORDER BY a.created_at DESC, a.announcement_id DESC"
        );

        $stmt->execute([
            'board_id' => $boardId,
            'viewer_id' => $viewerId,
        ]);

        return $stmt->fetchAll();
    }
}
