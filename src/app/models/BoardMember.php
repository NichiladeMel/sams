<?php
declare(strict_types=1);

class BoardMember
{
    public static function findInstitutionId(int $officialUserId): ?int
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT institution_id FROM board_member WHERE id = :id');
        $stmt->execute(['id' => $officialUserId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['institution_id'] : null; // null if the ID doesn't belong to a board/ not found.
    }
}
?>
