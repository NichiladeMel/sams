<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Mailer.php';

/**
 * OTP codes proving ownership of an applicant's email/phone (applicant_contact_verification table).
 * Used both to verify the contact value already stored on the account (registration) and to
 * verify a *new* contact value before it is written to the account (profile contact change) --
 * the latter is distinguished by a non-null pending_value.
 */
class ApplicantContactVerification
{
    private const MAX_ATTEMPTS = 5;
    // OTP validity window: change this one value to adjust how long a code lasts.
    private const TTL_SECONDS = 5 * 60;
    private const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Issues a fresh OTP and emails it to $sendTo. Pass $pendingValue when the code proves a new
     * contact value that is not yet written to the applicant row; omit it to verify the value
     * already stored on the account.
     */
    public static function issue(int $applicantId, string $contactType, string $sendTo, ?string $pendingValue = null): void
    {
        self::expireActive($applicantId, $contactType);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = date('Y-m-d H:i:s', time() + self::TTL_SECONDS);
        self::create($applicantId, $contactType, self::hashCode($code), $expiresAt, $pendingValue);

        $validMinutes = (int) (self::TTL_SECONDS / 60);
        if ($pendingValue !== null) {
            $subject = 'Confirm your new SAMS email address';
            $body = "Your SAMS confirmation code to change your email to $pendingValue is: $code\n\n"
                . "This code expires in $validMinutes minutes. If you did not request this change, you can ignore this email.";
        } else {
            $subject = 'Your SAMS verification code';
            $body = "Your SAMS email verification code is: $code\n\n"
                . "This code expires in $validMinutes minutes. If you did not request this, you can ignore this email.";
        }

        Mailer::send($sendTo, $subject, $body);
    }

    public static function canResend(int $applicantId, string $contactType): bool
    {
        $latest = self::findLatest($applicantId, $contactType);
        return !$latest || strtotime((string) $latest['created_at']) <= time() - self::RESEND_COOLDOWN_SECONDS;
    }

    /** The value a currently-active code would apply if confirmed, or null if there is none. */
    public static function pendingValue(int $applicantId, string $contactType): ?string
    {
        $active = self::findActive($applicantId, $contactType);
        return $active['pending_value'] ?? null;
    }

    /** @return array{ok: bool, reason?: 'expired'|'incorrect', pendingValue?: ?string} */
    public static function attemptVerify(int $applicantId, string $contactType, string $code): array
    {
        $active = self::findActive($applicantId, $contactType);
        if (!$active) {
            return ['ok' => false, 'reason' => 'expired'];
        }
        if (!hash_equals($active['code_hash'], self::hashCode($code))) {
            self::incrementAttempts((int) $active['id']);
            return ['ok' => false, 'reason' => 'incorrect'];
        }
        self::markVerified((int) $active['id']);
        return ['ok' => true, 'pendingValue' => $active['pending_value']];
    }

    private static function hashCode(string $code): string
    {
        $pepper = getenv('JWT_SECRET') ?: '';
        return hash_hmac('sha256', $code, $pepper);
    }

    /** The currently usable code for this contact, if any (not verified, not expired, attempts left). */
    private static function findActive(int $applicantId, string $contactType): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, code_hash, pending_value, expires_at, attempts, created_at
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
    private static function findLatest(int $applicantId, string $contactType): ?array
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
    private static function expireActive(int $applicantId, string $contactType): void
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

    private static function create(int $applicantId, string $contactType, string $codeHash, string $expiresAt, ?string $pendingValue): int
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'INSERT INTO applicant_contact_verification (applicant_id, contact_type, pending_value, code_hash, expires_at, attempts, created_at)
             VALUES (:applicant_id, :contact_type, :pending_value, :code_hash, :expires_at, 0, NOW())'
        );
        $stmt->execute([
            'applicant_id' => $applicantId,
            'contact_type' => $contactType,
            'pending_value' => $pendingValue,
            'code_hash' => $codeHash,
            'expires_at' => $expiresAt,
        ]);
        return (int) $pdo->lastInsertId();
    }

    private static function incrementAttempts(int $id): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE applicant_contact_verification SET attempts = attempts + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private static function markVerified(int $id): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE applicant_contact_verification SET verified_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
