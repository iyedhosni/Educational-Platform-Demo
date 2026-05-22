<?php
/**
 * Report Content API
 * Handles reporting of posts and replies
 */

// Suppress errors that might output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/forum_functions.php';

header('Content-Type: application/json');

try {
    if (!is_logged_in()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'You must be logged in to report content']);
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $type = $_POST['type'] ?? '';
    $content_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $reason = trim($_POST['reason'] ?? '');

    if (!in_array($type, ['post', 'reply'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid content type']);
        exit();
    }

    if ($content_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid content ID']);
        exit();
    }

    // Reason is now optional, so we don't check if it's empty
    global $db;
    
    if (!$db) {
        throw new Exception('Database connection not available');
    }
    
    // Check if content exists
    if ($type === 'post') {
        $content = $db->fetchOne("SELECT id, user_id FROM forum_posts WHERE id = ?", [$content_id]);
    } else {
        $content = $db->fetchOne("SELECT id, user_id FROM forum_replies WHERE id = ?", [$content_id]);
    }
    
    if (!$content) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Content not found']);
        exit();
    }
    
    // Check if user has already reported this content (only check pending reports)
    try {
        $existing_report = $db->fetchOne(
            "SELECT id FROM forum_reports WHERE reporter_id = ? AND reported_type = ? AND reported_id = ? AND status = 'pending'",
            [$user_id, $type, $content_id]
        );
        
        if ($existing_report) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'You have already reported this content']);
            exit();
        }
    } catch (Exception $e) {
        // If table doesn't exist or query fails, log but continue
        // We'll catch the error during insert anyway
        error_log("Error checking existing reports: " . $e->getMessage());
    }
    
    // Create report
    // Use NULL for empty reason instead of empty string
    $reason_value = !empty($reason) ? $reason : null;
    
    $db->query(
        "INSERT INTO forum_reports (reporter_id, reported_type, reported_id, reason, status) VALUES (?, ?, ?, ?, 'pending')",
        [$user_id, $type, $content_id, $reason_value]
    );
    
    echo json_encode(['success' => true, 'message' => 'Report submitted successfully']);
    exit();
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
    $error_code = $e->getCode();
    
    error_log("Report content error: " . $error_message);
    error_log("Error code: " . $error_code);
    error_log("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    
    // Check for common database errors
    if (stripos($error_message, "doesn't exist") !== false || stripos($error_message, "Unknown table") !== false) {
        echo json_encode(['success' => false, 'message' => 'Reporting system is not set up. Please contact an administrator.']);
    } elseif (stripos($error_message, "foreign key constraint") !== false || stripos($error_message, "Cannot add or update a child row") !== false) {
        echo json_encode(['success' => false, 'message' => 'Invalid user or content. Please refresh the page and try again.']);
    } elseif (stripos($error_message, "Duplicate entry") !== false) {
        echo json_encode(['success' => false, 'message' => 'You have already reported this content']);
    } else {
        // For debugging - include error message in response
        $error_detail = str_replace(["\n", "\r", "\t"], ' ', substr($error_message, 0, 150));
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . $error_detail,
            'error_code' => $error_code
        ]);
    }
    exit();
}
