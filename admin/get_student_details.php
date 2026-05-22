<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/user_management_functions.php';

$student_id = (int)($_GET['student_id'] ?? $_GET['id'] ?? 0);
$format = $_GET['format'] ?? 'html';

if ($student_id <= 0) {
    if ($format === 'json') {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid student ID']);
    } else {
        echo '<div class="alert alert-danger">Invalid student ID</div>';
    }
    exit;
}

try {
    // Get student details
    $student = $db->fetchOne("SELECT * FROM users WHERE id = ? AND role = 'student'", [$student_id]);
    
    if (!$student) {
        if ($format === 'json') {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Student not found']);
        } else {
            echo '<div class="alert alert-danger">Student not found</div>';
        }
        exit;
    }
    
    // Return JSON for edit mode
    if ($format === 'json') {
        header('Content-Type: application/json');
        echo json_encode($student);
        exit;
    }
    
    // Get student's enrolled packs
    $packs = get_student_packs($student_id);
    
    // Get student's activity logs
    $activities = get_user_activity_logs($student_id, 20);
    
    // Get student's progress (if available)
    $progress = $db->fetchAll("
        SELECT sp.*, c.title as course_title, p.name as pack_name
        FROM student_progress sp
        JOIN courses c ON sp.course_id = c.id
        JOIN packs p ON sp.pack_id = p.id
        WHERE sp.student_id = ?
        ORDER BY sp.updated_at DESC
        LIMIT 10
    ", [$student_id]);
    
    ?>
    
    <div class="row">
        <!-- Student Info -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Student Information</h4>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="user-avatar" style="width: 60px; height: 60px;">
                            <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($student['full_name']); ?></h5>
                            <p class="text-muted mb-0">@<?php echo htmlspecialchars($student['username']); ?></p>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Email:</strong><br>
                        <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>">
                            <?php echo htmlspecialchars($student['email']); ?>
                        </a>
                    </div>
                    
                    <?php if ($student['phone']): ?>
                    <div class="mb-3">
                        <strong>Phone:</strong><br>
                        <a href="tel:<?php echo htmlspecialchars($student['phone']); ?>">
                            <?php echo htmlspecialchars($student['phone']); ?>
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
                        $status_class = $status_classes[$student['status']] ?? 'badge-gray';
                        ?>
                        <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($student['status']); ?></span>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Member Since:</strong><br>
                        <?php echo date('M j, Y', strtotime($student['created_at'])); ?>
                    </div>
                    
                    <?php if ($student['last_login_at']): ?>
                    <div class="mb-3">
                        <strong>Last Login:</strong><br>
                        <?php echo format_local_datetime($student['last_login_at']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Enrolled Packs -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Enrolled Packs (<?php echo count($packs); ?>)</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($packs)): ?>
                        <div class="text-center text-muted py-4">
                            <div class="mb-2"><?php echo icon('package', '2xl'); ?></div>
                            <p>No packs enrolled</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($packs as $pack): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 p-3 border rounded">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($pack['name']); ?></h6>
                                    <small class="text-muted">
                                        Activated: <?php echo date('M j, Y', strtotime($pack['used_at'])); ?>
                                    </small>
                                </div>
                                <div class="text-right">
                                    <div class="badge badge-primary"><?php echo $pack['duration_monutes']; ?> months</div>
                                    <?php if ($pack['expires_at']): ?>
                                        <div class="text-muted text-sm">
                                            Expires: <?php echo date('M j, Y', strtotime($pack['expires_at'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Recent Activity</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($activities)): ?>
                        <div class="text-center text-muted py-4">
                            <div class="mb-2"><?php echo icon('clock', '2xl'); ?></div>
                            <p>No recent activity</p>
                        </div>
                    <?php else: ?>
                        <div class="activity-timeline">
                            <?php foreach (array_slice($activities, 0, 10) as $activity): ?>
                                <div class="activity-item d-flex gap-3 mb-3">
                                    <div class="activity-icon">
                                        <?php
                                        $icons = [
                                            'login' => 'sign-in',
                                            'logout' => 'sign-out',
                                            'create' => 'plus',
                                            'update' => 'pencil',
                                            'delete' => 'trash'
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
    
    <!-- Progress Overview -->
    <?php if (!empty($progress)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Learning Progress</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Pack</th>
                                    <th>Status</th>
                                    <th>Progress</th>
                                    <th>Time Spent</th>
                                    <th>Last Accessed</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($progress as $prog): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($prog['course_title']); ?></td>
                                        <td><?php echo htmlspecialchars($prog['pack_name']); ?></td>
                                        <td>
                                            <?php
                                            $status_classes = [
                                                'not_started' => 'badge-gray',
                                                'in_progress' => 'badge-warning',
                                                'completed' => 'badge-success'
                                            ];
                                            $status_class = $status_classes[$prog['status']] ?? 'badge-gray';
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $prog['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar" style="width: <?php echo $prog['progress_percentage']; ?>%"></div>
                                            </div>
                                            <small class="text-muted"><?php echo $prog['progress_percentage']; ?>%</small>
                                        </td>
                                        <td><?php echo $prog['time_spent_minutes']; ?> min</td>
                                        <td>
                                            <?php if ($prog['last_accessed_at']): ?>
                                                <?php echo date('M j, Y', strtotime($prog['last_accessed_at'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Never</span>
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
    </style>
    
    <?php
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error loading student details: ' . $e->getMessage() . '</div>';
    error_log("Failed to load student details: " . $e->getMessage());
}
?>
