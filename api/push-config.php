<?php
/**
 * Push Notification Configuration API
 * Returns VAPID public key for client-side subscription
 */

require_once '../config/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!is_logged_in()) {
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit;
}

// Get VAPID keys from settings or generate them
$vapid_public_key = get_setting('vapid_public_key', '');
$vapid_private_key = get_setting('vapid_private_key', '');

// If no keys exist, generate them (requires web-push library)
if (empty($vapid_public_key) || empty($vapid_private_key)) {
    // For now, return message to configure keys
    echo json_encode([
        'success' => false,
        'message' => 'VAPID keys not configured. Please generate keys first.',
        'instructions' => 'Run: php database/generate-vapid-keys.php'
    ]);
    exit;
}

// Return public key
echo json_encode([
    'success' => true,
    'vapid_public_key' => $vapid_public_key,
    'notification_enabled' => true
]);

