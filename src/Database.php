<?php

class Database
{
    private static ?PDO $pdo = null;

    public static function config(): array
    {
        $configFile = __DIR__ . '/config.php';
        if (file_exists($configFile)) {
            /** @var array $cfg */
            $cfg = require $configFile;
            return $cfg;
        }
        /** @var array $cfg */
        $cfg = require __DIR__ . '/config.example.php';
        return $cfg;
    }

    public static function getPdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        $cfg = self::config()['db'];
        $host = $cfg['host'] ?? '127.0.0.1';
        $port = (int)($cfg['port'] ?? 3306);
        $db   = $cfg['name'] ?? '';
        $user = $cfg['user'] ?? 'root';
        $pass = $cfg['pass'] ?? '';
        $charset = $cfg['charset'] ?? 'utf8mb4';

        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        self::$pdo = new PDO($dsn, $user, $pass, $options);
        return self::$pdo;
    }
}
