<?php
// Create Post Modal Component
// This modal replaces the separate create-post.php page

if (!defined('CREATE_POST_MODAL_INCLUDED')) {
    define('CREATE_POST_MODAL_INCLUDED', true);
    
    $user_id = $_SESSION['user_id'] ?? null;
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
?>

<!-- Create Post Modal -->
<div id="createPostModal" class="forum-create-modal" aria-hidden="true" role="dialog" aria-labelledby="createPostModalTitle">
    <div class="forum-create-modal-overlay" onclick="closeCreatePostModal()"></div>
    <div class="forum-create-modal-content">
        <div class="forum-create-modal-header">
            <h2 id="createPostModalTitle" class="forum-create-modal-title">
                <i class="fas fa-edit"></i>
                <?php _e('forum_create_new_post', 'Create New Post'); ?>
            </h2>
            <button class="forum-create-modal-close" onclick="closeCreatePostModal()" aria-label="<?php _e('forum_close_modal', 'Close modal'); ?>">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="createPostForm" method="POST" action="create-post.php" enctype="multipart/form-data" class="forum-create-form">
            <div class="forum-create-form-body">
                <!-- Error/Success Messages -->
                <div id="createPostError" class="forum-create-message forum-create-error" style="display: none;"></div>
                <div id="createPostSuccess" class="forum-create-message forum-create-success" style="display: none;"></div>
                
                <!-- Basic Fields (Always Visible) -->
                <div class="forum-create-section">
                    <div class="forum-create-field">
                        <label for="modal_title" class="forum-create-label">
                            <?php _e('forum_title', 'Title'); ?> <span class="forum-create-required">*</span>
                        </label>
                        <input type="text" 
                               id="modal_title" 
                               name="title" 
                               class="forum-create-input" 
                               required 
                               maxlength="500"
                               placeholder="<?php _e('forum_title_placeholder', 'What\'s on your mind?'); ?>"
                               autocomplete="off">
                        <div class="forum-create-char-count">
                            <span id="titleCharCount">0</span>/500
                        </div>
                    </div>
                    
                    <div class="forum-create-field">
                        <label for="modal_content" class="forum-create-label">
                            <?php _e('forum_content', 'Content'); ?> <span class="forum-create-optional">(<?php _e('forum_optional', 'Optional'); ?>)</span>
                        </label>
                        <textarea id="modal_content" 
                                  name="content" 
                                  class="forum-create-textarea" 
                                  rows="4"
                                  placeholder="<?php _e('forum_content_placeholder', 'Add more details...'); ?>"></textarea>
                    </div>
                    
                    <?php if ($is_staff): ?>
                    <div class="forum-create-field">
                        <label for="modal_level_id" class="forum-create-label">
                            <?php _e('forum_level', 'Level'); ?> <span class="forum-create-required">*</span>
                        </label>
                        <select id="modal_level_id" 
                                name="level_id" 
                                class="forum-create-select" 
                                required
                                onchange="loadMaterialsModal(this.value)">
                            <option value=""><?php _e('forum_select_level', 'Select Level'); ?></option>
                            <?php foreach ($all_levels as $level): ?>
                                <option value="<?php echo $level['id']; ?>">
                                    <?php echo htmlspecialchars($level['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div class="forum-create-field">
                        <label for="modal_material_id" class="forum-create-label">
                            <?php _e('forum_material', 'Material'); ?> <?php echo $require_material ? '<span class="forum-create-required">*</span>' : '<span class="forum-create-optional">(' . __('forum_optional', 'Optional') . ')</span>'; ?>
                        </label>
                        <select id="modal_material_id" 
                                name="material_id" 
                                class="forum-create-select" 
                                <?php echo $require_material ? 'required' : ''; ?>
                                <?php if ($is_staff): ?>disabled<?php endif; ?>
                                onchange="loadChaptersModal(this.value)">
                            <option value=""><?php echo $is_staff ? __('forum_select_level_first', 'Select Level first') : __('forum_select_material', 'Select Material'); ?></option>
                            <?php if (!$is_staff): ?>
                                <?php foreach ($materials as $material): ?>
                                    <option value="<?php echo $material['id']; ?>">
                                        <?php echo htmlspecialchars($material['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Advanced Options (Collapsible) -->
                <div class="forum-create-advanced">
                    <button type="button" class="forum-create-advanced-toggle" onclick="toggleAdvancedOptions()">
                        <i class="fas fa-cog"></i>
                        <span><?php _e('forum_advanced_options', 'Advanced Options'); ?></span>
                        <i class="fas fa-chevron-down forum-create-chevron"></i>
                    </button>
                    
                    <div class="forum-create-advanced-content" id="advancedOptionsContent">
                        <div class="forum-create-field">
                            <label for="modal_chapter_id" class="forum-create-label">
                                <?php _e('forum_chapter', 'Chapter'); ?> <span class="forum-create-optional">(<?php _e('forum_optional', 'Optional'); ?>)</span>
                            </label>
                            <select id="modal_chapter_id" 
                                    name="chapter_id" 
                                    class="forum-create-select">
                                <option value=""><?php _e('forum_select_chapter', 'Select Chapter'); ?></option>
                            </select>
                        </div>
                        
                        <div class="forum-create-field">
                            <label class="forum-create-label">
                                <i class="fas fa-images"></i>
                                <?php _e('forum_images', 'Images'); ?> <span class="forum-create-optional">(<?php _e('forum_optional_max_5', 'Optional, Max 5'); ?>)</span>
                            </label>
                            <div class="forum-create-upload-area" id="imageUploadArea" 
                                 ondrop="handleImageDrop(event)" 
                                 ondragover="handleDragOver(event)" 
                                 ondragleave="handleDragLeave(event)">
                                <input type="file" 
                                       id="modal_images" 
                                       name="images[]" 
                                       class="forum-create-file-input" 
                                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                                       multiple
                                       onchange="handleImageSelectionModal(this)">
                                <div class="forum-create-upload-placeholder">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <span><?php _e('forum_click_upload_drag', 'Click to upload or drag & drop'); ?></span>
                                    <small><?php _e('forum_up_to_5_images', 'Up to 5 images'); ?></small>
                                </div>
                            </div>
                            <div id="imagesPreviewModal" class="forum-create-images-preview"></div>
                            <input type="hidden" id="image_order_modal" name="image_order" value="">
                        </div>
                        
                        <div class="forum-create-field">
                            <label class="forum-create-label">
                                <i class="fas fa-file-pdf"></i>
                                <?php _e('forum_pdf_document', 'PDF Document'); ?> <span class="forum-create-optional">(<?php _e('forum_optional', 'Optional'); ?>)</span>
                            </label>
                            <div class="forum-create-upload-area" id="pdfUploadArea">
                                <input type="file" 
                                       id="modal_pdf" 
                                       name="pdf" 
                                       class="forum-create-file-input" 
                                       accept="application/pdf"
                                       onchange="handlePDFSelectionModal(this)">
                                <div class="forum-create-upload-placeholder">
                                    <i class="fas fa-file-pdf"></i>
                                    <span><?php _e('forum_click_upload_pdf', 'Click to upload PDF'); ?></span>
                                </div>
                            </div>
                            <div id="pdfPreviewModal" class="forum-create-pdf-preview"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="forum-create-modal-footer">
                <button type="button" class="forum-create-btn forum-create-btn-secondary" onclick="closeCreatePostModal()">
                    <?php _e('forum_cancel', 'Cancel'); ?>
                </button>
                <button type="submit" class="forum-create-btn forum-create-btn-primary" id="submitPostBtn">
                    <i class="fas fa-paper-plane"></i>
                    <span><?php _e('forum_publish_post', 'Publish Post'); ?></span>
                    <div class="forum-create-spinner" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                </button>
            </div>
        </form>
        
        <div class="forum-create-note">
            <i class="fas fa-info-circle"></i>
            <span><?php _e('forum_post_approval_note', 'Your post will be submitted for admin approval before appearing on the forum.'); ?></span>
        </div>
    </div>
</div>

<style>
/* Create Post Modal Styles */
.forum-create-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 10000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    opacity: 0;
    transition: opacity 0.2s ease;
}

.forum-create-modal.active {
    display: flex;
    opacity: 1;
}

.forum-create-modal-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
}

.forum-create-modal-content {
    position: relative;
    background: var(--reddit-card, #1a1a1b);
    border: 1px solid var(--reddit-border, #343536);
    border-radius: 16px;
    width: 100%;
    max-width: 680px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
    z-index: 1;
    animation: forum-modal-slide-up 0.3s ease;
}

@keyframes forum-modal-slide-up {
    from {
        transform: translateY(20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.forum-create-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    border-bottom: 1px solid var(--reddit-border, #343536);
}

.forum-create-modal-title {
    margin: 0;
    font-size: 20px;
    font-weight: 600;
    color: var(--reddit-text, #d7dadc);
    display: flex;
    align-items: center;
    gap: 10px;
}

.forum-create-modal-title i {
    color: var(--reddit-button, #ff4500);
}

.forum-create-modal-close {
    background: none;
    border: none;
    color: var(--reddit-text-muted, #818384);
    font-size: 20px;
    cursor: pointer;
    padding: 8px;
    border-radius: 8px;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
}

.forum-create-modal-close:hover {
    background: var(--reddit-hover, #272729);
    color: var(--reddit-text, #d7dadc);
}

.forum-create-form {
    display: flex;
    flex-direction: column;
    flex: 1;
    overflow: hidden;
}

.forum-create-form-body {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.forum-create-form-body::-webkit-scrollbar {
    width: 8px;
}

.forum-create-form-body::-webkit-scrollbar-track {
    background: var(--reddit-card, #1a1a1b);
}

.forum-create-form-body::-webkit-scrollbar-thumb {
    background: var(--reddit-border, #343536);
    border-radius: 4px;
}

.forum-create-form-body::-webkit-scrollbar-thumb:hover {
    background: var(--reddit-text-muted, #818384);
}

.forum-create-section {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.forum-create-field {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.forum-create-label {
    font-size: 14px;
    font-weight: 600;
    color: var(--reddit-text, #d7dadc);
    display: flex;
    align-items: center;
    gap: 6px;
}

.forum-create-required {
    color: #ff4500;
}

.forum-create-optional {
    color: var(--reddit-text-muted, #818384);
    font-weight: 400;
    font-size: 12px;
}

.forum-create-input,
.forum-create-textarea,
.forum-create-select {
    background: var(--reddit-hover, #272729);
    border: 1px solid var(--reddit-border, #343536);
    border-radius: 8px;
    padding: 12px 16px;
    color: var(--reddit-text, #d7dadc);
    font-size: 14px;
    font-family: inherit;
    transition: all 0.2s ease;
    width: 100%;
}

.forum-create-input:focus,
.forum-create-textarea:focus,
.forum-create-select:focus {
    outline: none;
    border-color: var(--reddit-button, #ff4500);
    background: var(--reddit-card, #1a1a1b);
    box-shadow: 0 0 0 3px rgba(255, 69, 0, 0.1);
}

.forum-create-textarea {
    resize: vertical;
    min-height: 100px;
}

.forum-create-select {
    cursor: pointer;
}

.forum-create-char-count {
    text-align: right;
    font-size: 12px;
    color: var(--reddit-text-muted, #818384);
}

/* Advanced Options */
.forum-create-advanced {
    border-top: 1px solid var(--reddit-border, #343536);
    padding-top: 16px;
}

.forum-create-advanced-toggle {
    background: none;
    border: none;
    color: var(--reddit-text, #d7dadc);
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    padding: 12px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    transition: background 0.2s ease;
}

.forum-create-advanced-toggle:hover {
    background: var(--reddit-hover, #272729);
}

.forum-create-chevron {
    margin-left: auto;
    transition: transform 0.3s ease;
    font-size: 12px;
}

.forum-create-advanced.expanded .forum-create-chevron {
    transform: rotate(180deg);
}

.forum-create-advanced-content {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease;
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-top: 0;
}

.forum-create-advanced.expanded .forum-create-advanced-content {
    max-height: 1000px;
    margin-top: 16px;
}

/* Upload Areas */
.forum-create-upload-area {
    position: relative;
    border: 2px dashed var(--reddit-border, #343536);
    border-radius: 12px;
    padding: 32px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease;
    background: var(--reddit-hover, #272729);
}

.forum-create-upload-area:hover {
    border-color: var(--reddit-button, #ff4500);
    background: var(--reddit-card, #1a1a1b);
}

.forum-create-upload-area.drag-over {
    border-color: var(--reddit-button, #ff4500);
    background: rgba(255, 69, 0, 0.1);
    border-style: solid;
    transform: scale(1.02);
}

.forum-create-file-input {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

.forum-create-upload-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    color: var(--reddit-text-muted, #818384);
    pointer-events: none;
}

.forum-create-upload-placeholder i {
    font-size: 32px;
    color: var(--reddit-button, #ff4500);
    margin-bottom: 4px;
}

.forum-create-upload-placeholder span {
    font-size: 14px;
    font-weight: 500;
}

.forum-create-upload-placeholder small {
    font-size: 12px;
    color: var(--reddit-text-muted, #818384);
}

/* Image Preview */
.forum-create-images-preview {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 12px;
    margin-top: 12px;
}

.forum-create-image-preview-item {
    position: relative;
    aspect-ratio: 1;
    border-radius: 8px;
    overflow: hidden;
    border: 2px solid var(--reddit-border, #343536);
    background: var(--reddit-hover, #272729);
}

.forum-create-image-preview-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.forum-create-image-preview-controls {
    position: absolute;
    top: 4px;
    right: 4px;
    display: flex;
    gap: 4px;
}

.forum-create-image-preview-btn {
    background: rgba(0, 0, 0, 0.7);
    border: none;
    color: white;
    width: 28px;
    height: 28px;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    transition: background 0.2s ease;
}

.forum-create-image-preview-btn:hover:not(:disabled) {
    background: rgba(0, 0, 0, 0.9);
}

.forum-create-image-preview-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.forum-create-image-preview-number {
    position: absolute;
    top: 4px;
    left: 4px;
    background: var(--reddit-button, #ff4500);
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 600;
}

/* PDF Preview */
.forum-create-pdf-preview {
    margin-top: 12px;
}

.forum-create-pdf-preview-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: var(--reddit-hover, #272729);
    border: 1px solid var(--reddit-border, #343536);
    border-radius: 8px;
}

.forum-create-pdf-preview-item i {
    font-size: 24px;
    color: #dc3545;
}

.forum-create-pdf-preview-name {
    flex: 1;
    color: var(--reddit-text, #d7dadc);
    font-size: 14px;
}

.forum-create-pdf-preview-remove {
    background: none;
    border: none;
    color: var(--reddit-text-muted, #818384);
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 4px;
    transition: all 0.2s ease;
}

.forum-create-pdf-preview-remove:hover {
    background: var(--reddit-card, #1a1a1b);
    color: var(--reddit-text, #d7dadc);
}

/* Messages */
.forum-create-message {
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 16px;
}

.forum-create-error {
    background: rgba(255, 69, 0, 0.1);
    border: 1px solid #ff4500;
    color: #ff4500;
}

.forum-create-success {
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid #10b981;
    color: #10b981;
}

/* Footer */
.forum-create-modal-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
    padding: 20px 24px;
    border-top: 1px solid var(--reddit-border, #343536);
}

.forum-create-btn {
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
    position: relative;
}

.forum-create-btn-primary {
    background: var(--reddit-button, #ff4500);
    color: white;
}

.forum-create-btn-primary:hover:not(:disabled) {
    background: var(--reddit-button-hover, #ff5722);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(255, 69, 0, 0.3);
}

.forum-create-btn-secondary {
    background: var(--reddit-hover, #272729);
    color: var(--reddit-text, #d7dadc);
    border: 1px solid var(--reddit-border, #343536);
}

.forum-create-btn-secondary:hover {
    background: var(--reddit-card, #1a1a1b);
    border-color: var(--reddit-text-muted, #818384);
}

.forum-create-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.forum-create-spinner {
    display: inline-block;
}

.forum-create-note {
    padding: 12px 24px;
    background: var(--reddit-hover, #272729);
    border-top: 1px solid var(--reddit-border, #343536);
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
    color: var(--reddit-text-muted, #818384);
}

.forum-create-note i {
    color: var(--reddit-button, #ff4500);
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .forum-create-modal {
        align-items: flex-end;
        padding: 0;
    }
    
    .forum-create-modal-content {
        max-width: 100%;
        max-height: 95vh;
        border-radius: 16px 16px 0 0;
        margin-top: auto;
        width: 100%;
        border-left: none;
        border-right: none;
        border-bottom: none;
    }
    
    .forum-create-form-body {
        padding: 20px;
    }
    
    .forum-create-modal-header {
        padding: 16px 20px;
    }
    
    .forum-create-modal-footer {
        padding: 16px 20px;
        flex-direction: column-reverse;
    }
    
    .forum-create-btn {
        width: 100%;
        justify-content: center;
    }
    
    .forum-create-note {
        padding: 12px 20px;
    }
}
</style>

<script>
// Modal State
let selectedImagesModal = [];
let selectedPDFModal = null;
let advancedExpanded = false;

// Open/Close Modal
function openCreatePostModal() {
    const modal = document.getElementById('createPostModal');
    if (modal) {
        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        // Focus on title input
        setTimeout(() => {
            const titleInput = document.getElementById('modal_title');
            if (titleInput) titleInput.focus();
        }, 100);
    }
}

function closeCreatePostModal() {
    const modal = document.getElementById('createPostModal');
    if (modal) {
        modal.classList.remove('active');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        // Reset form
        resetCreatePostForm();
    }
}

// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('createPostModal');
        if (modal && modal.classList.contains('active')) {
            closeCreatePostModal();
        }
    }
});

// Toggle Advanced Options
function toggleAdvancedOptions() {
    const advanced = document.querySelector('.forum-create-advanced');
    advancedExpanded = !advancedExpanded;
    if (advanced) {
        if (advancedExpanded) {
            advanced.classList.add('expanded');
        } else {
            advanced.classList.remove('expanded');
        }
    }
}

// Character Counter
document.addEventListener('DOMContentLoaded', function() {
    const titleInput = document.getElementById('modal_title');
    const charCount = document.getElementById('titleCharCount');
    
    if (titleInput && charCount) {
        titleInput.addEventListener('input', function() {
            charCount.textContent = this.value.length;
            if (this.value.length > 450) {
                charCount.style.color = '#ff4500';
            } else {
                charCount.style.color = '';
            }
        });
    }
});

// Load Materials (for admins)
function loadMaterialsModal(levelId) {
    const materialSelect = document.getElementById('modal_material_id');
    const chapterSelect = document.getElementById('modal_chapter_id');
    
    if (!materialSelect) return;
    
    materialSelect.innerHTML = '<option value="">Loading...</option>';
    materialSelect.disabled = true;
    if (chapterSelect) {
        chapterSelect.innerHTML = '<option value="">Select Chapter</option>';
        chapterSelect.disabled = true;
    }
    
    if (!levelId) {
        materialSelect.innerHTML = '<option value="">Select Level first</option>';
        materialSelect.disabled = true;
        return;
    }
    
    fetch(`api/get-materials.php?level_id=${levelId}`)
        .then(response => response.json())
        .then(data => {
            materialSelect.innerHTML = '<option value="">Select Material</option>';
            if (data.success && data.materials) {
                data.materials.forEach(material => {
                    const option = document.createElement('option');
                    option.value = material.id;
                    option.textContent = material.name;
                    materialSelect.appendChild(option);
                });
            }
            materialSelect.disabled = false;
        })
        .catch(error => {
            console.error('Error loading materials:', error);
            materialSelect.innerHTML = '<option value="">Error loading materials</option>';
            materialSelect.disabled = false;
        });
}

// Load Chapters
function loadChaptersModal(materialId) {
    const chapterSelect = document.getElementById('modal_chapter_id');
    if (!chapterSelect) return;
    
    chapterSelect.innerHTML = '<option value="">Loading...</option>';
    chapterSelect.disabled = true;
    
    if (!materialId) {
        chapterSelect.innerHTML = '<option value="">Select Chapter</option>';
        chapterSelect.disabled = false;
        return;
    }
    
    fetch(`api/get-chapters.php?material_id=${materialId}`)
        .then(response => response.json())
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
            }
        })
        .catch(error => {
            console.error('Error loading chapters:', error);
            chapterSelect.innerHTML = '<option value="">Error loading chapters</option>';
            chapterSelect.disabled = false;
        });
}

// Drag and Drop Handlers
function handleDragOver(e) {
    e.preventDefault();
    e.stopPropagation();
    const area = e.currentTarget;
    if (area) area.classList.add('drag-over');
}

function handleDragLeave(e) {
    e.preventDefault();
    e.stopPropagation();
    const area = e.currentTarget;
    if (area) area.classList.remove('drag-over');
}

function handleImageDrop(e) {
    e.preventDefault();
    e.stopPropagation();
    const area = e.currentTarget;
    if (area) area.classList.remove('drag-over');
    
    const files = Array.from(e.dataTransfer.files).filter(file => 
        file.type.startsWith('image/')
    );
    
    if (files.length === 0) {
        showModalError('<?php echo addslashes(__('forum_drop_images_only', 'Please drop image files only.')); ?>');
        return;
    }
    
    processImageFiles(files);
}

// Image Selection
function handleImageSelectionModal(input) {
    const files = Array.from(input.files);
    processImageFiles(files);
    input.value = '';
}

function processImageFiles(files) {
    if (selectedImagesModal.length + files.length > 5) {
        showModalError('<?php echo addslashes(__('forum_max_5_images', 'Maximum 5 images allowed. Only the first')); ?> ' + (5 - selectedImagesModal.length) + ' <?php echo addslashes(__('forum_will_be_added', 'will be added.')); ?>');
        files.splice(5 - selectedImagesModal.length);
    }
    
    files.forEach((file) => {
        if (selectedImagesModal.length >= 5) return;
        
        const reader = new FileReader();
        reader.onload = function(e) {
            selectedImagesModal.push({
                file: file,
                preview: e.target.result,
                order: selectedImagesModal.length
            });
            updateImagePreviewModal();
        };
        reader.readAsDataURL(file);
    });
}

function updateImagePreviewModal() {
    const preview = document.getElementById('imagesPreviewModal');
    if (!preview) return;
    
    preview.innerHTML = '';
    
    if (selectedImagesModal.length === 0) {
        return;
    }
    
    selectedImagesModal.forEach((imgData, index) => {
        const container = document.createElement('div');
        container.className = 'forum-create-image-preview-item';
        
        container.innerHTML = `
            <div class="forum-create-image-preview-number">${index + 1}</div>
            <img src="${imgData.preview}" alt="Preview ${index + 1}">
            <div class="forum-create-image-preview-controls">
                <button type="button" class="forum-create-image-preview-btn" onclick="moveImageUpModal(${index})" ${index === 0 ? 'disabled' : ''} title="<?php echo addslashes(__('forum_move_up', 'Move up')); ?>">
                    <i class="fas fa-arrow-up"></i>
                </button>
                <button type="button" class="forum-create-image-preview-btn" onclick="moveImageDownModal(${index})" ${index === selectedImagesModal.length - 1 ? 'disabled' : ''} title="<?php echo addslashes(__('forum_move_down', 'Move down')); ?>">
                    <i class="fas fa-arrow-down"></i>
                </button>
                <button type="button" class="forum-create-image-preview-btn" onclick="removeImageModal(${index})" title="<?php echo addslashes(__('forum_remove', 'Remove')); ?>">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        preview.appendChild(container);
    });
    
    updateImageOrderModal();
}

function moveImageUpModal(index) {
    if (index === 0) return;
    [selectedImagesModal[index], selectedImagesModal[index - 1]] = [selectedImagesModal[index - 1], selectedImagesModal[index]];
    updateImagePreviewModal();
}

function moveImageDownModal(index) {
    if (index === selectedImagesModal.length - 1) return;
    [selectedImagesModal[index], selectedImagesModal[index + 1]] = [selectedImagesModal[index + 1], selectedImagesModal[index]];
    updateImagePreviewModal();
}

function removeImageModal(index) {
    selectedImagesModal.splice(index, 1);
    updateImagePreviewModal();
}

function updateImageOrderModal() {
    const order = selectedImagesModal.map((img, index) => index);
    const orderInput = document.getElementById('image_order_modal');
    if (orderInput) {
        orderInput.value = JSON.stringify(order);
    }
}

// PDF Selection
function handlePDFSelectionModal(input) {
    const file = input.files[0];
    const preview = document.getElementById('pdfPreviewModal');
    
    if (!preview) return;
    
    if (file) {
        if (file.type !== 'application/pdf') {
            showModalError('<?php echo addslashes(__('forum_select_pdf_file', 'Please select a PDF file.')); ?>');
            input.value = '';
            return;
        }
        
        selectedPDFModal = file;
        preview.innerHTML = `
            <div class="forum-create-pdf-preview-item">
                <i class="fas fa-file-pdf"></i>
                <span class="forum-create-pdf-preview-name">${file.name}</span>
                <button type="button" class="forum-create-pdf-preview-remove" onclick="removePDFModal()" title="<?php echo addslashes(__('forum_remove', 'Remove')); ?>">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
    } else {
        selectedPDFModal = null;
        preview.innerHTML = '';
    }
}

function removePDFModal() {
    selectedPDFModal = null;
    const pdfInput = document.getElementById('modal_pdf');
    if (pdfInput) pdfInput.value = '';
    const preview = document.getElementById('pdfPreviewModal');
    if (preview) preview.innerHTML = '';
}

// Form Submission
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('createPostForm');
    if (!form) return;
    
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = document.getElementById('submitPostBtn');
        const spinner = submitBtn.querySelector('.forum-create-spinner');
        const btnText = submitBtn.querySelector('span');
        
        // Disable button and show spinner
        submitBtn.disabled = true;
        if (spinner) spinner.style.display = 'inline-block';
        if (btnText) btnText.textContent = 'Publishing...';
        
        // Hide previous messages
        hideModalMessages();
        
        // Create FormData
        const formData = new FormData(form);
        
        // Remove original file inputs
        formData.delete('images[]');
        formData.delete('pdf');
        
        // Add images in correct order
        selectedImagesModal.forEach((imgData) => {
            formData.append('images[]', imgData.file);
        });
        
        // Add PDF if selected
        if (selectedPDFModal) {
            formData.append('pdf', selectedPDFModal);
        }
        
        // Update image order
        updateImageOrderModal();
        const imageOrder = document.getElementById('image_order_modal').value;
        if (imageOrder) {
            formData.set('image_order', imageOrder);
        }
        
        // Submit
        fetch('create-post.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.redirected) {
                // Success - redirect
                window.location.href = response.url;
                return null;
            }
            return response.text();
        })
        .then(html => {
            if (html) {
                // Check for errors in response
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const errorDiv = doc.querySelector('[style*="background: rgba(255, 69, 0"]');
                
                if (errorDiv) {
                    showModalError(errorDiv.textContent.trim());
                    // Re-enable button
                    submitBtn.disabled = false;
                    if (spinner) spinner.style.display = 'none';
                    if (btnText) btnText.textContent = '<?php echo addslashes(__('forum_publish_post', 'Publish Post')); ?>';
                } else {
                    // Success - reload or redirect
                    window.location.reload();
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showModalError('<?php echo addslashes(__('forum_error_submitting', 'An error occurred while submitting the form. Please try again.')); ?>');
            submitBtn.disabled = false;
            if (spinner) spinner.style.display = 'none';
            if (btnText) btnText.textContent = '<?php echo addslashes(__('forum_publish_post', 'Publish Post')); ?>';
        });
    });
});

// Message Helpers
function showModalError(message) {
    const errorDiv = document.getElementById('createPostError');
    if (errorDiv) {
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
        errorDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function showModalSuccess(message) {
    const successDiv = document.getElementById('createPostSuccess');
    if (successDiv) {
        successDiv.textContent = message;
        successDiv.style.display = 'block';
    }
}

function hideModalMessages() {
    const errorDiv = document.getElementById('createPostError');
    const successDiv = document.getElementById('createPostSuccess');
    if (errorDiv) errorDiv.style.display = 'none';
    if (successDiv) successDiv.style.display = 'none';
}

// Reset Form
function resetCreatePostForm() {
    const form = document.getElementById('createPostForm');
    if (form) form.reset();
    
    selectedImagesModal = [];
    selectedPDFModal = null;
    advancedExpanded = false;
    
    const advanced = document.querySelector('.forum-create-advanced');
    if (advanced) advanced.classList.remove('expanded');
    
    const imagesPreview = document.getElementById('imagesPreviewModal');
    if (imagesPreview) imagesPreview.innerHTML = '';
    
    const pdfPreview = document.getElementById('pdfPreviewModal');
    if (pdfPreview) pdfPreview.innerHTML = '';
    
    const charCount = document.getElementById('titleCharCount');
    if (charCount) charCount.textContent = '0';
    
    hideModalMessages();
    
    // Reset selects
    const materialSelect = document.getElementById('modal_material_id');
    const chapterSelect = document.getElementById('modal_chapter_id');
    if (materialSelect) {
        materialSelect.innerHTML = '<option value="">Select Material</option>';
        materialSelect.disabled = <?php echo $is_staff ? 'true' : 'false'; ?>;
    }
    if (chapterSelect) {
        chapterSelect.innerHTML = '<option value="">Select Chapter</option>';
        chapterSelect.disabled = false;
    }
    
    // Reset level select if admin
    <?php if ($is_staff): ?>
    const levelSelect = document.getElementById('modal_level_id');
    if (levelSelect) {
        levelSelect.value = '';
    }
    <?php endif; ?>
}
</script>

<?php } ?>

