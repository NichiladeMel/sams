<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';
/** Applicant password change; does NOT globally revoke existing JWTs. */
final class ApplicantPassword
{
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
