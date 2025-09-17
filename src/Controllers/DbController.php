<?php

require_once __DIR__ . '/../Database.php';

class DbController
{
    public static function ping(): void
    {
        try {
            $pdo = Database::getPdo();
            $stmt = $pdo->query('SELECT 1 AS ok');
            $row = $stmt->fetch();
            $version = $pdo->query('SELECT VERSION() AS version')->fetch();
            json_response([
                'status' => 'ok',
                'db' => 'mysql',
                'result' => $row,
                'version' => $version['version'] ?? null,
                'time' => gmdate('c'),
            ]);
        } catch (Throwable $e) {
            json_response([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
