<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/user_management_functions.php';

$page_title = 'Manager Management';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle manager creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_manager') {
    $username = sanitize_input($_POST['username']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $full_name = sanitize_input($_POST['full_name']);
    $phone = sanitize_input($_POST['phone']);
    $permissions = $_POST['permissions'] ?? [];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        $error_message = 'Please fill in all required fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Invalid email format';
    } else {
        // Check if username or email exists
        $existing = $db->fetchOne("SELECT id FROM users WHERE username = ? OR email = ?", [$username, $email]);
        if ($existing) {
            $error_message = 'Username or email already exists';
        } else {
            try {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $status = $is_active ? 'active' : 'pending';
                
                // Check if created_by column exists
                $columns = $db->fetchAll("SHOW COLUMNS FROM users LIKE 'created_by'");
                $has_created_by = !empty($columns);
                
                if ($has_created_by) {
                    $db->query("INSERT INTO users (username, email, password, full_name, role, phone, is_active, status, created_by) VALUES (?, ?, ?, ?, 'manager', ?, ?, ?, ?)", 
                               [$username, $email, $hashed_password, $full_name, $phone, $is_active, $status, $user_id]);
                } else {
                    $db->query("INSERT INTO users (username, email, password, full_name, role, phone, is_active, status) VALUES (?, ?, ?, ?, 'manager', ?, ?, ?)", 
                               [$username, $email, $hashed_password, $full_name, $phone, $is_active, $status]);
                }
                
                $new_manager_id = $db->lastInsertId();
                
                // Grant permissions
                foreach ($permissions as $permission) {
                    grant_manager_permission($new_manager_id, $permission, $user_id);
                }
                
                log_user_activity($user_id, 'create_manager', "Created manager account: {$username}");
                
                header('Location: managers.php?message=manager_created');
                exit;
            } catch (Exception $e) {
                $error_message = 'Failed to create manager';
                error_log("Manager creation error: " . $e->getMessage());
            }
        }
    }
}

// Handle manager update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_manager') {
    $manager_id = (int)$_POST['manager_id'];
    $username = sanitize_input($_POST['username']);
    $email = sanitize_input($_POST['email']);
    $full_name = sanitize_input($_POST['full_name']);
    $phone = sanitize_input($_POST['phone']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $status = sanitize_input($_POST['status']);
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($email) || empty($full_name)) {
        $error_message = 'Please fill in all required fields';
    } else {
        try {
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $db->query("UPDATE users SET username = ?, email = ?, password = ?, full_name = ?, phone = ?, is_active = ?, status = ? WHERE id = ? AND role = 'manager'", 
                           [$username, $email, $hashed_password, $full_name, $phone, $is_active, $status, $manager_id]);
            } else {
                $db->query("UPDATE users SET username = ?, email = ?, full_name = ?, phone = ?, is_active = ?, status = ? WHERE id = ? AND role = 'manager'", 
                           [$username, $email, $full_name, $phone, $is_active, $status, $manager_id]);
            }
            
            log_user_activity($user_id, 'update_manager', "Updated manager account: {$username}");
            header('Location: managers.php?message=manager_updated');
            exit;
        } catch (Exception $e) {
            $error_message = 'Failed to update manager';
            error_log("Manager update error: " . $e->getMessage());
        }
    }
}

// Handle permission management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'manage_permissions') {
    $manager_id = (int)$_POST['manager_id'];
    $permissions = $_POST['permissions'] ?? [];
    
    if ($manager_id > 0) {
        try {
            // Get current permissions
            $current_permissions = get_manager_permissions($manager_id);
            $current_permission_types = array_column($current_permissions, 'permission_type');
            
            // Remove permissions that are no longer selected
            foreach ($current_permission_types as $permission_type) {
                if (!in_array($permission_type, $permissions)) {
                    revoke_manager_permission($manager_id, $permission_type, $user_id);
                }
            }
            
            // Add new permissions
            foreach ($permissions as $permission_type) {
                if (!in_array($permission_type, $current_permission_types)) {
                    grant_manager_permission($manager_id, $permission_type, $user_id);
                }
            }
            
            $success_message = 'Permissions updated successfully';
        } catch (Exception $e) {
            $error_message = 'Failed to update permissions';
            error_log("Permission update error: " . $e->getMessage());
        }
    } else {
        $error_message = 'Invalid manager ID';
    }
}

// Handle manager approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'approve_manager') {
    $manager_id = (int)$_POST['manager_id'];
    
    if ($manager_id > 0) {
        try {
            $db->query("UPDATE users SET status = 'active', approved_by = ? WHERE id = ? AND role = 'manager'", 
                       [$user_id, $manager_id]);
            
            log_user_activity($user_id, 'approve_manager', "Approved manager account: {$manager_id}");
            $success_message = 'Manager approved successfully';
        } catch (Exception $e) {
            $error_message = 'Failed to approve manager';
            error_log("Manager approval error: " . $e->getMessage());
        }
    } else {
        $error_message = 'Invalid manager ID';
    }
}

// Get filters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Get all managers with their permissions
try {
    $where_clauses = ["u.role = 'manager'"];
    $params = [];
    
    if ($status_filter && in_array($status_filter, ['active', 'inactive', 'suspended', 'pending'])) {
        $where_clauses[] = "u.status = ?";
        $params[] = $status_filter;
    }
    
    if ($search) {
        $where_clauses[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
        $search_param = "%{$search}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
    
    $managers = $db->fetchAll("
        SELECT u.*, 
               COUNT(DISTINCT mp.id) as permission_count,
               COUNT(DISTINCT u2.id) as created_accounts
        FROM users u
        LEFT JOIN manager_permissions mp ON u.id = mp.manager_id
        LEFT JOIN users u2 ON u2.created_by = u.id
        {$where_sql}
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ", $params);
    
    // Get permissions for each manager
    foreach ($managers as &$manager) {
        $manager['permissions'] = get_manager_permissions($manager['id']);
    }
    
} catch (Exception $e) {
    $managers = [];
    error_log("Failed to fetch managers: " . $e->getMessage());
}

// Get statistics
$stats = get_user_statistics('manager');
$pending_count = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'manager' AND status = 'pending'")['count'] ?? 0;

// Handle messages
if (isset($_GET['message'])) {
    $messages = [
        'manager_created' => 'Manager created successfully!',
        'manager_updated' => 'Manager updated successfully!',
        'permissions_updated' => 'Permissions updated successfully!',
        'manager_approved' => 'Manager approved successfully!'
    ];
    if (isset($messages[$_GET['message']])) {
        $success_message = $messages[$_GET['message']];
    }
}

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Manager Management</h1>
        <p class="text-muted">Manage manager accounts, permissions, and approvals</p>
    </div>
    <div class="d-flex gap-3">
        <button class="btn btn-primary btn-lg" onclick="openModal('createManagerModal')">
            <?php echo icon('plus', 'md'); ?>
            Add Manager
        </button>
    </div>
</div>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade-in">
        <?php echo $error_message; ?>
        <button type="button" class="alert-close">×</button>
    </div>
<?php endif; ?>

<?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade-in">
        <?php echo $success_message; ?>
        <button type="button" class="alert-close">×</button>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-8">
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.1s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total'] ?? 0); ?></div>
                    <div class="kpi-label">Total Managers</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('user-group','xs'); ?> All Managers</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('user-group', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.2s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['active'] ?? 0); ?></div>
                    <div class="kpi-label">Active Managers</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('check-circle','xs'); ?> Currently Active</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('check-circle', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.3s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($pending_count ?? 0); ?></div>
                    <div class="kpi-label">Pending Approval</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('clock','xs'); ?> Awaiting Review</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('clock', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.4s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format(array_sum(array_column($managers ?? [], 'created_accounts')) ?? 0); ?></div>
                    <div class="kpi-label">Accounts Created</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('user-plus','xs'); ?> Total Created</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('user-plus', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pending Approvals Section -->
<?php if ($pending_count > 0): ?>
<div class="card mb-6" style="border-left: 4px solid #f59e0b;">
    <div class="card-header">
        <h4 class="card-title text-warning">
            <?php echo icon('exclamation-triangle', 'md'); ?>
            Pending Approvals (<?php echo $pending_count; ?>)
        </h4>
    </div>
    <div class="card-body">
        <div class="row">
            <?php foreach (array_slice(array_filter($managers, fn($m) => $m['status'] === 'pending'), 0, 3) as $manager): ?>
                <div class="col-md-4">
                    <div class="d-flex justify-content-between align-items-center p-3 border rounded">
                        <div>
                            <h6 class="mb-1"><?php echo htmlspecialchars($manager['full_name']); ?></h6>
                            <small class="text-muted"><?php echo htmlspecialchars($manager['email']); ?></small>
                        </div>
                        <button class="btn btn-sm btn-warning" onclick="approveManager(<?php echo $manager['id']; ?>)">
                            <?php echo icon('check', 'sm'); ?> Approve
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($pending_count > 3): ?>
            <div class="text-center mt-3">
                <a href="?status=pending" class="btn btn-outline">View All Pending</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-6">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="search" class="form-label">Search</label>
                <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, or username">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-control" id="status" name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    <option value="suspended" <?php echo $status_filter === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="managers.php" class="btn btn-outline">Clear</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Managers Table -->
<div class="table-container">
    <div class="table-header">
        <h3 class="table-title">Managers (<?php echo count($managers); ?>)</h3>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Manager</th>
                    <th>Contact</th>
                    <th>Permissions</th>
                    <th>Created Accounts</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($managers as $manager): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="user-avatar-small">
                                    <?php echo strtoupper(substr($manager['full_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <div class="font-medium"><?php echo htmlspecialchars($manager['full_name']); ?></div>
                                    <div class="text-muted text-sm">@<?php echo htmlspecialchars($manager['username']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div><?php echo htmlspecialchars($manager['email']); ?></div>
                            <?php if ($manager['phone']): ?>
                                <div class="text-muted text-sm"><?php echo htmlspecialchars($manager['phone']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <?php if (empty($manager['permissions'])): ?>
                                    <span class="badge badge-gray">No permissions</span>
                                <?php else: ?>
                                    <?php foreach ($manager['permissions'] as $permission): ?>
                                        <?php
                                        $permission_labels = [
                                            'manage_packs' => 'Packs',
                                            'manage_users' => 'Users',
                                            'manage_content' => 'Content',
                                            'manage_lives' => 'Lives',
                                            'view_reports' => 'Reports'
                                        ];
                                        $label = $permission_labels[$permission['permission_type']] ?? $permission['permission_type'];
                                        ?>
                                        <span class="badge badge-primary"><?php echo $label; ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-info"><?php echo $manager['created_accounts']; ?></span>
                        </td>
                        <td>
                            <?php
                            $status_classes = [
                                'active' => 'badge-success',
                                'inactive' => 'badge-gray',
                                'suspended' => 'badge-danger',
                                'pending' => 'badge-warning'
                            ];
                            $status_class = $status_classes[$manager['status']] ?? 'badge-gray';
                            ?>
                            <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($manager['status']); ?></span>
                        </td>
                        <td>
                            <?php if ($manager['last_login_at']): ?>
                                <div><?php echo format_local_datetime($manager['last_login_at'], 'M j, Y'); ?></div>
                                <div class="text-muted text-sm"><?php echo format_local_datetime($manager['last_login_at'], 'g:i A'); ?></div>
                            <?php else: ?>
                                <span class="text-muted">Never</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-outline" onclick="viewManager(<?php echo $manager['id']; ?>)" title="View Details">
                                    <?php echo icon('eye', 'sm'); ?>
                                </button>
                                <button class="btn btn-sm btn-outline" onclick="editManager(<?php echo $manager['id']; ?>)" title="Edit">
                                    <?php echo icon('pencil', 'sm'); ?>
                                </button>
                                <button class="btn btn-sm btn-outline" onclick="managePermissions(<?php echo $manager['id']; ?>)" title="Manage Permissions">
                                    <?php echo icon('key', 'sm'); ?>
                                </button>
                                <?php if ($manager['status'] === 'pending'): ?>
                                    <button class="btn btn-sm btn-warning" onclick="approveManager(<?php echo $manager['id']; ?>)" title="Approve">
                                        <?php echo icon('check', 'sm'); ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Manager Modal -->
<div class="modal" id="createManagerModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Add New Manager</h3>
            <button class="modal-close" onclick="closeModal('createManagerModal')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create_manager">
            <div class="modal-body">
                <div class="form-group">
                    <label for="create_username" class="form-label required">Username</label>
                    <input type="text" id="create_username" name="username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="create_email" class="form-label required">Email</label>
                    <input type="email" id="create_email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="create_password" class="form-label required">Password</label>
                    <input type="password" id="create_password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="create_full_name" class="form-label required">Full Name</label>
                    <input type="text" id="create_full_name" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="create_phone" class="form-label">Phone</label>
                    <input type="text" id="create_phone" name="phone" class="form-control">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Permissions</label>
                    <div class="permission-grid">
                        <div class="form-check">
                            <input type="checkbox" id="perm_packs" name="permissions[]" value="manage_packs" class="form-check-input">
                            <label for="perm_packs" class="form-check-label">Manage Packs</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" id="perm_users" name="permissions[]" value="manage_users" class="form-check-input">
                            <label for="perm_users" class="form-check-label">Manage Users</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" id="perm_content" name="permissions[]" value="manage_content" class="form-check-input">
                            <label for="perm_content" class="form-check-label">Manage Content</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" id="perm_lives" name="permissions[]" value="manage_lives" class="form-check-input">
                            <label for="perm_lives" class="form-check-label">Manage Lives</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" id="perm_reports" name="permissions[]" value="view_reports" class="form-check-input">
                            <label for="perm_reports" class="form-check-label">View Reports</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" id="create_is_active" name="is_active" class="form-check-input" checked>
                    <label for="create_is_active" class="form-check-label">Active Account (skip approval)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createManagerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Manager</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Manager Modal -->
<div class="modal" id="editManagerModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Edit Manager</h3>
            <button class="modal-close" onclick="closeModal('editManagerModal')">×</button>
        </div>
        <form method="POST" id="editManagerForm">
            <input type="hidden" name="action" value="update_manager">
            <input type="hidden" name="manager_id" id="edit_manager_id">
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_username" class="form-label required">Username</label>
                    <input type="text" id="edit_username" name="username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_email" class="form-label required">Email</label>
                    <input type="email" id="edit_email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_password" class="form-label">New Password (leave blank to keep current)</label>
                    <input type="password" id="edit_password" name="password" class="form-control">
                </div>
                <div class="form-group">
                    <label for="edit_full_name" class="form-label required">Full Name</label>
                    <input type="text" id="edit_full_name" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_phone" class="form-label">Phone</label>
                    <input type="text" id="edit_phone" name="phone" class="form-control">
                </div>
                <div class="form-group">
                    <label for="edit_status" class="form-label">Status</label>
                    <select id="edit_status" name="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
                <div class="form-check">
                    <input type="checkbox" id="edit_is_active" name="is_active" class="form-check-input">
                    <label for="edit_is_active" class="form-check-label">Active Account</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editManagerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Manager</button>
            </div>
        </form>
    </div>
</div>

<!-- Manage Permissions Modal -->
<div class="modal" id="managePermissionsModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Manage Permissions</h3>
            <button class="modal-close" onclick="closeModal('managePermissionsModal')">×</button>
        </div>
        <form method="POST" id="managePermissionsForm">
            <input type="hidden" name="action" value="manage_permissions">
            <input type="hidden" name="manager_id" id="perm_manager_id">
            <div class="modal-body">
                <div class="permission-grid">
                    <div class="form-check">
                        <input type="checkbox" id="perm_edit_packs" name="permissions[]" value="manage_packs" class="form-check-input">
                        <label for="perm_edit_packs" class="form-check-label">
                            <strong>Manage Packs</strong><br>
                            <small class="text-muted">Create, edit, and generate codes for learning packs</small>
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="perm_edit_users" name="permissions[]" value="manage_users" class="form-check-input">
                        <label for="perm_edit_users" class="form-check-label">
                            <strong>Manage Users</strong><br>
                            <small class="text-muted">View, edit, and manage student and teacher accounts</small>
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="perm_edit_content" name="permissions[]" value="manage_content" class="form-check-input">
                        <label for="perm_edit_content" class="form-check-label">
                            <strong>Manage Content</strong><br>
                            <small class="text-muted">Create and edit subjects, chapters, and lessons</small>
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="perm_edit_lives" name="permissions[]" value="manage_lives" class="form-check-input">
                        <label for="perm_edit_lives" class="form-check-label">
                            <strong>Manage Lives</strong><br>
                            <small class="text-muted">Schedule and manage live sessions</small>
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="perm_edit_reports" name="permissions[]" value="view_reports" class="form-check-input">
                        <label for="perm_edit_reports" class="form-check-label">
                            <strong>View Reports</strong><br>
                            <small class="text-muted">Access analytics and reporting features</small>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('managePermissionsModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Permissions</button>
            </div>
        </form>
    </div>
</div>

<!-- View Manager Modal -->
<div class="modal" id="viewManagerModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Manager Details</h3>
            <button class="modal-close" onclick="closeModal('viewManagerModal')">×</button>
        </div>
        <div class="modal-body" id="viewManagerContent">
            <!-- Content will be loaded via AJAX -->
        </div>
    </div>
</div>

<!-- Approve Manager Form -->
<form method="POST" id="approveForm" style="display: none;">
    <input type="hidden" name="action" value="approve_manager">
    <input type="hidden" name="manager_id" id="approve_manager_id">
</form>

<script>
// Manager data for JavaScript
const managers = <?php echo json_encode($managers); ?>;

function viewManager(managerId) {
    const manager = managers.find(m => m.id == managerId);
    if (!manager) return;
    
    // Load manager details via AJAX
    fetch(`get_manager_details.php?id=${managerId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('viewManagerContent').innerHTML = html;
            openModal('viewManagerModal');
        })
        .catch(error => {
            console.error('Error loading manager details:', error);
            alert('Failed to load manager details');
        });
}

function editManager(managerId) {
    const manager = managers.find(m => m.id == managerId);
    if (!manager) return;
    
    document.getElementById('edit_manager_id').value = manager.id;
    document.getElementById('edit_username').value = manager.username;
    document.getElementById('edit_email').value = manager.email;
    document.getElementById('edit_full_name').value = manager.full_name;
    document.getElementById('edit_phone').value = manager.phone || '';
    document.getElementById('edit_status').value = manager.status;
    document.getElementById('edit_is_active').checked = manager.is_active == 1;
    
    openModal('editManagerModal');
}

function managePermissions(managerId) {
    const manager = managers.find(m => m.id == managerId);
    if (!manager) return;
    
    document.getElementById('perm_manager_id').value = managerId;
    
    // Clear all checkboxes
    document.querySelectorAll('#managePermissionsModal input[type="checkbox"]').forEach(cb => {
        cb.checked = false;
    });
    
    // Check current permissions
    manager.permissions.forEach(permission => {
        const checkbox = document.getElementById(`perm_edit_${permission.permission_type.replace('manage_', '').replace('view_', '')}`);
        if (checkbox) {
            checkbox.checked = true;
        }
    });
    
    openModal('managePermissionsModal');
}

function approveManager(managerId) {
    if (confirm('Are you sure you want to approve this manager?')) {
        document.getElementById('approve_manager_id').value = managerId;
        document.getElementById('approveForm').submit();
    }
}

// Modal functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

// Close modals when clicking outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('show');
        document.body.style.overflow = '';
    }
});
</script>

<style>
.permission-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
}

.permission-grid .form-check {
    padding: 1rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    transition: all 0.2s;
}

.permission-grid .form-check:hover {
    background-color: #f9fafb;
    border-color: #d1d5db;
}

.permission-grid .form-check input:checked + label {
    color: #1f2937;
}

.permission-grid .form-check input:checked {
    background-color: #3b82f6;
    border-color: #3b82f6;
}

:root { 
    --primary-color: <?php echo get_setting('primary_color', '#3b82f6'); ?>; 
    --radius: 6px; 
}

.flat-surface { 
    background: #ffffff !important; 
    border: 1px solid var(--gray-200) !important; 
    border-left: 4px solid var(--primary-color) !important;
}

.kpi-number { 
    font-size: 1.75rem; 
    font-weight: 800; 
    color: var(--gray-900);
}

.kpi-label { 
    color: var(--gray-600); 
    font-size: 0.9rem; 
    margin-top: 0.25rem;
}

.chip { 
    display: inline-flex; 
    align-items: center; 
    gap: 6px; 
    padding: 4px 8px; 
    border-radius: var(--radius); 
    background: #f3f4f6; 
    font-size: 12px; 
    color: #374151; 
    margin-top: 0.5rem;
}

.stat-icon { 
    background: var(--primary-color) !important; 
    color: #fff !important;
    border-radius: var(--radius) !important;
}

.stat-change.positive {
    color: var(--success-600);
}

.stat-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.stat-card-header > div:first-child {
    flex: 1;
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
</style>

<?php include 'includes/admin-footer.php'; ?>
