<?php
declare(strict_types=1);

// Authenticates an MIS consumer's own requests (Authorization: Bearer
// <api_key>) — a completely separate scheme from AuthMiddleware's JWT
// cookie, which is only for institution_admin/board_member/platform_admin
// logins. Used solely by the read-only /enrollments endpoints.
class ApiKeyMiddleware
{
    public static function authenticate(): ?array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
        if ($header === null && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) {
                    $header = $value;
                    break;
                }
            }
        }

        if ($header === null || !preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            Response::json(401, false, null, 'Missing or malformed Authorization header. Expected: Bearer <api_key>.');
            return null;
        }

        $keyHash = hash('sha256', $matches[1]);
        $consumer = MisConsumer::findActiveByKeyHash($keyHash);

        if ($consumer === null) {
            Response::json(401, false, null, 'Invalid or revoked API key.');
            return null;
        }

        MisConsumer::touchLastUsed((int)$consumer['mis_id']);

        return $consumer; // ['mis_id' => ..., 'institution_id' => ...]
    }
}
?>
