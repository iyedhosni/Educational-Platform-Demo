<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/user_management_functions.php';

$teacher_id = (int)($_GET['id'] ?? 0);

if ($teacher_id <= 0) {
    echo json_encode(['error' => 'Invalid teacher ID']);
    exit;
}

try {
    // Get teacher's current assignments
    $assignments = get_teacher_subjects($teacher_id);
    
    echo json_encode([
        'success' => true,
        'assignments' => $assignments
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load teacher assignments: ' . $e->getMessage()
    ]);
    error_log("Failed to load teacher assignments: " . $e->getMessage());
}
?>
