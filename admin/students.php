<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/user_management_functions.php';

$user_id = $_SESSION['user_id'];
$page_title = 'Students Management';
$additional_css = [
    'https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css',
    'https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css'
];
$additional_js = [
    'https://code.jquery.com/jquery-3.7.1.min.js',
    'https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js',
    'https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js',
    'https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js',
    'https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js'
];

$error_message = '';
$success_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create_student':
                    $username = trim($_POST['username']);
                    $email = trim($_POST['email']);
                    $password = $_POST['password'];
                    $full_name = trim($_POST['full_name']);
                    $phone = trim($_POST['phone']);
                    $level_id = (int)$_POST['level_id'];
                    
                    // Validate inputs
                    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
                        throw new Exception('All required fields must be filled.');
                    }
                    
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new Exception('Invalid email format.');
                    }
                    
                    // Check if username or email already exists
                    $existing = $db->fetchOne("SELECT id FROM users WHERE username = ? OR email = ?", [$username, $email]);
                    if ($existing) {
                        throw new Exception('Username or email already exists.');
                    }
                    
                    // Create student
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Check if created_by column exists
                    $columns = $db->fetchAll("SHOW COLUMNS FROM users LIKE 'created_by'");
                    $has_created_by = !empty($columns);
                    
                    if ($has_created_by) {
                        $db->query(
                            "INSERT INTO users (username, email, password, full_name, phone, role, educational_level_id, is_active, created_by, created_at) 
                             VALUES (?, ?, ?, ?, ?, 'student', ?, 1, ?, NOW())",
                            [$username, $email, $hashed_password, $full_name, $phone, $level_id, $_SESSION['user_id']]
                        );
                    } else {
                        $db->query(
                            "INSERT INTO users (username, email, password, full_name, phone, role, educational_level_id, is_active, created_at) 
                             VALUES (?, ?, ?, ?, ?, 'student', ?, 1, NOW())",
                            [$username, $email, $hashed_password, $full_name, $phone, $level_id]
                        );
                    }
                    $student_id = $db->lastInsertId();
                    
                    // Log activity
                    log_user_activity($_SESSION['user_id'], 'create_student', "Created student: $full_name ($email)");
                    
                    $success_message = "Student created successfully!";
                    break;
                    
                case 'update_student':
                    $student_id = (int)$_POST['student_id'];
                    $full_name = trim($_POST['full_name']);
                    $email = trim($_POST['email']);
                    $phone = trim($_POST['phone']);
                    $level_id = (int)$_POST['educational_level_id'];
                    $is_active = isset($_POST['status']) && $_POST['status'] === 'active' ? 1 : 0;
                    
                    // Validate inputs
                    if (empty($full_name) || empty($email)) {
                        throw new Exception('Name and email are required.');
                    }
                    
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new Exception('Invalid email format.');
                    }
                    
                    // Check if email is taken by another user
                    $existing = $db->fetchOne("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $student_id]);
                    if ($existing) {
                        throw new Exception('Email already taken by another user.');
                    }
                    
                    // Build update query
                    $setPasswordSql = '';
                    if (!empty($_POST['password'])) {
                        $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
                        $setPasswordSql = ', password = ?';
                        $params = [$full_name, $email, $phone, $level_id, $is_active, $hashed, $student_id];
                    } else {
                        $params = [$full_name, $email, $phone, $level_id, $is_active, $student_id];
                    }
                    $db->query(
                        "UPDATE users SET full_name = ?, email = ?, phone = ?, educational_level_id = ?, is_active = ?" . $setPasswordSql . ", updated_at = NOW() WHERE id = ?",
                        $params
                    );
                    
                    // Log activity
                    log_user_activity($_SESSION['user_id'], 'update_student', "Updated student: $full_name ($email)");
                    
                    $success_message = "Student updated successfully!";
                    break;
                    
                case 'enroll_pack':
                    $student_id = (int)$_POST['student_id'];
                    $pack_id = (int)$_POST['pack_id'];
                    $expiry_days = (int)$_POST['expiry_days'];
                    
                    // Get pack details
                    $pack = $db->fetchOne("SELECT * FROM packs WHERE id = ?", [$pack_id]);
                    if (!$pack) {
                        throw new Exception('Pack not found.');
                    }
                    
                    // Calculate expiry date
                    $expiry_date = date('Y-m-d H:i:s', strtotime("+$expiry_days days"));
                    
                    // Create pack enrollment
                    $db->query(
                        "INSERT INTO user_packs (user_id, pack_id, activated_at, expires_at, created_at) VALUES (?, ?, NOW(), ?, NOW())",
                        [$student_id, $pack_id, $expiry_date]
                    );
                    $enrollment_id = $db->lastInsertId();
                    
                    // Log activity
                    $student = $db->fetchOne("SELECT full_name FROM users WHERE id = ?", [$student_id]);
                    log_user_activity($_SESSION['user_id'], 'enroll_pack', "Enrolled student {$student['full_name']} in pack: {$pack['name']}");
                    
                    $success_message = "Student enrolled in pack successfully!";
                    break;
                    
                case 'reset_pack_access':
                    $enrollment_id = (int)$_POST['enrollment_id'];
                    $new_expiry_days = (int)$_POST['new_expiry_days'];
                    
                    // Get enrollment details
                    $enrollment = $db->fetchOne("SELECT * FROM user_packs WHERE id = ?", [$enrollment_id]);
                    if (!$enrollment) {
                        throw new Exception('Enrollment not found.');
                    }
                    
                    // Calculate new expiry date
                    $new_expiry_date = date('Y-m-d H:i:s', strtotime("+$new_expiry_days days"));
                    
                    // Update enrollment
                    $db->update("user_packs", [
                        'expires_at' => $new_expiry_date,
                        'updated_at' => date('Y-m-d H:i:s')
                    ], "id = $enrollment_id");
                    
                    // Log activity
                    $student = $db->fetchOne("SELECT full_name FROM users WHERE id = ?", [$enrollment['user_id']]);
                    $pack = $db->fetchOne("SELECT name FROM packs WHERE id = ?", [$enrollment['pack_id']]);
                    log_user_activity($_SESSION['user_id'], 'reset_pack_access', "Reset pack access for {$student['full_name']}: {$pack['name']}");
                    
                    $success_message = "Pack access reset successfully!";
                    break;
                    
                case 'delete_student':
                    $student_id = (int)$_POST['student_id'];
                    
                    // Get student details for logging
                    $student = $db->fetchOne("SELECT full_name, email FROM users WHERE id = ?", [$student_id]);
                    if (!$student) {
                        throw new Exception('Student not found.');
                    }
                    
                    // Delete student (cascade will handle related records)
                    $db->query("DELETE FROM users WHERE id = ?", [$student_id]);
                    
                    // Log activity
                    log_user_activity($_SESSION['user_id'], 'delete_student', "Deleted student: {$student['full_name']} ({$student['email']})");
                    
                    $success_message = "Student deleted successfully!";
                    break;
            }
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$level_filter = $_GET['level'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$where_conditions = ["u.role = 'student'"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if (!empty($status_filter)) {
    if ($status_filter === 'active') {
        $where_conditions[] = "u.is_active = 1";
    } elseif ($status_filter === 'inactive' || $status_filter === 'suspended') {
        $where_conditions[] = "u.is_active = 0";
    }
    // Don't add params for is_active since we're using direct value
}

if (!empty($level_filter)) {
    $where_conditions[] = "u.educational_level_id = ?";
    $params[] = $level_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "u.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $where_conditions[] = "u.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
}

$where_clause = implode(' AND ', $where_conditions);

// Get students with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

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
    WHERE $where_clause
    ORDER BY u.created_at DESC
    LIMIT $per_page OFFSET $offset
";

$students = $db->fetchAll($students_query, $params);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM users u LEFT JOIN levels l ON u.educational_level_id = l.id WHERE $where_clause";
$total_students = $db->fetchOne($count_query, $params)['total'];
$total_pages = ceil($total_students / $per_page);

// Get statistics
$stats = [
    'total' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student'")['count'],
    'active' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND is_active = 1")['count'],
    'new_this_month' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)")['count'],
    'suspended' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND is_active = 0")['count']
];

// Get levels for filters
$levels = $db->fetchAll("SELECT * FROM levels ORDER BY name");
$packs = $db->fetchAll("SELECT * FROM packs WHERE is_active = 1 ORDER BY name");

// Note: DataTables now handles table rendering via AJAX endpoint
// Old AJAX table code removed - using DataTables server-side processing instead

include 'includes/admin-header.php';
?>

<!-- Success/Error Messages -->
<?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo icon('check-circle', 'sm'); ?> <?= htmlspecialchars($success_message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo icon('exclamation-triangle', 'sm'); ?> <?= htmlspecialchars($error_message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Enhanced Page Header -->
<div class="card mb-8 slide-in-up" style="background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%); border: none; color: white; box-shadow: 0 20px 25px -5px rgba(59, 130, 246, 0.3); border-radius: 16px; overflow: hidden; position: relative;">
    <!-- Decorative Background Pattern -->
    <div style="position: absolute; top: 0; right: 0; width: 50%; height: 100%; opacity: 0.1; background: radial-gradient(circle, white 1px, transparent 1px); background-size: 20px 20px;"></div>
    
    <div class="card-body" style="padding: 2rem 2.5rem; position: relative; z-index: 1;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="flex-grow-1">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div style="background: rgba(255,255,255,0.2); border-radius: 12px; padding: 0.75rem; backdrop-filter: blur(10px);">
                        <?php echo icon('academic-cap', 'lg'); ?>
                    </div>
                    <h1 class="mb-0" style="color: white; font-size: 2rem; font-weight: 800; text-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        Students Management
                    </h1>
                </div>
                <p class="mb-0" style="color: rgba(255,255,255,0.95); font-size: 1rem; font-weight: 400;">
                    Manage student accounts, enrollments, and access permissions
                </p>
            </div>
            <button class="btn btn-light btn-lg" onclick="openModal('createStudentModal')" style="box-shadow: 0 4px 6px rgba(0,0,0,0.1); border-radius: 10px; padding: 0.75rem 1.5rem; font-weight: 600; transition: all 0.3s ease;">
                <?php echo icon('plus', 'sm'); ?> Create Student
            </button>
        </div>
    </div>
</div>

<!-- Enhanced CSS for Modern Design -->
<style>
    :root { 
        --primary-color: <?php echo get_setting('primary_color', '#3b82f6'); ?>; 
        --radius: 10px;
        --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    /* Table Styling */
    .table td {
        color: #212529 !important;
        vertical-align: middle;
        padding: 1rem 0.75rem;
    }
    
    .table th {
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        color: #64748b;
        background: #f8fafc !important;
        border-bottom: 2px solid #e2e8f0;
    }
    
    .table tbody tr {
        transition: var(--transition);
        border-bottom: 1px solid #f1f5f9;
    }
    
    .table tbody tr:hover {
        background: linear-gradient(to right, #f8fafc, #ffffff) !important;
        transform: translateX(4px);
        box-shadow: -4px 0 0 0 var(--primary-color);
    }
    
    .table td .badge {
        padding: 0.4rem 0.8rem;
        font-weight: 500;
        border-radius: 6px;
        font-size: 0.75rem;
    }
    
    .table td .text-muted {
        color: #64748b !important;
    }
    
    .table td small {
        color: #94a3b8 !important;
    }
    
    /* User Avatar Enhancement */
    .user-avatar-small {
        background: linear-gradient(135deg, var(--primary-color), #8b5cf6);
        color: white;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        width: 42px;
        height: 42px;
        font-size: 1rem;
        box-shadow: var(--shadow-md);
        transition: var(--transition);
    }
    
    .user-avatar-small:hover {
        transform: scale(1.1) rotate(5deg);
        box-shadow: var(--shadow-lg);
    }
    
    /* Button Enhancements */
    .btn {
        transition: var(--transition);
        font-weight: 500;
        border-radius: 8px;
    }
    
    .btn-outline-primary {
        border: 2px solid #3b82f6;
    }
    
    .btn-outline-primary:hover {
        color: white !important;
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-outline-warning {
        border: 2px solid #f59e0b;
    }
    
    .btn-outline-warning:hover {
        color: white !important;
        background: linear-gradient(135deg, #f59e0b, #d97706);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-outline-danger {
        border: 2px solid #ef4444;
    }
    
    .btn-outline-danger:hover {
        color: white !important;
        background: linear-gradient(135deg, #ef4444, #dc2626);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    /* Card Enhancements */
    .card {
        border-radius: var(--radius);
        border: 1px solid #e2e8f0;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
    }
    
    .card:hover {
        box-shadow: var(--shadow-lg);
        transform: translateY(-2px);
    }
    
    .card-header {
        background: linear-gradient(to right, #f8fafc, #ffffff);
        border-bottom: 2px solid #e2e8f0;
        padding: 1.25rem 1.5rem;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    /* Search and Filter Enhancements */
    .form-control, .form-select {
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.625rem 1rem;
        transition: var(--transition);
        background: white;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        background: #fefefe;
    }
    
    .input-group-text {
        border: 2px solid #e2e8f0;
        border-right: none;
        background: #f8fafc;
        border-radius: 8px 0 0 8px;
    }
    
    .input-group .form-control {
        border-left: none;
        border-radius: 0 8px 8px 0;
    }
    
    .input-group:focus-within .input-group-text {
        border-color: var(--primary-color);
        background: #eff6ff;
    }
    
    /* Loading State Enhancement */
    .loading-overlay {
        position: relative;
        min-height: 400px;
    }
    
    .loading-overlay::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.8), transparent);
        animation: shimmer 1.5s infinite;
        pointer-events: none;
    }
    
    @keyframes shimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }
    
    .spinner-border-custom {
        width: 3rem;
        height: 3rem;
        border: 4px solid #e2e8f0;
        border-top-color: var(--primary-color);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* Enhanced Statistics Cards */
    .flat-surface { 
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%) !important; 
        border: none !important;
        border-radius: 12px !important;
        padding: 1.5rem !important;
        position: relative;
        overflow: hidden;
        box-shadow: var(--shadow-md);
        transition: var(--transition);
    }
    
    .flat-surface::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(180deg, var(--primary-color), #8b5cf6);
    }
    
    .flat-surface:hover {
        transform: translateY(-4px) scale(1.02);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }

    .kpi-number { 
        font-size: 2.25rem; 
        font-weight: 800; 
        background: linear-gradient(135deg, var(--primary-color), #8b5cf6);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 0.5rem;
    }

    .kpi-label { 
        color: #64748b; 
        font-size: 0.875rem; 
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 0.25rem;
    }

    .chip { 
        display: inline-flex; 
        align-items: center; 
        gap: 6px; 
        padding: 6px 12px; 
        border-radius: 20px; 
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        font-size: 0.75rem; 
        font-weight: 500;
        color: #1e40af; 
        margin-top: 0.75rem;
        border: 1px solid #bfdbfe;
    }

    .stat-icon { 
        background: linear-gradient(135deg, var(--primary-color), #8b5cf6) !important; 
        color: #fff !important;
        border-radius: 12px !important;
        width: 56px;
        height: 56px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: var(--shadow-md);
        transition: var(--transition);
    }
    
    .stat-icon:hover {
        transform: rotate(-10deg) scale(1.1);
        box-shadow: var(--shadow-lg);
    }

    .stat-change.positive {
        color: #10b981;
    }
    
    .stat-change.negative {
        color: #ef4444;
    }

    .stat-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .stat-card-header > div:first-child {
        flex: 1;
    }
    
    /* Badge Enhancements */
    .badge {
        padding: 0.5rem 1rem;
        font-weight: 600;
        border-radius: 8px;
        font-size: 0.875rem;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
    }
    
    .badge:hover {
        transform: scale(1.05);
    }
    
    .bg-success {
        background: linear-gradient(135deg, #10b981, #059669) !important;
    }
    
    .bg-info {
        background: linear-gradient(135deg, #06b6d4, #0891b2) !important;
    }
    
    .bg-warning {
        background: linear-gradient(135deg, #f59e0b, #d97706) !important;
    }
    
    .bg-danger {
        background: linear-gradient(135deg, #ef4444, #dc2626) !important;
    }
    
    .bg-secondary {
        background: linear-gradient(135deg, #6b7280, #4b5563) !important;
    }
    
    .bg-primary {
        background: linear-gradient(135deg, #3b82f6, #2563eb) !important;
    }
    
    /* Modern Pagination Enhancement */
    .modern-pagination {
        background: linear-gradient(to bottom, #ffffff, #f8fafc);
        border-top: 2px solid #e2e8f0;
        padding: 1.5rem 1rem;
        border-radius: 0 0 12px 12px;
        margin-top: 1rem;
    }
    
    .pagination-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1.5rem;
        flex-wrap: wrap;
    }
    
    .pagination-info {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }
    
    .pagination-text {
        color: #64748b;
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .pagination-text strong {
        color: #1e293b;
        font-weight: 700;
    }
    
    .pagination-total-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.4rem 0.875rem;
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        border: 1px solid #bfdbfe;
        border-radius: 20px;
        color: #1e40af;
        font-size: 0.8125rem;
        font-weight: 600;
        box-shadow: var(--shadow-sm);
    }
    
    .pagination-nav {
        flex: 1;
        display: flex;
        justify-content: flex-end;
    }
    
    .pagination {
        display: flex;
        gap: 0.375rem;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    
    .page-item {
        display: inline-block;
    }
    
    .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 40px;
        height: 40px;
        padding: 0.5rem 0.75rem;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        color: #475569;
        font-weight: 600;
        font-size: 0.875rem;
        text-decoration: none;
        transition: var(--transition);
        background: white;
        cursor: pointer;
    }
    
    .page-link:hover {
        background: linear-gradient(135deg, var(--primary-color), #2563eb);
        color: white;
        border-color: var(--primary-color);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .page-item.active .page-link {
        background: linear-gradient(135deg, var(--primary-color), #8b5cf6);
        color: white;
        border-color: var(--primary-color);
        box-shadow: var(--shadow-md);
        font-weight: 700;
        transform: scale(1.05);
    }
    
    .page-item.active .page-link:hover {
        transform: scale(1.05);
    }
    
    .page-item.disabled .page-link {
        color: #cbd5e1;
        pointer-events: none;
        border-color: #f1f5f9;
        background: #fafafa;
    }
    
    .page-link-prev,
    .page-link-next {
        padding: 0.5rem 1rem;
        font-weight: 600;
    }
    
    .page-link-prev:hover,
    .page-link-next:hover {
        padding-left: 1.125rem;
        padding-right: 1.125rem;
    }
    
    /* Chevron double icons */
    .page-link svg {
        width: 16px;
        height: 16px;
    }
    
    /* Search Input Enhancement */
    .input-group {
        box-shadow: var(--shadow-sm);
        border-radius: 8px;
        transition: var(--transition);
    }
    
    .input-group:focus-within {
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        transform: translateY(-1px);
    }
    
    /* Form Label Enhancement */
    .form-label {
        font-weight: 600;
        color: #334155;
        font-size: 0.875rem;
        margin-bottom: 0.5rem;
    }
    
    /* Empty State Enhancement */
    .text-center.py-8 {
        padding: 3rem 1rem !important;
    }
    
    .text-center.py-8 svg {
        opacity: 0.4;
        transition: var(--transition);
    }
    
    .text-center.py-8:hover svg {
        opacity: 0.6;
        transform: scale(1.05);
    }
    
    /* Smooth Animations */
    .slide-in-up {
        animation: slideInUp 0.5s ease-out;
    }
    
    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* Button Group Enhancement */
    .btn-group {
        gap: 0.25rem;
        box-shadow: var(--shadow-sm);
        border-radius: 8px;
        padding: 2px;
        background: #f8fafc;
    }
    
    /* Student Name Enhancement */
    .student-name {
        color: #1e293b;
        font-weight: 600;
        transition: var(--transition);
    }
    
    .table tbody tr:hover .student-name {
        color: var(--primary-color);
    }
    
    /* Student Username Enhancement */
    .student-username {
        font-size: 0.813rem;
        color: #64748b;
        font-weight: 500;
    }
    
    /* Reset Button Enhancement */
    .btn-outline {
        border: 2px solid #e2e8f0;
        background: white;
        color: #475569;
        font-weight: 600;
        transition: var(--transition);
    }
    
    .btn-outline:hover {
        background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
        border-color: #cbd5e1;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    /* Modal Enhancement */
    .modal-content {
        border-radius: 12px;
        border: none;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .modal-header {
        background: linear-gradient(to right, #f8fafc, #ffffff);
        border-bottom: 2px solid #e2e8f0;
        border-radius: 12px 12px 0 0;
        padding: 1.5rem;
    }
    
    .modal-title {
        font-weight: 700;
        color: #1e293b;
    }
    
    .modal-body {
        padding: 1.5rem;
    }
    
    .modal-footer {
        background: #f8fafc;
        border-top: 2px solid #e2e8f0;
        border-radius: 0 0 12px 12px;
        padding: 1rem 1.5rem;
    }
    
    /* Backdrop Enhancement */
    .modal-backdrop {
        background-color: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
    }
    
    /* Create Button Hover Enhancement */
    .btn-light:hover {
        background: white !important;
        transform: translateY(-2px) scale(1.05);
        box-shadow: 0 8px 16px rgba(0,0,0,0.15) !important;
    }
    
    /* Search Pulse Animation */
    .search-pulse {
        width: 8px;
        height: 8px;
        background: var(--primary-color);
        border-radius: 50%;
        display: inline-block;
        animation: pulse 2s ease-in-out infinite;
    }
    
    @keyframes pulse {
        0%, 100% {
            opacity: 1;
            transform: scale(1);
        }
        50% {
            opacity: 0.5;
            transform: scale(1.2);
        }
    }
    
    /* Table Container Enhancement */
    #studentsTableContainer {
        min-height: 400px;
        transition: var(--transition);
    }
    
    /* Scrollbar Styling */
    .table-responsive::-webkit-scrollbar {
        height: 8px;
    }
    
    .table-responsive::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 4px;
    }
    
    .table-responsive::-webkit-scrollbar-thumb {
        background: linear-gradient(135deg, var(--primary-color), #8b5cf6);
        border-radius: 4px;
    }
    
    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: linear-gradient(135deg, #2563eb, #7c3aed);
    }
    
    /* Success/Error Message Enhancement */
    .alert {
        border-radius: 10px;
        border: none;
        box-shadow: var(--shadow-md);
        padding: 1rem 1.25rem;
        font-weight: 500;
        animation: slideInDown 0.3s ease-out;
    }
    
    @keyframes slideInDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .alert-success {
        background: linear-gradient(135deg, #d1fae5, #a7f3d0);
        color: #065f46;
    }
    
    .alert-danger {
        background: linear-gradient(135deg, #fee2e2, #fecaca);
        color: #991b1b;
    }
    
    /* Action Buttons Container */
    .actions-cell .btn-group {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Responsive Gradient Background for Stats */
    @media (max-width: 768px) {
        .kpi-number {
            font-size: 1.75rem;
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
        }
    }

    /* Statistics Cards Responsive */
    @media (max-width: 1200px) {
        .row .col-3 {
            flex: 0 0 50%;
            max-width: 50%;
        }
    }

    @media (max-width: 768px) {
        .row {
            margin-left: 0;
            margin-right: 0;
        }
        
        .row > div {
            margin-bottom: 1rem;
            padding-left: 0.5rem;
            padding-right: 0.5rem;
        }
        
        .row .col-3 {
            flex: 0 0 100%;
            max-width: 100%;
        }
        
        .kpi-number {
            font-size: 1.5rem;
        }
        
        .kpi-label {
            font-size: 0.85rem;
        }
        
        .chip {
            font-size: 11px;
            padding: 3px 6px;
        }
    }

    @media (max-width: 480px) {
        .kpi-number {
            font-size: 1.25rem;
        }
        
        .kpi-label {
            font-size: 0.8rem;
        }
        
        .chip {
            font-size: 10px;
            padding: 2px 5px;
        }
        
        .stat-icon {
            width: 40px;
            height: 40px;
        }
    }
    
    /* Students List Table Responsive */
    .table-responsive {
        overflow-x: hidden;
        width: 100%;
        max-width: 100%;
    }
    
    #studentsTable {
        width: 100%;
        max-width: 100%;
        table-layout: auto;
    }
    
    .student-info {
        flex: 1;
        min-width: 0;
    }
    
    .student-name {
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .student-username {
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .actions-cell .btn-group {
        flex-wrap: nowrap;
        gap: 0.25rem;
    }
    
    .actions-cell .btn {
        flex-shrink: 0;
        padding: 0.25rem 0.5rem;
    }
    
    @media (max-width: 768px) {
        /* Card adjustments */
        .card.mb-6 .card-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.875rem;
        }
        
        .card.mb-6 .card-header .card-title {
            font-size: 1rem;
            margin-bottom: 0;
        }
        
        .card-body {
            padding: 0.75rem !important;
            overflow-x: hidden;
        }
        
        .table-responsive {
            overflow-x: hidden;
            width: 100%;
            max-width: 100%;
        }
        
        #studentsTable {
            table-layout: fixed;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }
        
        /* Hide desktop columns on mobile */
        .contact-header-desktop,
        .login-header-desktop,
        .contact-cell-desktop,
        .login-cell-desktop {
            display: none !important;
        }
        
        /* Hide mobile contact info */
        .student-contact-mobile {
            display: none !important;
        }
        
        /* Column widths for mobile */
        .student-cell {
            width: 35%;
            min-width: 0;
        }
        
        .level-cell {
            width: 18%;
            min-width: 70px;
        }
        
        .packs-cell {
            width: 22%;
            min-width: 90px;
        }
        
        .status-cell {
            width: 15%;
            min-width: 65px;
        }
        
        .actions-cell {
            width: 10%;
            min-width: 50px;
        }
        
        /* Adjust table cell padding */
        #studentsTable td,
        #studentsTable th {
            padding: 0.75rem 0.5rem;
            font-size: 0.875rem;
            vertical-align: top;
        }
        
        #studentsTable th {
            font-size: 0.75rem;
            padding: 0.5rem 0.375rem;
        }
        
        /* Student cell adjustments */
        .student-cell .user-avatar-small {
            width: 32px;
            height: 32px;
            font-size: 0.875rem;
            margin-right: 0.5rem !important;
        }
        
        .student-name {
            font-size: 0.875rem;
            line-height: 1.3;
        }
        
        .student-username {
            font-size: 0.75rem;
        }
        
        /* Badge adjustments */
        .badge {
            font-size: 0.7rem;
            padding: 0.25rem 0.5rem;
            white-space: nowrap;
        }
        
        /* Actions cell */
        .actions-cell .btn-group {
            flex-direction: column;
            gap: 0.2rem;
            width: 100%;
            align-items: stretch;
        }
        
        .actions-cell .btn {
            width: 100%;
            min-width: 0;
            justify-content: center;
            padding: 0.3rem 0.25rem;
            font-size: 0.75rem;
        }
        
        .actions-cell .btn svg {
            width: 14px;
            height: 14px;
        }
        
        /* Pack expiry text */
        .packs-cell small {
            font-size: 0.7rem;
            display: block;
            margin-top: 0.25rem;
        }
    }
    
    @media (max-width: 480px) {
        #studentsTable {
            font-size: 0.8125rem;
        }
        
        #studentsTable td,
        #studentsTable th {
            padding: 0.5rem 0.375rem;
            font-size: 0.8125rem;
        }
        
        #studentsTable th {
            font-size: 0.7rem;
            padding: 0.5rem 0.25rem;
        }
        
        /* Adjust column widths for very small screens */
        .student-cell {
            width: 45%;
        }
        
        .level-cell {
            width: 18%;
            min-width: 70px;
        }
        
        .packs-cell {
            width: 22%;
            min-width: 90px;
        }
        
        .status-cell {
            width: 15%;
            min-width: 60px;
        }
        
        .actions-cell {
            width: 12%;
            min-width: 50px;
        }
        
        /* Student info adjustments */
        .student-cell .user-avatar-small {
            width: 28px;
            height: 28px;
            font-size: 0.75rem;
        }
        
        .student-name {
            font-size: 0.8125rem;
        }
        
        .student-username {
            font-size: 0.7rem;
        }
        
        /* Badge adjustments */
        .badge {
            font-size: 0.65rem;
            padding: 0.2rem 0.4rem;
        }
        
        /* Actions */
        .actions-cell .btn {
            padding: 0.25rem;
            font-size: 0.7rem;
            min-height: 28px;
        }
        
        .actions-cell .btn svg {
            width: 12px;
            height: 12px;
        }
        
        /* Pack expiry */
        .packs-cell small {
            font-size: 0.65rem;
        }
        
        /* Level badge truncation */
        .level-cell .badge {
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    }
    
    /* Search and Filters Responsive */
    @media (max-width: 768px) {
        .card.mb-6 .card-body .row {
            flex-direction: column;
            gap: 1rem;
        }
        
        .card.mb-6 .card-body .row > div {
            flex: 0 0 100%;
            max-width: 100%;
            width: 100%;
        }
        
        .card.mb-6 .card-body .col-3,
        .card.mb-6 .card-body .col-2,
        .card.mb-6 .card-body .col-12 {
            flex: 0 0 100%;
            max-width: 100%;
            width: 100%;
        }
        
        .card.mb-6 .card-body .form-group {
            margin-bottom: 0.75rem;
        }
        
        .card.mb-6 .card-body .form-control,
        .card.mb-6 .card-body .form-select,
        .card.mb-6 .card-body input {
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
        }
        
        .card.mb-6 .card-body .d-flex {
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .card.mb-6 .card-body .btn {
            width: 100%;
        }
    }
    
    @media (max-width: 480px) {
        .card.mb-6 .card-body {
            padding: 0.75rem !important;
        }
        
        .card.mb-6 .card-header {
            padding: 0.75rem !important;
        }
        
        .card.mb-6 .card-body .form-label {
            font-size: 0.875rem;
            margin-bottom: 0.375rem;
        }
        
        .card.mb-6 .card-body .form-control,
        .card.mb-6 .card-body .form-select {
            font-size: 0.875rem;
            padding: 0.5rem 0.75rem;
        }
        
        /* Pagination responsive */
        .modern-pagination {
            padding: 1rem 0.75rem;
        }
        
        .pagination-container {
            flex-direction: column;
            gap: 1rem;
            align-items: stretch;
        }
        
        .pagination-info {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .pagination-text {
            font-size: 0.8125rem;
        }
        
        .pagination-total-badge {
            font-size: 0.75rem;
            padding: 0.35rem 0.75rem;
        }
        
        .pagination-nav {
            justify-content: center;
            width: 100%;
        }
        
        .pagination {
            flex-wrap: wrap;
            gap: 0.25rem;
            justify-content: center;
        }
        
        .page-link {
            min-width: 36px;
            height: 36px;
            padding: 0.375rem 0.5rem;
            font-size: 0.8125rem;
        }
        
        .page-link-prev,
        .page-link-next {
            padding: 0.375rem 0.625rem;
        }
    }
</style>

<!-- Statistics Grid -->
<div class="row mb-8">
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.1s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total'] ?? 0); ?></div>
                    <div class="kpi-label">Total Students</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('academic-cap','xs'); ?> All Students</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('academic-cap', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.2s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['active'] ?? 0); ?></div>
                    <div class="kpi-label">Active Students</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('user-check','xs'); ?> Currently Active</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('user-check', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.3s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['new_this_month'] ?? 0); ?></div>
                    <div class="kpi-label">New This Month</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('user-plus','xs'); ?> Recent Signups</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('user-plus', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.4s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['suspended'] ?? 0); ?></div>
                    <div class="kpi-label">Suspended</div>
                    <div class="stat-change negative">
                        <span class="chip"><?php echo icon('user-x','xs'); ?> Needs Attention</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('user-x', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Search and Filters -->
<div class="card mb-6 slide-in-up" style="animation-delay: 0.5s; border-radius: 12px; overflow: hidden;">
    <div class="card-header" style="background: linear-gradient(to right, #f8fafc, #ffffff); border-bottom: 2px solid #e2e8f0;">
        <div class="d-flex align-items-center gap-2">
            <div style="background: linear-gradient(135deg, #3b82f6, #8b5cf6); border-radius: 8px; padding: 0.5rem; color: white;">
                <?php echo icon('search', 'sm'); ?>
            </div>
            <h5 class="card-title mb-0" style="font-weight: 700; color: #1e293b;">Search & Filter Students</h5>
        </div>
    </div>
    <div class="card-body" style="background: linear-gradient(to bottom, #ffffff, #f8fafc);">
        <form method="GET" class="row" id="studentsFilterForm">
            <div class="col-3">
                <div class="form-group">
                <label for="search" class="form-label">
                    <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                        Search Students
                        <span class="search-pulse"></span>
                    </span>
                </label>
                    <div class="input-group">
                        <span class="input-group-text"><?php echo icon('search', 'sm'); ?></span>
                <input type="text" class="form-control" id="search" name="search" 
                       value="<?= htmlspecialchars($search) ?>" placeholder="Search by name, email, or username...">
            </div>
                </div>
            </div>
            <div class="col-2">
                <div class="form-group">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Status</option>
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    <option value="suspended" <?= $status_filter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                </select>
            </div>
            </div>
            <div class="col-2">
                <div class="form-group">
                <label for="level" class="form-label">Level</label>
                <select class="form-select" id="level" name="level">
                    <option value="">All Levels</option>
                    <?php foreach ($levels as $level): ?>
                        <option value="<?= $level['id'] ?>" <?= $level_filter == $level['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($level['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            </div>
            <div class="col-2">
                <div class="form-group">
                <label for="date_from" class="form-label">From Date</label>
                <input type="date" class="form-control" id="date_from" name="date_from" 
                       value="<?= htmlspecialchars($date_from) ?>">
            </div>
            </div>
            <div class="col-2">
                <div class="form-group">
                <label for="date_to" class="form-label">To Date</label>
                <input type="date" class="form-control" id="date_to" name="date_to" 
                       value="<?= htmlspecialchars($date_to) ?>">
            </div>
            </div>
            
            <div class="col-12">
                <div class="d-flex gap-3">
                    <a href="students.php" class="btn btn-outline"><?php echo icon('arrow-path', 'sm'); ?> Reset Filters</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Enhanced Students Table -->
<div class="card mb-6 slide-in-up" style="animation-delay: 0.6s; border-radius: 12px; overflow: hidden;">
    <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(to right, #f8fafc, #ffffff); border-bottom: 2px solid #e2e8f0;">
        <div class="d-flex align-items-center gap-2">
            <div style="background: linear-gradient(135deg, #3b82f6, #8b5cf6); border-radius: 8px; padding: 0.5rem; color: white;">
                <?php echo icon('academic-cap', 'sm'); ?>
            </div>
            <h5 class="card-title mb-0" style="font-weight: 700; color: #1e293b;">Students List</h5>
        </div>
        <span class="badge bg-primary" id="studentsCountBadge" style="font-size: 1rem; padding: 0.5rem 1rem;"><?= number_format($total_students ?? 0) ?> students</span>
    </div>
    <div class="card-body" id="studentsTableContainer" style="background: white;">
        <div class="table-responsive">
            <table class="table table-hover" id="studentsTable" style="width: 100%;">
                <thead class="table-light">
                    <tr>
                        <th>Student</th>
                        <th>Contact</th>
                        <th>Level</th>
                        <th>Active Packs</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- DataTables will populate this -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Student Modal -->
<div class="modal fade" id="createStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo icon('user-plus', 'sm'); ?> Create New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" onclick="closeModal('createStudentModal')"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create_student">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="create_username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="create_username" name="username" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="create_email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="create_email" name="email" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="create_password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="create_password" name="password" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="create_phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="create_phone" name="phone">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="create_full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="create_full_name" name="full_name" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="create_level" class="form-label">Level</label>
                                <select class="form-select" id="create_level" name="level_id">
                                    <option value="">Select Level</option>
                                    <?php foreach ($levels as $level): ?>
                                        <option value="<?= $level['id'] ?>"><?= htmlspecialchars($level['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('createStudentModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary"><?php echo icon('plus', 'sm'); ?> Create Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" onclick="closeModal('editStudentModal')"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_student">
                    <input type="hidden" name="student_id" id="edit_student_id">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="edit_full_name" name="full_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="edit_email" name="email" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="edit_phone" name="phone">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_level" class="form-label">Level</label>
                                <select class="form-select" id="edit_level" name="educational_level_id">
                                    <option value="">Select Level</option>
                                    <?php foreach ($levels as $level): ?>
                                        <option value="<?= $level['id'] ?>"><?= htmlspecialchars($level['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="edit_password" name="password">
                                <div class="form-text">Leave blank to keep current password</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_status" class="form-label">Status</label>
                                <select class="form-select" id="edit_status" name="status">
                                    <option value="active" <?= (isset($student) && $student['is_active']) ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= (isset($student) && !$student['is_active']) ? 'selected' : '' ?>>Inactive</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('editStudentModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Student Modal -->
<div class="modal fade" id="viewStudentModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" onclick="closeModal('viewStudentModal')"></button>
            </div>
            <div class="modal-body" id="viewStudentContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enroll Pack Modal -->
<div class="modal fade" id="enrollPackModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Enroll Student in Pack</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" onclick="closeModal('enrollPackModal')"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="enroll_pack">
                    <input type="hidden" name="student_id" id="enroll_student_id">
                    <div class="mb-3">
                        <label for="enroll_pack_id" class="form-label">Select Pack</label>
                        <select class="form-select" id="enroll_pack_id" name="pack_id" required>
                            <option value="">Choose a pack</option>
                            <?php foreach ($packs as $pack): ?>
                                <option value="<?= $pack['id'] ?>"><?= htmlspecialchars($pack['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="enroll_expiry_days" class="form-label">Access Duration (Days)</label>
                        <input type="number" class="form-control" id="enroll_expiry_days" name="expiry_days" 
                               value="365" min="1" max="3650" required>
                        <div class="form-text">How many days should the student have access to this pack?</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeModal('enrollPackModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Enroll Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Basic modal helpers (no Bootstrap dependency)
function openModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) { if (typeof devLog === 'function') devLog('openModal: modal not found', modalId); return; }

    // Backdrop
    var backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop show';
    backdrop.id = 'modalBackdrop_' + modalId;
    backdrop.addEventListener('click', function(){ closeModal(modalId); });
    document.body.appendChild(backdrop);

    // Show modal
    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';

    // ESC to close
    modal.__escHandler = function(e){ if (e.key === 'Escape') { closeModal(modalId); } };
    document.addEventListener('keydown', modal.__escHandler);

    if (typeof devLog === 'function') devLog('openModal: shown', modalId);
}

function closeModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) { if (typeof devLog === 'function') devLog('closeModal: modal not found', modalId); return; }

    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    // Remove backdrop
    var backdrop = document.getElementById('modalBackdrop_' + modalId);
    if (backdrop && backdrop.parentNode) backdrop.parentNode.removeChild(backdrop);

    // Remove ESC handler
    if (modal.__escHandler) {
        document.removeEventListener('keydown', modal.__escHandler);
        modal.__escHandler = null;
    }

    if (typeof devLog === 'function') devLog('closeModal: hidden', modalId);
}

// Close buttons fallback
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('btn-close')) {
        const modal = e.target.closest('.modal');
        if (modal && modal.id) {
            try { console.log('btn-close clicked -> closing', modal.id); } catch(_) {}
            e.preventDefault();
            closeModal(modal.id);
        }
    }

    // Support Bootstrap-like dismiss attribute on buttons/links
    var dismissEl = e.target.closest('[data-bs-dismiss="modal"]');
    if (dismissEl) {
        const modal = dismissEl.closest('.modal');
        if (modal && modal.id) {
            try { console.log('data-bs-dismiss clicked -> closing', modal.id); } catch(_) {}
            e.preventDefault();
            closeModal(modal.id);
        }
    }

    // Fallback: Cancel button text inside modal footer
    var possibleBtn = e.target.closest('button');
    if (possibleBtn && /cancel/i.test((possibleBtn.textContent||'').trim())) {
        const modal = possibleBtn.closest('.modal');
        if (modal && modal.id) {
            try { console.log('Cancel text button clicked -> closing', modal.id); } catch(_) {}
            e.preventDefault();
            closeModal(modal.id);
        }
    }
});

// View student details
function viewStudent(studentId) {
    openModal('viewStudentModal');
    var container = document.getElementById('viewStudentContent');
    if (container) container.innerHTML = '<div class="text-center"><div class="spinner-border"></div></div>';
    fetch('get_student_details.php?student_id=' + encodeURIComponent(studentId))
        .then(function(resp){ return resp.text(); })
        .then(function(html){ if (container) container.innerHTML = html; })
        .catch(function(){ if (container) container.innerHTML = '<div class="alert alert-danger">Failed to load student details.</div>'; });
}

// Edit student
function editStudent(studentId) {
    fetch('get_student_details.php?student_id=' + encodeURIComponent(studentId) + '&format=json')
        .then(function(resp){ return resp.text(); })
        .then(function(text){
            var student = {};
            try { student = JSON.parse(text); } catch(e) { throw e; }
            var setVal = function(id, val){ var el = document.getElementById(id); if (el) el.value = val ?? ''; };
            setVal('edit_student_id', student.id);
            setVal('edit_full_name', student.full_name);
            setVal('edit_email', student.email);
            setVal('edit_phone', student.phone);
            setVal('edit_level', student.educational_level_id);
            setVal('edit_status', student.is_active ? 'active' : 'inactive');
            openModal('editStudentModal');
        })
        .catch(function(){ alert('Failed to load student details.'); });
}

// Enroll pack
function enrollPack(studentId) {
    var el = document.getElementById('enroll_student_id');
    if (el) el.value = studentId;
    openModal('enrollPackModal');
}


// Delete student
function deleteStudent(studentId, studentName) {
    if (confirm(`Are you sure you want to delete student "${studentName}"? This action cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_student">
            <input type="hidden" name="student_id" value="${studentId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Reset pack access
function resetPackAccess(enrollmentId, currentExpiry) {
    const newDays = prompt(`Current expiry: ${currentExpiry}\n\nEnter new access duration in days:`, '365');
    if (newDays && !isNaN(newDays) && newDays > 0) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="reset_pack_access">
            <input type="hidden" name="enrollment_id" value="${enrollmentId}">
            <input type="hidden" name="new_expiry_days" value="${newDays}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<script>
// DataTables initialization with server-side processing
// Wait for jQuery and all scripts to load
(function() {
    function initDataTable() {
        // Check if jQuery and DataTables are loaded
        if (typeof jQuery === 'undefined' || typeof jQuery.fn.DataTable === 'undefined') {
            // Retry after a short delay
            setTimeout(initDataTable, 100);
            return;
        }
        
        var $ = jQuery;
        var form = document.getElementById('studentsFilterForm');
        var countBadge = document.getElementById('studentsCountBadge');
        
        // Initialize DataTable
        var table = $('#studentsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: 'api/students-datatable.php',
            type: 'GET',
            data: function(d) {
                // Add custom filters to DataTables request
                if (form) {
                    var searchInput = form.querySelector('#search');
                    // Pass search as a custom parameter (not DataTables search object)
                    if (searchInput && searchInput.value) {
                        d.search = searchInput.value;
                    } else {
                        d.search = '';
                    }
                    d.status = form.querySelector('#status')?.value || '';
                    d.level = form.querySelector('#level')?.value || '';
                    d.date_from = form.querySelector('#date_from')?.value || '';
                    d.date_to = form.querySelector('#date_to')?.value || '';
                }
            },
            dataSrc: function(json) {
                // Update count badge
                if (countBadge && json.recordsFiltered !== undefined) {
                    countBadge.textContent = number_format(json.recordsFiltered) + ' students';
                }
                return json.data;
            },
            error: function(xhr, error, thrown) {
                console.error('DataTables error:', error);
                console.error('Response status:', xhr.status);
                console.error('Response text:', xhr.responseText);
                console.error('Thrown:', thrown);
                
                // Try to parse response to see if there's a readable error
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.error) {
                        alert('Error: ' + response.error);
                    } else {
                        alert('An error occurred while loading students. Status: ' + xhr.status + '\n\nResponse: ' + xhr.responseText.substring(0, 200));
                    }
                } catch (e) {
                    alert('An error occurred while loading students.\n\nStatus: ' + xhr.status + '\n\nResponse preview:\n' + xhr.responseText.substring(0, 500));
                }
            }
        },
        columns: [
            { data: 0, orderable: true },
            { data: 1, orderable: true },
            { data: 2, orderable: true },
            { data: 3, orderable: true },
            { data: 4, orderable: true },
            { data: 5, orderable: true },
            { data: 6, orderable: false }
        ],
        // Default sort by created_at (newest first)
        // Pack priority sorting only applies when user clicks on "Active Packs" column
        order: [[6, 'desc']], // Column 6 is created_at
        pageLength: 20,
        lengthMenu: [[10, 20, 50, 100], [10, 20, 50, 100]],
        responsive: true,
        language: {
            processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
            emptyTable: 'No students found',
            zeroRecords: 'No matching students found',
            loadingRecords: 'Loading students...',
            search: 'Search:',
            lengthMenu: 'Show _MENU_ students',
            info: 'Showing _START_ to _END_ of _TOTAL_ students',
            infoEmpty: 'Showing 0 to 0 of 0 students',
            infoFiltered: '(filtered from _MAX_ total students)',
            paginate: {
                first: 'First',
                last: 'Last',
                next: 'Next',
                previous: 'Previous'
            }
        },
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        // Disable DataTables built-in search since we're using custom search
        searching: false,
        drawCallback: function(settings) {
            // Re-initialize tooltips or other plugins if needed
        }
    });
    
    // Update table when filters change
    if (form) {
        var searchInput = form.querySelector('#search');
        var statusSelect = form.querySelector('#status');
        var levelSelect = form.querySelector('#level');
        var dateFrom = form.querySelector('#date_from');
        var dateTo = form.querySelector('#date_to');
        
        // Debounce function
        var debounceTimer = null;
        function debounceUpdate() {
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function() {
                table.ajax.reload();
            }, 300);
        }
        
        // Search input
        if (searchInput) {
            searchInput.addEventListener('input', debounceUpdate);
        }
        
        // Select filters - immediate update
        if (statusSelect) {
            statusSelect.addEventListener('change', function() {
                table.ajax.reload();
            });
        }
        
        if (levelSelect) {
            levelSelect.addEventListener('change', function() {
                table.ajax.reload();
            });
        }
        
        if (dateFrom) {
            dateFrom.addEventListener('change', function() {
                table.ajax.reload();
            });
        }
        
        if (dateTo) {
            dateTo.addEventListener('change', function() {
                table.ajax.reload();
            });
        }
        
        // Prevent form submission
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            table.ajax.reload();
        });
    }
    
        // Helper function for number formatting
        function number_format(number) {
            return new Intl.NumberFormat().format(number);
        }
    }
    
    // Start initialization - wait for scripts to load
    // Scripts are loaded in footer, so wait a bit longer
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            // Wait for scripts in footer to load
            setTimeout(initDataTable, 500);
        });
    } else {
        // DOM already loaded, wait for scripts
        setTimeout(initDataTable, 500);
    }
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
