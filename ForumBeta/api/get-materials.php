<?php
// Start output buffering to catch any accidental output
ob_start();

// CRITICAL: Suppress ALL error display BEFORE including config.php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

try {
    require_once __DIR__ . '/../../config/config.php';
    
    // Override config.php error settings again (in case it changed them)
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    
    require_once __DIR__ . '/../includes/forum_functions.php';
    
    // Clear any output that might have been generated during includes
    ob_clean();
    
    // Set JSON header
    header('Content-Type: application/json');
    
    $level_id = (int)($_GET['level_id'] ?? 0);

    if (!$level_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid level ID']);
        ob_end_flush();
        exit();
    }

    if (!function_exists('getMaterials')) {
        throw new Exception('getMaterials function not found');
    }
    
    $materials = getMaterials($level_id);
    
    if (!is_array($materials)) {
        $materials = [];
    }
    
    echo json_encode(['success' => true, 'materials' => $materials], JSON_UNESCAPED_UNICODE);
    ob_end_flush();
    exit();
} catch (Exception $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
    error_log("Get materials API error: " . $e->getMessage());
    ob_end_flush();
    exit();
} catch (Error $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
    error_log("Get materials API fatal error: " . $e->getMessage());
    ob_end_flush();
    exit();
}
?>

