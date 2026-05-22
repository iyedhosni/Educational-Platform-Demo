<?php
require_once '../config/config.php';
require_login('admin');

header('Content-Type: application/json');

// Handle get_chapters_by_subjects action
if (isset($_GET['action']) && $_GET['action'] === 'get_chapters_by_subjects' && isset($_GET['subject_ids'])) {
    try {
        $subject_ids = array_filter(array_map('intval', explode(',', $_GET['subject_ids'])));
        
        if (empty($subject_ids)) {
            echo json_encode(['success' => true, 'chapters_by_subject' => []]);
            exit;
        }
        
        $placeholders = implode(',', array_fill(0, count($subject_ids), '?'));
        
        // Get all subjects with their info
        $subjects = $db->fetchAll("
            SELECT DISTINCT s.id, s.name, s.level_id,
                   CASE WHEN ts.id IS NOT NULL THEN 1 ELSE 0 END as is_teacher_subject,
                   u.full_name as teacher_name
            FROM subjects s
            LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id
            LEFT JOIN users u ON ts.teacher_id = u.id
            WHERE s.id IN ($placeholders) AND s.is_active = 1
            ORDER BY is_teacher_subject, u.full_name, s.name
        ", $subject_ids);
        
        $chapters_by_subject = [];
        
        foreach ($subjects as $subj) {
            $subject_chapters = $db->fetchAll("
                SELECT c.*, 
                       (SELECT COUNT(*) FROM courses WHERE chapter_id = c.id AND is_active = 1) as lesson_count
                FROM chapters c
                WHERE c.subject_id = ? AND c.is_active = 1
                ORDER BY c.order_index, c.name
            ", [$subj['id']]);
            
            if (!empty($subject_chapters)) {
                $chapters_by_subject[] = [
                    'subject_id' => (int)$subj['id'],
                    'subject_name' => $subj['name'],
                    'is_teacher_subject' => (bool)$subj['is_teacher_subject'],
                    'teacher_name' => $subj['teacher_name'],
                    'chapters' => $subject_chapters
                ];
            }
        }
        
        echo json_encode([
            'success' => true,
            'chapters_by_subject' => $chapters_by_subject
        ]);
        exit;
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Failed to fetch chapters: ' . $e->getMessage()
        ]);
        exit;
    }
}

// Handle get moderator by ID
if (isset($_GET['type']) && $_GET['type'] === 'moderator' && isset($_GET['id'])) {
    try {
        $moderator_id = (int)$_GET['id'];
        $moderator = $db->fetchOne("SELECT * FROM users WHERE id = ? AND role = 'forum_moderator'", [$moderator_id]);
        
        if ($moderator) {
            // Remove password from response
            unset($moderator['password']);
            echo json_encode(['success' => true, 'moderator' => $moderator]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Moderator not found']);
        }
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Failed to fetch moderator: ' . $e->getMessage()]);
        exit;
    }
}

try {
    // Get all subjects with their level info
    $subjects = $db->fetchAll("SELECT s.*, l.name as level_name,
                              (SELECT COUNT(*) FROM chapters WHERE subject_id = s.id) as chapter_count,
                              (SELECT COUNT(*) FROM courses c JOIN chapters ch ON c.chapter_id = ch.id WHERE ch.subject_id = s.id) as lesson_count
                              FROM subjects s 
                              JOIN levels l ON s.level_id = l.id 
                              ORDER BY l.order_index, s.name");

    // Get all chapters with their subject info
    $chapters = $db->fetchAll("SELECT c.*, s.name as subject_name, s.color_code as subject_color,
                               (SELECT COUNT(*) FROM courses WHERE chapter_id = c.id) as lesson_count
                               FROM chapters c
                               JOIN subjects s ON c.subject_id = s.id
                               ORDER BY c.subject_id, c.order_index");

    // Get all lessons with their chapter and subject info
    $lessons = $db->fetchAll("SELECT l.*, c.name as chapter_name, c.subject_id, s.name as subject_name, u.full_name as created_by_name
                              FROM courses l
                              JOIN chapters c ON l.chapter_id = c.id
                              JOIN subjects s ON c.subject_id = s.id
                              LEFT JOIN users u ON l.created_by = u.id
                              ORDER BY c.subject_id, l.chapter_id, l.order_index");

    // Get all levels
    $levels = $db->fetchAll("SELECT * FROM levels ORDER BY order_index");

    // Debug: Log the data being returned
    error_log("Subjects data: " . print_r($subjects, true));
    error_log("Chapters data: " . print_r($chapters, true));
    error_log("Lessons data: " . print_r($lessons, true));
    
    echo json_encode([
        'subjects' => $subjects,
        'chapters' => $chapters,
        'lessons' => $lessons,
        'levels' => $levels
    ]);

} catch (Exception $e) {
    echo json_encode([
        'error' => 'Failed to fetch data: ' . $e->getMessage()
    ]);
}
?>
