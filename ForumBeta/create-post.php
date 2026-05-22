<?php
// Start output buffering to prevent headers already sent errors
ob_start();

require_once '../config/config.php';
require_once __DIR__ . '/includes/forum_functions.php';

// Only authorized users (students/managers/admins) can post
require_login();
if (!canStudentPost()) {
    ob_clean();
    header('Location: index.php?error=no_permission');
    exit();
}

$user_id = $_SESSION['user_id'];
$page_title = __('forum_create_post', 'Create Post');
$error_message = '';
$success_message = '';
$current_user = $db->fetchOne("SELECT role FROM users WHERE id = ?", [$user_id]) ?? ['role' => 'student'];
$user_role = $current_user['role'] ?? 'student';
$is_staff = in_array($user_role, ['admin', 'manager', 'forum_moderator'], true);

// Get student's level and materials
$level_id = getStudentLevel($user_id);
$materials = [];

// For admins, get all levels for selection
$all_levels = [];
if ($is_staff) {
    try {
        $all_levels = $db->fetchAll("SELECT id, name FROM levels WHERE is_active = 1 ORDER BY order_index, name");
    } catch (Exception $e) {
        error_log("Failed to get levels: " . $e->getMessage());
        $all_levels = [];
    }
} else {
    // For students, get materials based on their level
    $materials = getMaterials($level_id);
}

$require_material = !$is_staff;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title'] ?? '');
    $content = sanitize_input($_POST['content'] ?? '');
    $material_id = (int)($_POST['material_id'] ?? 0);
    $chapter_id = (int)($_POST['chapter_id'] ?? 0);
    
    if (empty($title)) {
        $error_message = 'Title is required.';
    } elseif (strlen($title) > 500) {
        $error_message = 'Title is too long (max 500 characters).';
    } elseif ($require_material && $material_id <= 0) {
        $error_message = 'Please select a material.';
    } else {
        try {
            global $db;
            
            $media_items = [];
            
            // Handle multiple image uploads (max 5)
            if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
                $image_count = count($_FILES['images']['name']);
                if ($image_count > 5) {
                    $error_message = 'Maximum 5 images allowed.';
                } else {
                    // Get sort order from POST data (JSON array of indices)
                    $image_order = isset($_POST['image_order']) ? json_decode($_POST['image_order'], true) : [];
                    if (!is_array($image_order)) {
                        $image_order = [];
                    }
                    
                    for ($i = 0; $i < $image_count; $i++) {
                        if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                            try {
                                // Create file array for this image
                                $file = [
                                    'name' => $_FILES['images']['name'][$i],
                                    'type' => $_FILES['images']['type'][$i],
                                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                                    'error' => $_FILES['images']['error'][$i],
                                    'size' => $_FILES['images']['size'][$i]
                                ];
                                
                                $upload_result = uploadForumImage($file, 'post');
                                if ($upload_result['success']) {
                                    // Determine sort order - image_order contains the desired order indices
                                    // If image_order is [2,0,1], it means: file[0] should be at position 2, file[1] at 0, file[2] at 1
                                    // So we use $i as the sort_order (the order they appear in the array after reordering)
                                    // Actually, image_order is just [0,1,2...] representing the current order
                                    // So we can use $i directly, or use image_order[$i] if it exists
                                    $sort_order = isset($image_order[$i]) && is_numeric($image_order[$i]) ? (int)$image_order[$i] : $i;
                                    $media_items[] = [
                                        'media_type' => 'image',
                                        'file_path' => $upload_result['path'],
                                        'sort_order' => $sort_order
                                    ];
                                } else {
                                    $error_message = $upload_result['message'] ?? 'Failed to upload image.';
                                    break;
                                }
                            } catch (Exception $e) {
                                $error_message = 'Image upload error: ' . $e->getMessage();
                                error_log("Image upload error: " . $e->getMessage());
                                break;
                            }
                        } elseif ($_FILES['images']['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                            // Handle other upload errors
                            $upload_errors = [
                                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                                UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
                            ];
                            $error_code = $_FILES['images']['error'][$i];
                            $error_message = $upload_errors[$error_code] ?? 'Unknown upload error';
                            break;
                        }
                    }
                }
            }
            
            // Handle PDF upload
            if (empty($error_message) && isset($_FILES['pdf']) && $_FILES['pdf']['error'] === UPLOAD_ERR_OK) {
                try {
                    $upload_result = uploadForumPDF($_FILES['pdf'], 'post');
                    if ($upload_result['success']) {
                        // PDF gets sort_order after all images
                        $pdf_sort_order = count($media_items);
                        $media_items[] = [
                            'media_type' => 'pdf',
                            'file_path' => $upload_result['path'],
                            'sort_order' => $pdf_sort_order
                        ];
                    } else {
                        $error_message = $upload_result['message'] ?? 'Failed to upload PDF.';
                    }
                } catch (Exception $e) {
                    $error_message = 'PDF upload error: ' . $e->getMessage();
                    error_log("PDF upload error: " . $e->getMessage());
                }
            } elseif (isset($_FILES['pdf']) && $_FILES['pdf']['error'] !== UPLOAD_ERR_NO_FILE) {
                // Handle other PDF upload errors
                $upload_errors = [
                    UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
                    UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
                    UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                    UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                    UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                    UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
                ];
                $error_code = $_FILES['pdf']['error'];
                $error_message = $upload_errors[$error_code] ?? 'Unknown upload error';
            }
            
            if (empty($error_message)) {
                // Validate chapter_id - set to NULL if 0
                $chapter_id = $chapter_id > 0 ? $chapter_id : null;
                $material_id = $material_id > 0 ? $material_id : null;
                
                // Create post with pending status (requires admin approval)
                // Note: image_path is kept for backward compatibility but can be null
                $post_status = $is_staff ? 'approved' : 'pending';
                $db->query("INSERT INTO forum_posts (user_id, title, content, image_path, material_id, chapter_id, status, upvotes_count, replies_count) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0)", 
                           [$user_id, $title, $content, null, $material_id, $chapter_id, $post_status]);
                
                $post_id = $db->lastInsertId();
                
                if ($post_id) {
                    // Save media items if any
                    if (!empty($media_items)) {
                        $save_result = savePostMedia($post_id, $media_items);
                        if (!$save_result['success']) {
                            // Post was created but media failed - log error but don't block
                            error_log("Failed to save media for post $post_id: " . ($save_result['message'] ?? 'Unknown error'));
                        }
                    }
                    
                    // Clear any output before redirect
                    ob_clean();
                    header('Location: index.php?message=post_created');
                    exit();
                } else {
                    throw new Exception('Failed to get post ID after insertion. Post may not have been created.');
                }
            }
        } catch (PDOException $e) {
            // Database-specific errors
            $error_code = $e->getCode();
            $error_msg = $e->getMessage();
            
            error_log("Post creation PDO error: " . $error_msg);
            error_log("Error code: " . $error_code);
            error_log("SQL State: " . $e->errorInfo[0] ?? 'unknown');
            
            // Check for specific error codes
            if (strpos($error_msg, "doesn't exist") !== false || 
                strpos($error_msg, "Unknown table") !== false ||
                $e->errorInfo[0] == '42S02') {
                $error_message = 'Database table "forum_posts" does not exist. Please run the SQL migration file: ForumBeta/database/forum_tables.sql';
            } elseif (strpos($error_msg, "foreign key constraint") !== false) {
                $error_message = 'Invalid material or chapter selected. Please select a valid material.';
            } else {
                // Show detailed error in development, generic in production
                if (ini_get('display_errors')) {
                    $error_message = 'Database error: ' . $error_msg;
                } else {
                    $error_message = 'Failed to create post. Please check that the database tables are set up correctly.';
                }
            }
        } catch (Exception $e) {
            $error_message = 'Failed to create post: ' . $e->getMessage();
            error_log("Post creation error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
        } catch (Error $e) {
            $error_message = 'Failed to create post: ' . $e->getMessage();
            error_log("Post creation fatal error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
        }
    }
}

include __DIR__ . '/includes/forum-header.php';
?>

<div class="forum-container">
    <?php include __DIR__ . '/includes/forum-sidebar.php'; ?>
    
    <main class="forum-main">
        <div class="forum-form">
            <h1 style="margin-bottom: 24px; color: var(--reddit-text); font-size: 24px; font-weight: 600;"><?php _e('forum_create_post', 'Create Post'); ?></h1>
            
            <?php if ($error_message): ?>
                <div style="background: rgba(255, 69, 0, 0.1); border: 1px solid #ff4500; color: #ff4500; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="forum-form-group">
                    <label class="forum-form-label" for="title">Title *</label>
                    <input type="text" 
                           id="title" 
                           name="title" 
                           class="forum-form-input" 
                           required 
                           maxlength="500"
                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                           placeholder="Enter post title">
                </div>
                
                <div class="forum-form-group">
                    <label class="forum-form-label" for="content">Content</label>
                    <textarea id="content" 
                              name="content" 
                              class="forum-form-textarea" 
                              rows="6"
                              placeholder="Enter post content (optional)"><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                </div>
                
                <?php if ($is_staff): ?>
                    <!-- Level selection for admins -->
                    <?php 
                    $selected_level_id = isset($_POST['level_id']) ? (int)$_POST['level_id'] : 0;
                    if ($selected_level_id > 0) {
                        $materials = getMaterials($selected_level_id);
                    }
                    ?>
                    <div class="forum-form-group">
                        <label class="forum-form-label" for="level_id">Level *</label>
                        <select id="level_id" 
                                name="level_id" 
                                class="forum-form-select" 
                                required
                                onchange="loadMaterials(this.value)">
                            <option value="">Select Level</option>
                            <?php foreach ($all_levels as $level): ?>
                                <option value="<?php echo $level['id']; ?>" 
                                        <?php echo ($selected_level_id == $level['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($level['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                
                <div class="forum-form-group">
                    <label class="forum-form-label" for="material_id">
                        Material <?php echo $require_material ? '*' : '(Optional)'; ?>
                    </label>
                    <select id="material_id" 
                            name="material_id" 
                            class="forum-form-select" 
                            <?php echo $require_material ? 'required' : ''; ?>
                            <?php if ($is_staff && !$selected_level_id): ?>disabled<?php endif; ?>
                            onchange="loadChapters(this.value)">
                        <option value=""><?php echo ($is_staff && !$selected_level_id) ? 'Select Level first' : 'Select Material'; ?></option>
                        <?php if ($is_staff && $selected_level_id): ?>
                            <?php foreach ($materials as $material): ?>
                                <option value="<?php echo $material['id']; ?>" 
                                        <?php echo (isset($_POST['material_id']) && $_POST['material_id'] == $material['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($material['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php elseif (!$is_staff): ?>
                            <?php foreach ($materials as $material): ?>
                                <option value="<?php echo $material['id']; ?>" 
                                        <?php echo (isset($_POST['material_id']) && $_POST['material_id'] == $material['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($material['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <?php if (!$require_material): ?>
                        <small class="text-muted">Admins can leave this empty.</small>
                    <?php endif; ?>
                </div>
                
                <div class="forum-form-group">
                    <label class="forum-form-label" for="chapter_id">Chapter (Optional)</label>
                    <select id="chapter_id" 
                            name="chapter_id" 
                            class="forum-form-select">
                        <option value="">Select Chapter</option>
                    </select>
                </div>
                
                <div class="forum-form-group">
                    <label class="forum-form-label" for="images">Images (Optional, Max 5)</label>
                    <input type="file" 
                           id="images" 
                           name="images[]" 
                           class="forum-form-file" 
                           accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                           multiple
                           onchange="handleImageSelection(this)">
                    <div id="imagesPreview" class="forum-images-preview"></div>
                    <input type="hidden" id="image_order" name="image_order" value="">
                </div>
                
                <div class="forum-form-group">
                    <label class="forum-form-label" for="pdf">PDF Document (Optional)</label>
                    <input type="file" 
                           id="pdf" 
                           name="pdf" 
                           class="forum-form-file" 
                           accept="application/pdf"
                           onchange="handlePDFSelection(this)">
                    <div id="pdfPreview" class="forum-pdf-preview"></div>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 8px;">
                    <button type="submit" class="forum-btn forum-btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        Submit Post
                    </button>
                    <a href="index.php" class="forum-btn forum-btn-secondary">Cancel</a>
                </div>
            </form>
            
            <div style="margin-top: 24px; padding: 12px; background: var(--reddit-hover); border-radius: 4px; font-size: 12px; color: var(--reddit-text-muted);">
                <strong><?php _e('forum_note', 'Note:'); ?></strong> <?php _e('forum_post_approval_note', 'Your post will be submitted for admin approval before appearing on the forum.'); ?>
            </div>
        </div>
    </main>
    
    <?php include __DIR__ . '/includes/forum-rightbar.php'; ?>
</div>

<div id="postSubmissionOverlay" class="forum-loading-overlay" aria-hidden="true">
    <div class="forum-loading-modal" role="alert" aria-live="assertive">
        <div class="forum-loading-spinner" aria-hidden="true"></div>
        <p class="forum-loading-text">Submitting your post...</p>
    </div>
</div>

<style>
    .forum-loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.45);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        padding: 16px;
        backdrop-filter: blur(1px);
    }

    .forum-loading-overlay.is-visible {
        display: flex;
    }

    .forum-loading-modal {
        background: var(--reddit-card, #1a1a1b);
        color: var(--reddit-text, #ffffff);
        padding: 24px 32px;
        border-radius: 12px;
        box-shadow: 0 24px 48px rgba(0, 0, 0, 0.35);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 16px;
        max-width: 320px;
        width: 100%;
        text-align: center;
    }

    .forum-loading-spinner {
        width: 48px;
        height: 48px;
        border: 4px solid rgba(255, 255, 255, 0.25);
        border-top-color: var(--reddit-button, #ff4500);
        border-radius: 50%;
        animation: forum-loading-spin 0.9s linear infinite;
    }

    @keyframes forum-loading-spin {
        to {
            transform: rotate(360deg);
        }
    }

    .forum-loading-text {
        margin: 0;
        font-size: 16px;
        font-weight: 500;
        letter-spacing: 0.3px;
    }
</style>

<script>
    function loadMaterials(levelId) {
        const materialSelect = document.getElementById('material_id');
        const chapterSelect = document.getElementById('chapter_id');
        
        // Reset materials and chapters
        materialSelect.innerHTML = '<option value="">Loading...</option>';
        materialSelect.disabled = true;
        chapterSelect.innerHTML = '<option value="">Select Chapter</option>';
        chapterSelect.disabled = true;
        
        if (!levelId) {
            materialSelect.innerHTML = '<option value="">Select Level first</option>';
            materialSelect.disabled = true;
            return;
        }
        
        fetch(`api/get-materials.php?level_id=${levelId}`)
            .then(response => {
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    return response.text().then(text => {
                        console.error('Non-JSON response:', text);
                        throw new Error('Server returned non-JSON response');
                    });
                }
                return response.json();
            })
            .then(data => {
                materialSelect.innerHTML = '<option value="">Select Material</option>';
                if (data.success && data.materials) {
                    data.materials.forEach(material => {
                        const option = document.createElement('option');
                        option.value = material.id;
                        option.textContent = material.name;
                        materialSelect.appendChild(option);
                    });
                    materialSelect.disabled = false;
                } else {
                    console.error('API returned error:', data);
                    materialSelect.innerHTML = '<option value="">No materials found</option>';
                    materialSelect.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error loading materials:', error);
                materialSelect.innerHTML = '<option value="">Error loading materials</option>';
                materialSelect.disabled = false;
            });
    }
    
    function loadChapters(materialId) {
        const chapterSelect = document.getElementById('chapter_id');
        chapterSelect.innerHTML = '<option value="">Loading...</option>';
        chapterSelect.disabled = true;
        
        if (!materialId) {
            chapterSelect.innerHTML = '<option value="">Select Chapter</option>';
            chapterSelect.disabled = false;
            return;
        }
        
        fetch(`api/get-chapters.php?material_id=${materialId}`)
            .then(response => {
                // Check if response is actually JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    return response.text().then(text => {
                        console.error('Non-JSON response:', text);
                        throw new Error('Server returned non-JSON response');
                    });
                }
                return response.json();
            })
            .then(data => {
                chapterSelect.innerHTML = '<option value="">Select Chapter</option>';
                chapterSelect.disabled = false;
                if (data.success && data.chapters) {
                    data.chapters.forEach(chapter => {
                        const option = document.createElement('option');
                        option.value = chapter.id;
                        option.textContent = chapter.name;
                        chapterSelect.appendChild(option);
                    });
                } else {
                    console.error('API returned error:', data);
                    chapterSelect.innerHTML = '<option value="">No chapters found</option>';
                }
            })
            .catch(error => {
                console.error('Error loading chapters:', error);
                chapterSelect.innerHTML = '<option value="">Error loading chapters</option>';
                chapterSelect.disabled = false;
            });
    }
    
    let selectedImages = [];
    let selectedPDF = null;
    const postSubmissionOverlay = document.getElementById('postSubmissionOverlay');
    
    function showLoadingOverlay() {
        if (!postSubmissionOverlay) return;
        postSubmissionOverlay.classList.add('is-visible');
        postSubmissionOverlay.setAttribute('aria-hidden', 'false');
    }
    
    function hideLoadingOverlay() {
        if (!postSubmissionOverlay) return;
        postSubmissionOverlay.classList.remove('is-visible');
        postSubmissionOverlay.setAttribute('aria-hidden', 'true');
    }
    
    function handleImageSelection(input) {
        const files = Array.from(input.files);
        
        // Limit to 5 images
        if (selectedImages.length + files.length > 5) {
            alert('Maximum 5 images allowed. Only the first ' + (5 - selectedImages.length) + ' will be added.');
            files.splice(5 - selectedImages.length);
        }
        
        // Add new images
        files.forEach((file, index) => {
            if (selectedImages.length >= 5) return;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                selectedImages.push({
                    file: file,
                    preview: e.target.result,
                    order: selectedImages.length
                });
                updateImagePreview();
            };
            reader.readAsDataURL(file);
        });
        
        // Clear input to allow selecting same files again
        input.value = '';
    }
    
    function updateImagePreview() {
        const preview = document.getElementById('imagesPreview');
        preview.innerHTML = '';
        
        if (selectedImages.length === 0) {
            return;
        }
        
        selectedImages.forEach((imgData, index) => {
            const container = document.createElement('div');
            container.className = 'forum-image-preview-item';
            container.dataset.index = index;
            
            container.innerHTML = `
                <div class="forum-image-preview-number">${index + 1}</div>
                <img src="${imgData.preview}" alt="Preview ${index + 1}" class="forum-image-preview-thumb">
                <div class="forum-image-preview-controls">
                    <button type="button" class="forum-image-preview-btn forum-image-preview-up" onclick="moveImageUp(${index})" ${index === 0 ? 'disabled' : ''} title="Move up">
                        <i class="fas fa-arrow-up"></i>
                    </button>
                    <button type="button" class="forum-image-preview-btn forum-image-preview-down" onclick="moveImageDown(${index})" ${index === selectedImages.length - 1 ? 'disabled' : ''} title="Move down">
                        <i class="fas fa-arrow-down"></i>
                    </button>
                    <button type="button" class="forum-image-preview-btn forum-image-preview-remove" onclick="removeImage(${index})" title="Remove">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            preview.appendChild(container);
        });
        
        updateImageOrder();
    }
    
    function moveImageUp(index) {
        if (index === 0) return;
        [selectedImages[index], selectedImages[index - 1]] = [selectedImages[index - 1], selectedImages[index]];
        updateImagePreview();
    }
    
    function moveImageDown(index) {
        if (index === selectedImages.length - 1) return;
        [selectedImages[index], selectedImages[index + 1]] = [selectedImages[index + 1], selectedImages[index]];
        updateImagePreview();
    }
    
    function removeImage(index) {
        selectedImages.splice(index, 1);
        updateImagePreview();
    }
    
    function updateImageOrder() {
        const order = selectedImages.map((img, index) => index);
        document.getElementById('image_order').value = JSON.stringify(order);
    }
    
    function handlePDFSelection(input) {
        const file = input.files[0];
        const preview = document.getElementById('pdfPreview');
        
        if (file) {
            if (file.type !== 'application/pdf') {
                alert('Please select a PDF file.');
                input.value = '';
                return;
            }
            
            selectedPDF = file;
            preview.innerHTML = `
                <div class="forum-pdf-preview-item">
                    <i class="fas fa-file-pdf" style="font-size: 24px; color: #dc3545; margin-right: 8px;"></i>
                    <span class="forum-pdf-preview-name">${file.name}</span>
                    <button type="button" class="forum-pdf-preview-remove" onclick="removePDF()" title="Remove">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        } else {
            selectedPDF = null;
            preview.innerHTML = '';
        }
    }
    
    function removePDF() {
        selectedPDF = null;
        document.getElementById('pdf').value = '';
        document.getElementById('pdfPreview').innerHTML = '';
    }
    
    // Update form submission to handle file ordering
    document.addEventListener('DOMContentLoaded', function() {
        // If admin has pre-selected level, materials are already loaded server-side
        <?php if ($is_staff && $selected_level_id > 0): ?>
        const materialSelect = document.getElementById('material_id');
        if (materialSelect) {
            materialSelect.disabled = false;
            // If material is also pre-selected, load chapters
            <?php if (isset($_POST['material_id']) && $_POST['material_id'] > 0): ?>
            loadChapters(<?php echo (int)$_POST['material_id']; ?>);
            <?php endif; ?>
        }
        <?php endif; ?>
        
        const form = document.querySelector('form[method="POST"]');
        if (form) {
            // Create hidden file inputs that will be populated on submit
            const imagesInput = document.getElementById('images');
            const pdfInput = document.getElementById('pdf');
            
            form.addEventListener('submit', function(e) {
                // Update image order before submission
                updateImageOrder();
                showLoadingOverlay();
                
                // If we have selected images/PDF in memory, we need to create a new form submission
                // Since we can't programmatically set file inputs, we'll use a DataTransfer approach
                if (selectedImages.length > 0 || selectedPDF) {
                    e.preventDefault();
                    
                    // Create FormData from the form
                    const formData = new FormData(form);
                    
                    // Remove the original file inputs
                    formData.delete('images[]');
                    formData.delete('pdf');
                    
                    // Add images in the correct order
                    selectedImages.forEach((imgData) => {
                        formData.append('images[]', imgData.file);
                    });
                    
                    // Add PDF if selected
                    if (selectedPDF) {
                        formData.append('pdf', selectedPDF);
                    }
                    
                    // Submit via fetch
                    let shouldHideOverlay = true;
                    fetch(form.action || window.location.href, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => {
                        if (response.redirected) {
                            shouldHideOverlay = false;
                            window.location.href = response.url;
                            return null;
                        } else {
                            return response.text();
                        }
                    })
                    .then(html => {
                        if (html) {
                            // If there's an error, show it
                            const parser = new DOMParser();
                            const doc = parser.parseFromString(html, 'text/html');
                            const errorDiv = doc.querySelector('[style*="background: rgba(255, 69, 0"]');
                            if (errorDiv) {
                                alert(errorDiv.textContent.trim());
                            } else {
                                shouldHideOverlay = false;
                                // Reload page to show success
                                window.location.reload();
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while submitting the form.');
                    })
                    .finally(() => {
                        if (shouldHideOverlay) {
                            hideLoadingOverlay();
                        }
                    });
                }
                // If no images/PDF selected via JavaScript, let form submit normally
            });
        }
    });
</script>

<?php include __DIR__ . '/includes/forum-footer.php'; ?>

