<?php
// Suppress errors that might output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/forum_functions.php';

header('Content-Type: application/json');

try {
    if (!is_logged_in() || !canInteractWithForum()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in or no permission']);
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $post_id = (int)($_POST['post_id'] ?? 0);
    $content = sanitize_input($_POST['content'] ?? '');
    $parent_id = isset($_POST['parent_id']) && $_POST['parent_id'] > 0 ? (int)$_POST['parent_id'] : null;

    if (!$post_id || empty($content)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit();
    }

    global $db;
    
    $image_path = null;
    
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_result = uploadForumImage($_FILES['image'], 'reply');
        if ($upload_result['success']) {
            $image_path = $upload_result['path'];
        }
    }
    
    // Get post owner before creating reply
    $post = $db->fetchOne("SELECT user_id FROM forum_posts WHERE id = ?", [$post_id]);
    if (!$post) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit();
    }
    
    // If replying to a reply, validate parent exists and belongs to same post
    $notification_user_id = $post['user_id'];
    if ($parent_id) {
        $parent_reply = $db->fetchOne("SELECT id, post_id, user_id, parent_id FROM forum_replies WHERE id = ?", [$parent_id]);
        if (!$parent_reply) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Parent reply not found']);
            exit();
        }
        if ($parent_reply['post_id'] != $post_id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid parent reply']);
            exit();
        }
        
        // Calculate parent's depth using helper function
        // The getReplyDepth function is already available from forum_functions.php
        $parent_depth = getReplyDepth($parent_id);
        
        // Maximum depth is 2 (0 = top-level, 1 = one level deep, 2 = two levels deep)
        if ($parent_depth >= 2) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Maximum reply depth reached. You cannot reply to replies that are already 2 levels deep.']);
            exit();
        }
        
        // Notification should go to parent reply owner
        $notification_user_id = $parent_reply['user_id'];
    }
    
    // Create reply
    if ($parent_id) {
        $db->query("INSERT INTO forum_replies (post_id, parent_id, user_id, content, image_path) VALUES (?, ?, ?, ?, ?)", 
                   [$post_id, $parent_id, $user_id, $content, $image_path]);
    } else {
        $db->query("INSERT INTO forum_replies (post_id, user_id, content, image_path) VALUES (?, ?, ?, ?)", 
                   [$post_id, $user_id, $content, $image_path]);
    }
    
    $reply_id = $db->lastInsertId();
    
    // Update reply count
    $db->query("UPDATE forum_posts SET replies_count = replies_count + 1 WHERE id = ?", [$post_id]);
    
    // Create notification for post/reply owner (if not replying to own post/reply)
    if ($notification_user_id != $user_id && function_exists('createNotification')) {
        $replier = $db->fetchOne("SELECT username, full_name FROM users WHERE id = ?", [$user_id]);
        $replier_name = $replier['full_name'] ?? $replier['username'] ?? 'Someone';
        createNotification(
            $notification_user_id,
            'reply',
            $reply_id,
            'reply',
            $replier_name . ' replied to your ' . ($parent_id ? 'comment' : 'post')
        );
    }
    
    // Get reply data
    $reply = $db->fetchOne("SELECT fr.*, u.full_name as author_name, u.username as author_username
                            FROM forum_replies fr
                            JOIN users u ON fr.user_id = u.id
                            WHERE fr.id = ?", [$reply_id]);
    
    echo json_encode(['success' => true, 'reply' => $reply]);
    exit();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to create reply']);
    error_log("Reply creation error: " . $e->getMessage());
    exit();
}
?>

