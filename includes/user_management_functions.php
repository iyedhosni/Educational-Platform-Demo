<?php
/**
 * User Management Functions
 * Shared functions for student, teacher, and manager management
 */

/**
 * Log user activity
 */
function log_user_activity($user_id, $action_type, $action_details = '', $ip_address = null) {
    global $db;
    
    if (!$ip_address) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    try {
        // Check if user_activity_logs table exists, create it if not
        $tables = $db->fetchAll("SHOW TABLES LIKE 'user_activity_logs'");
        if (empty($tables)) {
            // Table doesn't exist, try to create it
            try {
                $db->query("CREATE TABLE IF NOT EXISTS user_activity_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    action_type VARCHAR(100) NOT NULL,
                    action_details TEXT,
                    ip_address VARCHAR(45),
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user_id (user_id),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            } catch (Exception $create_e) {
                error_log("Failed to create user_activity_logs table: " . $create_e->getMessage());
                // Continue to fallback
            }
        }
        
        // Try user_activity_logs first (newer schema)
        try {
            $db->query("INSERT INTO user_activity_logs (user_id, action_type, action_details, ip_address) VALUES (?, ?, ?, ?)", 
                       [$user_id, $action_type, $action_details, $ip_address]);
            return; // Success, exit function
        } catch (Exception $e) {
            // Table might still not exist or insert failed, fall through to fallback
        }
    } catch (Exception $check_e) {
        // Error checking for table, try fallback
    }
    
    // Fallback to activity_logs table (older schema with different column names)
    try {
        $db->query("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)", 
                   [$user_id, $action_type, $action_details, $ip_address]);
    } catch (Exception $e2) {
        // If both tables fail, just log the error (don't throw)
        error_log("Failed to log user activity: " . $e2->getMessage());
    }
}

/**
 * Check if manager has specific permission
 */
function has_manager_permission($manager_id, $permission_type) {
    global $db;
    
    try {
        $permission = $db->fetchOne("SELECT id FROM manager_permissions WHERE manager_id = ? AND permission_type = ?", 
                                   [$manager_id, $permission_type]);
        return !empty($permission);
    } catch (Exception $e) {
        error_log("Failed to check manager permission: " . $e->getMessage());
        return false;
    }
}

/**
 * Grant permission to manager
 */
function grant_manager_permission($manager_id, $permission_type, $granted_by) {
    global $db;
    
    try {
        $db->query("INSERT IGNORE INTO manager_permissions (manager_id, permission_type, granted_by) VALUES (?, ?, ?)", 
                   [$manager_id, $permission_type, $granted_by]);
        
        log_user_activity($granted_by, 'grant_permission', 
                         "Granted {$permission_type} permission to manager {$manager_id}");
        return true;
    } catch (Exception $e) {
        error_log("Failed to grant manager permission: " . $e->getMessage());
        return false;
    }
}

/**
 * Revoke permission from manager
 */
function revoke_manager_permission($manager_id, $permission_type, $revoked_by) {
    global $db;
    
    try {
        $db->query("DELETE FROM manager_permissions WHERE manager_id = ? AND permission_type = ?", 
                   [$manager_id, $permission_type]);
        
        log_user_activity($revoked_by, 'revoke_permission', 
                         "Revoked {$permission_type} permission from manager {$manager_id}");
        return true;
    } catch (Exception $e) {
        error_log("Failed to revoke manager permission: " . $e->getMessage());
        return false;
    }
}

/**
 * Get manager permissions
 */
function get_manager_permissions($manager_id) {
    global $db;
    
    try {
        return $db->fetchAll("SELECT permission_type, granted_at, granted_by FROM manager_permissions WHERE manager_id = ?", 
                            [$manager_id]);
    } catch (Exception $e) {
        error_log("Failed to get manager permissions: " . $e->getMessage());
        return [];
    }
}

/**
 * Assign subject to teacher
 */
function assign_subject_to_teacher($teacher_id, $subject_id, $level_id, $assigned_by) {
    global $db;
    
    try {
        $db->query("INSERT IGNORE INTO teacher_subject_assignments (teacher_id, subject_id, level_id, assigned_by) VALUES (?, ?, ?, ?)", 
                   [$teacher_id, $subject_id, $level_id, $assigned_by]);
        
        log_user_activity($assigned_by, 'assign_subject', 
                         "Assigned subject {$subject_id} (level {$level_id}) to teacher {$teacher_id}");
        return true;
    } catch (Exception $e) {
        error_log("Failed to assign subject to teacher: " . $e->getMessage());
        return false;
    }
}

/**
 * Unassign subject from teacher
 */
function unassign_subject_from_teacher($teacher_id, $subject_id, $level_id, $unassigned_by) {
    global $db;
    
    try {
        $db->query("DELETE FROM teacher_subject_assignments WHERE teacher_id = ? AND subject_id = ? AND level_id = ?", 
                   [$teacher_id, $subject_id, $level_id]);
        
        log_user_activity($unassigned_by, 'unassign_subject', 
                         "Unassigned subject {$subject_id} (level {$level_id}) from teacher {$teacher_id}");
        return true;
    } catch (Exception $e) {
        error_log("Failed to unassign subject from teacher: " . $e->getMessage());
        return false;
    }
}

/**
 * Get teacher assigned subjects
 */
function get_teacher_subjects($teacher_id) {
    global $db;
    
    try {
        return $db->fetchAll("
            SELECT tsa.*, s.name as subject_name, l.name as level_name, u.full_name as assigned_by_name
            FROM teacher_subject_assignments tsa
            JOIN subjects s ON tsa.subject_id = s.id
            JOIN levels l ON tsa.level_id = l.id
            JOIN users u ON tsa.assigned_by = u.id
            WHERE tsa.teacher_id = ?
            ORDER BY l.name, s.name
        ", [$teacher_id]);
    } catch (Exception $e) {
        error_log("Failed to get teacher subjects: " . $e->getMessage());
        return [];
    }
}

/**
 * Get students enrolled in specific subject/level
 */
function get_students_in_subject_level($subject_id, $level_id) {
    global $db;
    
    try {
        return $db->fetchAll("
            SELECT DISTINCT u.*, pc.used_at as pack_activated_at, p.name as pack_name
            FROM users u
            JOIN pack_codes pc ON u.id = pc.used_by
            JOIN packs p ON pc.pack_id = p.id
            WHERE u.role = 'student' 
            AND u.is_active = 1
            AND JSON_CONTAINS(p.subjects_included, ?)
            AND p.level_id = ?
            ORDER BY u.full_name
        ", [json_encode($subject_id), $level_id]);
    } catch (Exception $e) {
        error_log("Failed to get students in subject/level: " . $e->getMessage());
        return [];
    }
}

/**
 * Get student enrolled packs
 */
function get_student_packs($student_id) {
    global $db;
    
    try {
        return $db->fetchAll("
            SELECT * FROM (
                SELECT 
                    p.*,
                    pc.code,
                    pc.used_at,
                    pc.expires_at,
                    pc.used_at AS activated_at,
                    'code' AS source_type,
                    pc.id AS source_id
                FROM packs p
                JOIN pack_codes pc ON p.id = pc.pack_id
                WHERE pc.used_by = ?
                
                UNION ALL
                
                SELECT 
                    p.*,
                    NULL AS code,
                    up.activated_at AS used_at,
                    up.expires_at,
                    up.activated_at AS activated_at,
                    'manual' AS source_type,
                    up.id AS source_id
                FROM packs p
                JOIN user_packs up ON p.id = up.pack_id
                WHERE up.user_id = ?
            ) AS combined_packs
            ORDER BY activated_at DESC
        ", [$student_id, $student_id]);
    } catch (Exception $e) {
        error_log("Failed to get student packs: " . $e->getMessage());
        return [];
    }
}

/**
 * Manually enroll student in pack
 */
function enroll_student_in_pack($student_id, $pack_id, $enrolled_by, $expires_at = null) {
    global $db;
    
    try {
        // Generate a unique code for manual enrollment
        $code = 'MANUAL_' . strtoupper(uniqid());
        
        // Set default expiry to 1 year from now if not specified
        if (!$expires_at) {
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 year'));
        }
        
        $db->query("
            INSERT INTO pack_codes (pack_id, code, is_used, used_by, used_at, expires_at, created_by) 
            VALUES (?, ?, 1, ?, NOW(), ?, ?)
        ", [$pack_id, $code, $student_id, $expires_at, $enrolled_by]);
        
        log_user_activity($enrolled_by, 'manual_enrollment', 
                         "Manually enrolled student {$student_id} in pack {$pack_id}");
        return true;
    } catch (Exception $e) {
        error_log("Failed to enroll student in pack: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user activity logs
 */
function get_user_activity_logs($user_id, $limit = 50) {
    global $db;
    
    try {
        // Try user_activity_logs first, fall back to activity_logs
        $tables = $db->fetchAll("SHOW TABLES LIKE 'user_activity_logs'");
        if (!empty($tables)) {
            return $db->fetchAll("
                SELECT *, action_type as action_type, action_details as action_details 
                FROM user_activity_logs 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT ?
            ", [$user_id, $limit]);
        } else {
            // Use activity_logs table (older schema)
            return $db->fetchAll("
                SELECT *, action as action_type, details as action_details 
                FROM activity_logs 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT ?
            ", [$user_id, $limit]);
        }
    } catch (Exception $e) {
        // Try activity_logs as fallback
        try {
            return $db->fetchAll("
                SELECT *, action as action_type, details as action_details 
                FROM activity_logs 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT ?
            ", [$user_id, $limit]);
        } catch (Exception $e2) {
            error_log("Failed to get user activity logs: " . $e2->getMessage());
            return [];
        }
    }
}

/**
 * Get user statistics
 */
function get_user_statistics($role = null) {
    global $db;
    
    try {
        $where_clause = $role ? "WHERE role = ?" : "";
        $params = $role ? [$role] : [];
        
        $stats = $db->fetchOne("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
                SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_this_month
            FROM users 
            {$where_clause}
        ", $params);
        
        return $stats;
    } catch (Exception $e) {
        error_log("Failed to get user statistics: " . $e->getMessage());
        return [
            'total' => 0,
            'active' => 0,
            'inactive' => 0,
            'suspended' => 0,
            'pending' => 0,
            'new_this_month' => 0
        ];
    }
}

/**
 * Check if user can perform action (for managers)
 */
function can_perform_action($user_id, $action_type) {
    global $db;
    
    // Admin can do everything
    $user = $db->fetchOne("SELECT role FROM users WHERE id = ?", [$user_id]);
    if ($user && $user['role'] === 'admin') {
        return true;
    }
    
    // Check manager permissions
    if ($user && $user['role'] === 'manager') {
        $permission_map = [
            'create_user' => 'manage_users',
            'edit_user' => 'manage_users',
            'delete_user' => 'manage_users',
            'create_pack' => 'manage_packs',
            'edit_pack' => 'manage_packs',
            'generate_codes' => 'manage_packs',
            'create_subject' => 'manage_content',
            'edit_subject' => 'manage_content',
            'create_lesson' => 'manage_content',
            'edit_lesson' => 'manage_content',
            'create_live' => 'manage_lives',
            'edit_live' => 'manage_lives',
            'view_reports' => 'view_reports'
        ];
        
        if (isset($permission_map[$action_type])) {
            return has_manager_permission($user_id, $permission_map[$action_type]);
        }
    }
    
    return false;
}

/**
 * Get recent user activities across all roles
 */
function get_recent_activities($limit = 10) {
    global $db;
    
    try {
        // Check which activity log table exists
        $table_name = null;
        
        // Check for user_activity_logs first
        try {
            $result = $db->query("SHOW TABLES LIKE 'user_activity_logs'");
            if ($result->rowCount() > 0) {
                $table_name = 'user_activity_logs';
            }
        } catch (Exception $e) {
            // Table doesn't exist
        }
        
        // Fallback to activity_logs if user_activity_logs doesn't exist
        if (!$table_name) {
            try {
                $result = $db->query("SHOW TABLES LIKE 'activity_logs'");
                if ($result->rowCount() > 0) {
                    $table_name = 'activity_logs';
                }
            } catch (Exception $e) {
                // Table doesn't exist
            }
        }
        
        if (!$table_name) {
            // No activity log table exists, return empty array
            return [];
        }
        
        // Determine the column names based on table structure
        $columns = $db->fetchAll("SHOW COLUMNS FROM {$table_name}");
        $column_map = [];
        foreach ($columns as $col) {
            $column_map[strtolower($col['Field'])] = $col['Field'];
        }
        
        // Use appropriate column names
        $action_col = $column_map['action'] ?? $column_map['action_type'] ?? 'action';
        $created_col = $column_map['created_at'] ?? $column_map['timestamp'] ?? 'created_at';
        
        // Build column list explicitly to avoid conflicts
        $has_action_type = isset($column_map['action_type']);
        $select_cols = "al.id, al.user_id, al.{$action_col}";
        if (isset($column_map['details'])) {
            $select_cols .= ", al.details";
        }
        if (isset($column_map['ip_address'])) {
            $select_cols .= ", al.ip_address";
        }
        $select_cols .= ", al.{$created_col} as created_at";
        if (!$has_action_type) {
            $select_cols .= ", al.{$action_col} as action_type";
        }
        
        try {
            return $db->fetchAll("
                SELECT {$select_cols}, u.full_name, u.role
                FROM {$table_name} al
                JOIN users u ON al.user_id = u.id
                ORDER BY al.{$created_col} DESC
                LIMIT ?
            ", [$limit]);
        } catch (Exception $query_error) {
            // If query fails (e.g., table structure mismatch), return empty array
            error_log("Failed to query activity log table '{$table_name}': " . $query_error->getMessage());
            return [];
        }
    } catch (Exception $e) {
        error_log("Failed to get recent activities: " . $e->getMessage());
        return [];
    }
}
