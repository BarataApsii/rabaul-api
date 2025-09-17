<?php

class Mailer
{
    private static function ensureLogDir(): string
    {
        $dir = __DIR__ . '/../storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    public static function send(string $to, string $subject, string $body, string $from = ''): bool
    {
        // Basic headers
        $headers = [];
        if ($from !== '') {
            $headers[] = 'From: ' . $from;
            $headers[] = 'Reply-To: ' . $from;
        }
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-type: text/html; charset=utf-8';

        $headersStr = implode("\r\n", $headers);

        // Try native mail() first (may be disabled locally)
        $ok = @mail($to, $subject, $body, $headersStr);
        if ($ok) {
            return true;
        }

        // Fallback to logging emails locally for development/testing
        $dir = self::ensureLogDir();
        $logFile = $dir . '/mail.log';
        $entry = "==== EMAIL (simulated) ====" . PHP_EOL
            . 'To: ' . $to . PHP_EOL
            . 'Subject: ' . $subject . PHP_EOL
            . 'From: ' . $from . PHP_EOL
            . 'Date: ' . gmdate('c') . PHP_EOL
            . 'Body:' . PHP_EOL . $body . PHP_EOL
            . str_repeat('-', 40) . PHP_EOL;
        @file_put_contents($logFile, $entry, FILE_APPEND);
        return true;
    }
}
