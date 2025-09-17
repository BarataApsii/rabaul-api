<?php

// Load helpers
require_once __DIR__ . '/../src/helpers.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set content type to JSON
header('Content-Type: application/json');

// Simple router
$request = $_SERVER['REQUEST_URI'];
$basePath = '/rabaul-api/public';

// Remove base path from request
$endpoint = str_replace($basePath, '', $request);

// Simple router
switch ($endpoint) {
    case '/health':
        // Basic health check endpoint
        echo json_encode([
            'status' => 'ok',
            'message' => 'API is running',
            'timestamp' => date('c')
        ]);
        break;
        
    case '/bookings':
        // Handle POST /bookings
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Include the BookingsController
            require_once __DIR__ . '/../src/Controllers/BookingsController.php';
            BookingsController::create();
            exit;
        }
        // Fall through to 404 for other methods
        
    default:
        // 404 Not Found
        http_response_code(404);
        echo json_encode([
            'status' => 'error',
            'message' => 'Endpoint not found',
            'endpoint' => $endpoint
        ]);
        break;
}