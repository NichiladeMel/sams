<?php
declare(strict_types=1);

class AuthMiddleware
{
    public static function check(): ?array
    {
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
}
?>