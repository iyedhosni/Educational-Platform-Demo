<?php
/**
 * API endpoint for searching courses, lessons, chapters, and subjects
 */
require_once '../../config/config.php';
require_login('student');

header('Content-Type: application/json');

$user_id = (int)$_SESSION['user_id'];
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($query) || strlen($query) < 2) {
    echo json_encode(['success' => true, 'results' => []]);
    exit;
}

try {
    // Get student's activated packs to filter accessible content
    $packs = $db->fetchAll("
        SELECT DISTINCT p.id, p.subjects_included, p.chapters_included
        FROM packs p 
        JOIN pack_codes pc ON p.id = pc.pack_id 
        WHERE pc.used_by = ? AND pc.is_used = 1
    ", [$user_id]);
    
    $student_subject_ids = [];
    $student_chapter_ids = [];
    
    foreach ($packs as $pack) {
        // Parse chapters_included
        if (!empty($pack['chapters_included'])) {
            $chapters = json_decode($pack['chapters_included'], true);
            if (is_array($chapters)) {
                foreach ($chapters as $ch_id) {
                    $ch_id_int = (int)$ch_id;
                    if ($ch_id_int > 0 && !in_array($ch_id_int, $student_chapter_ids)) {
                        $student_chapter_ids[] = $ch_id_int;
                    }
                }
            }
        }
        
        // Parse subjects_included
        if (!empty($pack['subjects_included'])) {
            $subjects = json_decode($pack['subjects_included'], true);
            if (is_array($subjects)) {
                foreach ($subjects as $sub_id) {
                    $sub_id_int = (int)$sub_id;
                    if ($sub_id_int > 0 && !in_array($sub_id_int, $student_subject_ids)) {
                        $student_subject_ids[] = $sub_id_int;
                    }
                }
            }
        }
    }
    
    $student_subject_ids = array_unique($student_subject_ids);
    $student_chapter_ids = array_unique($student_chapter_ids);
    
    $results = [];
    $search_term = '%' . addcslashes($query, '%_') . '%';
    
    // Search subjects
    if (!empty($student_subject_ids)) {
        $subject_placeholders = str_repeat('?,', count($student_subject_ids) - 1) . '?';
        $subjects = $db->fetchAll("
            SELECT 
                s.id,
                s.name as title,
                s.description,
                'subject' as type,
                s.color_code as color,
                CONCAT('subject.php?id=', s.id) as url
            FROM subjects s
            WHERE s.is_active = 1 
              AND s.id IN ($subject_placeholders)
              AND (s.name LIKE ? OR s.description LIKE ?)
            ORDER BY s.name
            LIMIT 5
        ", array_merge($student_subject_ids, [$search_term, $search_term]));
        
        $results = array_merge($results, $subjects);
    }
    
    // Get accessible chapter IDs
    $accessible_chapter_ids = [];
    if (!empty($student_chapter_ids)) {
        $accessible_chapter_ids = $student_chapter_ids;
    } elseif (!empty($student_subject_ids)) {
        $subject_placeholders = str_repeat('?,', count($student_subject_ids) - 1) . '?';
        $chapters = $db->fetchAll("
            SELECT DISTINCT ch.id
            FROM chapters ch
            WHERE ch.is_active = 1 AND ch.subject_id IN ($subject_placeholders)
        ", $student_subject_ids);
        $accessible_chapter_ids = array_column($chapters, 'id');
    }
    
    // Search chapters
    if (!empty($accessible_chapter_ids)) {
        $chapter_placeholders = str_repeat('?,', count($accessible_chapter_ids) - 1) . '?';
        $chapters = $db->fetchAll("
            SELECT 
                ch.id,
                ch.name as title,
                ch.description,
                'chapter' as type,
                s.color_code as color,
                CONCAT('subject-lessons.php?subject=', s.id, '&chapter=', ch.id) as url,
                s.name as subject_name,
                s.id as subject_id
            FROM chapters ch
            JOIN subjects s ON ch.subject_id = s.id
            WHERE ch.is_active = 1 
              AND ch.id IN ($chapter_placeholders)
              AND (ch.name LIKE ? OR ch.description LIKE ?)
            ORDER BY ch.name
            LIMIT 8
        ", array_merge($accessible_chapter_ids, [$search_term, $search_term]));
        
        foreach ($chapters as &$chapter) {
            $chapter['title'] = $chapter['title'] . ' (' . $chapter['subject_name'] . ')';
        }
        unset($chapter);
        
        $results = array_merge($results, $chapters);
    }
    
    // Search courses/lessons
    if (!empty($accessible_chapter_ids)) {
        $course_placeholders = str_repeat('?,', count($accessible_chapter_ids) - 1) . '?';
        $courses = $db->fetchAll("
            SELECT 
                c.id,
                c.title,
                c.description,
                c.content_type,
                'course' as type,
                s.color_code as color,
                CONCAT('subject-lessons.php?subject=', s.id, '&chapter=', ch.id) as url,
                s.name as subject_name,
                ch.name as chapter_name,
                ch.id as chapter_id
            FROM courses c
            JOIN chapters ch ON c.chapter_id = ch.id
            JOIN subjects s ON ch.subject_id = s.id
            WHERE c.is_active = 1 
              AND ch.id IN ($course_placeholders)
              AND (c.title LIKE ? OR c.description LIKE ?)
            ORDER BY c.title
            LIMIT 15
        ", array_merge($accessible_chapter_ids, [$search_term, $search_term]));
        
        foreach ($courses as &$course) {
            $course['title'] = $course['title'] . ' - ' . $course['chapter_name'] . ' (' . $course['subject_name'] . ')';
        }
        unset($course);
        
        $results = array_merge($results, $courses);
    }
    
    // Sort results by type priority: subjects first, then chapters, then courses
    usort($results, function($a, $b) {
        $priority = ['subject' => 1, 'chapter' => 2, 'course' => 3];
        $aPriority = $priority[$a['type']] ?? 99;
        $bPriority = $priority[$b['type']] ?? 99;
        if ($aPriority !== $bPriority) {
            return $aPriority - $bPriority;
        }
        return strcasecmp($a['title'], $b['title']);
    });
    
    // Limit total results but keep good distribution
    $results = array_slice($results, 0, 20);
    
    echo json_encode([
        'success' => true,
        'results' => $results,
        'query' => $query
    ]);
    
} catch (Exception $e) {
    error_log("Search error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Search failed',
        'results' => []
    ]);
}
?>

