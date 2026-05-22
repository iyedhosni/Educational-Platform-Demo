<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Manage Learning Packs';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle pack creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_pack') {
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_description($_POST['description'] ?? '');
    $duration_months = (int)($_POST['duration_months'] ?? 1);
    $price = (float)($_POST['price'] ?? 0);
    $level_id = (int)($_POST['level_id'] ?? 0);
    $enable_live_session = isset($_POST['enable_live_session']) ? 1 : 0;
    $subjects_included = $_POST['subjects_included'] ?? [];
    $chapters_included = $_POST['chapters_included'] ?? [];
    $image_url = '';
    
    // Handle image upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_admin_image($_FILES['image_file'], 'packs');
        if ($upload_result['success']) {
            $image_url = $upload_result['path'];
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload image.';
        }
    }
    
    $display = isset($_POST['display']) ? 1 : 0;
    
    if (empty($name) || empty($description) || $level_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } elseif (empty($error_message)) {
        try {
            $subjects_json = json_encode($subjects_included);
            $chapters_json = json_encode($chapters_included);
            
            // Check if display column exists, if not, add it
            try {
                $db->query("INSERT INTO packs (name, description, duration_months, price, level_id, subjects_included, chapters_included, enable_live_session, image_url, display, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                           [$name, $description, $duration_months, $price, $level_id, $subjects_json, $chapters_json, $enable_live_session, $image_url ?: null, $display, $user_id]);
            } catch (Exception $e) {
                // If display column doesn't exist, add it
                if (strpos($e->getMessage(), 'display') !== false) {
                    try {
                        $db->query("ALTER TABLE packs ADD COLUMN display TINYINT(1) DEFAULT 1 AFTER is_active");
                    } catch (Exception $alter_e) {
                        // Column might already exist or other error
                    }
                    // Retry insert with display
                    try {
                        $db->query("INSERT INTO packs (name, description, duration_months, price, level_id, subjects_included, chapters_included, enable_live_session, image_url, display, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                                   [$name, $description, $duration_months, $price, $level_id, $subjects_json, $chapters_json, $enable_live_session, $image_url ?: null, $display, $user_id]);
                    } catch (Exception $e2) {
                        // If image_url column doesn't exist, try without it
                        if (strpos($e2->getMessage(), 'image_url') !== false) {
                            try {
                                $db->query("ALTER TABLE packs ADD COLUMN image_url VARCHAR(255) NULL AFTER description");
                            } catch (Exception $alter_e2) {
                                // Column might already exist or other error
                            }
                            // Retry insert with both columns
                            $db->query("INSERT INTO packs (name, description, duration_months, price, level_id, subjects_included, chapters_included, enable_live_session, image_url, display, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                                       [$name, $description, $duration_months, $price, $level_id, $subjects_json, $chapters_json, $enable_live_session, $image_url ?: null, $display, $user_id]);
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
                    // Retry insert with image_url
                    $db->query("INSERT INTO packs (name, description, duration_months, price, level_id, subjects_included, chapters_included, enable_live_session, image_url, display, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                               [$name, $description, $duration_months, $price, $level_id, $subjects_json, $chapters_json, $enable_live_session, $image_url ?: null, $display, $user_id]);
                } else {
                    throw $e;
                }
            }
            
            header('Location: packs.php?message=created');
            exit;
        } catch (Exception $e) {
            $error_message = 'Failed to create pack. Please try again.';
            error_log("Pack creation error: " . $e->getMessage());
        }
    }
}

// Handle pack display toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_display') {
    $pack_id = (int)($_POST['pack_id'] ?? 0);
    $display = (int)($_POST['display'] ?? 0);

    if ($pack_id <= 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid pack selected.']);
        exit;
    } else {
        try {
            // Check if display column exists, if not, add it
            try {
                $db->query("UPDATE packs SET display = ? WHERE id = ?", [$display, $pack_id]);
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'display') !== false) {
                    // Add the column
                    try {
                        $db->query("ALTER TABLE packs ADD COLUMN display TINYINT(1) DEFAULT 1 AFTER is_active");
                    } catch (Exception $alter_e) {
                        // Column might already exist or other error
                    }
                    // Retry update
                    $db->query("UPDATE packs SET display = ? WHERE id = ?", [$display, $pack_id]);
                } else {
                    throw $e;
                }
            }
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Display status updated successfully!', 'display' => $display]);
            exit;
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to update display status.']);
            error_log("Pack display toggle error: " . $e->getMessage());
            exit;
        }
    }
}

// Handle pack deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_pack') {
    $pack_id = (int)($_POST['pack_id'] ?? 0);

    if ($pack_id <= 0) {
        $error_message = 'Invalid pack selected.';
    } else {
        try {
            $db->query("DELETE FROM pack_codes WHERE pack_id = ?", [$pack_id]);
            $db->query("DELETE FROM packs WHERE id = ?", [$pack_id]);

            header('Location: packs.php?message=deleted');
            exit;
        } catch (Exception $e) {
            $error_message = 'Failed to delete pack. Please try again.';
            error_log("Pack deletion error: " . $e->getMessage());
        }
    }
}

// Get all packs with their details
try {
    $packs = $db->fetchAll("SELECT p.*, l.name as level_name, u.full_name as created_by_name,
                           (SELECT COUNT(*) FROM pack_codes WHERE pack_id = p.id) as total_codes,
                           (SELECT COUNT(*) FROM pack_codes WHERE pack_id = p.id AND is_used = 1) as used_codes
                           FROM packs p 
                           JOIN levels l ON p.level_id = l.id 
                           JOIN users u ON p.created_by = u.id 
                           ORDER BY p.created_at DESC");
} catch (Exception $e) {
    $packs = [];
    error_log("Failed to fetch packs: " . $e->getMessage());
}

// Get levels for dropdown
try {
    $levels = $db->fetchAll("SELECT * FROM levels ORDER BY order_index, name");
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

// Note: Chapters will be loaded via AJAX based on selected subjects

// Statistics
$stats = [
    'total_packs' => count($packs),
    'active_packs' => count(array_filter($packs, fn($p) => $p['is_active'])),
    'total_codes' => array_sum(array_column($packs, 'total_codes')),
    'used_codes' => array_sum(array_column($packs, 'used_codes')),
];

// Handle messages
if (isset($_GET['message'])) {
    $messages = [
        'created' => 'Pack created successfully!',
        'updated' => 'Pack updated successfully!',
        'deleted' => 'Pack deleted successfully!'
    ];
    if (isset($messages[$_GET['message']])) {
        $success_message = $messages[$_GET['message']];
    }
}

include 'includes/admin-header.php';
?>

<style>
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

/* Modern Pack Card Styles */
.pack-card-modern {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 1px 2px rgba(0, 0, 0, 0.06);
}

.pack-card-modern:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1), 0 6px 12px rgba(0, 0, 0, 0.08);
}

.pack-card-header-modern {
    padding: 1.5rem;
    background: linear-gradient(to bottom, #ffffff, #f9fafb);
    border-bottom: 1px solid #e5e7eb;
    position: relative;
}

.pack-badges {
    position: absolute;
    top: 1rem;
    right: 1rem;
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    align-items: flex-start;
}

.pack-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
}

.pack-badge.active {
    background: #d1fae5;
    color: #065f46;
}

.pack-badge.inactive {
    background: #f3f4f6;
    color: #6b7280;
}

.pack-badge.live-enabled {
    background: #fef3c7;
    color: #92400e;
}

.pack-title-section {
    max-width: 70%;
}

.pack-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #111827;
    margin-bottom: 0.25rem;
    line-height: 1.3;
}

.pack-level {
    font-size: 0.875rem;
    color: #6b7280;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.pack-pricing {
    display: flex;
    gap: 2rem;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #f3f4f6;
}

.pack-price-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.pack-price-icon {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
    font-size: 0.875rem;
}

.pack-duration-icon {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    color: white;
    font-size: 0.875rem;
}

.pack-price-value {
    display: flex;
    flex-direction: column;
}

.pack-price-amount {
    font-size: 1.25rem;
    font-weight: 700;
    color: #111827;
    line-height: 1;
}

.pack-price-label {
    font-size: 0.75rem;
    color: #9ca3af;
    margin-top: 0.125rem;
}

.pack-body-modern {
    padding: 1.5rem;
}

.pack-description {
    color: #4b5563;
    line-height: 1.6;
    margin-bottom: 1.5rem;
    font-size: 0.9rem;
}

/* Formatted Description Styles for Admin Panel */
.pack-description h4 {
    color: #111827;
    font-size: 1rem;
    font-weight: 600;
    margin: 0.75rem 0 0.5rem 0;
}

.pack-description h4:first-child {
    margin-top: 0;
}

.pack-description ul {
    margin: 0.5rem 0;
    padding-left: 1.5rem;
    list-style-type: disc;
}

.pack-description li {
    margin: 0.25rem 0;
    line-height: 1.5;
}

.pack-description strong {
    font-weight: 600;
    color: #111827;
}

.pack-description em {
    font-style: italic;
}

.pack-description hr {
    border: none;
    border-top: 1px solid #e5e7eb;
    margin: 0.75rem 0;
}

.pack-description p {
    margin: 0.5rem 0;
}

.pack-description p:first-child {
    margin-top: 0;
}

.pack-description p:last-child {
    margin-bottom: 0;
}

.pack-info-section {
    background: #f9fafb;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
    border: 1px solid #f3f4f6;
}

.pack-info-title {
    font-size: 0.8rem;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.pack-subjects-list {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.pack-subject-tag {
    padding: 0.375rem 0.75rem;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    font-size: 0.8rem;
    color: #374151;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
}

.pack-live-indicator {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    border: 1px solid #fcd34d;
    border-radius: 8px;
    padding: 0.875rem;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.pack-live-icon {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: white;
    border-radius: 8px;
    color: #f59e0b;
    font-size: 1rem;
}

.pack-live-text {
    font-size: 0.875rem;
    font-weight: 600;
    color: #78350f;
}

.pack-stats-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.pack-stat-item {
    text-align: center;
    padding: 1rem;
    background: #f9fafb;
    border-radius: 8px;
    border: 1px solid #f3f4f6;
}

.pack-stat-value {
    font-size: 1.75rem;
    font-weight: 700;
    color: #111827;
    line-height: 1;
}

.pack-stat-label {
    font-size: 0.75rem;
    color: #6b7280;
    margin-top: 0.375rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.pack-actions {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.75rem;
}

.pack-inactive {
    opacity: 0.6;
}

/* Statistics Cards Responsive */
@media (max-width: 1200px) {
    .row .col-3 {
        flex: 0 0 50%;
        max-width: 50%;
    }
}

@media (max-width: 768px) {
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

/* Filter Controls Responsive */
.filter-controls-card {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
}

.filter-controls-body {
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    overflow-x: hidden;
}

.filter-controls-row {
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
}

.filter-controls-row > div {
    box-sizing: border-box;
}

.filter-input,
.filter-select {
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
}

@media (max-width: 768px) {
    .filter-controls-card {
        margin-top: 1rem !important;
    }
    
    .filter-controls-body {
        padding: 0.875rem !important;
    }
    
    .filter-controls-row {
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 1rem;
    }
    
    .filter-controls-row > div {
        flex: 0 0 100% !important;
        max-width: 100% !important;
        width: 100% !important;
        padding-left: 0;
        padding-right: 0;
    }
    
    .filter-col-search,
    .filter-col-level,
    .filter-col-clear {
        flex: 0 0 100% !important;
        max-width: 100% !important;
        width: 100% !important;
    }
    
    .filter-form-group {
        margin-bottom: 0 !important;
        width: 100%;
    }
    
    .filter-input,
    .filter-select,
    .filter-controls-body .form-control {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box;
        min-width: 0 !important;
    }
    
    .filter-clear-btn {
        width: 100% !important;
    }
    
    .filter-results {
        margin-top: 0.5rem !important;
        text-align: center;
    }
}

@media (max-width: 480px) {
    .filter-controls-card {
        margin-top: 0.75rem !important;
    }
    
    .filter-controls-body {
        padding: 0.75rem !important;
    }
    
    .filter-label {
        font-size: 0.75rem !important;
        margin-bottom: 0.375rem !important;
    }
    
    .filter-input,
    .filter-select,
    .filter-controls-body .form-control,
    .filter-clear-btn {
        height: 2.5rem !important;
        font-size: 0.875rem !important;
    }
    
    .filter-results {
        font-size: 0.75rem !important;
        margin-top: 0.75rem !important;
    }
}
</style>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Learning Packs</h1>
        <p class="text-muted">Create and manage learning packs with subscription-based access</p>
    </div>
    <button class="btn btn-primary btn-lg" onclick="openModal('createPackModal')">
        <?php echo icon('plus', 'md'); ?>
        Create Pack
    </button>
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
                    <div class="kpi-number"><?php echo number_format($stats['total_packs'] ?? 0); ?></div>
                    <div class="kpi-label">Total Packs</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('cube','xs'); ?> Learning Packs</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('cube', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.2s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['active_packs'] ?? 0); ?></div>
                    <div class="kpi-label">Active Packs</div>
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
                    <div class="kpi-number"><?php echo number_format($stats['total_codes'] ?? 0); ?></div>
                    <div class="kpi-label">Total Codes</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('key','xs'); ?> Access Codes</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('key', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.4s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['used_codes'] ?? 0); ?></div>
                    <div class="kpi-label">Used Codes</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('check-circle','xs'); ?> Redeemed</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('check-circle', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Packs Grid -->
<?php if (empty($packs)): ?>
    <div class="card">
        <div class="card-body text-center" style="padding: var(--space-16);">
            <div style="margin-bottom: var(--space-6); opacity: 0.5;"><?php echo icon('cube', '2xl'); ?></div>
            <h3 class="text-gray-700 mb-3">No Packs Created</h3>
            <p class="text-muted mb-6">Create your first learning pack to start offering subscription-based content</p>
            <button class="btn btn-primary btn-lg" onclick="openModal('createPackModal')">
                Create First Pack
            </button>
        </div>
    </div>
<?php else: ?>
    <!-- Filter Controls -->
    <div class="card mb-6 filter-controls-card" style="margin-top: 2rem;">
        <div class="card-body filter-controls-body" style="padding: 1rem;">
            <div class="row filter-controls-row" style="align-items: end;">
                <div class="col-7 filter-col-search">
                    <div class="form-group filter-form-group" style="margin-bottom: 0;">
                        <label for="searchPacks" class="form-label filter-label" style="margin-bottom: 0.25rem; font-weight: 600; font-size: 0.8rem;">
                            <?php echo icon('magnifying-glass', 'xs'); ?> Search Packs
                        </label>
                        <input 
                            type="text" 
                            id="searchPacks" 
                            class="form-control form-control-sm filter-input" 
                            placeholder="Search by pack name..."
                            onkeyup="filterPacks()"
                            style="height: 2.25rem;"
                        >
                    </div>
                </div>
                <div class="col-3 filter-col-level">
                    <div class="form-group filter-form-group" style="margin-bottom: 0;">
                        <label for="filterLevel" class="form-label filter-label" style="margin-bottom: 0.25rem; font-weight: 600; font-size: 0.8rem;">
                            <?php echo icon('academic-cap', 'xs'); ?> Filter by Level
                        </label>
                        <select id="filterLevel" class="form-control form-control-sm filter-select" onchange="filterPacks()" style="height: 2.25rem; border-radius: 6px; border: 1px solid #d1d5db; padding: 0.375rem 0.75rem; font-size: 0.875rem; background-color: white;">
                            <option value="">All Levels</option>
                            <?php foreach ($levels as $level): ?>
                                <option value="<?php echo htmlspecialchars($level['name']); ?>">
                                    <?php echo htmlspecialchars($level['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-2 filter-col-clear">
                    <button class="btn btn-outline btn-sm w-100 filter-clear-btn" onclick="clearFilters()" style="height: 2.25rem;">
                        <?php echo icon('x-mark', 'xs'); ?> Clear
                    </button>
                </div>
            </div>
            <div id="filterResults" class="filter-results" style="margin-top: 0.75rem; font-size: 0.8rem; color: #6b7280;">
                Showing <strong id="visibleCount"><?php echo count($packs); ?></strong> of <strong><?php echo count($packs); ?></strong> packs
            </div>
        </div>
    </div>
    
    <div id="packsGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 2rem; margin-bottom: 2rem; margin-top: 2rem;">
        <?php foreach ($packs as $pack): ?>
            <div class="pack-card-modern slide-in-up <?php echo !$pack['is_active'] ? 'pack-inactive' : ''; ?>" 
                 data-pack-name="<?php echo htmlspecialchars(strtolower($pack['name'])); ?>"
                 data-pack-level="<?php echo htmlspecialchars($pack['level_name']); ?>">
                <!-- Header with badges, title, level, price, and duration -->
                <div class="pack-card-header-modern">
                    <div class="pack-badges">
                        <?php if ($pack['is_active']): ?>
                            <span class="pack-badge active">
                                <?php echo icon('check-circle', 'xs'); ?> Active
                            </span>
                        <?php else: ?>
                            <span class="pack-badge inactive">
                                <?php echo icon('x-circle', 'xs'); ?> Inactive
                            </span>
                        <?php endif; ?>
                        <?php 
                        // Check if display column exists, default to true if not
                        $is_displayed = isset($pack['display']) ? (int)$pack['display'] : 1;
                        if ($is_displayed): ?>
                            <span class="pack-badge active" style="background: #dbeafe; color: #1e40af;">
                                <?php echo icon('eye', 'xs'); ?> Displayed
                            </span>
                        <?php else: ?>
                            <span class="pack-badge inactive" style="background: #fee2e2; color: #991b1b;">
                                <i class="fa-solid fa-eye-slash" style="font-size: 0.7rem;"></i> Hidden
                            </span>
                        <?php endif; ?>
                        <?php if ($pack['enable_live_session']): ?>
                            <span class="pack-badge live-enabled">
                                <?php echo icon('video-camera', 'xs'); ?> Live
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="pack-title-section">
                        <h4 class="pack-title">
                        <?php echo icon('cube', 'sm'); ?> <?php echo htmlspecialchars($pack['name']); ?>
                    </h4>
                        <p class="pack-level">
                            <?php echo icon('academic-cap', 'xs'); ?>
                        <?php echo htmlspecialchars($pack['level_name']); ?>
                    </p>
                </div>
                
                    <div class="pack-pricing">
                        <div class="pack-price-item">
                            <div class="pack-price-icon">
                                <?php echo icon('currency-dollar', 'sm'); ?>
                            </div>
                            <div class="pack-price-value">
                                <span class="pack-price-amount"><?php echo number_format($pack['price'] ?? 0, 2); ?> DTN</span>
                                <span class="pack-price-label">Price</span>
                            </div>
                        </div>
                        <div class="pack-price-item">
                            <div class="pack-duration-icon">
                                <?php echo icon('calendar', 'sm'); ?>
                            </div>
                            <div class="pack-price-value">
                                <span class="pack-price-amount"><?php echo $pack['duration_months']; ?> Months</span>
                                <span class="pack-price-label">Duration</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Body with description, subjects, chapters, stats, and actions -->
                <div class="pack-body-modern">
                    <div class="pack-description">
                        <?php echo format_description($pack['description']); ?>
                    </div>
                    
                    <?php
                    // Get subjects and chapters for this pack
                    $pack_subjects = [];
                    $pack_chapters_count = 0;
                    if (!empty($pack['subjects_included'])) {
                        $subject_ids = json_decode($pack['subjects_included'], true);
                        if (is_array($subject_ids) && !empty($subject_ids)) {
                            $placeholders = str_repeat('?,', count($subject_ids) - 1) . '?';
                            $pack_subjects = $db->fetchAll("SELECT name FROM subjects WHERE id IN ($placeholders)", $subject_ids);
                        }
                    }
                    if (!empty($pack['chapters_included'])) {
                        $chapter_ids = json_decode($pack['chapters_included'], true);
                        if (is_array($chapter_ids)) {
                            $pack_chapters_count = count($chapter_ids);
                        }
                    }
                    ?>
                    
                        <?php if (!empty($pack_subjects)): ?>
                    <div class="pack-info-section">
                        <div class="pack-info-title">
                            <?php echo icon('book-open', 'xs'); ?>
                            Subjects (<?php echo count($pack_subjects); ?>)
                        </div>
                        <div class="pack-subjects-list">
                            <?php foreach ($pack_subjects as $subject): ?>
                                <span class="pack-subject-tag">
                                    <?php echo icon('book-open', 'xs'); ?>
                                        <?php echo htmlspecialchars($subject['name']); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php if ($pack_chapters_count > 0): ?>
                            <div style="margin-top: 0.75rem; font-size: 0.8rem; color: #6b7280;">
                                <?php echo icon('folder', 'xs'); ?>
                                <strong><?php echo $pack_chapters_count; ?></strong> chapter<?php echo $pack_chapters_count !== 1 ? 's' : ''; ?> included
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($pack['enable_live_session']): ?>
                    <div class="pack-live-indicator">
                        <div class="pack-live-icon">
                            <?php echo icon('video-camera', 'sm'); ?>
                            </div>
                        <span class="pack-live-text">
                            Live Sessions Included
                        </span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="pack-stats-grid">
                        <div class="pack-stat-item">
                            <div class="pack-stat-value" style="color: #f59e0b;">
                                <?php echo $pack['total_codes']; ?>
                            </div>
                            <div class="pack-stat-label">Total Codes</div>
                        </div>
                        <div class="pack-stat-item">
                            <div class="pack-stat-value" style="color: #22c55e;">
                                <?php echo $pack['used_codes']; ?>
                            </div>
                            <div class="pack-stat-label">Used Codes</div>
                        </div>
                    </div>
                    
                    <div class="pack-actions">
                        <a href="edit-pack.php?id=<?php echo $pack['id']; ?>" class="btn btn-secondary btn-sm">
                            <?php echo icon('pencil', 'sm'); ?> Edit
                        </a>
                        <a href="generate-codes.php?pack_id=<?php echo $pack['id']; ?>" class="btn btn-info btn-sm">
                            <?php echo icon('key', 'sm'); ?> Codes
                        </a>
                        <button class="btn btn-outline btn-sm" onclick="viewPackDetails(<?php echo $pack['id']; ?>)">
                            <?php echo icon('eye', 'sm'); ?> View
                        </button>
                        <?php 
                        $is_displayed = isset($pack['display']) ? (int)$pack['display'] : 1;
                        $display_btn_class = $is_displayed ? 'btn-warning' : 'btn-success';
                        $display_btn_text = $is_displayed ? 'Hide' : 'Show';
                        ?>
                        <button class="btn <?php echo $display_btn_class; ?> btn-sm" onclick="togglePackDisplay(<?php echo $pack['id']; ?>, <?php echo $is_displayed ? '0' : '1'; ?>)">
                            <?php if ($is_displayed): ?>
                                <i class="fa-solid fa-eye-slash" style="font-size: 0.875rem;"></i> <?php echo $display_btn_text; ?>
                            <?php else: ?>
                                <?php echo icon('eye', 'sm'); ?> <?php echo $display_btn_text; ?>
                            <?php endif; ?>
                        </button>
                        <form method="POST" action="" class="d-inline" onsubmit="return confirm('Delete pack &quot;<?php echo htmlspecialchars($pack['name'], ENT_QUOTES, 'UTF-8'); ?>&quot;? This cannot be undone.');">
                            <input type="hidden" name="action" value="delete_pack">
                            <input type="hidden" name="pack_id" value="<?php echo $pack['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-sm">
                                <?php echo icon('trash', 'sm'); ?> Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Create Pack Modal -->
<div class="modal" id="createPackModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Create New Learning Pack</h3>
            <button class="modal-close" onclick="closeModal('createPackModal')">×</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" onsubmit="encodeDescriptionBeforeSubmit(event)">
            <input type="hidden" name="action" value="create_pack">
            <div class="modal-body">
                <div class="form-group">
                    <label for="create_name" class="form-label required">Pack Name</label>
                    <input type="text" id="create_name" name="name" class="form-control" required placeholder="e.g., Complete Mathematics Course">
                </div>
                
                <div class="form-group">
                    <label for="create_image_file" class="form-label">Pack Image</label>
                    <input type="file" id="create_image_file" name="image_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml">
                    <small class="form-hint">Optional: Upload an image for this pack (Max 5MB)</small>
                    <div id="create_pack_image_preview" style="margin-top: 0.5rem; display: none;">
                        <img src="" alt="Preview" style="max-width: 200px; max-height: 150px; border-radius: 6px; border: 1px solid #e5e7eb;">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="create_description" class="form-label required">Description</label>
                    
                    <!-- Formatting Toolbar -->
                    <div class="description-toolbar">
                        <button type="button" class="toolbar-btn" onclick="insertFormat('create_description', '**', '**')" title="Bold">
                            <span class="toolbar-icon">B</span>
                        </button>
                        <button type="button" class="toolbar-btn" onclick="insertFormat('create_description', '*', '*')" title="Italic">
                            <span class="toolbar-icon">I</span>
                        </button>
                        <button type="button" class="toolbar-btn" onclick="insertFormat('create_description', '\n• ', '')" title="Bullet Point">
                            <span class="toolbar-icon">•</span>
                        </button>
                        <button type="button" class="toolbar-btn" onclick="insertFormat('create_description', '\n## ', '')" title="Heading">
                            <span class="toolbar-icon">H</span>
                        </button>
                        <button type="button" class="toolbar-btn" onclick="insertFormat('create_description', '\n---\n', '')" title="Divider">
                            <span class="toolbar-icon">—</span>
                        </button>
                        <div class="toolbar-divider"></div>
                        <div class="toolbar-btn-icon-wrapper">
                            <button type="button" class="toolbar-btn" onclick="toggleIconPicker('create_description', event)" title="Insert Icons">
                                <?php echo icon('sparkles', 'xs'); ?> Icons
                            </button>
                            <div id="iconPickerPopup" class="icon-picker-popup">
                                <div class="icon-picker-header">Insert Icons</div>
                                <div class="icon-picker-categories">
                                    <div class="icon-category">
                                        <div class="icon-category-title">Live & Media</div>
                                        <div class="icon-grid">
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'signal')" title="Live"><?php echo icon('signal', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'video-camera')" title="Video"><?php echo icon('video-camera', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'play-circle')" title="Play"><?php echo icon('play-circle', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'photo')" title="Photo"><?php echo icon('photo', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'pause-circle')" title="Pause"><?php echo icon('pause-circle', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'signal')" title="Broadcast"><?php echo icon('signal', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'clock')" title="Time"><?php echo icon('clock', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'video-camera')" title="Camera"><?php echo icon('video-camera', 'sm'); ?></div>
                                        </div>
                                    </div>
                                    <div class="icon-category">
                                        <div class="icon-category-title">Education</div>
                                        <div class="icon-grid">
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'book-open')" title="Books"><?php echo icon('book-open', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'academic-cap')" title="Graduation"><?php echo icon('academic-cap', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'document-text')" title="Document"><?php echo icon('document-text', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'pencil')" title="Pencil"><?php echo icon('pencil', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'document')" title="File"><?php echo icon('document', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'chart-bar')" title="Chart"><?php echo icon('chart-bar', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'folder-open')" title="Folder"><?php echo icon('folder-open', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'clipboard')" title="Clipboard"><?php echo icon('clipboard', 'sm'); ?></div>
                                        </div>
                                    </div>
                                    <div class="icon-category">
                                        <div class="icon-category-title">Actions & Status</div>
                                        <div class="icon-grid">
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'check-circle')" title="Check"><?php echo icon('check-circle', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'check')" title="Checkmark"><?php echo icon('check', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'sparkles')" title="Sparkles"><?php echo icon('sparkles', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'exclamation-triangle')" title="Warning"><?php echo icon('exclamation-triangle', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'information-circle')" title="Info"><?php echo icon('information-circle', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'x-circle')" title="Cancel"><?php echo icon('x-circle', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'eye')" title="View"><?php echo icon('eye', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'plus')" title="Add"><?php echo icon('plus', 'sm'); ?></div>
                                        </div>
                                    </div>
                                    <div class="icon-category">
                                        <div class="icon-category-title">Communication</div>
                                        <div class="icon-grid">
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'users')" title="Users"><?php echo icon('users', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'envelope')" title="Email"><?php echo icon('envelope', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'user')" title="User"><?php echo icon('user', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'home')" title="Home"><?php echo icon('home', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'link')" title="Link"><?php echo icon('link', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'magnifying-glass')" title="Search"><?php echo icon('magnifying-glass', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'bell')" title="Notification"><?php echo icon('bell', 'sm'); ?></div>
                                            <div class="icon-item" onclick="insertIconSvg('create_description', 'calendar')" title="Calendar"><?php echo icon('calendar', 'sm'); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="toolbar-divider"></div>
                        <button type="button" class="toolbar-btn" onclick="insertTemplate('create_description')" title="Insert Template">
                            <span class="toolbar-icon">📄</span> Template
                        </button>
                        <button type="button" class="toolbar-btn" onclick="togglePreview('create')" title="Toggle Preview">
                            <span class="toolbar-icon">👁</span> Preview
                        </button>
                        <button type="button" class="toolbar-btn" onclick="showFormattingHelp()" title="Help">
                            <span class="toolbar-icon">?</span>
                        </button>
                    </div>
                    
                    <textarea id="create_description" name="description" class="form-control description-input" rows="6" required placeholder="Describe what's included in this pack... 

💡 Tip: Click the 'Template' button to get started with a pre-formatted example!"></textarea>
                    
                    <!-- Preview Panel -->
                    <div id="create_preview" class="description-preview" style="display: none;">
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
                            <label for="create_level_id" class="form-label required">Educational Level</label>
                            <select id="create_level_id" name="level_id" class="form-control" required>
                                <option value="">Select Level</option>
                                <?php foreach ($levels as $level): ?>
                                    <option value="<?php echo $level['id']; ?>">
                                        <?php echo htmlspecialchars($level['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="form-group">
                            <label for="create_duration" class="form-label required">Duration (months)</label>
                            <input type="number" id="create_duration" name="duration_months" class="form-control" value="1" min="1" required>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="form-group">
                            <label for="create_price" class="form-label required">Price (DTN)</label>
                            <input type="number" id="create_price" name="price" class="form-control" value="0" min="0" step="0.01" required>
                        </div>
                    </div>
                </div>
                
                <!-- Subject Selection (appears after level is selected) -->
                <div id="subjectSelectionContainer" style="display: none; margin-top: 1.5rem;">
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
                            <i class="fa-solid fa-info-circle"></i> No subjects selected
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
                
                <div class="form-check mb-3">
                    <input type="checkbox" id="create_enable_live" name="enable_live_session" class="form-check-input" checked>
                    <label for="create_enable_live" class="form-check-label">Enable Live Sessions for this pack</label>
                </div>
                
                <div class="form-check mb-4">
                    <input type="checkbox" id="create_display" name="display" class="form-check-input" checked>
                    <label for="create_display" class="form-check-label">Display to clients/students</label>
                    <small class="form-hint d-block mt-1">If unchecked, this pack will be hidden from students but still visible in admin panel</small>
                </div>
                
                <div class="alert alert-info">
                    💡 <strong>Tip:</strong> Select a level first, then choose the subjects you want to include. Optionally select specific chapters - if none are selected, all chapters from selected subjects will be included.
                </div>
                                </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createPackModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Pack</button>
                </div>
            </form>
    </div>
</div>

<script>
// Subjects data from PHP - separated into two groups
const educational-platformSubjects = <?php echo json_encode($educational-platform_subjects ?? []); ?>;
const teacherSubjects = <?php echo json_encode($teacher_subjects ?? []); ?>;
const allSubjects = <?php echo json_encode($subjects); ?>;

function viewPackDetails(packId) {
    window.location.href = 'edit-pack.php?id=' + packId;
}

function togglePackDisplay(packId, newDisplay) {
    if (!confirm(newDisplay ? 'Show this pack to clients/students?' : 'Hide this pack from clients/students?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'toggle_display');
    formData.append('pack_id', packId);
    formData.append('display', newDisplay);
    
    fetch('packs.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Reload the page to show updated status
            window.location.reload();
        } else {
            alert(data.message || 'Failed to update display status.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating display status.');
    });
}

// Listen to level selection change
document.getElementById('create_level_id')?.addEventListener('change', function() {
    const levelId = parseInt(this.value);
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
        const chapterContainer = document.getElementById('chapterSelectionContainer');
        if (chapterContainer) chapterContainer.style.display = 'none';
    }
});

// Create subject card element
function createSubjectCard(subject, type = 'educational-platform') {
    const card = document.createElement('div');
    card.className = 'subject-card';
    if (type === 'teacher') {
        card.classList.add('teacher-subject-card');
    }
    card.dataset.subjectId = subject.id;
    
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
            <i class="fa-solid fa-check" style="display: none;"></i>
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
        <input type="checkbox" name="subjects_included[]" value="${subject.id}" style="display: none;">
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
    
    if (!countEl) return;
    
    if (selected === 0) {
        countEl.innerHTML = '<i class="fa-solid fa-info-circle"></i> No subjects selected';
        countEl.style.color = 'var(--gray-600)';
    } else {
        countEl.innerHTML = `<i class="fa-solid fa-check-circle"></i> ${selected} subject${selected !== 1 ? 's' : ''} selected`;
        countEl.style.color = '#22c55e';
    }
}

// Load chapters for selected subjects via AJAX
function loadChaptersForSelectedSubjects() {
    const selectedSubjects = Array.from(document.querySelectorAll('.subject-card.selected'))
        .map(card => parseInt(card.dataset.subjectId));
    
    const chapterContainer = document.getElementById('chapterSelectionContainer');
    const chaptersContainer = document.getElementById('chaptersBySubjectContainer');
    
    if (!chapterContainer || !chaptersContainer) return;
    
    if (selectedSubjects.length === 0) {
        chapterContainer.style.display = 'none';
        chaptersContainer.innerHTML = '';
        updateSelectedChaptersCount();
        return;
    }
    
    // Fetch chapters for selected subjects
    fetch('get_data.php?action=get_chapters_by_subjects&subject_ids=' + selectedSubjects.join(','))
        .then(response => response.json())
        .then(data => {
            if (data.success && data.chapters_by_subject) {
                const relevantChapters = data.chapters_by_subject;
                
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
        })
        .catch(error => {
            console.error('Error loading chapters:', error);
        });
}

// Render chapter section for a subject
function renderChapterSection(subjectData, container, isTeacher = false) {
    const section = document.createElement('div');
    section.className = 'chapter-selection-section' + (isTeacher ? ' teacher-subject' : '');
    
    // Escape HTML for security (XSS prevention)
    const escapeHtml = (text) => {
        if (text == null || text === undefined) {
            return '';
        }
        const div = document.createElement('div');
        div.textContent = String(text);
        return div.innerHTML;
    };
    
    // Ensure subject_name and teacher_name are properly escaped to prevent XSS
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
        <div class="chapter-selection-card" 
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
            <input type="checkbox" name="chapters_included[]" value="${chapter.id}" style="display: none;">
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
    const countEl = document.getElementById('selectedChaptersCount');
    if (!countEl) return;
    
    const selected = document.querySelectorAll('.chapter-selection-card.selected').length;
    
    if (selected === 0) {
        countEl.innerHTML = '<i class="fa-solid fa-info-circle"></i> No chapters selected (all chapters from selected subjects will be included)';
        countEl.style.color = 'var(--gray-600)';
    } else {
        countEl.innerHTML = `<i class="fa-solid fa-check-circle"></i> ${selected} chapter${selected !== 1 ? 's' : ''} selected`;
        countEl.style.color = '#22c55e';
    }
}

// Auto-focus
document.getElementById('createPackModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        setTimeout(() => document.getElementById('create_name')?.focus(), 300);
    }
});

// Filter Packs Functions
function filterPacks() {
    const searchInput = document.getElementById('searchPacks').value.toLowerCase();
    const levelFilter = document.getElementById('filterLevel').value;
    const packCards = document.querySelectorAll('.pack-card-modern');
    
    let visibleCount = 0;
    
    packCards.forEach(card => {
        const packName = card.dataset.packName;
        const packLevel = card.dataset.packLevel;
        
        // Check if pack matches search criteria
        const matchesSearch = searchInput === '' || packName.includes(searchInput);
        const matchesLevel = levelFilter === '' || packLevel === levelFilter;
        
        if (matchesSearch && matchesLevel) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    
    // Update visible count
    document.getElementById('visibleCount').textContent = visibleCount;
    
    // Show no results message if needed
    const packsGrid = document.getElementById('packsGrid');
    let noResultsMsg = document.getElementById('noResultsMessage');
    
    if (visibleCount === 0) {
        if (!noResultsMsg) {
            noResultsMsg = document.createElement('div');
            noResultsMsg.id = 'noResultsMessage';
            noResultsMsg.className = 'card';
            noResultsMsg.innerHTML = `
                <div class="card-body text-center" style="padding: 3rem;">
                    <div style="font-size: 3rem; opacity: 0.3; margin-bottom: 1rem;">🔍</div>
                    <h3 class="text-gray-700 mb-2">No Packs Found</h3>
                    <p class="text-muted">Try adjusting your search or filter criteria</p>
                </div>
            `;
            packsGrid.parentNode.insertBefore(noResultsMsg, packsGrid);
        }
        noResultsMsg.style.display = 'block';
        packsGrid.style.display = 'none';
    } else {
        if (noResultsMsg) {
            noResultsMsg.style.display = 'none';
        }
        packsGrid.style.display = 'grid';
    }
}

function clearFilters() {
    document.getElementById('searchPacks').value = '';
    document.getElementById('filterLevel').value = '';
    filterPacks();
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

function togglePreview(prefix) {
    const textareaId = prefix + '_description';
    const previewId = prefix + '_preview';
    const preview = document.getElementById(previewId);
    
    if (preview.style.display === 'none') {
        preview.style.display = 'block';
        updatePreview(textareaId);
        
        // Add live preview update
        const textarea = document.getElementById(textareaId);
        textarea.addEventListener('input', function() {
            updatePreview(textareaId);
        });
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
    const prefix = textareaId.replace('_description', '');
    const preview = document.getElementById(prefix + '_preview');
    
    if (!preview || preview.style.display === 'none') return;
    
    const content = preview.querySelector('.preview-content');
    const text = textarea.value;
    
    if (!text.trim()) {
        content.innerHTML = '<p style="color: #9ca3af; font-style: italic;">Preview will appear here...</p>';
        return;
    }
    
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

function insertIcon(textareaId, icon) {
    const textarea = document.getElementById(textareaId);
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const beforeText = textarea.value.substring(0, start);
    const afterText = textarea.value.substring(end);
    
    // Insert icon at cursor position
    textarea.value = beforeText + icon + afterText;
    textarea.selectionStart = textarea.selectionEnd = start + icon.length;
    textarea.focus();
    
    // Close the popup
    const popup = document.getElementById('iconPickerPopup');
    popup.classList.remove('show');
    document.removeEventListener('click', closeIconPickerOnOutsideClick, true);
    
    // Update preview if it's visible
    updatePreview(textareaId);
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
    const createImageFile = document.getElementById('create_image_file');
    
    if (createImageFile) {
        createImageFile.addEventListener('change', function() {
            const preview = document.getElementById('create_pack_image_preview');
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
