<?php
require_once '../config/config.php';
require_login('student');

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = __('dashboard', 'Dashboard');
$additional_css = [];

// Get student's activated packs (with expiry fields)
try {
    $activated_packs = $db->fetchAll("SELECT DISTINCT p.*, pc.used_at as activated_at, pc.expires_at 
                                     FROM packs p 
                                     JOIN pack_codes pc ON p.id = pc.pack_id 
                                     WHERE pc.used_by = ? AND pc.is_used = 1", [$user_id]);
} catch (Exception $e) {
    $activated_packs = [];
}

// Get student's educational level
try {
    $student_info = $db->fetchOne("SELECT educational_level_id FROM users WHERE id = ?", [$user_id]);
    $educational_level_id = $student_info['educational_level_id'] ?? null;
} catch (Exception $e) {
    $educational_level_id = null;
}

// Get student's progress with course durations (only from accessible packs, same as progress page)
try {
    // Get accessible subject and chapter IDs (same logic as progress page)
    $accessible_subject_ids = [];
    $accessible_chapter_ids = [];
    
    // Parse pack data (already fetched above with all pack fields including subjects_included and chapters_included)
    foreach ($activated_packs as $pack) {
        // Parse chapters_included (takes precedence)
        if (!empty($pack['chapters_included'])) {
            $chapters = json_decode($pack['chapters_included'], true);
            if (is_array($chapters)) {
                foreach ($chapters as $chapter_id) {
                    $chapter_id_int = (int)$chapter_id;
                    if ($chapter_id_int > 0 && !in_array($chapter_id_int, $accessible_chapter_ids)) {
                        $accessible_chapter_ids[] = $chapter_id_int;
                    }
                }
            }
        }
        
        // Parse subjects_included
        if (!empty($pack['subjects_included'])) {
            $subjects = json_decode($pack['subjects_included'], true);
            if (is_array($subjects)) {
                foreach ($subjects as $subject_id) {
                    $subject_id_int = (int)$subject_id;
                    if ($subject_id_int > 0 && !in_array($subject_id_int, $accessible_subject_ids)) {
                        $accessible_subject_ids[] = $subject_id_int;
                    }
                }
            }
        }
    }
    
    $accessible_subject_ids = array_unique(array_filter($accessible_subject_ids, fn($id) => $id > 0));
    $accessible_chapter_ids = array_unique(array_filter($accessible_chapter_ids, fn($id) => $id > 0));
    
    // Build query with pack filtering (same as progress page - use LEFT JOIN to include all accessible lessons)
    $progress_query = "
        SELECT 
            COALESCE(sp.status, 'not_started') as status,
            COALESCE(sp.progress_percentage, 0) as progress_percentage,
            COALESCE(sp.time_spent_minutes, 0) as time_spent_minutes,
            c.duration_minutes
        FROM courses c
        JOIN chapters ch ON c.chapter_id = ch.id
        JOIN subjects s ON ch.subject_id = s.id
        LEFT JOIN student_progress sp ON sp.course_id = c.id AND sp.student_id = ?
        WHERE c.is_active = 1 
          AND ch.is_active = 1 
          AND s.is_active = 1
    ";
    
    $progress_params = [$user_id];
    
    // Apply pack filtering
    if (!empty($accessible_subject_ids)) {
        if (!empty($accessible_chapter_ids)) {
            // If chapters_included exists, need to check per subject
            $accessible_chapter_ids_final = [];
            
            foreach ($accessible_subject_ids as $subj_id) {
                $subject_chapters = $db->fetchAll("
                    SELECT id FROM chapters 
                    WHERE subject_id = ? AND is_active = 1
                ", [$subj_id]);
                
                $subject_chapter_ids = array_map('intval', array_column($subject_chapters, 'id'));
                
                $subject_has_chapters_in_list = false;
                foreach ($subject_chapter_ids as $sc_id) {
                    if (in_array($sc_id, $accessible_chapter_ids)) {
                        $subject_has_chapters_in_list = true;
                        break;
                    }
                }
                
                if ($subject_has_chapters_in_list) {
                    // Subject has chapters in chapters_included - only add those specific chapters
                    foreach ($subject_chapter_ids as $sc_id) {
                        if (in_array($sc_id, $accessible_chapter_ids) && !in_array($sc_id, $accessible_chapter_ids_final)) {
                            $accessible_chapter_ids_final[] = $sc_id;
                        }
                    }
                } else {
                    // Subject is in subjects_included but has NO chapters in chapters_included
                    // Grant access to ALL chapters of this subject
                    foreach ($subject_chapter_ids as $sc_id) {
                        if (!in_array($sc_id, $accessible_chapter_ids_final)) {
                            $accessible_chapter_ids_final[] = $sc_id;
                        }
                    }
                }
            }
            
            if (!empty($accessible_chapter_ids_final)) {
                $accessible_chapter_ids_final = array_unique($accessible_chapter_ids_final);
                $placeholders = str_repeat('?,', count($accessible_chapter_ids_final) - 1) . '?';
                $progress_query .= " AND ch.id IN ($placeholders)";
                $progress_params = array_merge($progress_params, $accessible_chapter_ids_final);
            } else {
                $progress_query .= " AND 1 = 0"; // No accessible chapters
            }
        } else {
            // No chapters_included - show all chapters from subjects_included
            $placeholders = str_repeat('?,', count($accessible_subject_ids) - 1) . '?';
            $progress_query .= " AND s.id IN ($placeholders)";
            $progress_params = array_merge($progress_params, $accessible_subject_ids);
        }
    } else {
        // No activated packs - show no lessons
        $progress_query .= " AND 1 = 0";
    }
    
    $progress_records = $db->fetchAll($progress_query, $progress_params);
    
    $total_courses = count($progress_records);
    $completed_courses = 0;
    $in_progress_courses = 0;
    $total_time_spent = 0;
    
    // Recalculate status for each record based on time_spent and duration
    foreach ($progress_records as $record) {
        $duration_minutes = (int)($record['duration_minutes'] ?? 0);
        $time_spent_minutes = (int)($record['time_spent_minutes'] ?? 0);
        $total_time_spent += $time_spent_minutes;
        
        // Determine actual status
        $actual_status = 'not_started';
        if ($duration_minutes > 0 && $time_spent_minutes > 0) {
            $calculated_progress = ($time_spent_minutes / $duration_minutes) * 100;
            $calculated_progress = min(100, max(0, $calculated_progress));
            
            if ($time_spent_minutes >= $duration_minutes || $calculated_progress >= 100) {
                $actual_status = 'completed';
            } elseif ($calculated_progress > 0) {
                $actual_status = 'in_progress';
            }
        } elseif ($duration_minutes <= 0 && $time_spent_minutes > 0) {
            // If no duration and time has been spent, automatically set to completed
            $actual_status = 'completed';
        } elseif ((float)($record['progress_percentage'] ?? 0) >= 100) {
            $actual_status = 'completed';
        } elseif ((float)($record['progress_percentage'] ?? 0) > 0) {
            $actual_status = 'in_progress';
        }
        
        if ($actual_status === 'completed') {
            $completed_courses++;
        } elseif ($actual_status === 'in_progress') {
            $in_progress_courses++;
        }
    }
    
    // Calculate overall progress as completed / total (simple percentage)
    $overall_completion_rate = $total_courses > 0 ? round(($completed_courses / $total_courses) * 100) : 0;
    
    $progress_stats = [
        'total_courses' => $total_courses,
        'completed_courses' => $completed_courses,
        'in_progress_courses' => $in_progress_courses,
        'total_time_spent' => $total_time_spent,
        'overall_completion_rate' => $overall_completion_rate
    ];
} catch (Exception $e) {
    $progress_stats = [
        'total_courses' => 0,
        'completed_courses' => 0,
        'in_progress_courses' => 0,
        'total_time_spent' => 0
    ];
}

// Get upcoming live sessions for student's packs
try {
    $upcoming_lives = [];
    if (!empty($activated_packs)) {
        // Get level IDs from activated packs that have live sessions enabled
        $level_ids = array_unique(array_column(array_filter($activated_packs, fn($p) => $p['enable_live_session']), 'level_id'));
        
        if (!empty($level_ids)) {
            $placeholders = str_repeat('?,', count($level_ids) - 1) . '?';
            $upcoming_lives = $db->fetchAll("SELECT l.*, lv.name as level_name, s.name as subject_name 
                                            FROM lives l 
                                            JOIN levels lv ON l.level_id = lv.id 
                                            LEFT JOIN subjects s ON l.subject_id = s.id 
                                            WHERE l.level_id IN ($placeholders) AND l.scheduled_at > NOW() 
                                            ORDER BY l.scheduled_at ASC LIMIT 5", $level_ids);
        }
    }
} catch (Exception $e) {
    $upcoming_lives = [];
}

// Get recent lessons
try {
    $recent_lessons = $db->fetchAll("SELECT sp.*, c.id as course_id, c.title, c.content_type, c.duration_minutes, ch.name as chapter_name, s.id as subject_id, s.name as subject_name
                                    FROM student_progress sp
                                    JOIN courses c ON sp.course_id = c.id
                                    JOIN chapters ch ON c.chapter_id = ch.id
                                    JOIN subjects s ON ch.subject_id = s.id
                                    WHERE sp.student_id = ? AND sp.last_accessed_at IS NOT NULL
                                    ORDER BY sp.last_accessed_at DESC LIMIT 10", [$user_id]);
    
    // Recalculate progress and status for each lesson based on time_spent and duration
    foreach ($recent_lessons as &$lesson) {
        $duration_minutes = (int)($lesson['duration_minutes'] ?? 0);
        $time_spent_minutes = (int)($lesson['time_spent_minutes'] ?? 0);
        
        // Recalculate progress percentage
        if ($duration_minutes > 0 && $time_spent_minutes > 0) {
            $calculated_progress = ($time_spent_minutes / $duration_minutes) * 100;
            $calculated_progress = min(100, max(0, $calculated_progress));
            
            if ($time_spent_minutes >= $duration_minutes) {
                $calculated_progress = 100;
            }
            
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
    $recent_lessons = [];
}

// Lessons to work on next
try {
    $up_next_lessons = $db->fetchAll("SELECT sp.*, c.id as course_id, c.title, c.content_type, c.duration_minutes, ch.name as chapter_name, s.id as subject_id, s.name as subject_name
                                      FROM student_progress sp
                                      JOIN courses c ON sp.course_id = c.id
                                      JOIN chapters ch ON c.chapter_id = ch.id
                                      JOIN subjects s ON ch.subject_id = s.id
                                      WHERE sp.student_id = ? 
                                        AND sp.status IN ('in_progress', 'not_started')
                                      ORDER BY 
                                        CASE WHEN sp.status = 'in_progress' THEN 0 ELSE 1 END,
                                        COALESCE(sp.last_accessed_at, sp.created_at) ASC
                                      LIMIT 8", [$user_id]);
    
    // Recalculate progress and status for each lesson based on time_spent and duration
    $filtered_next_lessons = [];
    foreach ($up_next_lessons as &$lesson) {
        $duration_minutes = (int)($lesson['duration_minutes'] ?? 0);
        $time_spent_minutes = (int)($lesson['time_spent_minutes'] ?? 0);
        
        // Recalculate progress percentage
        if ($duration_minutes > 0 && $time_spent_minutes > 0) {
            $calculated_progress = ($time_spent_minutes / $duration_minutes) * 100;
            $calculated_progress = min(100, max(0, $calculated_progress));
            
            if ($time_spent_minutes >= $duration_minutes) {
                $calculated_progress = 100;
            }
            
            $lesson['progress_percentage'] = max($calculated_progress, (float)($lesson['progress_percentage'] ?? 0));
            $lesson['progress_percentage'] = min(100, $lesson['progress_percentage']);
            
            // Update status based on recalculated progress
            if ($lesson['progress_percentage'] >= 100 || ($duration_minutes > 0 && $time_spent_minutes >= $duration_minutes)) {
                $lesson['status'] = 'completed';
                // Skip completed lessons from "next up" list
                continue;
            } elseif ($lesson['progress_percentage'] > 0) {
                $lesson['status'] = 'in_progress';
            } else {
                $lesson['status'] = 'not_started';
            }
        } elseif ($duration_minutes <= 0 && $time_spent_minutes > 0) {
            // If no duration and time has been spent, automatically set to 100%
            $lesson['progress_percentage'] = 100;
            $lesson['status'] = 'completed';
            // Skip completed lessons from "next up" list
            continue;
        }
        
        // Only include lessons that are still in_progress or not_started after recalculation
        if (in_array($lesson['status'], ['in_progress', 'not_started'])) {
            $filtered_next_lessons[] = $lesson;
        }
    }
    unset($lesson);
    $up_next_lessons = $filtered_next_lessons;
} catch (Exception $e) {
    $up_next_lessons = [];
}

// Revision stats
try {
    $revision_stats = $db->fetchOne("SELECT 
                                        COUNT(*) as total_sessions,
                                        COALESCE(SUM(total_work_hours), 0) as total_hours,
                                        MAX(COALESCE(session_ended_at, updated_at)) as last_session_at,
                                        COUNT(DISTINCT CASE WHEN session_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN session_date END) as days_last_7
                                     FROM revision_sessions
                                     WHERE student_id = ?", [$user_id]);
} catch (Exception $e) {
    $revision_stats = [
        'total_sessions' => 0,
        'total_hours' => 0,
        'last_session_at' => null,
        'days_last_7' => 0
    ];
}

// Recent revision sessions
try {
    $recent_revisions = $db->fetchAll("SELECT 
                                        session_date,
                                        pomodoro_type,
                                        work_sessions_completed,
                                        total_work_hours,
                                        COALESCE(session_ended_at, updated_at) as activity_timestamp
                                       FROM revision_sessions
                                       WHERE student_id = ?
                                       ORDER BY COALESCE(session_ended_at, updated_at) DESC
                                       LIMIT 5", [$user_id]);
} catch (Exception $e) {
    $recent_revisions = [];
}

// Get student's accessible subjects and chapters (similar to materials.php)
$student_subject_ids = [];
$student_chapter_ids = [];

try {
    // Parse subjects_included and chapters_included from packs
    foreach ($activated_packs as $pack) {
        // Parse chapters_included (takes precedence)
        if (!empty($pack['chapters_included'])) {
            $chapters = json_decode($pack['chapters_included'], true);
            if (is_array($chapters)) {
                foreach ($chapters as $chapter_id) {
                    $chapter_id_int = (int)$chapter_id;
                    if ($chapter_id_int > 0 && !in_array($chapter_id_int, $student_chapter_ids)) {
                        $student_chapter_ids[] = $chapter_id_int;
                    }
                }
            }
        }
        
        // Parse subjects_included
        if (!empty($pack['subjects_included'])) {
            $subjects = json_decode($pack['subjects_included'], true);
            if (is_array($subjects)) {
                foreach ($subjects as $subject_id) {
                    $subject_id_int = (int)$subject_id;
                    if ($subject_id_int > 0 && !in_array($subject_id_int, $student_subject_ids)) {
                        $student_subject_ids[] = $subject_id_int;
                    }
                }
            }
        }
    }
    
    // Remove duplicates
    $student_subject_ids = array_unique($student_subject_ids);
    $student_chapter_ids = array_unique($student_chapter_ids);
    
    // If student has access to chapters, also grant access to the subjects those chapters belong to
    if (!empty($student_chapter_ids)) {
        $placeholders = implode(',', array_fill(0, count($student_chapter_ids), '?'));
        $chapter_subjects = $db->fetchAll("
            SELECT DISTINCT c.subject_id
            FROM chapters c
            WHERE c.id IN ($placeholders) AND c.is_active = 1
        ", $student_chapter_ids);
        
        foreach ($chapter_subjects as $cs) {
            $subject_id = (int)$cs['subject_id'];
            if ($subject_id > 0 && !in_array($subject_id, $student_subject_ids)) {
                $student_subject_ids[] = $subject_id;
            }
        }
        $student_subject_ids = array_unique($student_subject_ids);
    }
} catch (Exception $e) {
    error_log("Error loading student pack access in dashboard: " . $e->getMessage());
}

// Spotlight materials for student's level (only accessible subjects)
try {
    if ($educational_level_id) {
        // Get all subjects for the level
        $all_subjects = $db->fetchAll("SELECT 
                                        s.id,
                                        s.name,
                                        s.color_code,
                                        CASE WHEN ts.id IS NOT NULL THEN 1 ELSE 0 END as is_teacher_subject
                                      FROM subjects s
                                      LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id
                                      WHERE s.level_id = ? AND s.is_active = 1
                                      ORDER BY s.created_at DESC", [$educational_level_id]);
        
        $materials_spotlight = [];
        
        foreach ($all_subjects as $subject) {
            $subject_id = (int)$subject['id'];
            $is_teacher_subject = (bool)$subject['is_teacher_subject'];
            
            // For alternative teacher subjects, check if student has access
            if ($is_teacher_subject) {
                if (!in_array($subject_id, $student_subject_ids)) {
                    // Student doesn't have access - skip this subject
                    continue;
                }
            }
            
            // Count only accessible chapters
            $accessible_chapters_count = 0;
            $total_lessons_count = 0;
            
            try {
                // Get all chapters for this subject
                $all_chapters = $db->fetchAll("
                    SELECT c.id, c.name
                    FROM chapters c 
                    WHERE c.subject_id = ? AND c.is_active = 1 
                    ORDER BY c.order_index, c.name
                ", [$subject_id]);
                
                // Determine which chapters are accessible
                $subject_in_pack = in_array($subject_id, $student_subject_ids);
                
                foreach ($all_chapters as $chapter) {
                    $has_access = false;
                    
                    if ($subject_in_pack) {
                        if (!empty($student_chapter_ids)) {
                            // Check if this specific chapter is in the accessible chapters list
                            $has_access = in_array((int)$chapter['id'], $student_chapter_ids);
                        } else {
                            // Subject is in pack but no specific chapters listed - all chapters accessible
                            $has_access = true;
                        }
                    }
                    
                    if ($has_access) {
                        $accessible_chapters_count++;
                        
                        // Count lessons in this accessible chapter
                        $chapter_lessons = $db->fetchOne("
                            SELECT COUNT(*) as count 
                            FROM courses 
                            WHERE chapter_id = ? AND is_active = 1
                        ", [$chapter['id']]);
                        $total_lessons_count += (int)($chapter_lessons['count'] ?? 0);
                    }
                }
            } catch (Exception $e) {
                error_log("Error counting chapters for subject {$subject_id} in dashboard: " . $e->getMessage());
            }
            
            // Only include subjects with at least one accessible chapter
            if ($accessible_chapters_count > 0) {
                $materials_spotlight[] = [
                    'id' => $subject_id,
                    'name' => $subject['name'],
                    'color_code' => $subject['color_code'],
                    'chapters_count' => $accessible_chapters_count,
                    'lessons_count' => $total_lessons_count
                ];
            }
        }
        
        // Limit to 4 most recent
        $materials_spotlight = array_slice($materials_spotlight, 0, 4);
        
    } else {
        $materials_spotlight = [];
    }
} catch (Exception $e) {
    $materials_spotlight = [];
    error_log("Error loading materials spotlight in dashboard: " . $e->getMessage());
}

// Check if password matches pack code and user hasn't dismissed the warning
// Only show warning if user has activated at least one pack
$show_password_warning = false;
if (isset($_SESSION['password_matches_pack_code']) && $_SESSION['password_matches_pack_code']) {
    // Only show warning if user has activated at least one pack
    if (!empty($activated_packs) && count($activated_packs) > 0) {
        try {
            // Check if dismiss_password_warning column exists
            $columns = $db->fetchAll("SHOW COLUMNS FROM users LIKE 'dismiss_password_warning'");
            if (empty($columns)) {
                // Column doesn't exist, create it
                try {
                    $db->query("ALTER TABLE users ADD COLUMN dismiss_password_warning TINYINT(1) DEFAULT 0 AFTER updated_at");
                } catch (Exception $e) {
                    error_log("Error adding dismiss_password_warning column: " . $e->getMessage());
                }
            }
            
            // Check if user has dismissed the warning
            $user_prefs = $db->fetchOne("SELECT dismiss_password_warning FROM users WHERE id = ?", [$user_id]);
            if ($user_prefs && empty($user_prefs['dismiss_password_warning'])) {
                $show_password_warning = true;
            }
        } catch (Exception $e) {
            error_log("Error checking password warning preference: " . $e->getMessage());
        }
    }
}

// Derived stats for dashboard
$total_courses = max(0, (int)($progress_stats['total_courses'] ?? 0));
$completed_courses = max(0, (int)($progress_stats['completed_courses'] ?? 0));
$in_progress_courses = max(0, (int)($progress_stats['in_progress_courses'] ?? 0));
$hours_studied = max(0, round(($progress_stats['total_time_spent'] ?? 0) / 60));
// Use overall completion rate calculated as completed / total
$completion_rate = (int)($progress_stats['overall_completion_rate'] ?? 0);
$study_days_last7 = max(0, (int)($revision_stats['days_last_7'] ?? 0));
$revision_hours_logged = round((float)($revision_stats['total_hours'] ?? 0), 1);
$revision_sessions_total = max(0, (int)($revision_stats['total_sessions'] ?? 0));
$last_revision_at = $revision_stats['last_session_at'] ?? null;
$active_pack_count = count($activated_packs);
$live_sessions_count = count($upcoming_lives);
$recent_lessons_display = array_slice($recent_lessons, 0, 4);
$next_lessons_display = array_slice($up_next_lessons, 0, 4);
$recent_revision_display = array_slice($recent_revisions, 0, 3);
$student_first_name = trim(explode(' ', $user_name)[0] ?? $user_name);

include 'includes/student_header.php';
?>

<style>
    <?php if ($is_rtl): ?>
    .dashboard-wrapper { direction: rtl; }
    <?php endif; ?>

    .dashboard-wrapper {
        display: flex;
        flex-direction: column;
        gap: 1.75rem;
    }

    .stat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 1rem;
    }

    .stat-card {
        background: #fff;
        border-radius: 18px;
        padding: 1.5rem;
        border: 1px solid #eef2f7;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.05);
    }

    .stat-label {
        font-size: 0.95rem;
        color: #6b7280;
        margin-bottom: 0.35rem;
    }

    .stat-value {
        font-size: 2.1rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: 0.35rem;
    }

    .stat-subtext {
        font-size: 0.85rem;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.08em;
    }

    .progress-track {
        margin-top: 1rem;
        background: #e5e7eb;
        border-radius: 999px;
        height: 8px;
        overflow: hidden;
    }

    .progress-track span {
        display: block;
        height: 100%;
        background: linear-gradient(90deg, #10b981, #22d3ee);
        border-radius: 999px;
        transition: width 0.4s ease;
    }

    .panel-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 1.5rem;
    }

    .panel {
        background: #fff;
        border-radius: 20px;
        border: 1px solid #eef2f7;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .panel-head h3 {
        margin: 0;
        font-size: 1.15rem;
        color: #111827;
    }

    .link-btn {
        font-size: 0.85rem;
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 600;
    }

    .list {
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }

    .list-item {
        display: flex;
        gap: 0.9rem;
        padding: 0.85rem;
        border: 1px solid #f1f5f9;
        border-radius: 14px;
        align-items: center;
    }

    .list-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 1.05rem;
    }

    .list-meta {
        flex: 1;
    }

    .list-meta h4 {
        margin: 0;
        font-size: 1rem;
        color: #0f172a;
    }

    .list-meta p {
        margin: 0.2rem 0 0;
        color: #64748b;
        font-size: 0.85rem;
    }

    .status-pill {
        padding: 0.2rem 0.9rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: capitalize;
    }

    .status-in-progress { background: #fef3c7; color: #92400e; }
    .status-completed { background: #dcfce7; color: #166534; }
    .status-not_started { background: #e5e7eb; color: #374151; }

    .pill-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.45rem 1rem;
        border-radius: 999px;
        background: #111827;
        color: #fff;
        font-size: 0.85rem;
        text-decoration: none;
        white-space: nowrap;
    }

    .pack-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .pack-row {
        border: 1px solid #f1f5f9;
        border-radius: 16px;
        padding: 1.1rem;
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
        position: relative;
    }

    .pack-row header {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: flex-start;
    }

    .expiry-chip {
        padding: 0.5rem 1rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        position: absolute;
        top: 1rem;
        right: 1rem;
        z-index: 10;
        white-space: nowrap;
    }
    
    .pack-row header > div:first-child {
        padding-right: 120px;
        flex: 1;
    }
    
    @media (max-width: 640px) {
        .expiry-chip {
            position: relative;
            top: auto;
            right: auto;
            margin-bottom: 0.5rem;
            align-self: flex-end;
        }
        
        .pack-row header > div:first-child {
            padding-right: 0;
        }
    }

    .live-list .list-item {
        border-color: #ffe4e6;
    }

    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 0.75rem;
    }

    .metric-card {
        background: #f8fafc;
        border-radius: 12px;
        padding: 0.9rem;
    }

    .metric-card span {
        font-size: 0.8rem;
        color: #64748b;
    }

    .metric-card strong {
        display: block;
        font-size: 1.2rem;
        margin-top: 0.2rem;
        color: #0f172a;
    }

    .material-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1rem;
    }

    .material-card {
        border: 1px solid #eef2f7;
        border-radius: 14px;
        padding: 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        background: #fdfdfd;
    }

    .material-card h4 {
        margin: 0;
        font-size: 1rem;
        color: #111827;
    }

    .material-meta {
        display: flex;
        gap: 1rem;
        color: #64748b;
        font-size: 0.85rem;
    }

    .empty-state {
        text-align: center;
        padding: 1.5rem;
        color: #94a3b8;
    }

    .empty-state i {
        font-size: 2rem;
        margin-bottom: 0.5rem;
        color: #cbd5f5;
    }

    @media (max-width: 768px) {
        .list-item {
            flex-wrap: wrap;
            padding: 0.75rem;
            gap: 0.75rem;
            align-items: flex-start;
        }

        .list-icon {
            width: 40px;
            height: 40px;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .list-meta {
            min-width: 0;
            flex: 1 1 auto;
            max-width: calc(100% - 50px);
        }

        .list-meta h4 {
            font-size: 0.95rem;
            line-height: 1.3;
            word-wrap: break-word;
        }

        .list-meta p {
            font-size: 0.8rem;
            margin-top: 0.15rem;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .status-pill {
            font-size: 0.7rem;
            padding: 0.2rem 0.7rem;
            white-space: nowrap;
            flex-shrink: 0;
            order: 3;
        }

        .pill-btn {
            font-size: 0.8rem;
            padding: 0.4rem 0.9rem;
            width: 100%;
            justify-content: center;
            margin-top: 0.25rem;
            order: 4;
        }

        /* When status-pill exists, adjust layout */
        .list-item .status-pill + .pill-btn {
            width: 100%;
            margin-top: 0.5rem;
        }

        /* Stack elements properly on very small screens */
        @media (max-width: 480px) {
            .list-meta {
                max-width: 100%;
                width: 100%;
            }

            .status-pill {
                width: 100%;
                text-align: center;
                order: 3;
            }

            .pill-btn {
                order: 4;
            }
        }
    }

    @media (max-width: 640px) {
        .panel-grid { grid-template-columns: 1fr; }
        .stat-grid { grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }
    }

    /* Formatted Description Styles */
    .pack-row .pack-description,
    .pack-row [style*="margin:0.5rem"] {
        color: #6b7280;
        font-size: 0.85rem;
        line-height: 1.6;
    }

    .pack-row .pack-description svg,
    .pack-row [style*="margin:0.5rem"] svg {
        display: inline-block;
        vertical-align: middle;
        width: 1em;
        height: 1em;
        margin: 0 0.25rem;
        color: var(--primary-color, #667eea);
    }

    .pack-row .pack-description svg.icon-sm,
    .pack-row [style*="margin:0.5rem"] svg.icon-sm {
        width: 1.2em;
        height: 1.2em;
    }

    .pack-row .pack-description p svg,
    .pack-row .pack-description li svg,
    .pack-row [style*="margin:0.5rem"] p svg,
    .pack-row [style*="margin:0.5rem"] li svg {
        margin-left: 0;
        margin-right: 0.5rem;
    }

    .pack-row .pack-description ul {
        margin: 0.5rem 0;
        padding-left: 1.5rem;
        list-style-type: disc;
    }

    .pack-row .pack-description li {
        margin: 0.25rem 0;
        line-height: 1.5;
    }

    .pack-row .pack-description strong {
        font-weight: 600;
        color: #111827;
    }

    .pack-row .pack-description h4 {
        color: #111827;
        font-size: 1rem;
        font-weight: 600;
        margin: 0.75rem 0 0.5rem 0;
    }

    .pack-row .pack-description h4:first-child {
        margin-top: 0;
    }

    .pack-row .pack-description hr {
        border: none;
        border-top: 1px solid #e5e7eb;
        margin: 0.75rem 0;
    }

    .pack-row .pack-description p {
        margin: 0.5rem 0;
    }

    .pack-row .pack-description p:first-child {
        margin-top: 0;
    }

    .pack-row .pack-description p:last-child {
        margin-bottom: 0;
    }
</style>

<div class="dashboard-wrapper">

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-label"><?php _e('overall_progress', 'Overall Progress'); ?></div>
            <div class="stat-value"><?php echo $completion_rate; ?>%</div>
            <div class="stat-subtext"><?php echo $completed_courses; ?> / <?php echo $total_courses ?: '—'; ?> <?php _e('lessons', 'Lessons'); ?></div>
            <div class="progress-track">
                <span style="width: <?php echo $completion_rate; ?>%;"></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><?php _e('active_learning_packs', 'Active Learning Packs'); ?></div>
            <div class="stat-value"><?php echo $active_pack_count; ?></div>
            <div class="stat-subtext"><?php echo $live_sessions_count; ?> <?php _e('upcoming_live_sessions', 'Upcoming Live Sessions'); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><?php _e('hours_studied', 'Hours Studied'); ?></div>
            <div class="stat-value"><?php echo $hours_studied; ?></div>
            <div class="stat-subtext"><?php echo max(0, $progress_stats['total_time_spent']); ?> min</div>
        </div>
        <div class="stat-card">
            <div class="stat-label"><?php _e('revision_summary', 'Revision Summary'); ?></div>
            <div class="stat-value"><?php echo $revision_sessions_total; ?></div>
            <div class="stat-subtext"><?php echo $revision_hours_logged; ?>h <?php _e('hours_logged', 'Hours Logged'); ?></div>
        </div>
    </div>

    <div class="panel-grid">
        <div class="panel">
            <div class="panel-head">
                <h3><?php _e('continue_learning_section', 'Continue Learning'); ?></h3>
                <a href="progress.php" class="link-btn"><?php _e('view_all_lessons', 'View Lessons'); ?></a>
            </div>
            <div class="list">
                <?php if (!empty($recent_lessons_display)): ?>
                    <?php foreach ($recent_lessons_display as $lesson): ?>
                        <div class="list-item">
                            <div class="list-icon" style="background: <?php echo $lesson['content_type'] === 'video' ? '#f43f5e' : ($lesson['content_type'] === 'pdf' ? '#f97316' : '#0ea5e9'); ?>;">
                                <i class="fas <?php echo $lesson['content_type'] === 'video' ? 'fa-play' : ($lesson['content_type'] === 'pdf' ? 'fa-file-pdf' : 'fa-pen'); ?>"></i>
                            </div>
                            <div class="list-meta">
                                <h4><?php echo htmlspecialchars($lesson['title']); ?></h4>
                                <p><?php echo htmlspecialchars($lesson['subject_name']); ?> • <?php echo htmlspecialchars($lesson['chapter_name']); ?> • <?php echo format_local_datetime($lesson['last_accessed_at'], 'M j, g:i A'); ?></p>
                            </div>
                            <a class="pill-btn" href="subject.php?id=<?php echo $lesson['subject_id']; ?>">
                                <?php _e('continue_lesson', 'Continue Lesson'); ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-ghost"></i>
                        <p><?php _e('no_lessons_found', 'No lessons to show yet.'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <h3><?php _e('next_up_lessons', 'Next Up'); ?></h3>
                <a href="progress.php" class="link-btn"><?php _e('view_all_activity', 'View All Activity'); ?></a>
            </div>
            <div class="list">
                <?php if (!empty($next_lessons_display)): ?>
                    <?php foreach ($next_lessons_display as $lesson): ?>
                        <div class="list-item">
                            <div class="list-icon" style="background: #6366f1;">
                                <i class="fas fa-lightbulb"></i>
                            </div>
                            <div class="list-meta">
                                <h4><?php echo htmlspecialchars($lesson['title']); ?></h4>
                                <p><?php echo htmlspecialchars($lesson['subject_name']); ?> • <?php echo htmlspecialchars($lesson['chapter_name']); ?></p>
                            </div>
                            <span class="status-pill status-<?php echo $lesson['status']; ?>">
                                <?php echo __('status_' . $lesson['status'], ucfirst(str_replace('_', ' ', $lesson['status']))); ?>
                            </span>
                            <a class="pill-btn" href="subject.php?id=<?php echo $lesson['subject_id']; ?>">
                                <?php echo $lesson['status'] === 'in_progress' ? __('continue_lesson', 'Continue Lesson') : __('start_lesson', 'Start Lesson'); ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-seedling"></i>
                        <p><?php _e('no_lessons_found', 'No lessons to show yet.'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="panel-grid">
        <div class="panel">
            <div class="panel-head">
                <h3><?php _e('active_learning_packs', 'Active Learning Packs'); ?></h3>
                <a class="link-btn" href="activate-pack.php"><?php _e('activate_pack', 'Activate Pack'); ?></a>
            </div>
            <?php if ($active_pack_count === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p><?php _e('no_active_packs_text', 'You haven\'t activated any learning packs yet. Get started by activating your first pack!'); ?></p>
                    <a class="pill-btn" href="activate-pack.php"><?php _e('activate_first_pack', 'Activate Your First Pack'); ?></a>
                </div>
            <?php else: ?>
                <div class="pack-list">
                    <?php foreach ($activated_packs as $pack): ?>
                        <?php
                            $expiry = compute_pack_expiry_info(
                                $pack['activated_at'] ?? null,
                                $pack['expires_at'] ?? null,
                                null,
                                $pack['duration_months'] ?? null
                            );
                            $expiryClass = $expiry['status'] === 'good' ? 'background:#dcfce7;color:#166534;' : ($expiry['status'] === 'warn' ? 'background:#fef3c7;color:#92400e;' : 'background:#fee2e2;color:#991b1b;');
                        ?>
                        <div class="pack-row">
                            <header>
                                <div>
                                    <strong><?php echo htmlspecialchars($pack['name']); ?></strong>
                                    <?php if (!empty($pack['description'])): ?>
                                        <div class="pack-description" style="margin:0.5rem 0 0;color:#6b7280;font-size:0.85rem;line-height:1.5;">
                                            <?php 
                                            // Check if format_description function exists
                                            if (function_exists('format_description')) {
                                                echo format_description($pack['description']);
                                            } else {
                                                // Fallback: strip HTML tags and show plain text
                                                echo htmlspecialchars(strip_tags($pack['description']));
                                            }
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <span class="expiry-chip" style="<?php echo $expiryClass; ?>">
                                    <i class="fas fa-hourglass-half"></i>
                                    <?php echo htmlspecialchars($expiry['label']); ?>
                                </span>
                            </header>
                            <div style="display:flex;gap:1rem;flex-wrap:wrap;color:#94a3b8;font-size:0.85rem;">
                                <span><i class="fas fa-calendar"></i> <?php echo format_local_datetime($pack['activated_at'], 'M j, Y'); ?></span>
                                <span><i class="fas fa-layer-group"></i> <?php echo $pack['duration_months']; ?> <?php echo $pack['duration_months'] > 1 ? __('months', 'months') : __('month', 'month'); ?></span>
                            </div>
                            <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                                <a class="pill-btn" href="progress.php?pack_id=<?php echo $pack['id']; ?>"><?php _e('view_lessons', 'View Lessons'); ?></a>
                                <a class="pill-btn" style="background:#fff;border:1px solid #e5e7eb;color:#111827;" href="materials.php"><?php _e('details', 'Details'); ?></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="panel">
            <div class="panel-head">
                <h3><?php _e('upcoming_live_sessions', 'Upcoming Live Sessions'); ?></h3>
                <a class="link-btn" href="lives.php"><?php _e('view_all_sessions', 'View All Sessions'); ?></a>
            </div>
            <div class="list live-list">
                <?php if (!empty($upcoming_lives)): ?>
                    <?php foreach ($upcoming_lives as $live): ?>
                        <div class="list-item">
                            <div class="list-icon" style="background:#f43f5e;">
                                <i class="fas fa-broadcast-tower"></i>
                            </div>
                            <div class="list-meta">
                                <h4><?php echo htmlspecialchars($live['title']); ?></h4>
                                <p><?php echo htmlspecialchars($live['level_name']); ?> • <?php echo htmlspecialchars($live['subject_name'] ?? ''); ?></p>
                                <p><?php echo format_local_datetime($live['scheduled_at'], 'M j, g:i A'); ?></p>
                            </div>
                            <a class="pill-btn" href="lives.php?id=<?php echo $live['id']; ?>"><?php _e('join', 'Join'); ?></a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-video-slash"></i>
                        <p><?php _e('no_upcoming_sessions_text', 'No live sessions scheduled for your learning packs.'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="panel-grid">
        <div class="panel">
            <div class="panel-head">
                <h3><?php _e('revision_summary', 'Revision Summary'); ?></h3>
                <a class="link-btn" href="revision.php"><?php _e('revision_session', 'Revision Session'); ?></a>
            </div>
            <div class="metrics-grid">
                <div class="metric-card">
                    <span><?php _e('sessions_logged', 'Sessions Logged'); ?></span>
                    <strong><?php echo $revision_sessions_total; ?></strong>
                </div>
                <div class="metric-card">
                    <span><?php _e('hours_logged', 'Hours Logged'); ?></span>
                    <strong><?php echo $revision_hours_logged; ?>h</strong>
                </div>
                <div class="metric-card">
                    <span><?php _e('study_streak', 'Study Streak'); ?></span>
                    <strong><?php echo $study_days_last7; ?> <?php _e('days_this_week', 'days this week'); ?></strong>
                </div>
            </div>
            <div class="list" style="margin-top:0.75rem;">
                <?php if (!empty($recent_revision_display)): ?>
                    <?php foreach ($recent_revision_display as $session): ?>
                        <div class="list-item">
                            <div class="list-icon" style="background:#f59e0b;">
                                <i class="fas fa-stopwatch"></i>
                            </div>
                            <div class="list-meta">
                                <h4><?php _e('revision_session', 'Revision Session'); ?></h4>
                                <p><?php echo htmlspecialchars($session['pomodoro_type'] ?? ''); ?> • <?php echo number_format($session['total_work_hours'], 1); ?>h • <?php echo (int)$session['work_sessions_completed']; ?> <?php _e('sessions', 'Sessions'); ?></p>
                            </div>
                            <span class="status-pill" style="background:#e0f2fe;color:#0369a1;">
                                <?php echo format_local_datetime($session['activity_timestamp'], 'M j, g:i A'); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-mug-hot"></i>
                        <p><?php _e('no_revision_sessions', 'No revision sessions logged yet.'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <h3><?php _e('materials_spotlight', 'Materials Spotlight'); ?></h3>
                <a class="link-btn" href="materials.php"><?php _e('view_all_materials', 'View All Materials'); ?></a>
            </div>
            <?php if (!empty($materials_spotlight)): ?>
                <div class="material-grid">
                    <?php foreach ($materials_spotlight as $subject): ?>
                        <div class="material-card">
                            <h4><?php echo htmlspecialchars($subject['name']); ?></h4>
                            <div class="material-meta">
                                <span><i class="fas fa-layer-group"></i> <?php echo (int)$subject['chapters_count']; ?> <?php _e('chapters', 'Chapters'); ?></span>
                                <span><i class="fas fa-book"></i> <?php echo (int)$subject['lessons_count']; ?> <?php _e('lessons', 'Lessons'); ?></span>
                            </div>
                            <a class="pill-btn" style="background:<?php echo $subject['color_code'] ?? '#111827'; ?>;" href="subject.php?id=<?php echo $subject['id']; ?>">
                                <?php _e('view_subject', 'View Subject'); ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-layer-group"></i>
                    <p><?php _e('no_materials_found', 'No materials available for your level yet.'); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Password Warning Modal -->
<?php if ($show_password_warning): ?>
<div id="passwordWarningModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0, 0, 0, 0.5); z-index: 10000; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 20px; padding: 2rem; max-width: 500px; width: 90%; margin: 1rem; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);">
        <div style="text-align: center; margin-bottom: 1.5rem;">
            <div style="width: 64px; height: 64px; background: #fef3c7; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                <i class="fas fa-exclamation-triangle" style="font-size: 2rem; color: #f59e0b;"></i>
            </div>
            <h2 style="margin: 0 0 0.5rem; font-size: 1.5rem; color: #111827; font-weight: 700;">
                <?php _e('security_warning', 'Security Warning'); ?>
            </h2>
            <p style="color: #6b7280; margin: 0; line-height: 1.6;">
                <?php _e('password_pack_code_warning', 'Your password appears to be the same as a pack code. For your security, we recommend changing your password to something unique.'); ?>
            </p>
        </div>
        
        <div style="margin-bottom: 1.5rem;">
            <label style="display: flex; align-items: center; gap: 0.75rem; cursor: pointer; padding: 0.75rem; border-radius: 8px; transition: background 0.2s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                <input type="checkbox" id="dontShowAgain" style="width: 18px; height: 18px; cursor: pointer;">
                <span style="color: #374151; font-size: 0.95rem;">
                    <?php _e('dont_show_again', 'Don\'t show this again'); ?>
                </span>
            </label>
        </div>
        
        <div style="display: flex; gap: 1rem; flex-direction: <?php echo $is_rtl ? 'row-reverse' : 'row'; ?>;">
            <button onclick="dismissPasswordWarning()" style="flex: 1; padding: 0.875rem; border: 2px solid #e5e7eb; background: white; color: #374151; border-radius: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.borderColor='#d1d5db'" onmouseout="this.style.borderColor='#e5e7eb'">
                <?php _e('later', 'Later'); ?>
            </button>
            <a href="change-password.php" style="flex: 1; padding: 0.875rem; background: var(--primary-color, #667eea); color: white; border-radius: 12px; font-weight: 600; text-decoration: none; text-align: center; transition: all 0.2s; display: inline-block;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                <?php _e('change_password', 'Change Password'); ?>
            </a>
        </div>
    </div>
</div>

<script>
    // Show modal on page load
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('passwordWarningModal');
        if (modal) {
            modal.style.display = 'flex';
            
            // Close modal when clicking outside
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    dismissPasswordWarning();
                }
            });
        }
    });
    
    function dismissPasswordWarning() {
        const modal = document.getElementById('passwordWarningModal');
        const dontShowAgain = document.getElementById('dontShowAgain').checked;
        
        if (dontShowAgain) {
            // Save preference via API (also clears session flag)
            fetch('api/dismiss-password-warning.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Password warning dismissed permanently');
                }
            })
            .catch(error => {
                console.error('Error dismissing warning:', error);
            });
        } else {
            // Just hide modal for this session (clear session flag via redirect or page reload)
            // We'll just hide it - it won't show again this session since we're not refreshing
            // If they refresh, it will show again unless they check "don't show again"
        }
        
        if (modal) {
            modal.style.display = 'none';
        }
    }
</script>
<?php endif; ?>

<?php include 'includes/student_footer.php'; ?>
