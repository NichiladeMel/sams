<?php
declare(strict_types=1);

/**
 * Minimal hand-rolled SMTP client (no mailer library). Talks raw SMTP over a
 * socket, with optional STARTTLS. When SMTP_HOST is not configured (e.g. local
 * dev without a real mail server), messages are written to storage/logs/mail.log
 * instead of being sent, so the verification flow can still be exercised end to end.
 */
class Mailer
{
    public static function send(string $toEmail, string $subject, string $body): bool
    {
        $host = getenv('SMTP_HOST');
        if ($host === false || $host === '') {
            return self::logInsteadOfSend($toEmail, $subject, $body);
        }

        $port     = (int) (getenv('SMTP_PORT') ?: 587);
        $username = getenv('SMTP_USER') ?: '';
        $password = getenv('SMTP_PASS') ?: '';
        $from     = getenv('SMTP_FROM') ?: $username;
        $useTls   = (getenv('SMTP_SECURE') ?: 'tls') === 'tls';

        $socket = @fsockopen($host, $port, $errno, $errstr, 10);
        if ($socket === false) {
            error_log("Mailer: could not connect to $host:$port ($errno $errstr)");
            return false;
        }

        try {
            self::expect($socket, '220');
            self::command($socket, "EHLO sams.local", '250');

            if ($useTls) {
                self::command($socket, "STARTTLS", '220');
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('STARTTLS negotiation failed.');
                }
                self::command($socket, "EHLO sams.local", '250');
            }

            if ($username !== '') {
                self::command($socket, "AUTH LOGIN", '334');
                self::command($socket, base64_encode($username), '334');
                self::command($socket, base64_encode($password), '235');
            }

            self::command($socket, "MAIL FROM:<$from>", '250');
            self::command($socket, "RCPT TO:<$toEmail>", '250');
            self::command($socket, "DATA", '354');

            $headers =
                "From: SAMS <$from>\r\n" .
                "To: <$toEmail>\r\n" .
                "Subject: $subject\r\n" .
                "MIME-Version: 1.0\r\n" .
                "Content-Type: text/plain; charset=UTF-8\r\n";

            $escapedBody = preg_replace('/^\./m', '..', $body) ?? $body;
            self::command($socket, $headers . "\r\n" . $escapedBody . "\r\n.", '250');
            self::command($socket, "QUIT", '221');

            return true;
        } catch (Throwable $exception) {
            error_log('Mailer: SMTP send failed - ' . $exception->getMessage());
            return false;
        } finally {
            fclose($socket);
        }
    }

    private static function command($socket, string $line, string $expectedCode): string
    {
        fwrite($socket, $line . "\r\n");
        return self::expect($socket, $expectedCode);
    }

    private static function expect($socket, string $expectedCode): string
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            // Multi-line SMTP replies use "250-..." for all but the last line ("250 ...").
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        if (!str_starts_with($response, $expectedCode)) {
            throw new RuntimeException("Unexpected SMTP response (expected $expectedCode): $response");
        }
        return $response;
    }

    private static function logInsteadOfSend(string $toEmail, string $subject, string $body): bool
    {
        $logDir = __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }

        $entry = sprintf(
            "[%s] To: %s | Subject: %s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $toEmail,
            $subject,
            $body,
            str_repeat('-', 60)
        );

        return @file_put_contents($logDir . '/mail.log', $entry, FILE_APPEND) !== false;
    }
}
