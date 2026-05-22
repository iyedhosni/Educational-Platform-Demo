<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/functions.php';
require_once '../includes/user_management_functions.php';

$student_id = (int)($_GET['id'] ?? 0);
if ($student_id <= 0) {
    header('Location: students.php');
    exit();
}

// Handle admin actions on this page
$success_message = '';
$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        switch ($action) {
            case 'update_status':
                $new_status = $_POST['status'] ?? 'active';
                
                // Ensure status column exists
                try {
                    $columns = $db->fetchAll("SHOW COLUMNS FROM users LIKE 'status'");
                    if (empty($columns)) {
                        // Column doesn't exist, create it
                        try {
                            $db->query("ALTER TABLE users ADD COLUMN status ENUM('pending', 'active', 'inactive', 'suspended') DEFAULT 'active' AFTER last_login_at");
                        } catch (Exception $e) {
                            // If last_login_at doesn't exist, try after is_active
                            try {
                                $db->query("ALTER TABLE users ADD COLUMN status ENUM('pending', 'active', 'inactive', 'suspended') DEFAULT 'active' AFTER is_active");
                            } catch (Exception $e2) {
                                // Last resort: add at the end
                                $db->query("ALTER TABLE users ADD COLUMN status ENUM('pending', 'active', 'inactive', 'suspended') DEFAULT 'active'");
                            }
                        }
                    }
                    
                    // Update status
                    $db->query("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ? AND role = 'student'", [$new_status, $student_id]);
                    log_user_activity($_SESSION['user_id'], 'update_student', "Changed status for student ID {$student_id} to {$new_status}");
                    $success_message = 'Status updated successfully.';
                } catch (Exception $e) {
                    // If status column update fails, try using is_active as fallback
                    try {
                        $is_active = ($new_status === 'active') ? 1 : 0;
                        $db->query("UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ? AND role = 'student'", [$is_active, $student_id]);
                        log_user_activity($_SESSION['user_id'], 'update_student', "Changed is_active for student ID {$student_id} to {$is_active}");
                        $success_message = 'Status updated successfully.';
                    } catch (Exception $e2) {
                        $error_message = 'Failed to update status: ' . $e2->getMessage();
                        error_log("Status update error: " . $e2->getMessage());
                    }
                }
                break;
            case 'enroll_pack':
                $pack_id = (int)($_POST['pack_id'] ?? 0);
                $expiry_days = (int)($_POST['expiry_days'] ?? 365);
                if ($pack_id <= 0) throw new Exception('Invalid pack');
                $expiry_date = date('Y-m-d H:i:s', strtotime("+{$expiry_days} days"));
                $db->query("INSERT INTO user_packs (user_id, pack_id, activated_at, expires_at, created_at) VALUES (?, ?, NOW(), ?, NOW())", [$student_id, $pack_id, $expiry_date]);
                log_user_activity($_SESSION['user_id'], 'enroll_pack', "Enrolled student {$student_id} in pack {$pack_id}");
                $success_message = 'Pack enrolled successfully.';
                break;
            case 'apply_pack_code':
                $pack_code = strtoupper(trim($_POST['pack_code'] ?? ''));
                if (empty($pack_code)) {
                    throw new Exception('Pack code is required.');
                }
                $activation_result = activate_pack_for_student($student_id, $pack_code);
                if (!$activation_result['success']) {
                    throw new Exception($activation_result['message'] ?? 'Failed to apply pack code.');
                }
                log_user_activity($_SESSION['user_id'], 'apply_pack_code', "Applied code {$pack_code} for student {$student_id}");
                $success_message = 'Pack code applied successfully.';
                break;
            case 'reset_pack_access':
                $pack_id = (int)($_POST['pack_id'] ?? 0);
                $new_days = (int)($_POST['new_expiry_days'] ?? 365);
                $new_expiry = date('Y-m-d H:i:s', strtotime("+{$new_days} days"));
                $db->query("UPDATE user_packs SET expires_at = ?, updated_at = NOW() WHERE user_id = ? AND pack_id = ?", [$new_expiry, $student_id, $pack_id]);
                log_user_activity($_SESSION['user_id'], 'reset_pack_access', "Reset pack {$pack_id} expiry for student {$student_id}");
                $success_message = 'Pack access updated.';
                break;
            case 'adjust_pack_expiry':
                $source_type = $_POST['source_type'] ?? '';
                $record_id = (int)($_POST['record_id'] ?? 0);
                $new_days = max(1, (int)($_POST['new_expiry_days'] ?? 0));
                if ($record_id <= 0) {
                    throw new Exception('Invalid pack record.');
                }
                
                // Get current expiry date from database
                $current_expiry = null;
                if ($source_type === 'manual') {
                    $record = $db->fetchOne("SELECT expires_at FROM user_packs WHERE id = ? AND user_id = ?", [$record_id, $student_id]);
                    if ($record) {
                        $current_expiry = $record['expires_at'];
                    }
                } elseif ($source_type === 'code') {
                    $record = $db->fetchOne("SELECT expires_at FROM pack_codes WHERE id = ? AND used_by = ?", [$record_id, $student_id]);
                    if ($record) {
                        $current_expiry = $record['expires_at'];
                    }
                } else {
                    throw new Exception('Unknown pack source.');
                }
                
                // Calculate new expiry: extend from current expiry if it exists and is in the future, otherwise from today
                if ($current_expiry && strtotime($current_expiry) > time()) {
                    // Extend from current expiry date
                    $new_expiry = date('Y-m-d H:i:s', strtotime($current_expiry . " +{$new_days} days"));
                } else {
                    // Extend from today (no expiry or expired)
                    $new_expiry = date('Y-m-d H:i:s', strtotime("+{$new_days} days"));
                }
                
                // Update database
                if ($source_type === 'manual') {
                    $db->query("UPDATE user_packs SET expires_at = ?, updated_at = NOW() WHERE id = ? AND user_id = ?", [$new_expiry, $record_id, $student_id]);
                } elseif ($source_type === 'code') {
                    $db->query("UPDATE pack_codes SET expires_at = ?, used_at = IFNULL(used_at, NOW()) WHERE id = ? AND used_by = ?", [$new_expiry, $record_id, $student_id]);
                }
                
                log_user_activity($_SESSION['user_id'], 'adjust_pack_expiry', "Adjusted pack record {$record_id} ({$source_type}) for student {$student_id} - extended by {$new_days} days");
                $success_message = 'Pack expiry updated successfully.';
                break;
            case 'remove_pack_access':
                $source_type = $_POST['source_type'] ?? '';
                $record_id = (int)($_POST['record_id'] ?? 0);
                if ($record_id <= 0) {
                    throw new Exception('Invalid pack record.');
                }
                if ($source_type === 'manual') {
                    $db->query("DELETE FROM user_packs WHERE id = ? AND user_id = ?", [$record_id, $student_id]);
                } elseif ($source_type === 'code') {
                    $db->query("UPDATE pack_codes SET is_used = 0, used_by = NULL, used_at = NULL, expires_at = NULL WHERE id = ? AND used_by = ?", [$record_id, $student_id]);
                } else {
                    throw new Exception('Unknown pack source.');
                }
                log_user_activity($_SESSION['user_id'], 'remove_pack_access', "Removed pack record {$record_id} ({$source_type}) for student {$student_id}");
                $success_message = 'Pack access removed.';
                break;
            case 'delete_student':
                $db->query("DELETE FROM users WHERE id = ? AND role = 'student'", [$student_id]);
                log_user_activity($_SESSION['user_id'], 'delete_student', "Deleted student {$student_id}");
                header('Location: students.php?message=updated');
                exit();
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

$page_title = 'Student Profile';

// Fetch student with level information
try {
    $student = $db->fetchOne("
        SELECT u.*, l.name AS level_name
        FROM users u
        LEFT JOIN levels l ON u.educational_level_id = l.id
        WHERE u.id = ? AND u.role = 'student'
    ", [$student_id]);
    if (!$student) {
        header('Location: students.php');
        exit();
    }
} catch (Exception $e) {
    header('Location: students.php');
    exit();
}

// Packs and activity
try {
    $packs = get_student_packs($student_id);
} catch (Exception $e) {
    $packs = [];
    error_log("Failed to get student packs: " . $e->getMessage());
}

try {
    $all_activities = get_user_activity_logs($student_id, 50);
    // Show first 5 initially, rest will be shown on "Show More" click
    $activities = array_slice($all_activities, 0, 5);
    $has_more_activities = count($all_activities) > 5;
    $total_activities_count = count($all_activities);
} catch (Exception $e) {
    $activities = [];
    $all_activities = [];
    $has_more_activities = false;
    $total_activities_count = 0;
    error_log("Failed to get user activity logs: " . $e->getMessage());
}
// All active packs for available list
$all_packs = $db->fetchAll("SELECT id, name FROM packs WHERE is_active = 1 ORDER BY name");
$enrolled_pack_ids = array_values(array_unique(array_map(function ($p) {
    return isset($p['id']) ? (int)$p['id'] : (int)($p['pack_id'] ?? 0);
}, $packs)));

include 'includes/admin-header.php';
?>

<style>
    :root {
        --primary-color: <?php echo get_setting('primary_color', '#3b82f6'); ?>;
        --radius: 12px;
        --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    /* Profile Grid */
    .profile-grid { 
        display: grid; 
        grid-template-columns: 1.1fr 0.9fr; 
        gap: 2rem;
        animation: slideInUp 0.5s ease-out;
    }
    
    @media (max-width: 992px) { 
        .profile-grid { 
            grid-template-columns: 1fr; 
        } 
    }
    
    /* Enhanced Cards */
    .card {
        border-radius: var(--radius);
        border: 1px solid #e2e8f0;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
        overflow: hidden;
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
    
    .card-title {
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .card-body {
        padding: 1.5rem;
        background: white;
    }
    
    .card-footer {
        background: linear-gradient(to bottom, #ffffff, #f8fafc);
        border-top: 2px solid #e2e8f0;
        padding: 1rem 1.5rem;
    }
    
    /* User Avatar Enhancement */
    .user-avatar {
        background: linear-gradient(135deg, var(--primary-color), #8b5cf6) !important;
        color: white;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 16px;
        box-shadow: var(--shadow-md);
        transition: var(--transition);
        font-size: 1.5rem;
    }
    
    .user-avatar:hover {
        transform: scale(1.05) rotate(3deg);
        box-shadow: var(--shadow-lg);
    }
    
    /* Counter Pills */
    .counter-pill { 
        display: inline-flex; 
        align-items: center; 
        gap: 8px; 
        padding: 8px 16px; 
        border-radius: 20px; 
        font-weight: 600;
        font-size: 0.875rem;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
    }
    
    .counter-pill:hover {
        transform: scale(1.05);
    }
    
    .counter-good { 
        background: linear-gradient(135deg, #d1fae5, #a7f3d0);
        color: #065f46;
        border: 1px solid #6ee7b7;
    }
    
    .counter-warn { 
        background: linear-gradient(135deg, #fef3c7, #fde68a);
        color: #92400e;
        border: 1px solid #fcd34d;
    }
    
    .counter-bad { 
        background: linear-gradient(135deg, #fee2e2, #fecaca);
        color: #991b1b;
        border: 1px solid #fca5a5;
    }
    
    /* Pack Card Enhancement */
    .pack-card { 
        border: 2px solid #e2e8f0;
        border-radius: var(--radius);
        padding: 1.25rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: var(--transition);
        background: linear-gradient(to right, #ffffff, #f8fafc);
    }
    
    .pack-card:hover {
        border-color: var(--primary-color);
        box-shadow: var(--shadow-md);
        transform: translateX(4px);
    }
    
    /* Badge Enhancement */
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
    
    .bg-danger {
        background: linear-gradient(135deg, #ef4444, #dc2626) !important;
    }
    
    .bg-secondary {
        background: linear-gradient(135deg, #6b7280, #4b5563) !important;
    }
    
    /* Button Enhancements */
    .btn {
        transition: var(--transition);
        font-weight: 500;
        border-radius: 8px;
        padding: 0.5rem 1rem;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, var(--primary-color), #2563eb);
        border: none;
        box-shadow: var(--shadow-sm);
    }
    
    .btn-primary:hover {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-outline {
        border: 2px solid #e2e8f0;
        background: white;
        color: #475569;
        font-weight: 600;
    }
    
    .btn-outline:hover {
        background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
        border-color: #cbd5e1;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-outline-primary {
        border: 2px solid #3b82f6;
        color: #3b82f6;
        background: white;
    }
    
    .btn-outline-primary:hover {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-outline-danger {
        border: 2px solid #ef4444;
        color: #ef4444;
        background: white;
    }
    
    .btn-outline-danger:hover {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-success {
        background: linear-gradient(135deg, #10b981, #059669);
        border: none;
        box-shadow: var(--shadow-sm);
    }
    
    .btn-success:hover {
        background: linear-gradient(135deg, #059669, #047857);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-danger {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        border: none;
        box-shadow: var(--shadow-sm);
    }
    
    .btn-danger:hover {
        background: linear-gradient(135deg, #dc2626, #b91c1c);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    /* Form Control Enhancement */
    .form-control {
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.625rem 1rem;
        transition: var(--transition);
        background: white;
    }
    
    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        background: #fefefe;
    }
    
    /* Form Label */
    .form-label {
        font-weight: 600;
        color: #334155;
        font-size: 0.875rem;
        margin-bottom: 0.5rem;
    }
    
    /* Alert Enhancement */
    .alert {
        border-radius: 10px;
        border: none;
        box-shadow: var(--shadow-md);
        padding: 1rem 1.25rem;
        font-weight: 500;
        animation: slideInDown 0.3s ease-out;
    }
    
    .alert-success {
        background: linear-gradient(135deg, #d1fae5, #a7f3d0);
        color: #065f46;
    }
    
    .alert-danger {
        background: linear-gradient(135deg, #fee2e2, #fecaca);
        color: #991b1b;
    }
    
    /* Table Enhancement */
    .table {
        border-collapse: separate;
        border-spacing: 0;
    }
    
    .table thead tr th {
        background: #f8fafc;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        color: #64748b;
        border-bottom: 2px solid #e2e8f0;
        padding: 0.875rem;
    }
    
    .table tbody tr {
        transition: var(--transition);
        border-bottom: 1px solid #f1f5f9;
    }
    
    .table tbody tr:hover {
        background: linear-gradient(to right, #f8fafc, #ffffff);
        transform: translateX(2px);
    }
    
    .table tbody tr td {
        padding: 0.875rem;
    }
    
    /* Activity Item Enhancement */
    .activity-item {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 1rem;
        transition: var(--transition);
        background: linear-gradient(to right, #ffffff, #f8fafc);
    }
    
    .activity-item:hover {
        border-color: var(--primary-color);
        box-shadow: var(--shadow-md);
        transform: translateX(4px);
    }
    
    /* Animations */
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
    
    @keyframes fadeIn {
        from { 
            opacity: 0; 
            transform: translateY(-10px); 
        }
        to { 
            opacity: 1; 
            transform: translateY(0); 
        }
    }
    
    /* Text Styling */
    .text-2xl {
        font-size: 1.75rem;
        font-weight: 700;
        color: #1e293b;
    }
    
    .text-muted {
        color: #64748b !important;
    }
    
    .text-sm {
        font-size: 0.875rem;
    }
    
    .fw-semibold {
        font-weight: 600;
    }
    
    .fw-bold {
        font-weight: 700;
    }
    
    /* Empty State */
    .text-center svg {
        opacity: 0.4;
        transition: var(--transition);
    }
    
    .text-center:hover svg {
        opacity: 0.6;
        transform: scale(1.05);
    }
    
    /* Available Pack Item Enhancement */
    .available-pack-item {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 1rem;
        transition: var(--transition);
        background: linear-gradient(to right, #ffffff, #f8fafc);
    }
    
    .available-pack-item:hover {
        border-color: var(--primary-color);
        box-shadow: var(--shadow-sm);
    }
    
    .available-pack-item .fw-semibold {
        cursor: pointer;
        user-select: none;
    }
    
    .available-pack-item .fw-semibold svg {
        transition: transform 0.3s ease;
        display: inline-block;
        margin-right: 0.5rem;
        vertical-align: middle;
    }
    
    .pack-code-item {
        transition: all 0.2s ease;
    }
    
    .pack-code-item:hover {
        background: #f1f5f9 !important;
        border-color: #cbd5e1 !important;
        transform: translateX(4px);
    }
    
    .pack-codes-container {
        animation: slideDown 0.3s ease-out;
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .available-pack-form {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 1rem;
        transition: var(--transition);
        background: linear-gradient(to right, #ffffff, #f8fafc);
    }
    
    .available-pack-form:hover {
        border-color: var(--primary-color);
        box-shadow: var(--shadow-md);
        transform: translateX(4px);
    }
    
    /* Extend Form Animation */
    .extend-form {
        animation: slideInDown 0.3s ease-out;
        transform-origin: top;
    }
    
    .extend-form.d-none {
        display: none !important;
    }
    
    .extend-form:not(.d-none) {
        display: block !important;
    }
</style>

<div class="card mb-6" style="animation: slideInUp 0.3s ease-out;">
    <div class="card-header">
        <div class="d-flex align-items-center gap-2">
            <div style="background: linear-gradient(135deg, #3b82f6, #8b5cf6); border-radius: 8px; padding: 0.5rem; color: white;">
                <?php echo icon('user', 'sm'); ?>
            </div>
            <h3 class="card-title mb-0">Student Profile</h3>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade-in"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade-in"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <div class="d-flex align-items-center gap-4">
            <div class="user-avatar" style="width:60px;height:60px;">
                <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
            </div>
            <div>
                <div class="text-2xl font-bold"><?php echo htmlspecialchars($student['full_name']); ?></div>
                <div class="text-muted">@<?php echo htmlspecialchars($student['username']); ?> · <?php echo htmlspecialchars($student['email']); ?><?php if (!empty($student['phone'])): ?> · <?php echo htmlspecialchars($student['phone']); ?><?php endif; ?></div>
                <div class="mt-2">
                    <?php 
                    $student_status = $student['status'] ?? 'active';
                    ?>
                    <span class="badge <?php echo $student_status === 'active' ? 'bg-success' : ($student_status==='suspended'?'bg-danger':'bg-secondary'); ?>"><?php echo ucfirst($student_status); ?></span>
                    <?php if (!empty($student['level_name'])): ?>
                        <span class="badge bg-info ms-2" style="background: linear-gradient(135deg, #06b6d4, #0891b2) !important;">
                            <?php echo icon('academic-cap', 'xs'); ?> <?php echo htmlspecialchars($student['level_name']); ?>
                        </span>
                    <?php endif; ?>
                    <span class="text-muted ms-3">Member since <?php echo date('M j, Y', strtotime($student['created_at'])); ?></span>
                    <?php if (!empty($student['last_login_at'])): ?>
                        <span class="text-muted ms-3">Last login <?php echo format_local_datetime($student['last_login_at']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="ms-auto d-flex gap-2">
                <form method="POST">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="status" value="<?php echo $student_status==='suspended'?'active':'suspended'; ?>">
                    <button class="btn btn-<?php echo $student_status==='suspended'?'success':'danger'; ?> btn-sm" type="submit"><?php echo $student_status==='suspended'?'Unsuspend':'Suspend'; ?></button>
                </form>
                <a class="btn btn-outline btn-sm" href="students.php" title="Edit in list"><?php echo icon('pencil', 'sm'); ?> Edit</a>
                <form method="POST" onsubmit="return confirm('Delete this student? This cannot be undone.');">
                    <input type="hidden" name="action" value="delete_student">
                    <button class="btn btn-danger btn-sm" type="submit"><?php echo icon('trash', 'sm'); ?> Delete</button>
                </form>
            </div>
        </div>
    </div>
    <div class="card-footer">
        <button onclick="window.history.back()" class="btn btn-outline"><?php echo icon('arrow-left', 'sm'); ?> Back</button>
    </div>
    
</div>

<div class="profile-grid">
    <div>
        <div class="card mb-6" style="animation: slideInUp 0.4s ease-out;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #10b981, #059669); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('package', 'sm'); ?>
                    </div>
                    <h4 class="card-title mb-0">Enrolled Packs</h4>
                    <span class="badge bg-secondary ms-auto"><?php echo count($packs); ?></span>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($packs)): ?>
                    <div class="text-center text-muted py-6">
                        <?php echo icon('package', 'xl'); ?>
                        <div>No packs enrolled</div>
                    </div>
                <?php else: ?>
                    <div class="d-grid" style="gap:12px;">
                        <?php foreach ($packs as $pack): ?>
                            <?php 
                                $activatedAt = $pack['used_at'] ?? $pack['activated_at'] ?? null;
                                $remaining = compute_pack_expiry_info(
                                    $activatedAt,
                                    $pack['expires_at'] ?? null,
                                    $pack['duration_days'] ?? null,
                                    $pack['duration_months'] ?? null
                                );
                                $daysLeftLabel = $remaining['label'];
                                $pillClass = $remaining['status'] === 'good' ? 'counter-good' : ($remaining['status']==='warn' ? 'counter-warn' : 'counter-bad');
                            ?>
                            <div class="pack-card" id="pack-<?php echo (int)$pack['source_id']; ?>-<?php echo htmlspecialchars($pack['source_type']); ?>">
                                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                                <div class="flex-grow-1">
                                        <div class="fw-bold" style="font-size: 1.1rem; color: #1e293b;"><?php echo htmlspecialchars($pack['name']); ?></div>
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            <span class="counter-pill <?php echo $pillClass; ?>"><?php echo $daysLeftLabel; ?></span>
                                        <?php if (($pack['source_type'] ?? '') === 'code' && !empty($pack['code'])): ?>
                                                <span class="badge" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); padding: 0.4rem 0.8rem; border-radius: 6px;">
                                                    <?php echo icon('key', 'xs'); ?> <?php echo htmlspecialchars($pack['code']); ?>
                                                </span>
                                        <?php else: ?>
                                                <span class="badge" style="background: linear-gradient(135deg, #6b7280, #4b5563); padding: 0.4rem 0.8rem; border-radius: 6px;">
                                                    <?php echo icon('user', 'xs'); ?> Manual
                                                </span>
                                        <?php endif; ?>
                                    </div>
                                        <div class="mt-2 text-muted text-sm">
                                    <?php if (!empty($activatedAt)): ?>
                                                <span><?php echo icon('calendar', 'xs'); ?> Activated: <?php echo date('M j, Y', strtotime($activatedAt)); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($pack['expires_at'])): ?>
                                                <span class="ms-3"><?php echo icon('clock', 'xs'); ?> Expires: <?php echo date('M j, Y', strtotime($pack['expires_at'])); ?></span>
                                    <?php endif; ?>
                                </div>
                                    </div>
                                    <div class="d-flex flex-column gap-2">
                                        <button type="button" class="btn btn-outline-primary btn-sm"
                                                onclick="toggleExtendForm(<?php echo (int)$pack['source_id']; ?>, '<?php echo htmlspecialchars($pack['source_type']); ?>')">
                                            <?php echo icon('clock', 'sm'); ?> Extend
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm"
                                                onclick="removePackAccess(<?php echo (int)$pack['source_id']; ?>, '<?php echo htmlspecialchars($pack['source_type']); ?>')">
                                            <?php echo icon('trash', 'sm'); ?> Remove
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Extend Form (Hidden by default) -->
                                <div class="extend-form mt-3 d-none" id="extend-form-<?php echo (int)$pack['source_id']; ?>-<?php echo htmlspecialchars($pack['source_type']); ?>">
                                    <form method="POST" class="d-flex align-items-end gap-2 flex-wrap" style="padding: 1rem; background: linear-gradient(135deg, #eff6ff, #dbeafe); border-radius: 8px; border: 2px solid #3b82f6;">
                                        <input type="hidden" name="action" value="adjust_pack_expiry">
                                        <input type="hidden" name="record_id" value="<?php echo (int)$pack['source_id']; ?>">
                                        <input type="hidden" name="source_type" value="<?php echo htmlspecialchars($pack['source_type']); ?>">
                                        <div class="flex-grow-1">
                                            <label class="form-label fw-semibold mb-1" style="font-size: 0.875rem;">Extend by (days):</label>
                                            <input type="number" name="new_expiry_days" class="form-control" value="30" min="1" max="3650" required style="max-width: 150px;">
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <?php echo icon('check', 'sm'); ?> Apply
                                            </button>
                                            <button type="button" class="btn btn-outline btn-sm" 
                                                    onclick="toggleExtendForm(<?php echo (int)$pack['source_id']; ?>, '<?php echo htmlspecialchars($pack['source_type']); ?>')">
                                                Cancel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card" style="animation: slideInUp 0.5s ease-out;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('chart-bar', 'sm'); ?>
                    </div>
                    <h4 class="card-title mb-0">Recent Progress</h4>
                </div>
            </div>
            <div class="card-body">
                <?php 
                    try {
                        // Use LEFT JOIN to show progress even if course or pack is deleted
                        $progress = $db->fetchAll("
                            SELECT sp.*, 
                                   COALESCE(c.title, 'Unknown Course') as course_title, 
                                   COALESCE(p.name, 'Unknown Pack') as pack_name,
                                   c.id as course_exists,
                                   p.id as pack_exists
                            FROM student_progress sp 
                            LEFT JOIN courses c ON sp.course_id = c.id 
                            LEFT JOIN packs p ON sp.pack_id = p.id 
                            WHERE sp.student_id = ? 
                            ORDER BY sp.updated_at DESC 
                            LIMIT 20
                        ", [$student_id]);
                    } catch (Exception $e) {
                        // Table might not exist or query error
                        $progress = [];
                        error_log("Failed to fetch progress: " . $e->getMessage());
                    }
                ?>
                <?php if (empty($progress)): ?>
                    <div class="text-muted">No progress yet.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Course</th><th>Pack</th><th>Status</th><th>Progress</th><th>Updated</th></tr></thead>
                            <tbody>
                                <?php foreach ($progress as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['course_title']); ?></td>
                                        <td><?php echo htmlspecialchars($row['pack_name']); ?></td>
                                        <td><?php echo htmlspecialchars(ucfirst(str_replace('_',' ', $row['status']))); ?></td>
                                        <td><?php echo (int)$row['progress_percentage']; ?>%</td>
                                        <td><?php echo date('M j, Y', strtotime($row['updated_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-6" style="animation: slideInUp 0.6s ease-out;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('plus', 'sm'); ?>
                    </div>
                    <h4 class="card-title mb-0">Available Packs</h4>
                </div>
            </div>
            <div class="card-body">
                <?php 
                    $available = array_filter($all_packs, function($p) use ($enrolled_pack_ids){ return !in_array((int)$p['id'], $enrolled_pack_ids, true); });
                ?>
                <?php if (empty($available)): ?>
                    <div class="text-muted">No available packs to enroll.</div>
                <?php else: ?>
                    <div class="d-grid" style="gap:12px;">
                        <?php foreach ($available as $ap): ?>
                            <div class="available-pack-item" data-pack-id="<?php echo (int)$ap['id']; ?>" data-pack-name="<?php echo htmlspecialchars($ap['name']); ?>">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="fw-semibold" style="color: #1e293b; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;" onclick="togglePackCodes(<?php echo (int)$ap['id']; ?>)">
                                            <span class="pack-chevron" style="display: inline-block; transition: transform 0.3s ease;">▶</span>
                                            <?php echo htmlspecialchars($ap['name']); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="pack-codes-container" id="pack-codes-<?php echo (int)$ap['id']; ?>" style="display: none; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e2e8f0;">
                                    <div class="pack-codes-loading" style="text-align: center; padding: 1rem; color: #64748b;">
                                        <div class="spinner-border spinner-border-sm" role="status" style="color: #f59e0b;">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <span style="margin-left: 0.5rem;">Loading codes...</span>
                                    </div>
                                    <div class="pack-codes-content" style="display: none;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="card mb-6" style="animation: slideInUp 0.4s ease-out;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #06b6d4, #0891b2); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('key', 'sm'); ?>
                    </div>
                    <h4 class="card-title mb-0">Apply Pack Code</h4>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" class="d-grid gap-3">
                    <input type="hidden" name="action" value="apply_pack_code">
                    <div>
                        <label class="form-label" for="admin_pack_code">Pack Code</label>
                        <input type="text" id="admin_pack_code" name="pack_code" class="form-control text-uppercase" placeholder="e.g. MATH001" required>
                        <small class="text-muted">Apply an existing code directly to this student.</small>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <button class="btn btn-primary" type="submit">
                            <?php echo icon('key', 'sm'); ?> Apply Code
                        </button>
                        <span class="text-muted text-sm">Honors level restrictions automatically.</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="card" style="animation: slideInUp 0.5s ease-out;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #ec4899, #db2777); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('clock', 'sm'); ?>
                    </div>
                    <h4 class="card-title mb-0">Recent Activity</h4>
                    <?php if ($total_activities_count > 0): ?><span class="badge bg-secondary ms-auto"><?php echo $total_activities_count; ?></span><?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($all_activities)): ?>
                    <div class="text-muted">No recent activity.</div>
                <?php else: ?>
                    <div class="d-grid" style="gap:12px;" id="activitiesList">
                        <?php foreach ($activities as $index => $activity): ?>
                            <?php 
                                // Handle both table schemas
                                $action_type = $activity['action_type'] ?? $activity['action'] ?? 'Unknown';
                                $action_details = $activity['action_details'] ?? $activity['details'] ?? null;
                                $created_at = $activity['created_at'] ?? null;
                            ?>
                            <div class="activity-item <?php echo $index >= 5 ? 'd-none' : ''; ?>" style="border:1px solid var(--gray-200); border-radius:8px; padding:12px;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold"><?php echo htmlspecialchars(ucfirst(str_replace('_',' ', $action_type))); ?></div>
                                        <?php if ($action_details): ?>
                                            <div class="text-muted text-sm mt-1"><?php echo htmlspecialchars($action_details); ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($created_at): ?>
                                        <div class="text-muted text-sm ms-3"><?php echo date('M j, Y g:i A', strtotime($created_at)); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if ($has_more_activities): ?>
                            <?php foreach (array_slice($all_activities, 5) as $activity): ?>
                                <?php 
                                    // Handle both table schemas
                                    $action_type = $activity['action_type'] ?? $activity['action'] ?? 'Unknown';
                                    $action_details = $activity['action_details'] ?? $activity['details'] ?? null;
                                    $created_at = $activity['created_at'] ?? null;
                                ?>
                                <div class="activity-item d-none" style="border:1px solid var(--gray-200); border-radius:8px; padding:12px;">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars(ucfirst(str_replace('_',' ', $action_type))); ?></div>
                                            <?php if ($action_details): ?>
                                                <div class="text-muted text-sm mt-1"><?php echo htmlspecialchars($action_details); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($created_at): ?>
                                            <div class="text-muted text-sm ms-3"><?php echo date('M j, Y g:i A', strtotime($created_at)); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($has_more_activities): ?>
                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-outline btn-sm" id="showMoreActivitiesBtn" onclick="toggleActivities()">
                                <?php echo icon('chevron-down', 'sm'); ?> Show More (<?php echo count($all_activities) - 5; ?> more)
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function toggleExtendForm(recordId, sourceType) {
    var formId = 'extend-form-' + recordId + '-' + sourceType;
    var form = document.getElementById(formId);
    if (!form) return;
    
    // Hide all other extend forms
    document.querySelectorAll('.extend-form').forEach(function(f) {
        if (f.id !== formId) {
            f.classList.add('d-none');
        }
    });
    
    // Toggle current form
    form.classList.toggle('d-none');
    
    // Focus on input if showing
    if (!form.classList.contains('d-none')) {
        var input = form.querySelector('input[name="new_expiry_days"]');
        if (input) {
            setTimeout(function() { input.focus(); input.select(); }, 100);
        }
    }
}

function removePackAccess(recordId, sourceType) {
    if (!confirm('Remove access to this pack for the student?')) {
        return;
    }
    var f = document.createElement('form');
    f.method = 'POST';
    f.innerHTML = '<input type="hidden" name="action" value="remove_pack_access">' +
                  '<input type="hidden" name="record_id" value="' + String(recordId) + '">' +
                  '<input type="hidden" name="source_type" value="' + sourceType + '">';
    document.body.appendChild(f);
    f.submit();
}

// Toggle showing more/less activities
var activitiesExpanded = false;
function toggleActivities() {
    var hiddenItems = document.querySelectorAll('#activitiesList .activity-item.d-none');
    var btn = document.getElementById('showMoreActivitiesBtn');
    
    if (!activitiesExpanded) {
        // Show all hidden activities
        hiddenItems.forEach(function(item) {
            item.classList.remove('d-none');
            item.style.animation = 'fadeIn 0.3s ease-in';
        });
        btn.innerHTML = '<?php echo icon('chevron-up', 'sm'); ?> Show Less';
        activitiesExpanded = true;
    } else {
        // Hide activities beyond first 5
        hiddenItems.forEach(function(item) {
            item.classList.add('d-none');
        });
        btn.innerHTML = '<?php echo icon('chevron-down', 'sm'); ?> Show More (' + hiddenItems.length + ' more)';
        activitiesExpanded = false;
    }
}

// Pack codes management
var loadedPackCodes = {};
var expandedPacks = {};

function togglePackCodes(packId) {
    var container = document.getElementById('pack-codes-' + packId);
    var packItem = container.closest('.available-pack-item');
    var packName = packItem.getAttribute('data-pack-name');
    var chevron = packItem.querySelector('.pack-chevron');
    
    if (expandedPacks[packId]) {
        // Collapse
        container.style.display = 'none';
        expandedPacks[packId] = false;
        if (chevron) {
            chevron.style.transform = 'rotate(0deg)';
        }
    } else {
        // Expand
        container.style.display = 'block';
        expandedPacks[packId] = true;
        if (chevron) {
            chevron.style.transform = 'rotate(90deg)';
        }
        
        // Load codes if not already loaded
        if (!loadedPackCodes[packId]) {
            loadPackCodes(packId, packName);
        }
    }
}

function loadPackCodes(packId, packName) {
    var container = document.getElementById('pack-codes-' + packId);
    var loadingDiv = container.querySelector('.pack-codes-loading');
    var contentDiv = container.querySelector('.pack-codes-content');
    var studentId = <?php echo $student_id; ?>;
    
    loadingDiv.style.display = 'block';
    contentDiv.style.display = 'none';
    contentDiv.innerHTML = '';
    
    fetch('api/get-pack-codes.php?pack_id=' + packId + '&student_id=' + studentId)
        .then(response => response.json())
        .then(data => {
            loadingDiv.style.display = 'none';
            contentDiv.style.display = 'block';
            
            if (!data.success) {
                contentDiv.innerHTML = '<div class="alert alert-danger">' + (data.message || 'Failed to load codes') + '</div>';
                return;
            }
            
            if (data.codes.length === 0) {
                contentDiv.innerHTML = '<div class="text-muted" style="padding: 1rem; text-align: center;">No available codes for this pack. Generate codes in <a href="generate-codes.php?pack_id=' + packId + '">Generate Codes</a>.</div>';
                return;
            }
            
            var html = '<div style="margin-bottom: 0.75rem;"><strong style="color: #475569;">Available Codes (' + data.count + '):</strong></div>';
            html += '<div class="d-grid" style="gap: 0.75rem;">';
            
            data.codes.forEach(function(code) {
                html += '<div class="pack-code-item" style="display: flex; align-items: center; justify-content: space-between; padding: 0.875rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; transition: all 0.2s ease;">';
                html += '<div style="flex: 1;">';
                html += '<div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">';
                html += '<span style="font-family: monospace; font-weight: 700; font-size: 0.95rem; color: #1e293b; letter-spacing: 0.5px;">' + code.code + '</span>';
                html += '</div>';
                html += '<div style="display: flex; gap: 1rem; font-size: 0.8rem; color: #64748b;">';
                html += '<span>Created: ' + code.created_at_formatted + '</span>';
                html += '<span>Expires: ' + code.expires_at_formatted + '</span>';
                if (code.created_by_name) {
                    html += '<span>By: ' + code.created_by_name + '</span>';
                }
                html += '</div>';
                html += '</div>';
                html += '<form method="POST" style="margin: 0;" onsubmit="return confirm(\'Assign code ' + code.code + ' to this student?\');">';
                html += '<input type="hidden" name="action" value="apply_pack_code">';
                html += '<input type="hidden" name="pack_code" value="' + code.code + '">';
                html += '<button type="submit" class="btn btn-primary btn-sm" style="white-space: nowrap;"><span style="margin-right: 0.25rem;">+</span> Add</button>';
                html += '</form>';
                html += '</div>';
            });
            
            html += '</div>';
            contentDiv.innerHTML = html;
            loadedPackCodes[packId] = true;
        })
        .catch(error => {
            loadingDiv.style.display = 'none';
            contentDiv.style.display = 'block';
            contentDiv.innerHTML = '<div class="alert alert-danger">Error loading codes: ' + error.message + '</div>';
        });
}
</script>

<?php include 'includes/admin-footer.php'; ?>
<?php // EOF ?>


