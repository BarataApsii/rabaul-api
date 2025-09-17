<?php
// Basic bootstrap and CORS for the PHP API

// Configure allowed origins (comma-separated). In dev you can leave as *
$allowedOrigins = getenv('ALLOWED_ORIGINS') ?: '*';

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowOriginHeader = '*';
if ($allowedOrigins !== '*') {
    $origins = array_map('trim', explode(',', $allowedOrigins));
    if (in_array($origin, $origins, true)) {
        $allowOriginHeader = $origin;
    } else {
        // If origin not allowed, keep it strict (no CORS). You can adjust this behavior.
        $allowOriginHeader = '';
    }
}

if ($allowOriginHeader !== '') {
    header('Access-Control-Allow-Origin: ' . $allowOriginHeader);
}
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Max-Age: 86400');
header('Vary: Origin');

// Handle preflight early
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Helpers
function json_response($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function not_found(string $message = 'Not Found'): void {
    json_response(['error' => $message], 404);
}

function method_not_allowed(string $allowed): void {
    header('Allow: ' . $allowed);
    json_response(['error' => 'Method Not Allowed'], 405);
}
