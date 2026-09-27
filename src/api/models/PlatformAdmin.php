<?php
declare(strict_types=1);

class PlatformAdmin
{
    public static function exists(int $officialUserId): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT id FROM platform_admin WHERE id = :id');
        $stmt->execute(['id' => $officialUserId]);
        return (bool) $stmt->fetch();
    }
}
?>
