<?php
declare(strict_types=1);
require_once __DIR__ . '/Response.php';

/**
 * CSRF defense for endpoints that run before any session/cookie exists (register, login,
 * verify-email, forgot-password, etc.), where a session-bound token has nothing to anchor to.
 * Confirms the request's Origin (or, failing that, Referer) header names this same site -
 * a header a cross-site page cannot forge, since the browser sets it, not the page's script.
 *
 * Caveat: if this app is ever deployed behind a reverse proxy/load balancer that terminates
 * TLS, $_SERVER['HTTPS'] won't reflect the real scheme seen by the browser unless that proxy
 * also forwards it (e.g. via a trusted X-Forwarded-Proto header) - revisit this then.
 */
class Csrf
{
    public static function requireSameOrigin(): void
    {
        $expected = self::currentOrigin();

        $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
        if ($origin !== null) {
            if (strcasecmp($origin, $expected) !== 0) {
                self::reject();
            }
            return;
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? null;
        if ($referer !== null) {
            $scheme = parse_url($referer, PHP_URL_SCHEME);
            $host   = parse_url($referer, PHP_URL_HOST);
            $port   = parse_url($referer, PHP_URL_PORT);
            $refererOrigin = ($scheme ?? '') . '://' . ($host ?? '') . ($port !== null ? ':' . $port : '');
            if (strcasecmp($refererOrigin, $expected) !== 0) {
                self::reject();
            }
            return;
        }

        // A real browser POST/fetch always sends one of these; a bare request with neither
        // is either a forged/non-browser request or one stripping identifying headers.
        self::reject();
    }

    private static function currentOrigin(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host;
    }

    private static function reject(): void
    {
        Response::json(403, false, null, 'Invalid request origin.');
        exit;
    }
}
