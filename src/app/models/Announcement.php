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
}