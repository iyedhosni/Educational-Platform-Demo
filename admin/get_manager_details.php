<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/user_management_functions.php';

$manager_id = (int)($_GET['id'] ?? 0);

if ($manager_id <= 0) {
    echo '<div class="alert alert-danger">Invalid manager ID</div>';
    exit;
}

try {
    // Get manager details
    $manager = $db->fetchOne("SELECT * FROM users WHERE id = ? AND role = 'manager'", [$manager_id]);
    
    if (!$manager) {
        echo '<div class="alert alert-danger">Manager not found</div>';
        exit;
    }
    
    // Get manager's permissions
    $permissions = get_manager_permissions($manager_id);
    
    // Get manager's activity logs
    $activities = get_user_activity_logs($manager_id, 20);
    
    // Get accounts created by this manager
    $created_accounts = $db->fetchAll("
        SELECT u.*, 
               COUNT(DISTINCT pc.id) as student_packs,
               COUNT(DISTINCT tsa.id) as teacher_subjects
        FROM users u
        LEFT JOIN pack_codes pc ON u.id = pc.used_by AND u.role = 'student'
        LEFT JOIN teacher_subject_assignments tsa ON u.id = tsa.teacher_id AND u.role = 'teacher'
        WHERE u.created_by = ?
        GROUP BY u.id
        ORDER BY u.created_at DESC
        LIMIT 20
    ", [$manager_id]);
    
    // Get recent activities by this manager
    $recent_activities = $db->fetchAll("
        SELECT ual.*, u.full_name as target_user_name
        FROM user_activity_logs ual
        LEFT JOIN users u ON ual.user_id = u.id
        WHERE ual.user_id = ? OR ual.action_details LIKE ?
        ORDER BY ual.created_at DESC
        LIMIT 15
    ", [$manager_id, "%manager {$manager_id}%"]);
    
    ?>
    
    <div class="row">
        <!-- Manager Info -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Manager Information</h4>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="user-avatar" style="width: 60px; height: 60px;">
                            <?php echo strtoupper(substr($manager['full_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($manager['full_name']); ?></h5>
                            <p class="text-muted mb-0">@<?php echo htmlspecialchars($manager['username']); ?></p>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Email:</strong><br>
                        <a href="mailto:<?php echo htmlspecialchars($manager['email']); ?>">
                            <?php echo htmlspecialchars($manager['email']); ?>
                        </a>
                    </div>
                    
                    <?php if ($manager['phone']): ?>
                    <div class="mb-3">
                        <strong>Phone:</strong><br>
                        <a href="tel:<?php echo htmlspecialchars($manager['phone']); ?>">
                            <?php echo htmlspecialchars($manager['phone']); ?>
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <strong>Status:</strong><br>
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
                    </div>
                    
                    <div class="mb-3">
                        <strong>Member Since:</strong><br>
                        <?php echo date('M j, Y', strtotime($manager['created_at'])); ?>
                    </div>
                    
                    <?php if ($manager['last_login_at']): ?>
                    <div class="mb-3">
                        <strong>Last Login:</strong><br>
                        <?php echo format_local_datetime($manager['last_login_at']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Permissions -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Permissions (<?php echo count($permissions); ?>)</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($permissions)): ?>
                        <div class="text-center text-muted py-4">
                            <div class="mb-2"><?php echo icon('key', '2xl'); ?></div>
                            <p>No permissions granted</p>
                        </div>
                    <?php else: ?>
                        <?php
                        $permission_labels = [
                            'manage_packs' => ['label' => 'Manage Packs', 'icon' => 'package', 'color' => 'primary'],
                            'manage_users' => ['label' => 'Manage Users', 'icon' => 'users', 'color' => 'success'],
                            'manage_content' => ['label' => 'Manage Content', 'icon' => 'book-open', 'color' => 'info'],
                            'manage_lives' => ['label' => 'Manage Lives', 'icon' => 'video-camera', 'color' => 'warning'],
                            'view_reports' => ['label' => 'View Reports', 'icon' => 'chart-bar', 'color' => 'purple']
                        ];
                        ?>
                        <?php foreach ($permissions as $permission): ?>
                            <?php
                            $perm_info = $permission_labels[$permission['permission_type']] ?? ['label' => $permission['permission_type'], 'icon' => 'key', 'color' => 'gray'];
                            ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 p-3 border rounded">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="icon-sm bg-<?php echo $perm_info['color']; ?> text-white rounded-circle d-flex align-items-center justify-content-center">
                                        <?php echo icon($perm_info['icon'], 'xs'); ?>
                                    </div>
                                    <div>
                                        <div class="font-medium"><?php echo $perm_info['label']; ?></div>
                                        <small class="text-muted">
                                            Granted: <?php echo date('M j, Y', strtotime($permission['granted_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Statistics</h4>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="stat-number text-primary"><?php echo count($permissions); ?></div>
                            <div class="stat-label">Permissions</div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-number text-success"><?php echo count($created_accounts); ?></div>
                            <div class="stat-label">Accounts Created</div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-number text-info"><?php echo count($activities); ?></div>
                            <div class="stat-label">Activities</div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-number text-warning"><?php echo count($recent_activities); ?></div>
                            <div class="stat-label">Recent Actions</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Created Accounts -->
    <?php if (!empty($created_accounts)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Accounts Created by This Manager (<?php echo count($created_accounts); ?>)</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($created_accounts as $account): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="user-avatar-small">
                                                    <?php echo strtoupper(substr($account['full_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div class="text-sm font-medium"><?php echo htmlspecialchars($account['full_name']); ?></div>
                                                    <div class="text-muted text-xs"><?php echo htmlspecialchars($account['email']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $account['role'] === 'student' ? 'primary' : ($account['role'] === 'teacher' ? 'success' : 'info'); ?>">
                                                <?php echo ucfirst($account['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $status_classes = [
                                                'active' => 'badge-success',
                                                'inactive' => 'badge-gray',
                                                'suspended' => 'badge-danger',
                                                'pending' => 'badge-warning'
                                            ];
                                            $status_class = $status_classes[$account['status']] ?? 'badge-gray';
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($account['status']); ?></span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($account['created_at'])); ?></td>
                                        <td>
                                            <?php if ($account['role'] === 'student'): ?>
                                                <span class="text-muted text-sm"><?php echo $account['student_packs']; ?> packs</span>
                                            <?php elseif ($account['role'] === 'teacher'): ?>
                                                <span class="text-muted text-sm"><?php echo $account['teacher_subjects']; ?> subjects</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Recent Activity -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Recent Activity</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_activities)): ?>
                        <div class="text-center text-muted py-4">
                            <div class="mb-2"><?php echo icon('clock', '2xl'); ?></div>
                            <p>No recent activity</p>
                        </div>
                    <?php else: ?>
                        <div class="activity-timeline">
                            <?php foreach (array_slice($recent_activities, 0, 10) as $activity): ?>
                                <div class="activity-item d-flex gap-3 mb-3">
                                    <div class="activity-icon">
                                        <?php
                                        $icons = [
                                            'login' => 'sign-in',
                                            'logout' => 'sign-out',
                                            'create' => 'plus',
                                            'update' => 'pencil',
                                            'delete' => 'trash',
                                            'grant_permission' => 'key',
                                            'revoke_permission' => 'key',
                                            'approve_manager' => 'check',
                                            'create_student' => 'user-plus',
                                            'create_teacher' => 'academic-cap',
                                            'create_manager' => 'user-group'
                                        ];
                                        $icon = $icons[$activity['action_type']] ?? 'circle';
                                        ?>
                                        <div class="icon-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center">
                                            <?php echo icon($icon, 'xs'); ?>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="text-sm">
                                            <strong><?php echo ucfirst(str_replace('_', ' ', $activity['action_type'])); ?></strong>
                                            <?php if ($activity['target_user_name']): ?>
                                                <span class="text-muted">for <?php echo htmlspecialchars($activity['target_user_name']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted text-xs">
                                            <?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?>
                                        </div>
                                        <?php if ($activity['action_details']): ?>
                                            <div class="text-muted text-xs mt-1">
                                                <?php echo htmlspecialchars($activity['action_details']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .activity-timeline .activity-item:not(:last-child)::after {
        content: '';
        position: absolute;
        left: 12px;
        top: 24px;
        width: 2px;
        height: calc(100% + 12px);
        background: #e5e7eb;
    }
    
    .activity-item {
        position: relative;
    }
    
    .icon-sm {
        width: 24px;
        height: 24px;
        font-size: 12px;
    }
    
    .bg-purple {
        background-color: #8b5cf6 !important;
    }
    </style>
    
    <?php
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error loading manager details: ' . $e->getMessage() . '</div>';
    error_log("Failed to load manager details: " . $e->getMessage());
}
?>
