<?php
require_once '../../config/config.php';
require_login('admin');

header('Content-Type: application/json');

$pack_id = (int)($_GET['pack_id'] ?? 0);
$student_id = (int)($_GET['student_id'] ?? 0);

if ($pack_id <= 0 || $student_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    // Get available codes for this pack (not used, not expired)
    $codes = $db->fetchAll("SELECT pc.id, pc.code, pc.created_at, pc.expires_at, 
                                   p.name as pack_name,
                                   u.full_name as created_by_name
                            FROM pack_codes pc
                            JOIN packs p ON pc.pack_id = p.id
                            LEFT JOIN users u ON pc.created_by = u.id
                            WHERE pc.pack_id = ? 
                            AND pc.is_used = 0
                            AND (pc.expires_at IS NULL OR pc.expires_at > NOW())
                            ORDER BY pc.created_at DESC
                            LIMIT 100", [$pack_id]);
    
    // Format dates
    foreach ($codes as &$code) {
        $code['created_at_formatted'] = date('M d, Y', strtotime($code['created_at']));
        if ($code['expires_at']) {
            $code['expires_at_formatted'] = date('M d, Y', strtotime($code['expires_at']));
        } else {
            $code['expires_at_formatted'] = 'Never';
        }
    }
    
    echo json_encode([
        'success' => true,
        'codes' => $codes,
        'count' => count($codes)
    ]);
} catch (Exception $e) {
    error_log("Get pack codes error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch codes: ' . $e->getMessage()
    ]);
}


