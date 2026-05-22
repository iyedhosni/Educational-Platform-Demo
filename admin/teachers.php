<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/user_management_functions.php';

$page_title = 'Teacher Management';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle teacher creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_teacher') {
    $username = sanitize_input($_POST['username']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $full_name = sanitize_input($_POST['full_name']);
    $phone = sanitize_input($_POST['phone']);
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
                
                // Check if created_by column exists
                $columns = $db->fetchAll("SHOW COLUMNS FROM users LIKE 'created_by'");
                $has_created_by = !empty($columns);
                
                if ($has_created_by) {
                    $db->query("INSERT INTO users (username, email, password, full_name, role, phone, is_active, status, created_by) VALUES (?, ?, ?, ?, 'teacher', ?, ?, 'active', ?)", 
                               [$username, $email, $hashed_password, $full_name, $phone, $is_active, $user_id]);
                } else {
                    $db->query("INSERT INTO users (username, email, password, full_name, role, phone, is_active, status) VALUES (?, ?, ?, ?, 'teacher', ?, ?, 'active')", 
                               [$username, $email, $hashed_password, $full_name, $phone, $is_active]);
                }
                
                $new_teacher_id = $db->lastInsertId();
                log_user_activity($user_id, 'create_teacher', "Created teacher account: {$username}");
                
                header('Location: teachers.php?message=teacher_created');
                exit;
            } catch (Exception $e) {
                $error_message = 'Failed to create teacher';
                error_log("Teacher creation error: " . $e->getMessage());
            }
        }
    }
}

// Handle teacher update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_teacher') {
    $teacher_id = (int)$_POST['teacher_id'];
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
                $db->query("UPDATE users SET username = ?, email = ?, password = ?, full_name = ?, phone = ?, is_active = ?, status = ? WHERE id = ? AND role = 'teacher'", 
                           [$username, $email, $hashed_password, $full_name, $phone, $is_active, $status, $teacher_id]);
            } else {
                $db->query("UPDATE users SET username = ?, email = ?, full_name = ?, phone = ?, is_active = ?, status = ? WHERE id = ? AND role = 'teacher'", 
                           [$username, $email, $full_name, $phone, $is_active, $status, $teacher_id]);
            }
            
            log_user_activity($user_id, 'update_teacher', "Updated teacher account: {$username}");
            header('Location: teachers.php?message=teacher_updated');
            exit;
        } catch (Exception $e) {
            $error_message = 'Failed to update teacher';
            error_log("Teacher update error: " . $e->getMessage());
        }
    }
}

// Handle subject assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_subjects') {
    $teacher_id = (int)$_POST['teacher_id'];
    $assignments = json_decode($_POST['assignments'], true);
    
    if ($teacher_id > 0 && is_array($assignments)) {
        try {
            // Remove existing assignments
            $db->query("DELETE FROM teacher_subject_assignments WHERE teacher_id = ?", [$teacher_id]);
            
            // Add new assignments
            foreach ($assignments as $assignment) {
                if (assign_subject_to_teacher($teacher_id, $assignment['subject_id'], $assignment['level_id'], $user_id)) {
                    // Success
                }
            }
            
            $success_message = 'Subject assignments updated successfully';
        } catch (Exception $e) {
            $error_message = 'Failed to update subject assignments';
            error_log("Subject assignment error: " . $e->getMessage());
        }
    } else {
        $error_message = 'Invalid assignment data';
    }
}

// Get filters
$level_filter = $_GET['level'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Get all teachers with their statistics
try {
    $where_clauses = ["u.role = 'teacher'"];
    $params = [];
    
    if ($level_filter) {
        $where_clauses[] = "EXISTS (SELECT 1 FROM teacher_subject_assignments tsa WHERE tsa.teacher_id = u.id AND tsa.level_id = ?)";
        $params[] = $level_filter;
    }
    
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
    
    // Check if teacher_subject_assignments table exists
    $has_tsa_table = false;
    try {
        $result = $db->query("SHOW TABLES LIKE 'teacher_subject_assignments'");
        $has_tsa_table = $result->rowCount() > 0;
    } catch (Exception $e) {
        $has_tsa_table = false;
    }
    
    if ($has_tsa_table) {
        $teachers = $db->fetchAll("
            SELECT u.*, 
                   COUNT(DISTINCT tsa.id) as assigned_subjects,
                   COUNT(DISTINCT lv.id) as live_sessions,
                   GROUP_CONCAT(DISTINCT CONCAT(s.name, ' (', l.name, ')') SEPARATOR ', ') as subject_names
            FROM users u
            LEFT JOIN teacher_subject_assignments tsa ON u.id = tsa.teacher_id
            LEFT JOIN subjects s ON tsa.subject_id = s.id
            LEFT JOIN levels l ON tsa.level_id = l.id
            LEFT JOIN lives lv ON u.id = lv.created_by
            {$where_sql}
            GROUP BY u.id
            ORDER BY u.created_at DESC
        ", $params);
    } else {
        // Fallback query without teacher_subject_assignments table
        $teachers = $db->fetchAll("
            SELECT u.*, 
                   0 as assigned_subjects,
                   COUNT(DISTINCT lv.id) as live_sessions,
                   '' as subject_names
            FROM users u
            LEFT JOIN lives lv ON u.id = lv.created_by
            {$where_sql}
            GROUP BY u.id
            ORDER BY u.created_at DESC
        ", $params);
    }
    
} catch (Exception $e) {
    $teachers = [];
    error_log("Failed to fetch teachers: " . $e->getMessage());
}

// Get levels for filter and assignment
try {
    $levels = $db->fetchAll("SELECT * FROM levels WHERE is_active = 1 ORDER BY order_index, name");
} catch (Exception $e) {
    $levels = [];
}

// Get subjects for assignment
try {
    $subjects = $db->fetchAll("SELECT s.*, l.name as level_name FROM subjects s JOIN levels l ON s.level_id = l.id WHERE s.is_active = 1 ORDER BY l.name, s.name");
} catch (Exception $e) {
    $subjects = [];
}

// Get statistics
$stats = get_user_statistics('teacher');

// Handle messages
if (isset($_GET['message'])) {
    $messages = [
        'teacher_created' => 'Teacher created successfully!',
        'teacher_updated' => 'Teacher updated successfully!',
        'subjects_assigned' => 'Subject assignments updated successfully!'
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
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Teacher Management</h1>
        <p class="text-muted">Manage teacher accounts and subject assignments</p>
    </div>
    <div class="d-flex gap-3">
        <button class="btn btn-primary btn-lg" onclick="openModal('createTeacherModal')">
            <?php echo icon('plus', 'md'); ?>
            Add Teacher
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
                    <div class="kpi-label">Total Teachers</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('academic-cap','xs'); ?> All Teachers</span>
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
                    <div class="kpi-label">Active Teachers</div>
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
                    <div class="kpi-number"><?php echo number_format(count($subjects ?? [])); ?></div>
                    <div class="kpi-label">Subjects Covered</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('book-open','xs'); ?> Available Subjects</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('book-open', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.4s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format(array_sum(array_column($teachers ?? [], 'live_sessions')) ?? 0); ?></div>
                    <div class="kpi-label">Live Sessions</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('video-camera','xs'); ?> Total Sessions</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('video-camera', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-6">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="search" class="form-label">Search</label>
                <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, or username">
            </div>
            <div class="col-md-3">
                <label for="level" class="form-label">Level</label>
                <select class="form-control" id="level" name="level">
                    <option value="">All Levels</option>
                    <?php foreach ($levels as $level): ?>
                        <option value="<?php echo $level['id']; ?>" <?php echo $level_filter == $level['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($level['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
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
                    <a href="teachers.php" class="btn btn-outline">Clear</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Teachers Table -->
<div class="table-container">
    <div class="table-header">
        <h3 class="table-title">Teachers (<?php echo count($teachers); ?>)</h3>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Teacher</th>
                    <th>Contact</th>
                    <th>Assigned Subjects</th>
                    <th>Live Sessions</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="user-avatar-small">
                                    <?php echo strtoupper(substr($teacher['full_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <div class="font-medium"><?php echo htmlspecialchars($teacher['full_name']); ?></div>
                                    <div class="text-muted text-sm">@<?php echo htmlspecialchars($teacher['username']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div><?php echo htmlspecialchars($teacher['email']); ?></div>
                            <?php if ($teacher['phone']): ?>
                                <div class="text-muted text-sm"><?php echo htmlspecialchars($teacher['phone']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge badge-primary"><?php echo $teacher['assigned_subjects']; ?></span>
                                <?php if ($teacher['subject_names']): ?>
                                    <span class="text-muted text-sm" title="<?php echo htmlspecialchars($teacher['subject_names']); ?>">
                                        <?php echo htmlspecialchars(substr($teacher['subject_names'], 0, 30)) . (strlen($teacher['subject_names']) > 30 ? '...' : ''); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-info"><?php echo $teacher['live_sessions']; ?></span>
                        </td>
                        <td>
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
                        </td>
                        <td>
                            <?php if ($teacher['last_login_at']): ?>
                                <div><?php echo format_local_datetime($teacher['last_login_at'], 'M j, Y'); ?></div>
                                <div class="text-muted text-sm"><?php echo format_local_datetime($teacher['last_login_at'], 'g:i A'); ?></div>
                            <?php else: ?>
                                <span class="text-muted">Never</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-outline" onclick="viewTeacher(<?php echo $teacher['id']; ?>)" title="View Details">
                                    <?php echo icon('eye', 'sm'); ?>
                                </button>
                                <button class="btn btn-sm btn-outline" onclick="editTeacher(<?php echo $teacher['id']; ?>)" title="Edit">
                                    <?php echo icon('pencil', 'sm'); ?>
                                </button>
                                <button class="btn btn-sm btn-outline" onclick="manageSubjects(<?php echo $teacher['id']; ?>)" title="Manage Subjects">
                                    <?php echo icon('book-open', 'sm'); ?>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Teacher Modal -->
<div class="modal" id="createTeacherModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Add New Teacher</h3>
            <button class="modal-close" onclick="closeModal('createTeacherModal')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create_teacher">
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
                <div class="form-check">
                    <input type="checkbox" id="create_is_active" name="is_active" class="form-check-input" checked>
                    <label for="create_is_active" class="form-check-label">Active Account</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createTeacherModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Teacher</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Teacher Modal -->
<div class="modal" id="editTeacherModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Edit Teacher</h3>
            <button class="modal-close" onclick="closeModal('editTeacherModal')">×</button>
        </div>
        <form method="POST" id="editTeacherForm">
            <input type="hidden" name="action" value="update_teacher">
            <input type="hidden" name="teacher_id" id="edit_teacher_id">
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
                <button type="button" class="btn btn-outline" onclick="closeModal('editTeacherModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Teacher</button>
            </div>
        </form>
    </div>
</div>

<!-- Manage Subjects Modal -->
<div class="modal" id="manageSubjectsModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Manage Subject Assignments</h3>
            <button class="modal-close" onclick="closeModal('manageSubjectsModal')">×</button>
        </div>
        <form method="POST" id="manageSubjectsForm">
            <input type="hidden" name="action" value="assign_subjects">
            <input type="hidden" name="teacher_id" id="assign_teacher_id">
            <input type="hidden" name="assignments" id="assignments_data">
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Available Subjects</h5>
                        <div id="availableSubjects" class="subject-list">
                            <!-- Subjects will be loaded by JavaScript -->
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h5>Assigned Subjects</h5>
                        <div id="assignedSubjects" class="subject-list">
                            <!-- Assigned subjects will be loaded by JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('manageSubjectsModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Assignments</button>
            </div>
        </form>
    </div>
</div>

<!-- View Teacher Modal -->
<div class="modal" id="viewTeacherModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Teacher Details</h3>
            <button class="modal-close" onclick="closeModal('viewTeacherModal')">×</button>
        </div>
        <div class="modal-body" id="viewTeacherContent">
            <!-- Content will be loaded via AJAX -->
        </div>
    </div>
</div>

<script>
// Teacher and subject data for JavaScript
const teachers = <?php echo json_encode($teachers); ?>;
const subjects = <?php echo json_encode($subjects); ?>;
const levels = <?php echo json_encode($levels); ?>;

let currentAssignments = [];

function viewTeacher(teacherId) {
    const teacher = teachers.find(t => t.id == teacherId);
    if (!teacher) return;
    
    // Load teacher details via AJAX
    fetch(`get_teacher_details.php?id=${teacherId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('viewTeacherContent').innerHTML = html;
            openModal('viewTeacherModal');
        })
        .catch(error => {
            console.error('Error loading teacher details:', error);
            alert('Failed to load teacher details');
        });
}

function editTeacher(teacherId) {
    const teacher = teachers.find(t => t.id == teacherId);
    if (!teacher) return;
    
    document.getElementById('edit_teacher_id').value = teacher.id;
    document.getElementById('edit_username').value = teacher.username;
    document.getElementById('edit_email').value = teacher.email;
    document.getElementById('edit_full_name').value = teacher.full_name;
    document.getElementById('edit_phone').value = teacher.phone || '';
    document.getElementById('edit_status').value = teacher.status;
    document.getElementById('edit_is_active').checked = teacher.is_active == 1;
    
    openModal('editTeacherModal');
}

function manageSubjects(teacherId) {
    document.getElementById('assign_teacher_id').value = teacherId;
    
    // Load teacher's current assignments
    fetch(`get_teacher_assignments.php?id=${teacherId}`)
        .then(response => response.json())
        .then(data => {
            currentAssignments = data.assignments || [];
            renderSubjectLists();
            openModal('manageSubjectsModal');
        })
        .catch(error => {
            console.error('Error loading teacher assignments:', error);
            alert('Failed to load teacher assignments');
        });
}

function renderSubjectLists() {
    const availableDiv = document.getElementById('availableSubjects');
    const assignedDiv = document.getElementById('assignedSubjects');
    
    // Group subjects by level
    const subjectsByLevel = {};
    subjects.forEach(subject => {
        if (!subjectsByLevel[subject.level_id]) {
            subjectsByLevel[subject.level_id] = [];
        }
        subjectsByLevel[subject.level_id].push(subject);
    });
    
    // Render available subjects
    availableDiv.innerHTML = '';
    Object.keys(subjectsByLevel).forEach(levelId => {
        const level = levels.find(l => l.id == levelId);
        const levelSubjects = subjectsByLevel[levelId];
        
        const levelDiv = document.createElement('div');
        levelDiv.className = 'mb-4';
        levelDiv.innerHTML = `<h6 class="text-muted mb-2">${level.name}</h6>`;
        
        levelSubjects.forEach(subject => {
            const isAssigned = currentAssignments.some(a => a.subject_id == subject.id && a.level_id == subject.level_id);
            if (!isAssigned) {
                const subjectDiv = document.createElement('div');
                subjectDiv.className = 'subject-item d-flex justify-content-between align-items-center p-2 border rounded mb-2';
                subjectDiv.innerHTML = `
                    <span>${subject.name}</span>
                    <button type="button" class="btn btn-sm btn-outline" onclick="assignSubject(${subject.id}, ${subject.level_id}, '${subject.name}')">
                        ${icon('plus', 'xs')}
                    </button>
                `;
                levelDiv.appendChild(subjectDiv);
            }
        });
        
        availableDiv.appendChild(levelDiv);
    });
    
    // Render assigned subjects
    assignedDiv.innerHTML = '';
    if (currentAssignments.length === 0) {
        assignedDiv.innerHTML = '<div class="text-muted text-center py-4">No subjects assigned</div>';
    } else {
        currentAssignments.forEach(assignment => {
            const subjectDiv = document.createElement('div');
            subjectDiv.className = 'subject-item d-flex justify-content-between align-items-center p-2 border rounded mb-2 bg-light';
            subjectDiv.innerHTML = `
                <span>${assignment.subject_name} (${assignment.level_name})</span>
                <button type="button" class="btn btn-sm btn-outline" onclick="unassignSubject(${assignment.subject_id}, ${assignment.level_id})">
                    ${icon('x', 'xs')}
                </button>
            `;
            assignedDiv.appendChild(subjectDiv);
        });
    }
}

function assignSubject(subjectId, levelId, subjectName) {
    const level = levels.find(l => l.id == levelId);
    currentAssignments.push({
        subject_id: subjectId,
        level_id: levelId,
        subject_name: subjectName,
        level_name: level.name
    });
    renderSubjectLists();
}

function unassignSubject(subjectId, levelId) {
    currentAssignments = currentAssignments.filter(a => !(a.subject_id == subjectId && a.level_id == levelId));
    renderSubjectLists();
}

// Handle form submission
document.getElementById('manageSubjectsForm').addEventListener('submit', function(e) {
    e.preventDefault();
    document.getElementById('assignments_data').value = JSON.stringify(currentAssignments);
    this.submit();
});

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
.subject-list {
    max-height: 400px;
    overflow-y: auto;
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    padding: 1rem;
}

.subject-item {
    transition: all 0.2s;
}

.subject-item:hover {
    background-color: #f9fafb;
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
