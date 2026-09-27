<?php
declare(strict_types=1);

class ReviewBoard
{
    // Every board a member currently belongs to, with their role on each one
    // ('president' when they are that board's president_id, 'member' otherwise).
    // A board_member can preside over one board while being a plain member of
    // another, so this is always a list, never a single value.
    public static function findBoardsForMember(int $boardMemberId): array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT rb.board_id AS boardId, rb.name AS boardName,
                    CASE WHEN rb.president_id = :memberId THEN "president" ELSE "member" END AS role
             FROM review_board_members rbm
             JOIN review_board rb ON rb.board_id = rbm.board_id
             WHERE rbm.board_member_id = :memberId2 AND rbm.removed_at IS NULL AND rb.is_deleted = FALSE'
        );
        $stmt->execute(['memberId' => $boardMemberId, 'memberId2' => $boardMemberId]);
        return $stmt->fetchAll();
    }
}
?>
