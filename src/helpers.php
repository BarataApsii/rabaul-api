<?php
if (!function_exists('json_response')) {
    /**
     * Send JSON response with status code
     */
    function json_response($data = null, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}