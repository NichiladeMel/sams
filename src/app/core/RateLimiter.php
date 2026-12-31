<?php
declare(strict_types=1);
require_once __DIR__ . '/Database.php';

/**
 * Minimal fixed-window rate limiter backed by the rate_limit_hit table. Counts recent hits
 * in a bucket and records the current one; does not itself reject anything, so callers decide
 * what to do (see RateLimiter::enforce() for the common "429 and stop" case).
 *
 * Caveat: buckets keyed by IP use $_SERVER['REMOTE_ADDR'], which is the proxy's address if
 * this app ever runs behind a reverse proxy/load balancer - that deployment would need to
 * read a trusted X-Forwarded-For hop instead.
 */
class RateLimiter
{
    /** True (and records this hit) if $bucket has already had >= $maxAttempts hits in the last $windowSeconds. */
    public static function tooMany(string $bucket, int $maxAttempts, int $windowSeconds): bool
    {
        $pdo = Database::connect();

        $count = $pdo->prepare(
            'SELECT COUNT(*) FROM rate_limit_hit WHERE bucket = :bucket AND created_at > DATE_SUB(NOW(), INTERVAL :window SECOND)'
        );
        $count->execute(['bucket' => $bucket, 'window' => $windowSeconds]);
        $exceeded = (int) $count->fetchColumn() >= $maxAttempts;

        $insert = $pdo->prepare('INSERT INTO rate_limit_hit (bucket, created_at) VALUES (:bucket, NOW())');
        $insert->execute(['bucket' => $bucket]);

        return $exceeded;
    }

    /** Sends a 429 and halts the request if $bucket is over budget. */
    public static function enforce(string $bucket, int $maxAttempts, int $windowSeconds): void
    {
        if (self::tooMany($bucket, $maxAttempts, $windowSeconds)) {
            require_once __DIR__ . '/Response.php';
            Response::json(429, false, null, 'Too many requests. Please try again later.');
            exit;
        }
    }

    public static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
}
