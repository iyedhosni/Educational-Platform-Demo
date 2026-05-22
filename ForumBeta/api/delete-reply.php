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
$reply_id = isset($_POST['reply_id']) ? (int)$_POST['reply_id'] : 0;

if (!$reply_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid reply ID']);
    exit();
}

global $db;

try {
    // Get reply info
    $reply = $db->fetchOne("SELECT id, post_id, user_id FROM forum_replies WHERE id = ?", [$reply_id]);
    
    if (!$reply) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Reply not found']);
        exit();
    }
    
    // Check if user owns this reply
    if ($reply['user_id'] != $user_id) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You can only delete your own replies']);
        exit();
    }
    
    $post_id = $reply['post_id'];
    
    $db->beginTransaction();
    
    try {
        // Count replies that will be deleted (including nested children)
        // First, get all reply IDs that will be deleted (parent + all descendants)
        $replies_to_delete = [];
        $replies_to_check = [$reply_id];
        
        // Recursively find all nested replies
        while (!empty($replies_to_check)) {
            $current_id = array_shift($replies_to_check);
            $replies_to_delete[] = $current_id;
            
            // Find all children of this reply
            $children = $db->fetchAll("SELECT id FROM forum_replies WHERE parent_id = ?", [$current_id]);
            foreach ($children as $child) {
                $replies_to_check[] = $child['id'];
            }
        }
        
        // Store count before deletion for response
        $deleted_count = count($replies_to_delete);
        
        // Delete all upvotes for these replies first
        if (!empty($replies_to_delete)) {
            $placeholders = str_repeat('?,', count($replies_to_delete) - 1) . '?';
            $db->query("DELETE FROM forum_reply_upvotes WHERE reply_id IN ($placeholders)", $replies_to_delete);
        }
        
        // Delete the replies (delete children first to avoid foreign key constraint issues)
        if (!empty($replies_to_delete)) {
            $placeholders = str_repeat('?,', count($replies_to_delete) - 1) . '?';
            // Delete in reverse order (children first, then parent) to avoid foreign key issues
            // This ensures nested replies are deleted before their parents
            $replies_to_delete_reversed = array_reverse($replies_to_delete);
            $db->query("DELETE FROM forum_replies WHERE id IN ($placeholders)", $replies_to_delete_reversed);
        }
        
        // Update reply count on the post
        // Recalculate actual count
        $actual_count = $db->fetchOne("SELECT COUNT(*) as cnt FROM forum_replies WHERE post_id = ?", [$post_id]);
        $db->query("UPDATE forum_posts SET replies_count = ? WHERE id = ?", [$actual_count['cnt'], $post_id]);
        
        $db->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Reply deleted successfully',
            'deleted_count' => $deleted_count
        ]);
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
    error_log("Delete reply error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete reply']);
    exit();
}
?>

