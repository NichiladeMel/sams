<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../OfficialUser.php';

class PaSettings
{
    public static function profile(int $userId): ?array
    {
        $user = OfficialUser::findById($userId);
        if ($user === null) {
            return null;
        }

        return [
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
        ];
    }
}
