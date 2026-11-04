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

        if ($role === 'applicant') {
            // !! Check each Applicant JWT against current account and password.
            $applicantId = filter_var($payload['sub'] ?? null, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]);
            $secret = getenv('JWT_SECRET');
            if (!$applicantId || !is_string($secret) || $secret === '') {
                Response::json(401, false, null, 'Invalid applicant session.');
                return null;
            }
            try {
                $stmt = Database::connect()->prepare(
                    'SELECT password_hash FROM applicant
                     WHERE id = :id AND is_active = 1 AND is_deleted = 0 LIMIT 1'
                );
                $stmt->execute(['id' => $applicantId]);
                $passwordHash = $stmt->fetchColumn();
            } catch (\PDOException $exception) {
                error_log('Applicant session validation failed: ' . $exception->getMessage());
                Response::json(500, false, null, 'Unable to verify the session.');
                return null;
            }
            $validVersion = is_string($passwordHash)
                ? hash_hmac('sha256', $passwordHash, $secret) : '';
            if (!is_string($payload['pwdv'] ?? null) ||
                !hash_equals($validVersion, $payload['pwdv'])) {
                Response::json(401, false, null, 'Session expired. Please sign in again.');
                return null;
            }
            // !! Random token must match both the signed JWT claim and request
            // cookie/header. SameSite alone is not a replacement for CSRF checks.
            if (!in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
                    ['GET', 'HEAD', 'OPTIONS'], true)) {
                $expected = $payload['csrf'] ?? null;
                $cookie = $_COOKIE['sams_csrf'] ?? null;
                $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
                if (!is_string($expected) || strlen($expected) !== 64 ||
                    !is_string($cookie) || !is_string($header) ||
                    !hash_equals($expected, $cookie) ||
                    !hash_equals($expected, $header)) {
                    Response::json(403, false, null, 'Invalid CSRF token. Reload and retry.');
                    return null;
                }
            }
        }
        return $payload;
    }
}
?>