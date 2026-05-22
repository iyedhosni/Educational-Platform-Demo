<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/forum_functions.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';

try {
    global $db;
    
    // Note: Table should be created manually using forum_notifications_table.sql
    // This is just a safety check - if table doesn't exist, the error will be logged
    
    switch ($action) {
        case 'list':
            $unread_only = isset($_GET['unread_only']) && $_GET['unread_only'] === '1';
            $limit = (int)($_GET['limit'] ?? 20);
            $notifications = getNotifications($user_id, $limit, $unread_only);
            
            // Format notifications for JSON
            $formatted = array_map(function($notif) {
                return [
                    'id' => $notif['id'],
                    'type' => $notif['type'],
                    'message' => $notif['message'],
                    'post_id' => $notif['post_id'] ?? ($notif['related_type'] === 'post' ? $notif['related_id'] : null),
                    'post_title' => $notif['post_title'] ?? null,
                    'from_username' => $notif['from_username'] ?? null,
                    'from_name' => $notif['from_name'] ?? null,
                    'is_read' => (bool)$notif['is_read'],
                    'created_at' => $notif['created_at'],
                    'related_id' => $notif['related_id'],
                    'related_type' => $notif['related_type']
                ];
            }, $notifications);
            
            echo json_encode(['success' => true, 'notifications' => $formatted]);
            break;
            
        case 'count':
            $count = getUnreadNotificationCount($user_id);
            echo json_encode(['success' => true, 'count' => $count]);
            break;
            
        case 'mark_read':
            $notification_id = (int)($_POST['notification_id'] ?? 0);
            if ($notification_id > 0) {
                markNotificationAsRead($notification_id, $user_id);
                echo json_encode(['success' => true]);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
            }
            break;
            
        case 'mark_all_read':
            markAllNotificationsAsRead($user_id);
            echo json_encode(['success' => true]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
    error_log("Notifications API error: " . $e->getMessage());
}
?>

