<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Quick Lessons Upload';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle preference selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'set_upload_preference') {
    $preference = sanitize_input($_POST['preference'] ?? '');
    if ($preference === 'detailed') {
        $_SESSION['upload_method_preference'] = 'detailed';
        header('Location: subjects-lessons.php');
        exit;
    } elseif ($preference === 'simple') {
        $_SESSION['upload_method_preference'] = 'simple';
        // Redirect to clear POST data and show simple interface
        header('Location: lessons-upload-simple.php');
        exit;
    }
}

// Check if preference is set, if not show selection screen
$show_preference_selection = !isset($_SESSION['upload_method_preference']) || empty($_SESSION['upload_method_preference']);

// ==================== REUSE BACKEND HANDLERS FROM subjects-lessons.php ====================

// Handle subject creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_subject') {
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $level_id = (int)($_POST['level_id'] ?? 0);
    $color_code = sanitize_input($_POST['color_code'] ?? '#3498db');
    $icon = sanitize_input($_POST['icon'] ?? '');
    
    $is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    
    if (empty($name) || $level_id <= 0) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
            exit;
        }
        $error_message = 'Please fill in all required fields.';
    } else {
        try {
            $db->query("INSERT INTO subjects (name, description, level_id, color_code, icon) VALUES (?, ?, ?, ?, ?)", 
                       [$name, $description, $level_id, $color_code, $icon]);
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Subject created successfully!', 'level_id' => $level_id]);
                exit;
            }
            $success_message = 'Subject created successfully!';
            header('Location: lessons-upload-simple.php?level_id=' . $level_id);
            exit;
        } catch (Exception $e) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to create subject. Please try again.']);
                exit;
            }
            $error_message = 'Failed to create subject. Please try again.';
            error_log("Subject creation error: " . $e->getMessage());
        }
    }
}

// Handle chapter creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_chapter') {
    $name = sanitize_input($_POST['name'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $order_index = (int)($_POST['order_index'] ?? 0);
    
    $is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    
    if (empty($name) || $subject_id <= 0) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
            exit;
        }
        $error_message = 'Please fill in all required fields.';
    } else {
        try {
            $db->query("INSERT INTO chapters (subject_id, name, description, order_index, is_active) VALUES (?, ?, ?, ?, 1)", 
                       [$subject_id, $name, $description, $order_index]);
            if ($is_ajax) {
                // Get level_id from subject
                $subject_info = $db->fetchOne("SELECT level_id FROM subjects WHERE id = ?", [$subject_id]);
                $level_id_for_redirect = $subject_info['level_id'] ?? 0;
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Chapter created successfully!', 'level_id' => $level_id_for_redirect, 'subject_id' => $subject_id]);
                exit;
            }
            $success_message = 'Chapter created successfully!';
            $subject_info = $db->fetchOne("SELECT level_id FROM subjects WHERE id = ?", [$subject_id]);
            $level_id_for_redirect = $subject_info['level_id'] ?? 0;
            header('Location: lessons-upload-simple.php?level_id=' . $level_id_for_redirect . '&subject_id=' . $subject_id);
            exit;
        } catch (Exception $e) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to create chapter. Please try again.']);
                exit;
            }
            $error_message = 'Failed to create chapter. Please try again.';
            error_log("Chapter creation error: " . $e->getMessage());
        }
    }
}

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
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $order_index = (int)($_POST['order_index'] ?? 0);
    
    // Handle PDF file upload (takes priority over PDF URL if both are provided)
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = upload_lesson_pdf($_FILES['pdf_file']);
        if ($upload_result['success']) {
            $pdf_url = $upload_result['path'];
        } else {
            $error_message = $upload_result['message'] ?? 'Failed to upload PDF file.';
        }
    } elseif (empty($pdf_url) && isset($_POST['pdf_url'])) {
        // Use PDF URL if no file was uploaded
        $pdf_url = sanitize_input($_POST['pdf_url'] ?? '');
    }
    
    // Determine content_type based on URLs provided
    $content_type = 'text';
    if (!empty($video_url)) {
        $content_type = 'video';
    } elseif (!empty($pdf_url)) {
        $content_type = 'pdf';
    }
    
    $content_url = !empty($video_url) ? $video_url : $pdf_url;
    
    $is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    
    if (empty($title) || empty($content_structure) || $chapter_id <= 0) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
            exit;
        }
        $error_message = 'Please fill in all required fields.';
    } elseif (empty($error_message)) {
        try {
            $db->query("INSERT INTO courses (title, description, content_type, content_structure, content_url, video_url, pdf_url, chapter_id, duration_minutes, is_preview, is_active, order_index, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                       [$title, $description, $content_type, $content_structure, $content_url, $video_url, $pdf_url, $chapter_id, $duration_minutes, $is_preview, $is_active, $order_index, $user_id]);
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Lesson created successfully!']);
                exit;
            }
            $success_message = 'Lesson created successfully!';
            $chapter_info = $db->fetchOne("SELECT c.subject_id, s.level_id FROM chapters c JOIN subjects s ON c.subject_id = s.id WHERE c.id = ?", [$chapter_id]);
            $level_id_for_redirect = $chapter_info['level_id'] ?? 0;
            $subject_id_for_redirect = $chapter_info['subject_id'] ?? 0;
            header('Location: lessons-upload-simple.php?level_id=' . $level_id_for_redirect . '&subject_id=' . $subject_id_for_redirect . '&chapter_id=' . $chapter_id);
            exit;
        } catch (Exception $e) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to create lesson. Please try again.']);
                exit;
            }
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
    
    // Handle PDF removal if requested
    $remove_pdf = isset($_POST['remove_pdf']) && $_POST['remove_pdf'] == '1';
    if ($remove_pdf) {
        // Get old PDF path to delete the file if it's a local file
        $old_lesson = $db->fetchOne("SELECT pdf_url FROM courses WHERE id = ?", [$lesson_id]);
        $old_pdf_path = $old_lesson['pdf_url'] ?? '';
        
        // Delete old PDF file if it exists and is a local file
        if (!empty($old_pdf_path) && strpos($old_pdf_path, 'uploads/lessons/pdfs/') === 0) {
            $old_file_path = '../' . $old_pdf_path;
            if (file_exists($old_file_path)) {
                @unlink($old_file_path);
            }
        }
        $pdf_url = ''; // Clear PDF URL
    }
    // Handle PDF file upload (takes priority over PDF URL if both are provided)
    elseif (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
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
    } elseif (isset($_POST['pdf_url']) && !empty($_POST['pdf_url'])) {
        // Use PDF URL if provided and no file was uploaded
        $pdf_url = sanitize_input($_POST['pdf_url'] ?? '');
    } elseif (empty($pdf_url)) {
        // If no new file and no URL provided, keep existing PDF
        $existing_lesson = $db->fetchOne("SELECT pdf_url FROM courses WHERE id = ?", [$lesson_id]);
        $pdf_url = $existing_lesson['pdf_url'] ?? '';
    }
    
    $content_type = 'text';
    if (!empty($video_url)) {
        $content_type = 'video';
    } elseif (!empty($pdf_url)) {
        $content_type = 'pdf';
    }
    
    $content_url = !empty($video_url) ? $video_url : $pdf_url;
    
    $is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    
    if (empty($title) || $chapter_id <= 0 || $lesson_id <= 0) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
            exit;
        }
        $error_message = 'Please fill in all required fields.';
    } elseif (empty($error_message)) {
        try {
            $db->query("UPDATE courses SET title = ?, description = ?, content_type = ?, content_structure = ?, content_url = ?, video_url = ?, pdf_url = ?, chapter_id = ?, duration_minutes = ?, is_preview = ?, is_active = ?, order_index = ? WHERE id = ?", 
                       [$title, $description, $content_type, $content_structure, $content_url, $video_url, $pdf_url, $chapter_id, $duration_minutes, $is_preview, $is_active, $order_index, $lesson_id]);
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Lesson updated successfully!']);
                exit;
            }
            $success_message = 'Lesson updated successfully!';
            $chapter_info = $db->fetchOne("SELECT c.subject_id, s.level_id FROM chapters c JOIN subjects s ON c.subject_id = s.id WHERE c.id = ?", [$chapter_id]);
            $level_id_for_redirect = $chapter_info['level_id'] ?? 0;
            $subject_id_for_redirect = $chapter_info['subject_id'] ?? 0;
            header('Location: lessons-upload-simple.php?level_id=' . $level_id_for_redirect . '&subject_id=' . $subject_id_for_redirect . '&chapter_id=' . $chapter_id);
            exit;
        } catch (Exception $e) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to update lesson. Please try again.']);
                exit;
            }
            $error_message = 'Failed to update lesson. Please try again.';
            error_log("Lesson update error: " . $e->getMessage());
        }
    }
}

// Handle lesson delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_lesson') {
    $lesson_id = (int)($_POST['lesson_id'] ?? 0);
    
    if ($lesson_id <= 0) {
        $error_message = 'Invalid lesson selected.';
    } else {
        try {
            try {
                $db->query("DELETE FROM student_progress WHERE course_id = ?", [$lesson_id]);
            } catch (Exception $e) {
                error_log("Lesson progress cleanup error: " . $e->getMessage());
            }
            
            $db->query("DELETE FROM courses WHERE id = ?", [$lesson_id]);
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Lesson deleted successfully!']);
                exit;
            }
            $success_message = 'Lesson deleted successfully!';
            $lesson_info = $db->fetchOne("SELECT chapter_id FROM courses WHERE id = ?", [$lesson_id]);
            $chapter_id_for_redirect = $lesson_info['chapter_id'] ?? 0;
            if ($chapter_id_for_redirect > 0) {
                $chapter_info = $db->fetchOne("SELECT c.subject_id, s.level_id FROM chapters c JOIN subjects s ON c.subject_id = s.id WHERE c.id = ?", [$chapter_id_for_redirect]);
                $level_id_for_redirect = $chapter_info['level_id'] ?? 0;
                $subject_id_for_redirect = $chapter_info['subject_id'] ?? 0;
                header('Location: lessons-upload-simple.php?level_id=' . $level_id_for_redirect . '&subject_id=' . $subject_id_for_redirect . '&chapter_id=' . $chapter_id_for_redirect);
                exit;
            } else {
                header('Location: lessons-upload-simple.php');
                exit;
            }
        } catch (Exception $e) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Failed to delete lesson. Please try again.']);
                exit;
            }
            $error_message = 'Failed to delete lesson. Please try again.';
            error_log("Lesson deletion error: " . $e->getMessage());
        }
    }
}

// Handle lesson reordering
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

// Handle AJAX request for lesson data
if (isset($_GET['get_lesson'])) {
    $lesson_id = (int)$_GET['get_lesson'];
    try {
        $lesson = $db->fetchOne("SELECT * FROM courses WHERE id = ?", [$lesson_id]);
        if ($lesson) {
            if (empty($lesson['content_structure'])) {
                $lesson['content_structure'] = 'course';
            }
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'lesson' => $lesson]);
            exit;
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Lesson not found.']);
            exit;
        }
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error loading lesson.']);
        exit;
    }
}

// Handle AJAX request for lessons list
if (isset($_GET['get_lessons']) && isset($_GET['chapter_id'])) {
    $chapter_id = (int)$_GET['chapter_id'];
    $type_filter = isset($_GET['type_filter']) ? sanitize_input($_GET['type_filter']) : '';
    
    try {
        $query = "SELECT * FROM courses WHERE chapter_id = ?";
        $params = [$chapter_id];
        
        if (!empty($type_filter) && in_array($type_filter, ['course', 'exercise'])) {
            $query .= " AND content_structure = ?";
            $params[] = $type_filter;
        }
        
        $query .= " ORDER BY order_index, title";
        $lessons = $db->fetchAll($query, $params);
        
        foreach ($lessons as &$lesson) {
            if (empty($lesson['content_structure'])) {
                $lesson['content_structure'] = 'course';
            }
        }
        unset($lesson);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'lessons' => $lessons]);
        exit;
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error loading lessons.']);
        exit;
    }
}

// Handle AJAX request for subjects list
if (isset($_GET['get_subjects']) && isset($_GET['level_id'])) {
    $level_id = (int)$_GET['level_id'];
    try {
        $subjects = $db->fetchAll("SELECT * FROM subjects WHERE level_id = ? AND is_active = 1 ORDER BY name", [$level_id]);
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'subjects' => $subjects]);
        exit;
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error loading subjects.']);
        exit;
    }
}

// Handle AJAX request for chapters list
if (isset($_GET['get_chapters']) && isset($_GET['subject_id'])) {
    $subject_id = (int)$_GET['subject_id'];
    try {
        $chapters = $db->fetchAll("SELECT * FROM chapters WHERE subject_id = ? AND is_active = 1 ORDER BY order_index, name", [$subject_id]);
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'chapters' => $chapters]);
        exit;
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error loading chapters.']);
        exit;
    }
}

// Handle method switch
if (isset($_GET['switch_method'])) {
    unset($_SESSION['upload_method_preference']);
    header('Location: subjects-lessons.php');
    exit;
}

// Get all data
try {
    $levels = $db->fetchAll("SELECT * FROM levels WHERE is_active = 1 ORDER BY order_index, name");
} catch (Exception $e) {
    $levels = [];
}

// Get selected IDs from URL or POST (for redirects)
$selected_level_id = isset($_GET['level_id']) ? (int)$_GET['level_id'] : (isset($_POST['level_id']) ? (int)$_POST['level_id'] : 0);
$selected_subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : (isset($_POST['subject_id']) ? (int)$_POST['subject_id'] : 0);
$selected_chapter_id = isset($_GET['chapter_id']) ? (int)$_GET['chapter_id'] : (isset($_POST['chapter_id']) ? (int)$_POST['chapter_id'] : 0);
$selected_type_filter = isset($_GET['type_filter']) ? sanitize_input($_GET['type_filter']) : '';

// Get subjects based on selected level
$subjects = [];
if ($selected_level_id > 0) {
    try {
        $subjects = $db->fetchAll("SELECT * FROM subjects WHERE level_id = ? AND is_active = 1 ORDER BY name", [$selected_level_id]);
    } catch (Exception $e) {
        $subjects = [];
    }
}

// Get chapters based on selected subject
$chapters = [];
if ($selected_subject_id > 0) {
    try {
        $chapters = $db->fetchAll("SELECT * FROM chapters WHERE subject_id = ? AND is_active = 1 ORDER BY order_index, name", [$selected_subject_id]);
    } catch (Exception $e) {
        $chapters = [];
    }
}
$lessons = [];
if ($selected_chapter_id > 0) {
    try {
        $query = "SELECT * FROM courses WHERE chapter_id = ?";
        $params = [$selected_chapter_id];
        
        // Filter by type if selected
        if (!empty($selected_type_filter) && in_array($selected_type_filter, ['course', 'exercise'])) {
            $query .= " AND content_structure = ?";
            $params[] = $selected_type_filter;
        }
        
        $query .= " ORDER BY order_index, title";
        $lessons = $db->fetchAll($query, $params);
        
        // Ensure content_structure exists
        foreach ($lessons as &$lesson) {
            if (empty($lesson['content_structure'])) {
                $lesson['content_structure'] = 'course';
            }
        }
        unset($lesson);
    } catch (Exception $e) {
        $lessons = [];
    }
}

include 'includes/admin-header.php';
?>

<style>
    .preference-selection {
        max-width: 800px;
        margin: 3rem auto;
        padding: 2rem;
    }
    
    .preference-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin-top: 2rem;
    }
    
    .preference-card {
        background: white;
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        padding: 2rem;
        cursor: pointer;
        transition: all 0.3s ease;
        text-align: center;
    }
    
    .preference-card:hover {
        border-color: var(--primary-color);
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }
    
    .preference-card.selected {
        border-color: var(--primary-color);
        background: rgba(var(--primary-color-rgb, 99, 102, 241), 0.05);
    }
    
    .preference-icon {
        font-size: 3rem;
        color: var(--primary-color);
        margin-bottom: 1rem;
    }
    
    .preference-card h3 {
        margin: 0 0 0.5rem 0;
        color: #111827;
    }
    
    .preference-card p {
        color: #6b7280;
        margin: 0;
    }
    
    .simple-interface {
        display: none;
    }
    
    .simple-interface.active {
        display: block;
    }
    
    .filter-bar {
        background: white;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: end;
    }
    
    .filter-group {
        flex: 1;
        min-width: 200px;
    }
    
    .filter-group label {
        display: block;
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }
    
    .filter-group select {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 0.95rem;
    }
    
    .lessons-table-container {
        background: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    
    .lessons-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .lessons-table thead {
        background: #f9fafb;
    }
    
    .lessons-table th {
        padding: 1rem;
        text-align: left;
        font-weight: 600;
        color: #374151;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .lessons-table td {
        padding: 1rem;
        border-bottom: 1px solid #f3f4f6;
        vertical-align: middle;
    }
    
    .lessons-table tbody tr:hover {
        background: #f9fafb;
    }
    
    .lessons-table tbody tr.editing {
        background: #fef3c7;
    }
    
    .lessons-table tbody tr.dragging {
        opacity: 0.5;
        cursor: grabbing;
    }
    
    .lessons-table tbody tr.drag-over {
        border-top: 3px solid var(--primary-color);
    }
    
    .lessons-table.reorder-mode tbody tr {
        cursor: grab;
    }
    
    .lessons-table.reorder-mode tbody tr:active {
        cursor: grabbing;
    }
    
    .lessons-table.reorder-mode tbody tr td:first-child {
        cursor: grab;
    }
    
    .lessons-table:not(.reorder-mode) tbody tr[draggable="true"] {
        cursor: default;
    }
    
    .lessons-table:not(.reorder-mode) tbody tr[draggable="true"]:hover {
        cursor: default;
    }
    
    .badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .badge-course {
        background: #dbeafe;
        color: #1e40af;
    }
    
    .badge-exercise {
        background: #fce7f3;
        color: #9f1239;
    }
    
    .badge-video {
        background: #fee2e2;
        color: #991b1b;
    }
    
    .badge-pdf {
        background: #fef3c7;
        color: #92400e;
    }
    
    .badge-text {
        background: #e0f2fe;
        color: #0369a1;
    }
    
    .quick-add-form {
        background: white;
        border-radius: 8px;
        padding: 1.5rem;
        margin-top: 2rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    
    .quick-add-form h3 {
        margin: 0 0 1rem 0;
        color: #111827;
    }
    
    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .form-group {
        display: flex;
        flex-direction: column;
    }
    
    .form-group label {
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        padding: 0.75rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 0.95rem;
    }
    
    .form-group textarea {
        resize: vertical;
        min-height: 80px;
    }
    
    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .btn {
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        border: none;
        transition: all 0.3s ease;
    }
    
    .btn-primary {
        background: var(--primary-color);
        color: white;
    }
    
    .btn-primary:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }
    
    .btn-secondary {
        background: #f3f4f6;
        color: #374151;
    }
    
    .btn-danger {
        background: #fee2e2;
        color: #991b1b;
    }
    
    .btn-sm {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
    }
    
    .inline-edit-input {
        width: 100%;
        padding: 0.5rem;
        border: 2px solid var(--primary-color);
        border-radius: 4px;
    }
    
    .method-toggle {
        text-align: center;
        margin: 2rem 0;
    }
    
    .method-toggle a {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 600;
    }
    
    .method-toggle a:hover {
        text-decoration: underline;
    }
</style>

<?php if ($show_preference_selection): ?>
<div class="preference-selection">
    <h1 style="text-align: center; margin-bottom: 0.5rem;">Choose Your Upload Method</h1>
    <p style="text-align: center; color: #6b7280; margin-bottom: 2rem;">Select your preferred method for managing courses and exercises</p>
    
    <form method="POST" id="preferenceForm">
        <input type="hidden" name="action" value="set_upload_preference">
        <div class="preference-cards">
            <div class="preference-card" onclick="selectPreference('detailed')">
                <div class="preference-icon">
                    <i class="fas fa-sitemap"></i>
                </div>
                <h3>Detailed Method</h3>
                <p>Step-by-step wizard interface with visual navigation. Best for organizing and managing complex content structures.</p>
                <input type="radio" name="preference" value="detailed" id="pref_detailed" style="display: none;">
            </div>
            
            <div class="preference-card" onclick="selectPreference('simple')">
                <div class="preference-icon">
                    <i class="fas fa-bolt"></i>
                </div>
                <h3>Simple Quick Method</h3>
                <p>Fast form-based interface with dropdowns and tables. Best for quick uploads and bulk operations.</p>
                <input type="radio" name="preference" value="simple" id="pref_simple" style="display: none;" checked>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 2rem;">
            <button type="submit" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;">
                Continue
            </button>
        </div>
    </form>
</div>

<script>
function selectPreference(value) {
    document.querySelectorAll('.preference-card').forEach(card => {
        card.classList.remove('selected');
    });
    event.currentTarget.classList.add('selected');
    document.getElementById('pref_' + value).checked = true;
}

// Auto-select simple by default
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('.preference-card:last-child').classList.add('selected');
});
</script>

<?php else: ?>

<div class="simple-interface active">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1>Quick Lessons Upload</h1>
        <div class="method-toggle">
            <a href="?switch_method=1">Switch to Detailed Method</a>
        </div>
    </div>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger" style="padding: 1rem; background: #fee2e2; color: #991b1b; border-radius: 8px; margin-bottom: 1rem;">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success" style="padding: 1rem; background: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 1rem;">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>
    
    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group">
            <label>Level</label>
            <select id="levelSelect" onchange="loadSubjects(this.value)">
                <option value="">Select Level</option>
                <?php foreach ($levels as $level): ?>
                    <option value="<?php echo $level['id']; ?>" <?php echo $selected_level_id == $level['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($level['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="filter-group">
            <label>Subject</label>
            <div style="display: flex; gap: 0.5rem;">
                <select id="subjectSelect" onchange="loadChapters(this.value)" style="flex: 1;" <?php echo $selected_level_id <= 0 ? 'disabled' : ''; ?>>
                    <option value="">Select Subject</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?php echo $subject['id']; ?>" <?php echo $selected_subject_id == $subject['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subject['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($selected_level_id > 0): ?>
                <button type="button" class="btn btn-secondary btn-sm" onclick="showQuickAddSubject()" title="Add New Subject">
                    <i class="fas fa-plus"></i>
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="filter-group">
            <label>Chapter</label>
            <div style="display: flex; gap: 0.5rem;">
                <select id="chapterSelect" onchange="loadLessons(this.value)" style="flex: 1;" <?php echo $selected_subject_id <= 0 ? 'disabled' : ''; ?>>
                    <option value="">Select Chapter</option>
                    <?php foreach ($chapters as $chapter): ?>
                        <option value="<?php echo $chapter['id']; ?>" <?php echo $selected_chapter_id == $chapter['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($chapter['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-secondary btn-sm" id="addChapterBtn" onclick="showQuickAddChapter()" title="Add New Chapter" style="<?php echo $selected_subject_id <= 0 ? 'display: none;' : ''; ?>">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>
        
        <?php if ($selected_chapter_id > 0): ?>
        <div class="filter-group">
            <label>Type</label>
            <select id="typeFilter" onchange="filterByType(this.value)">
                <option value="">All Types</option>
                <option value="course" <?php echo $selected_type_filter === 'course' ? 'selected' : ''; ?>>Course</option>
                <option value="exercise" <?php echo $selected_type_filter === 'exercise' ? 'selected' : ''; ?>>Exercise</option>
            </select>
        </div>
        
        <div class="filter-group" style="flex: 0 0 auto; display: flex; gap: 0.5rem; align-items: end;">
            <button type="button" class="btn btn-primary" id="quickAddBtn">
                <i class="fas fa-plus"></i> Quick Add
            </button>
            <button type="button" class="btn btn-secondary" id="toggleReorderBtn" onclick="toggleReorderMode()">
                <i class="fas fa-sort"></i> Order
            </button>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Quick Add Subject Form -->
    <?php if ($selected_level_id > 0): ?>
    <div class="quick-add-form" id="quickAddSubjectForm" style="display: none; margin-bottom: 1rem;">
        <h3><i class="fas fa-plus"></i> Quick Add Subject</h3>
        <form method="POST" id="subjectForm" onsubmit="handleSubjectFormSubmit(event)">
            <input type="hidden" name="action" value="create_subject">
            <input type="hidden" name="level_id" value="<?php echo $selected_level_id; ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label>Subject Name *</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Color Code</label>
                    <input type="color" name="color_code" value="#3498db">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2"></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Create Subject</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('quickAddSubjectForm').style.display = 'none';">Cancel</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
    
    <!-- Quick Add Chapter Form -->
    <div class="quick-add-form" id="quickAddChapterForm" style="display: none; margin-bottom: 1rem;">
        <h3><i class="fas fa-plus"></i> Quick Add Chapter</h3>
        <form method="POST" id="chapterForm" onsubmit="handleChapterFormSubmit(event)">
            <input type="hidden" name="action" value="create_chapter">
            <input type="hidden" name="subject_id" id="chapterFormSubjectId" value="<?php echo $selected_subject_id; ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label>Chapter Name *</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Order Index</label>
                    <input type="number" name="order_index" min="0" value="<?php echo count($chapters) + 1; ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2"></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Create Chapter</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('quickAddChapterForm').style.display = 'none';">Cancel</button>
            </div>
        </form>
    </div>
    
    <!-- Lessons Table -->
    <?php if ($selected_chapter_id > 0): ?>
    <div class="lessons-table-container">
        <table class="lessons-table">
            <thead>
                <tr>
                    <th style="width: 60px;">Order</th>
                    <th>Title</th>
                    <th style="width: 120px;">Type</th>
                    <th style="width: 120px;">Content</th>
                    <th style="width: 100px;">Duration</th>
                    <th style="width: 80px;">Status</th>
                    <th style="width: 200px;">Actions</th>
                </tr>
            </thead>
            <tbody id="lessonsTableBody">
                <?php if (empty($lessons)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem; color: #6b7280;">
                            <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 1rem; display: block; opacity: 0.5;"></i>
                            No lessons found. Use "Quick Add" to create your first lesson.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($lessons as $lesson): ?>
                    <tr data-lesson-id="<?php echo $lesson['id']; ?>" data-order-index="<?php echo $lesson['order_index'] ?? 0; ?>" draggable="true">
                        <td class="order-cell"><?php echo $lesson['order_index'] ?? 0; ?></td>
                        <td class="editable-title" data-field="title"><?php echo htmlspecialchars($lesson['title']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $lesson['content_structure'] === 'course' ? 'course' : 'exercise'; ?>">
                                <i class="fas fa-<?php echo $lesson['content_structure'] === 'course' ? 'play-circle' : 'pencil-alt'; ?>"></i>
                                <?php echo ucfirst($lesson['content_structure']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $lesson['content_type']; ?>">
                                <i class="fas fa-<?php echo $lesson['content_type'] === 'video' ? 'video' : ($lesson['content_type'] === 'pdf' ? 'file-pdf' : 'file-alt'); ?>"></i>
                                <?php echo ucfirst($lesson['content_type']); ?>
                            </span>
                        </td>
                        <td><?php echo $lesson['duration_minutes'] ?? 0; ?>m</td>
                        <td>
                            <?php if ($lesson['is_active']): ?>
                                <span class="badge" style="background: #dcfce7; color: #166534;">Active</span>
                            <?php else: ?>
                                <span class="badge" style="background: #fee2e2; color: #991b1b;">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-secondary" onclick="editLesson(<?php echo $lesson['id']; ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteLesson(<?php echo $lesson['id']; ?>)">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Quick Add/Edit Form -->
    <div class="quick-add-form" id="quickAddForm" style="display: none;">
        <h3><i class="fas fa-plus"></i> Quick Add Lesson</h3>
        <form method="POST" enctype="multipart/form-data" id="lessonForm" onsubmit="handleLessonFormSubmit(event)">
            <input type="hidden" name="action" value="create_lesson" id="formAction">
            <input type="hidden" name="chapter_id" value="<?php echo $selected_chapter_id; ?>">
            
            <div class="form-grid">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" required>
                </div>
                
                <div class="form-group">
                    <label>Type *</label>
                    <select name="content_structure" required>
                        <option value="course">Course</option>
                        <option value="exercise">Exercise</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Content Type</label>
                    <select name="content_type_select" id="contentTypeSelect" onchange="toggleContentFields()">
                        <option value="video">Video</option>
                        <option value="pdf">PDF</option>
                        <option value="text">Text</option>
                    </select>
                </div>
                
                <div class="form-group" id="videoUrlGroup">
                    <label>Video URL</label>
                    <input type="url" name="video_url" placeholder="https://youtube.com/watch?v=...">
                </div>
                
                <div class="form-group">
                    <label>PDF File</label>
                    <input type="file" name="pdf_file" accept=".pdf">
                    <small style="color: #6b7280; font-size: 0.85rem; display: block; margin-top: 0.25rem;">Upload a PDF file</small>
                </div>
                
                <div class="form-group">
                    <label>PDF URL (Alternative)</label>
                    <input type="url" name="pdf_url" id="pdfUrlInput" placeholder="https://example.com/file.pdf">
                    <small style="color: #6b7280; font-size: 0.85rem; display: block; margin-top: 0.25rem;">Or enter a PDF URL if you have an external link</small>
                </div>
                
                <div class="form-group">
                    <label>Duration (minutes)</label>
                    <input type="number" name="duration_minutes" min="0" value="0">
                </div>
                
                <div class="form-group">
                    <label>Order Index</label>
                    <input type="number" name="order_index" min="0" value="<?php echo count($lessons) + 1; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3"></textarea>
            </div>
            
            <div class="form-group" style="display: flex; gap: 2rem; flex-wrap: wrap;">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="checkbox" name="is_preview" value="1">
                    <span>Free Preview</span>
                </label>
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" id="isActiveCheckbox" checked>
                    <span>Active Status</span>
                </label>
            </div>
            
            <div class="form-group" id="removePdfGroup" style="display: none;">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; color: #dc2626;">
                    <input type="checkbox" name="remove_pdf" value="1" id="removePdfCheckbox">
                    <span><i class="fas fa-trash"></i> Remove existing PDF</span>
                </label>
                <small style="color: #6b7280; font-size: 0.85rem; display: block; margin-top: 0.25rem; margin-left: 1.75rem;">Check this to delete the current PDF file/URL</small>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save"></i> Create Lesson
                </button>
                <button type="button" class="btn btn-secondary" onclick="resetForm()">
                    Cancel
                </button>
            </div>
        </form>
    </div>
    <?php else: ?>
        <div style="text-align: center; padding: 4rem; background: white; border-radius: 8px; color: #6b7280;">
            <i class="fas fa-filter" style="font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.5;"></i>
            <h3>Select Level, Subject, and Chapter</h3>
            <p>Use the dropdowns above to navigate and select a chapter to view or add lessons.</p>
        </div>
    <?php endif; ?>
</div>

<script>
function loadSubjects(levelId) {
    const addChapterBtn = document.getElementById('addChapterBtn');
    
    if (levelId) {
        // Hide add chapter button when level changes (subject will be reset)
        if (addChapterBtn) {
            addChapterBtn.style.display = 'none';
        }
        window.location.href = '?level_id=' + levelId;
    } else {
        // Hide add chapter button when no level is selected
        if (addChapterBtn) {
            addChapterBtn.style.display = 'none';
        }
        window.location.href = 'lessons-upload-simple.php';
    }
}

function loadChapters(subjectId) {
    const levelId = document.getElementById('levelSelect').value;
    const addChapterBtn = document.getElementById('addChapterBtn');
    
    if (subjectId && levelId) {
        // Show add chapter button when subject is selected
        if (addChapterBtn) {
            addChapterBtn.style.display = 'block';
        }
        window.location.href = '?level_id=' + levelId + '&subject_id=' + subjectId;
    } else {
        // Hide add chapter button when no subject is selected
        if (addChapterBtn) {
            addChapterBtn.style.display = 'none';
        }
    }
}

function loadLessons(chapterId) {
    const levelId = document.getElementById('levelSelect').value;
    const subjectId = document.getElementById('subjectSelect').value;
    const typeFilter = document.getElementById('typeFilter') ? document.getElementById('typeFilter').value : '';
    if (chapterId && levelId && subjectId) {
        let url = '?level_id=' + levelId + '&subject_id=' + subjectId + '&chapter_id=' + chapterId;
        if (typeFilter) {
            url += '&type_filter=' + typeFilter;
        }
        window.location.href = url;
    }
}

function filterByType(typeValue) {
    const levelId = document.getElementById('levelSelect').value;
    const subjectId = document.getElementById('subjectSelect').value;
    const chapterId = document.getElementById('chapterSelect').value;
    if (chapterId && levelId && subjectId) {
        let url = '?level_id=' + levelId + '&subject_id=' + subjectId + '&chapter_id=' + chapterId;
        if (typeValue) {
            url += '&type_filter=' + typeValue;
        }
        window.location.href = url;
    }
}

let isReorderMode = false;
let draggedRow = null;

function toggleReorderMode() {
    isReorderMode = !isReorderMode;
    const table = document.querySelector('.lessons-table');
    const tbody = document.getElementById('lessonsTableBody');
    const btn = document.getElementById('toggleReorderBtn');
    
    if (isReorderMode) {
        table.classList.add('reorder-mode');
        btn.innerHTML = '<i class="fas fa-check"></i> Save Order';
        btn.classList.add('btn-primary');
        btn.classList.remove('btn-secondary');
    } else {
        table.classList.remove('reorder-mode');
        btn.innerHTML = '<i class="fas fa-sort"></i> Order';
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-secondary');
        saveLessonOrder(tbody);
    }
}

function initializeDragAndDrop() {
    const tbody = document.getElementById('lessonsTableBody');
    if (!tbody) return;
    
    const rows = tbody.querySelectorAll('tr[draggable="true"]');
    
    rows.forEach(row => {
        row.addEventListener('dragstart', function(e) {
            if (!isReorderMode) {
                e.preventDefault();
                return false;
            }
            draggedRow = this;
            this.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/html', this.innerHTML);
        });
        
        row.addEventListener('dragend', function(e) {
            this.classList.remove('dragging');
            rows.forEach(r => r.classList.remove('drag-over'));
            draggedRow = null;
        });
        
        row.addEventListener('dragover', function(e) {
            if (!isReorderMode || !draggedRow || draggedRow === this) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            
            const afterElement = getDragAfterElement(tbody, e.clientY);
            if (afterElement == null) {
                tbody.appendChild(draggedRow);
            } else {
                tbody.insertBefore(draggedRow, afterElement);
            }
        });
        
        row.addEventListener('dragenter', function(e) {
            if (!isReorderMode) return;
            e.preventDefault();
            this.classList.add('drag-over');
        });
        
        row.addEventListener('dragleave', function(e) {
            this.classList.remove('drag-over');
        });
        
        row.addEventListener('drop', function(e) {
            if (!isReorderMode) return;
            e.preventDefault();
            this.classList.remove('drag-over');
        });
    });
}

function getDragAfterElement(container, y) {
    const draggableRows = [...container.querySelectorAll('tr[draggable="true"]:not(.dragging)')];
    
    return draggableRows.reduce((closest, child) => {
        const box = child.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;
        
        if (offset < 0 && offset > closest.offset) {
            return { offset: offset, element: child };
        } else {
            return closest;
        }
    }, { offset: Number.NEGATIVE_INFINITY }).element;
}

function saveLessonOrder(tbody) {
    if (!tbody) return;
    
    const rows = tbody.querySelectorAll('tr[draggable="true"]');
    const lessonOrders = {};
    
    rows.forEach((row, index) => {
        const lessonId = row.getAttribute('data-lesson-id');
        if (lessonId) {
            lessonOrders[lessonId] = index + 1;
            // Update the order display
            const orderCell = row.querySelector('.order-cell');
            if (orderCell) {
                orderCell.textContent = index + 1;
            }
            row.setAttribute('data-order-index', index + 1);
        }
    });
    
    // Send AJAX request to save order
    if (Object.keys(lessonOrders).length > 0) {
        fetch('lessons-upload-simple.php', {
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
                showMessage(data.message, 'success');
                // Reload table to ensure consistency
                reloadLessonsTable();
            } else {
                showMessage('Failed to save lesson order: ' + (data.message || 'Unknown error'), 'error');
            }
        })
        .catch(error => {
            console.error('Error saving lesson order:', error);
            showMessage('Error saving lesson order. Please try again.', 'error');
        });
    }
}

function toggleContentFields() {
    const contentType = document.getElementById('contentTypeSelect').value;
    document.getElementById('videoUrlGroup').style.display = contentType === 'video' ? 'block' : 'none';
    // PDF fields are always visible now, no need to toggle them
}

function editLesson(lessonId) {
    // Get lesson data via AJAX and show edit form
    fetch('lessons-upload-simple.php?get_lesson=' + lessonId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const lesson = data.lesson;
                const form = document.getElementById('quickAddForm');
                const formElement = document.getElementById('lessonForm');
                
                // Change form action to update
                document.getElementById('formAction').value = 'update_lesson';
                
                // Remove existing lesson_id input if any
                const existingLessonId = formElement.querySelector('input[name="lesson_id"]');
                if (existingLessonId) {
                    existingLessonId.remove();
                }
                
                // Add lesson_id input
                const lessonIdInput = document.createElement('input');
                lessonIdInput.type = 'hidden';
                lessonIdInput.name = 'lesson_id';
                lessonIdInput.value = lessonId;
                formElement.appendChild(lessonIdInput);
                
                // Populate fields
                formElement.querySelector('input[name="title"]').value = lesson.title || '';
                formElement.querySelector('select[name="content_structure"]').value = lesson.content_structure || 'course';
                formElement.querySelector('input[name="duration_minutes"]').value = lesson.duration_minutes || 0;
                formElement.querySelector('input[name="order_index"]').value = lesson.order_index || 0;
                formElement.querySelector('textarea[name="description"]').value = lesson.description || '';
                formElement.querySelector('input[name="is_preview"]').checked = lesson.is_preview == 1;
                document.getElementById('isActiveCheckbox').checked = lesson.is_active == 1;
                
                // Show remove PDF option if PDF exists
                const removePdfGroup = document.getElementById('removePdfGroup');
                if (removePdfGroup && lesson.pdf_url) {
                    removePdfGroup.style.display = 'block';
                    // Show current PDF info
                    const pdfInfo = document.createElement('div');
                    pdfInfo.style.cssText = 'margin-left: 1.75rem; margin-top: 0.5rem; padding: 0.5rem; background: #f3f4f6; border-radius: 4px; font-size: 0.85rem; color: #6b7280;';
                    if (lesson.pdf_url.startsWith('uploads/')) {
                        pdfInfo.innerHTML = '<i class="fas fa-file-pdf"></i> Current: Uploaded file';
                    } else {
                        pdfInfo.innerHTML = '<i class="fas fa-link"></i> Current: ' + (lesson.pdf_url.length > 50 ? lesson.pdf_url.substring(0, 50) + '...' : lesson.pdf_url);
                    }
                    // Remove existing info if any
                    const existingInfo = removePdfGroup.querySelector('div[style*="background: #f3f4f6"]');
                    if (existingInfo) {
                        existingInfo.remove();
                    }
                    removePdfGroup.appendChild(pdfInfo);
                } else if (removePdfGroup) {
                    removePdfGroup.style.display = 'none';
                }
                
                // Set content type and URLs
                if (lesson.video_url) {
                    document.getElementById('contentTypeSelect').value = 'video';
                    const videoInput = formElement.querySelector('input[name="video_url"]');
                    if (videoInput) {
                        videoInput.value = lesson.video_url || '';
                    }
                } else if (lesson.pdf_url) {
                    document.getElementById('contentTypeSelect').value = 'pdf';
                    // Check if it's a URL or a file path
                    const pdfUrlInput = document.getElementById('pdfUrlInput');
                    if (pdfUrlInput && lesson.pdf_url && !lesson.pdf_url.startsWith('uploads/')) {
                        // It's a URL, not a file path
                        pdfUrlInput.value = lesson.pdf_url || '';
                    }
                } else {
                    document.getElementById('contentTypeSelect').value = 'text';
                }
                toggleContentFields();
                
                // Note: PDF file input and PDF URL input are always visible now
                
                // Update form title and button
                form.querySelector('h3').innerHTML = '<i class="fas fa-edit"></i> Edit Lesson';
                document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update Lesson';
                
                // Show form
                form.style.display = 'block';
                form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        })
        .catch(error => {
            console.error('Error loading lesson:', error);
            alert('Failed to load lesson data.');
        });
}

function deleteLesson(lessonId) {
    if (confirm('Are you sure you want to delete this lesson?')) {
        const formData = new FormData();
        formData.append('action', 'delete_lesson');
        formData.append('lesson_id', lessonId);
        
        fetch('lessons-upload-simple.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage(data.message, 'success');
                reloadLessonsTable();
            } else {
                showMessage(data.message || 'Failed to delete lesson.', 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting lesson:', error);
            showMessage('Error deleting lesson. Please try again.', 'error');
        });
    }
}

function resetForm() {
    const form = document.getElementById('lessonForm');
    const formContainer = document.getElementById('quickAddForm');
    form.reset();
    form.querySelector('input[name="action"]').value = 'create_lesson';
    form.querySelector('input[name="chapter_id"]').value = '<?php echo $selected_chapter_id; ?>';
    formContainer.querySelector('h3').innerHTML = '<i class="fas fa-plus"></i> Quick Add Lesson';
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Create Lesson';
    // Remove any hidden lesson_id input
    const lessonIdInput = form.querySelector('input[name="lesson_id"]');
    if (lessonIdInput) {
        lessonIdInput.remove();
    }
    // Hide remove PDF option and reset status checkbox
    const removePdfGroup = document.getElementById('removePdfGroup');
    if (removePdfGroup) {
        removePdfGroup.style.display = 'none';
        // Remove PDF info if any
        const pdfInfo = removePdfGroup.querySelector('div[style*="background: #f3f4f6"]');
        if (pdfInfo) {
            pdfInfo.remove();
        }
        document.getElementById('removePdfCheckbox').checked = false;
    }
    document.getElementById('isActiveCheckbox').checked = true; // Default to active
    formContainer.style.display = 'none';
}

function showQuickAddSubject() {
    document.getElementById('quickAddSubjectForm').style.display = 'block';
    document.getElementById('quickAddSubjectForm').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function showQuickAddChapter() {
    const subjectId = document.getElementById('subjectSelect').value;
    if (!subjectId || subjectId <= 0) {
        alert('Please select a subject first before adding a chapter.');
        return;
    }
    
    // Update the hidden subject_id in the form
    const formSubjectId = document.getElementById('chapterFormSubjectId');
    if (formSubjectId) {
        formSubjectId.value = subjectId;
    }
    
    // Update form action to include current selections
    const levelId = document.getElementById('levelSelect').value;
    const form = document.querySelector('#quickAddChapterForm form');
    if (form && levelId && subjectId) {
        form.action = '?level_id=' + levelId + '&subject_id=' + subjectId;
    }
    
    document.getElementById('quickAddChapterForm').style.display = 'block';
    document.getElementById('quickAddChapterForm').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function handleLessonFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    
    // Disable submit button
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    fetch('lessons-upload-simple.php', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            resetForm();
            reloadLessonsTable();
        } else {
            showMessage(data.message || 'Operation failed. Please try again.', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('An error occurred. Please try again.', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function handleSubjectFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    
    fetch('lessons-upload-simple.php', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            document.getElementById('quickAddSubjectForm').style.display = 'none';
            form.reset();
            // Reload subjects dropdown
            reloadSubjectsDropdown(data.level_id);
        } else {
            showMessage(data.message || 'Failed to create subject.', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('An error occurred. Please try again.', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function handleChapterFormSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating...';
    
    fetch('lessons-upload-simple.php', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message, 'success');
            document.getElementById('quickAddChapterForm').style.display = 'none';
            form.reset();
            // Reload chapters dropdown
            reloadChaptersDropdown(data.subject_id, data.level_id);
        } else {
            showMessage(data.message || 'Failed to create chapter.', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('An error occurred. Please try again.', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function reloadSubjectsDropdown(levelId) {
    fetch('lessons-upload-simple.php?get_subjects=1&level_id=' + levelId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const select = document.getElementById('subjectSelect');
                const currentValue = select.value;
                select.innerHTML = '<option value="">Select Subject</option>';
                data.subjects.forEach(subject => {
                    const option = document.createElement('option');
                    option.value = subject.id;
                    option.textContent = subject.name;
                    if (subject.id == currentValue) {
                        option.selected = true;
                    }
                    select.appendChild(option);
                });
                select.disabled = false;
            }
        })
        .catch(error => console.error('Error reloading subjects:', error));
}

function reloadChaptersDropdown(subjectId, levelId) {
    fetch('lessons-upload-simple.php?get_chapters=1&subject_id=' + subjectId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const select = document.getElementById('chapterSelect');
                const currentValue = select.value;
                select.innerHTML = '<option value="">Select Chapter</option>';
                data.chapters.forEach(chapter => {
                    const option = document.createElement('option');
                    option.value = chapter.id;
                    option.textContent = chapter.name;
                    if (chapter.id == currentValue) {
                        option.selected = true;
                    }
                    select.appendChild(option);
                });
                select.disabled = false;
            }
        })
        .catch(error => console.error('Error reloading chapters:', error));
}

// Reset form when creating new lesson
document.addEventListener('DOMContentLoaded', function() {
    const quickAddBtn = document.getElementById('quickAddBtn');
    if (quickAddBtn) {
        quickAddBtn.addEventListener('click', function() {
            resetForm();
            document.getElementById('quickAddForm').style.display = 'block';
            document.getElementById('quickAddForm').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    }
    
    // Initialize drag and drop handlers
    initializeDragAndDrop();
});

</script>

<?php endif; ?>

<?php include 'includes/admin-footer.php'; ?>
