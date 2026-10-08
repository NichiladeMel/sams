<?php
declare(strict_types=1);

class AuthMiddleware
{
    public static function check(): ?array {
        $token = $_COOKIE['auth_token'] ?? null;

        if ($token === null) {
            Response::json(401, false, null, 'Not authenticated.');
            return null;
        }

        $jwtSecret = getenv('JWT_SECRET');
        if ($jwtSecret === false) {
            Response::json(500, false, null, 'Server misconfiguration.');
            return null;
        }

        $payload = Jwt::decode($token, $jwtSecret);

        if ($payload === null) {
            Response::json(401, false, null, 'Invalid or expired session.');
            return null;
        }

        return $payload;
    }

    public static function requireRole(string $role): ?array {
        $payload = self::check();
        if ($payload === null) {
            return null;
        }

        if (!in_array($role, $payload['roles'] ?? [], true)) {
            Response::json(403, false, null, 'Forbidden: requires ' . $role . 'role.');
            return null;
        }
        return $payload;
    }
}
?>