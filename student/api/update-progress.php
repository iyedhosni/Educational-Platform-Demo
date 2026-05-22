<?php
/**
 * API endpoint to update student progress for a lesson
 */
require_once '../../config/config.php';
require_login('student');

header('Content-Type: application/json');

// Check session validity for students (single device restriction)
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student') {
    $user_id = $_SESSION['user_id'] ?? null;
    $session_id = session_id();
    
    if ($user_id && $session_id) {
        // Check if session is still valid
        if (!is_session_valid($user_id, $session_id)) {
            // Session was invalidated, return logout response
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Session expired. Please log in again.',
                'logout' => true,
                'logout_reason' => 'You have been logged out because you logged in from another device'
            ]);
            exit;
        }
        
        // Update session activity
        update_session_activity($user_id, $session_id);
    }
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$course_id = isset($input['course_id']) ? (int)$input['course_id'] : 0;
$progress_percentage = isset($input['progress_percentage']) ? (float)$input['progress_percentage'] : 0;
$time_spent_minutes = isset($input['time_spent_minutes']) ? (int)$input['time_spent_minutes'] : 0;

if ($course_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid course ID']);
    exit;
}

// Validate progress percentage
if ($progress_percentage < 0) $progress_percentage = 0;
if ($progress_percentage > 100) $progress_percentage = 100;

// Get pack_id for this course
try {
    // Get course chapter info and duration
    $course_info = $db->fetchOne("
        SELECT c.id, c.chapter_id, c.duration_minutes, ch.subject_id 
        FROM courses c 
        JOIN chapters ch ON c.chapter_id = ch.id 
        WHERE c.id = ?
    ", [$course_id]);
    
    if (!$course_info) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Course not found']);
        exit;
    }
    
    $course_duration_minutes = (int)($course_info['duration_minutes'] ?? 0);
    
    $subject_id = (int)$course_info['subject_id'];
    $chapter_id = (int)$course_info['chapter_id'];
    
    // Get student's activated packs with both subjects and chapters
    $packs = $db->fetchAll("
        SELECT p.id, p.subjects_included, p.chapters_included 
        FROM packs p 
        JOIN pack_codes pc ON p.id = pc.pack_id 
        WHERE pc.used_by = ? AND pc.is_used = 1
    ", [$user_id]);
    
    $pack = null;
    foreach ($packs as $p) {
        $has_access = false;
        
        // First check chapters_included (takes precedence)
        if (!empty($p['chapters_included'])) {
            $chapters = json_decode($p['chapters_included'], true);
            if (is_array($chapters)) {
                foreach ($chapters as $ch_id) {
                    if ((int)$ch_id === $chapter_id) {
                        $has_access = true;
                        break;
                    }
                }
            }
        }
        
        // If not found in chapters_included, check subjects_included
        if (!$has_access && !empty($p['subjects_included'])) {
            $subjects = json_decode($p['subjects_included'], true);
            if (is_array($subjects)) {
                foreach ($subjects as $sid) {
                    if ((int)$sid === $subject_id) {
                        // Check if chapters_included exists - if it does, subject access alone isn't enough
                        if (empty($p['chapters_included'])) {
                            // No chapters_included specified, so subject access grants access to all chapters
                            $has_access = true;
                        } else {
                            // chapters_included exists, so we need to check if this subject has any chapters in the list
                            $chapters = json_decode($p['chapters_included'], true);
                            if (is_array($chapters)) {
                                // Get all chapters for this subject
                                $subject_chapters = $db->fetchAll("
                                    SELECT id FROM chapters 
                                    WHERE subject_id = ? AND is_active = 1
                                ", [$subject_id]);
                                
                                $subject_has_chapters_in_list = false;
                                foreach ($subject_chapters as $sc) {
                                    if (in_array((int)$sc['id'], array_map('intval', $chapters))) {
                                        $subject_has_chapters_in_list = true;
                                        break;
                                    }
                                }
                                
                                if ($subject_has_chapters_in_list) {
                                    // Subject has chapters in chapters_included, but this specific chapter isn't
                                    $has_access = false;
                                } else {
                                    // Subject is in subjects_included but has NO chapters in chapters_included
                                    // Grant access to ALL chapters of this subject
                                    $has_access = true;
                                }
                            }
                        }
                        break;
                    }
                }
            }
        }
        
        if ($has_access) {
            $pack = $p;
            break;
        }
    }
    
    if (!$pack) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No access to this course']);
        exit;
    }
    
    $pack_id = $pack['id'];
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

// Check if progress record exists
try {
    $existing = $db->fetchOne("
        SELECT id, progress_percentage, time_spent_minutes 
        FROM student_progress 
        WHERE student_id = ? AND course_id = ?
    ", [$user_id, $course_id]);
    
    $latest_time_spent = $time_spent_minutes;

    if ($existing) {
        // Update existing record
        $new_time_spent = $existing['time_spent_minutes'] + $time_spent_minutes;
        
        // Calculate progress based on time spent and lesson duration
        if ($course_duration_minutes > 0) {
            // Progress = (time_spent / duration) * 100, capped at 100%
            $calculated_progress = ($new_time_spent / $course_duration_minutes) * 100;
            $calculated_progress = min(100, max(0, $calculated_progress));
            
            // Use the maximum of calculated progress, existing progress, or passed progress
            $new_progress = max($calculated_progress, (float)$existing['progress_percentage'], $progress_percentage);
            
            // Ensure it's capped at 100%
            $new_progress = min(100, $new_progress);
        } else {
            // If no duration and time has been spent, automatically set to 100%
            if ($new_time_spent > 0) {
                $new_progress = 100;
            } else {
                // If no duration and no time spent, use the passed progress or existing progress (whichever is higher)
                $new_progress = max($progress_percentage, (float)$existing['progress_percentage']);
            }
        }
        
        // Determine status based on progress and time spent
        if ($new_progress >= 100 || ($course_duration_minutes > 0 && $new_time_spent >= $course_duration_minutes) || ($course_duration_minutes <= 0 && $new_time_spent > 0)) {
            $status = 'completed';
            $new_progress = 100; // Ensure it's exactly 100%
        } elseif ($new_progress > 0) {
            $status = 'in_progress';
        } else {
            $status = 'not_started';
        }
        
        $db->query("
            UPDATE student_progress 
            SET status = ?,
                progress_percentage = ?,
                time_spent_minutes = ?,
                last_accessed_at = NOW(),
                completed_at = CASE WHEN ? = 'completed' AND completed_at IS NULL THEN NOW() ELSE completed_at END,
                updated_at = NOW()
            WHERE id = ?
        ", [$status, $new_progress, $new_time_spent, $status, $existing['id']]);
        $latest_progress = $new_progress;
        $latest_time_spent = $new_time_spent;
    } else {
        // Insert new record
        // Calculate progress based on time spent and lesson duration
        $calculated_progress = $progress_percentage;
        if ($course_duration_minutes > 0 && $time_spent_minutes > 0) {
            $calculated_progress = ($time_spent_minutes / $course_duration_minutes) * 100;
            $calculated_progress = min(100, max(0, $calculated_progress));
        } elseif ($course_duration_minutes <= 0 && $time_spent_minutes > 0) {
            // If no duration and time has been spent, automatically set to 100%
            $calculated_progress = 100;
        }
        
        // Use the higher of calculated or passed progress
        $new_progress = max($calculated_progress, $progress_percentage);
        $new_progress = min(100, $new_progress);
        
        // Determine status based on progress and time spent
        if ($new_progress >= 100 || ($course_duration_minutes > 0 && $time_spent_minutes >= $course_duration_minutes) || ($course_duration_minutes <= 0 && $time_spent_minutes > 0)) {
            $status = 'completed';
            $new_progress = 100;
        } elseif ($new_progress > 0) {
            $status = 'in_progress';
        } else {
            $status = 'not_started';
        }
        
        $db->query("
            INSERT INTO student_progress 
            (student_id, course_id, pack_id, status, progress_percentage, time_spent_minutes, last_accessed_at, completed_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)
        ", [
            $user_id, 
            $course_id, 
            $pack_id, 
            $status, 
            $new_progress, 
            $time_spent_minutes,
            $status === 'completed' ? date('Y-m-d H:i:s') : null
        ]);
        $latest_progress = $new_progress;
        $latest_time_spent = $time_spent_minutes;
    }
    
    echo json_encode([
        'success' => true,
        'status' => $status,
        'progress_percentage' => $latest_progress,
        'time_spent_minutes' => $latest_time_spent
    ]);
} catch (Exception $e) {
    error_log("Progress update error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update progress']);
}
?>

