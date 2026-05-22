<?php

if (!function_exists('get_subject_details')) {
    /**
     * Fetch subject details with level name.
     */
    function get_subject_details($db, int $subject_id): ?array
    {
        try {
            return $db->fetchOne(
                "SELECT s.*, l.name as level_name
                 FROM subjects s
                 JOIN levels l ON s.level_id = l.id
                 WHERE s.id = ? AND s.is_active = 1",
                [$subject_id]
            );
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('get_subject_chapters')) {
    /**
     * Fetch active chapters for a subject and whether the student has access.
     *
     * Each chapter array will contain:
     * - has_access (bool)
     */
    function get_subject_chapters($db, int $subject_id, int $user_id): array
    {
        // Store debug info globally for display
        global $debug_subject_chapters;
        if (!isset($debug_subject_chapters)) {
            $debug_subject_chapters = [];
        }
        
        $debug_info = [
            'function' => 'get_subject_chapters',
            'subject_id_requested' => $subject_id,
            'user_id' => $user_id,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        try {
            // Get student's activated packs with their subjects and chapters
            $packs = $db->fetchAll("
                SELECT DISTINCT p.id, p.subjects_included, p.chapters_included
                FROM packs p 
                JOIN pack_codes pc ON p.id = pc.pack_id 
                WHERE pc.used_by = ? AND pc.is_used = 1
            ", [$user_id]);
            
            $debug_info['packs_found'] = count($packs);
            
            // Parse chapters_included and subjects_included from packs
            $student_chapter_ids = [];
            $student_subject_ids = [];
            
            foreach ($packs as $pack) {
                // Parse chapters_included (takes precedence for filtering)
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
                        foreach ($subjects as $subj_id) {
                            $subj_id_int = (int)$subj_id;
                            if ($subj_id_int > 0 && !in_array($subj_id_int, $student_subject_ids)) {
                                $student_subject_ids[] = $subj_id_int;
                            }
                        }
                    }
                }
            }
            
            // Verify the subject_id parameter
            $debug_info['subject_id_parameter'] = $subject_id;
            $debug_info['subject_id_type'] = gettype($subject_id);
            $debug_info['subject_id_intval'] = (int)$subject_id;
            
            // CRITICAL: Re-cast subject_id to ensure it hasn't been modified by any loops above
            // This prevents variable shadowing issues from foreach loops
            $subject_id = (int)$subject_id;
            
            // First, let's verify what chapters exist in the database for this subject (simple query)
            // Use explicit type casting to ensure we're comparing integers
            $subject_id_int = $subject_id;
            $all_chapters_for_subject = $db->fetchAll("SELECT id, subject_id, name FROM chapters WHERE subject_id = ? AND is_active = 1", [$subject_id_int]);
            $debug_info['chapters_in_db_for_subject'] = $all_chapters_for_subject;
            $debug_info['simple_query_result_count'] = count($all_chapters_for_subject);
            $debug_info['query_parameter_used'] = $subject_id_int;
            
            // Also test with a direct query to see ALL chapters and their subject_ids
            $all_chapters_test = $db->fetchAll("SELECT id, subject_id, name FROM chapters WHERE is_active = 1 ORDER BY subject_id, id");
            $debug_info['all_chapters_in_db'] = $all_chapters_test;
            
            // Verify no chapters from other subjects are being returned
            $wrong_chapters_in_simple_query = array_filter($all_chapters_for_subject, function($ch) use ($subject_id_int) {
                return (int)$ch['subject_id'] !== $subject_id_int;
            });
            $debug_info['wrong_chapters_in_simple_query'] = array_values($wrong_chapters_in_simple_query);
            
            // Get all chapters for the subject - use a simpler approach first, then add aggregations
            // First get basic chapter info - use explicit integer casting
            $basic_chapters = $db->fetchAll(
                "SELECT id, subject_id, name, description, order_index, is_active, created_at 
                 FROM chapters 
                 WHERE subject_id = ? AND is_active = 1 
                 ORDER BY order_index, name",
                [$subject_id_int]
            );
            
            // Verify all returned chapters belong to the correct subject
            $wrong_chapters_in_basic = [];
            foreach ($basic_chapters as $bc) {
                $bc_subject_id = isset($bc['subject_id']) ? (int)$bc['subject_id'] : null;
                if ($bc_subject_id !== $subject_id_int) {
                    $wrong_chapters_in_basic[] = $bc;
                    error_log("CRITICAL ERROR: Basic query returned chapter ID {$bc['id']} with subject_id {$bc_subject_id} when querying for subject_id {$subject_id_int}");
                }
            }
            $debug_info['wrong_chapters_in_basic_query'] = $wrong_chapters_in_basic;
            
            $debug_info['basic_chapters_query_count'] = count($basic_chapters);
            $debug_info['basic_chapters'] = [];
            foreach ($basic_chapters as $bc) {
                $debug_info['basic_chapters'][] = [
                    'id' => $bc['id'],
                    'subject_id' => $bc['subject_id'],
                    'name' => $bc['name']
                ];
            }
            
            // Now get lesson counts for each chapter separately to avoid JOIN issues
            $chapters = [];
            foreach ($basic_chapters as $chapter) {
                $chapter_id = (int)$chapter['id'];
                
                // Get lesson counts
                $lesson_stats = $db->fetchOne(
                    "SELECT 
                        COUNT(*) as lesson_count,
                        SUM(CASE WHEN content_structure = 'course' THEN 1 ELSE 0 END) as course_count,
                        SUM(CASE WHEN content_structure = 'exercise' THEN 1 ELSE 0 END) as exercise_count
                     FROM courses 
                     WHERE chapter_id = ? AND is_active = 1",
                    [$chapter_id]
                );
                
                $chapter['lesson_count'] = (int)($lesson_stats['lesson_count'] ?? 0);
                $chapter['course_count'] = (int)($lesson_stats['course_count'] ?? 0);
                $chapter['exercise_count'] = (int)($lesson_stats['exercise_count'] ?? 0);
                
                $chapters[] = $chapter;
            }
            
            $debug_info['final_chapters_before_access_check'] = [];
            foreach ($chapters as $ch) {
                $debug_info['final_chapters_before_access_check'][] = [
                    'id' => $ch['id'],
                    'subject_id' => $ch['subject_id'],
                    'name' => $ch['name']
                ];
            }
            
            // Safety check: Verify all chapters belong to the correct subject
            $chapters_before_count = count($chapters);
            $wrong_subject_chapters = [];
            foreach ($chapters as $ch) {
                if (!isset($ch['subject_id']) || (int)$ch['subject_id'] !== $subject_id_int) {
                    $wrong_subject_chapters[] = $ch;
                    error_log("ERROR: Chapter ID {$ch['id']} has subject_id " . ($ch['subject_id'] ?? 'NULL') . " but requested subject_id is {$subject_id_int}");
                }
            }
            
            // Filter out any chapters that don't match (shouldn't happen with simple query, but safety check)
            $chapters = array_filter($chapters, function($ch) use ($subject_id_int) {
                return isset($ch['subject_id']) && (int)$ch['subject_id'] === $subject_id_int;
            });
            $chapters = array_values($chapters); // Re-index array
            
            $debug_info['chapters_before_filter_count'] = $chapters_before_count;
            $debug_info['chapters_after_filter_count'] = count($chapters);
            $debug_info['chapters_filtered_out'] = $chapters_before_count - count($chapters);
            $debug_info['wrong_subject_chapters'] = $wrong_subject_chapters;
            
            // Debug logging
            error_log("get_subject_chapters - Subject ID: $subject_id_int, Chapters found: " . count($chapters));
            foreach ($chapters as $ch) {
                error_log("  Chapter ID: {$ch['id']}, Name: {$ch['name']}, Subject ID: {$ch['subject_id']}");
            }
            
            if (!empty($wrong_subject_chapters)) {
                error_log("ERROR: Found " . count($wrong_subject_chapters) . " chapters with wrong subject_id!");
            }
            
            // Check if the subject itself has access (from subjects_included)
            $subject_in_pack = in_array($subject_id_int, $student_subject_ids);
            
            // Determine access for each chapter
            foreach ($chapters as &$chapter) {
                $has_access = false;
                
                if ($subject_in_pack) {
                    // Subject is in subjects_included
                    if (!empty($student_chapter_ids)) {
                        // If chapters_included is specified, check if this subject has any chapters in the list
                        $subject_has_chapters_in_list = false;
                        foreach ($chapters as $ch) {
                            if (in_array((int)$ch['id'], $student_chapter_ids)) {
                                $subject_has_chapters_in_list = true;
                                break;
                            }
                        }
                        
                        if ($subject_has_chapters_in_list) {
                            // This subject has chapters in chapters_included - only show those chapters
                            $has_access = in_array((int)$chapter['id'], $student_chapter_ids);
                        } else {
                            // This subject is in subjects_included but has NO chapters in chapters_included
                            // Grant access to ALL chapters (subject is in pack, so all chapters accessible)
                            $has_access = true;
                        }
                    } else {
                        // No chapters_included specified - subject gets access to ALL its chapters
                        $has_access = true;
                    }
                } else {
                    // Subject is NOT in subjects_included - NO ACCESS (even if it has chapters in chapters_included)
                    $has_access = false;
                }
                
                $chapter['has_access'] = $has_access ? 1 : 0;
            }
            unset($chapter);
            
            $debug_info['final_chapters_count'] = count($chapters);
            $debug_info['success'] = true;
            
            // Store debug info (use original parameter for key, but we've verified it's correct)
            $debug_subject_chapters[$subject_id_int] = $debug_info;
            
            return $chapters;
        } catch (Exception $e) {
            $debug_info['error'] = $e->getMessage();
            $debug_info['success'] = false;
            $subject_id_for_debug = isset($subject_id_int) ? $subject_id_int : (int)$subject_id;
            $debug_subject_chapters[$subject_id_for_debug] = $debug_info;
            error_log("Error in get_subject_chapters: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return [];
        }
    }
}

if (!function_exists('get_chapter_details')) {
    /**
     * Return a single chapter record from a list, matched by id.
     */
    function get_chapter_details(array $chapters, int $chapter_id): ?array
    {
        foreach ($chapters as $chapter) {
            if ((int)$chapter['id'] === $chapter_id) {
                return $chapter;
            }
        }

        return null;
    }
}

if (!function_exists('get_chapter_lessons')) {
    /**
     * Fetch lessons for a chapter, including access flag based on pack access.
     */
    function get_chapter_lessons($db, int $subject_id, int $chapter_id, int $user_id): array
    {
        try {
            // Get student's activated packs with their subjects and chapters
            $packs = $db->fetchAll("
                SELECT DISTINCT p.id, p.subjects_included, p.chapters_included
                FROM packs p 
                JOIN pack_codes pc ON p.id = pc.pack_id 
                WHERE pc.used_by = ? AND pc.is_used = 1
            ", [$user_id]);
            
            // Parse chapters_included and subjects_included from packs
            $student_chapter_ids = [];
            $student_subject_ids = [];
            
            foreach ($packs as $pack) {
                // Parse chapters_included (takes precedence for filtering)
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
                
                // Parse subjects_included (always parse, but only use if no chapters_included)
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
            
            // Check if the subject itself has access (from subjects_included)
            $subject_in_pack = in_array($subject_id, $student_subject_ids);
            
            // Determine if student has access to this chapter
            $has_access = false;
            
            if ($subject_in_pack) {
                // Subject is in subjects_included
                if (!empty($student_chapter_ids)) {
                    // If chapters_included is specified, check if this subject has any chapters in the list
                    // First, check if this specific chapter is in chapters_included
                    $chapter_in_list = in_array($chapter_id, $student_chapter_ids);
                    
                    // Get all chapters for this subject to check if subject has any chapters in chapters_included
                    $subject_chapters = $db->fetchAll("SELECT id FROM chapters WHERE subject_id = ? AND is_active = 1", [$subject_id]);
                    $subject_has_chapters_in_list = false;
                    foreach ($subject_chapters as $ch) {
                        if (in_array((int)$ch['id'], $student_chapter_ids)) {
                            $subject_has_chapters_in_list = true;
                            break;
                        }
                    }
                    
                    if ($subject_has_chapters_in_list) {
                        // This subject has chapters in chapters_included - only this chapter if it's in the list
                        $has_access = $chapter_in_list;
                    } else {
                        // This subject is in subjects_included but has NO chapters in chapters_included
                        // Grant access to ALL chapters (subject is in pack, so all chapters accessible)
                        $has_access = true;
                    }
                } else {
                    // No chapters_included specified - subject gets access to ALL its chapters
                    $has_access = true;
                }
            } else {
                // Subject is NOT in subjects_included - NO ACCESS (even if it has chapters in chapters_included)
                $has_access = false;
            }
            
            // Get all lessons for the chapter along with progress data
            $lessons = $db->fetchAll(
                "SELECT 
                    c.*,
                    COALESCE(sp.status, 'not_started') as progress_status,
                    COALESCE(sp.progress_percentage, 0) as progress_percentage,
                    COALESCE(sp.time_spent_minutes, 0) as time_spent_minutes,
                    sp.last_accessed_at,
                    sp.completed_at
                 FROM courses c
                 LEFT JOIN student_progress sp ON sp.course_id = c.id AND sp.student_id = ?
                 WHERE c.chapter_id = ? AND c.is_active = 1
                 ORDER BY c.content_structure, c.order_index, c.title",
                [$user_id, $chapter_id]
            );
            
            // Add has_access flag to each lesson
            foreach ($lessons as &$lesson) {
                $lesson['has_access'] = $has_access ? 1 : 0;
                $lesson['progress_status'] = $lesson['progress_status'] ?? 'not_started';
                $lesson['progress_percentage'] = isset($lesson['progress_percentage']) ? (float)$lesson['progress_percentage'] : 0.0;
                $lesson['time_spent_minutes'] = isset($lesson['time_spent_minutes']) ? (int)$lesson['time_spent_minutes'] : 0;
            }
            unset($lesson);
            
            return $lessons;
        } catch (Exception $e) {
            error_log("Error in get_chapter_lessons: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('group_lessons_by_structure')) {
    /**
     * Group lessons by their content_structure.
     *
     * @return array{course: array<int, array>, exercise: array<int, array>}
     */
    function group_lessons_by_structure(array $lessons): array
    {
        $grouped = [
            'course' => [],
            'exercise' => [],
        ];

        foreach ($lessons as $lesson) {
            $structure = $lesson['content_structure'] ?? 'course';
            if (!isset($grouped[$structure])) {
                $grouped[$structure] = [];
            }
            $grouped[$structure][] = $lesson;
        }

        return $grouped;
    }
}

if (!function_exists('student_has_chapter_access')) {
    function student_has_chapter_access(array $chapter): bool
    {
        return !empty($chapter['has_access']);
    }
}

if (!function_exists('is_alternative_teacher_subject')) {
    /**
     * Check if a subject is an alternative teacher subject (created via lessons-by-teacher.php)
     */
    function is_alternative_teacher_subject($db, int $subject_id): bool
    {
        try {
            $result = $db->fetchOne(
                "SELECT COUNT(*) as count FROM teacher_subjects WHERE subject_id = ?",
                [$subject_id]
            );
            return ($result['count'] ?? 0) > 0;
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('has_alternative_teacher_access')) {
    /**
     * Check if student has access to alternative teacher subjects through their pack
     */
    function has_alternative_teacher_access($db, int $user_id, int $subject_id): bool
    {
        try {
            // Check if student's pack includes this subject
            $packs = $db->fetchAll("
                SELECT p.subjects_included
                FROM packs p 
                JOIN pack_codes pc ON p.id = pc.pack_id 
                WHERE pc.used_by = ? AND pc.is_used = 1
            ", [$user_id]);
            
            foreach ($packs as $pack) {
                $subjects = json_decode($pack['subjects_included'], true);
                if (is_array($subjects) && in_array($subject_id, $subjects)) {
                    // Check if subject is in teacher_subjects (alternative teacher subject)
                    $is_teacher_subject = is_alternative_teacher_subject($db, $subject_id);
                    if ($is_teacher_subject) {
                        return true;
                    }
                }
            }
            return false;
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('get_subject_teacher_info')) {
    /**
     * Get teacher information for a subject
     */
    function get_subject_teacher_info($db, int $subject_id): ?array
    {
        try {
            return $db->fetchOne("
                SELECT u.full_name, u.id as teacher_id
                FROM teacher_subjects ts
                JOIN users u ON ts.teacher_id = u.id
                WHERE ts.subject_id = ?
                LIMIT 1
            ", [$subject_id]);
        } catch (Exception $e) {
            return null;
        }
    }
}


