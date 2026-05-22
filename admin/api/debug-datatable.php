<?php
// Debug endpoint to test students-datatable.php step by step
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');

$debug = ['steps' => [], 'errors' => []];

try {
    $debug['steps'][] = 'Step 1: Including config.php';
    require_once '../../config/config.php';
    $debug['steps'][] = 'Step 2: Config loaded successfully';
    
    $debug['steps'][] = 'Step 3: Checking database connection';
    if (!isset($db)) {
        throw new Exception('Database object not found');
    }
    $debug['steps'][] = 'Step 4: Database object exists';
    
    $debug['steps'][] = 'Step 5: Testing simple query';
    $test_query = "SELECT COUNT(*) as total FROM users u WHERE u.role = 'student'";
    $test_result = $db->fetchOne($test_query);
    $debug['steps'][] = 'Step 6: Simple query executed. Result: ' . print_r($test_result, true);
    
    $debug['steps'][] = 'Step 7: Testing complex query with subqueries';
    $complex_query = "
        SELECT 
            u.id,
            u.full_name,
            COALESCE(up_data.active_packs, 0) + COALESCE(pc_data.active_packs, 0) AS active_packs_count
        FROM users u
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
        WHERE u.role = 'student'
        LIMIT 1
    ";
    $complex_result = $db->fetchOne($complex_query);
    $debug['steps'][] = 'Step 8: Complex query executed. Result: ' . print_r($complex_result, true);
    
    $debug['steps'][] = 'Step 9: Testing CASE statement';
    $case_query = "
        SELECT 
            CASE 
                WHEN 1 = 1 THEN 0
                ELSE 1
            END AS test_case
        FROM users u
        WHERE u.role = 'student'
        LIMIT 1
    ";
    $case_result = $db->fetchOne($case_query);
    $debug['steps'][] = 'Step 10: CASE statement executed. Result: ' . print_r($case_result, true);
    
    $debug['steps'][] = 'Step 11: Testing GREATEST function';
    $greatest_query = "
        SELECT 
            GREATEST(
                IFNULL('2026-01-01 00:00:00', '1970-01-01 00:00:00'),
                IFNULL('2026-01-02 00:00:00', '1970-01-01 00:00:00')
            ) AS test_greatest
        FROM users u
        WHERE u.role = 'student'
        LIMIT 1
    ";
    $greatest_result = $db->fetchOne($greatest_query);
    $debug['steps'][] = 'Step 12: GREATEST function executed. Result: ' . print_r($greatest_result, true);
    
    $debug['success'] = true;
    $debug['php_version'] = PHP_VERSION;
    $debug['mysql_version'] = 'Check server';
    
} catch (Exception $e) {
    $debug['errors'][] = $e->getMessage();
    $debug['errors'][] = $e->getTraceAsString();
    $debug['success'] = false;
} catch (Error $e) {
    $debug['errors'][] = 'Fatal Error: ' . $e->getMessage();
    $debug['errors'][] = $e->getTraceAsString();
    $debug['success'] = false;
}

ob_clean();
echo json_encode($debug, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (ob_get_level()) ob_end_flush();
exit;


