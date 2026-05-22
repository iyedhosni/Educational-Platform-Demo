<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/forum_functions.php';

header('Content-Type: application/json');

// Only logged-in students can send messages
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? 'student';

// Check if user is a student
if (!in_array($user_role, ['student'])) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    if ($action === 'check' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $last_message_id = (int)($_GET['last_message_id'] ?? 0);
        
        // Check if there are new messages from admin
        $new_messages = $db->fetchOne("
            SELECT COUNT(*) as count 
            FROM forum_anonymous_messages 
            WHERE student_id = ? 
            AND is_from_student = 0 
            AND id > ?
        ", [$user_id, $last_message_id]);
        
        echo json_encode([
            'success' => true, 
            'has_new_messages' => ($new_messages['count'] ?? 0) > 0
        ]);
        exit();
    } else if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $message = trim($_POST['message'] ?? '');
        
        // Check if message or image is provided
        $hasImage = false;
        $imagePath = null;
        
        // Handle image upload
        if (!empty($_FILES)) {
            foreach ($_FILES as $key => $file) {
                if (strpos($key, 'image_') === 0 && isset($file['error']) && $file['error'] === UPLOAD_ERR_OK) {
                    $uploadResult = uploadForumImage($file, 'chat');
                    if ($uploadResult['success']) {
                        $hasImage = true;
                        $imagePath = $uploadResult['file_path'] ?? $uploadResult['path'];
                        break; // Only handle first image for now
                    } else {
                        echo json_encode(['success' => false, 'message' => $uploadResult['message'] ?? 'Image upload failed']);
                        exit();
                    }
                }
            }
        }
        
        if (empty($message) && !$hasImage) {
            echo json_encode(['success' => false, 'message' => 'يرجى كتابة رسالة أو إرفاق صورة']);
            exit();
        }
        
        if (!empty($message) && strlen($message) > 5000) {
            echo json_encode(['success' => false, 'message' => 'Message is too long']);
            exit();
        }
        
        // Insert message - check if image_path column exists
        try {
            // Try with image_path first
            $db->query("
                INSERT INTO forum_anonymous_messages 
                (student_id, message, image_path, is_from_student, is_anonymous, is_read) 
                VALUES (?, ?, ?, 1, 1, 0)
            ", [$user_id, $message ?: null, $imagePath]);
        } catch (Exception $e) {
            // If image_path column doesn't exist, try without it
            if (strpos($e->getMessage(), "Unknown column 'image_path'") !== false) {
                // Fallback: insert without image_path
                $db->query("
                    INSERT INTO forum_anonymous_messages 
                    (student_id, message, is_from_student, is_anonymous, is_read) 
                    VALUES (?, ?, 1, 1, 0)
                ", [$user_id, $message ?: null]);
                // Log warning
                error_log("Warning: image_path column missing. Image uploaded but not saved to database. Run migration script.");
            } else {
                throw $e; // Re-throw if it's a different error
            }
        }
        
        // Send push notification to admins
        sendChatNotificationToAdmins($user_id, $message, $hasImage);
        
        echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit();
    }
} catch (Exception $e) {
    $error_message = $e->getMessage();
    error_log("Anonymous chat API error: " . $error_message);
    
    // Check if it's a column not found error
    if (strpos($error_message, "Unknown column 'image_path'") !== false || 
        strpos($error_message, "image_path") !== false) {
        echo json_encode([
            'success' => false, 
            'message' => 'Database column missing. Please run: php ForumBeta/database/add_image_to_anonymous_chat.php',
            'error' => $error_message
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Server error: ' . $error_message
        ]);
    }
    exit();
}

/**
 * Send push notification to all admins
 */
function sendChatNotificationToAdmins($student_id, $message, $hasImage) {
    global $db;
    
    try {
        // Get student info
        $student = $db->fetchOne("SELECT full_name FROM users WHERE id = ?", [$student_id]);
        $student_name = $student['full_name'] ?? 'طالب';
        
        // Prepare notification data
        $notification_title = "💬 رسالة جديدة من " . $student_name;
        $notification_body = $hasImage ? 
            "أرسل صورة" :
            (mb_strlen($message) > 50 ? mb_substr($message, 0, 50) . '...' : $message);
        
        $notification_data = [
            'type' => 'chat',
            'student_id' => $student_id,
            'student_name' => $student_name,
            'url' => '/admin/forum-chat.php?student_id=' . $student_id,
            'timestamp' => time(),
            'requireInteraction' => true,
            'tag' => 'chat-' . $student_id,
            'actions' => [
                ['action' => 'open', 'title' => 'فتح الدردشة'],
                ['action' => 'close', 'title' => 'إغلاق']
            ]
        ];
        
        // Call push notification API
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, get_setting('site_url', SITE_URL) . '/api/push-send.php');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'action' => 'send_to_admins',
            'title' => $notification_title,
            'body' => $notification_body,
            'data' => $notification_data
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        
        // Set system call flag via cookie
        curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
        
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code === 200) {
            error_log("Push notification sent to admins for student: $student_id");
        } else {
            error_log("Failed to send push notification. HTTP code: $http_code");
        }
    } catch (Exception $e) {
        error_log("Push notification error: " . $e->getMessage());
        // Don't fail the message send if notification fails
    }
}
?>

