<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Revision Templates';
$additional_css = [];

$error_message = '';
$success_message = '';

// Ensure table exists and migrate schema if needed
try {
    // Check if table exists
    $table_exists = false;
    try {
        $db->query("SELECT 1 FROM revision_templates LIMIT 1");
        $table_exists = true;
    } catch (Exception $e) {
        $table_exists = false;
    }
    
    if (!$table_exists) {
        // Create table with new structure
        $db->query("CREATE TABLE revision_templates (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(200) NOT NULL,
            description TEXT,
            music_url VARCHAR(500),
            image_url VARCHAR(500),
            border_color VARCHAR(7) DEFAULT '#3b82f6',
            is_active BOOLEAN DEFAULT TRUE,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    } else {
        // Table exists, check if migration is needed
        $columns = $db->fetchAll("SHOW COLUMNS FROM revision_templates");
        $column_names = array_column($columns, 'Field');
        
        // Add new columns if they don't exist
        if (!in_array('music_url', $column_names)) {
            try {
                $db->query("ALTER TABLE revision_templates ADD COLUMN music_url VARCHAR(500) AFTER description");
            } catch (Exception $e) {
                error_log("Error adding music_url column: " . $e->getMessage());
            }
        }
        if (!in_array('image_url', $column_names)) {
            try {
                $db->query("ALTER TABLE revision_templates ADD COLUMN image_url VARCHAR(500) AFTER music_url");
            } catch (Exception $e) {
                error_log("Error adding image_url column: " . $e->getMessage());
            }
        }
        if (!in_array('border_color', $column_names)) {
            try {
                $db->query("ALTER TABLE revision_templates ADD COLUMN border_color VARCHAR(7) DEFAULT '#3b82f6' AFTER image_url");
            } catch (Exception $e) {
                error_log("Error adding border_color column: " . $e->getMessage());
            }
        }
        
        // Remove old columns if they exist
        if (in_array('video_url', $column_names)) {
            try {
                $db->query("ALTER TABLE revision_templates DROP COLUMN video_url");
            } catch (Exception $e) {
                error_log("Error dropping video_url column: " . $e->getMessage());
            }
        }
        if (in_array('thumbnail_url', $column_names)) {
            try {
                $db->query("ALTER TABLE revision_templates DROP COLUMN thumbnail_url");
            } catch (Exception $e) {
                error_log("Error dropping thumbnail_url column: " . $e->getMessage());
            }
        }
    }
} catch (Exception $e) {
    error_log("Error managing revision_templates table: " . $e->getMessage());
}

// Handle template creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_template') {
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $music_url = sanitize_input($_POST['music_url'] ?? '');
    $image_url = sanitize_input($_POST['image_url'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Handle image upload (takes priority over URL)
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_admin_image($_FILES['image_file'], 'revision-templates');
        if ($upload_result['success']) {
            $image_url = $upload_result['path'];
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload image file.';
        }
    }
    
    if (empty($name)) {
        $error_message = 'Template name is required.';
    } elseif (empty($error_message)) {
        try {
            $db->query("INSERT INTO revision_templates (name, description, music_url, image_url, border_color, is_active, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)", 
                       [$name, $description ?: null, $music_url ?: null, $image_url ?: null, $border_color, $is_active, $user_id]);
            $success_message = 'Template created successfully!';
            header('Location: revision-templates.php?message=template_created');
            exit();
        } catch (Exception $e) {
            $error_message = 'Failed to create template. Please try again.';
            error_log("Template creation error: " . $e->getMessage());
        }
    }
}

// Handle template update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_template') {
    $template_id = (int)($_POST['template_id'] ?? 0);
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $music_url = sanitize_input($_POST['music_url'] ?? '');
    $image_url = sanitize_input($_POST['image_url'] ?? '');
    $border_color = sanitize_input($_POST['border_color'] ?? '#3b82f6');
    // Validate hex color
    if (!preg_match('/^#[a-fA-F0-9]{6}$/', $border_color)) {
        $border_color = '#3b82f6';
    }
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Get current template data
    $current_template = null;
    if ($template_id > 0) {
        try {
            $current_template = $db->fetchOne("SELECT image_url FROM revision_templates WHERE id = ?", [$template_id]);
        } catch (Exception $e) {
            error_log("Error fetching template: " . $e->getMessage());
        }
    }
    
    // Handle image upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_admin_image($_FILES['image_file'], 'revision-templates');
        if ($upload_result['success']) {
            // Delete old image if it exists and is a local file
            if ($current_template && !empty($current_template['image_url']) && strpos($current_template['image_url'], 'assets/images/') === 0) {
                $old_path = '../' . $current_template['image_url'];
                if (file_exists($old_path)) {
                    @unlink($old_path);
                }
            }
            $image_url = $upload_result['path'];
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload image file.';
        }
    } else {
        // Keep existing image URL if no new file uploaded and no new URL provided
        if (empty(trim($image_url))) {
            $image_url = $current_template['image_url'] ?? null;
        }
    }
    
    // Validate image_url if provided (but it's optional)
    // Allow empty, local paths (assets/images/), or valid URLs
    if (!empty($image_url) && strpos($image_url, 'assets/images/') !== 0 && !filter_var($image_url, FILTER_VALIDATE_URL)) {
        $error_message = 'Please provide a valid image URL or leave empty to keep current image.';
    }
    
    if (empty($name) || $template_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } elseif (empty($error_message)) {
        try {
            $db->query("UPDATE revision_templates SET name = ?, description = ?, music_url = ?, image_url = ?, border_color = ?, is_active = ? WHERE id = ?", 
                       [$name, $description ?: null, $music_url ?: null, $image_url ?: null, $border_color, $is_active, $template_id]);
            $success_message = 'Template updated successfully!';
            header('Location: revision-templates.php?message=template_updated');
            exit();
        } catch (Exception $e) {
            $error_message = 'Failed to update template. Please try again.';
            error_log("Template update error: " . $e->getMessage());
        }
    }
}

// Handle template deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_template') {
    $template_id = (int)($_POST['template_id'] ?? 0);
    
    if ($template_id > 0) {
        try {
            // Get template data before deletion
            $template = $db->fetchOne("SELECT image_url FROM revision_templates WHERE id = ?", [$template_id]);
            
            // Delete template
            $db->query("DELETE FROM revision_templates WHERE id = ?", [$template_id]);
            
            // Delete image file if it exists and is a local file
            if ($template && !empty($template['image_url']) && strpos($template['image_url'], 'assets/images/') === 0) {
                $image_path = '../' . $template['image_url'];
                if (file_exists($image_path)) {
                    @unlink($image_path);
                }
            }
            
            header('Location: revision-templates.php?message=template_deleted');
            exit();
        } catch (Exception $e) {
            $error_message = 'Failed to delete template. Please try again.';
            error_log("Template deletion error: " . $e->getMessage());
        }
    }
}

// Get all templates
try {
    $templates = $db->fetchAll("SELECT t.*, u.full_name as created_by_name 
                                FROM revision_templates t
                                LEFT JOIN users u ON t.created_by = u.id
                                ORDER BY t.created_at DESC");
} catch (Exception $e) {
    $templates = [];
    error_log("Failed to fetch templates: " . $e->getMessage());
}

// Get statistics (including default template)
try {
    $db_templates_count = $db->fetchOne("SELECT COUNT(*) as count FROM revision_templates")['count'] ?? 0;
    $db_active_count = $db->fetchOne("SELECT COUNT(*) as count FROM revision_templates WHERE is_active = 1")['count'] ?? 0;
    $stats = [
        'total_templates' => $db_templates_count + 1, // +1 for default
        'active_templates' => $db_active_count + 1, // +1 for default (always active)
        'custom_templates' => $db_templates_count,
    ];
} catch (Exception $e) {
    $stats = ['total_templates' => 1, 'active_templates' => 1, 'custom_templates' => 0];
}

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="page-header-wrapper mb-6">
    <div class="page-header-content">
        <div class="page-header-text">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Revision Templates</h1>
            <p class="text-muted">Manage background image and music templates for revision sessions</p>
        </div>
        <button class="btn btn-primary btn-lg page-header-btn" onclick="openModal('createTemplateModal')">
            <?php echo icon('plus', 'md'); ?>
            <span class="btn-text">Add New Template</span>
        </button>
    </div>
</div>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade-in">
        <?php echo $error_message; ?>
        <button type="button" class="alert-close">×</button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['message'])): ?>
    <?php
    $messages = [
        'template_created' => ['type' => 'success', 'text' => 'Template created successfully.'],
        'template_updated' => ['type' => 'success', 'text' => 'Template updated successfully.'],
        'template_deleted' => ['type' => 'success', 'text' => 'Template deleted successfully.']
    ];
    $message = $_GET['message'];
    if (isset($messages[$message])): ?>
        <div class="alert alert-<?php echo $messages[$message]['type']; ?> alert-dismissible fade-in">
            <?php echo $messages[$message]['text']; ?>
            <button type="button" class="alert-close">×</button>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-8">
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.1s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total_templates']); ?></div>
                    <div class="kpi-label">Total Templates</div>
                    <div class="stat-change positive">
                        <span class="chip"><i class="fas fa-info-circle" style="font-size: 10px;"></i> 1 Default + <?php echo $stats['custom_templates']; ?> Custom</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-image" style="font-size: 1.5rem;"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.2s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['active_templates']); ?></div>
                    <div class="kpi-label">Active Templates</div>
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
                    <div class="kpi-number"><?php echo number_format($stats['custom_templates']); ?></div>
                    <div class="kpi-label">Custom Templates</div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-plus-circle" style="font-size: 1.5rem;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Templates Grid -->
<div class="card flat-surface">
    <div class="card-header">
        <h3 class="card-title">All Templates</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <!-- Default Template (Always First) -->
            <div class="col-4 mb-4">
                <div class="card" style="border: 2px solid #3b82f6; overflow: hidden; position: relative;">
                    <div style="position: absolute; top: 0.75rem; right: 0.75rem; z-index: 10;">
                        <span class="badge badge-primary badge-sm" style="background: #3b82f6; color: white; font-weight: 600;">DEFAULT</span>
                    </div>
                    <div style="width: 100%; height: 200px; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;">
                        <div style="position: absolute; width: 200%; height: 200%; background: radial-gradient(circle, rgba(59, 130, 246, 0.3) 0%, transparent 70%); animation: pulse 3s ease-in-out infinite;"></div>
                        <i class="fas fa-sun" style="font-size: 4rem; color: #fbbf24; z-index: 2; animation: rotate 20s linear infinite;"></i>
                    </div>
                    <div class="card-body">
                        <h4 style="margin: 0 0 0.5rem 0; font-size: 1.125rem; font-weight: 600; color: #111827;">
                            Default (Light Rays)
                        </h4>
                        <p style="color: #6b7280; font-size: 0.875rem; margin-bottom: 0.75rem;">
                            The built-in animated light rays background. Always available and cannot be modified.
                        </p>
                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                            <span class="badge badge-info badge-sm" style="background: #e0f2fe; color: #0369a1;">Built-in</span>
                            <span class="badge badge-success badge-sm" style="background: #d1fae5; color: #065f46;">Always Active</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Custom Templates -->
            <?php if (empty($templates)): ?>
                <div class="col-8">
                    <div class="empty-state" style="text-align: center; padding: 3rem; border: 2px dashed #e5e7eb; border-radius: 8px; background: #f9fafb;">
                        <i class="fas fa-image" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                        <p style="color: #6b7280; font-size: 1.125rem; margin-bottom: 0.5rem;">No custom templates created yet</p>
                        <p style="color: #9ca3af; margin-top: 0.5rem;">Click "Add New Template" to create your first custom background template</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($templates as $template): ?>
                    <div class="col-4 mb-4">
                        <div class="card" style="border: 1px solid #e5e7eb; overflow: hidden;">
                            <?php if ($template['image_url']): ?>
                                <div style="width: 100%; height: 200px; overflow: hidden; background: #000;">
                                    <img src="<?php echo htmlspecialchars(SITE_URL . '/' . $template['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($template['name']); ?>"
                                         style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                            <?php else: ?>
                                <div style="width: 100%; height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-image" style="font-size: 3rem; color: white;"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h4 style="margin: 0 0 0.5rem 0; font-size: 1.125rem; font-weight: 600;">
                                    <?php echo htmlspecialchars($template['name']); ?>
                                    <?php if (!$template['is_active']): ?>
                                        <span class="badge badge-warning badge-sm">Inactive</span>
                                    <?php endif; ?>
                                </h4>
                                <?php if ($template['description']): ?>
                                    <p style="color: #6b7280; font-size: 0.875rem; margin-bottom: 0.75rem;">
                                        <?php echo htmlspecialchars($template['description']); ?>
                                    </p>
                                <?php endif; ?>
                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <button class="btn btn-outline btn-sm" onclick="editTemplate(<?php echo htmlspecialchars(json_encode($template)); ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="deleteTemplate(<?php echo $template['id']; ?>, '<?php echo htmlspecialchars($template['name']); ?>')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.1); opacity: 0.7; }
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>

<style>
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 2000;
    align-items: center;
    justify-content: center;
    padding: 2rem;
}

.modal.active {
    display: flex;
}

.modal-content {
    background: white;
    border-radius: var(--radius);
    max-width: 600px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 25px rgba(0, 0, 0, 0.15);
}

.modal-header {
    padding: 1.5rem 2rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #111827;
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: #6b7280;
    cursor: pointer;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    transition: all 0.2s;
}

.modal-close:hover {
    background: #f3f4f6;
    color: #111827;
}

.modal-body {
    padding: 2rem;
}

.modal-footer {
    padding: 1.5rem 2rem;
    border-top: 1px solid #e5e7eb;
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

.form-checkbox {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.form-checkbox input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
}
</style>

<!-- Create Template Modal -->
<div class="modal" id="createTemplateModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Add New Template</h2>
            <button class="modal-close" onclick="closeModal('createTemplateModal')">×</button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="createTemplateForm" onsubmit="return validateTemplateForm(event)">
            <input type="hidden" name="action" value="create_template">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Template Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Music (YouTube URL)</label>
                    <input type="text" name="music_url" class="form-control" placeholder="https://www.youtube.com/watch?v=..." id="create_music_url">
                    <small class="form-hint">YouTube URL for background music (optional)</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Background Image</label>
                    <input type="file" name="image_file" class="form-control" accept="image/*" id="create_image_file">
                    <small class="form-hint">Upload a background image (optional)</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Or Image URL</label>
                    <input type="text" name="image_url" class="form-control" placeholder="https://example.com/image.jpg" id="create_image_url">
                    <small class="form-hint">Alternatively, provide a direct image URL (optional)</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Border Color</label>
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <input type="color" name="border_color" class="form-control" value="#3b82f6" id="create_border_color" style="width: 80px; height: 40px; padding: 0; cursor: pointer;">
                        <input type="text" class="form-control" value="#3b82f6" id="create_border_color_text" placeholder="#3b82f6" style="flex: 1;" onchange="document.getElementById('create_border_color').value = this.value">
                    </div>
                    <small class="form-hint">Color for the template border in the revision sidebar</small>
                </div>
                <div class="form-group">
                    <label class="form-checkbox">
                        <input type="checkbox" name="is_active" checked>
                        <span>Active</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('createTemplateModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Template</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Template Modal -->
<div class="modal" id="editTemplateModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Edit Template</h2>
            <button class="modal-close" onclick="closeModal('editTemplateModal')">×</button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="editTemplateForm">
            <input type="hidden" name="action" value="update_template">
            <input type="hidden" name="template_id" id="edit_template_id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Template Name *</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Music (YouTube URL)</label>
                    <input type="text" name="music_url" id="edit_music_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                    <small class="form-hint">YouTube URL for background music (optional)</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Background Image</label>
                    <input type="file" name="image_file" class="form-control" accept="image/*">
                    <small class="form-hint">Upload a new image to replace existing one (leave empty to keep current)</small>
                    <div id="edit_image_preview" style="margin-top: 0.5rem;"></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Or Image URL</label>
                    <input type="text" name="image_url" id="edit_image_url" class="form-control" placeholder="https://example.com/image.jpg">
                    <small class="form-hint">Leave empty to keep current image</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Border Color</label>
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <input type="color" name="border_color" class="form-control" value="#3b82f6" id="edit_border_color" style="width: 80px; height: 40px; padding: 0; cursor: pointer;">
                        <input type="text" class="form-control" value="#3b82f6" id="edit_border_color_text" placeholder="#3b82f6" style="flex: 1;" onchange="document.getElementById('edit_border_color').value = this.value">
                    </div>
                    <small class="form-hint">Color for the template border in the revision sidebar</small>
                </div>
                <div class="form-group">
                    <label class="form-checkbox">
                        <input type="checkbox" name="is_active" id="edit_is_active">
                        <span>Active</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editTemplateModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Template</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteTemplateModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Delete Template</h2>
            <button class="modal-close" onclick="closeModal('deleteTemplateModal')">×</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete the template "<strong id="delete_template_name"></strong>"?</p>
            <p class="text-muted">This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <form method="POST" id="deleteTemplateForm">
                <input type="hidden" name="action" value="delete_template">
                <input type="hidden" name="template_id" id="delete_template_id">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteTemplateModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete Template</button>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
    if (modalId === 'createTemplateModal') {
        document.getElementById('createTemplateForm').reset();
    }
}

function editTemplate(template) {
    document.getElementById('edit_template_id').value = template.id;
    document.getElementById('edit_name').value = template.name || '';
    document.getElementById('edit_description').value = template.description || '';
    document.getElementById('edit_music_url').value = template.music_url || '';
    document.getElementById('edit_image_url').value = template.image_url || '';
    const borderColor = template.border_color || '#3b82f6';
    document.getElementById('edit_border_color').value = borderColor;
    document.getElementById('edit_border_color_text').value = borderColor;
    document.getElementById('edit_is_active').checked = template.is_active == 1;
    
    // Show preview
    const imagePreview = document.getElementById('edit_image_preview');
    
    if (template.image_url) {
        imagePreview.innerHTML = `<img src="<?php echo SITE_URL; ?>/${template.image_url}" alt="Image" style="max-width: 200px; max-height: 100px; border-radius: 4px; margin-top: 0.5rem;">`;
    } else {
        imagePreview.innerHTML = '';
    }
    
    openModal('editTemplateModal');
}

function deleteTemplate(id, name) {
    document.getElementById('delete_template_id').value = id;
    document.getElementById('delete_template_name').textContent = name;
    openModal('deleteTemplateModal');
}

// Close modals when clicking outside
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        closeModal(e.target.id);
    }
});

// Validate template form
function validateTemplateForm(event) {
    // Music and image are optional, so no validation needed
    return true;
}

// Sync color picker with text input
document.addEventListener('DOMContentLoaded', function() {
    const colorInputs = ['create_border_color', 'edit_border_color'];
    colorInputs.forEach(id => {
        const colorPicker = document.getElementById(id);
        const textInput = document.getElementById(id + '_text');
        if (colorPicker && textInput) {
            colorPicker.addEventListener('input', function() {
                textInput.value = this.value;
            });
            textInput.addEventListener('input', function() {
                if (/^#[a-fA-F0-9]{6}$/.test(this.value)) {
                    colorPicker.value = this.value;
                }
            });
        }
    });
});
</script>

<?php include 'includes/admin-footer.php'; ?>

