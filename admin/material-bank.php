<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];

$page_title = 'Material Bank';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle material creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_material') {
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $image_url = sanitize_input($_POST['image_url'] ?? '');
    $level_id = (int)($_POST['level_id'] ?? 0);
    $order_index = (int)($_POST['order_index'] ?? 0);
    
    // Handle image upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_admin_image($_FILES['image_file'], 'materials');
        if ($upload_result['success']) {
            $image_url = $upload_result['path'];
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload image.';
        }
    }
    
    if (empty($name) || $level_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } elseif (empty($error_message)) {
        try {
            $db->query("INSERT INTO material_bank_materials (level_id, name, description, image_url, order_index) VALUES (?, ?, ?, ?, ?)", 
                       [$level_id, $name, $description, $image_url ?: null, $order_index]);
            $success_message = 'Material created successfully!';
            header('Location: material-bank.php?message=material_created');
            exit();
        } catch (Exception $e) {
            $error_message = 'Failed to create material. Please try again.';
            error_log("Material creation error: " . $e->getMessage());
        }
    }
}

// Handle material update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_material') {
    $material_id = (int)($_POST['material_id'] ?? 0);
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $image_url = sanitize_input($_POST['image_url'] ?? '');
    $level_id = (int)($_POST['level_id'] ?? 0);
    $order_index = (int)($_POST['order_index'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Handle image upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_admin_image($_FILES['image_file'], 'materials');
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
    
    if (empty($name) || $material_id <= 0 || $level_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } elseif (empty($error_message)) {
        try {
            $db->query("UPDATE material_bank_materials SET level_id = ?, name = ?, description = ?, image_url = ?, order_index = ?, is_active = ? WHERE id = ?", 
                       [$level_id, $name, $description, $image_url ?: null, $order_index, $is_active, $material_id]);
            $success_message = 'Material updated successfully!';
            header('Location: material-bank.php?message=material_updated');
            exit();
        } catch (Exception $e) {
            $error_message = 'Failed to update material. Please try again.';
            error_log("Material update error: " . $e->getMessage());
        }
    }
}

// Handle material deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_material') {
    $material_id = (int)($_POST['material_id'] ?? 0);
    
    if ($material_id > 0) {
        try {
            // Check if material has files
            $file_count = $db->fetchOne("SELECT COUNT(*) as count FROM material_bank_files WHERE material_id = ?", [$material_id]);
            
            if ($file_count['count'] > 0) {
                $error_message = 'Cannot delete material with associated files. Please delete files first.';
            } else {
                $db->query("DELETE FROM material_bank_materials WHERE id = ?", [$material_id]);
                header('Location: material-bank.php?message=material_deleted');
                exit();
            }
        } catch (Exception $e) {
            $error_message = 'Failed to delete material. Please try again.';
            error_log("Material deletion error: " . $e->getMessage());
        }
    }
}

// Get statistics
try {
    $stats = [
        'total_materials' => $db->fetchOne("SELECT COUNT(*) as count FROM material_bank_materials")['count'],
        'active_materials' => $db->fetchOne("SELECT COUNT(*) as count FROM material_bank_materials WHERE is_active = 1")['count'],
        'total_files' => $db->fetchOne("SELECT COUNT(*) as count FROM material_bank_files")['count'],
        'total_levels' => $db->fetchOne("SELECT COUNT(DISTINCT level_id) as count FROM material_bank_materials")['count'],
    ];
} catch (Exception $e) {
    $stats = ['total_materials' => 0, 'active_materials' => 0, 'total_files' => 0, 'total_levels' => 0];
}

// Get all levels
try {
    $levels = $db->fetchAll("SELECT * FROM levels WHERE is_active = 1 ORDER BY order_index, name");
} catch (Exception $e) {
    $levels = [];
}

// Get all materials with level info and file counts
try {
    $materials = $db->fetchAll("SELECT m.*, 
                                l.name as level_name,
                                (SELECT COUNT(*) FROM material_bank_files WHERE material_id = m.id AND is_active = 1) as file_count
                                FROM material_bank_materials m
                                JOIN levels l ON m.level_id = l.id
                                ORDER BY l.order_index, l.name, m.order_index, m.name");
} catch (Exception $e) {
    $materials = [];
    error_log("Failed to fetch materials: " . $e->getMessage());
}

// Group materials by level
$materials_by_level = [];
foreach ($materials as $material) {
    $level_id = $material['level_id'];
    if (!isset($materials_by_level[$level_id])) {
        $materials_by_level[$level_id] = [
            'level' => ['id' => $level_id, 'name' => $material['level_name']],
            'materials' => []
        ];
    }
    $materials_by_level[$level_id]['materials'][] = $material;
}

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="page-header-wrapper mb-6">
    <div class="page-header-content">
        <div class="page-header-text">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Material Bank</h1>
            <p class="text-muted">Manage educational materials and files for each level</p>
        </div>
        <button class="btn btn-primary btn-lg page-header-btn" onclick="openModal('createMaterialModal')">
            <?php echo icon('plus', 'md'); ?>
            <span class="btn-text">Create New Material</span>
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
                    <div class="kpi-number"><?php echo number_format($stats['total_materials'] ?? 0); ?></div>
                    <div class="kpi-label">Total Materials</div>
                    <div class="stat-change positive">
                        <span class="chip"><i class="fas fa-folder-open" style="font-size: 10px;"></i> Materials</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-folder-open" style="font-size: 1.5rem;"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.2s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['active_materials'] ?? 0); ?></div>
                    <div class="kpi-label">Active Materials</div>
                    <div class="stat-change positive">
                        <span class="chip"><i class="fas fa-check-circle" style="font-size: 10px;"></i> Currently Active</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-check-circle" style="font-size: 1.5rem;"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.3s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total_files'] ?? 0); ?></div>
                    <div class="kpi-label">Total Files</div>
                    <div class="stat-change positive">
                        <span class="chip"><i class="fas fa-file" style="font-size: 10px;"></i> Files</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-file" style="font-size: 1.5rem;"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.4s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total_levels'] ?? 0); ?></div>
                    <div class="kpi-label">Levels with Materials</div>
                    <div class="stat-change positive">
                        <span class="chip"><i class="fas fa-graduation-cap" style="font-size: 10px;"></i> Levels</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-graduation-cap" style="font-size: 1.5rem;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Materials by Level -->
<?php if (empty($materials_by_level)): ?>
    <div class="table-container">
        <div class="text-center" style="padding: 3rem;">
            <div style="margin-bottom: 1rem;"><i class="fas fa-folder-open" style="font-size: 4rem; color: #9ca3af;"></i></div>
            <h4 class="text-gray-700 mb-2">No Materials Found</h4>
            <p class="text-muted mb-4">Get started by creating your first material</p>
            <button class="btn btn-primary" onclick="openModal('createMaterialModal')">
                Create First Material
            </button>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($materials_by_level as $level_data): ?>
        <div class="table-container mb-6" data-table>
            <div class="table-header">
                <h2 class="table-title"><?php echo htmlspecialchars($level_data['level']['name']); ?></h2>
                <div class="table-actions">
                    <div class="table-search">
                        <span class="table-search-icon"><?php echo icon('magnifying-glass', 'sm'); ?></span>
                        <input type="text" class="table-search-input" placeholder="Search materials..." aria-label="Search materials" data-level-id="<?php echo $level_data['level']['id']; ?>">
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
                                <span class="header-text-full">Material Name</span>
                                <span class="header-text-short">Name</span>
                            </th>
                            <th>
                                <span class="header-text-full">Description</span>
                                <span class="header-text-short">Desc</span>
                            </th>
                            <th class="sortable" data-sort="files">
                                <span class="header-text-full">Files</span>
                                <span class="header-text-short">Files</span>
                            </th>
                            <th class="sortable" data-sort="status">Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($level_data['materials'] as $material): ?>
                            <tr data-material-id="<?php echo $material['id']; ?>">
                                <td>
                                    <span class="badge badge-gray">#<?php echo $material['order_index']; ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($material['image_url'])): ?>
                                        <div style="position: relative; width: 50px; height: 50px;">
                                            <?php 
                                            $img_src = $material['image_url'];
                                            // If it's a relative path, make it absolute
                                            if (strpos($img_src, 'assets/images/') === 0) {
                                                $img_src = '../' . $img_src;
                                            }
                                            ?>
                                            <img src="<?php echo htmlspecialchars($img_src); ?>" alt="<?php echo htmlspecialchars($material['name']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="if(typeof handleImageError === 'function') { handleImageError(this); } else { this.style.display='none'; this.nextElementSibling.style.display='flex'; }">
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
                                    <strong class="font-semibold text-gray-900">
                                        <?php echo htmlspecialchars($material['name']); ?>
                                    </strong>
                                </td>
                                <td>
                                    <span class="text-sm text-gray-600">
                                        <?php 
                                        if ($material['description']) {
                                            echo htmlspecialchars(substr($material['description'], 0, 80)) . (strlen($material['description']) > 80 ? '...' : '');
                                        } else {
                                            echo '<span class="text-muted">No description</span>';
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo $material['file_count']; ?> Files</span>
                                </td>
                                <td>
                                    <?php if ($material['is_active']): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-gray">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="table-actions-cell">
                                        <a href="material-bank-files.php?material_id=<?php echo $material['id']; ?>" class="btn btn-sm btn-info" title="Manage Files">
                                            <i class="fas fa-file"></i>
                                        </a>
                                        <button class="btn btn-sm btn-secondary" onclick='openEditModal(<?php echo json_encode($material); ?>)' title="Edit">
                                            <?php echo icon('pencil', 'sm'); ?>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteMaterial(<?php echo $material['id']; ?>, '<?php echo htmlspecialchars(addslashes($material['name'])); ?>')" title="Delete">
                                            <?php echo icon('trash', 'sm'); ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Create Material Modal -->
<div class="modal" id="createMaterialModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Create New Material</h3>
            <button class="modal-close" onclick="closeModal('createMaterialModal')" aria-label="Close">×</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="create_material">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="create_level_id" class="form-label required">Level</label>
                    <select id="create_level_id" name="level_id" class="form-control" required>
                        <option value="">Select a level</option>
                        <?php foreach ($levels as $level): ?>
                            <option value="<?php echo $level['id']; ?>"><?php echo htmlspecialchars($level['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="create_name" class="form-label required">Material Name</label>
                    <input type="text" id="create_name" name="name" class="form-control" required placeholder="e.g., Math Materials, Science Materials">
                </div>
                
                <div class="form-group">
                    <label for="create_description" class="form-label">Description</label>
                    <textarea id="create_description" name="description" class="form-control" rows="4" placeholder="Provide a brief description of this material..."></textarea>
                    <small class="form-hint">Optional: Add details about the material</small>
                </div>
                
                <div class="form-group">
                    <label for="create_image_file" class="form-label">Image</label>
                    <input type="file" id="create_image_file" name="image_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml">
                    <small class="form-hint">Optional: Upload an image for this material (Max 5MB)</small>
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
                <button type="button" class="btn btn-outline" onclick="closeModal('createMaterialModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Material</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Material Modal -->
<div class="modal" id="editMaterialModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Edit Material</h3>
            <button class="modal-close" onclick="closeModal('editMaterialModal')" aria-label="Close">×</button>
        </div>
        <form method="POST" action="" id="editMaterialForm" enctype="multipart/form-data" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="update_material">
            <input type="hidden" name="material_id" id="edit_material_id">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_level_id" class="form-label required">Level</label>
                    <select id="edit_level_id" name="level_id" class="form-control" required>
                        <option value="">Select a level</option>
                        <?php foreach ($levels as $level): ?>
                            <option value="<?php echo $level['id']; ?>"><?php echo htmlspecialchars($level['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_name" class="form-label required">Material Name</label>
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
                <button type="button" class="btn btn-outline" onclick="closeModal('editMaterialModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Material</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Form (Hidden) -->
<form method="POST" action="" id="deleteMaterialForm" style="display: none;">
    <input type="hidden" name="action" value="delete_material">
    <input type="hidden" name="material_id" id="delete_material_id">
</form>

<script>
// Open edit modal with material data
function openEditModal(material) {
    document.getElementById('edit_material_id').value = material.id;
    document.getElementById('edit_level_id').value = material.level_id;
    document.getElementById('edit_name').value = material.name;
    document.getElementById('edit_description').value = material.description || '';
    document.getElementById('edit_image_url').value = material.image_url || '';
    document.getElementById('edit_order_index').value = material.order_index;
    document.getElementById('edit_is_active').checked = material.is_active == 1;
    
    // Update image preview if existing image
    if (material.image_url) {
        const preview = document.getElementById('edit_image_preview');
        const img = preview.querySelector('img');
        img.src = material.image_url;
        preview.style.display = 'block';
    }
    
    openModal('editMaterialModal');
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

// Delete material with confirmation
function deleteMaterial(materialId, materialName) {
    if (confirm(`Are you sure you want to delete "${materialName}"?\n\nThis action cannot be undone. Make sure this material has no associated files.`)) {
        document.getElementById('delete_material_id').value = materialId;
        document.getElementById('deleteMaterialForm').submit();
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
    
    // Search functionality
    document.querySelectorAll('.table-search-input').forEach(input => {
        input.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const levelId = this.getAttribute('data-level-id');
            const table = this.closest('.table-container');
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const materialId = row.getAttribute('data-material-id');
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        });
    });
    
    // Ensure handleImageError is available for material bank images
    if (typeof window.handleImageError === 'undefined') {
        window.handleImageError = function(img) {
            if (!img || img.hasAttribute('data-error-handled')) return;
            img.setAttribute('data-error-handled', 'true');
            img.style.display = 'none';
            // Show fallback if it exists
            if (img.nextElementSibling && img.nextElementSibling.style) {
                img.nextElementSibling.style.display = 'flex';
            }
        };
    }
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

/* Responsive Design */
@media (max-width: 1200px) {
    .row .col-3 {
        flex: 0 0 50%;
        max-width: 50%;
    }
}

@media (max-width: 768px) {
    .page-header-content {
        flex-direction: column;
        align-items: stretch;
    }
    
    .page-header-btn {
        width: 100%;
        justify-content: center;
    }
    
    .row .col-3 {
        flex: 0 0 100%;
        max-width: 100%;
    }
    
    .table th:nth-child(2),
    .table td:nth-child(2) {
        display: none;
    }
    
    .table th:nth-child(4),
    .table td:nth-child(4) {
        display: none;
    }
}
</style>

<?php include 'includes/admin-footer.php'; ?>

