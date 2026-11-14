<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';
/** Applicant account data: personal fields only; no shared official-user mutations. */
final class ApplicantProfile
{
    public static function find(int $applicantId): ?array
    {
        $pdo = Database::connect();
        $query = $pdo->prepare('SELECT id, nic, full_name, phone, email, address,
            verification_status, email_verified_at, phone_verified_at,
            is_active, created_at, updated_at FROM applicant
            WHERE id = :id AND is_deleted = FALSE AND is_active = TRUE LIMIT 1');
        $query->execute(['id' => $applicantId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return null;
        $row['id'] = (int)$row['id'];
        $row['is_active'] = (bool)$row['is_active'];
        return $row;
    }
}
