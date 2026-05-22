<?php
// Test version that outputs what's actually being returned
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: text/plain; charset=utf-8'); // Use text/plain to see raw output

echo "=== DEBUG OUTPUT ===\n\n";

try {
    echo "1. Including config.php...\n";
    require_once '../../config/config.php';
    echo "2. Config loaded\n";
    
    echo "3. Calling require_login...\n";
    require_login('admin');
    echo "4. Login check passed\n";
    
    ob_clean();
    
    // Simulate a minimal DataTables request
    $_GET['draw'] = 1;
    $_GET['start'] = 0;
    $_GET['length'] = 10;
    $_GET['search'] = '';
    $_GET['status'] = '';
    $_GET['level'] = '';
    $_GET['date_from'] = '';
    $_GET['date_to'] = '';
    $_GET['order'] = [['column' => 6, 'dir' => 'desc']];
    
    echo "5. Building query...\n";
    
    $where_conditions = ["u.role = 'student'"];
    $params = [];
    $where_clause = implode(' AND ', $where_conditions);
    
    $order_by_clause = "u.created_at DESC";
    
    echo "6. Executing count query...\n";
    $total_count_query = "SELECT COUNT(*) as total FROM users u WHERE u.role = 'student'";
    $total_result = $db->fetchOne($total_count_query);
    $total_records = ($total_result && isset($total_result['total'])) ? (int)$total_result['total'] : 0;
    echo "7. Total records: $total_records\n";
    
    echo "8. Executing main query...\n";
    $students_query = "
        SELECT 
            u.id,
            u.full_name,
            u.username,
            u.email,
            u.phone,
            u.is_active,
            u.last_login_at,
            u.created_at,
            l.name AS level_name,
            COALESCE(up_data.active_packs, 0) + COALESCE(pc_data.active_packs, 0) AS active_packs_count,
            CASE 
                WHEN up_data.latest_expiry IS NULL AND pc_data.latest_expiry IS NULL THEN NULL
                ELSE GREATEST(
                    IFNULL(up_data.latest_expiry, '1970-01-01 00:00:00'),
                    IFNULL(pc_data.latest_expiry, '1970-01-01 00:00:00')
                )
            END AS latest_pack_expiry
        FROM users u
        LEFT JOIN levels l ON u.educational_level_id = l.id
        LEFT JOIN (
            SELECT 
                user_id, 
                COUNT(*) AS active_packs,
                MAX(expires_at) AS latest_expiry
            FROM user_packs
            WHERE expires_at IS NULL OR expires_at > NOW()
            GROUP BY user_id
        ) AS up_data ON u.id = up_data.user_id
        LEFT JOIN (
            SELECT 
                used_by AS user_id,
                COUNT(*) AS active_packs,
                MAX(expires_at) AS latest_expiry
            FROM pack_codes
            WHERE is_used = 1
              AND used_by IS NOT NULL
              AND (expires_at IS NULL OR expires_at > NOW())
            GROUP BY used_by
        ) AS pc_data ON u.id = pc_data.user_id
        WHERE " . $where_clause . "
        ORDER BY " . $order_by_clause . "
        LIMIT 1 OFFSET 0
    ";
    
    $students = $db->fetchAll($students_query, $params);
    echo "9. Query executed. Found " . count($students) . " students\n";
    
    echo "10. Testing heroicons...\n";
    $heroicons_path = __DIR__ . '/../../includes/heroicons.php';
    if (file_exists($heroicons_path)) {
        require_once $heroicons_path;
        echo "11. Heroicons loaded\n";
    } else {
        echo "11. Heroicons not found, using fallback\n";
        if (!function_exists('icon')) {
            function icon($name, $size = 'sm') {
                return '<svg></svg>';
            }
        }
    }
    
    echo "12. Testing data formatting...\n";
    $data = [];
    foreach ($students as $student) {
        if (!is_array($student)) continue;
        
        $full_name = isset($student['full_name']) ? $student['full_name'] : 'Unknown';
        $student_cell = '<div>' . htmlspecialchars($full_name) . '</div>';
        $contact_cell = '<div>' . htmlspecialchars($student['email'] ?? '') . '</div>';
        $level_cell = '<span>' . htmlspecialchars($student['level_name'] ?? '') . '</span>';
        $packs_cell = '<span>' . ($student['active_packs_count'] ?? 0) . '</span>';
        $status_cell = '<span>' . ($student['is_active'] ? 'active' : 'inactive') . '</span>';
        $login_cell = '<span>Never</span>';
        $actions_cell = '<div>Actions</div>';
        
        $data[] = [
            $student_cell,
            $contact_cell,
            $level_cell,
            $packs_cell,
            $status_cell,
            $login_cell,
            $actions_cell
        ];
    }
    echo "13. Data formatted. Count: " . count($data) . "\n";
    
    echo "14. Testing JSON encode...\n";
    $response = [
        'draw' => 1,
        'recordsTotal' => (int)$total_records,
        'recordsFiltered' => (int)$total_records,
        'data' => $data
    ];
    
    $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        echo "15. JSON ENCODE FAILED: " . json_last_error_msg() . "\n";
    } else {
        echo "15. JSON encode successful. Length: " . strlen($json) . "\n";
        echo "16. First 200 chars: " . substr($json, 0, 200) . "\n";
    }
    
    echo "\n=== SUCCESS ===\n";
    
} catch (Exception $e) {
    echo "\n=== EXCEPTION ===\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
} catch (Error $e) {
    echo "\n=== FATAL ERROR ===\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
}

if (ob_get_level()) ob_end_flush();
exit;


