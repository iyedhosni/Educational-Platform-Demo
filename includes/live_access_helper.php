<?php

/**
 * Helper functions for live session access control
 */

function canAccessLive($student_id, $live_id) {
    global $db;
    
    try {
        // 1. Get live session details
        $live = $db->fetchOne("SELECT * FROM lives WHERE id = ?", [$live_id]);
        if (!$live) {
            return false;
        }
        
        // 2. Get student's activated packs with live sessions enabled
        $packs = $db->fetchAll("SELECT DISTINCT p.*, pc.used_at as activated_at 
                               FROM packs p 
                               JOIN pack_codes pc ON p.id = pc.pack_id 
                               WHERE pc.used_by = ? AND pc.is_used = 1 AND p.enable_live_session = 1", 
                               [$student_id]);
        
        // 3. Check if student has access to the level
        $validPacks = array_filter($packs, function($p) use ($live) {
            return $p['level_id'] == $live['level_id'];
        });
        
        if (empty($validPacks)) {
            return false;
        }
        
        // 4. If subject specified, check subject access
        if ($live['subject_id']) {
            $hasSubjectAccess = false;
            foreach ($validPacks as $pack) {
                $subjects = json_decode($pack['subjects_included'], true);
                if (is_array($subjects) && in_array($live['subject_id'], $subjects)) {
                    $hasSubjectAccess = true;
                    break;
                }
            }
            return $hasSubjectAccess;
        }
        
        // 5. Level access only (no specific subject)
        return !empty($validPacks);
        
    } catch (Exception $e) {
        error_log("Error checking live access: " . $e->getMessage());
        return false;
    }
}

function logLiveAttendance($student_id, $live_id) {
    global $db;
    
    try {
        $db->query("INSERT INTO live_attendance (live_id, student_id, joined_at)
                    VALUES (?, ?, NOW())
                    ON DUPLICATE KEY UPDATE 
                    left_at = NULL, 
                    duration_minutes = duration_minutes + 1",
                   [$live_id, $student_id]);
    } catch (Exception $e) {
        error_log("Error logging attendance: " . $e->getMessage());
    }
}

function getLiveAccessRequirements($live_id) {
    global $db;
    
    try {
        $live = $db->fetchOne("SELECT l.*, lv.name as level_name, s.name as subject_name
                              FROM lives l 
                              JOIN levels lv ON l.level_id = lv.id 
                              LEFT JOIN subjects s ON l.subject_id = s.id 
                              WHERE l.id = ?", [$live_id]);
        
        if (!$live) {
            return null;
        }
        
        $requirements = [
            'level' => $live['level_name'],
            'subject' => $live['subject_name'] ?: 'Any subject',
            'pack_required' => true,
            'live_sessions_enabled' => true
        ];
        
        return $requirements;
        
    } catch (Exception $e) {
        error_log("Error getting access requirements: " . $e->getMessage());
        return null;
    }
}

function isLiveSessionActive($live_id) {
    global $db;
    
    try {
        $live = $db->fetchOne("SELECT scheduled_at, duration_minutes, status FROM lives WHERE id = ?", [$live_id]);
        if (!$live) {
            return false;
        }
        
        $now = time();
        $startTime = strtotime($live['scheduled_at']);
        $endTime = $startTime + ($live['duration_minutes'] * 60);
        
        // Allow joining 10 minutes before start
        $joinTime = $startTime - (10 * 60);
        
        return $now >= $joinTime && $now <= $endTime;
        
    } catch (Exception $e) {
        error_log("Error checking live session status: " . $e->getMessage());
        return false;
    }
}

function getEligibleStudentsCount($live_id) {
    global $db;
    
    try {
        $live = $db->fetchOne("SELECT level_id, subject_id FROM lives WHERE id = ?", [$live_id]);
        if (!$live) {
            return 0;
        }
        
        // Get all students with activated packs that have live sessions enabled for this level
        $query = "SELECT COUNT(DISTINCT pc.used_by) as count
                  FROM pack_codes pc
                  JOIN packs p ON pc.pack_id = p.id
                  WHERE pc.is_used = 1 
                  AND p.enable_live_session = 1 
                  AND p.level_id = ?";
        
        $params = [$live['level_id']];
        
        // If subject is specified, add subject filter
        if ($live['subject_id']) {
            $query .= " AND JSON_CONTAINS(p.subjects_included, ?)";
            $params[] = json_encode($live['subject_id']);
        }
        
        $result = $db->fetchOne($query, $params);
        return $result['count'] ?? 0;
        
    } catch (Exception $e) {
        error_log("Error getting eligible students count: " . $e->getMessage());
        return 0;
    }
}
