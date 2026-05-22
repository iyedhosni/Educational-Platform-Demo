<?php
require_once '../../config/config.php';
require_login('student');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Handle both regular JSON and sendBeacon Blob requests
    $raw_input = file_get_contents('php://input');
    $content_type = $_SERVER['CONTENT_TYPE'] ?? '';
    
    // If it's a Blob (from sendBeacon), decode it
    if (strpos($content_type, 'application/json') === false && !empty($raw_input)) {
        // Try to decode as JSON anyway (sendBeacon sends as Blob but content is JSON)
        $input = json_decode($raw_input, true);
    } else {
        $input = json_decode($raw_input, true);
    }
    
    if (!$input || !is_array($input)) {
        throw new Exception('Invalid JSON input');
    }
    
    $pomodoro_type = $input['pomodoroType'] ?? '25/5';
    $goal_hours = floatval($input['goalHours'] ?? 0);
    $work_sessions = intval($input['workSessions'] ?? 0);
    $breaks = intval($input['breaks'] ?? 0);
    $total_work_seconds = intval($input['totalWorkSeconds'] ?? 0);
    $total_work_hours = $total_work_seconds / 3600;
    $goal_progress = $goal_hours > 0 ? min(100, ($total_work_hours / $goal_hours) * 100) : 0;
    
    // Get today's date
    $session_date = date('Y-m-d');
    
    // Check if session already exists for today
    $existing = $db->fetchOne(
        "SELECT id, work_sessions_completed, breaks_completed, total_work_seconds 
         FROM revision_sessions 
         WHERE student_id = ? AND session_date = ?",
        [$user_id, $session_date]
    );
    
    if ($existing) {
        // Update existing session
        $new_work_sessions = $existing['work_sessions_completed'] + $work_sessions;
        $new_breaks = $existing['breaks_completed'] + $breaks;
        $new_total_seconds = $existing['total_work_seconds'] + $total_work_seconds;
        $new_total_hours = $new_total_seconds / 3600;
        $new_progress = $goal_hours > 0 ? min(100, ($new_total_hours / $goal_hours) * 100) : 0;
        
        $db->query(
            "UPDATE revision_sessions 
             SET pomodoro_type = ?,
                 goal_hours = ?,
                 work_sessions_completed = ?,
                 breaks_completed = ?,
                 total_work_seconds = ?,
                 total_work_hours = ?,
                 goal_progress_percentage = ?,
                 session_ended_at = NOW(),
                 updated_at = NOW()
             WHERE id = ?",
            [
                $pomodoro_type,
                $goal_hours,
                $new_work_sessions,
                $new_breaks,
                $new_total_seconds,
                $new_total_hours,
                $new_progress,
                $existing['id']
            ]
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'Revision session updated',
            'session_id' => $existing['id']
        ]);
    } else {
        // Create new session
        $result = $db->query(
            "INSERT INTO revision_sessions 
             (student_id, session_date, pomodoro_type, goal_hours, 
              work_sessions_completed, breaks_completed, total_work_seconds, 
              total_work_hours, goal_progress_percentage, session_ended_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
            [
                $user_id,
                $session_date,
                $pomodoro_type,
                $goal_hours,
                $work_sessions,
                $breaks,
                $total_work_seconds,
                $total_work_hours,
                $goal_progress
            ]
        );
        
        $session_id = $db->getConnection()->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'Revision session saved',
            'session_id' => $session_id
        ]);
    }
} catch (Exception $e) {
    error_log("Error saving revision session: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to save revision session'
    ]);
}

