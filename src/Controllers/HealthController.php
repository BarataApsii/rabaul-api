<?php

class HealthController
{
    public static function index(): void
    {
        json_response([
            'status' => 'ok',
            'time' => gmdate('c'),
            'php' => PHP_VERSION,
        ]);
    }
}
