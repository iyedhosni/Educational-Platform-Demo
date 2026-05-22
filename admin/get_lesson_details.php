<?php
require_once '../config/config.php';
require_login('admin');

$lesson_id = (int)($_GET['lesson_id'] ?? 0);

if ($lesson_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid lesson ID']);
    exit;
}

try {
    // Get lesson details with proper field mapping
    $lesson = $db->fetchOne("
        SELECT 
            id,
            title,
            description,
            content_type,
            content_structure,
            content_url,
            duration_minutes,
            order_index,
            is_preview,
            is_active,
            chapter_id
        FROM courses 
        WHERE id = ?
    ", [$lesson_id]);
    
    if (!$lesson) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Lesson not found']);
        exit;
    }
    
    // Return JSON
    header('Content-Type: application/json');
    echo json_encode($lesson);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to load lesson details: ' . $e->getMessage()]);
}
?>
