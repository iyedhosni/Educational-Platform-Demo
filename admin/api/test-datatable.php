<?php
// Simple test endpoint to check if API is working
if (!ob_get_level()) {
    ob_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../../config/config.php';
require_login('admin');

if (ob_get_level()) {
    ob_clean();
}

header('Content-Type: application/json; charset=utf-8');

try {
    echo json_encode([
        'success' => true,
        'message' => 'API endpoint is working',
        'timestamp' => date('Y-m-d H:i:s'),
        'php_version' => PHP_VERSION,
        'jquery_loaded' => true
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
    if (ob_get_level()) {
        ob_end_flush();
    }
    exit;
} catch (Exception $e) {
    if (ob_get_level()) {
        ob_clean();
    }
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
    if (ob_get_level()) {
        ob_end_flush();
    }
    exit;
}


