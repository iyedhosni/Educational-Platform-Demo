<?php
require_once '../config/config.php';
require_login('admin');

$page_title = 'User Management';
$additional_css = [];

// Get all users with pagination
try {
    $role_filter = $_GET['role'] ?? '';
    $status_filter = $_GET['status'] ?? '';
    
    $where_clauses = [];
    $params = [];
    
    if ($role_filter && in_array($role_filter, ['admin', 'teacher', 'student'])) {
        $where_clauses[] = 'role = ?';
        $params[] = $role_filter;
    }
    
    if ($status_filter === 'active') {
        $where_clauses[] = 'is_active = 1';
    } elseif ($status_filter === 'inactive') {
        $where_clauses[] = 'is_active = 0';
    }
    
    $where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';
    
    $users = $db->fetchAll("SELECT * FROM users $where_sql ORDER BY created_at DESC", $params);
    
    // Get statistics
    $stats = [
        'total' => $db->fetchOne("SELECT COUNT(*) as count FROM users")['count'],
        'admin' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")['count'],
        'teacher' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'")['count'],
        'student' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student'")['count'],
        'active' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE is_active = 1")['count'],
    ];
} catch (Exception $e) {
    $users = [];
    $stats = ['total' => 0, 'admin' => 0, 'teacher' => 0, 'student' => 0, 'active' => 0];
    error_log("Failed to fetch users: " . $e->getMessage());
}

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">User Management</h1>
        <p class="text-muted">Manage all platform users and their permissions</p>
    </div>
    <div class="d-flex gap-3">
        <a href="students.php" class="btn btn-success btn-lg">
            <?php echo icon('academic-cap', 'md'); ?>
            Manage Students
        </a>
        <a href="teachers.php" class="btn btn-primary btn-lg">
            <?php echo icon('user-group', 'md'); ?>
            Manage Teachers
        </a>
        <a href="managers.php" class="btn btn-info btn-lg">
            <?php echo icon('users', 'md'); ?>
            Manage Managers
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-8">
    <div class="col-3">
        <div class="stat-card" style="border-left-color: #3b82f6;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">👥</div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card" style="border-left-color: #ef4444;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['admin']; ?></div>
                    <div class="stat-label">Administrators</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444, #dc2626);">👨‍💼</div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card" style="border-left-color: #3b82f6;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['teacher']; ?></div>
                    <div class="stat-label">Teachers</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">👨‍🏫</div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card" style="border-left-color: #22c55e;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['student']; ?></div>
                    <div class="stat-label">Students</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #22c55e, #16a34a);">👨‍🎓</div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-6">
    <div class="card-body">
        <form method="GET" class="d-flex gap-4 align-items-end">
            <div class="form-group mb-0" style="flex: 1;">
                <label class="form-label">Filter by Role</label>
                <select name="role" class="form-control">
                    <option value="">All Roles</option>
                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Administrators</option>
                    <option value="teacher" <?php echo $role_filter === 'teacher' ? 'selected' : ''; ?>>Teachers</option>
                    <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Students</option>
                </select>
            </div>
            <div class="form-group mb-0" style="flex: 1;">
                <label class="form-label">Filter by Status</label>
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="users-modern.php" class="btn btn-outline">Clear</a>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="table-container" data-table id="usersTable">
    <div class="table-header">
        <h2 class="table-title">All Users (<?php echo count($users); ?>)</h2>
        <div class="table-actions">
            <div class="table-search">
                <span class="table-search-icon">🔍</span>
                <input type="text" class="table-search-input" placeholder="Search users..." aria-label="Search">
            </div>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th class="sortable">User</th>
                    <th class="sortable">Email</th>
                    <th class="sortable">Role</th>
                    <th>Phone</th>
                    <th class="sortable">Status</th>
                    <th class="sortable">Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 3rem;">
                            <div style="font-size: 3rem; margin-bottom: 1rem;">👥</div>
                            <h4 class="text-gray-700 mb-2">No Users Found</h4>
                            <p class="text-muted">Adjust your filters or create new users</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #3b82f6, #8b5cf6); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; flex-shrink: 0;">
                                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="font-semibold text-gray-900">
                                            <?php echo htmlspecialchars($user['full_name']); ?>
                                        </div>
                                        <div class="text-xs text-muted">
                                            @<?php echo htmlspecialchars($user['username']); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-sm"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <?php
                                $roleColors = [
                                    'admin' => 'badge-danger',
                                    'teacher' => 'badge-info',
                                    'student' => 'badge-success'
                                ];
                                ?>
                                <span class="badge <?php echo $roleColors[$user['role']] ?? 'badge-gray'; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td class="text-sm"><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-gray">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-sm text-muted">
                                <?php echo format_date($user['created_at'], 'M j, Y'); ?>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <?php
                                    $edit_url = match($user['role']) {
                                        'student' => 'students.php',
                                        'teacher' => 'teachers.php',
                                        'manager' => 'managers.php',
                                        default => 'students.php'
                                    };
                                    ?>
                                    <a href="<?php echo $edit_url; ?>" class="btn btn-sm btn-secondary" title="Edit">
                                        ✏️
                                    </a>
                                    <button class="btn btn-sm btn-danger" onclick="confirmDialog('Delete this user?', function() { alert('Delete user #<?php echo $user['id']; ?>'); })" title="Delete">
                                        🗑️
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="alert alert-info" style="margin-top: 2rem;">
    <strong>Note:</strong> This is the modernized version of the users page. For full CRUD functionality, please use the specialized management pages: <a href="students.php">Students</a>, <a href="teachers.php">Teachers</a>, or <a href="managers.php">Managers</a>
</div>

<?php include 'includes/admin-footer.php'; ?>










