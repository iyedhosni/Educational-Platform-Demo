<?php
/**
 * Send Push Notifications API
 * Sends push notifications to subscribed devices
 * 
 * Requires: composer require minishlink/web-push
 */

require_once '../config/config.php';

header('Content-Type: application/json');

// Only admin can send notifications (or system)
$user_role = $_SESSION['user_role'] ?? null;
$is_system_call = defined('SYSTEM_CALL') && SYSTEM_CALL === true;

if (!$is_system_call && $user_role !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? 'send';

try {
    switch ($action) {
        case 'send':
            sendNotification($input);
            break;
            
        case 'test':
            sendTestNotification($input);
            break;
            
        case 'send_to_user':
            sendToUser($input);
            break;
            
        case 'send_to_admins':
            sendToAdmins($input);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log("Push send error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function sendNotification($input) {
    global $db;
    
    $endpoint = $input['endpoint'] ?? '';
    $title = $input['title'] ?? 'Educational Platform';
    $body = $input['body'] ?? 'You have a new notification';
    $data = $input['data'] ?? [];
    
    if (empty($endpoint)) {
        echo json_encode(['success' => false, 'message' => 'Endpoint required']);
        return;
    }
    
    // Get subscription details
    $subscription = $db->fetchOne(
        "SELECT * FROM push_subscriptions WHERE endpoint = ? AND is_active = 1 AND notifications_enabled = 1",
        [$endpoint]
    );
    
    if (!$subscription) {
        echo json_encode(['success' => false, 'message' => 'Subscription not found or disabled']);
        return;
    }
    
    // Send notification
    $result = sendPushNotification($subscription, $title, $body, $data);
    
    // Log notification
    $db->query(
        "INSERT INTO notification_log (user_id, subscription_id, type, title, body, data, is_sent, sent_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
        [
            $subscription['user_id'],
            $subscription['id'],
            $data['type'] ?? 'general',
            $title,
            $body,
            json_encode($data),
            $result ? 1 : 0
        ]
    );
    
    echo json_encode([
        'success' => $result,
        'message' => $result ? 'Notification sent' : 'Failed to send notification'
    ]);
}

function sendTestNotification($input) {
    $endpoint = $input['endpoint'] ?? '';
    
    if (empty($endpoint)) {
        echo json_encode(['success' => false, 'message' => 'Endpoint required']);
        return;
    }
    
    sendNotification([
        'endpoint' => $endpoint,
        'title' => '🔔 Test Notification',
        'body' => 'This is a test notification from Educational Platform!',
        'data' => [
            'type' => 'test',
            'url' => '/',
            'timestamp' => time()
        ]
    ]);
}

function sendToUser($input) {
    global $db;
    
    $user_id = $input['user_id'] ?? 0;
    $title = $input['title'] ?? 'Educational Platform';
    $body = $input['body'] ?? 'You have a new notification';
    $data = $input['data'] ?? [];
    
    // Get all active subscriptions for user
    $subscriptions = $db->fetchAll(
        "SELECT * FROM push_subscriptions 
         WHERE user_id = ? AND is_active = 1 AND notifications_enabled = 1",
        [$user_id]
    );
    
    if (empty($subscriptions)) {
        echo json_encode(['success' => false, 'message' => 'No subscriptions found for user']);
        return;
    }
    
    $sent_count = 0;
    foreach ($subscriptions as $subscription) {
        if (sendPushNotification($subscription, $title, $body, $data)) {
            $sent_count++;
            
            // Log notification
            $db->query(
                "INSERT INTO notification_log (user_id, subscription_id, type, title, body, data, is_sent, sent_at)
                 VALUES (?, ?, ?, ?, ?, ?, 1, NOW())",
                [
                    $user_id,
                    $subscription['id'],
                    $data['type'] ?? 'general',
                    $title,
                    $body,
                    json_encode($data)
                ]
            );
        }
    }
    
    echo json_encode([
        'success' => $sent_count > 0,
        'message' => "Sent to $sent_count device(s)",
        'total_devices' => count($subscriptions)
    ]);
}

function sendToAdmins($input) {
    global $db;
    
    $title = $input['title'] ?? 'Educational Platform';
    $body = $input['body'] ?? 'You have a new notification';
    $data = $input['data'] ?? [];
    
    // Get all admin users
    $admin_ids = $db->fetchAll(
        "SELECT id FROM users WHERE role = 'admin' AND is_active = 1"
    );
    
    if (empty($admin_ids)) {
        echo json_encode(['success' => false, 'message' => 'No admin users found']);
        return;
    }
    
    $admin_ids_list = array_column($admin_ids, 'id');
    $placeholders = implode(',', array_fill(0, count($admin_ids_list), '?'));
    
    // Get all active subscriptions for admins
    $subscriptions = $db->fetchAll(
        "SELECT * FROM push_subscriptions 
         WHERE user_id IN ($placeholders) AND is_active = 1 AND notifications_enabled = 1",
        $admin_ids_list
    );
    
    if (empty($subscriptions)) {
        echo json_encode(['success' => false, 'message' => 'No subscriptions found for admins']);
        return;
    }
    
    $sent_count = 0;
    foreach ($subscriptions as $subscription) {
        if (sendPushNotification($subscription, $title, $body, $data)) {
            $sent_count++;
            
            // Log notification
            $db->query(
                "INSERT INTO notification_log (user_id, subscription_id, type, title, body, data, is_sent, sent_at)
                 VALUES (?, ?, ?, ?, ?, ?, 1, NOW())",
                [
                    $subscription['user_id'],
                    $subscription['id'],
                    $data['type'] ?? 'chat',
                    $title,
                    $body,
                    json_encode($data)
                ]
            );
        }
    }
    
    echo json_encode([
        'success' => $sent_count > 0,
        'message' => "Sent to $sent_count admin device(s)",
        'total_devices' => count($subscriptions)
    ]);
}

function sendPushNotification($subscription, $title, $body, $data = []) {
    // Check if web-push library is available
    if (!class_exists('Minishlink\WebPush\WebPush')) {
        error_log("Web-Push library not installed. Run: composer require minishlink/web-push");
        return false;
    }
    
    try {
        $auth = [
            'VAPID' => [
                'subject' => get_setting('site_url', SITE_URL),
                'publicKey' => get_setting('vapid_public_key'),
                'privateKey' => get_setting('vapid_private_key')
            ]
        ];
        
        $webPush = new \Minishlink\WebPush\WebPush($auth);
        
        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'icon' => '/assets/images/icon-192x192.png',
            'badge' => '/assets/images/icon-96x96.png',
            'data' => $data,
            'tag' => $data['tag'] ?? 'notification-' . time(),
            'requireInteraction' => $data['requireInteraction'] ?? false,
            'actions' => $data['actions'] ?? [
                ['action' => 'open', 'title' => 'Open'],
                ['action' => 'close', 'title' => 'Close']
            ]
        ]);
        
        $subscriptionData = \Minishlink\WebPush\Subscription::create([
            'endpoint' => $subscription['endpoint'],
            'publicKey' => $subscription['p256dh_key'],
            'authToken' => $subscription['auth_key']
        ]);
        
        $report = $webPush->sendOneNotification($subscriptionData, $payload);
        
        return $report->isSuccess();
    } catch (Exception $e) {
        error_log("Push notification failed: " . $e->getMessage());
        return false;
    }
}

