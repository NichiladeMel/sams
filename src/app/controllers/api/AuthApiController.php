<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Auth.php';
// TEMPORARY: reuse the legacy model until the auth slice has fully migrated
require_once __DIR__ . '/../../../api/models/OfficialUser.php';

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

    public function me(array $params): void {
        $payload = Auth::requireApiRole(['board_member', 'institution_admin', 'platform_admin']);

        $user = OfficialUser::findById((int) $payload['sub']);
        if (!$user) {
            Response::json(404, false, null, 'Account not found.');
            return;
        }

        Response::json(200, true, [
            'name'  => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
        ], 'OK');
    }
}