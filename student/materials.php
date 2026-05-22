<?php
require_once '../config/config.php';
require_login('student');

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = __('materials', 'Materials');

// Get student's educational level
$educational_level_id = null;
$educational_level_name = null;
try {
    $student_info = $db->fetchOne("SELECT educational_level_id FROM users WHERE id = ?", [$user_id]);
    $educational_level_id = $student_info['educational_level_id'] ?? null;
    
    // Get level name if we have an educational level ID
    if ($educational_level_id) {
        try {
            $level_info = $db->fetchOne("SELECT name FROM levels WHERE id = ?", [$educational_level_id]);
            $educational_level_name = $level_info['name'] ?? null;
        } catch (Exception $e) {
            $educational_level_name = null;
        }
    }
} catch (Exception $e) {
    $educational_level_id = null;
    $educational_level_name = null;
}

// Get student's activated packs with their subjects and chapters
$student_subject_ids = [];
$student_chapter_ids = [];

try {
    $activated_packs = $db->fetchAll("
        SELECT DISTINCT p.*, pc.used_at as activated_at 
        FROM packs p 
        JOIN pack_codes pc ON p.id = pc.pack_id 
        WHERE pc.used_by = ? AND pc.is_used = 1
    ", [$user_id]);
    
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
        
        // Parse subjects_included (always parse, but only use if no chapters_included)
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
    $derived_subject_ids = [];
    if (!empty($student_chapter_ids)) {
        try {
            $placeholders = implode(',', array_fill(0, count($student_chapter_ids), '?'));
            $chapter_subjects = $db->fetchAll("
                SELECT DISTINCT c.subject_id, c.id as chapter_id, c.name as chapter_name
                FROM chapters c
                WHERE c.id IN ($placeholders) AND c.is_active = 1
            ", $student_chapter_ids);
            
            foreach ($chapter_subjects as $cs) {
                $subject_id = (int)$cs['subject_id'];
                if ($subject_id > 0 && !in_array($subject_id, $student_subject_ids)) {
                    $student_subject_ids[] = $subject_id;
                    $derived_subject_ids[] = [
                        'subject_id' => $subject_id,
                        'derived_from_chapter_id' => (int)$cs['chapter_id'],
                        'chapter_name' => $cs['chapter_name']
                    ];
                }
            }
            $student_subject_ids = array_unique($student_subject_ids);
            
            error_log("DEBUG: Derived " . count($derived_subject_ids) . " subjects from chapters");
            foreach ($derived_subject_ids as $ds) {
                error_log("DEBUG: Subject ID {$ds['subject_id']} derived from Chapter ID {$ds['derived_from_chapter_id']} ({$ds['chapter_name']})");
            }
        } catch (Exception $e) {
            error_log("Error deriving subjects from chapters: " . $e->getMessage());
        }
    }
    
    // Debug information
    $debug_info = [
        'user_id' => $user_id,
        'packs_found' => count($activated_packs),
        'packs' => [],
        'student_subject_ids' => array_values($student_subject_ids),
        'student_chapter_ids' => array_values($student_chapter_ids),
        'derived_subjects' => $derived_subject_ids
    ];
    
    foreach ($activated_packs as $pack) {
        $pack_debug = [
            'pack_id' => $pack['id'],
            'pack_name' => $pack['name'],
            'subjects_included_raw' => $pack['subjects_included'],
            'chapters_included_raw' => $pack['chapters_included'] ?? null,
            'subjects_parsed' => [],
            'chapters_parsed' => []
        ];
        
        if (!empty($pack['subjects_included'])) {
            $subjects = json_decode($pack['subjects_included'], true);
            if (is_array($subjects)) {
                foreach ($subjects as $sid) {
                    $pack_debug['subjects_parsed'][] = (int)$sid;
                }
            }
        }
        
        if (!empty($pack['chapters_included'])) {
            $chapters = json_decode($pack['chapters_included'], true);
            if (is_array($chapters)) {
                foreach ($chapters as $cid) {
                    $pack_debug['chapters_parsed'][] = (int)$cid;
                }
            }
        }
        
        $debug_info['packs'][] = $pack_debug;
    }
    
    // Log debug info
    error_log("=== MATERIALS PAGE DEBUG ===");
    error_log("Student ID: $user_id");
    error_log("Packs found: " . $debug_info['packs_found']);
    error_log("Final Subject IDs: " . implode(', ', $debug_info['student_subject_ids']));
    error_log("Final Chapter IDs: " . implode(', ', $debug_info['student_chapter_ids']));
    error_log("Debug details: " . json_encode($debug_info, JSON_PRETTY_PRINT));
    error_log("========================");
    
} catch (Exception $e) {
    $activated_packs = [];
    $debug_info = ['error' => $e->getMessage()];
    error_log("Error loading student packs in materials.php: " . $e->getMessage());
}

// Get ALL subjects for the student's educational level - separated into Academy and Teacher subjects
$educational-platform_subjects = [];
$teacher_subjects_by_teacher = [];
if ($educational_level_id) {
    try {
        // Get educational-platform subjects (not in teacher_subjects)
        $educational-platform_subjects = $db->fetchAll("
            SELECT s.*, l.name as level_name 
            FROM subjects s 
            JOIN levels l ON s.level_id = l.id 
            WHERE s.level_id = ? AND s.is_active = 1 
            AND s.id NOT IN (SELECT DISTINCT subject_id FROM teacher_subjects)
            ORDER BY s.name
        ", [$educational_level_id]);
        
        // Get Teacher subjects grouped by teacher
        $all_teacher_subjects = $db->fetchAll("
            SELECT s.*, l.name as level_name, u.id as teacher_id, u.full_name as teacher_name
            FROM subjects s 
            JOIN levels l ON s.level_id = l.id 
            JOIN teacher_subjects ts ON s.id = ts.subject_id
            JOIN users u ON ts.teacher_id = u.id
            WHERE s.level_id = ? AND s.is_active = 1 AND u.role = 'teacher' AND u.is_active = 1
            ORDER BY u.full_name, s.name
        ", [$educational_level_id]);
        
        // Group teacher subjects by teacher
        foreach ($all_teacher_subjects as $subject) {
            $teacher_id = $subject['teacher_id'];
            if (!isset($teacher_subjects_by_teacher[$teacher_id])) {
                $teacher_subjects_by_teacher[$teacher_id] = [
                    'teacher_id' => $teacher_id,
                    'teacher_name' => $subject['teacher_name'],
                    'subjects' => []
                ];
            }
            $teacher_subjects_by_teacher[$teacher_id]['subjects'][] = $subject;
        }
        
        // Combine for backward compatibility
        $subjects = array_merge($educational-platform_subjects, $all_teacher_subjects);
    } catch (Exception $e) {
        $educational-platform_subjects = [];
        $teacher_subjects_by_teacher = [];
        $subjects = [];
        error_log("Error loading subjects in materials.php: " . $e->getMessage());
    }
}

// Get chapters for each subject with access status (show all subjects, mark locked)
// Process educational-platform subjects
$educational-platform_subjects_with_chapters = [];
foreach ($educational-platform_subjects as $subject) {
    try {
        // Get all chapters for this subject
        $all_chapters = $db->fetchAll("
            SELECT c.* 
            FROM chapters c 
            WHERE c.subject_id = ? AND c.is_active = 1 
            ORDER BY c.order_index, c.name
        ", [$subject['id']]);
        
        // Determine access for each chapter
        $chapters = [];
        $subject_has_access = false;
        $total_chapters_count = count($all_chapters);
        
        // Check if the subject has access (from subjects_included or derived from chapters_included)
        $subject_in_pack = in_array($subject['id'], $student_subject_ids);
        $is_derived_subject = false;
        foreach ($derived_subject_ids as $ds) {
            if ($ds['subject_id'] == $subject['id']) {
                $is_derived_subject = true;
                break;
            }
        }
        
        error_log("DEBUG SUBJECT: ID={$subject['id']}, Name={$subject['name']}, subject_in_pack=" . ($subject_in_pack ? 'YES' : 'NO') . ", is_derived=" . ($is_derived_subject ? 'YES' : 'NO'));
        
        // If chapters_included is specified, it's used to filter chapters within accessible subjects
        // Subjects are automatically added to access list if they have accessible chapters
        $subject_chapters_in_list = [];
        if ($subject_in_pack && !empty($student_chapter_ids)) {
            foreach ($all_chapters as $chapter) {
                if (in_array((int)$chapter['id'], $student_chapter_ids)) {
                    $subject_chapters_in_list[] = $chapter['id'];
                }
            }
            error_log("DEBUG SUBJECT: {$subject['id']} has " . count($subject_chapters_in_list) . " accessible chapters out of " . count($all_chapters) . " total chapters");
        }
        
        foreach ($all_chapters as $chapter) {
            $has_access = false;
            
            if ($subject_in_pack) {
                if (!empty($student_chapter_ids)) {
                    if (!empty($subject_chapters_in_list)) {
                        // This subject has chapters in chapters_included - chapter-level access
                        $has_access = in_array((int)$chapter['id'], $student_chapter_ids);
                    } else {
                        // Subject is in subjects_included but has no specific chapters listed - grant access to all
                        $has_access = true;
                    }
                } else {
                    // No chapters_included specified - subject gets access to ALL its chapters
                    $has_access = true;
                }
            } else {
                // Subject has no access (not in subjects_included and has no accessible chapters)
                $has_access = false;
            }
            
            if ($has_access) {
                $subject_has_access = true;
            }
            
            $chapter['has_access'] = $has_access ? 1 : 0;
            $chapters[] = $chapter;
            
            $access_reason = '';
            if ($subject_in_pack) {
                if (!empty($student_chapter_ids)) {
                    if (!empty($subject_chapters_in_list)) {
                        $access_reason = in_array((int)$chapter['id'], $student_chapter_ids) ? 'chapter_in_list' : 'chapter_not_in_list';
                    } else {
                        $access_reason = 'subject_in_pack_no_chapter_filter';
                    }
                } else {
                    $access_reason = 'subject_in_pack_no_chapters_included';
                }
            } else {
                $access_reason = 'subject_not_in_pack';
            }
            
            error_log("DEBUG CHAPTER: ID={$chapter['id']}, Name={$chapter['name']}, Subject={$subject['id']} ({$subject['name']}), Access=" . ($has_access ? 'YES' : 'NO') . ", Reason={$access_reason}, subject_in_pack=" . ($subject_in_pack ? 'YES' : 'NO') . ", chapter_in_list=" . (in_array((int)$chapter['id'], $student_chapter_ids) ? 'YES' : 'NO'));
        }
        
        $accessible_chapters_count = count(array_filter($chapters, fn($chapter) => !empty($chapter['has_access'])));
        $locked_chapters_count = max(0, $total_chapters_count - $accessible_chapters_count);
        
        error_log("DEBUG SUBJECT SUMMARY: ID={$subject['id']}, Name={$subject['name']}, has_access=" . ($subject_has_access ? 'YES' : 'NO') . ", accessible_chapters={$accessible_chapters_count}, total_chapters={$total_chapters_count}, subject_in_pack=" . ($subject_in_pack ? 'YES' : 'NO') . ", is_derived=" . ($is_derived_subject ? 'YES' : 'NO') . ", chapters_in_list=" . count($subject_chapters_in_list) . ", student_chapter_ids_count=" . count($student_chapter_ids));
        
        // Include all subjects (even if no accessible chapters - they'll be shown as locked)
        $educational-platform_subjects_with_chapters[] = [
            'subject' => $subject,
            'chapters' => $chapters,
            'has_access' => $subject_has_access,
            'total_chapters_count' => $total_chapters_count,
            'accessible_chapters_count' => $accessible_chapters_count,
            'locked_chapters_count' => $locked_chapters_count,
            'subject_type' => 'academy'
        ];
    } catch (Exception $e) {
        error_log("Error loading chapters for subject {$subject['id']}: " . $e->getMessage());
        // Still include subject even if error loading chapters
        $educational-platform_subjects_with_chapters[] = [
            'subject' => $subject,
            'chapters' => [],
            'has_access' => false,
            'total_chapters_count' => 0,
            'accessible_chapters_count' => 0,
            'locked_chapters_count' => 0,
            'subject_type' => 'academy'
        ];
    }
}

// Process Teacher subjects grouped by teacher
$teachers_with_subjects = [];
foreach ($teacher_subjects_by_teacher as $teacher_id => $teacher_data) {
    $teacher_subjects_with_chapters = [];
    
    foreach ($teacher_data['subjects'] as $subject) {
        try {
            // Get all chapters for this subject
            $all_chapters = $db->fetchAll("
                SELECT c.* 
                FROM chapters c 
                WHERE c.subject_id = ? AND c.is_active = 1 
                ORDER BY c.order_index, c.name
            ", [$subject['id']]);
            
            // Determine access for each chapter (same logic as above)
            $chapters = [];
            $subject_has_access = false;
            $total_chapters_count = count($all_chapters);
            
            $subject_in_pack = in_array($subject['id'], $student_subject_ids);
            
            foreach ($all_chapters as $chapter) {
                $has_access = false;
                
                if ($subject_in_pack) {
                    if (!empty($student_chapter_ids)) {
                        $has_access = in_array((int)$chapter['id'], $student_chapter_ids);
                    } else {
                        $has_access = true;
                    }
                }
                
                if ($has_access) {
                    $subject_has_access = true;
                }
                
                $chapter['has_access'] = $has_access ? 1 : 0;
                $chapters[] = $chapter;
            }
            
            $accessible_chapters_count = count(array_filter($chapters, fn($chapter) => !empty($chapter['has_access'])));
            $locked_chapters_count = max(0, $total_chapters_count - $accessible_chapters_count);
            
            $teacher_subjects_with_chapters[] = [
                'subject' => $subject,
                'chapters' => $chapters,
                'has_access' => $subject_has_access,
                'total_chapters_count' => $total_chapters_count,
                'accessible_chapters_count' => $accessible_chapters_count,
                'locked_chapters_count' => $locked_chapters_count,
                'subject_type' => 'teacher',
                'teacher_id' => $teacher_id,
                'teacher_name' => $teacher_data['teacher_name']
            ];
        } catch (Exception $e) {
            error_log("Error loading chapters for teacher subject {$subject['id']}: " . $e->getMessage());
            $teacher_subjects_with_chapters[] = [
                'subject' => $subject,
                'chapters' => [],
                'has_access' => false,
                'total_chapters_count' => 0,
                'accessible_chapters_count' => 0,
                'locked_chapters_count' => 0,
                'subject_type' => 'teacher',
                'teacher_id' => $teacher_id,
                'teacher_name' => $teacher_data['teacher_name']
            ];
        }
    }
    
    // Keep all subjects (both unlocked and locked) - we'll separate them in the display
    // Only add teacher section if they have at least one subject
    if (!empty($teacher_subjects_with_chapters)) {
        $teachers_with_subjects[] = [
            'teacher_id' => $teacher_id,
            'teacher_name' => $teacher_data['teacher_name'],
            'subjects' => array_values($teacher_subjects_with_chapters) // Re-index array
        ];
    }
}

// Combine for backward compatibility with existing code
$subjects_with_chapters = array_merge($educational-platform_subjects_with_chapters, 
    array_reduce($teachers_with_subjects, function($carry, $teacher_data) {
        return array_merge($carry, $teacher_data['subjects']);
    }, [])
);

$subject_progress_stats = [];
$accessible_chapter_ids = [];
foreach ($subjects_with_chapters as $entry) {
    foreach ($entry['chapters'] as $chapter) {
        if (!empty($chapter['has_access'])) {
            $accessible_chapter_ids[] = (int)$chapter['id'];
        }
    }
}
$accessible_chapter_ids = array_values(array_unique($accessible_chapter_ids));

if (!empty($accessible_chapter_ids)) {
    try {
        $placeholders = implode(',', array_fill(0, count($accessible_chapter_ids), '?'));
        $stats_query = "
            SELECT 
                ch.subject_id,
                COUNT(c.id) AS total_lessons,
                SUM(CASE WHEN sp.status = 'completed' THEN 1 ELSE 0 END) AS completed_lessons,
                SUM(CASE WHEN sp.status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_lessons,
                SUM(CASE WHEN sp.status = 'not_started' OR sp.status IS NULL THEN 1 ELSE 0 END) AS not_started_lessons,
                SUM(COALESCE(sp.progress_percentage, 0)) AS total_progress_percent
            FROM courses c
            JOIN chapters ch ON c.chapter_id = ch.id
            LEFT JOIN student_progress sp ON sp.course_id = c.id AND sp.student_id = ?
            WHERE c.is_active = 1 
              AND ch.is_active = 1 
              AND ch.id IN ($placeholders)
            GROUP BY ch.subject_id
        ";
        $stats_rows = $db->fetchAll($stats_query, array_merge([$user_id], $accessible_chapter_ids));
        foreach ($stats_rows as $row) {
            $subject_id = (int)$row['subject_id'];
            $total_lessons = (int)$row['total_lessons'];
            $avg_progress = $total_lessons > 0 ? round($row['total_progress_percent'] / $total_lessons) : 0;
            $subject_progress_stats[$subject_id] = [
                'total_lessons' => $total_lessons,
                'completed_lessons' => (int)$row['completed_lessons'],
                'in_progress_lessons' => (int)$row['in_progress_lessons'],
                'not_started_lessons' => (int)$row['not_started_lessons'],
                'avg_progress_percent' => $avg_progress
            ];
        }
    } catch (Exception $e) {
        error_log("Error loading lesson stats for materials: " . $e->getMessage());
    }
}

// Helper function to render subject card
function render_subject_card($subject_data, $subject_progress_stats, $is_rtl, $is_teacher = false) {
    $has_access = $subject_data['has_access'] ?? false;
    // Count only accessible chapters (not all chapters)
    $chapters_count = $subject_data['accessible_chapters_count'] ?? 0;
    $subject_id = $subject_data['subject']['id'];
    $subject_stats = $subject_progress_stats[$subject_id] ?? [
        'total_lessons' => 0,
        'completed_lessons' => 0,
        'in_progress_lessons' => 0,
        'not_started_lessons' => 0,
        'avg_progress_percent' => 0
    ];
    $total_lessons = $subject_stats['total_lessons'];
    $completed_lessons = $subject_stats['completed_lessons'];
    $progress_percent = $has_access ? ($subject_stats['avg_progress_percent'] ?? 0) : 0;
    $progress_percent = max(0, min(100, (int)$progress_percent));
    $card_class = ($has_access ? '' : 'locked') . ($is_teacher ? ' teacher-subject' : '');
    ?>
    <div class="subject-card <?php echo trim($card_class); ?>" onclick="window.location.href='subject.php?id=<?php echo $subject_id; ?>'">
        <div class="subject-card-header">
            <div class="subject-icon">
                <i class="fas fa-book"></i>
            </div>
            <div class="subject-info">
                <h3><?php echo htmlspecialchars($subject_data['subject']['name']); ?></h3>
                <?php if (!empty($subject_data['subject']['description'])): ?>
                    <p><?php echo htmlspecialchars($subject_data['subject']['description']); ?></p>
                <?php endif; ?>
                <?php if ($is_teacher && !empty($subject_data['teacher_name'])): ?>
                    <div class="teacher-name-badge">
                        <i class="fas fa-user-tie"></i>
                        <?php echo htmlspecialchars($subject_data['teacher_name']); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="subject-stats">
            <div class="stat-item">
                <div class="stat-number"><?php echo $chapters_count; ?></div>
                <div class="stat-label"><?php _e('chapters', 'Chapters'); ?></div>
            </div>
            <div class="stat-item">
                <div class="stat-number">
                    <?php echo $total_lessons > 0 ? $completed_lessons . ' / ' . $total_lessons : '0 / 0'; ?>
                </div>
                <div class="stat-label"><?php _e('lessons_completed', 'Lessons'); ?></div>
            </div>
        </div>
        
        <div class="subject-progress">
            <div class="progress-header">
                <span class="progress-text"><?php _e('progress', 'Progress'); ?></span>
                <span class="progress-text"><?php echo $progress_percent; ?>%</span>
            </div>
            <div class="progress-bar-container">
                <div class="progress-bar" style="width: <?php echo $progress_percent; ?>%"></div>
            </div>
        </div>
        
        <div class="subject-actions">
            <?php if ($has_access): ?>
                <a href="subject.php?id=<?php echo $subject_id; ?>" class="btn-view" onclick="event.stopPropagation();">
                    <i class="fas fa-arrow-<?php echo $is_rtl ? 'left' : 'right'; ?>"></i>
                    <?php _e('view_chapters', 'View Chapters'); ?>
                </a>
            <?php else: ?>
                <a href="subject.php?id=<?php echo $subject_id; ?>" class="btn-locked" onclick="event.stopPropagation();">
                    <i class="fas fa-lock"></i>
                    <?php _e('preview_locked', 'Preview'); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

include 'includes/student_header.php';
?>

<style>
    /* RTL Support for Arabic */
    <?php if ($is_rtl): ?>
    .subject-grid,
    .subject-stats,
    .subject-actions,
    .level-info {
        direction: rtl;
    }
    
    .subject-stats,
    .subject-actions {
        flex-direction: row-reverse;
    }
    <?php endif; ?>
    
    /* Materials Page Styles */
    .materials-header {
        background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
        color: white;
        padding: 2.5rem 2rem;
        border-radius: 16px;
        margin-bottom: 2.5rem;
        text-align: center;
        position: relative;
        overflow: hidden;
        box-shadow: 0 20px 25px -5px rgba(59, 130, 246, 0.3);
    }
    
    .materials-header::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 50%;
        height: 100%;
        opacity: 0.1;
        background: radial-gradient(circle, white 1px, transparent 1px);
        background-size: 20px 20px;
    }
    
    .materials-header-content {
        position: relative;
        z-index: 1;
    }
    
    .materials-title {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.75rem;
        text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .materials-subtitle {
        font-size: 1.125rem;
        opacity: 0.95;
        margin-bottom: 1.5rem;
        font-weight: 400;
    }
    
    .level-info {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        background: rgba(255, 255, 255, 0.2);
        padding: 0.875rem 1.75rem;
        border-radius: 25px;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .level-info:hover {
        background: rgba(255, 255, 255, 0.25);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    /* Section Headers */
    .materials-section {
        margin-bottom: 3rem;
    }
    
    .section-header {
        display: flex;
        align-items: center;
        gap: 1.25rem;
        margin-bottom: 2rem;
        padding: 1.5rem;
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border-radius: 16px;
        border: 2px solid #e5e7eb;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    
    .section-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        transition: all 0.3s ease;
    }
    
    .section-header.locked {
        border-color: #fbbf24;
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
    }
    
    .section-header.locked::before {
        background: linear-gradient(180deg, #f59e0b, #d97706);
    }
    
    .section-header.unlocked {
        border-color: #34d399;
        background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
    }
    
    .section-header.unlocked::before {
        background: linear-gradient(180deg, #10b981, #059669);
    }
    
    .section-header:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    
    .section-icon {
        width: 64px;
        height: 64px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        color: white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
        flex-shrink: 0;
    }
    
    .section-header:hover .section-icon {
        transform: rotate(-5deg) scale(1.05);
    }
    
    .section-icon.locked {
        background: linear-gradient(135deg, #f59e0b, #d97706);
    }
    
    .section-icon.unlocked {
        background: linear-gradient(135deg, #10b981, #059669);
    }
    
    .section-title {
        flex: 1;
        min-width: 0;
    }
    
    .section-title h2 {
        margin: 0;
        font-size: 1.875rem;
        font-weight: 800;
        color: #1f2937;
        line-height: 1.2;
        margin-bottom: 0.5rem;
    }
    
    .section-title p {
        margin: 0;
        color: #64748b;
        font-size: 1rem;
        font-weight: 500;
    }
    
    .section-badge {
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 56px;
        height: 56px;
        border-radius: 14px;
        font-weight: 800;
        font-size: 1.5rem;
        color: white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
    }
    
    .section-header:hover .section-badge {
        transform: scale(1.1);
    }
    
    .unlocked-badge {
        background: linear-gradient(135deg, #10b981, #059669);
    }
    
    .locked-badge {
        background: linear-gradient(135deg, #f59e0b, #d97706);
    }
    
    /* Section Spacing */
    .materials-section {
        margin-bottom: 3rem;
    }
    
    .materials-section:last-child {
        margin-bottom: 0;
    }
    
    /* RTL Support for Section Headers */
    <?php if ($is_rtl): ?>
    .section-header {
        flex-direction: row-reverse;
    }
    
    .section-title {
        text-align: right;
    }
    <?php endif; ?>
    
    .teacher-name-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        background: rgba(245, 158, 11, 0.1);
        border: 1px solid rgba(245, 158, 11, 0.3);
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #92400e;
        margin-top: 0.5rem;
    }
    
    .subject-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
     .subject-card {
         background: white;
         border-radius: 12px;
         padding: 1.75rem;
         box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
         border: 2px solid #e5e7eb;
         transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
         cursor: pointer;
         text-align: left;
         position: relative;
         overflow: hidden;
         width: 100%;
         display: flex;
         flex-direction: column;
         gap: 1rem;
     }
     
     .subject-card::before {
         content: '';
         position: absolute;
         top: 0;
         left: 0;
         right: 0;
         height: 4px;
         background: linear-gradient(90deg, var(--primary-color), #667eea);
     }
     
     .subject-card.teacher-subject {
         border-left: 4px solid #f59e0b;
         background: linear-gradient(to right, rgba(255, 251, 235, 0.4), #ffffff);
     }
     
     .subject-card.teacher-subject::before {
         background: linear-gradient(90deg, #f59e0b, #d97706);
     }
     
     .subject-card.teacher-subject:hover {
         border-color: #f59e0b;
         box-shadow: 0 8px 24px rgba(245, 158, 11, 0.2);
     }
     
     .subject-card.locked {
         background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
         border: 2px dashed #f59e0b;
         opacity: 0.9;
         cursor: pointer;
         position: relative;
         overflow: hidden;
     }
     
     .subject-card.locked::before {
         background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);
         height: 5px;
     }
     
     .subject-card.locked::after {
         content: '';
         position: absolute;
         top: 0;
         left: 0;
         right: 0;
         bottom: 0;
         background: repeating-linear-gradient(
             45deg,
             transparent,
             transparent 10px,
             rgba(245, 158, 11, 0.1) 10px,
             rgba(245, 158, 11, 0.1) 20px
         );
         pointer-events: none;
     }
     
     .subject-card.locked:hover {
         transform: translateY(-4px);
         box-shadow: 0 12px 24px rgba(245, 158, 11, 0.3);
         border-color: #d97706;
         border-style: solid;
     }
     
     .subject-card.locked .subject-icon {
         background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
         opacity: 0.8;
     }
     
     .subject-card.locked .subject-info h3 {
         color: #92400e;
         position: relative;
     }
     
     .subject-card.locked .subject-info h3::after {
         content: '🔒';
         margin-left: 0.5rem;
         font-size: 0.9em;
     }
     
     .subject-card.locked .subject-info p {
         color: #78350f;
     }
     
     .subject-card.locked .subject-stats {
         background: rgba(255, 255, 255, 0.6);
         border: 1px solid rgba(245, 158, 11, 0.3);
     }
     
     .subject-card.locked .stat-number {
         color: #92400e;
     }
     
     .subject-card.locked .stat-label {
         color: #78350f;
     }
     
     .subject-card.locked .progress-bar-container {
         background: rgba(245, 158, 11, 0.2);
     }
     
     .subject-card.locked .progress-bar {
         background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);
     }
     
     .subject-card.locked .progress-text {
         color: #92400e;
     }
     
     .subject-card:hover {
         transform: translateY(-4px);
         box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
         border-color: #667eea;
     }
     
     .subject-card.teacher-subject:hover {
         border-color: #f59e0b;
     }
    
    .subject-card-header {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .subject-icon {
        width: 56px;
        height: 56px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        color: white;
        background: linear-gradient(135deg, var(--primary-color), #667eea);
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.25);
    }
    
    .subject-card.teacher-subject .subject-icon {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.25);
    }
    
    .subject-info {
        flex: 1;
        min-width: 0;
    }
    
    .subject-info h3 {
        margin: 0 0 0.5rem 0;
        color: #1f2937;
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.3;
    }
    
    .subject-info p {
        margin: 0;
        color: #6b7280;
        font-size: 0.9rem;
        line-height: 1.5;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .subject-stats {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 0.75rem 1rem;
        background: #f8fafc;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
    }
    
    .subject-card.teacher-subject .subject-stats {
        background: rgba(255, 251, 235, 0.6);
        border-color: rgba(245, 158, 11, 0.2);
    }
    
    .stat-item {
        text-align: center;
        flex: 1;
    }
    
    .stat-number {
        font-size: 1.1rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 0.2rem;
        line-height: 1.2;
    }
    
    .stat-label {
        font-size: 0.75rem;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
    }
    
    .subject-progress {
        margin-top: auto;
    }
    
    .progress-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.5rem;
    }
    
    .progress-text {
        font-size: 0.85rem;
        color: #6b7280;
        font-weight: 600;
    }
    
    .progress-bar-container {
        background: #e5e7eb;
        height: 6px;
        border-radius: 3px;
        overflow: hidden;
    }
    
    .subject-card.teacher-subject .progress-bar-container {
        background: rgba(245, 158, 11, 0.2);
    }
    
    .progress-bar {
        height: 100%;
        background: linear-gradient(90deg, var(--primary-color), #667eea);
        border-radius: 3px;
        transition: width 0.6s ease;
        width: 0%;
    }
    
    .subject-card.teacher-subject .progress-bar {
        background: linear-gradient(90deg, #f59e0b, #d97706);
    }
    
    .subject-actions {
        display: flex;
        gap: 0.75rem;
    }
    
    .btn-view {
        flex: 1;
        padding: 0.75rem 1.5rem;
        background: var(--primary-color);
        color: white;
        border: none;
        border-radius: var(--radius);
        font-weight: 600;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        transition: all 0.3s ease;
    }
    
    .btn-view:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(102, 126, 234, 0.3);
        color: white;
        text-decoration: none;
    }
    
    .btn-locked {
        flex: 1;
        padding: 0.75rem 1.5rem;
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #f59e0b;
        border-radius: var(--radius);
        font-weight: 600;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .btn-locked:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(245, 158, 11, 0.3);
        color: #92400e;
        text-decoration: none;
        background: #fde68a;
    }
    
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #6b7280;
    }
    
    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1.5rem;
        opacity: 0.5;
    }
    
    .empty-state h3 {
        margin-bottom: 0.5rem;
        color: #374151;
        font-size: 1.5rem;
    }
    
    .empty-state p {
        margin-bottom: 2rem;
        font-size: 1.1rem;
    }
    
    .access-required {
        background: #fef3c7;
        border: 1px solid #f59e0b;
        border-radius: var(--radius);
        padding: 1.5rem;
        margin: 2rem 0;
        text-align: center;
    }
    
    .access-required h4 {
        color: #92400e;
        margin-bottom: 1rem;
        font-size: 1.25rem;
    }
    
    .access-required p {
        color: #92400e;
        margin-bottom: 1.5rem;
    }
    
    /* Mobile Responsive Design */
    @media (max-width: 1200px) {
        .subject-grid {
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        }
        
        .section-title h2 {
            font-size: 1.625rem;
        }
    }
    
    @media (max-width: 992px) {
        .materials-header {
            padding: 1.5rem;
        }
        
        .materials-title {
            font-size: 2rem;
        }
        
        .materials-subtitle {
            font-size: 1rem;
        }
        
        .section-header {
            padding: 1.25rem;
            gap: 1rem;
        }
        
        .section-icon {
            width: 56px;
            height: 56px;
            font-size: 1.5rem;
        }
        
        .section-badge {
            min-width: 48px;
            height: 48px;
            font-size: 1.25rem;
        }
        
        .section-title h2 {
            font-size: 1.5rem;
        }
        
        .subject-grid {
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1.25rem;
        }
        
        .subject-card {
            padding: 1.5rem;
        }
        
        .subject-icon {
            width: 70px;
            height: 70px;
            font-size: 2rem;
        }
        
        .subject-info h3 {
            font-size: 1.25rem;
        }
        
        .subject-info p {
            font-size: 0.9rem;
        }
    }
    
    @media (max-width: 768px) {
        .materials-header {
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }
        
        .materials-title {
            font-size: 1.75rem;
        }
        
        .materials-subtitle {
            font-size: 0.95rem;
        }
        
        .level-info {
            padding: 0.6rem 1.25rem;
            font-size: 0.9rem;
        }
        
        .subject-grid {
            grid-template-columns: 1fr;
            gap: 1.25rem;
        }
        
        .section-icon {
            width: 36px;
            height: 36px;
            font-size: 1.1rem;
        }
        
        .section-title h2 {
            font-size: 1.25rem;
        }
        
        .subject-card {
            padding: 1.25rem;
        }
        
        .subject-icon {
            width: 60px;
            height: 60px;
            font-size: 1.75rem;
        }
        
        .subject-info h3 {
            font-size: 1.2rem;
        }
        
        .subject-info p {
            font-size: 0.85rem;
        }
        
        .subject-stats {
            padding: 0.75rem;
        }
        
        .stat-number {
            font-size: 1.1rem;
        }
        
        .stat-label {
            font-size: 0.75rem;
        }
        
        .btn-view, .btn-locked {
            padding: 0.6rem 1.25rem;
            font-size: 0.9rem;
        }
    }
    
    @media (max-width: 576px) {
        .materials-header {
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .materials-title {
            font-size: 1.5rem;
        }
        
        .materials-subtitle {
            font-size: 0.9rem;
        }
        
        .level-info {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }
        
        .subject-grid {
            gap: 1rem;
            max-width: 100%;
            padding: 0 0.75rem;
        }
        
        .subject-card {
            padding: 1rem;
        }
        
        .subject-icon {
            width: 50px;
            height: 50px;
            font-size: 1.5rem;
        }
        
        .subject-info h3 {
            font-size: 1.1rem;
        }
        
        .subject-info p {
            font-size: 0.8rem;
        }
        
        .subject-stats {
            padding: 0.6rem;
        }
        
        .stat-number {
            font-size: 1rem;
        }
        
        .stat-label {
            font-size: 0.7rem;
        }
        
        .btn-view, .btn-locked {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }
        
        .empty-state {
            padding: 3rem 1rem;
        }
        
        .empty-state i {
            font-size: 3rem;
        }
        
        .empty-state h3 {
            font-size: 1.25rem;
        }
        
        .empty-state p {
            font-size: 1rem;
        }
    }
    
    @media (max-width: 480px) {
        .materials-header {
            padding: 0.75rem;
        }
        
        .materials-title {
            font-size: 1.25rem;
        }
        
        .materials-subtitle {
            font-size: 0.85rem;
        }
        
        .level-info {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        
        .subject-grid {
            gap: 0.75rem;
        }
        
        .section-header {
            padding: 1rem;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        
        .section-icon {
            width: 48px;
            height: 48px;
            font-size: 1.25rem;
        }
        
        .section-badge {
            min-width: 44px;
            height: 44px;
            font-size: 1.1rem;
        }
        
        .section-title h2 {
            font-size: 1.25rem;
        }
        
        .section-title p {
            font-size: 0.875rem;
        }
        
        .subject-card {
            padding: 0.75rem;
        }
        
        .subject-icon {
            width: 45px;
            height: 45px;
            font-size: 1.25rem;
        }
        
        .subject-info h3 {
            font-size: 1rem;
        }
        
        .subject-info p {
            font-size: 0.75rem;
        }
        
        .subject-stats {
            padding: 0.5rem;
        }
        
        .stat-number {
            font-size: 0.9rem;
        }
        
        .stat-label {
            font-size: 0.65rem;
        }
        
        .btn-view, .btn-locked {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        
        .empty-state {
            padding: 2rem 0.75rem;
        }
        
        .empty-state i {
            font-size: 2.5rem;
        }
        
        .empty-state h3 {
            font-size: 1.1rem;
        }
        
        .empty-state p {
            font-size: 0.9rem;
        }
    }
</style>

<!-- Materials Header -->
<div class="materials-header">
    <div class="materials-header-content">
        <h1 class="materials-title"><?php _e('materials', 'Materials'); ?></h1>
        <p class="materials-subtitle"><?php _e('explore_materials_subtitle', 'Explore all available learning materials for your educational level'); ?></p>
        <?php if ($educational_level_id && $educational_level_name): ?>
            <div class="level-info">
                <i class="fas fa-graduation-cap"></i>
                <span><?php _e('educational_level', 'Educational Level'); ?>: <?php echo htmlspecialchars($educational_level_name); ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($activated_packs) && !empty($subjects_with_chapters)): ?>
    <div class="access-required" style="margin-bottom: 2rem;">
        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
            <i class="fas fa-info-circle" style="font-size: 1.5rem; color: #92400e;"></i>
            <h4 style="margin: 0; color: #92400e; font-size: 1.25rem;"><?php _e('preview_mode', 'Preview Mode'); ?></h4>
        </div>
        <p style="color: #92400e; margin-bottom: 1rem;">
            <?php _e('preview_materials_message', 'You can preview all available materials below. Activate a learning pack to unlock full access to lessons and content.'); ?>
        </p>
        <a href="activate-pack.php" class="btn-locked" style="display: inline-flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-unlock"></i>
            <?php _e('activate_learning_pack', 'Activate Learning Pack'); ?>
        </a>
    </div>
<?php endif; ?>

 <?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
     <div class="filters-section" style="background: #fef3c7; border-color: #f59e0b; margin-bottom: 1rem; padding: 1.5rem; border-radius: var(--radius);">
         <h3 style="margin: 0 0 1rem 0; color: #92400e;">🐛 Debug Information</h3>
         <div style="font-family: monospace; font-size: 0.85rem; color: #78350f;">
             <div style="background: white; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; border: 2px solid #f59e0b;">
                 <h4 style="margin: 0 0 0.5rem 0; color: #92400e;">📊 Quick Summary</h4>
                 <p style="margin: 0.25rem 0;"><strong>Total Accessible Subjects:</strong> <?php echo count(array_filter($subjects_with_chapters, fn($swc) => $swc['has_access'])); ?> / <?php echo count($subjects_with_chapters); ?></p>
                 <p style="margin: 0.25rem 0;"><strong>Total Accessible Chapters:</strong> <?php 
                     $total_accessible = 0;
                     foreach ($subjects_with_chapters as $swc) {
                         $total_accessible += $swc['accessible_chapters_count'] ?? 0;
                     }
                     echo $total_accessible;
                 ?></p>
                 <p style="margin: 0.25rem 0;"><strong>Packs with chapters_included:</strong> <?php 
                     $packs_with_chapters = 0;
                     if (!empty($debug_info['packs'])) {
                         foreach ($debug_info['packs'] as $pack) {
                             if (!empty($pack['chapters_parsed'])) {
                                 $packs_with_chapters++;
                             }
                         }
                     }
                     echo $packs_with_chapters;
                 ?></p>
                 <p style="margin: 0.25rem 0;"><strong>Packs with subjects_included:</strong> <?php 
                     $packs_with_subjects = 0;
                     if (!empty($debug_info['packs'])) {
                         foreach ($debug_info['packs'] as $pack) {
                             if (!empty($pack['subjects_parsed'])) {
                                 $packs_with_subjects++;
                             }
                         }
                     }
                     echo $packs_with_subjects;
                 ?></p>
             </div>
             <p><strong>Student ID:</strong> <?php echo $user_id; ?></p>
             <p><strong>Educational Level ID:</strong> <?php echo $educational_level_id ?? 'None'; ?></p>
             <p><strong>Activated Packs Found:</strong> <?php echo isset($debug_info['packs_found']) ? $debug_info['packs_found'] : 0; ?></p>
             <p><strong>Subject IDs from packs (direct):</strong> <?php 
                 $direct_subjects = [];
                 if (!empty($debug_info['packs'])) {
                     foreach ($debug_info['packs'] as $pack) {
                         if (!empty($pack['subjects_parsed'])) {
                             $direct_subjects = array_merge($direct_subjects, $pack['subjects_parsed']);
                         }
                     }
                 }
                 $direct_subjects = array_unique($direct_subjects);
                 echo !empty($direct_subjects) ? implode(', ', $direct_subjects) : 'None'; 
             ?></p>
             <p><strong>Subject IDs (after derivation from chapters):</strong> <?php echo !empty($student_subject_ids) ? implode(', ', $student_subject_ids) : 'None'; ?></p>
             <p><strong>Chapter IDs from packs:</strong> <?php echo !empty($student_chapter_ids) ? implode(', ', $student_chapter_ids) : 'None'; ?></p>
             <?php if (!empty($debug_info['derived_subjects'])): ?>
                 <p><strong>Derived Subjects (from chapters):</strong> 
                     <?php foreach ($debug_info['derived_subjects'] as $ds): ?>
                         <br>&nbsp;&nbsp;Subject ID <?php echo $ds['subject_id']; ?> (from Chapter ID <?php echo $ds['derived_from_chapter_id']; ?>: <?php echo htmlspecialchars($ds['chapter_name']); ?>)
                     <?php endforeach; ?>
                 </p>
             <?php endif; ?>
             <p><strong>Filtering Method:</strong> <?php echo !empty($student_chapter_ids) ? 'By Chapters' : (!empty($student_subject_ids) ? 'By Subjects' : 'None'); ?></p>
             <p><strong>Total Subjects Loaded:</strong> <?php echo count($subjects); ?></p>
             <p><strong>Subjects with Chapters:</strong> <?php echo count($subjects_with_chapters); ?></p>
             <?php if (!empty($subjects_with_chapters)): ?>
                 <details style="margin-top: 1rem;">
                     <summary style="cursor: pointer; font-weight: bold; color: #92400e;">Subject Access Details (Click to expand)</summary>
                     <div style="margin-top: 0.5rem;">
                         <?php foreach ($subjects_with_chapters as $swc): ?>
                             <div style="background: white; padding: 0.75rem; margin: 0.5rem 0; border-radius: 4px; border: 1px solid #d1d5db;">
                                 <strong><?php echo htmlspecialchars($swc['subject']['name']); ?></strong> (ID: <?php echo $swc['subject']['id']; ?>)<br>
                                 <span style="color: <?php echo $swc['has_access'] ? '#059669' : '#dc2626'; ?>;">
                                     Access: <?php echo $swc['has_access'] ? '✅ YES' : '❌ NO'; ?>
                                 </span><br>
                                 <span>Total Chapters: <?php echo $swc['total_chapters_count'] ?? count($swc['chapters']); ?></span><br>
                                 <span>Accessible Chapters: <?php echo $swc['accessible_chapters_count'] ?? 0; ?></span>
                                 <?php if (!empty($swc['chapters'])): ?>
                                     <ul style="margin: 0.5rem 0 0 1.5rem; padding: 0;">
                                         <?php foreach ($swc['chapters'] as $ch): ?>
                                             <li>
                                                 Chapter <?php echo $ch['id']; ?>: <?php echo htmlspecialchars($ch['name']); ?>
                                                 <strong style="color: <?php echo !empty($ch['has_access']) ? '#059669' : '#dc2626'; ?>;">
                                                     (<?php echo !empty($ch['has_access']) ? 'Unlocked' : 'Locked'; ?>)
                                                 </strong>
                                             </li>
                                         <?php endforeach; ?>
                                     </ul>
                                 <?php endif; ?>
                             </div>
                         <?php endforeach; ?>
                     </div>
                 </details>
             <?php endif; ?>
             <?php if (isset($debug_info['packs'])): ?>
                 <details style="margin-top: 1rem;">
                     <summary style="cursor: pointer; font-weight: bold; color: #92400e;">Pack Details (Click to expand)</summary>
                     <pre style="background: white; padding: 1rem; border-radius: 4px; margin-top: 0.5rem; overflow: auto; max-height: 400px; border: 1px solid #d1d5db; font-size: 0.75rem;"><?php echo htmlspecialchars(json_encode($debug_info, JSON_PRETTY_PRINT)); ?></pre>
                 </details>
             <?php endif; ?>
             <p style="margin-top: 1rem; font-size: 0.75rem; color: #92400e;"><em>Check server error logs for more detailed information.</em></p>
         </div>
     </div>
 <?php endif; ?>

 <?php if (empty($educational-platform_subjects_with_chapters) && empty($teachers_with_subjects)): ?>
    <div class="empty-state">
        <i class="fas fa-book-open"></i>
        <h3><?php _e('no_materials_available', 'No Materials Available'); ?></h3>
        <p><?php _e('no_materials_for_level', 'No materials are currently available for your educational level.'); ?></p>
        <?php if (empty($activated_packs)): ?>
            <a href="activate-pack.php" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                <?php _e('activate_learning_pack', 'Activate Learning Pack'); ?>
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>
    
    <?php
    // Combine all subjects (academy + teacher) into one list
    $all_subjects = [];
    
    // Add academy subjects
    foreach ($educational-platform_subjects_with_chapters as $subject_data) {
        $all_subjects[] = $subject_data;
    }
    
    // Add teacher subjects (flatten the teacher structure)
    foreach ($teachers_with_subjects as $teacher_data) {
        foreach ($teacher_data['subjects'] as $subject_data) {
            $all_subjects[] = $subject_data;
        }
    }
    
    // Separate all subjects into locked and unlocked
    $locked_subjects = array_filter($all_subjects, function($subject_data) {
        return empty($subject_data['has_access']);
    });
    $unlocked_subjects = array_filter($all_subjects, function($subject_data) {
        return !empty($subject_data['has_access']);
    });
    ?>
    
    <!-- Section 1: Unlocked Courses (Shown First) -->
    <?php if (!empty($unlocked_subjects)): ?>
    <div class="materials-section">
        <div class="section-header unlocked">
            <div class="section-icon unlocked">
                <i class="fas fa-unlock"></i>
            </div>
            <div class="section-title">
                <h2><?php _e('unlocked_courses', 'Unlocked Courses'); ?></h2>
                <p><?php _e('unlocked_courses_description', 'Your available courses ready to learn'); ?></p>
            </div>
            <div class="section-badge unlocked-badge">
                <span><?php echo count($unlocked_subjects); ?></span>
            </div>
        </div>
        
        <div class="subject-grid">
            <?php foreach ($unlocked_subjects as $subject_data): ?>
                <?php 
                // Determine if it's a teacher subject for styling
                $is_teacher = ($subject_data['subject_type'] ?? '') === 'teacher';
                render_subject_card($subject_data, $subject_progress_stats, $is_rtl, $is_teacher); 
                ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Section 2: Locked Courses (Shown After Unlocked) -->
    <?php if (!empty($locked_subjects)): ?>
    <div class="materials-section">
        <div class="section-header locked">
            <div class="section-icon locked">
                <i class="fas fa-lock"></i>
            </div>
            <div class="section-title">
                <h2><?php _e('locked_courses', 'Locked Courses'); ?></h2>
                <p><?php _e('locked_courses_description', 'Activate a learning pack to unlock these courses'); ?></p>
            </div>
            <div class="section-badge locked-badge">
                <span><?php echo count($locked_subjects); ?></span>
            </div>
        </div>
        
        <div class="subject-grid">
            <?php foreach ($locked_subjects as $subject_data): ?>
                <?php 
                // Determine if it's a teacher subject for styling
                $is_teacher = ($subject_data['subject_type'] ?? '') === 'teacher';
                render_subject_card($subject_data, $subject_progress_stats, $is_rtl, $is_teacher); 
                ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
<?php endif; ?>

<script>
    // Add smooth hover effects
    document.querySelectorAll('.subject-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-4px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
</script>

<?php include 'includes/student_footer.php'; ?>
