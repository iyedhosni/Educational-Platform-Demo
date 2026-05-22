<?php
// Suppress errors that might output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/forum_functions.php';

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
    $type = $_POST['type'] ?? ''; // 'post' or 'reply'
    $id = (int)($_POST['id'] ?? 0);

    if (!$id || !in_array($type, ['post', 'reply'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit();
    }

    if ($type === 'post') {
        $result = togglePostUpvote($id, $user_id);
    } else {
        $result = toggleReplyUpvote($id, $user_id);
    }

    echo json_encode($result);
    exit();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
    error_log("Upvote API error: " . $e->getMessage());
    exit();
}
?>

