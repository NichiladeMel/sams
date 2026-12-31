<?php
declare(strict_types=1);

/** OTP codes proving ownership of an applicant's email/phone (applicant_contact_verification table). */
class ApplicantContactVerification
{
    private const MAX_ATTEMPTS = 5;

    /** The currently usable code for this contact, if any (not verified, not expired, attempts left). */
    public static function findActive(int $applicantId, string $contactType): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, code_hash, expires_at, attempts, created_at
             FROM applicant_contact_verification
             WHERE applicant_id = :applicant_id AND contact_type = :contact_type
               AND verified_at IS NULL AND expires_at > NOW() AND attempts < :max_attempts
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([
            'applicant_id' => $applicantId,
            'contact_type' => $contactType,
            'max_attempts' => self::MAX_ATTEMPTS,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Most recently issued code for this contact, used to throttle resend requests. */
    public static function findLatest(int $applicantId, string $contactType): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, created_at
             FROM applicant_contact_verification
             WHERE applicant_id = :applicant_id AND contact_type = :contact_type
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['applicant_id' => $applicantId, 'contact_type' => $contactType]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Invalidates any outstanding, still-usable codes before a new one is issued. */
    public static function expireActive(int $applicantId, string $contactType): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            "UPDATE applicant_contact_verification
             SET expires_at = DATE_SUB(NOW(), INTERVAL 1 SECOND)
             WHERE applicant_id = :applicant_id AND contact_type = :contact_type
               AND verified_at IS NULL AND expires_at > NOW()"
        );
        $stmt->execute(['applicant_id' => $applicantId, 'contact_type' => $contactType]);
    }

    public static function create(int $applicantId, string $contactType, string $codeHash, string $expiresAt): int
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'INSERT INTO applicant_contact_verification (applicant_id, contact_type, code_hash, expires_at, attempts, created_at)
             VALUES (:applicant_id, :contact_type, :code_hash, :expires_at, 0, NOW())'
        );
        $stmt->execute([
            'applicant_id' => $applicantId,
            'contact_type' => $contactType,
            'code_hash' => $codeHash,
            'expires_at' => $expiresAt,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function incrementAttempts(int $id): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE applicant_contact_verification SET attempts = attempts + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function markVerified(int $id): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE applicant_contact_verification SET verified_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
