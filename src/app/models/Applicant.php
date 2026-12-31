<?php
declare(strict_types=1);

class Applicant
{
    public static function findByNic(string $nic): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, email, password_hash, is_active, verification_status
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
        $stmt = $pdo->prepare('SELECT id FROM applicant WHERE nic = :nic AND is_deleted = FALSE');
        $stmt->execute(['nic' => $nic]);
        return (bool) $stmt->fetch();
    }

    public static function emailExists(string $email): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT id FROM applicant WHERE email = :email AND is_deleted = FALSE');
        $stmt->execute(['email' => $email]);
        return (bool) $stmt->fetch();
    }

    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, email, is_active FROM applicant WHERE email = :email AND is_deleted = FALSE'
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function updatePasswordHash(int $applicantId, string $passwordHash): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE applicant SET password_hash = :hash, updated_at = NOW() WHERE id = :id AND is_deleted = FALSE'
        );
        $stmt->execute(['hash' => $passwordHash, 'id' => $applicantId]);
    }

    public static function create(
        string $nic,
        string $fullName,
        ?string $phone,
        string $address,
        string $email,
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

    /** Marks the applicant's email as verified and flips the account to active/verified. */
    public static function markEmailVerified(int $applicantId): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            "UPDATE applicant
             SET email_verified_at = NOW(), verification_status = 'verified', updated_at = NOW()
             WHERE id = :id AND is_deleted = FALSE"
        );
        $stmt->execute(['id' => $applicantId]);
    }
}
