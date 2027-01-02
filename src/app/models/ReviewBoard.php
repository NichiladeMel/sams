<?php
declare(strict_types=1);

class ReviewBoard
{
    public static function findBoardsForMember(int $boardMemberId): array
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT
                rb.board_id AS id,
                rb.name AS name,
                i.name AS institution,
                rb.president_id AS presidentId,
                CASE
                    WHEN rb.president_id = :member_id
                    THEN TRUE
                    ELSE FALSE
                END AS isPresident
             FROM review_board_members AS rbm
             JOIN review_board AS rb
               ON rb.board_id = rbm.board_id
             JOIN institution_admission_round AS iar
               ON iar.institution_admission_round_id = rb.institution_admission_round_id
             JOIN institution AS i
               ON i.institution_id = iar.institution_id
             WHERE rbm.board_member_id = :member_id_for_membership
               AND rbm.removed_at IS NULL
               AND rb.is_deleted = FALSE
               AND iar.is_deleted = FALSE
               AND i.is_deleted = FALSE
             ORDER BY rb.name'
        );
        $stmt->execute([
            'member_id' => $boardMemberId,
            'member_id_for_membership' => $boardMemberId,
        ]);
        return $stmt->fetchAll();
    }

    public static function findForMember(int $boardId, int $boardMemberId): ?array
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT
                rb.board_id AS id,
                rb.name AS name,
                i.name AS institution,
                rb.president_id AS presidentId,
                CASE
                    WHEN rb.president_id = :member_id
                    THEN TRUE
                    ELSE FALSE
                END AS isPresident
             FROM review_board_members AS rbm
             JOIN review_board AS rb
               ON rb.board_id = rbm.board_id
             JOIN institution_admission_round AS iar
               ON iar.institution_admission_round_id = rb.institution_admission_round_id
             JOIN institution AS i
               ON i.institution_id = iar.institution_id
             WHERE rb.board_id = :board_id
               AND rbm.board_member_id = :member_id_for_membership
               AND rbm.removed_at IS NULL
               AND rb.is_deleted = FALSE
               AND iar.is_deleted = FALSE
               AND i.is_deleted = FALSE'
        );

        $stmt->execute([
            'board_id' => $boardId,
            'member_id' => $boardMemberId,
            'member_id_for_membership' => $boardMemberId,
        ]);

        $board = $stmt->fetch();

        return $board ?: null;
    }

    public static function findMembers(int $boardId): array
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT ou.id, ou.name,
                CASE
                    WHEN rb.president_id = ou.id
                    THEN "President"
                    ELSE "Member"
                END AS role
             FROM review_board_members AS rbm
             JOIN official_user AS ou
               ON ou.id = rbm.board_member_id
             JOIN review_board AS rb
               ON rb.board_id = rbm.board_id
             WHERE rb.board_id = :board_id
               AND rbm.removed_at IS NULL
               AND rb.is_deleted = FALSE
               AND ou.is_active = TRUE
               AND ou.is_deleted = FALSE
             ORDER BY
                CASE
                    WHEN rb.president_id = ou.id
                    THEN 0
                    ELSE 1
                END,
                ou.name'
        );

        $stmt->execute([
            'board_id' => $boardId,
        ]);

        return $stmt->fetchAll();
    }
}
?>
