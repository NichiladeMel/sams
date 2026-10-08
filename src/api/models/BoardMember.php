<?php
declare(strict_types=1);

class BoardMember
{
    // Returns the institution_id this official belongs to as a board member,
    // or null if they're not a board member.
    public static function findInstitutionId(int $officialUserId): ?int
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT institution_id FROM board_member WHERE id = :id');
        $stmt->execute(['id' => $officialUserId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['institution_id'] : null;
    }
}
?>
