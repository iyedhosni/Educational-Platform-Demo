<?php
// Suppress errors that might output before JSON
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/forum_functions.php';

ob_clean();
header('Content-Type: application/json');

try {
    if (!is_logged_in()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    
    // Check if batch request (multiple post IDs)
    if (isset($_POST['post_ids']) && is_array($_POST['post_ids'])) {
        // Batch marking
        $post_ids = $_POST['post_ids'];
        $result = markPostsAsViewed($post_ids, $user_id);
        echo json_encode($result);
    } else {
        // Single post marking (backward compatibility)
        $post_id = (int)($_POST['post_id'] ?? 0);
        if (!$post_id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid post ID']);
            exit();
        }
        $result = markPostAsViewed($post_id, $user_id);
        echo json_encode(['success' => $result, 'marked' => $result ? 1 : 0]);
    }
    exit();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
    error_log("Mark viewed API error: " . $e->getMessage());
    exit();
}
?>

