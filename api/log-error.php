<?php
/**
 * API endpoint to log JavaScript/client-side errors
 */

header('Content-Type: application/json');

// Allow CORS if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/lib/ErrorLogger.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
        exit;
    }

    $errorId = uniqid('js_err_', true);
    
    ErrorLogger::log([
        'id' => $errorId,
        'type' => $input['type'] ?? 'JavaScript Error',
        'message' => $input['message'] ?? 'Unknown error',
        'file' => $input['file'] ?? $input['source'] ?? 'JavaScript',
        'line' => $input['line'] ?? 0,
        'column' => $input['column'] ?? null,
        'stack' => $input['stack'] ?? $input['trace'] ?? null,
        'url' => $input['url'] ?? $_SERVER['HTTP_REFERER'] ?? $_SERVER['REQUEST_URI'] ?? null,
        'user_agent' => $input['userAgent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? null,
        'user_id' => $_SESSION['user_id'] ?? null,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        'context' => $input['context'] ?? null,
        'severity' => $input['severity'] ?? 'error',
    ]);

    echo json_encode(['success' => true, 'id' => $errorId]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to log error']);
}

