<?php
require_once '../config/config.php';
require_login('student');

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = __('track_progress', 'Track Progress');

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all'; // all, not_started, in_progress, completed
$filter_subject = isset($_GET['subject']) ? (int)$_GET['subject'] : 0;
$filter_pack_id = isset($_GET['pack_id']) ? (int)$_GET['pack_id'] : 0;
$sort_by = $_GET['sort'] ?? 'last_accessed'; // last_accessed, title, progress, subject

// Validate filter_subject - must be from student's activated packs
if ($filter_subject > 0) {
    // We'll validate this after we get student_subject_ids
}

// Validate filter_pack_id - must be from student's activated packs
if ($filter_pack_id > 0) {
    // We'll validate this after we get packs_data
}

// Get student's activated packs
try {
    $activated_packs = $db->fetchAll("SELECT DISTINCT p.id, p.name 
                                     FROM packs p 
                                     JOIN pack_codes pc ON p.id = pc.pack_id 
                                     WHERE pc.used_by = ? AND pc.is_used = 1", [$user_id]);
    $pack_ids = array_column($activated_packs, 'id');
} catch (Exception $e) {
    $pack_ids = [];
}

// Get student's packs with their subjects and chapters - Using same approach as live_access_helper.php
$student_packs = [];
$student_subject_ids = [];
$student_chapter_ids = [];
$debug_info = [];

try {
    $packs_data = $db->fetchAll("
        SELECT DISTINCT p.*, pc.used_at as activated_at 
        FROM packs p 
        JOIN pack_codes pc ON p.id = pc.pack_id 
        WHERE pc.used_by = ? AND pc.is_used = 1
    ", [$user_id]);
    
    $debug_info['packs_found'] = count($packs_data);
    $debug_info['packs'] = [];
    
    foreach ($packs_data as $pack) {
        $pack_debug = [
            'pack_id' => $pack['id'],
            'pack_name' => $pack['name'],
            'subjects_included_raw' => $pack['subjects_included'],
            'chapters_included_raw' => $pack['chapters_included'] ?? null,
            'subjects_parsed' => [],
            'chapters_parsed' => []
        ];
        
        // Parse subjects_included
        if (!empty($pack['subjects_included'])) {
            $subjects = json_decode($pack['subjects_included'], true);
            $pack_debug['json_decode_success'] = json_last_error() === JSON_ERROR_NONE;
            $pack_debug['json_error'] = json_last_error_msg();
            
            if (is_array($subjects)) {
                foreach ($subjects as $subject_id) {
                    $subject_id_int = (int)$subject_id;
                    if ($subject_id_int > 0 && !in_array($subject_id_int, $student_subject_ids)) {
                        $student_packs[$subject_id_int] = true;
                        $student_subject_ids[] = $subject_id_int;
                        $pack_debug['subjects_parsed'][] = [
                            'original' => $subject_id,
                            'parsed' => $subject_id_int
                        ];
                    }
                }
            }
        }
        
        // Parse chapters_included (if specified, this takes precedence)
        if (!empty($pack['chapters_included'])) {
            $chapters = json_decode($pack['chapters_included'], true);
            if (is_array($chapters)) {
                foreach ($chapters as $chapter_id) {
                    $chapter_id_int = (int)$chapter_id;
                    if ($chapter_id_int > 0 && !in_array($chapter_id_int, $student_chapter_ids)) {
                        $student_chapter_ids[] = $chapter_id_int;
                        $pack_debug['chapters_parsed'][] = [
                            'original' => $chapter_id,
                            'parsed' => $chapter_id_int
                        ];
                    }
                }
            }
        }
        
        $debug_info['packs'][] = $pack_debug;
    }
    
    // Remove duplicates and ensure we have valid IDs
    $student_subject_ids = array_unique(array_filter($student_subject_ids, function($id) {
        return is_numeric($id) && $id > 0;
    }));
    $student_subject_ids = array_values($student_subject_ids);
    
    $student_chapter_ids = array_unique(array_filter($student_chapter_ids, function($id) {
        return is_numeric($id) && $id > 0;
    }));
    $student_chapter_ids = array_values($student_chapter_ids);
    
    // Filter by pack_id if specified
    if ($filter_pack_id > 0) {
        $filtered_pack = null;
        foreach ($packs_data as $pack) {
            if ($pack['id'] == $filter_pack_id) {
                $filtered_pack = $pack;
                break;
            }
        }
        
        if ($filtered_pack) {
            // Only use this pack's subjects and chapters
            $student_subject_ids = [];
            $student_chapter_ids = [];
            
            // Parse chapters_included (takes precedence)
            if (!empty($filtered_pack['chapters_included'])) {
                $chapters = json_decode($filtered_pack['chapters_included'], true);
                if (is_array($chapters)) {
                    foreach ($chapters as $chapter_id) {
                        $chapter_id_int = (int)$chapter_id;
                        if ($chapter_id_int > 0) {
                            $student_chapter_ids[] = $chapter_id_int;
                        }
                    }
                }
            }
            
            // Parse subjects_included
            if (!empty($filtered_pack['subjects_included'])) {
                $subjects = json_decode($filtered_pack['subjects_included'], true);
                if (is_array($subjects)) {
                    foreach ($subjects as $subject_id) {
                        $subject_id_int = (int)$subject_id;
                        if ($subject_id_int > 0) {
                            $student_subject_ids[] = $subject_id_int;
                        }
                    }
                }
            }
            
            $student_subject_ids = array_unique($student_subject_ids);
            $student_chapter_ids = array_unique($student_chapter_ids);
            $student_subject_ids = array_values($student_subject_ids);
            $student_chapter_ids = array_values($student_chapter_ids);
        } else {
            // Invalid pack_id - show no lessons
            $student_subject_ids = [];
            $student_chapter_ids = [];
        }
    }
    
    $debug_info['final_subject_ids'] = $student_subject_ids;
    $debug_info['final_chapter_ids'] = $student_chapter_ids;
    
    // Comprehensive debug logging
    error_log("=== PROGRESS PAGE DEBUG ===");
    error_log("Student ID: $user_id");
    error_log("Packs found: " . $debug_info['packs_found']);
    error_log("Final Subject IDs: " . implode(', ', $student_subject_ids));
    error_log("Final Chapter IDs: " . implode(', ', $student_chapter_ids));
    if (!empty($debug_info['packs'])) {
        foreach ($debug_info['packs'] as $p) {
            error_log("Pack: {$p['pack_name']} (ID: {$p['pack_id']})");
            error_log("  - Subjects: " . (isset($p['subjects_parsed']) ? implode(', ', array_column($p['subjects_parsed'], 'parsed')) : 'none'));
            error_log("  - Chapters: " . (isset($p['chapters_parsed']) ? implode(', ', array_column($p['chapters_parsed'], 'parsed')) : 'none'));
        }
    }
    error_log("Debug details: " . json_encode($debug_info, JSON_PRETTY_PRINT));
    error_log("========================");
    
} catch (Exception $e) {
    error_log("Error loading student packs: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    $student_packs = [];
    $student_subject_ids = [];
    $student_chapter_ids = [];
}

// Get lessons with progress data - ONLY from student's activated packs
$lessons_query = "
    SELECT 
        c.id as course_id,
        c.title,
        c.description,
        c.content_type,
        c.duration_minutes,
        c.order_index,
        ch.id as chapter_id,
        ch.name as chapter_name,
        ch.order_index as chapter_order,
        s.id as subject_id,
        s.name as subject_name,
        s.color_code as subject_color,
        l.name as level_name,
        COALESCE(sp.status, 'not_started') as status,
        COALESCE(sp.progress_percentage, 0) as progress_percentage,
        COALESCE(sp.time_spent_minutes, 0) as time_spent_minutes,
        sp.last_accessed_at,
        sp.completed_at
    FROM courses c
    JOIN chapters ch ON c.chapter_id = ch.id
    JOIN subjects s ON ch.subject_id = s.id
    JOIN levels l ON s.level_id = l.id
    LEFT JOIN student_progress sp ON sp.course_id = c.id AND sp.student_id = ?
    WHERE c.is_active = 1 AND ch.is_active = 1 AND s.is_active = 1
";

$params = [$user_id];

// Filter to only show lessons from student's activated packs
// Use the same logic as materials.php: 
// - If chapters_included exists, check per subject if it has chapters in the list
// - Subjects with chapters in chapters_included: only show those chapters
// - Subjects in subjects_included but NO chapters in chapters_included: show ALL chapters
if (!empty($student_subject_ids)) {
    $filter_ids = array_map('intval', $student_subject_ids);
    $filter_ids = array_unique($filter_ids);
    $filter_ids = array_values($filter_ids);
    
    if (!empty($student_chapter_ids)) {
        // chapters_included exists - need to check per subject
        // Get all chapters for each subject to determine access
        $accessible_chapter_ids = [];
        
        foreach ($filter_ids as $subj_id) {
            // Get all chapters for this subject
            try {
                $subject_chapters = $db->fetchAll("
                    SELECT id FROM chapters 
                    WHERE subject_id = ? AND is_active = 1
                ", [$subj_id]);
                
                $subject_chapter_ids = array_map('intval', array_column($subject_chapters, 'id'));
                
                // Check if this subject has any chapters in chapters_included
                $subject_has_chapters_in_list = false;
                foreach ($subject_chapter_ids as $sc_id) {
                    if (in_array($sc_id, $student_chapter_ids)) {
                        $subject_has_chapters_in_list = true;
                        break;
                    }
                }
                
                if ($subject_has_chapters_in_list) {
                    // Subject has chapters in chapters_included - only add those specific chapters
                    foreach ($subject_chapter_ids as $sc_id) {
                        if (in_array($sc_id, $student_chapter_ids) && !in_array($sc_id, $accessible_chapter_ids)) {
                            $accessible_chapter_ids[] = $sc_id;
                        }
                    }
                } else {
                    // Subject is in subjects_included but has NO chapters in chapters_included
                    // Grant access to ALL chapters of this subject
                    foreach ($subject_chapter_ids as $sc_id) {
                        if (!in_array($sc_id, $accessible_chapter_ids)) {
                            $accessible_chapter_ids[] = $sc_id;
                        }
                    }
                }
            } catch (Exception $e) {
                error_log("Error getting chapters for subject $subj_id: " . $e->getMessage());
            }
        }
        
        if (!empty($accessible_chapter_ids)) {
            $accessible_chapter_ids = array_unique($accessible_chapter_ids);
            $accessible_chapter_ids = array_values($accessible_chapter_ids);
            $placeholders = str_repeat('?,', count($accessible_chapter_ids) - 1) . '?';
            $lessons_query .= " AND ch.id IN ($placeholders)";
            $params = array_merge($params, $accessible_chapter_ids);
            error_log("Filtering lessons by accessible chapter IDs: " . implode(', ', $accessible_chapter_ids));
        } else {
            // No accessible chapters found
            $lessons_query .= " AND 1 = 0";
            error_log("No accessible chapters found for student ID: $user_id");
        }
    } else {
        // No chapters_included - show all chapters from subjects_included
        $placeholders = str_repeat('?,', count($filter_ids) - 1) . '?';
        $lessons_query .= " AND s.id IN ($placeholders)";
        $params = array_merge($params, $filter_ids);
        error_log("Filtering lessons by subject IDs: " . implode(', ', $filter_ids));
    }
} else {
    // If student has no activated packs, show no lessons
    $lessons_query .= " AND 1 = 0";
    error_log("No activated packs found for student ID: $user_id");
}

// Apply filters
if ($filter_subject > 0) {
    $lessons_query .= " AND s.id = ?";
    $params[] = $filter_subject;
}

if ($filter_status !== 'all') {
    $lessons_query .= " AND COALESCE(sp.status, 'not_started') = ?";
    $params[] = $filter_status;
}

// Apply sorting
switch ($sort_by) {
    case 'title':
        $lessons_query .= " ORDER BY c.title ASC";
        break;
    case 'progress':
        $lessons_query .= " ORDER BY sp.progress_percentage DESC, c.title ASC";
        break;
    case 'subject':
        $lessons_query .= " ORDER BY s.name ASC, ch.order_index ASC, c.order_index ASC";
        break;
    case 'last_accessed':
    default:
        $lessons_query .= " ORDER BY (sp.last_accessed_at IS NULL), sp.last_accessed_at DESC, c.title ASC";
        break;
}

try {
    // Debug: Log the query and params before execution
    error_log("=== LESSONS QUERY DEBUG ===");
    error_log("Query: " . $lessons_query);
    error_log("Params: " . print_r($params, true));
    
    $lessons = $db->fetchAll($lessons_query, $params);
    
    error_log("Lessons found: " . count($lessons));
    if (!empty($lessons)) {
        $lesson_subjects = array_unique(array_column($lessons, 'subject_id'));
        error_log("Subject IDs in lessons: " . implode(', ', $lesson_subjects));
        $lesson_subject_names = [];
        foreach ($lessons as $l) {
            if (!isset($lesson_subject_names[$l['subject_id']])) {
                $lesson_subject_names[$l['subject_id']] = $l['subject_name'];
            }
        }
        error_log("Subject names in lessons: " . implode(', ', $lesson_subject_names));
    }
    error_log("========================");
    
    // All lessons shown are from student's activated packs, so they all have access
    // Recalculate progress based on time_spent_minutes / duration_minutes to fix incorrect values
    foreach ($lessons as &$lesson) {
        $lesson['has_access'] = 1; // All displayed lessons are from activated packs
        
        // Recalculate progress percentage based on time spent and duration
        $duration_minutes = (int)($lesson['duration_minutes'] ?? 0);
        $time_spent_minutes = (int)($lesson['time_spent_minutes'] ?? 0);
        
        if ($duration_minutes > 0 && $time_spent_minutes > 0) {
            // Calculate progress: (time_spent / duration) * 100, capped at 100%
            $calculated_progress = ($time_spent_minutes / $duration_minutes) * 100;
            $calculated_progress = min(100, max(0, $calculated_progress));
            
            // If time spent >= duration, progress must be 100%
            if ($time_spent_minutes >= $duration_minutes) {
                $calculated_progress = 100;
            }
            
            // Use the higher of calculated or stored progress (in case calculated is lower due to old data)
            $lesson['progress_percentage'] = max($calculated_progress, (float)($lesson['progress_percentage'] ?? 0));
            $lesson['progress_percentage'] = min(100, $lesson['progress_percentage']);
            
            // Update status based on recalculated progress
            if ($lesson['progress_percentage'] >= 100 || ($duration_minutes > 0 && $time_spent_minutes >= $duration_minutes)) {
                $lesson['status'] = 'completed';
            } elseif ($lesson['progress_percentage'] > 0) {
                $lesson['status'] = 'in_progress';
            } else {
                $lesson['status'] = 'not_started';
            }
        } elseif ($duration_minutes <= 0 && $time_spent_minutes > 0) {
            // If no duration and time has been spent, automatically set to 100%
            $lesson['progress_percentage'] = 100;
            $lesson['status'] = 'completed';
        }
    }
    unset($lesson);
} catch (Exception $e) {
    error_log("Progress page error: " . $e->getMessage());
    error_log("SQL Query: " . $lessons_query);
    error_log("Params: " . print_r($params, true));
    error_log("Stack trace: " . $e->getTraceAsString());
    $lessons = [];
    $error_message = "Error loading progress data. Please try again later.";
}

// Validate filter_subject - must be from student's activated packs
if ($filter_subject > 0 && !in_array($filter_subject, $student_subject_ids)) {
    // Invalid subject filter - reset to 0
    $filter_subject = 0;
}

// Get all subjects for filter dropdown - ONLY from student's activated packs
// Filter out alternative teacher subjects without access
try {
    if (!empty($student_subject_ids)) {
        // Ensure all IDs are integers and unique (re-apply cleaning in case array was modified)
        $filter_subject_ids = array_map('intval', $student_subject_ids);
        $filter_subject_ids = array_unique($filter_subject_ids);
        $filter_subject_ids = array_filter($filter_subject_ids, function($id) {
            return $id > 0;
        });
        
        if (!empty($filter_subject_ids)) {
            $placeholders = str_repeat('?,', count($filter_subject_ids) - 1) . '?';
            
            // Get subjects and check if they're alternative teacher subjects
            $all_subjects = $db->fetchAll("
                SELECT DISTINCT s.id, s.name, s.color_code,
                       CASE WHEN ts.id IS NOT NULL THEN 1 ELSE 0 END as is_teacher_subject
                FROM subjects s
                LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id
                WHERE s.is_active = 1
                AND s.id IN ($placeholders)
                ORDER BY s.name
            ", array_values($filter_subject_ids));
            
            // Filter out alternative teacher subjects that are not in student_subject_ids (double-check)
            $subjects = [];
            foreach ($all_subjects as $subject) {
                $subject_id = (int)$subject['id'];
                $is_teacher_subject = (bool)$subject['is_teacher_subject'];
                
                // For alternative teacher subjects, ensure they're in the access list
                if ($is_teacher_subject && !in_array($subject_id, $student_subject_ids)) {
                    // Skip this teacher subject - student doesn't have access
                    continue;
                }
                
                // Include the subject (either it's not a teacher subject, or it's in the access list)
                $subjects[] = [
                    'id' => $subject_id,
                    'name' => $subject['name'],
                    'color_code' => $subject['color_code']
                ];
            }
            
            // Debug logging
            error_log("Subjects loaded for dropdown: " . count($subjects) . " subjects (after filtering teacher subjects)");
            if (!empty($subjects)) {
                error_log("Subject names: " . implode(', ', array_column($subjects, 'name')));
            }
        } else {
            $subjects = [];
        }
    } else {
        $subjects = [];
    }
} catch (Exception $e) {
    error_log("Error loading subjects: " . $e->getMessage());
    $subjects = [];
}

// Calculate overall statistics
$total_lessons = count($lessons);
$completed_lessons = count(array_filter($lessons, fn($l) => $l['status'] === 'completed'));
$in_progress_lessons = count(array_filter($lessons, fn($l) => $l['status'] === 'in_progress'));
$not_started_lessons = count(array_filter($lessons, fn($l) => $l['status'] === 'not_started'));
$total_time_spent = array_sum(array_column($lessons, 'time_spent_minutes'));

// Calculate overall progress as completed / total (simple percentage)
$overall_progress = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;

// Calculate progress by subject for charts
$progress_by_subject = [];
foreach ($lessons as $lesson) {
    $subject_id = (int)$lesson['subject_id'];
    $subject_name = $lesson['subject_name'] ?? __('unknown', 'Unknown');
    $subject_color = $lesson['subject_color'] ?? '#6366f1';
    
    if (!isset($progress_by_subject[$subject_id])) {
        $progress_by_subject[$subject_id] = [
            'name' => $subject_name,
            'color' => $subject_color,
            'lessons' => [],
            'total' => 0,
            'completed' => 0,
            'in_progress' => 0,
            'not_started' => 0,
            'total_progress' => 0
        ];
    }
    
    $progress_by_subject[$subject_id]['lessons'][] = $lesson;
    $progress_by_subject[$subject_id]['total']++;
    $progress_by_subject[$subject_id]['total_progress'] += (float)($lesson['progress_percentage'] ?? 0);
    
    if ($lesson['status'] === 'completed') {
        $progress_by_subject[$subject_id]['completed']++;
    } elseif ($lesson['status'] === 'in_progress') {
        $progress_by_subject[$subject_id]['in_progress']++;
    } else {
        $progress_by_subject[$subject_id]['not_started']++;
    }
}

// Calculate average progress per subject
foreach ($progress_by_subject as &$subject_data) {
    $subject_data['avg_progress'] = $subject_data['total'] > 0 
        ? round($subject_data['total_progress'] / $subject_data['total']) 
        : 0;
}
unset($subject_data);

// Get historical progress data (daily or weekly)
$progress_period = $_GET['period'] ?? 'daily'; // daily or weekly
$historical_progress = [];

// Ensure accessible_chapter_ids is defined
if (!isset($accessible_chapter_ids)) {
    $accessible_chapter_ids = [];
}

try {
    // Get all accessible course IDs for this student
    $accessible_course_ids = [];
    if (!empty($accessible_chapter_ids)) {
        $placeholders = str_repeat('?,', count($accessible_chapter_ids) - 1) . '?';
        $course_ids_query = "SELECT DISTINCT c.id FROM courses c JOIN chapters ch ON c.chapter_id = ch.id WHERE c.is_active = 1 AND ch.id IN ($placeholders)";
        $course_results = $db->fetchAll($course_ids_query, $accessible_chapter_ids);
        $accessible_course_ids = array_column($course_results, 'id');
    } elseif (!empty($student_subject_ids)) {
        $placeholders = str_repeat('?,', count($student_subject_ids) - 1) . '?';
        $course_ids_query = "SELECT DISTINCT c.id FROM courses c JOIN chapters ch ON c.chapter_id = ch.id JOIN subjects s ON ch.subject_id = s.id WHERE c.is_active = 1 AND s.id IN ($placeholders)";
        $course_results = $db->fetchAll($course_ids_query, $student_subject_ids);
        $accessible_course_ids = array_column($course_results, 'id');
    }
    
    if (!empty($accessible_course_ids)) {
        $course_placeholders = str_repeat('?,', count($accessible_course_ids) - 1) . '?';
        
        if ($progress_period === 'weekly') {
            // Group by week
            $history_query = "
                SELECT 
                    DATE(DATE_SUB(last_accessed_at, INTERVAL WEEKDAY(last_accessed_at) DAY)) as period_date,
                    AVG(progress_percentage) as avg_progress,
                    COUNT(*) as activity_count
                FROM student_progress
                WHERE student_id = ? 
                  AND course_id IN ($course_placeholders)
                  AND last_accessed_at IS NOT NULL
                  AND last_accessed_at >= DATE_SUB(NOW(), INTERVAL 8 WEEK)
                GROUP BY DATE(DATE_SUB(last_accessed_at, INTERVAL WEEKDAY(last_accessed_at) DAY))
                ORDER BY period_date ASC
            ";
        } else {
            // Group by day (default)
            $history_query = "
                SELECT 
                    DATE(last_accessed_at) as period_date,
                    AVG(progress_percentage) as avg_progress,
                    COUNT(*) as activity_count
                FROM student_progress
                WHERE student_id = ? 
                  AND course_id IN ($course_placeholders)
                  AND last_accessed_at IS NOT NULL
                  AND last_accessed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY DATE(last_accessed_at)
                ORDER BY period_date ASC
            ";
        }
        
        $history_params = array_merge([$user_id], $accessible_course_ids);
        $history_results = $db->fetchAll($history_query, $history_params);
        
        foreach ($history_results as $row) {
            $historical_progress[] = [
                'date' => $row['period_date'],
                'progress' => round((float)$row['avg_progress'], 1),
                'activity' => (int)$row['activity_count']
            ];
        }
    }
} catch (Exception $e) {
    error_log("Error loading historical progress: " . $e->getMessage());
    $historical_progress = [];
}

// Get revision session data for charts
$revision_data = [];
$revision_stats = [
    'total_sessions' => 0,
    'total_work_hours' => 0,
    'total_work_sessions' => 0,
    'total_breaks' => 0,
    'avg_daily_hours' => 0,
    'best_day' => null,
    'streak_days' => 0
];

try {
    // Get revision sessions from last 30 days
    $revision_sessions = $db->fetchAll(
        "SELECT 
            session_date,
            pomodoro_type,
            goal_hours,
            work_sessions_completed,
            breaks_completed,
            total_work_hours,
            goal_progress_percentage
         FROM revision_sessions
         WHERE student_id = ?
           AND session_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
         ORDER BY session_date DESC",
        [$user_id]
    );
    
    // Process revision data
    $daily_hours = [];
    $daily_sessions = [];
    $daily_breaks = [];
    
    foreach ($revision_sessions as $session) {
        $date = $session['session_date'];
        $hours = floatval($session['total_work_hours']);
        
        if (!isset($daily_hours[$date])) {
            $daily_hours[$date] = 0;
            $daily_sessions[$date] = 0;
            $daily_breaks[$date] = 0;
        }
        
        $daily_hours[$date] += $hours;
        $daily_sessions[$date] += intval($session['work_sessions_completed']);
        $daily_breaks[$date] += intval($session['breaks_completed']);
        
        $revision_stats['total_work_sessions'] += intval($session['work_sessions_completed']);
        $revision_stats['total_breaks'] += intval($session['breaks_completed']);
    }
    
    // Calculate totals
    $revision_stats['total_work_hours'] = array_sum($daily_hours);
    $revision_stats['total_sessions'] = count($revision_sessions);
    $revision_stats['avg_daily_hours'] = count($daily_hours) > 0 
        ? round($revision_stats['total_work_hours'] / count($daily_hours), 2) 
        : 0;
    
    // Find best day
    if (!empty($daily_hours)) {
        $best_date = array_search(max($daily_hours), $daily_hours);
        $revision_stats['best_day'] = [
            'date' => $best_date,
            'hours' => $daily_hours[$best_date]
        ];
    }
    
    // Calculate streak (consecutive days with revision)
    $sorted_dates = array_keys($daily_hours);
    rsort($sorted_dates);
    $streak = 0;
    $current_date = date('Y-m-d');
    foreach ($sorted_dates as $date) {
        if ($date === $current_date || $date === date('Y-m-d', strtotime($current_date . ' -' . $streak . ' days'))) {
            $streak++;
            $current_date = date('Y-m-d', strtotime($date . ' -1 day'));
        } else {
            break;
        }
    }
    $revision_stats['streak_days'] = $streak;
    
    // Format for charts
    ksort($daily_hours);
    foreach ($daily_hours as $date => $hours) {
        $revision_data[] = [
            'date' => $date,
            'hours' => round($hours, 2),
            'sessions' => $daily_sessions[$date] ?? 0,
            'breaks' => $daily_breaks[$date] ?? 0
        ];
    }
    
} catch (Exception $e) {
    error_log("Error loading revision data: " . $e->getMessage());
    $revision_data = [];
}

include 'includes/student_header.php';
?>

<style>
    /* RTL Support for Arabic */
    <?php if ($is_rtl): ?>
    .stats-grid,
    .filters-grid,
    .lesson-card,
    .info-item,
    .progress-item,
    .lesson-info,
    .lesson-meta,
    .lesson-actions {
        direction: rtl;
    }
    
    .lesson-card {
        grid-template-columns: auto 1fr;
    }
    
    .lesson-info,
    .lesson-meta,
    .lesson-actions {
        flex-direction: row-reverse;
    }
    <?php endif; ?>
    
    .progress-page {
        display: flex;
        flex-direction: column;
        gap: 2rem;
        padding-bottom: 0;
    }

    @media (max-width: 768px) {
        .progress-page {
            padding-bottom: 80px; /* Space for mobile bottom navigation (60px nav + 20px padding) */
        }
    }

    .progress-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--dark-blue) 100%);
        color: white;
        padding: 2rem;
        border-radius: var(--radius);
        margin-bottom: 1rem;
    }

    .progress-header h1 {
        margin: 0 0 0.5rem 0;
        font-size: 2rem;
        font-weight: 700;
    }

    .progress-header p {
        margin: 0;
        opacity: 0.9;
        font-size: 1rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
    }

    .stat-card {
        background: white;
        border-radius: var(--radius);
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
    }

    .stat-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1rem;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
    }

    .stat-icon.primary { background: var(--primary-blue); }
    .stat-icon.success { background: var(--accent-green); }
    .stat-icon.warning { background: var(--accent-orange); }
    .stat-icon.info { background: #6366f1; }

    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: #1f2937;
        margin: 0;
    }

    .stat-label {
        font-size: 0.9rem;
        color: #6b7280;
        margin: 0.25rem 0 0 0;
    }

    .overall-progress-card {
        background: white;
        border-radius: var(--radius);
        padding: 2rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
    }

    .overall-progress-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .overall-progress-header h2 {
        margin: 0;
        font-size: 1.25rem;
        color: #1f2937;
    }

    .overall-progress-bar {
        background: #e5e7eb;
        height: 12px;
        border-radius: 6px;
        overflow: hidden;
        margin-bottom: 0.5rem;
    }

    .overall-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--primary-blue), var(--accent-green));
        border-radius: 6px;
        transition: width 0.6s ease;
    }

    .overall-progress-text {
        text-align: right;
        font-size: 0.9rem;
        color: #6b7280;
    }

    .filters-section {
        background: white;
        border-radius: var(--radius);
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
    }

    .filters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .filter-group label {
        font-size: 0.9rem;
        font-weight: 600;
        color: #374151;
    }

    .filter-group select {
        padding: 0.75rem;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        font-size: 0.9rem;
        background: white;
        color: #1f2937;
        cursor: pointer;
        transition: border-color 0.2s ease;
    }

    .filter-group select:focus {
        outline: none;
        border-color: var(--primary-blue);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .materials-container {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    
    .material-card {
        background: white;
        border-radius: var(--radius);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    .material-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .material-header {
        padding: 1.5rem;
        background: linear-gradient(135deg, rgba(37, 99, 235, 0.1) 0%, rgba(37, 99, 235, 0.05) 100%);
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }
    
    .material-title-section {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex: 1;
    }
    
    .material-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
        flex-shrink: 0;
    }
    
    .material-title-info {
        flex: 1;
    }
    
    .material-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: #1f2937;
        margin: 0 0 0.25rem 0;
    }
    
    .material-subtitle {
        font-size: 0.875rem;
        color: #6b7280;
        margin: 0;
    }
    
    .material-stats {
        display: flex;
        gap: 1.5rem;
        align-items: center;
    }
    
    .material-stat {
        text-align: center;
    }
    
    .material-stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1f2937;
        line-height: 1.2;
    }
    
    .material-stat-label {
        font-size: 0.75rem;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 0.25rem;
    }
    
    .chapters-list {
        padding: 1rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .chapter-card {
        background: #f9fafb;
        border-radius: 10px;
        padding: 1.25rem;
        border: 1px solid #e5e7eb;
        transition: all 0.2s ease;
    }
    
    .chapter-card:hover {
        background: #f3f4f6;
        border-color: #d1d5db;
    }
    
    .chapter-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .chapter-title-section {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex: 1;
    }
    
    .chapter-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: rgba(37, 99, 235, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary-blue);
        font-size: 1rem;
        flex-shrink: 0;
    }
    
    .chapter-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #1f2937;
        margin: 0;
    }
    
    .chapter-progress-section {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 200px;
    }
    
    .chapter-progress-bar {
        flex: 1;
        height: 8px;
        background: #e5e7eb;
        border-radius: 4px;
        overflow: hidden;
        position: relative;
    }
    
    .chapter-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--primary-blue) 0%, #3b82f6 100%);
        border-radius: 4px;
        transition: width 0.3s ease;
    }
    
    .chapter-progress-text {
        font-size: 0.875rem;
        font-weight: 600;
        color: #1f2937;
        min-width: 60px;
        text-align: right;
    }
    
    .chapter-lessons-count {
        font-size: 0.875rem;
        color: #6b7280;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .lessons-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e5e7eb;
    }

    .lesson-card {
        background: white;
        border-radius: var(--radius);
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
        transition: all 0.3s ease;
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 1.5rem;
        align-items: start;
    }

    .lesson-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transform: translateY(-2px);
    }

    .lesson-info {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .lesson-header-row {
        display: flex;
        align-items: start;
        gap: 1rem;
    }

    .lesson-subject-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.4rem 0.75rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        color: white;
        margin-bottom: 0.5rem;
    }

    .lesson-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #1f2937;
        margin: 0;
    }

    .lesson-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        font-size: 0.9rem;
        color: #6b7280;
    }

    .lesson-meta-item {
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    .lesson-progress-section {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        min-width: 200px;
    }

    .progress-status {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.4rem 0.75rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        width: fit-content;
    }

    .progress-status.not_started {
        background: #f3f4f6;
        color: #6b7280;
    }

    .progress-status.in_progress {
        background: #dbeafe;
        color: #1e40af;
    }

    .progress-status.completed {
        background: #d1fae5;
        color: #065f46;
    }

    .lesson-progress-bar {
        background: #e5e7eb;
        height: 8px;
        border-radius: 4px;
        overflow: hidden;
    }

    .lesson-progress-fill {
        height: 100%;
        background: var(--primary-blue);
        border-radius: 4px;
        transition: width 0.6s ease;
    }

    .lesson-progress-text {
        font-size: 0.85rem;
        color: #6b7280;
    }

    .lesson-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 0.5rem;
    }

    .btn-continue {
        padding: 0.5rem 1rem;
        background: var(--primary-blue);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-continue:hover {
        background: var(--dark-blue);
        transform: translateY(-1px);
        color: white;
        text-decoration: none;
    }

    .btn-start {
        padding: 0.5rem 1rem;
        background: var(--accent-green);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-start:hover {
        background: #059669;
        transform: translateY(-1px);
        color: white;
        text-decoration: none;
    }

    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        background: white;
        border-radius: var(--radius);
        border: 1px dashed #dbeafe;
    }

    .empty-state i {
        font-size: 4rem;
        color: #cbd5f5;
        margin-bottom: 1rem;
    }

    .empty-state h3 {
        margin: 0 0 0.5rem 0;
        color: #1f2937;
        font-size: 1.5rem;
    }

    .empty-state p {
        margin: 0;
        color: #6b7280;
    }

    .chart-card canvas {
        width: 100% !important;
        height: auto !important;
    }

    #statusChart, #progressChart {
        position: relative;
        width: 100% !important;
        z-index: 1; /* Ensure charts are above background but below navigation */
    }

    @media (max-width: 768px) {
        .chart-card {
            z-index: 1; /* Ensure chart cards don't overlap with bottom nav (z-index: 1001) */
        }
    }

    @media (max-width: 768px) {
        .progress-page {
            padding-bottom: 80px; /* Space for mobile bottom navigation */
        }

        .progress-header {
            padding: 1.5rem;
        }

        .progress-header h1 {
            font-size: 1.5rem;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        .stat-card {
            padding: 1rem;
        }

        .stat-value {
            font-size: 1.5rem;
        }

        .filters-grid {
            grid-template-columns: 1fr;
        }
        
        /* Materials Container Mobile Styles */
        .materials-container {
            gap: 1rem;
        }
        
        .material-card {
            border-radius: 12px;
        }
        
        .material-header {
            flex-direction: column;
            align-items: flex-start;
            padding: 1.25rem;
            gap: 1rem;
        }
        
        .material-title-section {
            width: 100%;
        }
        
        .material-icon {
            width: 40px;
            height: 40px;
            font-size: 1.25rem;
        }
        
        .material-title {
            font-size: 1.1rem;
        }
        
        .material-subtitle {
            font-size: 0.8rem;
        }
        
        .material-stats {
            width: 100%;
            justify-content: space-around;
            gap: 0.5rem;
        }
        
        .material-stat-value {
            font-size: 1.25rem;
        }
        
        .material-stat-label {
            font-size: 0.7rem;
        }
        
        .chapters-list {
            padding: 0.75rem;
            gap: 0.75rem;
        }
        
        .chapter-card {
            padding: 1rem;
            border-radius: 8px;
        }
        
        .chapter-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }
        
        .chapter-title-section {
            width: 100%;
        }
        
        .chapter-icon {
            width: 32px;
            height: 32px;
            font-size: 0.9rem;
        }
        
        .chapter-title {
            font-size: 1rem;
        }
        
        .chapter-progress-section {
            width: 100%;
            flex-direction: column;
            gap: 0.5rem;
            min-width: auto;
        }
        
        .chapter-progress-bar {
            width: 100%;
        }
        
        .chapter-progress-text {
            text-align: left;
            min-width: auto;
            font-size: 0.8rem;
        }
        
        .chapter-lessons-count {
            font-size: 0.8rem;
            width: 100%;
            justify-content: flex-start;
        }
        
        .lessons-list {
            gap: 0.5rem;
            margin-top: 0.75rem;
            padding-top: 0.75rem;
            padding-bottom: 0; /* Bottom padding handled by .progress-page */
        }

        .lesson-card {
            grid-template-columns: 1fr;
            padding: 1rem;
        }

        .lesson-progress-section {
            min-width: 100%;
        }

        .charts-section {
            grid-template-columns: 1fr !important;
            gap: 1.25rem !important;
            margin-bottom: 1.5rem !important;
        }

        .chart-card {
            padding: 1.25rem !important;
            border-radius: 12px !important;
        }

        .chart-card h3 {
            font-size: 1.1rem !important;
            margin-bottom: 1rem !important;
        }

        .chart-card > div:first-child {
            flex-direction: column !important;
            align-items: flex-start !important;
            gap: 1rem !important;
        }

        .chart-card > div:first-child > div {
            width: 100%;
            display: flex;
            gap: 0.5rem;
        }

        .chart-card > div:first-child > div > a {
            flex: 1;
            text-align: center;
            padding: 0.6rem 0.75rem !important;
            font-size: 0.85rem !important;
        }

        canvas {
            max-height: 250px !important;
            width: 100% !important;
            height: auto !important;
        }

        #statusChart, #progressChart {
            max-height: 250px !important;
            height: 250px !important;
        }

        .overall-progress-card {
            padding: 1.5rem !important;
        }

        .overall-progress-header h2 {
            font-size: 1.1rem !important;
        }

        .overall-progress-text {
            font-size: 0.85rem !important;
        }
    }

    @media (max-width: 480px) {
        .progress-page {
            padding-bottom: 80px !important; /* Space for mobile bottom navigation */
        }

        .progress-header {
            padding: 1.25rem !important;
        }

        .progress-header h1 {
            font-size: 1.25rem !important;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 0.75rem !important;
        }
        
        /* Materials Container Small Mobile Styles */
        .materials-container {
            gap: 0.75rem !important;
        }
        
        .material-header {
            padding: 1rem !important;
        }
        
        .material-icon {
            width: 36px !important;
            height: 36px !important;
            font-size: 1.1rem !important;
        }
        
        .material-title {
            font-size: 1rem !important;
        }
        
        .material-subtitle {
            font-size: 0.75rem !important;
        }
        
        .material-stat-value {
            font-size: 1.1rem !important;
        }
        
        .material-stat-label {
            font-size: 0.65rem !important;
        }
        
        .chapters-list {
            padding: 0.5rem !important;
            gap: 0.5rem !important;
        }
        
        .chapter-card {
            padding: 0.875rem !important;
        }
        
        .chapter-icon {
            width: 28px !important;
            height: 28px !important;
            font-size: 0.85rem !important;
        }
        
        .chapter-title {
            font-size: 0.95rem !important;
        }
        
        .chapter-progress-text {
            font-size: 0.75rem !important;
        }
        
        .chapter-lessons-count {
            font-size: 0.75rem !important;
        }
        
        .lessons-list {
            gap: 0.5rem !important;
            margin-top: 0.5rem !important;
            padding-top: 0.5rem !important;
        }
        
        .lesson-card {
            padding: 0.875rem !important;
        }

        .stat-card {
            padding: 0.875rem !important;
        }

        .stat-icon {
            width: 40px !important;
            height: 40px !important;
            font-size: 1.25rem !important;
        }

        .stat-value {
            font-size: 1.25rem !important;
        }

        .stat-label {
            font-size: 0.8rem !important;
        }

        .charts-section {
            gap: 1rem !important;
            margin-bottom: 1.25rem !important;
        }

        .chart-card {
            padding: 1rem !important;
        }

        .chart-card h3 {
            font-size: 1rem !important;
            margin-bottom: 0.875rem !important;
        }

        canvas {
            max-height: 220px !important;
            width: 100% !important;
            height: auto !important;
        }

        #statusChart, #progressChart {
            max-height: 220px !important;
            height: 220px !important;
        }

        .overall-progress-card {
            padding: 1.25rem !important;
        }

        .filters-section {
            padding: 1.25rem !important;
        }

        .lesson-card {
            padding: 1rem !important;
        }
    }
</style>

<div class="progress-page">
    <!-- Overall Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-icon primary">
                    <i class="fas fa-book"></i>
                </div>
            </div>
            <p class="stat-value"><?php echo $total_lessons; ?></p>
            <p class="stat-label"><?php _e('total_lessons', 'Total Lessons'); ?></p>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
            <p class="stat-value"><?php echo $completed_lessons; ?></p>
            <p class="stat-label"><?php _e('completed', 'Completed'); ?></p>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <p class="stat-value"><?php echo $in_progress_lessons; ?></p>
            <p class="stat-label"><?php _e('in_progress', 'In Progress'); ?></p>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-icon info">
                    <i class="fas fa-hourglass-half"></i>
                </div>
            </div>
            <p class="stat-value"><?php echo number_format($total_time_spent / 60, 1) . __('hours_suffix', 'h'); ?></p>
            <p class="stat-label"><?php _e('time_spent', 'Time Spent'); ?></p>
        </div>
    </div>

    <!-- Overall Progress -->
    <div class="overall-progress-card">
        <div class="overall-progress-header">
            <h2><?php _e('overall_progress', 'Overall Progress'); ?></h2>
            <span class="overall-progress-text"><?php echo $overall_progress; ?>% <?php _e('complete', 'Complete'); ?></span>
        </div>
        <div class="overall-progress-bar">
            <div class="overall-progress-fill" style="width: <?php echo $overall_progress; ?>%"></div>
        </div>
    </div>

    <!-- Progress Charts -->
    <?php if (!empty($lessons)): ?>
    <div class="charts-section" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem;">
        <!-- Status Breakdown Chart -->
        <div class="chart-card" style="background: white; border-radius: var(--radius); padding: 2rem; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); border: 1px solid #e5e7eb;">
            <h3 style="margin: 0 0 1.5rem 0; font-size: 1.25rem; color: #1f2937;"><?php _e('lesson_status', 'Lesson Status'); ?></h3>
            <canvas id="statusChart" style="max-height: 300px;"></canvas>
        </div>

        <!-- Progress Over Time Chart -->
        <div class="chart-card" style="background: white; border-radius: var(--radius); padding: 2rem; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); border: 1px solid #e5e7eb;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="margin: 0; font-size: 1.25rem; color: #1f2937;"><?php _e('progress_over_time', 'Progress Over Time'); ?></h3>
                <div style="display: flex; gap: 0.5rem;">
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['period' => 'daily'])); ?>" 
                       style="padding: 0.5rem 1rem; border-radius: 6px; text-decoration: none; font-size: 0.9rem; font-weight: 600; transition: all 0.2s; <?php echo $progress_period === 'daily' ? 'background: var(--primary-blue); color: white;' : 'background: #f3f4f6; color: #6b7280;'; ?>">
                        <?php _e('daily', 'Daily'); ?>
                    </a>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['period' => 'weekly'])); ?>" 
                       style="padding: 0.5rem 1rem; border-radius: 6px; text-decoration: none; font-size: 0.9rem; font-weight: 600; transition: all 0.2s; <?php echo $progress_period === 'weekly' ? 'background: var(--primary-blue); color: white;' : 'background: #f3f4f6; color: #6b7280;'; ?>">
                        <?php _e('weekly', 'Weekly'); ?>
                    </a>
                </div>
            </div>
            <canvas id="progressChart" style="max-height: 300px;"></canvas>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Revision Session Charts -->
    <?php if (!empty($revision_data) || $revision_stats['total_sessions'] > 0): ?>
    <div>
        <h2 style="font-size: 1.5rem; font-weight: 700; color: #1f2937; margin-bottom: 1.5rem;">
            <i class="fas fa-redo"></i> <?php _e('revision_analytics', 'Revision Analytics'); ?>
        </h2>
        
        <!-- Revision Stats -->
        <div class="stats-grid" style="margin-bottom: 2rem;">
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon" style="background: #f59e0b;">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <p class="stat-value"><?php echo number_format($revision_stats['total_work_hours'], 1) . __('hours_suffix', 'h'); ?></p>
                <p class="stat-label"><?php _e('total_revision_time', 'Total Revision Time'); ?></p>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon" style="background: #10b981;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <p class="stat-value"><?php echo $revision_stats['total_work_sessions']; ?></p>
                <p class="stat-label"><?php _e('work_sessions', 'Work Sessions'); ?></p>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon" style="background: #3b82f6;">
                        <i class="fas fa-coffee"></i>
                    </div>
                </div>
                <p class="stat-value"><?php echo $revision_stats['total_breaks']; ?></p>
                <p class="stat-label"><?php _e('breaks_taken', 'Breaks Taken'); ?></p>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div class="stat-icon" style="background: #8b5cf6;">
                        <i class="fas fa-fire"></i>
                    </div>
                </div>
                <p class="stat-value"><?php echo $revision_stats['streak_days']; ?></p>
                <p class="stat-label"><?php _e('day_streak', 'Day Streak'); ?></p>
            </div>
        </div>
        
        <!-- Revision Charts -->
        <div class="charts-section" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem;">
            <!-- Daily Revision Hours Chart -->
            <div class="chart-card" style="background: white; border-radius: var(--radius); padding: 2rem; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); border: 1px solid #e5e7eb;">
                <h3 style="margin: 0 0 1.5rem 0; font-size: 1.25rem; color: #1f2937;">
                    <i class="fas fa-chart-bar"></i> <?php _e('daily_revision_hours', 'Daily Revision Hours'); ?>
                </h3>
                <canvas id="revisionHoursChart" style="max-height: 300px;"></canvas>
            </div>
            
            <!-- Sessions vs Breaks Chart -->
            <div class="chart-card" style="background: white; border-radius: var(--radius); padding: 2rem; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); border: 1px solid #e5e7eb;">
                <h3 style="margin: 0 0 1.5rem 0; font-size: 1.25rem; color: #1f2937;">
                    <i class="fas fa-balance-scale"></i> <?php _e('sessions_vs_breaks', 'Sessions vs Breaks'); ?>
                </h3>
                <canvas id="sessionsBreaksChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="filters-section">
        <form method="GET" action="progress.php" class="filters-grid">
            <div class="filter-group">
                <label for="status"><?php _e('status', 'Status'); ?></label>
                <select name="status" id="status" onchange="this.form.submit()">
                    <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>><?php _e('all_status', 'All Status'); ?></option>
                    <option value="not_started" <?php echo $filter_status === 'not_started' ? 'selected' : ''; ?>><?php _e('not_started', 'Not Started'); ?></option>
                    <option value="in_progress" <?php echo $filter_status === 'in_progress' ? 'selected' : ''; ?>><?php _e('in_progress', 'In Progress'); ?></option>
                    <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>><?php _e('completed', 'Completed'); ?></option>
                </select>
            </div>

            <div class="filter-group">
                <label for="subject"><?php _e('subject', 'Subject'); ?></label>
                <select name="subject" id="subject" onchange="this.form.submit()">
                    <option value="0" <?php echo $filter_subject === 0 ? 'selected' : ''; ?>><?php _e('all_subjects', 'All Subjects'); ?></option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?php echo $subject['id']; ?>" <?php echo $filter_subject === $subject['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subject['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="sort"><?php _e('sort_by', 'Sort By'); ?></label>
                <select name="sort" id="sort" onchange="this.form.submit()">
                    <option value="last_accessed" <?php echo $sort_by === 'last_accessed' ? 'selected' : ''; ?>><?php _e('last_accessed', 'Last Accessed'); ?></option>
                    <option value="title" <?php echo $sort_by === 'title' ? 'selected' : ''; ?>><?php _e('title', 'Title'); ?></option>
                    <option value="progress" <?php echo $sort_by === 'progress' ? 'selected' : ''; ?>><?php _e('progress', 'Progress'); ?></option>
                    <option value="subject" <?php echo $sort_by === 'subject' ? 'selected' : ''; ?>><?php _e('subject', 'Subject'); ?></option>
                </select>
            </div>
        </form>
    </div>

    <!-- Debug Info (add ?debug=1 to URL to see) -->
    <?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
        <div class="filters-section" style="background: #fef3c7; border-color: #f59e0b; margin-bottom: 1rem;">
            <h3 style="margin: 0 0 1rem 0; color: #92400e;">🐛 Debug Information</h3>
            <div style="font-family: monospace; font-size: 0.85rem; color: #78350f;">
                <p><strong>Student ID:</strong> <?php echo $user_id; ?></p>
                <p><strong>Activated Subject IDs:</strong> <?php echo !empty($student_subject_ids) ? implode(', ', $student_subject_ids) : 'None'; ?></p>
                <p><strong>Activated Chapter IDs:</strong> <?php echo !empty($student_chapter_ids) ? implode(', ', $student_chapter_ids) : 'None (filtering by subjects)'; ?></p>
                <p><strong>Total Lessons Found:</strong> <?php echo count($lessons); ?></p>
                <?php if (!empty($lessons)): ?>
                    <p><strong>Lessons Subject IDs:</strong> <?php echo implode(', ', array_unique(array_column($lessons, 'subject_id'))); ?></p>
                    <p><strong>Lessons Subject Names:</strong> <?php 
                        $names = [];
                        foreach ($lessons as $l) {
                            if (!isset($names[$l['subject_id']])) {
                                $names[$l['subject_id']] = $l['subject_name'];
                            }
                        }
                        echo implode(', ', $names);
                    ?></p>
                <?php endif; ?>
                <?php if (isset($debug_info)): ?>
                    <details style="margin-top: 1rem;">
                        <summary style="cursor: pointer; font-weight: bold; color: #92400e;">Full Debug Details (Click to expand)</summary>
                        <pre style="background: white; padding: 1rem; border-radius: 4px; margin-top: 0.5rem; overflow: auto; max-height: 400px; border: 1px solid #d1d5db;"><?php echo htmlspecialchars(json_encode($debug_info, JSON_PRETTY_PRINT)); ?></pre>
                    </details>
                <?php endif; ?>
                <p style="margin-top: 1rem; font-size: 0.75rem; color: #92400e;"><em>Check server error logs for more detailed information.</em></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Lessons List -->
    <?php if (isset($error_message)): ?>
        <div class="empty-state" style="background: #fef2f2; border-color: #fecaca;">
            <i class="fas fa-exclamation-triangle" style="color: #dc2626;"></i>
            <h3>Error Loading Progress</h3>
            <p><?php echo htmlspecialchars($error_message); ?></p>
        </div>
    <?php elseif (empty($student_subject_ids)): ?>
        <div class="empty-state">
            <i class="fas fa-key" style="color: var(--accent-orange);"></i>
            <h3><?php _e('no_packs_activated', 'No Learning Packs Activated'); ?></h3>
            <p><?php _e('activate_pack_to_track', 'You need to activate a learning pack to start tracking your progress. Activate a pack to see your lessons here.'); ?></p>
            <a href="activate-pack.php" class="btn btn-primary" style="margin-top: 1rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-key"></i> <?php _e('activate_learning_pack', 'Activate Learning Pack'); ?>
            </a>
        </div>
    <?php elseif (empty($lessons)): ?>
        <div class="empty-state">
            <i class="fas fa-book-open"></i>
            <h3><?php _e('no_lessons_found', 'No Lessons Found'); ?></h3>
            <p><?php _e('no_lessons_match_filters', 'No lessons match your current filters. Try adjusting your search criteria or'); ?> <a href="progress.php" style="color: var(--primary-color); text-decoration: underline;"><?php _e('clear_all_filters', 'clear all filters'); ?></a>.</p>
            <?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
                <p style="margin-top: 1rem; font-size: 0.9rem; color: #6b7280;">
                    <strong>Debug:</strong> Check the debug information above for query details. 
                    Subject IDs: <?php echo !empty($student_subject_ids) ? implode(', ', $student_subject_ids) : 'None'; ?>, 
                    Chapter IDs: <?php echo !empty($student_chapter_ids) ? implode(', ', $student_chapter_ids) : 'None'; ?>
                </p>
            <?php endif; ?>
        </div>
    <?php else: 
        // Group lessons by subject and then by chapter
        $materials = [];
        foreach ($lessons as $lesson) {
            $subject_id = (int)$lesson['subject_id'];
            $chapter_id = (int)$lesson['chapter_id'];
            
            if (!isset($materials[$subject_id])) {
                $materials[$subject_id] = [
                    'id' => $subject_id,
                    'name' => $lesson['subject_name'],
                    'color' => $lesson['subject_color'] ?? '#6366f1',
                    'chapters' => [],
                    'total_lessons' => 0,
                    'completed_lessons' => 0,
                    'total_progress' => 0
                ];
            }
            
            if (!isset($materials[$subject_id]['chapters'][$chapter_id])) {
                $materials[$subject_id]['chapters'][$chapter_id] = [
                    'id' => $chapter_id,
                    'name' => $lesson['chapter_name'],
                    'order' => (int)$lesson['chapter_order'],
                    'lessons' => [],
                    'total_lessons' => 0,
                    'completed_lessons' => 0,
                    'total_progress' => 0
                ];
            }
            
            $materials[$subject_id]['chapters'][$chapter_id]['lessons'][] = $lesson;
            $materials[$subject_id]['chapters'][$chapter_id]['total_lessons']++;
            $materials[$subject_id]['total_lessons']++;
            
            $lesson_progress = (float)$lesson['progress_percentage'];
            $materials[$subject_id]['chapters'][$chapter_id]['total_progress'] += $lesson_progress;
            $materials[$subject_id]['total_progress'] += $lesson_progress;
            
            if ($lesson['status'] === 'completed') {
                $materials[$subject_id]['chapters'][$chapter_id]['completed_lessons']++;
                $materials[$subject_id]['completed_lessons']++;
            }
        }
        
        // Calculate chapter progress percentages
        foreach ($materials as &$material) {
            foreach ($material['chapters'] as &$chapter) {
                $chapter['progress_percentage'] = $chapter['total_lessons'] > 0 
                    ? round($chapter['total_progress'] / $chapter['total_lessons'], 1) 
                    : 0;
            }
            unset($chapter);
            $material['progress_percentage'] = $material['total_lessons'] > 0 
                ? round($material['total_progress'] / $material['total_lessons'], 1) 
                : 0;
        }
        unset($material);
    ?>
        <div class="materials-container">
            <?php foreach ($materials as $material): 
                // Sort chapters by order
                uasort($material['chapters'], function($a, $b) {
                    return $a['order'] <=> $b['order'];
                });
            ?>
                <div class="material-card">
                    <div class="material-header">
                        <div class="material-title-section">
                            <div class="material-icon" style="background: <?php echo htmlspecialchars($material['color']); ?>;">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="material-title-info">
                                <h2 class="material-title"><?php echo htmlspecialchars($material['name']); ?></h2>
                                <p class="material-subtitle"><?php echo count($material['chapters']); ?> <?php _e('chapters', 'Chapters'); ?> • <?php echo $material['total_lessons']; ?> <?php _e('lessons', 'Lessons'); ?></p>
                            </div>
                        </div>
                        <div class="material-stats">
                            <div class="material-stat">
                                <div class="material-stat-value"><?php echo $material['progress_percentage']; ?>%</div>
                                <div class="material-stat-label"><?php _e('progress', 'Progress'); ?></div>
                            </div>
                            <div class="material-stat">
                                <div class="material-stat-value"><?php echo $material['completed_lessons']; ?>/<?php echo $material['total_lessons']; ?></div>
                                <div class="material-stat-label"><?php _e('completed', 'Completed'); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="chapters-list">
                        <?php foreach ($material['chapters'] as $chapter): 
                            $chapter_progress = $chapter['progress_percentage'];
                        ?>
                            <div class="chapter-card">
                                <div class="chapter-header">
                                    <div class="chapter-title-section">
                                        <div class="chapter-icon">
                                            <i class="fas fa-layer-group"></i>
                                        </div>
                                        <h3 class="chapter-title"><?php echo htmlspecialchars($chapter['name']); ?></h3>
                                    </div>
                                    <div class="chapter-progress-section">
                                        <div class="chapter-progress-bar">
                                            <div class="chapter-progress-fill" style="width: <?php echo $chapter_progress; ?>%"></div>
                                        </div>
                                        <div class="chapter-progress-text"><?php echo $chapter_progress; ?>%</div>
                                        <div class="chapter-lessons-count">
                                            <i class="fas fa-graduation-cap"></i>
                                            <?php echo $chapter['total_lessons']; ?> <?php _e('lessons', 'Lessons'); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="lessons-list">
                                    <?php foreach ($chapter['lessons'] as $lesson): 
                                        $lesson_url = "subject-lessons.php?subject={$lesson['subject_id']}&chapter={$lesson['chapter_id']}";
                                        $status_class = $lesson['status'];
                                        $progress = (float)$lesson['progress_percentage'];
                                    ?>
                                        <div class="lesson-card">
                    <div class="lesson-info">
                        <div class="lesson-subject-badge" style="background: <?php echo htmlspecialchars($lesson['subject_color'] ?? '#6366f1'); ?>">
                            <i class="fas fa-book"></i>
                            <?php echo htmlspecialchars($lesson['subject_name']); ?>
                        </div>
                        <h3 class="lesson-title"><?php echo htmlspecialchars($lesson['title']); ?></h3>
                        <div class="lesson-meta">
                            <span class="lesson-meta-item">
                                <i class="fas fa-layer-group"></i>
                                <?php echo htmlspecialchars($lesson['chapter_name']); ?>
                            </span>
                            <span class="lesson-meta-item">
                                <i class="fas <?php 
                                    echo $lesson['content_type'] === 'video' ? 'fa-video' : 
                                        ($lesson['content_type'] === 'pdf' ? 'fa-file-pdf' : 'fa-file-alt'); 
                                ?>"></i>
                                <?php
                                $content_type_key = 'lesson';
                                if ($lesson['content_type'] === 'video') {
                                    $content_type_key = 'video_lesson';
                                } elseif ($lesson['content_type'] === 'pdf') {
                                    $content_type_key = 'pdf_document';
                                }
                                echo __($content_type_key, ucfirst($lesson['content_type']));
                                ?>
                            </span>
                            <?php if ($lesson['duration_minutes'] > 0): ?>
                                <span class="lesson-meta-item">
                                    <i class="far fa-clock"></i>
                                    <?php 
                                    $hours = floor($lesson['duration_minutes'] / 60);
                                    $mins = $lesson['duration_minutes'] % 60;
                                    $duration_label = $hours > 0
                                        ? sprintf(__('hours_minutes_format', '%1$dh %2$dm'), $hours, $mins)
                                        : sprintf(__('minutes_only_format', '%1$dm'), $mins);
                                    echo $duration_label;
                                    ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($lesson['time_spent_minutes'] > 0): ?>
                                <span class="lesson-meta-item">
                                    <i class="fas fa-hourglass-half"></i>
                                    <?php 
                                    $spent_hours = floor($lesson['time_spent_minutes'] / 60);
                                    $spent_mins = $lesson['time_spent_minutes'] % 60;
                                    $time_spent = $spent_hours > 0
                                        ? sprintf(__('hours_minutes_format', '%1$dh %2$dm'), $spent_hours, $spent_mins)
                                        : sprintf(__('minutes_only_format', '%1$dm'), $spent_mins);
                                    echo str_replace('{time}', $time_spent, __('time_spent_meta', '{time} spent'));
                                    ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($lesson['last_accessed_at']): ?>
                                <span class="lesson-meta-item">
                                    <i class="far fa-calendar"></i>
                                    <?php _e('last_accessed', 'Last accessed'); ?>: <?php echo date('M d, Y', strtotime($lesson['last_accessed_at'])); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="lesson-progress-section">
                        <span class="progress-status <?php echo $status_class; ?>">
                            <i class="fas <?php 
                                echo $status_class === 'completed' ? 'fa-check-circle' : 
                                    ($status_class === 'in_progress' ? 'fa-clock' : 'fa-circle'); 
                            ?>"></i>
                            <?php echo __('status_' . $status_class, ucfirst(str_replace('_', ' ', $status_class))); ?>
                        </span>

                        <?php if ($status_class !== 'not_started'): ?>
                            <div class="lesson-progress-bar">
                                <div class="lesson-progress-fill" style="width: <?php echo $progress; ?>%"></div>
                            </div>
                            <div class="lesson-progress-text"><?php echo number_format($progress, 1); ?>% <?php _e('complete', 'Complete'); ?></div>
                        <?php endif; ?>

                        <div class="lesson-actions">
                            <?php if ($status_class === 'not_started'): ?>
                                <a href="<?php echo $lesson_url; ?>" class="btn-start">
                                    <i class="fas fa-play"></i> <?php _e('start', 'Start'); ?>
                                </a>
                            <?php else: ?>
                                <a href="<?php echo $lesson_url; ?>" class="btn-continue">
                                    <i class="fas fa-arrow-<?php echo $is_rtl ? 'left' : 'right'; ?>"></i> <?php _e('continue', 'Continue'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
<?php if (!empty($lessons)): ?>
// Status Breakdown Chart (Doughnut)
const statusCtx = document.getElementById('statusChart');
if (statusCtx) {
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: [
                <?php echo json_encode(__('completed', 'Completed')); ?>,
                <?php echo json_encode(__('in_progress', 'In Progress')); ?>,
                <?php echo json_encode(__('not_started', 'Not Started')); ?>
            ],
            datasets: [{
                data: [
                    <?php echo $completed_lessons; ?>,
                    <?php echo $in_progress_lessons; ?>,
                    <?php echo $not_started_lessons; ?>
                ],
                backgroundColor: [
                    '#10b981', // Green for completed
                    '#3b82f6', // Blue for in progress
                    '#9ca3af'  // Gray for not started
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            aspectRatio: window.innerWidth <= 768 ? 1.2 : 1.5,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: window.innerWidth <= 480 ? 10 : 15,
                        font: {
                            size: window.innerWidth <= 480 ? 10 : 12
                        },
                        boxWidth: window.innerWidth <= 480 ? 12 : 15
                    }
                },
                tooltip: {
                    padding: window.innerWidth <= 480 ? 8 : 12,
                    titleFont: {
                        size: window.innerWidth <= 480 ? 11 : 13
                    },
                    bodyFont: {
                        size: window.innerWidth <= 480 ? 10 : 12
                    },
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = <?php echo $total_lessons; ?>;
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

// Progress Over Time Chart (Line)
const progressCtx = document.getElementById('progressChart');
if (progressCtx) {
    const progressData = <?php echo json_encode($historical_progress); ?>;
    const periodType = '<?php echo $progress_period; ?>';
    const progressLabelText = <?php echo json_encode(__('average_progress', 'Average Progress (%)')); ?>;
    const progressTooltipLabel = <?php echo json_encode(__('progress', 'Progress')); ?>;
    const lessonsActiveLabel = <?php echo json_encode(__('lessons_active', 'Lessons Active')); ?>;
    const progressEmptyMessage = <?php echo json_encode(__('progress_chart_empty', 'No progress data available yet. Start learning to see your progress over time!')); ?>;
    
    if (progressData.length > 0) {
        const labels = progressData.map(d => {
            const date = new Date(d.date);
            if (periodType === 'weekly') {
                // Show week range
                const weekStart = new Date(date);
                const weekEnd = new Date(date);
                weekEnd.setDate(weekEnd.getDate() + 6);
                return `${weekStart.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })} - ${weekEnd.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}`;
            } else {
                // Show day
                return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }
        });
        
        const progressValues = progressData.map(d => d.progress);
        const activityValues = progressData.map(d => d.activity);
        
        new Chart(progressCtx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: progressLabelText,
                    data: progressValues,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#3b82f6',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                aspectRatio: window.innerWidth <= 768 ? 1.3 : 1.8,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            font: {
                                size: window.innerWidth <= 480 ? 10 : 12
                            },
                            padding: window.innerWidth <= 480 ? 10 : 15,
                            boxWidth: window.innerWidth <= 480 ? 12 : 15
                        }
                    },
                    tooltip: {
                        padding: window.innerWidth <= 480 ? 8 : 12,
                        titleFont: {
                            size: window.innerWidth <= 480 ? 11 : 13
                        },
                        bodyFont: {
                            size: window.innerWidth <= 480 ? 10 : 12
                        },
                        callbacks: {
                            label: function(context) {
                                const index = context.dataIndex;
                                const dataPoint = progressData[index];
                                return [
                                    `${progressTooltipLabel}: ${context.parsed.y}%`,
                                    `${lessonsActiveLabel}: ${dataPoint.activity}`
                                ];
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            },
                            font: {
                                size: window.innerWidth <= 480 ? 9 : 11
                            },
                            padding: window.innerWidth <= 480 ? 5 : 8
                        },
                        grid: {
                            color: '#f3f4f6'
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: window.innerWidth <= 480 ? 8 : 10
                            },
                            maxRotation: window.innerWidth <= 480 ? 60 : 45,
                            minRotation: window.innerWidth <= 480 ? 60 : 45,
                            padding: window.innerWidth <= 480 ? 5 : 8
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    } else {
        // Show empty state
        progressCtx.parentElement.innerHTML = `
            <div style="text-align: center; padding: 3rem 2rem; color: #6b7280;">
                <i class="fas fa-chart-line" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                <p style="margin: 0; font-size: 1rem;">${progressEmptyMessage}</p>
            </div>
        `;
    }
}

// Handle window resize for responsive charts
let resizeTimer;
window.addEventListener('resize', function() {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function() {
        // Charts will automatically resize due to responsive: true option
        // But we can force a resize if needed
        if (typeof Chart !== 'undefined') {
            Chart.helpers.each(Chart.instances, function(instance) {
                instance.resize();
            });
        }
    }, 250);
});
</script>
<?php endif; ?>

<?php if (!empty($revision_data) || $revision_stats['total_sessions'] > 0): ?>
<script>
// Daily Revision Hours Chart (Bar Chart)
const revisionHoursCtx = document.getElementById('revisionHoursChart');
if (revisionHoursCtx) {
    const revisionData = <?php echo json_encode($revision_data); ?>;
    const hoursLabelText = <?php echo json_encode(__('hours_label', 'Hours')); ?>;
    const hoursTooltipPrefix = <?php echo json_encode(__('hours_tooltip_prefix', 'Hours')); ?>;
    const hoursSuffix = <?php echo json_encode(__('hours_suffix', 'h')); ?>;
    
    if (revisionData.length > 0) {
        const labels = revisionData.map(d => {
            const date = new Date(d.date);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        });
        const hours = revisionData.map(d => d.hours);
        
        new Chart(revisionHoursCtx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: hoursLabelText,
                    data: hours,
                    backgroundColor: 'rgba(251, 191, 36, 0.6)',
                    borderColor: '#f59e0b',
                    borderWidth: 2,
                    borderRadius: 6,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                aspectRatio: window.innerWidth <= 768 ? 1.3 : 1.8,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `${hoursTooltipPrefix}: ${context.parsed.y.toFixed(2)}${hoursSuffix}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value + hoursSuffix;
                            }
                        },
                        grid: {
                            color: '#f3f4f6'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            maxRotation: window.innerWidth <= 768 ? 60 : 45,
                            minRotation: window.innerWidth <= 768 ? 60 : 45
                        }
                    }
                }
            }
        });
    }
}

// Sessions vs Breaks Chart (Doughnut)
const sessionsBreaksCtx = document.getElementById('sessionsBreaksChart');
if (sessionsBreaksCtx) {
    const totalSessions = <?php echo $revision_stats['total_work_sessions']; ?>;
    const totalBreaks = <?php echo $revision_stats['total_breaks']; ?>;
    
    if (totalSessions > 0 || totalBreaks > 0) {
        new Chart(sessionsBreaksCtx, {
            type: 'doughnut',
            data: {
                labels: [
                    <?php echo json_encode(__('work_sessions', 'Work Sessions')); ?>,
                    <?php echo json_encode(__('breaks', 'Breaks')); ?>
                ],
                datasets: [{
                    data: [totalSessions, totalBreaks],
                    backgroundColor: [
                        '#10b981', // Green for work sessions
                        '#3b82f6'  // Blue for breaks
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                aspectRatio: window.innerWidth <= 768 ? 1.2 : 1.5,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: window.innerWidth <= 480 ? 10 : 15,
                            font: {
                                size: window.innerWidth <= 480 ? 10 : 12
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = totalSessions + totalBreaks;
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }
}
</script>
<?php endif; ?>

<?php include 'includes/student_footer.php'; ?>

