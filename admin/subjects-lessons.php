<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Subjects & Lessons Management';
$additional_css = [];

$error_message = '';
$success_message = '';

// Initialize form variables
$name = '';
$description = '';

// Get level filter from URL (when coming from levels.php)
$level_filter = (int)($_GET['level_id'] ?? 0);

// Handle messages from redirects
if (isset($_GET['message'])) {
    $messages = [
        'subject_created' => 'Subject created successfully!',
        'subject_updated' => 'Subject updated successfully!',
        'subject_deleted' => 'Subject deleted successfully!',
        'chapter_created' => 'Chapter created successfully!',
        'chapter_updated' => 'Chapter updated successfully!',
        'chapter_deleted' => 'Chapter deleted successfully!',
        'lesson_created' => 'Lesson created successfully!',
        'lesson_updated' => 'Lesson updated successfully!',
        'lesson_deleted' => 'Lesson deleted successfully!',
        'lesson_reordered' => 'Lessons reordered successfully!',
        'bulk_deleted' => 'Items deleted successfully!',
        'bulk_activated' => 'Items activated successfully!',
        'bulk_deactivated' => 'Items deactivated successfully!',
        'exported' => 'Data exported successfully!',
        'imported' => 'Data imported successfully!'
    ];
    if (isset($messages[$_GET['message']])) {
        $success_message = $messages[$_GET['message']];
    }
}

// ==================== SUBJECT OPERATIONS ====================

// Handle subject creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_subject') {
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $level_id = (int)($_POST['level_id'] ?? 0);
    $color_code = sanitize_input($_POST['color_code'] ?? '#3498db');
    $icon = sanitize_input($_POST['icon'] ?? '');
    
    if (empty($name) || $level_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } else {
        try {
            $db->query("INSERT INTO subjects (name, description, level_id, color_code, icon) VALUES (?, ?, ?, ?, ?)", 
                       [$name, $description, $level_id, $color_code, $icon]);
            $success_message = 'Subject created successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to create subject. Please try again.';
            error_log("Subject creation error: " . $e->getMessage());
        }
    }
}

// Handle subject update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_subject') {
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $level_id = (int)($_POST['level_id'] ?? 0);
    $color_code = sanitize_input($_POST['color_code'] ?? '#3498db');
    $icon = sanitize_input($_POST['icon'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($name) || $level_id <= 0 || $subject_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } else {
        try {
            $db->query("UPDATE subjects SET name = ?, description = ?, level_id = ?, color_code = ?, icon = ?, is_active = ? WHERE id = ?", 
                       [$name, $description, $level_id, $color_code, $icon, $is_active, $subject_id]);
            $success_message = 'Subject updated successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to update subject. Please try again.';
            error_log("Subject update error: " . $e->getMessage());
        }
    }
}

// Handle subject delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_subject') {
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    
    if ($subject_id <= 0) {
        $error_message = 'Invalid subject selected.';
    } else {
        try {
            $chapter_check = $db->fetchOne("SELECT COUNT(*) as chapter_count FROM chapters WHERE subject_id = ?", [$subject_id]);
            if (($chapter_check['chapter_count'] ?? 0) > 0) {
                $error_message = 'Cannot delete a subject that still has chapters. Please delete or reassign its chapters first.';
            } else {
                $db->query("DELETE FROM subjects WHERE id = ?", [$subject_id]);
                $success_message = 'Subject deleted successfully!';
            }
        } catch (Exception $e) {
            $error_message = 'Failed to delete subject. Please try again.';
            error_log("Subject deletion error: " . $e->getMessage());
        }
    }
}

// ==================== CHAPTER OPERATIONS ====================

// Handle chapter creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_chapter') {
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $order_index = (int)($_POST['order_index'] ?? 0);
    
    if (empty($name) || $subject_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } else {
        try {
            $db->query("INSERT INTO chapters (subject_id, name, description, order_index, is_active) VALUES (?, ?, ?, ?, 1)", 
                       [$subject_id, $name, $description, $order_index]);
            $success_message = 'Chapter created successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to create chapter. Please try again.';
            error_log("Chapter creation error: " . $e->getMessage());
        }
    }
}

// Handle chapter update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_chapter') {
    $chapter_id = (int)($_POST['chapter_id'] ?? 0);
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $order_index = (int)($_POST['order_index'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($name) || $chapter_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } else {
        try {
            $db->query("UPDATE chapters SET name = ?, description = ?, order_index = ?, is_active = ? WHERE id = ?", 
                       [$name, $description, $order_index, $is_active, $chapter_id]);
            $success_message = 'Chapter updated successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to update chapter. Please try again.';
            error_log("Chapter update error: " . $e->getMessage());
        }
    }
}

// Handle chapter delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_chapter') {
    $chapter_id = (int)($_POST['chapter_id'] ?? 0);
    
    // Check if chapter has lessons
    $result = $db->fetchOne("SELECT COUNT(*) as lesson_count FROM courses WHERE chapter_id = ?", [$chapter_id]);
    
    if ($result['lesson_count'] > 0) {
        $error_message = 'Cannot delete chapter with existing lessons. Please delete all lessons first.';
    } else {
        try {
            $db->query("DELETE FROM chapters WHERE id = ?", [$chapter_id]);
            $success_message = 'Chapter deleted successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to delete chapter. Please try again.';
            error_log("Chapter deletion error: " . $e->getMessage());
        }
    }
}

// ==================== LESSON OPERATIONS ====================

// Handle lesson creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_lesson') {
    $title = sanitize_input($_POST['title'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $content_structure = sanitize_input($_POST['content_structure'] ?? 'course');
    $video_url = sanitize_input($_POST['video_url'] ?? '');
    $pdf_url = sanitize_input($_POST['pdf_url'] ?? '');
    $chapter_id = (int)($_POST['chapter_id'] ?? 0);
    $duration_minutes = (int)($_POST['duration_minutes'] ?? 0);
    $is_preview = isset($_POST['is_preview']) ? 1 : 0;
    $order_index = (int)($_POST['order_index'] ?? 0);
    
    // Handle PDF file upload
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_lesson_pdf($_FILES['pdf_file']);
        if ($upload_result['success']) {
            $pdf_url = $upload_result['path'];
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload PDF file.';
        }
    }
    
    // Determine content_type based on URLs provided (for backward compatibility)
    $content_type = 'text';
    if (!empty($video_url)) {
        $content_type = 'video';
    } elseif (!empty($pdf_url)) {
        $content_type = 'pdf';
    }
    
    // Keep content_url for backward compatibility (use video_url if available, otherwise pdf_url)
    $content_url = !empty($video_url) ? $video_url : $pdf_url;
    
    if (empty($title) || empty($content_structure) || $chapter_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } elseif (empty($error_message)) {
        try {
            $db->query("INSERT INTO courses (title, description, content_type, content_structure, content_url, video_url, pdf_url, chapter_id, duration_minutes, is_preview, order_index, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                       [$title, $description, $content_type, $content_structure, $content_url, $video_url, $pdf_url, $chapter_id, $duration_minutes, $is_preview, $order_index, $user_id]);
            $success_message = 'Lesson created successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to create lesson. Please try again.';
            error_log("Lesson creation error: " . $e->getMessage());
        }
    }
}

// Handle lesson update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_lesson') {
    $lesson_id = (int)($_POST['lesson_id'] ?? 0);
    $title = sanitize_input($_POST['title'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $content_structure = sanitize_input($_POST['content_structure'] ?? 'course');
    $video_url = sanitize_input($_POST['video_url'] ?? '');
    $pdf_url = sanitize_input($_POST['pdf_url'] ?? '');
    $chapter_id = (int)($_POST['chapter_id'] ?? 0);
    $duration_minutes = (int)($_POST['duration_minutes'] ?? 0);
    $is_preview = isset($_POST['is_preview']) ? 1 : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $order_index = (int)($_POST['order_index'] ?? 0);
    
    // Handle PDF file upload (only if new file is uploaded)
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        // Get old PDF path to delete it later
        $old_lesson = $db->fetchOne("SELECT pdf_url FROM courses WHERE id = ?", [$lesson_id]);
        $old_pdf_path = $old_lesson['pdf_url'] ?? '';
        
        $upload_result = upload_lesson_pdf($_FILES['pdf_file']);
        if ($upload_result['success']) {
            // Delete old PDF file if it exists and is a local file
            if (!empty($old_pdf_path) && strpos($old_pdf_path, 'uploads/lessons/pdfs/') === 0) {
                $old_file_path = '../' . $old_pdf_path;
                if (file_exists($old_file_path)) {
                    @unlink($old_file_path);
                }
            }
            $pdf_url = $upload_result['path'];
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload PDF file.';
        }
    } elseif (empty($pdf_url)) {
        // If no new file and no URL provided, keep existing PDF
        $existing_lesson = $db->fetchOne("SELECT pdf_url FROM courses WHERE id = ?", [$lesson_id]);
        $pdf_url = $existing_lesson['pdf_url'] ?? '';
    }
    
    // Determine content_type based on URLs provided (for backward compatibility)
    $content_type = 'text';
    if (!empty($video_url)) {
        $content_type = 'video';
    } elseif (!empty($pdf_url)) {
        $content_type = 'pdf';
    }
    
    // Keep content_url for backward compatibility (use video_url if available, otherwise pdf_url)
    $content_url = !empty($video_url) ? $video_url : $pdf_url;
    
    if (empty($title) || $chapter_id <= 0 || $lesson_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } elseif (empty($error_message)) {
        try {
            $db->query("UPDATE courses SET title = ?, description = ?, content_type = ?, content_structure = ?, content_url = ?, video_url = ?, pdf_url = ?, chapter_id = ?, duration_minutes = ?, is_preview = ?, is_active = ?, order_index = ? WHERE id = ?", 
                       [$title, $description, $content_type, $content_structure, $content_url, $video_url, $pdf_url, $chapter_id, $duration_minutes, $is_preview, $is_active, $order_index, $lesson_id]);
            $success_message = 'Lesson updated successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to update lesson. Please try again.';
            error_log("Lesson update error: " . $e->getMessage());
        }
    }
}

// Handle single lesson delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_lesson') {
    $lesson_id = (int)($_POST['lesson_id'] ?? 0);
    
    if ($lesson_id <= 0) {
        $error_message = 'Invalid lesson selected.';
    } else {
        try {
            // Remove related student progress entries if they exist
            try {
                $db->query("DELETE FROM student_progress WHERE course_id = ?", [$lesson_id]);
            } catch (Exception $e) {
                error_log("Lesson progress cleanup error: " . $e->getMessage());
            }
            
            $db->query("DELETE FROM courses WHERE id = ?", [$lesson_id]);
            $success_message = 'Lesson deleted successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to delete lesson. Please try again.';
            error_log("Lesson deletion error: " . $e->getMessage());
        }
    }
}

// Handle lesson ordering
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reorder_lessons') {
    $lesson_orders = json_decode($_POST['lesson_orders'], true);
    if ($lesson_orders) {
        try {
        foreach ($lesson_orders as $lesson_id => $order) {
            $db->query("UPDATE courses SET order_index = ? WHERE id = ?", [$order, $lesson_id]);
        }
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Lessons reordered successfully!']);
            exit;
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to reorder lessons.']);
            exit;
        }
    }
}

// ==================== BULK OPERATIONS ====================

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_delete') {
    $item_type = sanitize_input($_POST['item_type'] ?? '');
    $item_ids = json_decode($_POST['item_ids'] ?? '[]', true);
    
    if (!empty($item_ids) && in_array($item_type, ['subjects', 'chapters', 'lessons'])) {
        try {
            $placeholders = implode(',', array_fill(0, count($item_ids), '?'));
            
            if ($item_type === 'subjects') {
                $db->query("DELETE FROM subjects WHERE id IN ($placeholders)", $item_ids);
            } elseif ($item_type === 'chapters') {
                $db->query("DELETE FROM chapters WHERE id IN ($placeholders)", $item_ids);
            } elseif ($item_type === 'lessons') {
                $db->query("DELETE FROM courses WHERE id IN ($placeholders)", $item_ids);
            }
            
            $success_message = 'Items deleted successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to delete items. Please try again.';
            error_log("Bulk delete error: " . $e->getMessage());
        }
    }
}

// Handle bulk activate/deactivate
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['bulk_activate', 'bulk_deactivate'])) {
    $item_type = sanitize_input($_POST['item_type'] ?? '');
    $item_ids = json_decode($_POST['item_ids'] ?? '[]', true);
    $is_active = $_POST['action'] === 'bulk_activate' ? 1 : 0;
    
    if (!empty($item_ids) && in_array($item_type, ['subjects', 'chapters', 'lessons'])) {
        try {
            $placeholders = implode(',', array_fill(0, count($item_ids), '?'));
            
            if ($item_type === 'subjects') {
                $db->query("UPDATE subjects SET is_active = ? WHERE id IN ($placeholders)", array_merge([$is_active], $item_ids));
            } elseif ($item_type === 'chapters') {
                $db->query("UPDATE chapters SET is_active = ? WHERE id IN ($placeholders)", array_merge([$is_active], $item_ids));
            } elseif ($item_type === 'lessons') {
                $db->query("UPDATE courses SET is_active = ? WHERE id IN ($placeholders)", array_merge([$is_active], $item_ids));
            }
            
            $success_message = $is_active ? 'Items activated successfully!' : 'Items deactivated successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to update items. Please try again.';
            error_log("Bulk update error: " . $e->getMessage());
        }
    }
}

// Handle export
if (isset($_GET['export'])) {
    $export_data = [
        'subjects' => $db->fetchAll("SELECT * FROM subjects ORDER BY id"),
        'chapters' => $db->fetchAll("SELECT * FROM chapters ORDER BY subject_id, order_index"),
        'lessons' => $db->fetchAll("SELECT * FROM courses ORDER BY chapter_id, order_index")
    ];
    
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="subjects-lessons-export-' . date('Y-m-d') . '.json"');
    echo json_encode($export_data, JSON_PRETTY_PRINT);
    exit();
}

// Handle import
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_data') {
    if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
        $json_data = file_get_contents($_FILES['import_file']['tmp_name']);
        $import_data = json_decode($json_data, true);
        
        if ($import_data && isset($import_data['subjects'])) {
            try {
                // Import subjects
                foreach ($import_data['subjects'] as $subject) {
                    $db->query("INSERT INTO subjects (name, description, level_id, color_code, icon, is_active) VALUES (?, ?, ?, ?, ?, ?)", 
                               [$subject['name'], $subject['description'], $subject['level_id'], $subject['color_code'], $subject['icon'], $subject['is_active']]);
                }
                
                $success_message = 'Data imported successfully!';
            } catch (Exception $e) {
                $error_message = 'Failed to import data. Please try again.';
                error_log("Import error: " . $e->getMessage());
            }
        } else {
            $error_message = 'Invalid import file format.';
        }
    }
}

// ==================== DATA LOADING ====================

// Get all levels
try {
    $levels = $db->fetchAll("SELECT * FROM levels ORDER BY order_index, name");
} catch (Exception $e) {
    $levels = [];
}

// Get all subjects with detailed information
try {
    $subjects = $db->fetchAll("SELECT s.*, l.name as level_name,
                              (SELECT COUNT(*) FROM chapters WHERE subject_id = s.id) as chapter_count,
                              (SELECT COUNT(*) FROM courses c JOIN chapters ch ON c.chapter_id = ch.id WHERE ch.subject_id = s.id) as lesson_count
                              FROM subjects s 
                              JOIN levels l ON s.level_id = l.id 
                              ORDER BY l.order_index, s.name");
} catch (Exception $e) {
    $subjects = [];
}

// Get all chapters with their subjects
try {
    $all_chapters = $db->fetchAll("SELECT c.*, s.name as subject_name, s.color_code as subject_color,
                                   (SELECT COUNT(*) FROM courses WHERE chapter_id = c.id) as lesson_count
                                   FROM chapters c
                                   JOIN subjects s ON c.subject_id = s.id
                                   ORDER BY c.subject_id, c.order_index");
} catch (Exception $e) {
    $all_chapters = [];
}

// Get all lessons with their chapter and subject info
try {
    $all_lessons = $db->fetchAll("SELECT l.*, c.name as chapter_name, c.subject_id, s.name as subject_name, u.full_name as created_by_name
                                  FROM courses l
                                  JOIN chapters c ON l.chapter_id = c.id
                                  JOIN subjects s ON c.subject_id = s.id
                                  LEFT JOIN users u ON l.created_by = u.id
                                  ORDER BY c.subject_id, l.chapter_id, l.order_index");
    
    // Ensure content_structure exists (default to 'course' if null)
    foreach ($all_lessons as &$lesson) {
        if (empty($lesson['content_structure'])) {
            $lesson['content_structure'] = 'course';
        }
    }
    unset($lesson);
} catch (Exception $e) {
    $all_lessons = [];
}

// Organize data by subject
$subjects_data = [];
foreach ($subjects as $subject) {
    $subject_id = $subject['id'];
    $subjects_data[$subject_id] = [
        'subject' => $subject,
        'chapters' => []
    ];
    
    // Get chapters for this subject
    foreach ($all_chapters as $chapter) {
        if ($chapter['subject_id'] == $subject_id) {
            $chapter_id = $chapter['id'];
            $subjects_data[$subject_id]['chapters'][$chapter_id] = [
                'chapter' => $chapter,
                'lessons' => []
            ];
            
            // Get lessons for this chapter
            foreach ($all_lessons as $lesson) {
                if ($lesson['chapter_id'] == $chapter_id) {
                    $subjects_data[$subject_id]['chapters'][$chapter_id]['lessons'][] = $lesson;
                }
            }
        }
    }
}

// Statistics
$stats = [
    'total_subjects' => count($subjects),
    'total_chapters' => count($all_chapters),
    'total_lessons' => count($all_lessons),
    'video_lessons' => count(array_filter($all_lessons, fn($l) => $l['content_type'] === 'video')),
    'pdf_lessons' => count(array_filter($all_lessons, fn($l) => $l['content_type'] === 'pdf')),
];

include 'includes/admin-header.php';
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* ============================================
   ANIMATED SELECTION FLOW STYLES
   ============================================ */

body {
    overflow-x: hidden;
    overflow-y: auto;
}

#animatedSelectionFlow {
    position: relative;
    overflow-x: hidden;  /* Prevent horizontal scroll only */
    overflow-y: visible; /* Allow vertical scroll */
    padding: 2rem;
    padding-bottom: 4rem; /* Space at bottom */
    min-height: 400px; /* Minimum height for transitions */
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
}

.selection-step {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    opacity: 0;
    transform: translateX(100%);
    transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    pointer-events: none;
    width: 100%;
    max-width: 100%;
}

/* Initial positioning for slide-in animations */
.selection-step.slide-in-from-right {
    transform: translateX(100%);
    opacity: 0;
}

.selection-step.slide-in-from-left {
    transform: translateX(-100%);
    opacity: 0;
}

.selection-step.active {
    opacity: 1;
    transform: translateX(0);
    pointer-events: all;
    position: relative; /* Allow natural height */
}

.selection-step.slide-out-left {
    transform: translateX(-100%);
    opacity: 0;
    transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}

.selection-step.slide-out-right {
    transform: translateX(100%);
    opacity: 0;
    transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}

.selection-step.slide-in-from-right {
    transform: translateX(0);
    opacity: 1;
    transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
}

.selection-step.slide-in-from-left {
    transform: translateX(0);
    opacity: 1;
    transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Step Header */
.step-header {
    text-align: center;
    margin-bottom: 3rem;
    padding: 0 2rem 2rem 0rem;
}

.step-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--gray-900) !important;
    margin-bottom: 0.5rem;
}

.step-subtitle {
    font-size: 1.125rem;
    color: var(--gray-600) !important;
    margin: 0;
}

/* Breadcrumb Navigation - Scoped to animated selection flow */
#animatedSelectionFlow .breadcrumb {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
    font-size: 0.875rem;
    position: relative;
    padding: 1rem 0;
}

#animatedSelectionFlow .breadcrumb-item {
    padding: 0.5rem 1rem;
    border-radius: var(--radius-full);
    transition: all 0.3s ease;
    cursor: pointer;
    position: relative;
}

#animatedSelectionFlow .breadcrumb-item.selected {
    background: var(--primary-100);
    color: var(--primary-700);
    font-weight: 600;
}

#animatedSelectionFlow .breadcrumb-item.selected:hover {
    background: var(--primary-200);
    transform: translateY(-1px);
    box-shadow: var(--shadow-sm);
}

#animatedSelectionFlow .breadcrumb-item.current {
    background: var(--gray-100);
    color: var(--gray-700);
    cursor: default;
    font-weight: var(--font-medium);
}

#animatedSelectionFlow .breadcrumb-arrow {
    color: var(--gray-400);
    font-weight: 600;
    font-size: 1rem;
}


/* Level Cards Grid */
.levels-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    max-width: 1200px;
    margin: 0 auto;
}

.level-card {
    background: white;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--gray-200);
    padding: 1.5rem;
    transition: all 0.3s ease;
    cursor: pointer;
}

.level-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    border-color: var(--primary-300);
}

.level-card-content {
    text-align: center;
}


.level-name {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--gray-900) !important;
    margin-bottom: 0.75rem;
}

.level-description {
    color: var(--gray-600) !important;
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.level-stats {
    display: flex;
    justify-content: center;
    gap: 2rem;
}

.stat {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary-600) !important;
}

.stat-label {
    font-size: 0.875rem;
    color: var(--gray-500) !important;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}


/* Subjects Grid */
.subjects-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    max-width: 1200px;
    margin: 0 auto;
}

.subject-card {
    background: white;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--gray-200);
    padding: 1.5rem;
    transition: all 0.3s ease;
    cursor: pointer;
}

.subject-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    border-color: var(--primary-300);
}

.subject-icon-badge {
    width: 48px;
    height: 48px;
    background: var(--primary-100);
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    margin-bottom: 1rem;
}

.subject-title {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--gray-900) !important;
    margin-bottom: 0.75rem;
}

.subject-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--gray-500) !important;
    font-size: 0.875rem;
}

.click-hint {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    margin-top: 1rem;
    padding: 0.5rem;
    background: var(--gray-50);
    border-radius: var(--radius);
    color: var(--gray-600) !important;
    font-size: 0.75rem;
    font-weight: 500;
    opacity: 0.8;
    transition: all 0.3s ease;
}

.click-hint i {
    font-size: 0.875rem;
}

.level-card:hover .click-hint,
.subject-card:hover .click-hint,
.chapter-card:hover .click-hint {
    background: var(--primary-50);
    color: var(--primary-600) !important;
    opacity: 1;
    transform: translateY(-1px);
}

/* Chapters Grid */
.chapters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.25rem;
    max-width: 1000px;
    margin: 0 auto;
}

.chapter-card {
    background: white;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--gray-200);
    padding: 1.5rem;
    transition: all 0.3s ease;
    cursor: pointer;
}

.chapter-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    border-color: var(--primary-300);
}

.chapter-number {
    width: 40px;
    height: 40px;
    background: var(--primary-100);
    color: var(--primary-700);
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.125rem;
    margin-bottom: 1rem;
}

.chapter-title {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--gray-900) !important;
    margin-bottom: 0.5rem;
}

.chapter-description {
    color: var(--gray-600) !important;
    font-size: 0.875rem;
    margin-bottom: 1rem;
    line-height: 1.5;
}

.chapter-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--gray-500) !important;
    font-size: 0.875rem;
}

/* Lessons Container */
.lessons-container {
    max-width: 1000px;
    margin: 0 auto;
    width: 100%;
    overflow-x: hidden;
}

.lesson-item {
    background: white;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--gray-200);
    padding: 1.25rem;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 1rem;
    width: 100%;
    max-width: 100%;
    box-sizing: border-box;
    overflow-x: hidden;
}

.lesson-item:hover {
    box-shadow: var(--shadow-md);
    border-color: var(--primary-300);
}

.lesson-order {
    width: 32px;
    height: 32px;
    background: var(--gray-100);
    color: var(--gray-600) !important;
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.875rem;
    flex-shrink: 0;
}

.lesson-content {
    flex: 1;
    min-width: 0;
    overflow: hidden;
}

.lesson-title {
    font-size: 1rem;
    font-weight: 600;
    color: var(--gray-900) !important;
    margin-bottom: 0.25rem;
}

.lesson-description {
    color: var(--gray-600) !important;
    font-size: 0.875rem;
    margin: 0;
}

.lesson-badges {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.lesson-actions {
    display: flex;
    gap: 0.5rem;
    flex-shrink: 0;
    min-width: 0;
    max-width: 100%;
}



/* Floating Filter Toggle Button */
.floating-filter-toggle {
    position: fixed;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    z-index: 1000;
    background: var(--primary-500);
    color: white;
    width: 50px;
    height: 50px;
    border-radius: 8px 0 0 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: -2px 2px 10px rgba(0, 0, 0, 0.2);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.floating-filter-toggle:hover {
    background: var(--primary-600);
    width: 55px;
}

.floating-filter-toggle i {
    font-size: 1.25rem;
}

.floating-filter-toggle.active {
    right: 320px; /* Width of panel + small gap */
}

/* Floating Filter Panel */
.floating-filter-panel {
    position: fixed;
    right: -350px;
    top: 50%;
    transform: translateY(-50%);
    width: 320px;
    max-height: 80vh;
    background: white;
    border-radius: 12px 0 0 12px;
    box-shadow: -4px 0 20px rgba(0, 0, 0, 0.15);
    z-index: 999;
    transition: right 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.floating-filter-panel.active {
    right: 0;
}

.floating-filter-header {
    padding: 1.5rem;
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--gray-50);
}

.floating-filter-header h3 {
    margin: 0;
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--gray-900);
}

.close-filter-btn {
    background: none;
    border: none;
    color: var(--gray-600);
    font-size: 1.25rem;
    cursor: pointer;
    padding: 0.25rem;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius);
    transition: all 0.2s ease;
}

.close-filter-btn:hover {
    background: var(--gray-200);
    color: var(--gray-900);
}

.floating-filter-content {
    padding: 1.5rem;
    overflow-y: auto;
    flex: 1;
}

.filter-row {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.filter-group label {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--gray-700) !important;
}

.filter-group input,
.filter-group select {
    font-size: 0.875rem;
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--gray-300);
    border-radius: var(--radius);
    transition: all 0.2s ease;
}

.filter-group input:focus,
.filter-group select:focus {
    outline: none;
    border-color: var(--primary-500);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.filter-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--gray-200);
}

.filter-actions .btn {
    font-size: 0.875rem;
    padding: 0.5rem 1rem;
    border-radius: var(--radius);
    font-weight: 500;
    transition: all 0.2s ease;
}

/* Reorder Mode */
.lessons-container.reorder-mode .lesson-item {
    cursor: move;
    border: 2px dashed var(--primary-300);
    background: var(--primary-50);
    position: relative;
}

.lessons-container.reorder-mode .lesson-item:hover {
    border-color: var(--primary-500);
    background: var(--primary-100);
}

.lessons-container.reorder-mode .lesson-item.dragging {
    opacity: 0.5;
}

.lessons-container.reorder-mode .lesson-item.drag-over {
    border-color: var(--primary-600);
    background: var(--primary-200);
    transform: scale(1.02);
}

/* Animation Classes */
.fade-in {
    animation: fadeIn 0.6s ease-out;
}

.slide-in-up {
    animation: slideInUp 0.6s ease-out;
}

.slide-in-right {
    animation: slideInRight 0.6s ease-out;
}

.scale-in {
    animation: scaleIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}


.pulse-glow {
    animation: pulseGlow 2s ease-in-out infinite;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes scaleIn {
    from {
        opacity: 0;
        transform: scale(0.8);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}


@keyframes pulseGlow {
    0%, 100% {
        box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.4);
    }
    50% {
        box-shadow: 0 0 0 10px rgba(59, 130, 246, 0);
    }
}

/* Card hover effects */

.subject-card:hover .subject-icon-badge {
    transform: scale(1.1);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.chapter-card:hover .chapter-number {
    background: var(--primary-500);
    color: white;
    transform: scale(1.1);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.lesson-item:hover .lesson-order {
    background: var(--primary-500);
    color: white;
    transform: scale(1.1);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Selection state animations */
.level-card.selected {
    transform: translateY(-4px) scale(1.02);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
    border-color: var(--primary-500);
}

.subject-card.selected {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    border-color: var(--primary-500);
}

.chapter-card.selected {
    transform: translateY(-4px) scale(1.02);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
    border-color: var(--primary-500);
}

/* Loading states */
.loading {
    position: relative;
    overflow: hidden;
}

.loading::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    animation: shimmer 1.5s infinite;
}

@keyframes shimmer {
    0% { left: -100%; }
    100% { left: 100%; }
}

/* Staggered animations for grid items */
.levels-grid .level-card:nth-child(1) { animation-delay: 0.1s; }
.levels-grid .level-card:nth-child(2) { animation-delay: 0.2s; }
.levels-grid .level-card:nth-child(3) { animation-delay: 0.3s; }
.levels-grid .level-card:nth-child(4) { animation-delay: 0.4s; }
.levels-grid .level-card:nth-child(5) { animation-delay: 0.5s; }
.levels-grid .level-card:nth-child(6) { animation-delay: 0.6s; }

.subjects-grid .subject-card:nth-child(1) { animation-delay: 0.1s; }
.subjects-grid .subject-card:nth-child(2) { animation-delay: 0.2s; }
.subjects-grid .subject-card:nth-child(3) { animation-delay: 0.3s; }
.subjects-grid .subject-card:nth-child(4) { animation-delay: 0.4s; }

.chapters-grid .chapter-card:nth-child(1) { animation-delay: 0.1s; }
.chapters-grid .chapter-card:nth-child(2) { animation-delay: 0.2s; }
.chapters-grid .chapter-card:nth-child(3) { animation-delay: 0.3s; }
.chapters-grid .chapter-card:nth-child(4) { animation-delay: 0.4s; }
.chapters-grid .chapter-card:nth-child(5) { animation-delay: 0.5s; }
.chapters-grid .chapter-card:nth-child(6) { animation-delay: 0.6s; }




/* Enhanced Card Hover Effects */
.level-card:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
    border-color: var(--primary-300);
}

.subject-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
}

.chapter-card:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
}

.lesson-item:hover {
    transform: translateX(5px);
    box-shadow: var(--shadow-md);
    border-color: var(--primary-300);
}

/* Enhanced Button Styles */
.btn {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: var(--shadow-md);
}

.btn:active {
    transform: translateY(0);
}

/* Loading State Improvements */
.loading-state {
    background: linear-gradient(135deg, var(--gray-50), var(--gray-100));
    border-radius: var(--radius-lg);
    border: 2px dashed var(--gray-300);
}

.spinner {
    border: 3px solid var(--gray-200);
    border-top: 3px solid var(--primary-500);
    animation: spin 1s linear infinite;
}

/* Empty State Improvements */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: linear-gradient(135deg, var(--gray-50), white);
    border-radius: var(--radius-xl);
    border: 2px dashed var(--gray-300);
}

.empty-state-icon {
    margin-bottom: 1.5rem;
    opacity: 0.8;
}

.empty-state h3 {
    color: var(--gray-700) !important;
    margin-bottom: 1rem;
    font-size: 1.5rem;
    font-weight: 600;
}

.empty-state p {
    color: var(--gray-500) !important;
    margin-bottom: 2rem;
    font-size: 1rem;
    line-height: 1.6;
}

/* Responsive Design */
@media (max-width: 768px) {
    .levels-grid,
    .subjects-grid,
    .chapters-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .step-title {
        font-size: 2rem;
    }
    
    .level-card-content,
    .subject-card-header {
        padding: 1.5rem;
    }
    
    .floating-filter-panel {
        width: 90vw;
        max-width: 320px;
        right: -95vw;
    }
    
    .floating-filter-toggle.active {
        right: calc(90vw + 5px);
    }
    
    .filter-row {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .filter-actions {
        flex-direction: column;
    }
    
    #animatedSelectionFlow .breadcrumb {
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    #animatedSelectionFlow .breadcrumb-item {
        font-size: 0.8rem;
        padding: 0.4rem 0.8rem;
    }
    
    #animatedSelectionFlow {
        padding: 1rem;
        padding-bottom: 2rem;
    }
    
    /* Lesson Items Responsive */
    .lesson-item {
        flex-wrap: wrap;
        padding: 1rem;
        gap: 0.75rem;
        align-items: flex-start;
    }
    
    .lesson-content {
        flex: 1 1 100%;
        min-width: 0;
        order: 2;
    }
    
    .lesson-badges {
        flex: 1 1 100%;
        order: 3;
        margin-top: 0.5rem;
    }
    
    .lesson-actions {
        flex: 1 1 100%;
        order: 4;
        justify-content: flex-start;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 0.5rem;
    }
    
    .lesson-order {
        order: 1;
        flex-shrink: 0;
    }
    
    .lesson-title {
        font-size: 0.9375rem;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .lesson-description {
        font-size: 0.8125rem;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .lesson-actions .btn {
        flex: 1 1 auto;
        min-width: 0;
        max-width: 100%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .lesson-actions .btn .icon,
    .lesson-actions .btn svg {
        flex-shrink: 0;
        width: 16px;
        height: 16px;
    }
}

@media (max-width: 480px) {
    #animatedSelectionFlow {
        padding: 0.75rem;
        padding-bottom: 1.5rem;
    }
    
    .lesson-item {
        padding: 0.75rem;
        gap: 0.5rem;
    }
    
    .lesson-order {
        width: 28px;
        height: 28px;
        font-size: 0.75rem;
    }
    
    .lesson-title {
        font-size: 0.875rem;
    }
    
    .lesson-description {
        font-size: 0.75rem;
    }
    
    .lesson-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .lesson-actions .btn {
        width: 100%;
        justify-content: center;
        white-space: nowrap;
    }
    
    .lesson-actions .btn svg {
        width: 14px;
        height: 14px;
    }
    
    .lesson-badges {
        gap: 0.375rem;
    }
    
    .lesson-badges .badge {
        font-size: 0.7rem;
        padding: 0.25rem 0.5rem;
    }
}
</style>

<script>
// ============================================
// ANIMATED SELECTION FLOW JAVASCRIPT
// ============================================

let currentStep = 'levelSelection';
let selectedLevel = null;
let selectedSubject = null;
let selectedChapter = null;

// Data storage
let levelsData = <?php echo json_encode($levels); ?>;
let subjectsData = <?php echo json_encode($subjects_data); ?>;
let chaptersData = <?php echo json_encode($all_chapters); ?>;
let lessonsData = <?php echo json_encode($all_lessons); ?>;

// Global state variables
let currentSubjectId = null;
let currentChapterId = null;

// Get level_id from URL parameter (passed from PHP)
let urlLevelId = <?php echo $level_filter > 0 ? $level_filter : 'null'; ?>;

// Initialize the flow
document.addEventListener('DOMContentLoaded', function() {
    // Check if a level_id is provided in URL
    if (urlLevelId && urlLevelId > 0) {
        // Find the level in levelsData
        const level = levelsData.find(l => l.id == urlLevelId);
        if (level) {
            // Set the current step to levelSelection for proper state tracking
            currentStep = 'levelSelection';
            
            // Set up selected level state
            selectedLevel = { id: level.id, name: level.name };
            
            // Update breadcrumb immediately (before showing step)
            const updateBreadcrumb = (id) => {
                const element = document.getElementById(id);
                if (element) {
                    element.textContent = level.name;
                }
            };
            updateBreadcrumb('selectedLevelBreadcrumb');
            updateBreadcrumb('selectedLevelBreadcrumb2');
            updateBreadcrumb('selectedLevelBreadcrumb3');
            
            // Load subjects for this level
            loadSubjectsForLevel(level.id);
            
            // Show subject selection step directly (skip level selection screen)
            // Use a small delay to ensure DOM is ready
            setTimeout(() => {
                showStep('subjectSelection', 'forward');
            }, 50);
        } else {
            // Level not found, show level selection
            showStep('levelSelection');
        }
    } else {
        // No level_id in URL, show level selection
        showStep('levelSelection');
    }
    
    // Ensure destructive action buttons start disabled
    updateSubjectActions();
    updateChapterActions();
});

// Step navigation functions
function showStep(stepId, direction = 'forward') {
    const currentStepElement = document.getElementById(currentStep);
    const targetStep = document.getElementById(stepId);
    
    if (currentStepElement && currentStepElement !== targetStep) {
        currentStepElement.classList.remove('slide-out-left', 'slide-out-right', 'slide-in-from-right', 'slide-in-from-left');
        currentStepElement.classList.remove('active');
        
        if (direction === 'forward') {
            currentStepElement.classList.add('slide-out-left');
        } else {
            currentStepElement.classList.add('slide-out-right');
        }
    }
    
    if (targetStep) {
        targetStep.classList.remove('slide-out-left', 'slide-out-right', 'slide-in-from-right', 'slide-in-from-left');
        
        if (direction === 'forward') {
            targetStep.classList.add('slide-in-from-right');
        } else {
            targetStep.classList.add('slide-in-from-left');
        }
        
        setTimeout(() => {
            targetStep.classList.remove('slide-in-from-right', 'slide-in-from-left');
            targetStep.classList.add('active');
            currentStep = stepId;
            updateNavigation();
            window.scrollTo(0, 0); // Scroll to top on step change
        }, 50);
    }
}

function updateNavigation() {
    // Update filter content based on current step
    updateFilterContent();
}

function updateFilterContent() {
    const filterTitle = document.getElementById('filterTitle');
    const filterContent = document.getElementById('filterContent');
    
    switch(currentStep) {
        case 'levelSelection':
            filterTitle.textContent = 'Level Filters';
            filterContent.innerHTML = `
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="search">Search Levels</label>
                        <input type="text" id="search" placeholder="Search levels..." onkeyup="applyFilters()">
    </div>
                    <div class="filter-group">
                        <label for="filter_level_status">Status</label>
                        <select id="filter_level_status" onchange="applyFilters()">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
    </div>
</div>
            `;
            break;
            
        case 'subjectSelection':
            filterTitle.textContent = 'Subject Filters';
            filterContent.innerHTML = `
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="search">Search Subjects</label>
                        <input type="text" id="search" placeholder="Search subjects..." onkeyup="applyFilters()">
                    </div>
                    <div class="filter-group">
                        <label for="filter_subject_status">Status</label>
                        <select id="filter_subject_status" onchange="applyFilters()">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="filter_subject_color">Color</label>
                        <select id="filter_subject_color" onchange="applyFilters()">
                            <option value="">All Colors</option>
                            <option value="red">Red</option>
                            <option value="blue">Blue</option>
                            <option value="green">Green</option>
                            <option value="purple">Purple</option>
                            <option value="orange">Orange</option>
                        </select>
                    </div>
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" onclick="openCreateSubjectModal()" title="Create a new subject">
                        <i class="fa-solid fa-plus"></i> Add Subject
                    </button>
                    <button class="btn btn-danger" data-action="delete-subject" onclick="deleteSelectedSubject()" disabled title="Delete selected subject">
                        <i class="fa-solid fa-trash"></i> Delete Subject
                    </button>
                </div>
            `;
            updateSubjectActions();
            break;
            
        case 'chapterSelection':
            filterTitle.textContent = 'Chapter Filters';
            filterContent.innerHTML = `
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="search">Search Chapters</label>
                        <input type="text" id="search" placeholder="Search chapters..." onkeyup="applyFilters()">
    </div>
                    <div class="filter-group">
                        <label for="filter_chapter_status">Status</label>
                        <select id="filter_chapter_status" onchange="applyFilters()">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="filter_chapter_order">Sort By</label>
                        <select id="filter_chapter_order" onchange="applyFilters()">
                            <option value="order">Order Index</option>
                            <option value="name">Name</option>
                            <option value="lessons">Lesson Count</option>
                        </select>
                    </div>
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" onclick="openCreateChapterModal(currentSubjectId,(selectedSubject&&selectedSubject.name)?selectedSubject.name:'',(Array.isArray(chaptersData)?chaptersData:Object.values(chaptersData)).filter(c=>c.subject_id==currentSubjectId).length)" title="Create a new chapter">
                        <i class="fa-solid fa-plus"></i> Add Chapter
                    </button>
                    <button class="btn btn-danger" data-action="delete-chapter" onclick="deleteSelectedChapter()" disabled title="Delete selected chapter">
                        <i class="fa-solid fa-trash"></i> Delete Chapter
                    </button>
                </div>
            `;
            updateChapterActions();
            break;
            
        case 'lessonsDisplay':
            filterTitle.textContent = 'Lesson Filters';
            filterContent.innerHTML = `
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="search">Search Lessons</label>
                        <input type="text" id="search" placeholder="Search lessons..." onkeyup="applyFilters()">
                </div>
                    <div class="filter-group">
                        <label for="filter_lesson_type">Content Type</label>
                        <select id="filter_lesson_type" onchange="applyFilters()">
                            <option value="">All Types</option>
                            <option value="video">Video</option>
                            <option value="pdf">PDF</option>
                            <option value="exercise">Exercise</option>
                            <option value="text">Text</option>
                        </select>
                </div>
                    <div class="filter-group">
                        <label for="filter_lesson_status">Status</label>
                        <select id="filter_lesson_status" onchange="applyFilters()">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
            </div>
                    <div class="filter-group">
                        <label for="filter_lesson_preview">Preview</label>
                        <select id="filter_lesson_preview" onchange="applyFilters()">
                            <option value="">All</option>
                            <option value="free">Free Only</option>
                            <option value="paid">Paid Only</option>
                        </select>
        </div>
    </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" onclick="openCreateLessonModal()" title="Create a new lesson">
                        <i class="fa-solid fa-plus"></i> Add Lesson
                    </button>
                <button class="btn btn-secondary" onclick="toggleReorderMode(this)" title="Reorder lessons in this chapter">
                        <i class="fa-solid fa-arrow-path"></i> Reorder
                    </button>
                    <button class="btn btn-danger" data-action="delete-chapter" onclick="deleteSelectedChapter()" disabled title="Delete selected chapter">
                        <i class="fa-solid fa-trash"></i> Delete Chapter
                    </button>
                </div>
            `;
            updateChapterActions();
            break;
    }
}


// Level selection
function selectLevel(levelId, levelName) {
    // Add selection state
    const levelCard = document.querySelector(`[data-level-id="${levelId}"]`);
    if (levelCard) {
        levelCard.classList.add('selected');
        
        // Remove selection from other cards
        document.querySelectorAll('.level-card').forEach(card => {
            if (card !== levelCard) {
                card.classList.remove('selected');
            }
        });
    }
    
    selectedLevel = { id: levelId, name: levelName };
    selectedSubject = null;
    currentSubjectId = null;
    selectedChapter = null;
    currentChapterId = null;
    updateSubjectActions();
    updateChapterActions();
    
    // Update breadcrumb with animation
    animateBreadcrumbUpdate('selectedLevelBreadcrumb', levelName);
    animateBreadcrumbUpdate('selectedLevelBreadcrumb2', levelName);
    animateBreadcrumbUpdate('selectedLevelBreadcrumb3', levelName);
    
    // Show loading state
    const subjectsGrid = document.getElementById('subjectsGrid');
    subjectsGrid.innerHTML = '<div class="loading-state"><div class="spinner"></div><p>Loading subjects...</p></div>';
    
    // Load subjects for this level
    loadSubjectsForLevel(levelId);
    
    // Animate to next step
    showStep('subjectSelection', 'forward');
}

function loadSubjectsForLevel(levelId, isRefresh = false) {
    const subjectsGrid = document.getElementById('subjectsGrid');
    // Build subjects list for this level from subjectsData (which may be an array or map)
    const subjectsArray = Array.isArray(subjectsData)
        ? subjectsData
        : Object.values(subjectsData);
    const levelSubjects = subjectsArray
        .filter(data => (data.subject ? data.subject.level_id : data.level_id) == levelId)
        .map(data => data.subject || data); // normalize to subject object
    
    if (levelSubjects.length === 0) {
        subjectsGrid.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fa-solid fa-book-open" style="font-size: 4rem; color: var(--gray-400);"></i>
                </div>
                <h3>No Subjects Found</h3>
                <p>This level doesn't have any subjects yet. Create your first subject to get started with organizing your curriculum.</p>
                <button class="btn btn-primary btn-lg" onclick="openCreateSubjectModal()" title="Create the first subject for this level">
                    <i class="fa-solid fa-plus"></i> Create First Subject
                </button>
            </div>
        `;
        return;
    }
    
    // If this is a refresh, smoothly update subjects without replacing everything
    if (isRefresh) {
        updateSubjectsSmoothly(subjectsGrid, levelSubjects);
    } else {
        // Initial load - replace everything
        subjectsGrid.innerHTML = levelSubjects.map(subject => createSubjectCardHTML(subject)).join('');
        
        // Add staggered animation only for initial load
        setTimeout(() => {
            addStaggeredAnimation(subjectsGrid, 'slide-in-up');
        }, 100);
    }
}

function createSubjectCardHTML(subject) {
    // Compute dynamic counts from current chaptersData and lessonsData
    const subjectChapters = (Array.isArray(chaptersData) ? chaptersData : Object.values(chaptersData))
        .filter(ch => ch.subject_id == subject.id);
    const chapterCount = subjectChapters.length;
    const lessonCount = (Array.isArray(lessonsData) ? lessonsData : Object.values(lessonsData))
        .filter(ls => subjectChapters.some(ch => ch.id == ls.chapter_id)).length;
    return `
        <div class="subject-card" onclick="selectSubject(${subject.id}, '${subject.name.replace(/'/g, "\\'")}')">
            <div class="subject-icon-badge">${subject.icon}</div>
            <h3 class="subject-title">${subject.name}</h3>
            <div class="subject-meta">
                <span><i class="fa-solid fa-book"></i> ${chapterCount} Chapters</span>
                <span><i class="fa-solid fa-graduation-cap"></i> ${lessonCount} Lessons</span>
            </div>
            <div class="click-hint">
                <i class="fa-solid fa-mouse-pointer"></i> Click to view
            </div>
        </div>
    `;
}

function updateSubjectsSmoothly(subjectsGrid, levelSubjects) {
    // Get existing subject IDs
    const existingCards = subjectsGrid.querySelectorAll('.subject-card');
    const existingIds = Array.from(existingCards).map(card => {
        const onclick = card.getAttribute('onclick');
        const match = onclick?.match(/selectSubject\((\d+)/);
        return match ? match[1] : null;
    }).filter(id => id !== null);
    
    // Get new subject IDs
    const newIds = levelSubjects.map(subject => subject.id.toString());
    
    // Find subjects to add (new ones)
    const subjectsToAdd = levelSubjects.filter(subject => !existingIds.includes(subject.id.toString()));
    
    // Find subjects to remove (no longer exist)
    const subjectsToRemove = existingIds.filter(id => !newIds.includes(id));
    
    // Remove subjects that no longer exist
    subjectsToRemove.forEach(id => {
        const card = subjectsGrid.querySelector(`[onclick*="selectSubject(${id}"]`);
        if (card) {
            card.style.opacity = '0';
            card.style.transform = 'translateY(-20px)';
            setTimeout(() => card.remove(), 300);
        }
    });
    
    // Add new subjects smoothly
    subjectsToAdd.forEach((subject, index) => {
        const newCard = document.createElement('div');
        newCard.innerHTML = createSubjectCardHTML(subject);
        const cardElement = newCard.firstElementChild;
        
        // Set initial state for smooth appearance
        cardElement.style.opacity = '0';
        cardElement.style.transform = 'translateY(20px)';
        cardElement.style.transition = 'all 0.3s ease';
        
        subjectsGrid.appendChild(cardElement);
        
        // Animate in
        setTimeout(() => {
            cardElement.style.opacity = '1';
            cardElement.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Update existing subjects with new counts
    existingCards.forEach(card => {
        const onclick = card.getAttribute('onclick');
        const match = onclick?.match(/selectSubject\((\d+)/);
        if (match) {
            const subjectId = match[1];
            const subject = levelSubjects.find(s => s.id.toString() === subjectId);
            if (subject) {
                const subjectChapters = (Array.isArray(chaptersData) ? chaptersData : Object.values(chaptersData))
                    .filter(ch => ch.subject_id == subject.id);
                const chapterCount = subjectChapters.length;
                const lessonCount = (Array.isArray(lessonsData) ? lessonsData : Object.values(lessonsData))
                    .filter(ls => subjectChapters.some(ch => ch.id == ls.chapter_id)).length;
                
                const metaElement = card.querySelector('.subject-meta');
                if (metaElement) {
                    metaElement.innerHTML = `
                        <span><i class="fa-solid fa-book"></i> ${chapterCount} Chapters</span>
                        <span><i class="fa-solid fa-graduation-cap"></i> ${lessonCount} Lessons</span>
                    `;
                }
            }
        }
    });
}

// Subject selection
function selectSubject(subjectId, subjectName) {
    // Add selection state
    const subjectCard = document.querySelector(`[onclick*="selectSubject(${subjectId}"]`);
    if (subjectCard) {
        subjectCard.classList.add('selected');
        
        // Remove selection from other cards
        document.querySelectorAll('.subject-card').forEach(card => {
            if (card !== subjectCard) {
                card.classList.remove('selected');
            }
        });
    }
    
    selectedSubject = { id: subjectId, name: subjectName };
    currentSubjectId = subjectId; // Set the global variable for chapter creation
    updateSubjectActions();
    
    // Reset chapter context when switching subjects
    selectedChapter = null;
    currentChapterId = null;
    updateChapterActions();
    
    // Update breadcrumb with animation
    animateBreadcrumbUpdate('selectedSubjectBreadcrumb', subjectName);
    animateBreadcrumbUpdate('selectedSubjectBreadcrumb2', subjectName);
    
    // Show loading state
    const chaptersGrid = document.getElementById('chaptersGrid');
    showLoadingState(chaptersGrid, 'Loading chapters...');
    
    // Load chapters for this subject
    loadChaptersForSubject(subjectId);
    
    // Animate to next step
    showStep('chapterSelection', 'forward');
}

function loadChaptersForSubject(subjectId, isRefresh = false) {
    const chaptersGrid = document.getElementById('chaptersGrid');
    const subjectChapters = (Array.isArray(chaptersData) ? chaptersData : Object.values(chaptersData))
        .filter(chapter => chapter.subject_id == subjectId)
        .sort((a, b) => (a.order_index ?? 0) - (b.order_index ?? 0));
    
    if (subjectChapters.length === 0) {
        chaptersGrid.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fa-solid fa-file-text" style="font-size: 4rem; color: var(--gray-400);"></i>
                </div>
                <h3>No Chapters Found</h3>
                <p>This subject doesn't have any chapters yet. Create your first chapter to start organizing your lessons.</p>
                <button class="btn btn-primary btn-lg" onclick="openCreateChapterModal(currentSubjectId,(selectedSubject&&selectedSubject.name)?selectedSubject.name:'',(Array.isArray(chaptersData)?chaptersData:Object.values(chaptersData)).filter(c=>c.subject_id==currentSubjectId).length)" title="Create the first chapter for this subject">
                    <i class="fa-solid fa-plus"></i> Create First Chapter
                </button>
            </div>
        `;
        return;
    }
    
    // If this is a refresh, smoothly add/update chapters without replacing everything
    if (isRefresh) {
        updateChaptersSmoothly(chaptersGrid, subjectChapters);
    } else {
        // Initial load - replace everything
        chaptersGrid.innerHTML = subjectChapters.map(chapter => createChapterCardHTML(chapter)).join('');
        
        // Add staggered animation only for initial load
        setTimeout(() => {
            addStaggeredAnimation(chaptersGrid, 'slide-in-up');
        }, 100);
    }
}

function createChapterCardHTML(chapter) {
    const chapterLessons = (Array.isArray(lessonsData) ? lessonsData : Object.values(lessonsData))
        .filter(lesson => lesson.chapter_id == chapter.id);
    return `
        <div class="chapter-card" onclick="selectChapter(${chapter.id}, '${chapter.name.replace(/'/g, "\\'")}')" data-chapter-id="${chapter.id}">
            <div class="chapter-number">${chapter.order_index}</div>
            <h3 class="chapter-title">${chapter.name}</h3>
            <p class="chapter-description">${chapter.description || 'No description available'}</p>
            <div class="chapter-meta">
                <span><i class="fa-solid fa-play-circle"></i> ${chapterLessons.length} lesson${chapterLessons.length !== 1 ? 's' : ''}</span>
            </div>
            <div class="click-hint">
                <i class="fa-solid fa-mouse-pointer"></i> Click to view
            </div>
        </div>
    `;
}

function updateChaptersSmoothly(chaptersGrid, subjectChapters) {
    // Get existing chapter IDs
    const existingCards = chaptersGrid.querySelectorAll('.chapter-card');
    const existingIds = Array.from(existingCards).map(card => card.getAttribute('data-chapter-id'));
    
    // Get new chapter IDs
    const newIds = subjectChapters.map(chapter => chapter.id.toString());
    
    // Find chapters to add (new ones)
    const chaptersToAdd = subjectChapters.filter(chapter => !existingIds.includes(chapter.id.toString()));
    
    // Find chapters to remove (no longer exist)
    const chaptersToRemove = existingIds.filter(id => !newIds.includes(id));
    
    // Remove chapters that no longer exist
    chaptersToRemove.forEach(id => {
        const card = chaptersGrid.querySelector(`[data-chapter-id="${id}"]`);
        if (card) {
            card.style.opacity = '0';
            card.style.transform = 'translateY(-20px)';
            setTimeout(() => card.remove(), 300);
        }
    });
    
    // Add new chapters smoothly
    chaptersToAdd.forEach((chapter, index) => {
        const newCard = document.createElement('div');
        newCard.innerHTML = createChapterCardHTML(chapter);
        const cardElement = newCard.firstElementChild;
        
        // Set initial state for smooth appearance
        cardElement.style.opacity = '0';
        cardElement.style.transform = 'translateY(20px)';
        cardElement.style.transition = 'all 0.3s ease';
        
        chaptersGrid.appendChild(cardElement);
        
        // Animate in
        setTimeout(() => {
            cardElement.style.opacity = '1';
            cardElement.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Update existing chapters with new lesson counts
    existingCards.forEach(card => {
        const chapterId = card.getAttribute('data-chapter-id');
        const chapter = subjectChapters.find(c => c.id.toString() === chapterId);
        if (chapter) {
            const chapterLessons = (Array.isArray(lessonsData) ? lessonsData : Object.values(lessonsData))
                .filter(lesson => lesson.chapter_id == chapter.id);
            const lessonCountElement = card.querySelector('.chapter-meta span');
            if (lessonCountElement) {
                lessonCountElement.innerHTML = `<i class="fa-solid fa-play-circle"></i> ${chapterLessons.length} lesson${chapterLessons.length !== 1 ? 's' : ''}`;
            }
        }
    });
}

// Chapter selection
function selectChapter(chapterId, chapterName) {
    // Add selection state
    const chapterCard = document.querySelector(`[onclick*="selectChapter(${chapterId}"]`);
    if (chapterCard) {
        chapterCard.classList.add('selected');
        
        // Remove selection from other cards
        document.querySelectorAll('.chapter-card').forEach(card => {
            if (card !== chapterCard) {
                card.classList.remove('selected');
            }
        });
    }
    
    selectedChapter = { id: chapterId, name: chapterName };
    currentChapterId = chapterId; // track globally for refresh/create
    updateChapterActions();
    
    // Update breadcrumb with animation
    animateBreadcrumbUpdate('selectedChapterBreadcrumb', chapterName);
    
    // Show loading state
    const lessonsContainer = document.getElementById('lessonsContainer');
    showLoadingState(lessonsContainer, 'Loading lessons...');
    
    // Load lessons for this chapter
    loadLessonsForChapter(chapterId);
    
    // Animate to next step
    showStep('lessonsDisplay', 'forward');
}

function loadLessonsForChapter(chapterId) {
    
    const lessonsContainer = document.getElementById('lessonsContainer');
    
    // Store current chapter ID for refresh purposes
    if (lessonsContainer) {
        lessonsContainer.setAttribute('data-chapter-id', chapterId);
    }
    
    const chapterLessons = lessonsData.filter(lesson => lesson.chapter_id == chapterId)
        .sort((a, b) => (a.order_index || 0) - (b.order_index || 0));
    
    if (chapterLessons.length === 0) {
        lessonsContainer.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fa-solid fa-graduation-cap" style="font-size: 4rem; color: var(--gray-400);"></i>
                </div>
                <h3>No Lessons Found</h3>
                <p>This chapter doesn't have any lessons yet. Create your first lesson to start building your educational content.</p>
                <button class="btn btn-primary btn-lg" onclick="openCreateLessonModal()" title="Create the first lesson for this chapter">
                    <i class="fa-solid fa-plus"></i> Create First Lesson
                </button>
            </div>
        `;
        return;
    }
    
    const lessonsHTML = chapterLessons.map(lesson => {
        const typeColors = {
            'video': 'badge-danger',
            'pdf': 'badge-warning', 
            'exercise': 'badge-purple',
            'text': 'badge-info'
        };
        const typeIcons = {
            'video': 'video-camera',
            'pdf': 'document',
            'exercise': 'pencil-square',
            'text': 'document-text'
        };
        
        // Content structure badge (course or exercise)
        const structureBadge = lesson.content_structure ? 
            `<span class="badge ${lesson.content_structure === 'course' ? 'badge-primary' : 'badge-info'}" style="font-weight: 600;">
                <i class="fa-solid fa-${lesson.content_structure === 'course' ? 'play-circle' : 'pencil-alt'}"></i> ${lesson.content_structure === 'course' ? 'Course' : 'Exercise'}
            </span>` : '';
        
        return `
            <div class="lesson-item" data-lesson-id="${lesson.id}" data-order-index="${lesson.order_index || 0}" draggable="true">
                <div class="lesson-order">${lesson.order_index || 0}</div>
                <div class="lesson-content">
                    <h4 class="lesson-title">${lesson.title}</h4>
                    <p class="lesson-description">${lesson.description || 'No description available'}</p>
        </div>
                <div class="lesson-badges">
                    ${structureBadge}
                    <span class="badge ${typeColors[lesson.content_type] || 'badge-gray'}">
                        <i class="fa-solid fa-${typeIcons[lesson.content_type] || 'document'}"></i> ${lesson.content_type}
                    </span>
                    ${lesson.duration_minutes > 0 ? `<span class="badge badge-gray"><i class="fa-solid fa-clock"></i> ${lesson.duration_minutes}m</span>` : ''}
                    ${lesson.is_preview ? '<span class="badge badge-success">FREE</span>' : ''}
    </div>
                <div class="lesson-actions">
                    <button type="button" class="btn btn-sm btn-outline edit-lesson-btn" data-lesson-id="${lesson.id}">
                        <?php echo icon('pencil', 'xs'); ?> Edit
                    </button>
                    <button type="button" class="btn btn-sm btn-danger delete-lesson-btn" data-lesson-id="${lesson.id}">
                        <?php echo icon('trash', 'xs'); ?> Delete
                    </button>
                    ${lesson.content_url ? `<a href="${lesson.content_url}" target="_blank" class="btn btn-sm btn-primary"><?php echo icon('eye', 'xs'); ?> View</a>` : ''}
</div>
    </div>
        `;
    }).join('');
    
    if (lessonsContainer) {
        lessonsContainer.innerHTML = lessonsHTML;
        
        // Initialize drag and drop for reordering
        initializeDragAndDrop(lessonsContainer);
        
        // Add staggered animation
        setTimeout(() => {
            addStaggeredAnimation(lessonsContainer, 'slide-in-up');
        }, 100);
    }
}

// Back navigation
function goBack() {
    switch(currentStep) {
        case 'subjectSelection':
            showStep('levelSelection', 'backward');
            break;
        case 'chapterSelection':
            showStep('subjectSelection', 'backward');
            break;
        case 'lessonsDisplay':
            showStep('chapterSelection', 'backward');
            break;
    }
}

function goBackToLevel() {
    showStep('levelSelection', 'backward');
}

function goBackToSubject() {
    showStep('subjectSelection', 'backward');
}

// Quick action functions (placeholder - implement as needed)
function openCreateSubjectModal() {
    if (typeof openModal === 'function') {
        openModal('createSubjectModal');
    } else {
        alert('Create Subject Modal - Please implement modal functionality');
    }
}

// openCreateChapterModal function is now defined in subjects-lessons-modals.php

function openCreateLessonModal() {
    if (typeof openModal === 'function') {
        openModal('createLessonModal');
    } else {
        alert('Create Lesson Modal - Please implement modal functionality');
    }
}

function deleteSelectedSubject() {
    if (!selectedSubject || !selectedSubject.id) {
        alert('Please select a subject to delete.');
        return;
    }
    
    const subjectName = selectedSubject.name || 'this subject';
    if (!confirm(`Are you sure you want to delete the subject "${subjectName}"? This action cannot be undone.`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_subject');
    formData.append('subject_id', selectedSubject.id);
    submitFormAjax(formData);
    
    selectedSubject = null;
    currentSubjectId = null;
    selectedChapter = null;
    currentChapterId = null;
    updateSubjectActions();
    updateChapterActions();
    
    if (currentStep !== 'subjectSelection') {
        showStep('subjectSelection', 'backward');
    }
}

function deleteSelectedChapter() {
    if (!selectedChapter || !selectedChapter.id) {
        alert('Please select a chapter to delete.');
        return;
    }
    
    const chapterName = selectedChapter.name || 'this chapter';
    if (!confirm(`Are you sure you want to delete the chapter "${chapterName}"? Ensure all related lessons are removed first.`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_chapter');
    formData.append('chapter_id', selectedChapter.id);
    submitFormAjax(formData);
    
    selectedChapter = null;
    currentChapterId = null;
    updateChapterActions();
    
    if (currentStep !== 'chapterSelection') {
        showStep('chapterSelection', 'backward');
    }
}

function updateSubjectActions() {
    const buttons = document.querySelectorAll('[data-action="delete-subject"]');
    if (!buttons || !buttons.length) {
        return;
    }
    
    const hasSelection = !!(selectedSubject && selectedSubject.id);
    buttons.forEach(button => {
        button.disabled = !hasSelection;
    });
}

function updateChapterActions() {
    const buttons = document.querySelectorAll('[data-action="delete-chapter"]');
    if (!buttons || !buttons.length) {
        return;
    }
    
    const hasSelection = !!(selectedChapter && selectedChapter.id);
    buttons.forEach(button => {
        button.disabled = !hasSelection;
    });
}
function editLessonById(lessonId) {
    console.log('Edit lesson function called for ID:', lessonId);
    
    // Get lesson data
    console.log('Fetching lesson data from: get_lesson_details.php?lesson_id=' + lessonId);
    fetch(`get_lesson_details.php?lesson_id=${lessonId}`)
        .then(response => {
            console.log('Response received:', response.status, response.statusText);
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.text(); // Get as text first to see what we're getting
        })
        .then(text => {
            console.log('Raw response text:', text);
            try {
                const lesson = JSON.parse(text);
                console.log('Parsed lesson data:', lesson);
                return lesson;
            } catch (e) {
                console.error('JSON parse error:', e);
                throw new Error('Invalid JSON response: ' + text);
            }
        })
        .then(lesson => {
            console.log('Lesson data received:', lesson);
            
            if (lesson.error) {
                alert('Error: ' + lesson.error);
                return;
            }
            
            if (typeof window.editLesson === 'function') {
                window.editLesson(lesson);
            } else {
                console.error('editLesson modal population function not found');
                alert('Unable to open edit modal. Please refresh the page and try again.');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            console.error('Error stack:', error.stack);
            alert('Failed to load lesson details: ' + error.message);
        });
}

function deleteLesson(lessonId) {
    if (!lessonId) return;
    
    const lessonCollection = Array.isArray(lessonsData)
        ? lessonsData
        : (lessonsData ? Object.values(lessonsData) : []);
    const lesson = lessonCollection.find(l => l.id == lessonId);
    const lessonTitle = lesson ? `"${lesson.title}"` : 'this lesson';
    
    if (!confirm(`Are you sure you want to delete ${lessonTitle}? This action cannot be undone.`)) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_lesson');
    formData.append('lesson_id', lessonId);
    
    submitFormAjax(formData);
}

document.addEventListener('click', function(e) {
    const editButton = e.target.closest('.edit-lesson-btn');
    if (editButton) {
        e.preventDefault();
        const lessonId = editButton.getAttribute('data-lesson-id');
        if (lessonId) {
            console.log('Edit button clicked via global delegation, ID:', lessonId);
            editLessonById(lessonId);
        }
        return;
    }
    
    const deleteButton = e.target.closest('.delete-lesson-btn');
    if (deleteButton) {
        e.preventDefault();
        const lessonId = deleteButton.getAttribute('data-lesson-id');
        if (lessonId) {
            console.log('Delete button clicked, ID:', lessonId);
            deleteLesson(lessonId);
        }
    }
});

// Helper functions for enhanced animations
function animateBreadcrumbUpdate(elementId, newText) {
    const element = document.getElementById(elementId);
    if (element) {
        element.style.transform = 'scale(0.8)';
        element.style.opacity = '0.5';
        
        setTimeout(() => {
            element.textContent = newText;
            element.style.transform = 'scale(1.1)';
            element.style.opacity = '1';
            
            setTimeout(() => {
                element.style.transform = 'scale(1)';
            }, 200);
        }, 150);
    }
}

function addStaggeredAnimation(container, className = 'slide-in-up') {
    const items = container.querySelectorAll('.level-card, .subject-card, .chapter-card, .lesson-item');
    items.forEach((item, index) => {
        item.style.opacity = '0';
        item.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            item.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
            item.style.opacity = '1';
            item.style.transform = 'translateY(0)';
            item.classList.add(className);
        }, index * 100);
    });
}

function showLoadingState(container, message = 'Loading...') {
    container.innerHTML = `
        <div class="loading-state" style="text-align: center; padding: 3rem;">
            <div class="spinner" style="width: 40px; height: 40px; border: 4px solid #f3f4f6; border-top: 4px solid #3b82f6; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 1rem;"></div>
            <p style="color: #6b7280; font-size: 1rem;">${message}</p>
</div>
    `;
}

// Add CSS for spinner animation
const spinnerCSS = `
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.loading-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3rem;
    text-align: center;
}

.spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f4f6;
    border-top: 4px solid #3b82f6;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin-bottom: 1rem;
}
`;

// Inject spinner CSS
const style = document.createElement('style');
style.textContent = spinnerCSS;
document.head.appendChild(style);

// Filter functions
function applyFilters() {
    const searchInput = document.getElementById('search');
    const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
    
    let cards;
    switch(currentStep) {
        case 'levelSelection':
            cards = document.querySelectorAll('.level-card');
            break;
        case 'subjectSelection':
            cards = document.querySelectorAll('.subject-card');
            break;
        case 'chapterSelection':
            cards = document.querySelectorAll('.chapter-card');
            break;
        case 'lessonsDisplay':
            cards = document.querySelectorAll('.lesson-item');
            break;
        default:
            return;
    }
    
    if (cards) {
        cards.forEach(card => {
            const text = card.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }
}

function toggleReorderMode(buttonEl) {
    const lessonsContainer = document.getElementById('lessonsContainer');
    const reorderBtn = buttonEl || document.querySelector('#lessonsDisplay .btn.btn-secondary, #lessonsDisplay .btn.btn-primary');
    if (!lessonsContainer || !reorderBtn) return;
    const isActive = lessonsContainer.classList.contains('reorder-mode');
    lessonsContainer.classList.toggle('reorder-mode', !isActive);
    if (isActive) {
        // Exiting reorder mode - save the order
        saveLessonOrder(lessonsContainer);
        reorderBtn.innerHTML = '<i class="fa-solid fa-arrow-up-arrow-down"></i> Reorder';
        reorderBtn.classList.remove('btn-primary');
        reorderBtn.classList.add('btn-secondary');
    } else {
        // Entering reorder mode
        reorderBtn.innerHTML = '<i class="fa-solid fa-check"></i> Done';
        reorderBtn.classList.remove('btn-secondary');
        reorderBtn.classList.add('btn-primary');
    }
}

function initializeDragAndDrop(container) {
    if (!container) return;
    
    const lessonItems = container.querySelectorAll('.lesson-item');
    let draggedElement = null;
    
    lessonItems.forEach(item => {
        item.addEventListener('dragstart', function(e) {
            if (!container.classList.contains('reorder-mode')) {
                e.preventDefault();
                return false;
            }
            draggedElement = this;
            this.classList.add('dragging');
            this.style.opacity = '0.5';
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/html', this.innerHTML);
        });
        
        item.addEventListener('dragend', function(e) {
            this.classList.remove('dragging');
            this.style.opacity = '1';
            lessonItems.forEach(item => {
                item.classList.remove('drag-over');
            });
        });
        
        item.addEventListener('dragover', function(e) {
            if (!container.classList.contains('reorder-mode')) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            
            if (draggedElement && draggedElement !== this) {
                const afterElement = getDragAfterElement(container, e.clientY);
                
                if (afterElement == null) {
                    container.appendChild(draggedElement);
                } else {
                    container.insertBefore(draggedElement, afterElement);
                }
            }
        });
        
        item.addEventListener('dragenter', function(e) {
            if (!container.classList.contains('reorder-mode')) return;
            e.preventDefault();
            this.classList.add('drag-over');
        });
        
        item.addEventListener('dragleave', function(e) {
            this.classList.remove('drag-over');
        });
        
        item.addEventListener('drop', function(e) {
            if (!container.classList.contains('reorder-mode')) return;
            e.preventDefault();
            this.classList.remove('drag-over');
        });
    });
}

function getDragAfterElement(container, y) {
    const draggableElements = [...container.querySelectorAll('.lesson-item:not(.dragging)')];
    
    return draggableElements.reduce((closest, child) => {
        const box = child.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;
        
        if (offset < 0 && offset > closest.offset) {
            return { offset: offset, element: child };
        } else {
            return closest;
        }
    }, { offset: Number.NEGATIVE_INFINITY }).element;
}

function saveLessonOrder(container) {
    if (!container) return;
    
    const lessonItems = container.querySelectorAll('.lesson-item');
    const lessonOrders = {};
    
    lessonItems.forEach((item, index) => {
        const lessonId = item.getAttribute('data-lesson-id');
        if (lessonId) {
            lessonOrders[lessonId] = index + 1;
            // Update the order display
            const orderElement = item.querySelector('.lesson-order');
            if (orderElement) {
                orderElement.textContent = index + 1;
            }
            item.setAttribute('data-order-index', index + 1);
        }
    });
    
    // Send AJAX request to save order
    if (Object.keys(lessonOrders).length > 0) {
        fetch('subjects-lessons.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'reorder_lessons',
                lesson_orders: JSON.stringify(lessonOrders)
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message
                const alert = document.createElement('div');
                alert.className = 'alert alert-success alert-dismissible fade-in';
                alert.innerHTML = data.message + ' <button type="button" class="alert-close" onclick="this.parentElement.remove()">×</button>';
                document.body.insertBefore(alert, document.body.firstChild);
                setTimeout(() => alert.remove(), 3000);
            } else {
                alert('Failed to save lesson order: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error saving lesson order:', error);
            alert('Error saving lesson order. Please try again.');
        });
    }
}

function toggleFloatingFilter() {
    const toggle = document.getElementById('floatingFilterToggle');
    const panel = document.getElementById('floatingFilterPanel');
    
    toggle.classList.toggle('active');
    panel.classList.toggle('active');
}
</script>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade-in">
        <?php echo $error_message; ?>
        <button type="button" class="alert-close" onclick="this.parentElement.remove()">×</button>
</div>
<?php endif; ?>

<?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade-in">
        <?php echo $success_message; ?>
        <button type="button" class="alert-close" onclick="this.parentElement.remove()">×</button>
    </div>
<?php endif; ?>


<!-- Floating Filter Toggle -->
<div class="floating-filter-toggle" id="floatingFilterToggle" onclick="toggleFloatingFilter()">
    <i class="fa-solid fa-filter"></i>
                </div>

<!-- Floating Filter Panel -->
<div class="floating-filter-panel" id="floatingFilterPanel">
    <div class="floating-filter-header">
        <h3 id="filterTitle">Filters</h3>
        <button class="close-filter-btn" onclick="toggleFloatingFilter()">
            <i class="fa-solid fa-times"></i>
        </button>
            </div>
    <div class="floating-filter-content" id="filterContent">
        <!-- Filter content will be loaded dynamically -->
    </div>
</div>

<!-- Bulk Actions Toolbar (Hidden by default) -->
<div id="bulkActionsToolbar" class="card mb-6" style="display: none; background: linear-gradient(135deg, #4f46e5, #6366f1); color: white;">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-2" style="color: white;"><?php echo icon('check-circle', 'md'); ?> Bulk Actions Mode</h4>
                <p class="mb-0" style="color: rgba(255,255,255,0.9); font-size: 14px;">
                    <span id="selectedCount">0</span> items selected
                </p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-success" onclick="bulkActivate()">
                    <?php echo icon('check', 'sm'); ?> Activate
                </button>
                <button class="btn btn-warning" onclick="bulkDeactivate()">
                    <?php echo icon('x-mark', 'sm'); ?> Deactivate
                </button>
                <button class="btn btn-danger" onclick="bulkDelete()">
                    <?php echo icon('trash', 'sm'); ?> Delete
                </button>
                <button class="btn btn-outline" style="background: white; color: #4f46e5;" onclick="toggleBulkMode()">
                    <?php echo icon('x-mark', 'sm'); ?> Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Animated Selection Flow -->
<div id="animatedSelectionFlow">
    <!-- Step 1: Level Selection -->
    <div id="levelSelection" class="selection-step active">
        <div class="step-header">
            <h2 class="step-title">Choose Educational Level</h2>
            <p class="step-subtitle">Select the level to view its subjects and content</p>
        </div>
        <div class="levels-grid">
            <?php if (empty($levels)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fa-solid fa-graduation-cap" style="font-size: 4rem; color: var(--gray-400);"></i>
                    </div>
                    <h3>No Levels Found</h3>
                    <p>Create your first educational level to get started with organizing your curriculum structure.</p>
                    <button class="btn btn-primary btn-lg" onclick="openModal('createLevelModal')" title="Create the first educational level">
                        <i class="fa-solid fa-plus"></i> Create First Level
                    </button>
    </div>
<?php else: ?>
                <?php foreach ($levels as $level): ?>
                    <div class="level-card" data-level-id="<?php echo $level['id']; ?>" onclick="selectLevel(<?php echo $level['id']; ?>, '<?php echo htmlspecialchars($level['name']); ?>')" title="Click to view subjects in <?php echo htmlspecialchars($level['name']); ?>">
                        <div class="level-card-content">
                            <h3 class="level-name"><?php echo htmlspecialchars($level['name']); ?></h3>
                            <p class="level-description"><?php echo htmlspecialchars($level['description'] ?? 'Educational level content'); ?></p>
                            <div class="level-stats">
                                <?php
                                $level_subjects = array_filter($subjects, fn($s) => $s['level_id'] == $level['id']);
                                $level_subject_count = count($level_subjects);
                                $level_lesson_count = array_sum(array_column($level_subjects, 'lesson_count'));
                                ?>
                                <div class="stat">
                                    <span class="stat-number"><?php echo $level_subject_count; ?></span>
                                    <span class="stat-label">Subjects</span>
                        </div>
                                <div class="stat">
                                    <span class="stat-number"><?php echo $level_lesson_count; ?></span>
                                    <span class="stat-label">Lessons</span>
                                </div>
                            </div>
                            <div class="click-hint">
                                <i class="fa-solid fa-mouse-pointer"></i> Click to view
                        </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                    </div>
                    
    <!-- Step 2: Subject Selection -->
    <div id="subjectSelection" class="selection-step">
        <div class="step-header">
            <div class="breadcrumb">
                <span class="breadcrumb-item selected" id="selectedLevelBreadcrumb" onclick="goBack()" title="Click to go back to level selection">Level</span>
                <span class="breadcrumb-arrow">→</span>
                <span class="breadcrumb-item current">Choose Subject</span>
                        </div>
            <h2 class="step-title">Select Subject</h2>
            <p class="step-subtitle">Choose a subject to view its chapters and lessons</p>
                                        </div>
        <div class="subjects-grid" id="subjectsGrid">
            <!-- Subjects will be loaded dynamically -->
                                        </div>
                                    </div>
                                    
    <!-- Step 3: Chapter Selection -->
    <div id="chapterSelection" class="selection-step">
        <div class="step-header">
            <div class="breadcrumb">
                <span class="breadcrumb-item selected" id="selectedLevelBreadcrumb2" onclick="goBackToLevel()" title="Click to go back to level selection">Level</span>
                <span class="breadcrumb-arrow">→</span>
                <span class="breadcrumb-item selected" id="selectedSubjectBreadcrumb" onclick="goBack()" title="Click to go back to subject selection">Subject</span>
                <span class="breadcrumb-arrow">→</span>
                <span class="breadcrumb-item current">Choose Chapter</span>
                                            </div>
            <h2 class="step-title">Select Chapter</h2>
            <p class="step-subtitle">Choose a chapter to view its lessons</p>
                                                        </div>
        <div class="chapters-grid" id="chaptersGrid">
            <!-- Chapters will be loaded dynamically -->
                                                        </div>
                                            </div>
                                            
    <!-- Step 4: Lessons Display -->
    <div id="lessonsDisplay" class="selection-step">
        <div class="step-header">
            <div class="breadcrumb">
                <span class="breadcrumb-item selected" id="selectedLevelBreadcrumb3" onclick="goBackToLevel()" title="Click to go back to level selection">Level</span>
                <span class="breadcrumb-arrow">→</span>
                <span class="breadcrumb-item selected" id="selectedSubjectBreadcrumb2" onclick="goBackToSubject()" title="Click to go back to subject selection">Subject</span>
                <span class="breadcrumb-arrow">→</span>
                <span class="breadcrumb-item selected" id="selectedChapterBreadcrumb" onclick="goBack()" title="Click to go back to chapter selection">Chapter</span>
                <span class="breadcrumb-arrow">→</span>
                <span class="breadcrumb-item current">Lessons</span>
                                                </div>
            <h2 class="step-title">Chapter Lessons</h2>
            <p class="step-subtitle">Manage and organize lessons in this chapter</p>
                                            </div>
        <div class="lessons-container" id="lessonsContainer">
            <!-- Lessons will be loaded dynamically -->
                                    </div>
                                </div>
                        </div>
                                            
                                            

<?php
// Include all modals and scripts from a separate file
include __DIR__ . '/includes/subjects-lessons-modals.php';

// Test if editLesson function is accessible
echo "<script>
console.log('Testing editLesson function...');
if (typeof editLesson === 'function') {
    console.log('✅ editLesson function is accessible');
} else {
    console.log('❌ editLesson function is NOT accessible');
}
</script>";
?>

<?php include 'includes/admin-footer.php'; ?>

