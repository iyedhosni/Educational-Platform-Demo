<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../ForumBeta/includes/forum_functions.php';

header('Content-Type: application/json');

// Only logged-in admins can send messages
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

$admin_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    if ($action === 'check' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $student_id = (int)($_GET['student_id'] ?? 0);
        $last_message_id = (int)($_GET['last_message_id'] ?? 0);
        
        if ($student_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid student']);
            exit();
        }
        
        // Check if there are new messages from student
        $new_messages = $db->fetchOne("
            SELECT COUNT(*) as count 
            FROM forum_anonymous_messages 
            WHERE student_id = ? 
            AND is_from_student = 1 
            AND id > ?
        ", [$student_id, $last_message_id]);
        
        echo json_encode([
            'success' => true, 
            'has_new_messages' => ($new_messages['count'] ?? 0) > 0
        ]);
        exit();
    } else if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $message = trim($_POST['message'] ?? '');
        $student_id = (int)($_POST['student_id'] ?? 0);
        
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
        
        if ($student_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid student']);
            exit();
        }
        
        if (!empty($message) && strlen($message) > 5000) {
            echo json_encode(['success' => false, 'message' => 'Message is too long']);
            exit();
        }
        
        // Verify student exists
        $student = $db->fetchOne("SELECT id FROM users WHERE id = ? AND role = 'student'", [$student_id]);
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Student not found']);
            exit();
        }
        
        // Insert message - check if image_path column exists
        try {
            // Try with image_path first
            $db->query("
                INSERT INTO forum_anonymous_messages 
                (student_id, admin_id, message, image_path, is_from_student, is_anonymous, is_read) 
                VALUES (?, ?, ?, ?, 0, 0, 0)
            ", [$student_id, $admin_id, $message ?: null, $imagePath]);
        } catch (Exception $e) {
            // If image_path column doesn't exist, try without it
            if (strpos($e->getMessage(), "Unknown column 'image_path'") !== false) {
                // Fallback: insert without image_path
                $db->query("
                    INSERT INTO forum_anonymous_messages 
                    (student_id, admin_id, message, is_from_student, is_anonymous, is_read) 
                    VALUES (?, ?, ?, 0, 0, 0)
                ", [$student_id, $admin_id, $message ?: null]);
                // Log warning
                error_log("Warning: image_path column missing. Image uploaded but not saved to database. Run migration script.");
            } else {
                throw $e; // Re-throw if it's a different error
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit();
    }
} catch (Exception $e) {
    $error_message = $e->getMessage();
    error_log("Forum chat API error: " . $error_message);
    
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
?>

