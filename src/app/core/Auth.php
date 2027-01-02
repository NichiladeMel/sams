<?php
declare(strict_types=1);

require_once __DIR__ . '/Jwt.php';
require_once __DIR__ . '/Response.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/../models/OfficialUser.php';

class Auth {
    /** Returns the token payload, or null when not logged in. */
    public static function user(): ?array {
        $secret = getenv('JWT_SECRET');
        if ($secret === false) {
            Response::json(500, false, null, 'Server misconfiguration.');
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

    /** For API routes: JSON 401/403 instead of redirects. Allows any one of $roles. */
    public static function requireApiRole(array $roles): array {
        $user = self::user();
        if ($user === null) {
            Response::json(401, false, null, 'Not authenticated.');
            exit;
        }

        if (array_intersect($roles, $user['roles'] ?? []) === []) {
            Response::json(403, false, null, 'Forbidden.');
            exit;
        }
        return $user;
    }
}