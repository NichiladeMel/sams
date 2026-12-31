<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';
/** Applicant password change; does NOT globally revoke existing JWTs. */
final class ApplicantPassword
{
    /** Lock current password hash so two concurrent changes cannot both succeed. */
    public static function change(int $applicantId, string $current, string $next, string $confirmation): bool
    {
        self::validate($current, $next, $confirmation);
        $pdo = Database::connect();
        try {
            $pdo->beginTransaction();
            $query = $pdo->prepare('SELECT password_hash FROM applicant
                WHERE id = :id AND is_active = TRUE AND is_deleted = FALSE LIMIT 1 FOR UPDATE');
            $query->execute(['id' => $applicantId]);
            $row = $query->fetch(PDO::FETCH_ASSOC);
            if ($row === false || !password_verify($current, (string)$row['password_hash'])) {
                $pdo->rollBack(); return false;
            }
            $hash = password_hash($next, PASSWORD_BCRYPT, ['cost' => 12]);
            $update = $pdo->prepare('UPDATE applicant SET password_hash = :hash,
                updated_at = NOW() WHERE id = :id AND is_deleted = FALSE AND is_active = TRUE');
            $update->execute(['hash' => $hash, 'id' => $applicantId]);
            $pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function validate(string $current, string $next, string $confirmation): void
    {
        if ($current === '' || $next === '' || $confirmation === '') {
            throw new InvalidArgumentException('All password fields are required.');
        }
        if ($next !== $confirmation) throw new InvalidArgumentException('New password confirmation does not match.');
        if (strlen($next) < 8 || strlen($next) > 72 || !preg_match('/[A-Za-z]/', $next) || !preg_match('/[0-9]/', $next)) {
            throw new InvalidArgumentException('New password needs 8–72 bytes with letters and numbers.');
        }
        if (hash_equals($current, $next)) throw new InvalidArgumentException('Choose a different password.');
    }
}
