<?php
/**
 * Push Subscription Management API
 * Handle subscribe/unsubscribe/sync operations
 */

require_once '../config/config.php';

header('Content-Type: application/json');

// Check authentication
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    switch ($action) {
        case 'subscribe':
            handleSubscribe($input, $user_id);
            break;
            
        case 'unsubscribe':
            handleUnsubscribe($input, $user_id);
            break;
            
        case 'sync':
            handleSync($input, $user_id);
            break;
            
        case 'toggle':
            handleToggle($input, $user_id);
            break;
            
        case 'list':
            handleList($user_id);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log("Push subscription error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

function handleSubscribe($input, $user_id) {
    global $db;
    
    $subscription = $input['subscription'] ?? null;
    $device = $input['device'] ?? [];
    
    if (!$subscription || !isset($subscription['endpoint'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid subscription data']);
        return;
    }
    
    $endpoint = $subscription['endpoint'];
    $p256dh = $subscription['keys']['p256dh'] ?? '';
    $auth = $subscription['keys']['auth'] ?? '';
    
    // Check if subscription already exists
    $existing = $db->fetchOne(
        "SELECT id FROM push_subscriptions WHERE endpoint = ? AND user_id = ?",
        [$endpoint, $user_id]
    );
    
    if ($existing) {
        // Update existing
        $db->query(
            "UPDATE push_subscriptions 
             SET p256dh_key = ?, auth_key = ?, is_active = 1, 
                 device_name = ?, device_type = ?, browser = ?,
                 last_used_at = NOW(), updated_at = NOW()
             WHERE id = ?",
            [
                $p256dh, $auth,
                $device['name'] ?? 'Unknown',
                $device['type'] ?? 'desktop',
                $device['browser'] ?? 'Unknown',
                $existing['id']
            ]
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Subscription updated',
            'subscription_id' => $existing['id']
        ]);
    } else {
        // Insert new
        $db->query(
            "INSERT INTO push_subscriptions 
             (user_id, endpoint, p256dh_key, auth_key, device_name, device_type, browser, last_used_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
            [
                $user_id, $endpoint, $p256dh, $auth,
                $device['name'] ?? 'Unknown',
                $device['type'] ?? 'desktop',
                $device['browser'] ?? 'Unknown'
            ]
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Subscription created',
            'subscription_id' => $db->lastInsertId()
        ]);
    }
}

function handleUnsubscribe($input, $user_id) {
    global $db;
    
    $endpoint = $input['endpoint'] ?? '';
    
    if (empty($endpoint)) {
        echo json_encode(['success' => false, 'message' => 'Endpoint required']);
        return;
    }
    
    $db->query(
        "DELETE FROM push_subscriptions WHERE endpoint = ? AND user_id = ?",
        [$endpoint, $user_id]
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Subscription deleted'
    ]);
}

function handleSync($input, $user_id) {
    global $db;
    
    $subscription = $input['subscription'] ?? null;
    
    if (!$subscription || !isset($subscription['endpoint'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid subscription']);
        return;
    }
    
    $endpoint = $subscription['endpoint'];
    
    // Update last_used_at
    $db->query(
        "UPDATE push_subscriptions 
         SET last_used_at = NOW(), updated_at = NOW()
         WHERE endpoint = ? AND user_id = ?",
        [$endpoint, $user_id]
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Subscription synced'
    ]);
}

function handleToggle($input, $user_id) {
    global $db;
    
    $subscription_id = $input['subscription_id'] ?? 0;
    $enabled = $input['enabled'] ?? true;
    
    $db->query(
        "UPDATE push_subscriptions 
         SET notifications_enabled = ?, updated_at = NOW()
         WHERE id = ? AND user_id = ?",
        [$enabled ? 1 : 0, $subscription_id, $user_id]
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Notification settings updated'
    ]);
}

function handleList($user_id) {
    global $db;
    
    $subscriptions = $db->fetchAll(
        "SELECT id, device_name, device_type, browser, 
                notifications_enabled, is_active, 
                last_used_at, created_at
         FROM push_subscriptions
         WHERE user_id = ? AND is_active = 1
         ORDER BY last_used_at DESC",
        [$user_id]
    );
    
    echo json_encode([
        'success' => true,
        'subscriptions' => $subscriptions
    ]);
}

