<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Response.php';

class AuthApiController {
    public function logout(array $params): void {
        setcookie('auth_token', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'secure'   => false,
            'samesite' => 'Lax',
        ]);
        Response::json(200, true, null, 'Logged out.');
    }
}