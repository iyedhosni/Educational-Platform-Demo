<?php
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json');

try {
    $q = trim($_GET['q'] ?? '');
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 8;
    if ($limit <= 0 || $limit > 50) $limit = 8;
    
    if ($q === '' || mb_strlen($q) < 2) {
        echo json_encode(['success' => true, 'users' => []]);
        exit();
    }
    
    global $db;
    // Search by username or full_name, active users only
    $like = '%' . $q . '%';
    $rows = $db->fetchAll(
        "SELECT id, username, full_name 
         FROM users 
         WHERE is_active = 1 
           AND (username LIKE ? OR full_name LIKE ?)
         ORDER BY 
            (CASE WHEN username LIKE ? THEN 0 ELSE 1 END),
            username ASC, full_name ASC
         LIMIT " . (int)$limit,
        [$like, $like, $like]
    );
    
    $users = array_map(function($r) {
        return [
            'id' => (int)$r['id'],
            'username' => $r['username'] ?? null,
            'full_name' => $r['full_name'] ?? null,
        ];
    }, $rows ?? []);
    
    echo json_encode(['success' => true, 'users' => $users]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'users' => []]);
    error_log("search-users API error: " . $e->getMessage());
}
?>


