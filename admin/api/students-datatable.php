<?php
// Start output buffering immediately - before any includes
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

// Suppress any warnings/notices that might output text
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set JSON header early - before any output
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');
}

// Initialize draw variable early
$draw = 1;

try {
    require_once '../../config/config.php';
} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Config error: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (ob_get_level()) ob_end_flush();
    exit;
} catch (Error $e) {
    ob_clean();
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Fatal config error: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (ob_get_level()) ob_end_flush();
    exit;
}

try {
    require_login('admin');
} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Auth error: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (ob_get_level()) ob_end_flush();
    exit;
} catch (Error $e) {
    ob_clean();
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Fatal auth error: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (ob_get_level()) ob_end_flush();
    exit;
}

// Clear any output that might have been generated (warnings, notices, etc.)
ob_clean();

// DataTables server-side processing parameters
$draw = (int)($_GET['draw'] ?? 1);
$start = (int)($_GET['start'] ?? 0);
$length = (int)($_GET['length'] ?? 10);
// Handle both DataTables search format and custom search parameter
$search_value = '';
if (isset($_GET['search']) && is_array($_GET['search']) && isset($_GET['search']['value'])) {
    $search_value = $_GET['search']['value'];
} elseif (isset($_GET['search']) && is_string($_GET['search'])) {
    $search_value = $_GET['search'];
}
// Handle order parameter safely
$order_column = 0;
$order_dir = 'desc';
if (isset($_GET['order']) && is_array($_GET['order']) && isset($_GET['order'][0])) {
    $order_column = (int)($_GET['order'][0]['column'] ?? 0);
    $order_dir = $_GET['order'][0]['dir'] ?? 'desc';
}

// Custom filters
$status_filter = $_GET['status'] ?? '';
$level_filter = $_GET['level'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

try {
    // Build WHERE conditions
    $where_conditions = ["u.role = 'student'"];
    $params = [];
    
    // Search filter
    if (!empty($search_value)) {
        $where_conditions[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
        $search_term = "%$search_value%";
        $params = array_merge($params, [$search_term, $search_term, $search_term]);
    }
    
    // Status filter
    if (!empty($status_filter)) {
        if ($status_filter === 'active') {
            $where_conditions[] = "u.is_active = 1";
        } elseif ($status_filter === 'inactive' || $status_filter === 'suspended') {
            $where_conditions[] = "u.is_active = 0";
        }
    }
    
    // Level filter
    if (!empty($level_filter)) {
        $where_conditions[] = "u.educational_level_id = ?";
        $params[] = $level_filter;
    }
    
    // Date filters
    if (!empty($date_from)) {
        $where_conditions[] = "u.created_at >= ?";
        $params[] = $date_from . ' 00:00:00';
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "u.created_at <= ?";
        $params[] = $date_to . ' 23:59:59';
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Column mapping for ordering
    $columns = [
        0 => 'u.full_name',
        1 => 'u.email',
        2 => 'l.name',
        3 => 'active_packs_count',
        4 => 'u.is_active',
        5 => 'u.last_login_at',
        6 => 'u.created_at' // Actions column - use created_at as fallback
    ];
    
    // Default order by created_at if no column specified
    $order_by = $columns[$order_column] ?? 'u.created_at';
    $order_direction = strtoupper($order_dir) === 'ASC' ? 'ASC' : 'DESC';
    
    // Check if user is sorting by Active Packs column (index 3)
    $is_sorting_by_packs = ($order_column == 3);
    
    // Build ORDER BY clause based on whether sorting by packs
    if ($is_sorting_by_packs) {
        if ($order_direction === 'ASC') {
            // First click (ASC): No packs first (priority 0), then others
            $order_by_clause = "CASE WHEN pack_priority = 0 THEN 0 ELSE 1 END ASC,
                                pack_priority ASC,
                                latest_pack_expiry ASC,
                                u.created_at DESC";
        } else {
            // Second click (DESC): Expiring packs first (priority 1), then others
            $order_by_clause = "CASE WHEN pack_priority = 1 THEN 0 ELSE 1 END ASC,
                                CASE WHEN pack_priority = 1 THEN latest_pack_expiry END ASC,
                                pack_priority ASC,
                                u.created_at DESC";
        }
    } else {
        // Normal sorting for other columns - no pack priority applied
        $order_by_clause = "$order_by $order_direction";
    }
    
    // Get total count (before filtering)
    try {
        $total_count_query = "SELECT COUNT(*) as total FROM users u WHERE u.role = 'student'";
        $total_result = $db->fetchOne($total_count_query);
        $total_records = ($total_result && isset($total_result['total'])) ? (int)$total_result['total'] : 0;
    } catch (Exception $e) {
        error_log("Total count query error: " . $e->getMessage());
        $total_records = 0;
    }
    
    // Get filtered count
    try {
        $filtered_count_query = "
            SELECT COUNT(*) as total 
            FROM users u
            LEFT JOIN levels l ON u.educational_level_id = l.id
            WHERE $where_clause
        ";
        $filtered_result = $db->fetchOne($filtered_count_query, $params);
        $filtered_records = ($filtered_result && isset($filtered_result['total'])) ? (int)$filtered_result['total'] : 0;
    } catch (Exception $e) {
        error_log("Filtered count query error: " . $e->getMessage());
        $filtered_records = 0;
    }
    
    // Get students data with pack status priority
    $students_query = "
        SELECT 
            u.*, 
            l.name AS level_name,
            COALESCE(up_data.active_packs, 0) + COALESCE(pc_data.active_packs, 0) AS active_packs_count,
            CASE 
                WHEN up_data.latest_expiry IS NULL AND pc_data.latest_expiry IS NULL THEN NULL
                ELSE GREATEST(
                    IFNULL(up_data.latest_expiry, '1970-01-01 00:00:00'),
                    IFNULL(pc_data.latest_expiry, '1970-01-01 00:00:00')
                )
            END AS latest_pack_expiry,
            -- Calculate pack status priority: 0 = no packs, 1 = expiring soon (< 3 days), 2 = normal
            CASE 
                WHEN COALESCE(up_data.active_packs, 0) + COALESCE(pc_data.active_packs, 0) = 0 THEN 0
                WHEN GREATEST(
                    IFNULL(up_data.latest_expiry, '1970-01-01 00:00:00'),
                    IFNULL(pc_data.latest_expiry, '1970-01-01 00:00:00')
                ) IS NOT NULL 
                AND GREATEST(
                    IFNULL(up_data.latest_expiry, '1970-01-01 00:00:00'),
                    IFNULL(pc_data.latest_expiry, '1970-01-01 00:00:00')
                ) <= DATE_ADD(NOW(), INTERVAL 3 DAY)
                AND GREATEST(
                    IFNULL(up_data.latest_expiry, '1970-01-01 00:00:00'),
                    IFNULL(pc_data.latest_expiry, '1970-01-01 00:00:00')
                ) > NOW()
                THEN 1
                ELSE 2
            END AS pack_priority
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
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $length;
    $params[] = $start;
    
    // Execute query with error handling
    try {
        $students = $db->fetchAll($students_query, $params);
    } catch (Exception $query_error) {
        error_log("SQL Query Error: " . $query_error->getMessage());
        error_log("SQL Query: " . $students_query);
        error_log("SQL Params: " . print_r($params, true));
        
        // Return error response
        if (ob_get_level()) {
            ob_clean();
        }
        
        echo json_encode([
            'draw' => $draw,
            'recordsTotal' => 0,
            'recordsFiltered' => 0,
            'data' => [],
            'error' => 'Database query error. Please check server logs.'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        
        if (ob_get_level()) {
            ob_end_flush();
        }
        exit;
    }
    
    // Format data for DataTables
    $data = [];
    
     // Check if heroicons.php exists before requiring
     $heroicons_path = __DIR__ . '/../../includes/heroicons.php';
     if (file_exists($heroicons_path)) {
         try {
             require_once $heroicons_path;
         } catch (Exception $e) {
             error_log("Error loading heroicons: " . $e->getMessage());
         }
     }
     
     // Fallback icon function if heroicons.php is missing or icon() doesn't exist
     if (!function_exists('icon')) {
         function icon($name, $size = 'sm') {
             $size_map = ['xs' => 14, 'sm' => 16, 'md' => 20, 'lg' => 24, 'xl' => 32, '2xl' => 40, '3xl' => 48];
             $icon_size = $size_map[$size] ?? 20;
             // Return a simple placeholder SVG
             return '<svg width="' . $icon_size . '" height="' . $icon_size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>';
         }
     }
    
    // Helper function to clean UTF-8 strings
    function clean_utf8($string) {
        if (!is_string($string)) {
            return $string;
        }
        // Remove invalid UTF-8 characters
        $string = mb_convert_encoding($string, 'UTF-8', 'UTF-8');
        // Remove any remaining invalid characters
        return filter_var($string, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_HIGH);
    }
    
    // Ensure $students is an array
    if (!is_array($students)) {
        $students = [];
    }
    
    foreach ($students as $student) {
        // Ensure student is an array
        if (!is_array($student)) {
            continue;
        }
        
        // Student column - clean UTF-8
        $full_name = isset($student['full_name']) ? clean_utf8($student['full_name']) : 'Unknown';
        $username = isset($student['username']) ? clean_utf8($student['username']) : '';
        $first_letter = !empty($full_name) ? mb_strtoupper(mb_substr($full_name, 0, 1, 'UTF-8'), 'UTF-8') : '?';
        
        $student_cell = '
            <div class="d-flex align-items-center">
                <div class="user-avatar-small me-3">
                    ' . htmlspecialchars($first_letter, ENT_QUOTES, 'UTF-8') . '
                </div>
                <div class="student-info">
                    <div class="fw-bold student-name">' . htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') . '</div>
                    <small class="text-muted student-username">@' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . '</small>
                </div>
            </div>
        ';
        
        // Contact column - clean UTF-8
        $email = isset($student['email']) ? clean_utf8($student['email']) : '';
        $phone = isset($student['phone']) ? clean_utf8($student['phone']) : '';
        $contact_cell = '<div>' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</div>';
        if (!empty($phone)) {
            $contact_cell .= '<small class="text-muted">' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '</small>';
        }
        
        // Level column - clean UTF-8
        $level_name = isset($student['level_name']) ? clean_utf8($student['level_name']) : '';
        $level_cell = !empty($level_name)
            ? '<span class="badge bg-info">' . htmlspecialchars($level_name, ENT_QUOTES, 'UTF-8') . '</span>'
            : '<span class="text-muted">No level</span>';
        
         // Packs column with color coding
         $pack_count = isset($student['active_packs_count']) ? (int)$student['active_packs_count'] : 0;
         $latest_expiry = isset($student['latest_pack_expiry']) ? $student['latest_pack_expiry'] : null;
        
        // Determine pack status and badge color
        $pack_badge_class = 'bg-secondary'; // Default: gray for no packs
        $pack_status_text = 'No packs';
        
        if ($pack_count > 0 && $latest_expiry) {
            $expiry_timestamp = strtotime($latest_expiry);
            $now_timestamp = time();
            $days_until_expiry = floor(($expiry_timestamp - $now_timestamp) / 86400);
            
            if ($days_until_expiry < 3 && $days_until_expiry >= 0) {
                // Expiring in less than 3 days - red (critical)
                $pack_badge_class = 'bg-danger';
                $pack_status_text = $pack_count . ' pack' . ($pack_count > 1 ? 's' : '') . ' (expires in ' . $days_until_expiry . ' day' . ($days_until_expiry != 1 ? 's' : '') . ')';
            } elseif ($days_until_expiry >= 3) {
                // Normal active pack - green
                $pack_badge_class = 'bg-success';
                $pack_status_text = $pack_count . ' pack' . ($pack_count > 1 ? 's' : '');
            } else {
                // Already expired
                $pack_badge_class = 'bg-secondary';
                $pack_status_text = $pack_count . ' pack' . ($pack_count > 1 ? 's' : '') . ' (expired)';
            }
        } elseif ($pack_count > 0 && !$latest_expiry) {
            // Pack with no expiry (never expires) - green
            $pack_badge_class = 'bg-success';
            $pack_status_text = $pack_count . ' pack' . ($pack_count > 1 ? 's' : '');
        }
        
        $packs_cell = '<span class="badge ' . $pack_badge_class . '">' . $pack_status_text . '</span>';
        if ($latest_expiry && $pack_count > 0) {
            $expiry_date = date('M j, Y', strtotime($latest_expiry));
            $days_until = floor((strtotime($latest_expiry) - time()) / 86400);
            if ($days_until < 3 && $days_until >= 0) {
                $packs_cell .= '<br><small class="text-danger fw-bold">⚠ Expires: ' . $expiry_date . '</small>';
            } else {
                $packs_cell .= '<br><small class="text-muted">Expires: ' . $expiry_date . '</small>';
            }
        }
        
         // Status column
         $is_active = isset($student['is_active']) ? (bool)$student['is_active'] : false;
         $status_text = $is_active ? 'active' : 'inactive';
         $status_class = $is_active ? 'bg-success' : 'bg-secondary';
         $status_cell = '<span class="badge ' . $status_class . '">' . ucfirst($status_text) . '</span>';
         
         // Last login column
         $last_login = isset($student['last_login_at']) ? $student['last_login_at'] : null;
         $login_cell = '<span class="text-muted">Never</span>';
         if (!empty($last_login) && $last_login !== '0000-00-00 00:00:00' && $last_login !== '0000-00-00') {
             $login_date = date('M j, Y', strtotime($last_login));
             $login_time = date('g:i A', strtotime($last_login));
             $login_cell = '<div>' . $login_date . '</div>';
             $login_cell .= '<small class="text-muted">' . $login_time . '</small>';
         }
         
         // Actions column
         $student_id = isset($student['id']) ? (int)$student['id'] : 0;
         $safe_name = htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8');
         $safe_name = str_replace("'", "\\'", $safe_name); // Escape single quotes for JavaScript
         $actions_cell = '
             <div class="btn-group" role="group">
                 <a class="btn btn-sm btn-outline-primary" 
                    href="student-view.php?id=' . $student_id . '"
                    title="View Details">
                     ' . icon('eye', 'sm') . '
                 </a>
                 <button class="btn btn-sm btn-outline-warning" 
                         onclick="editStudent(' . $student_id . ')"
                         title="Edit Student">
                     ' . icon('pencil', 'sm') . '
                 </button>
                 <button class="btn btn-sm btn-outline-danger" 
                         onclick="deleteStudent(' . $student_id . ', \'' . $safe_name . '\')"
                         title="Delete Student">
                     ' . icon('trash', 'sm') . '
                 </button>
             </div>
         ';
        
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
    
    // Ensure no output before JSON
    if (ob_get_level()) {
        ob_clean();
    }
    
    $response = [
        'draw' => $draw,
        'recordsTotal' => (int)$total_records,
        'recordsFiltered' => (int)$filtered_records,
        'data' => $data
    ];
    
    // Output JSON and end script
    // Use JSON_INVALID_UTF8_IGNORE flag to handle invalid UTF-8 characters
    $json_output = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_IGNORE);
    
    // Check if JSON encoding failed
    if ($json_output === false) {
        error_log("JSON encode error: " . json_last_error_msg());
        error_log("JSON encode error code: " . json_last_error());
        
        // Try to clean the data and encode again
        $cleaned_response = $response;
        array_walk_recursive($cleaned_response, function(&$item) {
            if (is_string($item)) {
                $item = mb_convert_encoding($item, 'UTF-8', 'UTF-8');
                $item = preg_replace('/[\x00-\x1F\x7F-\x9F]/u', '', $item); // Remove control characters
            }
        });
        
        $json_output = json_encode($cleaned_response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_IGNORE);
        
        if ($json_output === false) {
            // Last resort - return error
            $error_response = [
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'JSON encoding failed: ' . json_last_error_msg()
            ];
            $json_output = json_encode($error_response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
    
    echo $json_output;
    
    // End output buffering and send
    if (ob_get_level()) {
        ob_end_flush();
    }
    
    exit; // Prevent any trailing output
    
} catch (Exception $e) {
    // Clear any output
    if (ob_get_level()) {
        ob_clean();
    }
    
    error_log("DataTables error: " . $e->getMessage());
    error_log("DataTables error trace: " . $e->getTraceAsString());
    
    $error_response = [
        'draw' => isset($draw) ? $draw : 1,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'An error occurred while loading data.'
    ];
    
    echo json_encode($error_response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
    // End output buffering and send
    if (ob_get_level()) {
        ob_end_flush();
    }
    
    exit; // Prevent any trailing output
} catch (Error $e) {
    // Clear any output
    if (ob_get_level()) {
        ob_clean();
    }
    
    error_log("DataTables fatal error: " . $e->getMessage());
    error_log("DataTables fatal error trace: " . $e->getTraceAsString());
    
    $error_response = [
        'draw' => isset($draw) ? $draw : 1,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'A fatal error occurred while loading data.'
    ];
    
    echo json_encode($error_response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
    // End output buffering and send
    if (ob_get_level()) {
        ob_end_flush();
    }
    
    exit; // Prevent any trailing output
}
// No closing PHP tag to prevent trailing whitespace