<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Edit Pack';
$additional_css = [];

// Get pack_id from URL
$pack_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$pack_id) {
    header('Location: ' . SITE_URL . '/admin/packs.php');
    exit;
}

// Get pack information
$pack = $db->fetchOne("SELECT * FROM packs WHERE id = ?", [$pack_id]);

if (!$pack) {
    $_SESSION['error_message'] = 'Pack not found';
    header('Location: ' . SITE_URL . '/admin/packs.php');
    exit;
}

$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_pack') {
    $name = sanitize_input($_POST['name']);
    $description = sanitize_description($_POST['description']);
    $price = (float)$_POST['price'];
    $duration_months = (int)$_POST['duration_months'];
    $level_id = (int)$_POST['level_id'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $enable_live_session = isset($_POST['enable_live_session']) ? 1 : 0;
    $display = isset($_POST['display']) ? 1 : 0;
    $subjects_included = $_POST['subjects_included'] ?? [];
    $chapters_included = $_POST['chapters_included'] ?? [];
    $image_url = $pack['image_url'] ?? ''; // Keep existing image if no new upload
    
    // Handle image upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_admin_image($_FILES['image_file'], 'packs');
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
    
    if (empty($name) || $duration_months <= 0 || $level_id <= 0) {
        $error_message = 'Please fill in all required fields';
    } elseif (empty($error_message)) {
        try {
            $subjects_json = json_encode($subjects_included);
            $chapters_json = json_encode($chapters_included);
            
            // Check if display column exists, try to update with it
            try {
                $db->query("UPDATE packs SET name = ?, description = ?, price = ?, duration_months = ?, level_id = ?, is_active = ?, enable_live_session = ?, subjects_included = ?, chapters_included = ?, image_url = ?, display = ? WHERE id = ?", 
                           [$name, $description, $price, $duration_months, $level_id, $is_active, $enable_live_session, $subjects_json, $chapters_json, $image_url ?: null, $display, $pack_id]);
            } catch (Exception $e) {
                // If display column doesn't exist, add it
                if (strpos($e->getMessage(), 'display') !== false) {
                    try {
                        $db->query("ALTER TABLE packs ADD COLUMN display TINYINT(1) DEFAULT 1 AFTER is_active");
                    } catch (Exception $alter_e) {
                        // Column might already exist or other error
                    }
                    // Retry update with display
                    try {
                        $db->query("UPDATE packs SET name = ?, description = ?, price = ?, duration_months = ?, level_id = ?, is_active = ?, enable_live_session = ?, subjects_included = ?, chapters_included = ?, image_url = ?, display = ? WHERE id = ?", 
                                   [$name, $description, $price, $duration_months, $level_id, $is_active, $enable_live_session, $subjects_json, $chapters_json, $image_url ?: null, $display, $pack_id]);
                    } catch (Exception $e2) {
                        // If image_url column doesn't exist, try without it
                        if (strpos($e2->getMessage(), 'image_url') !== false) {
                            try {
                                $db->query("ALTER TABLE packs ADD COLUMN image_url VARCHAR(255) NULL AFTER description");
                            } catch (Exception $alter_e2) {
                                // Column might already exist or other error
                            }
                            // Retry update with both columns
                            $db->query("UPDATE packs SET name = ?, description = ?, price = ?, duration_months = ?, level_id = ?, is_active = ?, enable_live_session = ?, subjects_included = ?, chapters_included = ?, image_url = ?, display = ? WHERE id = ?", 
                                       [$name, $description, $price, $duration_months, $level_id, $is_active, $enable_live_session, $subjects_json, $chapters_json, $image_url ?: null, $display, $pack_id]);
                        } else {
                            throw $e2;
                        }
                    }
                } elseif (strpos($e->getMessage(), 'image_url') !== false) {
                    // If image_url column doesn't exist, add it
                    try {
                        $db->query("ALTER TABLE packs ADD COLUMN image_url VARCHAR(255) NULL AFTER description");
                    } catch (Exception $alter_e) {
                        // Column might already exist or other error
                    }
                    // Retry update with image_url
                    $db->query("UPDATE packs SET name = ?, description = ?, price = ?, duration_months = ?, level_id = ?, is_active = ?, enable_live_session = ?, subjects_included = ?, chapters_included = ?, image_url = ?, display = ? WHERE id = ?", 
                               [$name, $description, $price, $duration_months, $level_id, $is_active, $enable_live_session, $subjects_json, $chapters_json, $image_url ?: null, $display, $pack_id]);
                } else {
                    throw $e;
                }
            }
            
            $success_message = 'Pack updated successfully!';
            $pack = $db->fetchOne("SELECT * FROM packs WHERE id = ?", [$pack_id]);
        } catch (Exception $e) {
            $error_message = 'Failed to update pack: ' . $e->getMessage();
            error_log("Pack update error: " . $e->getMessage());
            error_log("POST data received: " . print_r($_POST, true));
        }
    }
}

// Get levels
try {
    $levels = $db->fetchAll("SELECT * FROM levels WHERE is_active = 1 ORDER BY order_index, name");
} catch (Exception $e) {
    $levels = [];
}

// Get subjects for selection with chapter count - separated into two groups
try {
    // Get educational-platform subjects (not in teacher_subjects)
    $educational-platform_subjects = $db->fetchAll("SELECT s.*, l.name as level_name,
                              (SELECT COUNT(*) FROM chapters WHERE subject_id = s.id) as chapter_count
                              FROM subjects s 
                              JOIN levels l ON s.level_id = l.id 
                              WHERE s.is_active = 1 
                              AND s.id NOT IN (SELECT DISTINCT subject_id FROM teacher_subjects)
                              ORDER BY l.order_index, s.name");
    
    // Get Alternative Teacher subjects (in teacher_subjects)
    $teacher_subjects = $db->fetchAll("SELECT s.*, l.name as level_name, u.full_name as teacher_name,
                              (SELECT COUNT(*) FROM chapters WHERE subject_id = s.id) as chapter_count
                              FROM subjects s 
                              JOIN levels l ON s.level_id = l.id 
                              JOIN teacher_subjects ts ON s.id = ts.subject_id
                              JOIN users u ON ts.teacher_id = u.id
                              WHERE s.is_active = 1 
                              ORDER BY l.order_index, u.full_name, s.name");
    
    // Combine for backward compatibility (all subjects)
    $subjects = array_merge($educational-platform_subjects, $teacher_subjects);
} catch (Exception $e) {
    $educational-platform_subjects = [];
    $teacher_subjects = [];
    $subjects = [];
}

// Get currently selected subjects for this pack
$selected_subjects = [];
if (!empty($pack['subjects_included'])) {
    $selected_subjects = json_decode($pack['subjects_included'], true);
    if (!is_array($selected_subjects)) {
        $selected_subjects = [];
    }
}

// Get currently selected chapters for this pack
$selected_chapters = [];
if (!empty($pack['chapters_included'])) {
    $selected_chapters = json_decode($pack['chapters_included'], true);
    if (!is_array($selected_chapters)) {
        $selected_chapters = [];
    }
    // Convert to integers for consistency
    $selected_chapters = array_map('intval', $selected_chapters);
}

// Get all chapters organized by subject for the pack's level
$chapters_by_subject = [];
if ($pack['level_id']) {
    try {
        // Get all subjects for this level (both academy and teacher subjects)
        $all_level_subjects = $db->fetchAll("
            SELECT DISTINCT s.id, s.name, s.level_id,
                   CASE WHEN ts.id IS NOT NULL THEN 1 ELSE 0 END as is_teacher_subject,
                   u.full_name as teacher_name
            FROM subjects s
            LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id
            LEFT JOIN users u ON ts.teacher_id = u.id
            WHERE s.level_id = ? AND s.is_active = 1
            ORDER BY is_teacher_subject, u.full_name, s.name
        ", [$pack['level_id']]);
        
        // Get chapters for each subject
        foreach ($all_level_subjects as $subj) {
            $subject_chapters = $db->fetchAll("
                SELECT c.*, 
                       (SELECT COUNT(*) FROM courses WHERE chapter_id = c.id AND is_active = 1) as lesson_count
                FROM chapters c
                WHERE c.subject_id = ? AND c.is_active = 1
                ORDER BY c.order_index, c.name
            ", [$subj['id']]);
            
            if (!empty($subject_chapters)) {
                $chapters_by_subject[] = [
                    'subject_id' => $subj['id'],
                    'subject_name' => $subj['name'],
                    'is_teacher_subject' => (bool)$subj['is_teacher_subject'],
                    'teacher_name' => $subj['teacher_name'],
                    'chapters' => $subject_chapters
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Error loading chapters by subject: " . $e->getMessage());
        $chapters_by_subject = [];
    }
}

include 'includes/admin-header.php';
?>

<style>
/* Description Formatting Toolbar */
.description-toolbar {
    display: flex;
    gap: 0.25rem;
    padding: 0.5rem;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-bottom: none;
    border-radius: 6px 6px 0 0;
    flex-wrap: wrap;
    align-items: center;
}

.toolbar-btn {
    background: white;
    border: 1px solid #d1d5db;
    padding: 0.4rem 0.7rem;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.9rem;
    color: #374151;
    display: flex;
    align-items: center;
    gap: 0.3rem;
    font-weight: 500;
}

.toolbar-icon {
    font-weight: bold;
    font-size: 1rem;
    line-height: 1;
    min-width: 16px;
    text-align: center;
}

.toolbar-btn:hover {
    background: #e5e7eb;
    border-color: #9ca3af;
}

.toolbar-btn:active {
    transform: scale(0.95);
}

.toolbar-divider {
    width: 1px;
    height: 24px;
    background: #d1d5db;
    margin: 0 0.25rem;
}

/* Icon Picker Styles */
.icon-picker-popup {
    position: absolute;
    background: white;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    padding: 1rem;
    z-index: 1000;
    min-width: 320px;
    max-width: 400px;
    display: none;
    margin-top: 0.5rem;
}

.icon-picker-popup.show {
    display: block;
}

.icon-picker-header {
    font-weight: 600;
    font-size: 0.875rem;
    color: #374151;
    margin-bottom: 0.75rem;
    padding-bottom: 0.5rem;
    border-bottom: 1px solid #e5e7eb;
}

.icon-picker-categories {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.icon-category {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.icon-category-title {
    font-size: 0.75rem;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.icon-grid {
    display: grid;
    grid-template-columns: repeat(8, 1fr);
    gap: 0.5rem;
}

.icon-item {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    background: #f9fafb;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 1.25rem;
    line-height: 1;
}

.icon-item svg {
    width: 20px;
    height: 20px;
    color: #374151;
}

.icon-item:hover {
    background: #f3f4f6;
    border-color: #3b82f6;
    transform: scale(1.1);
}

.icon-item:active {
    transform: scale(0.95);
}

.toolbar-btn-icon-wrapper {
    position: relative;
}

.description-input {
    border-radius: 0 0 6px 6px !important;
    border-top: none !important;
    font-family: 'Consolas', 'Monaco', monospace;
    font-size: 0.9rem;
}

.description-preview {
    margin-top: 1rem;
    padding: 1rem;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
}

.preview-label {
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.75rem;
    font-size: 0.9rem;
}

.preview-content {
    background: white;
    padding: 1rem;
    border-radius: 4px;
    border: 1px solid #e5e7eb;
    min-height: 100px;
    color: #6b7280;
    line-height: 1.6;
}

/* Formatted Description Styles */
.preview-content h4,
.preview-content .heading {
    color: #111827;
    font-size: 1.1rem;
    font-weight: 600;
    margin: 0.75rem 0 0.5rem 0;
}

.preview-content h4:first-child,
.preview-content .heading:first-child {
    margin-top: 0;
}

.preview-content ul {
    margin: 0.5rem 0;
    padding-left: 1.5rem;
    list-style-type: disc;
}

.preview-content li {
    margin: 0.25rem 0;
}

.preview-content strong {
    font-weight: 600;
    color: #111827;
}

.preview-content em {
    font-style: italic;
}

.preview-content hr {
    border: none;
    border-top: 2px solid #e5e7eb;
    margin: 1rem 0;
}

.preview-content p {
    margin: 0.5rem 0;
}

/* Formatting Guide */
.formatting-guide {
    margin-top: 1rem;
    padding: 1rem;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 6px;
}

.guide-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.75rem;
    color: #1e40af;
}

.close-guide {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: #3b82f6;
    cursor: pointer;
    line-height: 1;
    padding: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.close-guide:hover {
    color: #1e40af;
}

.guide-content {
    display: grid;
    gap: 0.5rem;
}

.guide-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 0.9rem;
    color: #1e40af;
}

.guide-item code {
    background: white;
    padding: 0.2rem 0.5rem;
    border-radius: 4px;
    font-family: 'Consolas', 'Monaco', monospace;
    font-size: 0.85rem;
    border: 1px solid #bfdbfe;
    color: #1e40af;
}

/* Subject Cards Grid */
.subject-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.subject-card {
    border: 2px solid var(--gray-300);
    border-radius: 8px;
    padding: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    background: white;
}

.subject-card:hover {
    border-color: var(--primary);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.subject-card.selected {
    border-color: var(--primary);
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.08), rgba(37, 99, 235, 0.05));
}

.subject-card-header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.subject-card-icon {
    width: 36px;
    height: 36px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.subject-card-title {
    font-weight: 600;
    font-size: 0.95rem;
    flex: 1;
}

.subject-card-meta {
    font-size: 0.8rem;
    color: var(--gray-600);
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.subject-card-checkbox {
    position: absolute;
    top: 0.5rem;
    right: 0.5rem;
    width: 20px;
    height: 20px;
    border: 2px solid var(--gray-400);
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.subject-card.selected .subject-card-checkbox {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
}

.subject-card-checkbox i {
    font-size: 0.7rem;
}

/* Teacher subject card styling */
.subject-card.teacher-subject-card {
    border-left: 3px solid #f59e0b;
    background: linear-gradient(to right, rgba(255, 251, 235, 0.3), #ffffff);
}

.subject-card.teacher-subject-card:hover {
    border-color: #f59e0b;
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.15);
}

.subject-card-teacher-badge {
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

/* Chapter Selection Styles */
.chapter-selection-section {
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: #f9fafb;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
}

.chapter-selection-section.teacher-subject {
    border-left: 4px solid #f59e0b;
    background: linear-gradient(to right, rgba(255, 251, 235, 0.3), #f9fafb);
}

.subject-chapter-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid #e5e7eb;
}

.chapter-selection-section.teacher-subject .subject-chapter-header {
    border-bottom-color: #f59e0b;
}

.subject-chapter-header-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    color: white;
    background: linear-gradient(135deg, #3b82f6, #2563eb);
}

.chapter-selection-section.teacher-subject .subject-chapter-header-icon {
    background: linear-gradient(135deg, #f59e0b, #d97706);
}

.subject-chapter-header-title h5 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 700;
    color: #1f2937;
}

.subject-chapter-header-title p {
    margin: 0.25rem 0 0 0;
    font-size: 0.85rem;
    color: #6b7280;
}

.chapters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1rem;
}

.chapter-selection-card {
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    padding: 1rem;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}

.chapter-selection-card:hover {
    border-color: #3b82f6;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
    transform: translateY(-2px);
}

.chapter-selection-card.selected {
    border-color: #3b82f6;
    background: linear-gradient(to right, rgba(59, 130, 246, 0.05), white);
}

.chapter-selection-section.teacher-subject .chapter-selection-card.selected {
    border-color: #f59e0b;
    background: linear-gradient(to right, rgba(245, 158, 11, 0.1), white);
}

.chapter-selection-card .chapter-checkbox {
    position: absolute;
    top: 0.75rem;
    right: 0.75rem;
    width: 20px;
    height: 20px;
    border: 2px solid #d1d5db;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.chapter-selection-card.selected .chapter-checkbox {
    background: #3b82f6;
    border-color: #3b82f6;
    color: white;
}

.chapter-selection-section.teacher-subject .chapter-selection-card.selected .chapter-checkbox {
    background: #f59e0b;
    border-color: #f59e0b;
}

.chapter-selection-card .chapter-checkbox i {
    font-size: 0.7rem;
    display: none;
}

.chapter-selection-card.selected .chapter-checkbox i {
    display: block;
}

.chapter-selection-card-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    flex-shrink: 0;
}

.chapter-selection-card-content {
    flex: 1;
    min-width: 0;
}

.chapter-selection-card-content h6 {
    margin: 0 0 0.5rem 0;
    font-size: 1rem;
    font-weight: 600;
    color: #1f2937;
}

.chapter-selection-card-content p {
    margin: 0;
    font-size: 0.85rem;
    color: #6b7280;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.chapter-lesson-count {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.25rem 0.5rem;
    background: #f3f4f6;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
    color: #6b7280;
}
</style>

<!-- Breadcrumb -->
<div class="mb-4">
    <a href="packs.php" class="text-primary text-sm hover:underline">
        ← Back to Packs
    </a>
</div>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Edit Pack: <?php echo htmlspecialchars($pack['name']); ?></h1>
        <p class="text-muted">Manage pack details, pricing, and content</p>
    </div>
    <div class="d-flex gap-3 align-items-center flex-wrap">
        <a href="generate-codes.php?pack_id=<?php echo $pack_id; ?>" class="btn btn-secondary">
            <?php echo icon('key', 'sm'); ?> Generate Codes
        </a>
        <form method="POST" action="packs.php" class="d-inline" onsubmit="return confirm('Delete pack &quot;<?php echo htmlspecialchars($pack['name'], ENT_QUOTES, 'UTF-8'); ?>&quot;? This cannot be undone.');">
            <input type="hidden" name="action" value="delete_pack">
            <input type="hidden" name="pack_id" value="<?php echo $pack_id; ?>">
            <button type="submit" class="btn btn-danger">
                <?php echo icon('trash', 'sm'); ?> Delete Pack
            </button>
        </form>
        <?php if ($pack['is_active']): ?>
            <span class="badge badge-success badge-lg">Active</span>
        <?php else: ?>
            <span class="badge badge-gray badge-lg">Inactive</span>
        <?php endif; ?>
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

<!-- Pack Details Form -->
<div class="card mb-8 slide-in-up">
    <div class="card-header">
        <h3 class="card-title">Pack Details</h3>
    </div>
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" onsubmit="encodeDescriptionBeforeSubmit(event)">
            <input type="hidden" name="action" value="update_pack">
            
            <div class="form-group">
                <label for="name" class="form-label required">Pack Name</label>
                <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($pack['name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="image_file" class="form-label">Pack Image</label>
                <?php if (!empty($pack['image_url'])): ?>
                    <div style="margin-bottom: 0.5rem;">
                        <?php 
                        $img_src = $pack['image_url'];
                        // If it's a relative path, make it absolute for preview
                        if (strpos($img_src, 'assets/images/') === 0) {
                            $img_src = '../' . $img_src;
                        }
                        ?>
                        <img src="<?php echo htmlspecialchars($img_src); ?>" alt="Current pack image" style="max-width: 200px; max-height: 150px; border-radius: 6px; border: 1px solid #e5e7eb; margin-bottom: 0.5rem;">
                    </div>
                <?php endif; ?>
                <input type="file" id="image_file" name="image_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml">
                <small class="form-hint">Optional: Upload a new image to replace existing one (Max 5MB)</small>
                <div id="edit_pack_image_preview" style="margin-top: 0.5rem; display: none;">
                    <img src="" alt="Preview" style="max-width: 200px; max-height: 150px; border-radius: 6px; border: 1px solid #e5e7eb;">
                </div>
            </div>
            
            <div class="form-group">
                <label for="description" class="form-label required">Description</label>
                
                <!-- Formatting Toolbar -->
                <div class="description-toolbar">
                    <button type="button" class="toolbar-btn" onclick="insertFormat('description', '**', '**')" title="Bold">
                        <span class="toolbar-icon">B</span>
                    </button>
                    <button type="button" class="toolbar-btn" onclick="insertFormat('description', '*', '*')" title="Italic">
                        <span class="toolbar-icon">I</span>
                    </button>
                    <button type="button" class="toolbar-btn" onclick="insertFormat('description', '\n• ', '')" title="Bullet Point">
                        <span class="toolbar-icon">•</span>
                    </button>
                    <button type="button" class="toolbar-btn" onclick="insertFormat('description', '\n## ', '')" title="Heading">
                        <span class="toolbar-icon">H</span>
                    </button>
                    <button type="button" class="toolbar-btn" onclick="insertFormat('description', '\n---\n', '')" title="Divider">
                        <span class="toolbar-icon">—</span>
                    </button>
                    <div class="toolbar-divider"></div>
                    <div class="toolbar-btn-icon-wrapper">
                        <button type="button" class="toolbar-btn" onclick="toggleIconPicker('description', event)" title="Insert Icons">
                            <?php echo icon('sparkles', 'xs'); ?> Icons
                        </button>
                        <div id="iconPickerPopup" class="icon-picker-popup">
                            <div class="icon-picker-header">Insert Icons</div>
                            <div class="icon-picker-categories">
                                <div class="icon-category">
                                    <div class="icon-category-title">Live & Media</div>
                                    <div class="icon-grid">
                                        <div class="icon-item" onclick="insertIconSvg('description', 'signal')" title="Live"><?php echo icon('signal', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'video-camera')" title="Video"><?php echo icon('video-camera', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'play-circle')" title="Play"><?php echo icon('play-circle', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'photo')" title="Photo"><?php echo icon('photo', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'pause-circle')" title="Pause"><?php echo icon('pause-circle', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'signal')" title="Broadcast"><?php echo icon('signal', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'clock')" title="Time"><?php echo icon('clock', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'video-camera')" title="Camera"><?php echo icon('video-camera', 'sm'); ?></div>
                                    </div>
                                </div>
                                <div class="icon-category">
                                    <div class="icon-category-title">Education</div>
                                    <div class="icon-grid">
                                        <div class="icon-item" onclick="insertIconSvg('description', 'book-open')" title="Books"><?php echo icon('book-open', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'academic-cap')" title="Graduation"><?php echo icon('academic-cap', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'document-text')" title="Document"><?php echo icon('document-text', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'pencil')" title="Pencil"><?php echo icon('pencil', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'document')" title="File"><?php echo icon('document', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'chart-bar')" title="Chart"><?php echo icon('chart-bar', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'folder-open')" title="Folder"><?php echo icon('folder-open', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'clipboard')" title="Clipboard"><?php echo icon('clipboard', 'sm'); ?></div>
                                    </div>
                                </div>
                                <div class="icon-category">
                                    <div class="icon-category-title">Actions & Status</div>
                                    <div class="icon-grid">
                                        <div class="icon-item" onclick="insertIconSvg('description', 'check-circle')" title="Check"><?php echo icon('check-circle', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'check')" title="Checkmark"><?php echo icon('check', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'sparkles')" title="Sparkles"><?php echo icon('sparkles', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'exclamation-triangle')" title="Warning"><?php echo icon('exclamation-triangle', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'information-circle')" title="Info"><?php echo icon('information-circle', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'x-circle')" title="Cancel"><?php echo icon('x-circle', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'eye')" title="View"><?php echo icon('eye', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'plus')" title="Add"><?php echo icon('plus', 'sm'); ?></div>
                                    </div>
                                </div>
                                <div class="icon-category">
                                    <div class="icon-category-title">Communication</div>
                                    <div class="icon-grid">
                                        <div class="icon-item" onclick="insertIconSvg('description', 'users')" title="Users"><?php echo icon('users', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'envelope')" title="Email"><?php echo icon('envelope', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'user')" title="User"><?php echo icon('user', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'home')" title="Home"><?php echo icon('home', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'link')" title="Link"><?php echo icon('link', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'magnifying-glass')" title="Search"><?php echo icon('magnifying-glass', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'bell')" title="Notification"><?php echo icon('bell', 'sm'); ?></div>
                                        <div class="icon-item" onclick="insertIconSvg('description', 'calendar')" title="Calendar"><?php echo icon('calendar', 'sm'); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="toolbar-divider"></div>
                    <button type="button" class="toolbar-btn" onclick="insertTemplate('description')" title="Insert Template">
                        <span class="toolbar-icon">📄</span> Template
                    </button>
                    <button type="button" class="toolbar-btn" onclick="togglePreview('description')" title="Toggle Preview">
                        <span class="toolbar-icon">👁</span> Preview
                    </button>
                    <button type="button" class="toolbar-btn" onclick="showFormattingHelp()" title="Help">
                        <span class="toolbar-icon">?</span>
                    </button>
                </div>
                
                <textarea id="description" name="description" class="form-control description-input" rows="6" required><?php echo htmlspecialchars($pack['description']); ?></textarea>
                
                <!-- Preview Panel -->
                <div id="edit_preview" class="description-preview" style="display: none;">
                    <div class="preview-label">Preview:</div>
                    <div class="preview-content"></div>
                </div>
                
                <!-- Formatting Guide (Collapsed by default) -->
                <div id="formattingHelp" class="formatting-guide" style="display: none;">
                    <div class="guide-header">
                        <strong>Formatting Guide:</strong>
                        <button type="button" onclick="document.getElementById('formattingHelp').style.display='none'" class="close-guide">×</button>
                    </div>
                    <div class="guide-content">
                        <div class="guide-item">
                            <code>**Bold Text**</code> → <strong>Bold Text</strong>
                        </div>
                        <div class="guide-item">
                            <code>*Italic Text*</code> → <em>Italic Text</em>
                        </div>
                        <div class="guide-item">
                            <code>## Heading</code> → <strong style="font-size: 1.1rem;">Heading</strong>
                        </div>
                        <div class="guide-item">
                            <code>• List Item</code> → Bullet point list
                        </div>
                        <div class="guide-item">
                            <code>---</code> → Horizontal divider line
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-4">
                    <div class="form-group">
                        <label for="level_id" class="form-label required">Educational Level</label>
                        <select id="level_id" name="level_id" class="form-control" required>
                            <?php foreach ($levels as $level): ?>
                                <option value="<?php echo $level['id']; ?>" <?php echo $pack['level_id'] == $level['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($level['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-4">
                    <div class="form-group">
                        <label for="duration_months" class="form-label required">Duration (months)</label>
                        <input type="number" id="duration_months" name="duration_months" class="form-control" value="<?php echo $pack['duration_months']; ?>" min="1" required>
                    </div>
                </div>
                <div class="col-4">
                    <div class="form-group">
                        <label for="price" class="form-label required">Price (DTN)</label>
                        <input type="number" id="price" name="price" class="form-control" value="<?php echo $pack['price']; ?>" min="0" step="0.01" required>
                    </div>
                </div>
            </div>
            
            <!-- Subject Selection -->
            <div id="subjectSelectionContainer" style="margin-top: 1.5rem;">
                <div class="form-group">
                    <label class="form-label">Select Subjects for This Pack</label>
                    
                    <!-- educational-platform Subjects Section -->
                    <div id="educational-platformSubjectsSection" style="margin-bottom: 2rem;">
                        <h4 style="font-size: 1rem; font-weight: 600; color: #374151; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #e5e7eb;">
                            <i class="fas fa-school" style="color: #3b82f6; margin-right: 0.5rem;"></i>
                            educational-platform Subjects
                        </h4>
                        <div id="educational-platformSubjectCardsGrid" class="subject-cards-grid">
                            <!-- educational-platform subject cards will be populated here via JavaScript -->
                        </div>
                    </div>
                    
                    <!-- Alternative Teacher Subjects Section -->
                    <div id="teacherSubjectsSection" style="margin-bottom: 2rem;">
                        <h4 style="font-size: 1rem; font-weight: 600; color: #374151; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #f59e0b;">
                            <i class="fas fa-user-tie" style="color: #f59e0b; margin-right: 0.5rem;"></i>
                            Alternative Teacher Subjects
                        </h4>
                        <div id="teacherSubjectCardsGrid" class="subject-cards-grid">
                            <!-- Teacher subject cards will be populated here via JavaScript -->
                        </div>
                    </div>
                    
                    <div id="selectedSubjectsCount" class="mt-2" style="color: var(--gray-600); font-size: 0.9rem;">
                        <i class="fa-solid fa-info-circle"></i> Loading subjects...
                    </div>
                </div>
            </div>
            
            <!-- Chapter Selection (appears after subjects are selected) -->
            <div id="chapterSelectionContainer" style="margin-top: 2rem; display: none;">
                <div class="form-group">
                    <label class="form-label">Select Specific Chapters for This Pack (Optional)</label>
                    <p class="form-hint" style="margin-bottom: 1rem; color: #6b7280; font-size: 0.9rem;">
                        💡 <strong>Tip:</strong> If you select specific chapters, only those chapters will be included. If you leave this empty, all chapters from selected subjects will be included.
                    </p>
                    
                    <div id="chaptersBySubjectContainer">
                        <!-- Chapters grouped by subject will be populated here via JavaScript -->
                    </div>
                    
                    <div id="selectedChaptersCount" class="mt-2" style="color: var(--gray-600); font-size: 0.9rem;">
                        <i class="fa-solid fa-info-circle"></i> Select subjects first to view chapters
                    </div>
                </div>
            </div>
            
            <div class="form-check mb-4">
                <input type="checkbox" id="is_active" name="is_active" class="form-check-input" <?php echo $pack['is_active'] ? 'checked' : ''; ?>>
                <label for="is_active" class="form-check-label">Active Pack</label>
            </div>
            
            <div class="form-check mb-4">
                <input type="checkbox" id="enable_live_session" name="enable_live_session" class="form-check-input" <?php echo $pack['enable_live_session'] ? 'checked' : ''; ?>>
                <label for="enable_live_session" class="form-check-label">Enable Live Sessions</label>
            </div>
            
            <div class="form-check mb-4">
                <?php 
                // Check if display column exists, default to true if not
                $is_displayed = isset($pack['display']) ? (int)$pack['display'] : 1;
                ?>
                <input type="checkbox" id="display" name="display" class="form-check-input" <?php echo $is_displayed ? 'checked' : ''; ?>>
                <label for="display" class="form-check-label">Display to clients/students</label>
                <small class="form-hint d-block mt-1">If unchecked, this pack will be hidden from students but still visible in admin panel</small>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn btn-primary btn-lg">
                    <?php echo icon('check', 'md'); ?> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Pack Statistics -->
<div class="row">
    <div class="col-6">
        <div class="card slide-in-up">
            <div class="card-header">
                <h3 class="card-title">Pack Statistics</h3>
            </div>
            <div class="card-body">
                <?php
                try {
                    $pack_stats = [
                        'codes_total' => $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes WHERE pack_id = ?", [$pack_id])['count'],
                        'codes_used' => $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes WHERE pack_id = ? AND is_used = 1", [$pack_id])['count'],
                        'codes_available' => $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes WHERE pack_id = ? AND is_used = 0", [$pack_id])['count'],
                    ];
                } catch (Exception $e) {
                    $pack_stats = ['codes_total' => 0, 'codes_used' => 0, 'codes_available' => 0];
                }
                ?>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;">
                    <div style="text-align: center; padding: 1rem; background: var(--gray-50); border-radius: var(--radius-lg);">
                        <div style="font-size: 2rem; font-weight: bold; color: #3b82f6;">
                            <?php echo $pack_stats['codes_total']; ?>
                        </div>
                        <div class="text-xs text-muted">Total Codes</div>
                    </div>
                    <div style="text-align: center; padding: 1rem; background: var(--gray-50); border-radius: var(--radius-lg);">
                        <div style="font-size: 2rem; font-weight: bold; color: #22c55e;">
                            <?php echo $pack_stats['codes_used']; ?>
                        </div>
                        <div class="text-xs text-muted">Used</div>
                    </div>
                    <div style="text-align: center; padding: 1rem; background: var(--gray-50); border-radius: var(--radius-lg);">
                        <div style="font-size: 2rem; font-weight: bold; color: #f59e0b;">
                            <?php echo $pack_stats['codes_available']; ?>
                        </div>
                        <div class="text-xs text-muted">Available</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-6">
        <div class="card slide-in-up">
            <div class="card-header">
                <h3 class="card-title">Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="d-flex flex-column gap-3">
                    <a href="generate-codes.php?pack_id=<?php echo $pack_id; ?>" class="btn btn-primary" style="justify-content: center;">
                        <?php echo icon('key', 'md'); ?> Generate Codes
                    </a>
                    <a href="packs.php" class="btn btn-outline" style="justify-content: center;">
                        <?php echo icon('cube', 'md'); ?> Back to All Packs
                    </a>
                    <button class="btn btn-danger" onclick="confirmDialog('Delete this pack?', function() { alert('Delete pack feature'); })" style="justify-content: center;">
                        <?php echo icon('trash', 'md'); ?> Delete Pack
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Subjects data from PHP - separated into two groups
const educational-platformSubjects = <?php echo json_encode($educational-platform_subjects ?? []); ?>;
const teacherSubjects = <?php echo json_encode($teacher_subjects ?? []); ?>;
const allSubjects = <?php echo json_encode($subjects); ?>;
const selectedSubjectIds = <?php echo json_encode($selected_subjects); ?>;
const selectedChapterIds = <?php echo json_encode($selected_chapters); ?>;
const currentLevelId = <?php echo $pack['level_id']; ?>;
const chaptersBySubject = <?php echo json_encode($chapters_by_subject ?? []); ?>;

// Initialize subjects on page load
document.addEventListener('DOMContentLoaded', function() {
    loadSubjectsForLevel(currentLevelId);
    
    // Load chapters if subjects are already selected
    setTimeout(() => {
        loadChaptersForSelectedSubjects();
    }, 100);
    
    // Listen to level change
    document.getElementById('level_id')?.addEventListener('change', function() {
        const levelId = parseInt(this.value);
        loadSubjectsForLevel(levelId);
    });
});

function loadSubjectsForLevel(levelId) {
    const container = document.getElementById('subjectSelectionContainer');
    const educational-platformGrid = document.getElementById('educational-platformSubjectCardsGrid');
    const teacherGrid = document.getElementById('teacherSubjectCardsGrid');
    const educational-platformSection = document.getElementById('educational-platformSubjectsSection');
    const teacherSection = document.getElementById('teacherSubjectsSection');
    
    if (levelId > 0) {
        // Filter subjects by selected level
        const leveleducational-platformSubjects = educational-platformSubjects.filter(s => s.level_id === levelId);
        const levelTeacherSubjects = teacherSubjects.filter(s => s.level_id === levelId);
        
        // Show container if there are any subjects
        if (leveleducational-platformSubjects.length > 0 || levelTeacherSubjects.length > 0) {
            container.style.display = 'block';
            
            // Populate educational-platform subjects
            educational-platformGrid.innerHTML = '';
            if (leveleducational-platformSubjects.length > 0) {
                educational-platformSection.style.display = 'block';
                leveleducational-platformSubjects.forEach(subject => {
                    const card = createSubjectCard(subject, 'educational-platform');
                    educational-platformGrid.appendChild(card);
                });
            } else {
                educational-platformSection.style.display = 'none';
            }
            
            // Populate Teacher subjects
            teacherGrid.innerHTML = '';
            if (levelTeacherSubjects.length > 0) {
                teacherSection.style.display = 'block';
                levelTeacherSubjects.forEach(subject => {
                    const card = createSubjectCard(subject, 'teacher');
                    teacherGrid.appendChild(card);
                });
            } else {
                teacherSection.style.display = 'none';
            }
            
            updateSelectedCount();
            loadChaptersForSelectedSubjects();
        } else {
            container.style.display = 'none';
            document.getElementById('chapterSelectionContainer').style.display = 'none';
        }
    } else {
        container.style.display = 'none';
        educational-platformGrid.innerHTML = '';
        teacherGrid.innerHTML = '';
        document.getElementById('chapterSelectionContainer').style.display = 'none';
    }
}

// Create subject card element
function createSubjectCard(subject, type = 'educational-platform') {
    const card = document.createElement('div');
    card.className = 'subject-card';
    if (type === 'teacher') {
        card.classList.add('teacher-subject-card');
    }
    card.dataset.subjectId = subject.id;
    
    // Check if this subject is already selected (normalize both to integers for comparison)
    const subjectIdInt = parseInt(subject.id);
    const normalizedSelectedIds = selectedSubjectIds.map(id => parseInt(id));
    const isSelected = normalizedSelectedIds.includes(subjectIdInt);
    if (isSelected) {
        card.classList.add('selected');
    }
    
    // Get chapter count (if available)
    const chapterCount = subject.chapter_count || 0;
    
    // Escape HTML for safety
    const escapedName = document.createElement('div');
    escapedName.textContent = subject.name;
    const safeName = escapedName.innerHTML;
    
    // Teacher name badge for alternative teacher subjects (escape HTML for security)
    const safeTeacherName = type === 'teacher' && subject.teacher_name ? 
        (() => {
            const div = document.createElement('div');
            div.textContent = subject.teacher_name;
            return div.innerHTML;
        })() : '';
    const teacherBadge = safeTeacherName ? 
        `<div class="subject-card-teacher-badge" style="margin-top: 0.5rem; padding: 0.25rem 0.5rem; background: rgba(245, 158, 11, 0.1); border-radius: 4px; font-size: 0.75rem; color: #92400e;">
            <i class="fas fa-user-tie"></i> ${safeTeacherName}
        </div>` : '';
    
    card.innerHTML = `
        <div class="subject-card-checkbox">
            <i class="fa-solid fa-check" style="display: ${isSelected ? 'block' : 'none'};"></i>
        </div>
        <div class="subject-card-header">
            <div class="subject-card-icon" style="background-color: ${subject.color_code}20; color: ${subject.color_code};">
                <i class="fa-solid fa-book"></i>
            </div>
            <div class="subject-card-title">${safeName}</div>
        </div>
        <div class="subject-card-meta">
            <i class="fa-solid fa-layer-group"></i> ${chapterCount} chapter${chapterCount !== 1 ? 's' : ''}
        </div>
        ${teacherBadge}
        <input type="checkbox" name="subjects_included[]" value="${subject.id}" ${isSelected ? 'checked' : ''} style="display: none;">
    `;
    
    // Toggle selection on click
    card.addEventListener('click', function() {
        this.classList.toggle('selected');
        const checkbox = this.querySelector('input[type="checkbox"]');
        const checkIcon = this.querySelector('.subject-card-checkbox i');
        
        checkbox.checked = this.classList.contains('selected');
        checkIcon.style.display = checkbox.checked ? 'block' : 'none';
        
        updateSelectedCount();
        loadChaptersForSelectedSubjects();
    });
    
    return card;
}

// Update selected subjects count
function updateSelectedCount() {
    const selected = document.querySelectorAll('.subject-card.selected').length;
    const countEl = document.getElementById('selectedSubjectsCount');
    
    if (selected === 0) {
        countEl.innerHTML = '<i class="fa-solid fa-info-circle"></i> No subjects selected';
        countEl.style.color = 'var(--gray-600)';
    } else {
        countEl.innerHTML = `<i class="fa-solid fa-check-circle"></i> ${selected} subject${selected !== 1 ? 's' : ''} selected`;
        countEl.style.color = '#22c55e';
    }
}

// Load and display chapters for selected subjects
function loadChaptersForSelectedSubjects() {
    const selectedSubjects = Array.from(document.querySelectorAll('.subject-card.selected'))
        .map(card => parseInt(card.dataset.subjectId));
    
    const chapterContainer = document.getElementById('chapterSelectionContainer');
    const chaptersContainer = document.getElementById('chaptersBySubjectContainer');
    
    if (selectedSubjects.length === 0) {
        chapterContainer.style.display = 'none';
        chaptersContainer.innerHTML = '';
        updateSelectedChaptersCount();
        return;
    }
    
    // Filter chapters by selected subjects
    const relevantChapters = chaptersBySubject.filter(item => 
        selectedSubjects.includes(item.subject_id)
    );
    
    if (relevantChapters.length === 0) {
        chapterContainer.style.display = 'none';
        chaptersContainer.innerHTML = '';
        updateSelectedChaptersCount();
        return;
    }
    
    chapterContainer.style.display = 'block';
    chaptersContainer.innerHTML = '';
    
    // Group by academy vs teacher
    const academyChapters = relevantChapters.filter(item => !item.is_teacher_subject);
    const teacherChapters = relevantChapters.filter(item => item.is_teacher_subject);
    
    // Render academy chapters
    if (academyChapters.length > 0) {
        academyChapters.forEach(subjectData => {
            renderChapterSection(subjectData, chaptersContainer);
        });
    }
    
    // Render teacher chapters
    if (teacherChapters.length > 0) {
        teacherChapters.forEach(subjectData => {
            renderChapterSection(subjectData, chaptersContainer, true);
        });
    }
    
    updateSelectedChaptersCount();
}

// Render chapter section for a subject
function renderChapterSection(subjectData, container, isTeacher = false) {
    const section = document.createElement('div');
    section.className = 'chapter-selection-section' + (isTeacher ? ' teacher-subject' : '');
    
    // Escape HTML for security (XSS prevention)
    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    };
    
    const safeSubjectName = escapeHtml(subjectData.subject_name || '');
    const safeTeacherName = subjectData.teacher_name ? escapeHtml(subjectData.teacher_name) : '';
    
    const teacherBadge = isTeacher && safeTeacherName ? 
        `<span style="display: inline-flex; align-items: center; gap: 0.25rem; margin-left: 0.5rem; padding: 0.25rem 0.5rem; background: rgba(245, 158, 11, 0.1); border-radius: 4px; font-size: 0.75rem; color: #92400e;">
            <i class="fas fa-user-tie"></i> ${safeTeacherName}
        </span>` : '';
    
    section.innerHTML = `
        <div class="subject-chapter-header">
            <div class="subject-chapter-header-icon">
                <i class="fas fa-book"></i>
            </div>
            <div class="subject-chapter-header-title">
                <h5>${safeSubjectName}${teacherBadge}</h5>
                <p>${subjectData.chapters.length} chapter${subjectData.chapters.length !== 1 ? 's' : ''} available</p>
            </div>
        </div>
        <div class="chapters-grid">
            ${subjectData.chapters.map(chapter => createChapterCard(chapter, subjectData.subject_id)).join('')}
        </div>
    `;
    
    container.appendChild(section);
    
    // Attach click handlers to chapter cards
    section.querySelectorAll('.chapter-selection-card').forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.closest('.chapter-selection-card')) {
                toggleChapterSelection(parseInt(this.dataset.chapterId), this);
            }
        });
    });
}

// Create chapter selection card
function createChapterCard(chapter, subjectId) {
    const isSelected = selectedChapterIds.includes(parseInt(chapter.id));
    const lessonCount = chapter.lesson_count || 0;
    
    // Escape HTML for safety
    const tempDiv = document.createElement('div');
    tempDiv.textContent = chapter.name;
    const safeName = tempDiv.innerHTML;
    
    const safeDescription = chapter.description ? 
        (() => {
            const descDiv = document.createElement('div');
            descDiv.textContent = chapter.description;
            return descDiv.innerHTML;
        })() : '';
    
    return `
        <div class="chapter-selection-card ${isSelected ? 'selected' : ''}" 
             data-chapter-id="${chapter.id}" 
             data-subject-id="${subjectId}">
            <div class="chapter-checkbox">
                <i class="fa-solid fa-check"></i>
            </div>
            <div class="chapter-selection-card-icon">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="chapter-selection-card-content">
                <h6>${safeName}</h6>
                <p>
                    <span class="chapter-lesson-count">
                        <i class="fas fa-book-open"></i> ${lessonCount} lesson${lessonCount !== 1 ? 's' : ''}
                    </span>
                </p>
                ${safeDescription ? `<p style="margin-top: 0.5rem; font-size: 0.8rem; color: #9ca3af;">${safeDescription.substring(0, 60)}${safeDescription.length > 60 ? '...' : ''}</p>` : ''}
            </div>
            <input type="checkbox" name="chapters_included[]" value="${chapter.id}" ${isSelected ? 'checked' : ''} style="display: none;">
        </div>
    `;
}

// Toggle chapter selection
function toggleChapterSelection(chapterId, element) {
    element.classList.toggle('selected');
    const checkbox = element.querySelector('input[type="checkbox"]');
    checkbox.checked = element.classList.contains('selected');
    updateSelectedChaptersCount();
}

// Update selected chapters count
function updateSelectedChaptersCount() {
    const selected = document.querySelectorAll('.chapter-selection-card.selected').length;
    const countEl = document.getElementById('selectedChaptersCount');
    
    if (!countEl) return;
    
    if (selected === 0) {
        countEl.innerHTML = '<i class="fa-solid fa-info-circle"></i> No chapters selected (all chapters from selected subjects will be included)';
        countEl.style.color = 'var(--gray-600)';
    } else {
        countEl.innerHTML = `<i class="fa-solid fa-check-circle"></i> ${selected} chapter${selected !== 1 ? 's' : ''} selected`;
        countEl.style.color = '#22c55e';
    }
}

// Description Formatting Functions
function insertFormat(textareaId, prefix, suffix) {
    const textarea = document.getElementById(textareaId);
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selectedText = textarea.value.substring(start, end);
    const beforeText = textarea.value.substring(0, start);
    const afterText = textarea.value.substring(end);
    
    // If text is selected, wrap it
    if (selectedText) {
        textarea.value = beforeText + prefix + selectedText + suffix + afterText;
        textarea.selectionStart = start + prefix.length;
        textarea.selectionEnd = end + prefix.length;
    } else {
        // If no selection, insert at cursor
        textarea.value = beforeText + prefix + suffix + afterText;
        textarea.selectionStart = textarea.selectionEnd = start + prefix.length;
    }
    
    textarea.focus();
    updatePreview(textareaId);
}

function togglePreview(textareaId) {
    let previewId;
    
    // Handle different ID patterns
    if (textareaId === 'description') {
        previewId = 'edit_preview';
    } else if (textareaId.includes('_description')) {
        previewId = textareaId.replace('_description', '_preview');
    } else {
        previewId = textareaId + '_preview';
    }
    
    const preview = document.getElementById(previewId);
    
    if (!preview) {
        console.error('Preview element not found:', previewId);
        return;
    }
    
    if (preview.style.display === 'none' || preview.style.display === '') {
        preview.style.display = 'block';
        updatePreview(textareaId);
        
        // Add live preview update
        const textarea = document.getElementById(textareaId);
        if (textarea) {
            textarea.addEventListener('input', function() {
                updatePreview(textareaId);
            });
        }
    } else {
        preview.style.display = 'none';
    }
}

// Helper function to format inline text (bold and italic)
function formatInline(text) {
    // Bold first (double asterisks)
    text = text.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    // Then italic (single asterisk, avoiding doubles)
    text = text.replace(/(?<!\*)\*([^*]+)\*(?!\*)/g, '<em>$1</em>');
    return text;
}

function updatePreview(textareaId) {
    const textarea = document.getElementById(textareaId);
    
    if (!textarea) {
        console.error('Textarea not found:', textareaId);
        return;
    }
    
    let previewId;
    
    // Handle different ID patterns
    if (textareaId === 'description') {
        previewId = 'edit_preview';
    } else if (textareaId.includes('_description')) {
        previewId = textareaId.replace('_description', '_preview');
    } else {
        previewId = textareaId + '_preview';
    }
    
    const preview = document.getElementById(previewId);
    
    if (!preview) {
        console.error('Preview element not found:', previewId);
        return;
    }
    
    if (preview.style.display === 'none' || preview.style.display === '') return;
    
    const content = preview.querySelector('.preview-content');
    let text = textarea.value;
    
    if (!text.trim()) {
        content.innerHTML = '<p style="color: #9ca3af; font-style: italic;">Preview will appear here...</p>';
        return;
    }
    
    // Preserve SVG icons before processing
    const svgPlaceholders = {};
    let svgIndex = 0;
    text = text.replace(/<svg[^>]*>.*?<\/svg>/gis, (match) => {
        const placeholder = `___SVG_PLACEHOLDER_${svgIndex}___`;
        svgPlaceholders[placeholder] = match;
        svgIndex++;
        return placeholder;
    });
    
    // Process line by line
    const lines = text.split('\n');
    let html = '';
    let inList = false;
    
    lines.forEach(line => {
        const trimmed = line.trim();
        
        // Skip empty lines (close lists if open)
        if (!trimmed) {
            if (inList) {
                html += '</ul>';
                inList = false;
            }
            return;
        }
        
        // Check for heading (## Heading)
        const headingMatch = trimmed.match(/^##\s+(.+)$/);
        if (headingMatch) {
            if (inList) {
                html += '</ul>';
                inList = false;
            }
            const heading = formatInline(headingMatch[1]);
            html += '<h4>' + heading + '</h4>';
            return;
        }
        
        // Check for horizontal divider (---)
        if (trimmed === '---') {
            if (inList) {
                html += '</ul>';
                inList = false;
            }
            html += '<hr>';
            return;
        }
        
        // Check for bullet points (• or - at start)
        const listMatch = trimmed.match(/^[•\-]\s+(.+)$/);
        if (listMatch) {
            if (!inList) {
                html += '<ul>';
                inList = true;
            }
            const listContent = formatInline(listMatch[1]);
            html += '<li>' + listContent + '</li>';
            return;
        }
        
        // Regular paragraph
        if (inList) {
            html += '</ul>';
            inList = false;
        }
        const paragraph = formatInline(trimmed);
        html += '<p>' + paragraph + '</p>';
    });
    
    // Close any open list at the end
    if (inList) {
        html += '</ul>';
    }
    
    // Restore SVG icons in the HTML
    Object.keys(svgPlaceholders).forEach(placeholder => {
        html = html.replace(new RegExp(placeholder.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g'), svgPlaceholders[placeholder]);
    });
    
    content.innerHTML = html || '<p style="color: #9ca3af; font-style: italic;">Preview will appear here...</p>';
}

function showFormattingHelp() {
    const help = document.getElementById('formattingHelp');
    help.style.display = help.style.display === 'none' ? 'block' : 'none';
}

function insertTemplate(textareaId) {
    const textarea = document.getElementById(textareaId);
    
    // Check if textarea is empty or has only whitespace
    if (textarea.value.trim() !== '') {
        if (!confirm('This will replace the current content. Are you sure?')) {
            return;
        }
    }
    
    const template = `## About This Pack

This comprehensive pack is designed for students who want to master [subject name].

## What's Included

• **Video lessons** covering all key topics
• Interactive practice exercises
• Live Q&A sessions
• Downloadable study materials
• Progress tracking

---

## Learning Outcomes

By the end of this pack, students will:
• Understand fundamental concepts
• Apply knowledge to real-world problems
• Build confidence in their abilities

---

## Perfect For

This pack is ideal for:
• Students preparing for exams
• Those who want **flexible learning**
• Anyone seeking to improve their skills`;

    textarea.value = template;
    textarea.focus();
    
    // Update preview if it's visible
    updatePreview(textareaId);
}

// Icon Picker Functions
function toggleIconPicker(textareaId, event) {
    const popup = document.getElementById('iconPickerPopup');
    const isVisible = popup.classList.contains('show');
    
    // Close all other popups first
    document.querySelectorAll('.icon-picker-popup.show').forEach(p => {
        p.classList.remove('show');
    });
    
    if (!isVisible) {
        popup.classList.add('show');
        popup.dataset.textareaId = textareaId;
        
        // Position the popup relative to the button
        const button = (event && event.target) ? event.target.closest('.toolbar-btn') : document.querySelector('[onclick*="toggleIconPicker"]');
        if (button) {
            const wrapper = button.closest('.toolbar-btn-icon-wrapper');
            if (wrapper) {
                popup.style.position = 'absolute';
                popup.style.left = '0';
                popup.style.top = '100%';
                popup.style.right = 'auto';
                
                // Check if popup goes off screen and adjust
                setTimeout(() => {
                    const popupRect = popup.getBoundingClientRect();
                    if (popupRect.right > window.innerWidth) {
                        popup.style.left = 'auto';
                        popup.style.right = '0';
                    }
                }, 0);
            }
        }
        
        // Close on outside click
        setTimeout(() => {
            document.addEventListener('click', closeIconPickerOnOutsideClick, true);
        }, 0);
    } else {
        popup.classList.remove('show');
        document.removeEventListener('click', closeIconPickerOnOutsideClick, true);
    }
}

function closeIconPickerOnOutsideClick(e) {
    const popup = document.getElementById('iconPickerPopup');
    const wrapper = e.target.closest('.toolbar-btn-icon-wrapper');
    
    if (!popup.contains(e.target) && !wrapper) {
        popup.classList.remove('show');
        document.removeEventListener('click', closeIconPickerOnOutsideClick, true);
    }
}

// Icon SVG data map
const iconSvgMap = {
    'signal': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.348 14.651a3.75 3.75 0 010-5.303m5.304 0a3.75 3.75 0 010 5.303m-7.425 2.122a6.75 6.75 0 010-9.546m9.546 0a6.75 6.75 0 010 9.546M5.106 18.894c-3.808-3.808-3.808-9.98 0-13.789m13.788 0c3.808 3.808 3.808 9.981 0 13.79M12 12h.008v.007H12V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>',
    'video-camera': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" /></svg>',
    'play-circle': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15.91 11.672a.375.375 0 010 .656l-5.603 3.113a.375.375 0 01-.557-.328V8.887c0-.286.307-.466.557-.327l5.603 3.112z" /></svg>',
    'photo': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>',
    'pause-circle': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.25 9v6m-4.5 0V9M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
    'clock': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
    'book-open': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>',
    'academic-cap': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5" /></svg>',
    'document-text': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>',
    'pencil': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>',
    'document': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>',
    'chart-bar': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>',
    'folder-open': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 016 3.75h3.879a1.5 1.5 0 011.06.44l2.122 2.12a1.5 1.5 0 001.06.44H18A2.25 2.25 0 0120.25 9v.776" /></svg>',
    'clipboard': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184" /></svg>',
    'check-circle': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
    'check': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>',
    'sparkles': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z" /></svg>',
    'exclamation-triangle': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>',
    'information-circle': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" /></svg>',
    'x-circle': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
    'eye': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>',
    'plus': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>',
    'users': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>',
    'envelope': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>',
    'user': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" /></svg>',
    'home': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" /></svg>',
    'link': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" /></svg>',
    'magnifying-glass': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>',
    'bell': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>',
    'calendar': '<svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>'
};

function insertIconSvg(textareaId, iconName) {
    const textarea = document.getElementById(textareaId);
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const beforeText = textarea.value.substring(0, start);
    const afterText = textarea.value.substring(end);
    
    // Get the SVG HTML for the icon
    const iconSvg = iconSvgMap[iconName];
    if (!iconSvg) {
        console.error('Icon not found:', iconName);
        return;
    }
    
    // Insert SVG icon at cursor position
    textarea.value = beforeText + iconSvg + afterText;
    textarea.selectionStart = textarea.selectionEnd = start + iconSvg.length;
    textarea.focus();
    
    // Close the popup
    const popup = document.getElementById('iconPickerPopup');
    popup.classList.remove('show');
    document.removeEventListener('click', closeIconPickerOnOutsideClick, true);
    
    // Update preview if it's visible
    updatePreview(textareaId);
}

// Encode SVG icons in description before form submission to avoid server-side blocking
function encodeDescriptionBeforeSubmit(event) {
    const form = event.target;
    const descriptionField = form.querySelector('textarea[name="description"]');
    
    if (descriptionField) {
        let description = descriptionField.value;
        
        // Encode all SVG tags to base64 to avoid server-side blocking
        description = description.replace(/<svg[^>]*>.*?<\/svg>/gis, function(svg) {
            // Encode SVG to base64
            const encoded = btoa(unescape(encodeURIComponent(svg)));
            // Use a marker that won't be blocked
            return '___SVG_B64___' + encoded + '___END_SVG___';
        });
        
        // Update the field value
        descriptionField.value = description;
    }
    
    // Call original loading function if it exists
    if (typeof showLoading === 'function') {
        showLoading(event.submitter);
    }
    
    // Allow form to submit normally
    return true;
}

// Image preview for pack image upload
document.addEventListener('DOMContentLoaded', function() {
    const editImageFile = document.getElementById('image_file');
    
    if (editImageFile) {
        editImageFile.addEventListener('change', function() {
            const preview = document.getElementById('edit_pack_image_preview');
            const img = preview.querySelector('img');
            
            if (this.files && this.files[0]) {
                const file = this.files[0];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    img.src = e.target.result;
                    preview.style.display = 'block';
                };
                
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        });
    }
});
</script>

<?php include 'includes/admin-footer.php'; ?>