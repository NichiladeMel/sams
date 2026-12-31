<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Mailer.php';

/**
 * Forgot-password OTPs (password_reset_request table). Polymorphic across account types
 * (applicant / official) via user_type+user_id, since the two login tables are separate.
 */
class PasswordResetRequest
{
    private const MAX_ATTEMPTS = 5;
    // OTP validity window: change this one value to adjust how long a code lasts.
    private const TTL_SECONDS = 5 * 60;
    private const RESEND_COOLDOWN_SECONDS = 60;

    public static function issue(string $userType, int $userId, string $sendTo): void
    {
        self::expireActive($userType, $userId);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = date('Y-m-d H:i:s', time() + self::TTL_SECONDS);
        self::create($userType, $userId, self::hashCode($code), $expiresAt);

        $validMinutes = (int) (self::TTL_SECONDS / 60);
        Mailer::send(
            $sendTo,
            'Your SAMS password reset code',
            "Your SAMS password reset code is: $code\n\nThis code expires in $validMinutes minutes. If you did not request this, you can ignore this email."
        );
    }

    public static function canResend(string $userType, int $userId): bool
    {
        $latest = self::findLatest($userType, $userId);
        return !$latest || strtotime((string) $latest['created_at']) <= time() - self::RESEND_COOLDOWN_SECONDS;
    }

    /** Read-only check used for the "enter code" step; does not consume the code. */
    public static function checkCode(string $userType, int $userId, string $code): bool
    {
        $active = self::findActive($userType, $userId);
        if (!$active) {
            return false;
        }
        if (!hash_equals($active['code_hash'], self::hashCode($code))) {
            self::incrementAttempts((int) $active['id']);
            return false;
        }
        return true;
    }

    /** Consumes the code; call only once the new password is being written. */
    public static function attemptVerify(string $userType, int $userId, string $code): bool
    {
        $active = self::findActive($userType, $userId);
        if (!$active) {
            return false;
        }
        if (!hash_equals($active['code_hash'], self::hashCode($code))) {
            self::incrementAttempts((int) $active['id']);
            return false;
        }
        self::markUsed((int) $active['id']);
        return true;
    }

    private static function hashCode(string $code): string
    {
        $pepper = getenv('JWT_SECRET') ?: '';
        return hash_hmac('sha256', $code, $pepper);
    }

    private static function findActive(string $userType, int $userId): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, code_hash, expires_at, attempts, created_at
             FROM password_reset_request
             WHERE user_type = :user_type AND user_id = :user_id
               AND used_at IS NULL AND expires_at > NOW() AND attempts < :max_attempts
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([
            'user_type' => $userType,
            'user_id' => $userId,
            'max_attempts' => self::MAX_ATTEMPTS,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private static function findLatest(string $userType, int $userId): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, created_at FROM password_reset_request
             WHERE user_type = :user_type AND user_id = :user_id
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['user_type' => $userType, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private static function expireActive(string $userType, int $userId): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            "UPDATE password_reset_request
             SET expires_at = DATE_SUB(NOW(), INTERVAL 1 SECOND)
             WHERE user_type = :user_type AND user_id = :user_id
               AND used_at IS NULL AND expires_at > NOW()"
        );
        $stmt->execute(['user_type' => $userType, 'user_id' => $userId]);
    }

    private static function create(string $userType, int $userId, string $codeHash, string $expiresAt): int
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'INSERT INTO password_reset_request (user_type, user_id, code_hash, expires_at, attempts, created_at)
             VALUES (:user_type, :user_id, :code_hash, :expires_at, 0, NOW())'
        );
        $stmt->execute([
            'user_type' => $userType,
            'user_id' => $userId,
            'code_hash' => $codeHash,
            'expires_at' => $expiresAt,
        ]);
        return (int) $pdo->lastInsertId();
    }

    private static function incrementAttempts(int $id): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE password_reset_request SET attempts = attempts + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private static function markUsed(int $id): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE password_reset_request SET used_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
