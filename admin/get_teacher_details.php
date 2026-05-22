<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/user_management_functions.php';

$teacher_id = (int)($_GET['id'] ?? 0);

if ($teacher_id <= 0) {
    echo '<div class="alert alert-danger">Invalid teacher ID</div>';
    exit;
}

try {
    // Get teacher details
    $teacher = $db->fetchOne("SELECT * FROM users WHERE id = ? AND role = 'teacher'", [$teacher_id]);
    
    if (!$teacher) {
        echo '<div class="alert alert-danger">Teacher not found</div>';
        exit;
    }
    
    // Get teacher's assigned subjects
    $assigned_subjects = get_teacher_subjects($teacher_id);
    
    // Get teacher's activity logs
    $activities = get_user_activity_logs($teacher_id, 20);
    
    // Get teacher's live sessions
    $live_sessions = $db->fetchAll("
        SELECT l.*, s.name as subject_name, lv.name as level_name
        FROM lives l
        LEFT JOIN subjects s ON l.subject_id = s.id
        LEFT JOIN levels lv ON s.level_id = lv.id
        WHERE l.created_by = ?
        ORDER BY l.scheduled_at DESC
        LIMIT 10
    ", [$teacher_id]);
    
    // Get students in teacher's assigned subjects
    $students_in_subjects = [];
    foreach ($assigned_subjects as $assignment) {
        $students = get_students_in_subject_level($assignment['subject_id'], $assignment['level_id']);
        $students_in_subjects = array_merge($students_in_subjects, $students);
    }
    $students_in_subjects = array_unique($students_in_subjects, SORT_REGULAR);
    
    ?>
    
    <div class="row">
        <!-- Teacher Info -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Teacher Information</h4>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="user-avatar" style="width: 60px; height: 60px;">
                            <?php echo strtoupper(substr($teacher['full_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($teacher['full_name']); ?></h5>
                            <p class="text-muted mb-0">@<?php echo htmlspecialchars($teacher['username']); ?></p>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Email:</strong><br>
                        <a href="mailto:<?php echo htmlspecialchars($teacher['email']); ?>">
                            <?php echo htmlspecialchars($teacher['email']); ?>
                        </a>
                    </div>
                    
                    <?php if ($teacher['phone']): ?>
                    <div class="mb-3">
                        <strong>Phone:</strong><br>
                        <a href="tel:<?php echo htmlspecialchars($teacher['phone']); ?>">
                            <?php echo htmlspecialchars($teacher['phone']); ?>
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
                        $status_class = $status_classes[$teacher['status']] ?? 'badge-gray';
                        ?>
                        <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($teacher['status']); ?></span>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Member Since:</strong><br>
                        <?php echo date('M j, Y', strtotime($teacher['created_at'])); ?>
                    </div>
                    
                    <?php if ($teacher['last_login_at']): ?>
                    <div class="mb-3">
                        <strong>Last Login:</strong><br>
                        <?php echo format_local_datetime($teacher['last_login_at']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Assigned Subjects -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Assigned Subjects (<?php echo count($assigned_subjects); ?>)</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($assigned_subjects)): ?>
                        <div class="text-center text-muted py-4">
                            <div class="mb-2"><?php echo icon('book-open', '2xl'); ?></div>
                            <p>No subjects assigned</p>
                        </div>
                    <?php else: ?>
                        <?php
                        // Group subjects by level
                        $subjects_by_level = [];
                        foreach ($assigned_subjects as $subject) {
                            $subjects_by_level[$subject['level_name']][] = $subject;
                        }
                        ?>
                        <?php foreach ($subjects_by_level as $level_name => $level_subjects): ?>
                            <div class="mb-3">
                                <h6 class="text-muted mb-2"><?php echo htmlspecialchars($level_name); ?></h6>
                                <?php foreach ($level_subjects as $subject): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                        <span><?php echo htmlspecialchars($subject['subject_name']); ?></span>
                                        <small class="text-muted">
                                            Assigned: <?php echo date('M j, Y', strtotime($subject['assigned_at'])); ?>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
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
                            <div class="stat-number text-primary"><?php echo count($assigned_subjects); ?></div>
                            <div class="stat-label">Subjects</div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-number text-success"><?php echo count($live_sessions); ?></div>
                            <div class="stat-label">Live Sessions</div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-number text-info"><?php echo count($students_in_subjects); ?></div>
                            <div class="stat-label">Students</div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-number text-warning"><?php echo count($activities); ?></div>
                            <div class="stat-label">Activities</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Live Sessions -->
    <?php if (!empty($live_sessions)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Recent Live Sessions</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Subject</th>
                                    <th>Level</th>
                                    <th>Scheduled</th>
                                    <th>Status</th>
                                    <th>Duration</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($live_sessions as $session): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($session['title']); ?></td>
                                        <td><?php echo htmlspecialchars($session['subject_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($session['level_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($session['scheduled_at'])); ?></td>
                                        <td>
                                            <?php
                                            $status_classes = [
                                                'scheduled' => 'badge-warning',
                                                'live' => 'badge-success',
                                                'ended' => 'badge-gray'
                                            ];
                                            $status_class = $status_classes[$session['status']] ?? 'badge-gray';
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($session['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $session['duration_minutes']; ?> min</td>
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
    
    <!-- Students in Assigned Subjects -->
    <?php if (!empty($students_in_subjects)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Students in Assigned Subjects (<?php echo count($students_in_subjects); ?>)</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach (array_slice($students_in_subjects, 0, 12) as $student): ?>
                            <div class="col-md-3 mb-3">
                                <div class="d-flex align-items-center gap-2 p-2 border rounded">
                                    <div class="user-avatar-small">
                                        <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium"><?php echo htmlspecialchars($student['full_name']); ?></div>
                                        <div class="text-muted text-xs"><?php echo htmlspecialchars($student['email']); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($students_in_subjects) > 12): ?>
                        <div class="text-center mt-3">
                            <span class="text-muted">And <?php echo count($students_in_subjects) - 12; ?> more students...</span>
                        </div>
                    <?php endif; ?>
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
                                            'delete' => 'trash',
                                            'assign_subject' => 'book-open',
                                            'unassign_subject' => 'book-open'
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
    echo '<div class="alert alert-danger">Error loading teacher details: ' . $e->getMessage() . '</div>';
    error_log("Failed to load teacher details: " . $e->getMessage());
}
?>
