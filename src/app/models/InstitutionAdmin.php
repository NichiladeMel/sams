<?php
declare(strict_types=1);

class InstitutionAdmin
{
    // Returns the institution_id this official administers, or null if
    // they're not an institution admin.
    public static function findInstitutionId(int $officialUserId): ?int
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT institution_id FROM institution_admin WHERE id = :id');
        $stmt->execute(['id' => $officialUserId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['institution_id'] : null;
    }
}
?>
