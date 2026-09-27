<?php
declare(strict_types=1);

class Applicant
{
    public static function findByNic(string $nic): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, password_hash, is_active
             FROM applicant
             WHERE nic = :nic AND is_deleted = FALSE'
        );
        $stmt->execute(['nic' => $nic]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function nicExists(string $nic): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT id FROM applicant WHERE nic = :nic');
        $stmt->execute(['nic' => $nic]);
        return (bool) $stmt->fetch();
    }

    public static function create(
        string $nic,
        string $fullName,
        ?string $phone,
        string $address,
        ?string $email,
        string $passwordHash
    ): int {
        $pdo = Database::connect();
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            'INSERT INTO applicant (nic, full_name, phone, address, email, password_hash, is_active, is_deleted, created_at, updated_at)
             VALUES (:nic, :full_name, :phone, :address, :email, :password_hash, TRUE, FALSE, :created_at, :updated_at)'
        );
        $stmt->execute([
            'nic' => $nic,
            'full_name' => $fullName,
            'phone' => $phone,
            'address' => $address,
            'email' => $email,
            'password_hash' => $passwordHash,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $pdo->lastInsertId();
    }
}
?>
