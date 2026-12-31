<?php
declare(strict_types=1);

// Wraps all reads/writes against the official_user table (board members,
// institution admins and platform admins all share this one login table).
class OfficialUser
{
    public static function findByNic(string $nic): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, name, email, phone, password_hash, role_id, is_active
             FROM official_user
             WHERE nic = :nic AND is_deleted = FALSE'
        );
        $stmt->execute(['nic' => $nic]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, email, is_active FROM official_user WHERE email = :email AND is_deleted = FALSE'
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, nic, name, email, phone, password_hash
             FROM official_user
             WHERE id = :id AND is_deleted = FALSE'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function updateProfile(int $id, string $name, ?string $email, ?string $phone): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE official_user
             SET name = :name, email = :email, phone = :phone, updated_at = :updated_at
             WHERE id = :id AND is_deleted = FALSE'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public static function updatePasswordHash(int $id, string $passwordHash): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE official_user SET password_hash = :hash, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            'hash' => $passwordHash,
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    // TODO(auth): dev's Auth.php (merged from feature/auth) doesn't call this yet,
    // so deactivated/deleted officials stay logged in until their JWT expires.
    // Bring this check into the shared Auth::user()/requireRole() flow.
    public static function isActiveAccount(int $id): bool
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT id
             FROM official_user
             WHERE id = :id
               AND is_active = 1
               AND is_deleted = 0
             LIMIT 1'
        );

        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }
}
