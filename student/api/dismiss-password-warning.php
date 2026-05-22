<?php
/**
 * API endpoint to dismiss password warning modal
 */
require_once '../../config/config.php';
require_login('student');

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Check if dismiss_password_warning column exists, add it if not
    $columns = $db->fetchAll("SHOW COLUMNS FROM users LIKE 'dismiss_password_warning'");
    if (empty($columns)) {
        try {
            $db->query("ALTER TABLE users ADD COLUMN dismiss_password_warning TINYINT(1) DEFAULT 0 AFTER updated_at");
        } catch (Exception $e) {
            // Column might already exist or other error
            error_log("Error adding dismiss_password_warning column: " . $e->getMessage());
        }
    }
    
    // Update user to dismiss password warning
    $db->query("UPDATE users SET dismiss_password_warning = 1 WHERE id = ?", [$user_id]);
    
    // Clear session flag
    unset($_SESSION['password_matches_pack_code']);
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log("Dismiss password warning error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to dismiss warning']);
}
?>

