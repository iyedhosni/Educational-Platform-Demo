<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/user_management_functions.php';

$user_id = $_SESSION['user_id'];
$page_title = 'Forum Moderators Management';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create_moderator':
                    $username = trim($_POST['username']);
                    $email = trim($_POST['email']);
                    $password = $_POST['password'];
                    $full_name = trim($_POST['full_name']);
                    $phone = trim($_POST['phone'] ?? '');
                    $is_active = isset($_POST['is_active']) ? 1 : 0;
                    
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
                    
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Create moderator
                    $db->query("INSERT INTO users (username, email, password, full_name, phone, role, is_active) 
                               VALUES (?, ?, ?, ?, ?, 'forum_moderator', ?)", 
                               [$username, $email, $hashed_password, $full_name, $phone, $is_active]);
                    
                    $success_message = 'Forum moderator created successfully!';
                    break;
                
                case 'update_moderator':
                    $moderator_id = (int)$_POST['moderator_id'];
                    $username = trim($_POST['username']);
                    $email = trim($_POST['email']);
                    $full_name = trim($_POST['full_name']);
                    $phone = trim($_POST['phone'] ?? '');
                    $is_active = isset($_POST['is_active']) ? 1 : 0;
                    
                    if ($moderator_id <= 0) {
                        throw new Exception('Invalid moderator ID.');
                    }
                    
                    // Check if username or email already exists (excluding current user)
                    $existing = $db->fetchOne("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?", 
                                               [$username, $email, $moderator_id]);
                    if ($existing) {
                        throw new Exception('Username or email already exists.');
                    }
                    
                    // Update password if provided
                    if (!empty($_POST['password'])) {
                        $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                        $db->query("UPDATE users SET username = ?, email = ?, password = ?, full_name = ?, phone = ?, is_active = ? 
                                   WHERE id = ? AND role = 'forum_moderator'", 
                                   [$username, $email, $hashed_password, $full_name, $phone, $is_active, $moderator_id]);
                    } else {
                        $db->query("UPDATE users SET username = ?, email = ?, full_name = ?, phone = ?, is_active = ? 
                                   WHERE id = ? AND role = 'forum_moderator'", 
                                   [$username, $email, $full_name, $phone, $is_active, $moderator_id]);
                    }
                    
                    $success_message = 'Forum moderator updated successfully!';
                    break;
                
                case 'delete_moderator':
                    $moderator_id = (int)$_POST['moderator_id'];
                    
                    if ($moderator_id <= 0) {
                        throw new Exception('Invalid moderator ID.');
                    }
                    
                    // Prevent deleting yourself
                    if ($moderator_id == $user_id) {
                        throw new Exception('You cannot delete your own account.');
                    }
                    
                    $db->query("DELETE FROM users WHERE id = ? AND role = 'forum_moderator'", [$moderator_id]);
                    $success_message = 'Forum moderator deleted successfully!';
                    break;
                
                default:
                    throw new Exception('Invalid action.');
            }
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Get all forum moderators
try {
    $moderators = $db->fetchAll("SELECT * FROM users WHERE role = 'forum_moderator' ORDER BY created_at DESC");
} catch (Exception $e) {
    $moderators = [];
    error_log("Failed to fetch forum moderators: " . $e->getMessage());
}

include 'includes/admin-header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Forum Moderators Management</h1>
        <button type="button" class="btn btn-primary" onclick="openCreateModal()">
            <i class="fas fa-plus"></i> Create Moderator
        </button>
    </div>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <?php if (empty($moderators)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No forum moderators found. Create one to get started.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($moderators as $moderator): ?>
                                <tr>
                                    <td><?php echo $moderator['id']; ?></td>
                                    <td><?php echo htmlspecialchars($moderator['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($moderator['username']); ?></td>
                                    <td><?php echo htmlspecialchars($moderator['email']); ?></td>
                                    <td><?php echo htmlspecialchars($moderator['phone'] ?? '-'); ?></td>
                                    <td>
                                        <?php if ($moderator['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($moderator['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    onclick="editModerator(<?php echo $moderator['id']; ?>)"
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="forum-moderator.php" class="btn btn-sm btn-outline-info" 
                                               title="Moderator Interface">
                                                <i class="fas fa-tasks"></i>
                                            </a>
                                            <?php if ($moderator['id'] != $user_id): ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                        onclick="deleteModerator(<?php echo $moderator['id']; ?>, '<?php echo htmlspecialchars(addslashes($moderator['full_name'])); ?>')"
                                                        title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Create/Edit Modal -->
<div class="modal" id="moderatorModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1050; overflow-y: auto;">
    <div class="modal-dialog modal-lg" style="max-width: 800px; margin: 2rem auto; position: relative; z-index: 1051;">
        <div class="modal-content" style="background: white; border-radius: 0.5rem; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
            <div class="modal-header" style="padding: 1.5rem; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                <h5 class="modal-title" id="moderatorModalTitle" style="margin: 0; font-size: 1.25rem; font-weight: 600;">Create Forum Moderator</h5>
                <button type="button" class="btn-close" onclick="closeModal('moderatorModal')" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; opacity: 0.5; padding: 0; width: 2rem; height: 2rem; display: flex; align-items: center; justify-content: center;">&times;</button>
            </div>
            <form method="POST" id="moderatorForm">
                <div class="modal-body" style="padding: 1.5rem;">
                    <input type="hidden" name="action" id="formAction" value="create_moderator">
                    <input type="hidden" name="moderator_id" id="moderatorId">
                    
                    <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -0.75rem;">
                        <div class="col-md-6 mb-3" style="flex: 0 0 50%; max-width: 50%; padding: 0 0.75rem;">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" required style="width: 100%; padding: 0.5rem; border: 1px solid #d1d5db; border-radius: 0.375rem;">
                        </div>
                        <div class="col-md-6 mb-3" style="flex: 0 0 50%; max-width: 50%; padding: 0 0.75rem;">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required style="width: 100%; padding: 0.5rem; border: 1px solid #d1d5db; border-radius: 0.375rem;">
                        </div>
                    </div>
                    
                    <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -0.75rem;">
                        <div class="col-md-6 mb-3" style="flex: 0 0 50%; max-width: 50%; padding: 0 0.75rem;">
                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required style="width: 100%; padding: 0.5rem; border: 1px solid #d1d5db; border-radius: 0.375rem;">
                        </div>
                        <div class="col-md-6 mb-3" style="flex: 0 0 50%; max-width: 50%; padding: 0 0.75rem;">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone" style="width: 100%; padding: 0.5rem; border: 1px solid #d1d5db; border-radius: 0.375rem;">
                        </div>
                    </div>
                    
                    <div class="row" style="display: flex; flex-wrap: wrap; margin: 0 -0.75rem;">
                        <div class="col-md-6 mb-3" style="flex: 0 0 50%; max-width: 50%; padding: 0 0.75rem;">
                            <label for="password" class="form-label">
                                Password <span class="text-danger" id="passwordRequired">*</span>
                                <small class="text-muted" id="passwordHint" style="display: none;">(Leave blank to keep current password)</small>
                            </label>
                            <input type="password" class="form-control" id="password" name="password" style="width: 100%; padding: 0.5rem; border: 1px solid #d1d5db; border-radius: 0.375rem;">
                        </div>
                        <div class="col-md-6 mb-3" style="flex: 0 0 50%; max-width: 50%; padding: 0 0.75rem;">
                            <label class="form-label">Status</label>
                            <div class="form-check form-switch mt-2" style="display: flex; align-items: center; gap: 0.5rem;">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked style="width: 2.5rem; height: 1.25rem; cursor: pointer;">
                                <label class="form-check-label" for="is_active" style="margin: 0; cursor: pointer;">Active</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="padding: 1rem 1.5rem; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 0.5rem;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('moderatorModal')" style="padding: 0.5rem 1rem; background: #6b7280; color: white; border: none; border-radius: 0.375rem; cursor: pointer;">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; background: #3b82f6; color: white; border: none; border-radius: 0.375rem; cursor: pointer;">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.modal.show {
    display: block !important;
}
.modal-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1040;
}
.modal-backdrop.show {
    display: block;
}
</style>

<!-- Delete Form -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete_moderator">
    <input type="hidden" name="moderator_id" id="deleteModeratorId">
</form>

<script>
// Modal functions (custom implementation, no Bootstrap dependency)
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) {
        console.error('Modal not found:', modalId);
        return;
    }

    // Create backdrop
    const backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop show';
    backdrop.id = 'modalBackdrop_' + modalId;
    backdrop.addEventListener('click', function() {
        closeModal(modalId);
    });
    document.body.appendChild(backdrop);

    // Show modal
    modal.classList.add('show');
    modal.style.display = 'block';
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';

    // ESC to close
    modal.__escHandler = function(e) {
        if (e.key === 'Escape') {
            closeModal(modalId);
        }
    };
    document.addEventListener('keydown', modal.__escHandler);
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;

    // Remove backdrop
    const backdrop = document.getElementById('modalBackdrop_' + modalId);
    if (backdrop) {
        backdrop.remove();
    }

    // Hide modal
    modal.classList.remove('show');
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    // Remove ESC handler
    if (modal.__escHandler) {
        document.removeEventListener('keydown', modal.__escHandler);
        delete modal.__escHandler;
    }
}

function openCreateModal() {
    document.getElementById('moderatorModalTitle').textContent = 'Create Forum Moderator';
    document.getElementById('formAction').value = 'create_moderator';
    document.getElementById('moderatorId').value = '';
    document.getElementById('moderatorForm').reset();
    document.getElementById('passwordRequired').style.display = 'inline';
    document.getElementById('passwordHint').style.display = 'none';
    document.getElementById('password').required = true;
    document.getElementById('is_active').checked = true;
    openModal('moderatorModal');
}

function editModerator(id) {
    fetch('get_data.php?type=moderator&id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('moderatorModalTitle').textContent = 'Edit Forum Moderator';
                document.getElementById('formAction').value = 'update_moderator';
                document.getElementById('moderatorId').value = data.moderator.id;
                document.getElementById('username').value = data.moderator.username;
                document.getElementById('email').value = data.moderator.email;
                document.getElementById('full_name').value = data.moderator.full_name;
                document.getElementById('phone').value = data.moderator.phone || '';
                document.getElementById('is_active').checked = data.moderator.is_active == 1;
                document.getElementById('passwordRequired').style.display = 'none';
                document.getElementById('passwordHint').style.display = 'inline';
                document.getElementById('password').required = false;
                openModal('moderatorModal');
            } else {
                alert('Failed to load moderator details.');
            }
        })
        .catch(() => alert('Failed to load moderator details.'));
}

function deleteModerator(id, name) {
    if (confirm(`Are you sure you want to delete forum moderator "${name}"? This action cannot be undone.`)) {
        document.getElementById('deleteModeratorId').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include 'includes/admin-footer.php'; ?>

