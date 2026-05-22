<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];

$page_title = 'Educational Levels';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle level creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_level') {
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $image_url = sanitize_input($_POST['image_url'] ?? '');
    $order_index = (int)($_POST['order_index'] ?? 0);
    
    // Handle image upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_admin_image($_FILES['image_file'], 'levels');
        if ($upload_result['success']) {
            $image_url = $upload_result['path'];
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload image.';
        }
    }
    
    if (empty($name)) {
        $error_message = 'Please enter a level name.';
    } elseif (empty($error_message)) {
        try {
            $db->query("INSERT INTO levels (name, description, image_url, order_index) VALUES (?, ?, ?, ?)", 
                       [$name, $description, $image_url ?: null, $order_index]);
            $success_message = 'Educational level created successfully!';
            header('Location: levels.php?message=level_created');
            exit();
        } catch (Exception $e) {
            $error_message = 'Failed to create level. Please try again.';
            error_log("Level creation error: " . $e->getMessage());
        }
    }
}

// Handle level update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_level') {
    $level_id = (int)($_POST['level_id'] ?? 0);
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $image_url = sanitize_input($_POST['image_url'] ?? '');
    $order_index = (int)($_POST['order_index'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Handle image upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_admin_image($_FILES['image_file'], 'levels');
        if ($upload_result['success']) {
            // Delete old image if it exists and is a local file
            if (!empty($image_url) && strpos($image_url, 'assets/images/') === 0) {
                $old_path = '../' . $image_url;
                if (file_exists($old_path)) {
                    @unlink($old_path);
                }
            }
            $image_url = $upload_result['path'];
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload image.';
        }
    }
    
    if (empty($name) || $level_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } elseif (empty($error_message)) {
        try {
            $db->query("UPDATE levels SET name = ?, description = ?, image_url = ?, order_index = ?, is_active = ? WHERE id = ?", 
                       [$name, $description, $image_url ?: null, $order_index, $is_active, $level_id]);
            $success_message = 'Educational level updated successfully!';
            header('Location: levels.php?message=level_updated');
            exit();
        } catch (Exception $e) {
            $error_message = 'Failed to update level. Please try again.';
            error_log("Level update error: " . $e->getMessage());
        }
    }
}

// Handle level deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_level') {
    $level_id = (int)($_POST['level_id'] ?? 0);
    
    if ($level_id > 0) {
        try {
            // Check if level has subjects
            $subject_count = $db->fetchOne("SELECT COUNT(*) as count FROM subjects WHERE level_id = ?", [$level_id]);
            
            if ($subject_count['count'] > 0) {
                $error_message = 'Cannot delete level with associated subjects. Please delete or reassign subjects first.';
            } else {
                $db->query("DELETE FROM levels WHERE id = ?", [$level_id]);
                header('Location: levels.php?message=level_deleted');
                exit();
            }
        } catch (Exception $e) {
            $error_message = 'Failed to delete level. Please try again.';
            error_log("Level deletion error: " . $e->getMessage());
        }
    }
}

// Get statistics
try {
    $stats = [
        'total_levels' => $db->fetchOne("SELECT COUNT(*) as count FROM levels")['count'],
        'active_levels' => $db->fetchOne("SELECT COUNT(*) as count FROM levels WHERE is_active = 1")['count'],
        'total_subjects' => $db->fetchOne("SELECT COUNT(*) as count FROM subjects")['count'],
        'total_packs' => $db->fetchOne("SELECT COUNT(*) as count FROM packs")['count'],
    ];
} catch (Exception $e) {
    $stats = ['total_levels' => 0, 'active_levels' => 0, 'total_subjects' => 0, 'total_packs' => 0];
}

// Get all levels
try {
    $levels = $db->fetchAll("SELECT l.*, 
                            (SELECT COUNT(*) FROM subjects WHERE level_id = l.id AND is_active = 1) as subject_count,
                            (SELECT COUNT(*) FROM packs WHERE level_id = l.id AND is_active = 1) as pack_count
                            FROM levels l 
                            ORDER BY l.order_index, l.name");
} catch (Exception $e) {
    $levels = [];
    error_log("Failed to fetch levels: " . $e->getMessage());
}

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="page-header-wrapper mb-6">
    <div class="page-header-content">
        <div class="page-header-text">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Educational Levels</h1>
            <p class="text-muted">Manage educational levels and organize your curriculum structure</p>
        </div>
        <button class="btn btn-primary btn-lg page-header-btn" onclick="openModal('createLevelModal')">
            <?php echo icon('plus', 'md'); ?>
            <span class="btn-text">Create New Level</span>
        </button>
    </div>
</div>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade-in">
        <?php echo $error_message; ?>
        <button type="button" class="alert-close">×</button>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-8">
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.1s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total_levels'] ?? 0); ?></div>
                    <div class="kpi-label">Total Levels</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('academic-cap','xs'); ?> Educational Levels</span>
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
                    <div class="kpi-number"><?php echo number_format($stats['active_levels'] ?? 0); ?></div>
                    <div class="kpi-label">Active Levels</div>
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
                    <div class="kpi-number"><?php echo number_format($stats['total_subjects'] ?? 0); ?></div>
                    <div class="kpi-label">Total Subjects</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('book-open','xs'); ?> Subjects</span>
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
                    <div class="kpi-number"><?php echo number_format($stats['total_packs'] ?? 0); ?></div>
                    <div class="kpi-label">Learning Packs</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('cube','xs'); ?> Active Packs</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('cube', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Levels Table -->
<div class="table-container" data-table id="levelsTable">
    <div class="table-header">
        <h2 class="table-title">All Educational Levels</h2>
        <div class="table-actions">
            <div class="table-search">
                <span class="table-search-icon"><?php echo icon('magnifying-glass', 'sm'); ?></span>
                <input type="text" class="table-search-input" placeholder="Search levels..." aria-label="Search levels">
            </div>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th class="sortable" data-sort="order">
                        <span class="header-text-full">Order</span>
                        <span class="header-text-short">#</span>
                    </th>
                    <th>
                        <span class="header-text-full">Image</span>
                        <span class="header-text-short">Img</span>
                    </th>
                    <th class="sortable" data-sort="name">
                        <span class="header-text-full">Level Name</span>
                        <span class="header-text-short">level</span>
                    </th>
                    <th>
                        <span class="header-text-full">Description</span>
                        <span class="header-text-short">Desc</span>
                    </th>
                    <th class="sortable" data-sort="status">Status</th>
                    <th class="sortable" data-sort="subjects">
                        <span class="header-text-full">Subjects</span>
                        <span class="header-text-short">Sub</span>
                    </th>
                    <th class="sortable" data-sort="packs">Packs</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($levels)): ?>
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 3rem;">
                            <div style="margin-bottom: 1rem;"><?php echo icon('academic-cap', '2xl'); ?></div>
                            <h4 class="text-gray-700 mb-2">No Levels Found</h4>
                            <p class="text-muted mb-4">Get started by creating your first educational level</p>
                            <button class="btn btn-primary" onclick="openModal('createLevelModal')">
                                Create First Level
                            </button>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($levels as $level): ?>
                        <tr>
                            <td>
                                <span class="badge badge-gray">#<?php echo $level['order_index']; ?></span>
                            </td>
                            <td>
                                <?php if (!empty($level['image_url'])): ?>
                                    <div style="position: relative; width: 50px; height: 50px;">
                                        <?php 
                                        $img_src = $level['image_url'];
                                        // If it's a relative path, make it absolute
                                        if (strpos($img_src, 'assets/images/') === 0) {
                                            $img_src = '../' . $img_src;
                                        }
                                        ?>
                                        <img src="<?php echo htmlspecialchars($img_src); ?>" alt="<?php echo htmlspecialchars($level['name']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="if(typeof handleImageError === 'function') { handleImageError(this); } else { this.style.display='none'; this.nextElementSibling.style.display='flex'; }">
                                        <div style="width: 50px; height: 50px; background: #f3f4f6; border-radius: 6px; display: none; align-items: center; justify-content: center; color: #9ca3af; position: absolute; top: 0; left: 0;">
                                            <i class="fas fa-image" style="font-size: 1.25rem;"></i>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="width: 50px; height: 50px; background: #f3f4f6; border-radius: 6px; display: flex; align-items: center; justify-content: center; color: #9ca3af;">
                                        <i class="fas fa-image" style="font-size: 1.25rem;"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="level-name-cell">
                                    <strong class="font-semibold text-gray-900 level-name-text">
                                        <?php echo htmlspecialchars($level['name']); ?>
                                    </strong>
                                    <div class="level-description-mobile">
                                        <span class="text-sm text-gray-600">
                                            <?php 
                                            if ($level['description']) {
                                                echo htmlspecialchars(substr($level['description'], 0, 80)) . (strlen($level['description']) > 80 ? '...' : '');
                                            } else {
                                                echo '<span class="text-muted">No description</span>';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="description-desktop">
                                <span class="text-sm text-gray-600">
                                    <?php 
                                    if ($level['description']) {
                                        echo htmlspecialchars(substr($level['description'], 0, 80)) . (strlen($level['description']) > 80 ? '...' : '');
                                    } else {
                                        echo '<span class="text-muted">No description</span>';
                                    }
                                    ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($level['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-gray">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="subjects-packs-cell">
                                <div class="subjects-packs-wrapper">
                                    <span class="badge badge-info"><?php echo $level['subject_count']; ?> Subjects</span>
                                    <span class="badge badge-primary packs-badge-mobile"><?php echo $level['pack_count']; ?> Packs</span>
                                </div>
                            </td>
                            <td class="packs-desktop">
                                <span class="badge badge-primary"><?php echo $level['pack_count']; ?></span>
                            </td>
                            <td>
                                <div class="table-actions-cell">
                                    <button class="btn btn-sm btn-secondary" onclick='openEditModal(<?php echo json_encode($level); ?>)' title="Edit">
                                        <?php echo icon('pencil', 'sm'); ?>
                                    </button>
                                    <a href="subjects-lessons.php?level_id=<?php echo $level['id']; ?>" class="btn btn-sm btn-info" title="View Subjects & Lessons">
                                        <?php echo icon('book-open', 'sm'); ?>
                                    </a>
                                    <button class="btn btn-sm btn-danger" onclick="deleteLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars(addslashes($level['name'])); ?>')" title="Delete">
                                        <?php echo icon('trash', 'sm'); ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if (count($levels) > 10): ?>
    <div class="table-pagination">
        <div class="pagination-info">
            Showing 1 to <?php echo min(10, count($levels)); ?> of <?php echo count($levels); ?> entries
        </div>
        <div class="pagination-controls">
            <button class="pagination-btn" data-page="prev" disabled>Previous</button>
            <button class="pagination-btn active" data-page="1">1</button>
            <?php if (count($levels) > 10): ?>
                <button class="pagination-btn" data-page="2">2</button>
            <?php endif; ?>
            <button class="pagination-btn" data-page="next">Next</button>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Create Level Modal -->
<div class="modal" id="createLevelModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Create New Educational Level</h3>
            <button class="modal-close" onclick="closeModal('createLevelModal')" aria-label="Close">×</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="create_level">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="create_name" class="form-label required">Level Name</label>
                    <input type="text" id="create_name" name="name" class="form-control" required placeholder="e.g., Primary School, High School">
                </div>
                
                <div class="form-group">
                    <label for="create_description" class="form-label">Description</label>
                    <textarea id="create_description" name="description" class="form-control" rows="4" placeholder="Provide a brief description of this educational level..."></textarea>
                    <small class="form-hint">Optional: Add details about the educational level</small>
                </div>
                
                <div class="form-group">
                    <label for="create_image_file" class="form-label">Image</label>
                    <input type="file" id="create_image_file" name="image_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml">
                    <small class="form-hint">Optional: Upload an image for this level (Max 5MB)</small>
                    <div id="create_image_preview" style="margin-top: 0.5rem; display: none;">
                        <img src="" alt="Preview" style="max-width: 200px; max-height: 150px; border-radius: 6px; border: 1px solid #e5e7eb;">
                    </div>
                    <input type="hidden" id="create_image_url" name="image_url" value="">
                </div>
                
                <div class="form-group">
                    <label for="create_order_index" class="form-label">Display Order</label>
                    <input type="number" id="create_order_index" name="order_index" class="form-control" value="0" min="0">
                    <small class="form-hint">Lower numbers appear first in the list</small>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createLevelModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Level</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Level Modal -->
<div class="modal" id="editLevelModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Edit Educational Level</h3>
            <button class="modal-close" onclick="closeModal('editLevelModal')" aria-label="Close">×</button>
        </div>
        <form method="POST" action="" id="editLevelForm" enctype="multipart/form-data" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="update_level">
            <input type="hidden" name="level_id" id="edit_level_id">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_name" class="form-label required">Level Name</label>
                    <input type="text" id="edit_name" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_description" class="form-label">Description</label>
                    <textarea id="edit_description" name="description" class="form-control" rows="4"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_image_file" class="form-label">Image</label>
                    <input type="file" id="edit_image_file" name="image_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml">
                    <small class="form-hint">Optional: Upload a new image to replace existing one (Max 5MB)</small>
                    <div id="edit_image_preview" style="margin-top: 0.5rem; display: none;">
                        <img src="" alt="Preview" style="max-width: 200px; max-height: 150px; border-radius: 6px; border: 1px solid #e5e7eb;">
                    </div>
                    <input type="hidden" id="edit_image_url" name="image_url" value="">
                </div>
                
                <div class="form-group">
                    <label for="edit_order_index" class="form-label">Display Order</label>
                    <input type="number" id="edit_order_index" name="order_index" class="form-control" min="0">
                </div>
                
                <div class="form-check">
                    <input type="checkbox" id="edit_is_active" name="is_active" class="form-check-input">
                    <label for="edit_is_active" class="form-check-label">Active</label>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editLevelModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Level</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Form (Hidden) -->
<form method="POST" action="" id="deleteLevelForm" style="display: none;">
    <input type="hidden" name="action" value="delete_level">
    <input type="hidden" name="level_id" id="delete_level_id">
</form>

<script>
// Open edit modal with level data
function openEditModal(level) {
    document.getElementById('edit_level_id').value = level.id;
    document.getElementById('edit_name').value = level.name;
    document.getElementById('edit_description').value = level.description || '';
    document.getElementById('edit_image_url').value = level.image_url || '';
    document.getElementById('edit_order_index').value = level.order_index;
    document.getElementById('edit_is_active').checked = level.is_active == 1;
    
    // Update image preview if existing image
    if (level.image_url) {
        const preview = document.getElementById('edit_image_preview');
        const img = preview.querySelector('img');
        let imgSrc = level.image_url;
        // If it's a relative path, make it absolute for preview
        if (imgSrc && imgSrc.indexOf('assets/images/') === 0) {
            imgSrc = '../' + imgSrc;
        }
        img.src = imgSrc;
        preview.style.display = 'block';
    }
    
    openModal('editLevelModal');
}

// Image preview functionality
function updateImagePreview(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    const img = preview.querySelector('img');
    const hiddenInput = document.getElementById(inputId.replace('_file', '_url'));
    
    if (input && input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        
        reader.onload = function(e) {
            img.src = e.target.result;
            preview.style.display = 'block';
        };
        
        reader.readAsDataURL(file);
    } else if (input && input.value.trim()) {
        // Fallback for URL input (backward compatibility)
        img.src = input.value;
        img.onerror = function() {
            preview.style.display = 'none';
        };
        img.onload = function() {
            preview.style.display = 'block';
        };
    } else {
        preview.style.display = 'none';
    }
}

// Add event listeners for image preview
document.addEventListener('DOMContentLoaded', function() {
    const createImageFile = document.getElementById('create_image_file');
    const editImageFile = document.getElementById('edit_image_file');
    
    if (createImageFile) {
        createImageFile.addEventListener('change', function() {
            updateImagePreview('create_image_file', 'create_image_preview');
        });
    }
    
    if (editImageFile) {
        editImageFile.addEventListener('change', function() {
            updateImagePreview('edit_image_file', 'edit_image_preview');
        });
    }
});

// Delete level with confirmation
function deleteLevel(levelId, levelName) {
    if (confirm(`Are you sure you want to delete "${levelName}"?\n\nThis action cannot be undone. Make sure this level has no associated subjects.`)) {
        document.getElementById('delete_level_id').value = levelId;
        document.getElementById('deleteLevelForm').submit();
    }
}

// Auto-focus on name field when modal opens
document.getElementById('createLevelModal').addEventListener('click', function(e) {
    if (e.target === this) {
        setTimeout(() => {
            document.getElementById('create_name').focus();
        }, 300);
    }
});

// Form validation
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const nameInput = this.querySelector('input[name="name"]');
        if (nameInput && !nameInput.value.trim()) {
            e.preventDefault();
            showToast('Please enter a level name', 'danger');
            nameInput.focus();
            return false;
        }
    });
});

// Auto-close modals on successful form submission
<?php if (!empty($success_message)): ?>
    closeModal('createLevelModal');
    closeModal('editLevelModal');
<?php endif; ?>
</script>

<style>
/* Theme overrides: flat, primary color, 6px radius */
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

/* Page-specific styles */
.stat-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.stat-card-header > div:first-child {
    flex: 1;
}

/* Page Header Responsive */
.page-header-wrapper {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
}

.page-header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    flex-wrap: wrap;
}

.page-header-text {
    flex: 1;
    min-width: 0;
}

.page-header-btn {
    flex-shrink: 0;
    white-space: nowrap;
}

.page-header-btn .btn-text {
    display: inline;
}

/* Table Actions Cell */
.table-actions-cell {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    align-items: center;
}

.table-actions-cell .btn {
    flex-shrink: 0;
}

/* Table responsive fixes */
.table-container {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
}

.table-responsive {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
}

.table {
    width: 100%;
    max-width: 100%;
    table-layout: auto;
}

.table td,
.table th {
    overflow: hidden;
    text-overflow: ellipsis;
}

.table td:first-child,
.table th:first-child {
    min-width: 80px;
    max-width: 80px;
    width: 80px;
}

.table td:nth-child(2),
.table th:nth-child(2) {
    min-width: 150px;
    max-width: 250px;
    white-space: normal;
    word-wrap: break-word;
}

.table td:nth-child(3),
.table th:nth-child(3) {
    min-width: 200px;
    max-width: 300px;
    white-space: normal;
    word-wrap: break-word;
}

.table td:nth-child(4),
.table th:nth-child(4) {
    min-width: 100px;
    max-width: 100px;
    width: 100px;
}

.table td:nth-child(5),
.table th:nth-child(5) {
    min-width: 120px;
    max-width: 120px;
    width: 120px;
}

.table td:nth-child(6),
.table th:nth-child(6) {
    min-width: 80px;
    max-width: 80px;
    width: 80px;
}

.table td:last-child,
.table th:last-child {
    min-width: 150px;
    max-width: 150px;
    width: 150px;
    white-space: nowrap;
}

/* Level name cell with description */
.level-name-cell {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.level-name-text {
    display: block;
    word-break: break-word;
}

.level-description-mobile {
    display: none;
    font-size: 0.875rem;
    color: var(--gray-600);
    line-height: 1.4;
    margin-top: 0.25rem;
}

/* Subjects and Packs cell */
.subjects-packs-wrapper {
    display: flex;
    flex-direction: row;
    gap: 0.5rem;
    align-items: center;
    flex-wrap: wrap;
}

.packs-badge-mobile {
    display: none;
}

.packs-desktop {
    display: table-cell;
}

.description-desktop {
    display: table-cell;
}

/* Table header responsive text */
.header-text-full {
    display: inline;
}

.header-text-short {
    display: none;
}

/* Statistics Cards Responsive */
@media (max-width: 1200px) {
    .row .col-3 {
        flex: 0 0 50%;
        max-width: 50%;
    }
}

@media (max-width: 768px) {
    /* Page Header */
    .page-header-content {
        flex-direction: column;
        align-items: stretch;
    }
    
    .page-header-btn {
        width: 100%;
        justify-content: center;
    }
    
    .page-header-btn .btn-text {
        display: inline;
    }
    
    /* Statistics Cards */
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
    
    /* Table */
    .table-container {
        overflow-x: hidden;
    }
    
    .table-responsive {
        overflow-x: hidden;
    }
    
    .table {
        width: 100%;
        max-width: 100%;
        font-size: 0.875rem;
        table-layout: fixed;
    }
    
    .table th,
    .table td {
        padding: 0.75rem 0.5rem;
        font-size: 0.875rem;
    }
    
    /* Hide description column on mobile */
    .table th:nth-child(3),
    .table td.description-desktop {
        display: none;
    }
    
    /* Show description under level name on mobile */
    .level-description-mobile {
        display: block;
    }
    
    /* Hide packs column on mobile */
    .table th:nth-child(6),
    .table td.packs-desktop {
        display: none;
    }
    
    /* Show packs badge in subjects column on mobile */
    .packs-badge-mobile {
        display: inline-block;
    }
    
    /* Update subjects column header on mobile - show short text with & Packs */
    .table th:nth-child(5) .header-text-short::after {
        content: " & Packs";
        font-weight: normal;
        font-size: 0.8em;
        color: var(--gray-500);
        margin-left: 2px;
    }
    
    /* Adjust column widths for mobile */
    .table td:first-child,
    .table th:first-child {
        width: 60px;
        min-width: 60px;
        max-width: 60px;
    }
    
    .table td:nth-child(2),
    .table th:nth-child(2) {
        width: auto;
        min-width: 0;
        max-width: none;
    }
    
    .table td:nth-child(4),
    .table th:nth-child(4) {
        width: 80px;
        min-width: 80px;
        max-width: 80px;
    }
    
    .table td:nth-child(5),
    .table th:nth-child(5) {
        width: auto;
        min-width: 0;
        max-width: none;
    }
    
    .table td:last-child,
    .table th:last-child {
        width: 120px;
        min-width: 120px;
        max-width: 120px;
    }
    
    /* Show short header text on mobile */
    .header-text-full {
        display: none;
    }
    
    .header-text-short {
        display: inline;
    }
    
    .table-header {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .table-search {
        width: 100%;
        min-width: 100%;
        max-width: 100%;
    }
    
    .table-actions-cell {
        flex-wrap: nowrap;
        gap: 0.25rem;
    }
    
    .table-actions-cell .btn {
        padding: 0.375rem 0.5rem;
        min-width: 32px;
        flex-shrink: 0;
        width: auto;
    }
    
    /* Modals */
    .modal-dialog {
        max-width: calc(100vw - 2rem) !important;
        width: calc(100vw - 2rem) !important;
        margin: 1rem;
    }
    
    .modal-body {
        padding: 1rem;
    }
    
    .form-group {
        margin-bottom: 1rem;
    }
}

@media (max-width: 480px) {
    /* Page Header */
    .page-header-text h1 {
        font-size: 1.5rem;
    }
    
    .page-header-text p {
        font-size: 0.875rem;
    }
    
    .page-header-btn {
        width: 100%;
        padding: 0.75rem 1rem;
    }
    
    /* Statistics Cards */
    .stat-card {
        padding: 1.5rem;
    }
    
    .stat-card-header {
        flex-direction: row;
        align-items: center;
        gap: 1rem;
    }
    
    .stat-icon {
        flex-shrink: 0;
        width: 48px;
        height: 48px;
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
    
    /* Table */
    .table {
        width: 100%;
        max-width: 100%;
        font-size: 0.75rem;
        table-layout: fixed;
    }
    
    .table th,
    .table td {
        padding: 0.5rem 0.375rem;
        font-size: 0.75rem;
    }
    
    /* Hide description column on small mobile */
    .table th:nth-child(3),
    .table td.description-desktop {
        display: none;
    }
    
    /* Show description under level name */
    .level-description-mobile {
        display: block;
        font-size: 0.75rem;
    }
    
    /* Hide packs column on small mobile */
    .table th:nth-child(6),
    .table td.packs-desktop {
        display: none;
    }
    
    /* Show packs badge in subjects column */
    .packs-badge-mobile {
        display: inline-block;
    }
    
    /* Adjust column widths for small mobile */
    .table td:first-child,
    .table th:first-child {
        width: 50px;
        min-width: 50px;
        max-width: 50px;
    }
    
    .table td:nth-child(2),
    .table th:nth-child(2) {
        width: auto;
        min-width: 0;
        max-width: none;
    }
    
    .table td:nth-child(4),
    .table th:nth-child(4) {
        width: 70px;
        min-width: 70px;
        max-width: 70px;
    }
    
    .table td:nth-child(5),
    .table th:nth-child(5) {
        width: auto;
        min-width: 0;
        max-width: none;
    }
    
    .table td:last-child,
    .table th:last-child {
        width: 100px;
        min-width: 100px;
        max-width: 100px;
    }
    
    /* Show short header text on small mobile */
    .header-text-full {
        display: none;
    }
    
    .header-text-short {
        display: inline;
    }
    
    .subjects-packs-wrapper {
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .table-actions-cell {
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .table-actions-cell .btn {
        flex-shrink: 0;
        min-width: auto;
    }
    
    /* Table Search */
    .table-search-input {
        font-size: 0.875rem;
        padding: 0.5rem 0.75rem 0.5rem 2rem;
    }
    
    /* Modals */
    .modal-dialog {
        max-width: calc(100vw - 1rem) !important;
        width: calc(100vw - 1rem) !important;
        margin: 0.5rem;
    }
    
    .modal-header {
        padding: 1rem;
    }
    
    .modal-title {
        font-size: 1.125rem;
    }
    
    .modal-body {
        padding: 1rem;
    }
    
    .modal-footer {
        padding: 1rem;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .modal-footer .btn {
        width: 100%;
    }
    
    /* Forms */
    .form-control,
    .form-input,
    .form-textarea {
        font-size: 0.875rem;
        padding: 0.5rem 0.75rem;
    }
    
    .form-label {
        font-size: 0.875rem;
    }
    
    /* Pagination */
    .table-pagination {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
    
    .pagination-controls {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    /* Empty State */
    .table td[colspan] {
        padding: 2rem 1rem;
    }
    
    .table td[colspan] .btn {
        width: 100%;
    }
}

/* Prevent horizontal scroll */
@media (max-width: 768px) {
    .admin-content {
        overflow-x: hidden !important;
        max-width: 100% !important;
    }
    
    .table-container,
    .table-responsive,
    .table {
        max-width: 100%;
    }
}
</style>

<?php include 'includes/admin-footer.php'; ?>
