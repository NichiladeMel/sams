<?php
declare(strict_types=1);

// TEMPORARY: reuse the legacy JWT code until it moves into app/core
require_once __DIR__ . '/../../api/lib/jwt.php';

class Auth {
    /** Returns the token payload, or null when not logged in. */
    public static function user(): ?array {
        $secret = getenv('JWT_SECRET');
        if ($secret === false) {
            http_response_code(500);
            header('Content-Type: text/plain');
            echo '500 Server misconfiguration' . PHP_EOL;
            exit;
        }

        $token = $_COOKIE['auth_token'] ?? null;
        if (!is_string($token)) {
            return null;
        }
        return Jwt::decode($token, $secret);
    }

    /** For pages: redirect to /login if not logged in, 403 if the role is wrong. */
    public static function requireRole(string $role): array {
        header('Cache-Control: no-store');

        $user = self::user();
        if ($user === null) {
            header('Location: /login');
            exit;
        }

        if (!in_array($role, $user['roles'] ?? [], true)) {
            http_response_code(403);
            header('Content-Type: text/plain');
            echo '403 Forbidden' . PHP_EOL;
            exit;
        }
        return $user;
    }
}