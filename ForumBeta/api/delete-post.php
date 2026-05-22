<?php
require_once '../../config/config.php';
require_once __DIR__ . '/../includes/forum_functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;

if (!$post_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid post ID']);
    exit();
}

global $db;

try {
    // Get post info
    $post = $db->fetchOne("SELECT id, user_id, status FROM forum_posts WHERE id = ?", [$post_id]);
    
    if (!$post) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit();
    }
    
    // Check if user owns this post
    if ($post['user_id'] != $user_id) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You can only delete your own posts']);
        exit();
    }
    
    $db->beginTransaction();
    
    try {
        // Get all reply IDs for this post first (to delete associated data)
        $reply_ids = $db->fetchAll("SELECT id FROM forum_replies WHERE post_id = ?", [$post_id]);
        $reply_id_list = array_column($reply_ids, 'id');
        
        // Delete all associated data
        // 1. Delete reply upvotes
        if (!empty($reply_id_list)) {
            $placeholders = str_repeat('?,', count($reply_id_list) - 1) . '?';
            $db->query("DELETE FROM forum_reply_upvotes WHERE reply_id IN ($placeholders)", $reply_id_list);
        }
        
        // 2. Delete notifications for replies
        if (!empty($reply_id_list)) {
            $placeholders = str_repeat('?,', count($reply_id_list) - 1) . '?';
            $db->query("DELETE FROM forum_notifications WHERE related_type = 'reply' AND related_id IN ($placeholders)", $reply_id_list);
        }
        
        // 3. Delete post upvotes
        $db->query("DELETE FROM forum_post_upvotes WHERE post_id = ?", [$post_id]);
        
        // 4. Delete replies (CASCADE should handle nested replies if foreign key is set up)
        $db->query("DELETE FROM forum_replies WHERE post_id = ?", [$post_id]);
        
        // 5. Delete post views
        $db->query("DELETE FROM forum_post_views WHERE post_id = ?", [$post_id]);
        
        // 6. Delete notifications related to this post
        $db->query("DELETE FROM forum_notifications WHERE related_type = 'post' AND related_id = ?", [$post_id]);
        
        // 7. Delete post approvals (admin actions)
        $db->query("DELETE FROM forum_post_approvals WHERE post_id = ?", [$post_id]);
        
        // 8. Delete the post itself
        $db->query("DELETE FROM forum_posts WHERE id = ?", [$post_id]);
        
        $db->commit();
        
        echo json_encode(['success' => true, 'message' => 'Post deleted successfully']);
        exit();
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollback();
    }
    http_response_code(500);
    error_log("Delete post error: " . $e->getMessage());
    error_log("Delete post stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'message' => 'Failed to delete post: ' . $e->getMessage()]);
    exit();
}
?>

