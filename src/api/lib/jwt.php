<?php
declare(strict_types=1);

class Jwt
{
    private const ALG = 'sha256';

    public static function encode(array $payload, string $secret, int $ttlSeconds = 3600): string 
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload['iat'] = time();
        $payload['exp'] = time() + $ttlSeconds;

        $segments = [
            self::b64(json_encode($header)),
            self::b64(json_encode($payload)),
        ];

        $signingInput = implode('.', $segments);
        $signature = hash_hmac(self::ALG, $signingInput, $secret, true);
        $segments[] = self::b64($signature);

        return implode('.', $segments);
    }

    public static function decode(string $token, string $secret): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        [$headerB64, $payloadB64, $sigB64] = $parts;
        foreach ($parts as $part) {
            if ($part === '' || !preg_match('/^[A-Za-z0-9_-]+$/D', $part)) return null;
        }
        $headerJson = self::unb64($headerB64);
        $payloadJson = self::unb64($payloadB64);
        $signature = self::unb64($sigB64);
        if ($headerJson === false || $payloadJson === false || $signature === false) return null;
        $header = json_decode($headerJson, true);
        if (!is_array($header) || ($header['alg'] ?? null) !== 'HS256' ||
            ($header['typ'] ?? null) !== 'JWT') return null;
        $expected = hash_hmac(self::ALG, "$headerB64.$payloadB64", $secret, true);
        if (!hash_equals($expected, $signature)) return null;
        $payload = json_decode($payloadJson, true);
        if (!is_array($payload) || !is_int($payload['exp'] ?? null) ||
            $payload['exp'] <= time()) return null;
        return $payload;
    }

    private static function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function unb64(string $data): string
    {
        $data = strtr($data, '-_', '+/');
        $pad = strlen($data) % 4;
        if ($pad) {
            $data .= str_repeat('=', 4 - $pad);
        }
        return base64_decode($data, true);
    }
}
?>