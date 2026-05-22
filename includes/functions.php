<?php
/**
 * Utility Functions
 * Educational Platform
 */

/**
 * Sanitize input data
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Sanitize description that allows SVG icons but protects against XSS
 * For admin users, we preserve SVG but still clean dangerous content
 * Also handles base64-encoded SVG from client-side encoding
 */
function sanitize_description($data) {
    if (empty($data)) {
        return '';
    }
    
    // Remove any slashes added by magic quotes
    if (function_exists('get_magic_quotes_gpc') && get_magic_quotes_gpc()) {
        $data = stripslashes($data);
    }
    
    $data = trim($data);
    
    // First, decode base64-encoded SVG icons (from client-side encoding)
    if (preg_match_all('/___SVG_B64___(.+?)___END_SVG___/s', $data, $b64_matches)) {
        foreach ($b64_matches[0] as $index => $encoded_svg) {
            $b64_content = $b64_matches[1][$index];
            try {
                $decoded_svg = base64_decode($b64_content);
                if ($decoded_svg !== false && strpos($decoded_svg, '<svg') === 0) {
                    // Sanitize and replace
                    $sanitized_svg = sanitize_svg($decoded_svg);
                    $data = str_replace($encoded_svg, $sanitized_svg, $data);
                }
            } catch (Exception $e) {
                // If decoding fails, remove the marker
                $data = str_replace($encoded_svg, '', $data);
            }
        }
    }
    
    // Preserve SVG icons before sanitizing (for direct SVG in text)
    $svg_placeholders = [];
    $placeholder_index = 0;
    
    // Match SVG tags and their content (non-greedy match)
    if (preg_match_all('/<svg[^>]*>.*?<\/svg>/is', $data, $svg_matches)) {
        foreach ($svg_matches[0] as $svg) {
            // Sanitize SVG (remove dangerous content but keep structure)
            $sanitized_svg = sanitize_svg($svg);
            $placeholder = '___SVG_PLACEHOLDER_' . $placeholder_index . '___';
            $svg_placeholders[$placeholder] = $sanitized_svg;
            // Use a unique replacement to avoid conflicts
            $data = preg_replace('/' . preg_quote($svg, '/') . '/', $placeholder, $data, 1);
            $placeholder_index++;
        }
    }
    
    // Escape HTML for the rest of the content (but not SVG)
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8', false);
    
    // Restore sanitized SVG icons (they're already safe)
    foreach ($svg_placeholders as $placeholder => $svg) {
        $data = str_replace($placeholder, $svg, $data);
    }
    
    return $data;
}

/**
 * Sanitize SVG while preserving its structure
 * Removes dangerous content but keeps valid SVG structure
 */
function sanitize_svg($svg) {
    if (empty($svg)) {
        return '';
    }
    
    // Remove script tags completely
    $svg = preg_replace('/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/is', '', $svg);
    
    // Remove event handlers (onclick, onload, etc.)
    $svg = preg_replace('/on\w+\s*=\s*["\'][^"\']*["\']/i', '', $svg);
    $svg = preg_replace('/on\w+\s*=\s*[^\s>]*/i', '', $svg);
    
    // Remove javascript: URLs
    $svg = preg_replace('/javascript\s*:/i', '', $svg);
    
    // Remove data: URLs that might contain scripts (except image data URIs)
    $svg = preg_replace('/data\s*:\s*text\s*\/\s*(html|xml|javascript)/i', '', $svg);
    
    return $svg;
}

/**
 * Safe htmlspecialchars that handles null values
 */
function safe_html($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email address
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Generate random string
 */
function generate_random_string($length = 10) {
    return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/strlen($x)) )),1,$length);
}

/**
 * Generate pack code
 */
function generate_pack_code() {
    $prefix = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 3));
    $suffix = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return $prefix . $suffix;
}

/**
 * Remember Me Helpers
 */
function remember_me_cookie_name() {
    return 'remember_me';
}

function remember_me_cookie_options($expires) {
    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax'
    ];
}

function ensure_remember_tokens_table() {
    static $table_checked = false;
    if ($table_checked) {
        return;
    }
    global $db;
    try {
        // First, check if table exists
        $table_exists = false;
        try {
            $result = $db->query("SHOW TABLES LIKE 'user_remember_tokens'");
            $table_exists = $result->rowCount() > 0;
        } catch (Exception $e) {
            // Table doesn't exist, will create it
        }
        
        if (!$table_exists) {
            // Create table without foreign key first
            $db->query("
                CREATE TABLE IF NOT EXISTS user_remember_tokens (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id INT UNSIGNED NOT NULL,
                    token_hash CHAR(64) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX token_hash_idx (token_hash),
                    INDEX user_idx (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
        
        // Try to add foreign key constraint if it doesn't exist (whether table was just created or already existed)
        // Skip adding foreign key to avoid constraint issues - the table works fine without it
        // The index on user_id provides the necessary performance benefit
        
    } catch (Exception $e) {
        error_log("Failed to ensure remember tokens table: " . $e->getMessage());
    }
    $table_checked = true;
}

function set_remember_me_cookie($user_id) {
    global $db;
    try {
        ensure_remember_tokens_table();
        $token = bin2hex(random_bytes(32));
        $token_hash = hash('sha256', $token);
        $expires = time() + (86400 * 30);
        $expires_at = date('Y-m-d H:i:s', $expires);
        // Remove existing tokens for this user
        $db->query("DELETE FROM user_remember_tokens WHERE user_id = ?", [$user_id]);
        $db->query("INSERT INTO user_remember_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)", [$user_id, $token_hash, $expires_at]);
        setcookie(remember_me_cookie_name(), $user_id . ':' . $token, remember_me_cookie_options($expires));
        $_COOKIE[remember_me_cookie_name()] = $user_id . ':' . $token;
    } catch (Exception $e) {
        error_log("Failed to set remember me token: " . $e->getMessage());
    }
}

function clear_remember_me_cookie($user_id = null, $token = null) {
    global $db;
    $cookie_name = remember_me_cookie_name();
    $cookie_value = $_COOKIE[$cookie_name] ?? null;
    if (!$user_id || !$token) {
        if ($cookie_value) {
            $parts = explode(':', $cookie_value, 2);
            if (!$user_id && isset($parts[0]) && ctype_digit($parts[0])) {
                $user_id = (int)$parts[0];
            }
            if (!$token && isset($parts[1])) {
                $token = $parts[1];
            }
        }
    }
    try {
        ensure_remember_tokens_table();
        if ($token) {
            $token_hash = hash('sha256', $token);
            $db->query("DELETE FROM user_remember_tokens WHERE token_hash = ?", [$token_hash]);
        } elseif ($user_id) {
            $db->query("DELETE FROM user_remember_tokens WHERE user_id = ?", [$user_id]);
        }
    } catch (Exception $e) {
        error_log("Failed to clear remember me token: " . $e->getMessage());
    }
    setcookie($cookie_name, '', remember_me_cookie_options(time() - 3600));
    unset($_COOKIE[$cookie_name]);
}

function attempt_remember_me_login() {
    if (is_logged_in()) {
        return false;
    }
    global $db;
    $cookie = $_COOKIE[remember_me_cookie_name()] ?? '';
    if (!$cookie || strpos($cookie, ':') === false) {
        return false;
    }
    list($user_id_part, $token) = explode(':', $cookie, 2);
    if (!ctype_digit($user_id_part) || empty($token)) {
        clear_remember_me_cookie();
        return false;
    }
    $user_id = (int)$user_id_part;
    try {
        ensure_remember_tokens_table();
        $token_hash = hash('sha256', $token);
        $record = $db->fetchOne("SELECT user_id FROM user_remember_tokens WHERE user_id = ? AND token_hash = ? AND expires_at > NOW()", [$user_id, $token_hash]);
        if (!$record) {
            clear_remember_me_cookie();
            return false;
        }
        $user = $db->fetchOne("SELECT * FROM users WHERE id = ? AND is_active = 1", [$user_id]);
        if (!$user) {
            clear_remember_me_cookie();
            return false;
        }
        
        session_regenerate_id(true);
        $session_id = session_id();
        
        // For students, invalidate existing sessions before creating new one
        if ($user['role'] === 'student') {
            invalidate_user_sessions($user['id']);
        }
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['session_token'] = $session_id;
        
        // Load saved language preference from database
        try {
            ensure_language_column();
            $user_lang = $db->fetchOne("SELECT language FROM users WHERE id = ?", [$user['id']]);
            if ($user_lang && !empty($user_lang['language']) && in_array($user_lang['language'], ['en', 'ar'])) {
                $_SESSION['language'] = $user_lang['language'];
            } else {
                // Default to Arabic if no preference saved
                $_SESSION['language'] = 'ar';
            }
        } catch (Exception $e) {
            // Default to Arabic if error
            $_SESSION['language'] = 'ar';
            error_log("Failed to load user language in remember me: " . $e->getMessage());
        }
        
        // Create session record for students
        if ($user['role'] === 'student') {
            create_user_session($user['id'], $session_id);
        }
        
        set_remember_me_cookie($user['id']); // rotate token
        log_activity($user['id'], 'login', 'User auto-logged in via remember me');
        return true;
    } catch (Exception $e) {
        error_log("Remember me login failed: " . $e->getMessage());
        clear_remember_me_cookie();
        return false;
    }
}

/**
 * Session Management Functions for Single Device Restriction
 */

/**
 * Ensure user_sessions table exists
 */
function ensure_user_sessions_table() {
    static $table_checked = false;
    if ($table_checked) {
        return true;
    }
    
    global $db;
    try {
        // Check if table exists
        $table_exists = false;
        try {
            $result = $db->query("SHOW TABLES LIKE 'user_sessions'");
            $table_exists = $result->rowCount() > 0;
        } catch (Exception $e) {
            // Table doesn't exist, will create it
        }
        
        if (!$table_exists) {
            // Create table
            $db->query("
                CREATE TABLE IF NOT EXISTS user_sessions (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    session_id VARCHAR(255) NOT NULL UNIQUE,
                    device_info TEXT,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    expires_at TIMESTAMP NOT NULL,
                    INDEX idx_user_id (user_id),
                    INDEX idx_session_id (session_id),
                    INDEX idx_expires_at (expires_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
        
        $table_checked = true;
        return true;
    } catch (Exception $e) {
        error_log("Failed to ensure user_sessions table: " . $e->getMessage());
        $table_checked = true; // Prevent infinite loops
        return false;
    }
}

/**
 * Create a new user session record
 */
function create_user_session($user_id, $session_id, $device_info = null) {
    global $db;
    try {
        ensure_user_sessions_table();
        
        if ($device_info === null) {
            $device_info = json_encode([
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? ''
            ]);
        }
        
        $expires_at = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);
        
        $db->query(
            "INSERT INTO user_sessions (user_id, session_id, device_info, expires_at) VALUES (?, ?, ?, ?)",
            [$user_id, $session_id, $device_info, $expires_at]
        );
        
        return true;
    } catch (Exception $e) {
        error_log("Failed to create user session: " . $e->getMessage());
        return false;
    }
}

/**
 * Invalidate all sessions for a user except the current one
 */
function invalidate_user_sessions($user_id, $exclude_session_id = null) {
    global $db;
    try {
        ensure_user_sessions_table();
        
        if ($exclude_session_id) {
            $db->query(
                "DELETE FROM user_sessions WHERE user_id = ? AND session_id != ?",
                [$user_id, $exclude_session_id]
            );
        } else {
            $db->query(
                "DELETE FROM user_sessions WHERE user_id = ?",
                [$user_id]
            );
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Failed to invalidate user sessions: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if current session is still valid
 */
function is_session_valid($user_id, $session_id) {
    global $db;
    try {
        ensure_user_sessions_table();
        
        $session = $db->fetchOne(
            "SELECT * FROM user_sessions WHERE user_id = ? AND session_id = ? AND expires_at > NOW()",
            [$user_id, $session_id]
        );
        
        return $session !== false && !empty($session);
    } catch (Exception $e) {
        error_log("Failed to check session validity: " . $e->getMessage());
        return false;
    }
}

/**
 * Update session activity timestamp
 */
function update_session_activity($user_id, $session_id) {
    global $db;
    try {
        ensure_user_sessions_table();
        
        $db->query(
            "UPDATE user_sessions SET last_activity = NOW() WHERE user_id = ? AND session_id = ?",
            [$user_id, $session_id]
        );
        
        return true;
    } catch (Exception $e) {
        error_log("Failed to update session activity: " . $e->getMessage());
        return false;
    }
}

/**
 * Clean up expired session records
 */
function cleanup_expired_sessions() {
    global $db;
    try {
        ensure_user_sessions_table();
        
        $db->query("DELETE FROM user_sessions WHERE expires_at < NOW()");
        
        return true;
    } catch (Exception $e) {
        error_log("Failed to cleanup expired sessions: " . $e->getMessage());
        return false;
    }
}

/**
 * Check session validity and update activity
 * Called on each page load for logged-in users
 */
function check_session_validity() {
    if (!is_logged_in()) {
        return true; // Not logged in, nothing to check
    }
    
    $user_id = $_SESSION['user_id'] ?? null;
    $session_id = session_id();
    $user_role = $_SESSION['user_role'] ?? '';
    
    // Only check for students
    if ($user_role !== 'student') {
        return true; // Non-students are not restricted
    }
    
    if (!$user_id || !$session_id) {
        return false;
    }
    
    // Check if session is valid
    if (!is_session_valid($user_id, $session_id)) {
        // Session was invalidated, destroy session and redirect
        $_SESSION['logout_reason'] = 'You have been logged out because you logged in from another device';
        session_destroy();
        
        // Build login URL using current domain
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        // Get base path from SCRIPT_NAME (e.g., /educational-platform2/includes/functions.php -> /educational-platform2)
        $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
        $script_dir = dirname($script_name);
        
        // Extract base path - go up from includes directory to project root
        // If script is in /educational-platform2/includes/functions.php, we want /educational-platform2
        $path_parts = explode('/', trim($script_dir, '/'));
        if (count($path_parts) > 1 && end($path_parts) === 'includes') {
            // Remove 'includes' from path
            array_pop($path_parts);
        }
        $base_path = !empty($path_parts) ? '/' . implode('/', $path_parts) : '';
        
        $loginUrl = $protocol . $host . $base_path . '/login.php';
        header('Location: ' . $loginUrl);
        exit();
    }
    
    // Update activity timestamp
    update_session_activity($user_id, $session_id);
    
    return true;
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        return false;
    }
    
    // For students, also check if session is still valid
    $user_role = $_SESSION['user_role'] ?? '';
    if ($user_role === 'student') {
        $user_id = $_SESSION['user_id'];
        $session_id = session_id();
        
        if (!$session_id) {
            return false;
        }
        
        // Check session validity
        if (!is_session_valid($user_id, $session_id)) {
            return false;
        }
    }
    
    return true;
}

/**
 * Check user role
 */
function check_role($required_role) {
    if (!is_logged_in()) {
        return false;
    }
    
    if (is_array($required_role)) {
        return in_array($_SESSION['user_role'], $required_role);
    }
    
    return $_SESSION['user_role'] === $required_role;
}

/**
 * Redirect to login if not authenticated
 */
function require_login($required_role = null) {
    global $db;
    
    if (!is_logged_in()) {
        if (!attempt_remember_me_login()) {
            // Check if there's a logout reason
            $logout_reason = $_SESSION['logout_reason'] ?? null;
            $loginUrl = rtrim(get_setting('site_url', SITE_URL), '/') . '/login.php';
            if ($logout_reason) {
                $loginUrl .= '?logout_reason=' . urlencode($logout_reason);
                unset($_SESSION['logout_reason']);
            }
            header('Location: ' . $loginUrl);
            exit();
        }
    }
    
    // Check if user is suspended and log them out
    try {
        $user_status = $db->fetchOne("SELECT status FROM users WHERE id = ?", [$_SESSION['user_id']]);
        if ($user_status && ($user_status['status'] ?? 'active') === 'suspended') {
            // User is suspended, log them out
            session_destroy();
            $loginUrl = rtrim(get_setting('site_url', SITE_URL), '/') . '/login.php?message=suspended';
            header('Location: ' . $loginUrl);
            exit();
        }
    } catch (Exception $e) {
        // If check fails, continue (don't block access)
        error_log("Status check error in require_login: " . $e->getMessage());
    }
    
    if ($required_role && !check_role($required_role)) {
        $unauthUrl = rtrim(get_setting('site_url', SITE_URL), '/') . '/unauthorized.php';
        header('Location: ' . $unauthUrl);
        exit();
    }
}

/**
 * Get YouTube video ID from URL
 */
function get_youtube_id($url) {
    $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/';
    preg_match($pattern, $url, $matches);
    return isset($matches[1]) ? $matches[1] : null;
}

/**
 * Generate YouTube embed URL
 */
function get_youtube_embed_url($youtube_id) {
    return "https://www.youtube.com/embed/{$youtube_id}";
}

/**
 * Format date for display
 */
function format_date($date, $format = 'M j, Y') {
    return date($format, strtotime($date));
}

/**
 * Get application timezone from settings (defaults to Africa/Tunis)
 */
function get_app_timezone() {
    static $cached_timezone = null;
    
    if ($cached_timezone !== null) {
        return $cached_timezone;
    }
    
    $timezone = get_setting('app_timezone', '');
    if (empty($timezone)) {
        $timezone = 'Africa/Tunis';
    }
    
    try {
        // Validate timezone string
        new DateTimeZone($timezone);
    } catch (Exception $e) {
        $timezone = 'UTC';
    }
    
    $cached_timezone = $timezone;
    return $cached_timezone;
}

/**
 * Format datetime in application timezone
 */
function format_local_datetime($datetime, $format = 'M j, Y g:i A', $timezone = null) {
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
        return '-';
    }
    
    $timezone = $timezone ?: get_app_timezone();
    
    try {
        $targetTz = new DateTimeZone($timezone);
    } catch (Exception $e) {
        $targetTz = new DateTimeZone('UTC');
    }
    
    try {
        if ($datetime instanceof DateTime) {
            $dt = clone $datetime;
        } else {
            // Assume stored as UTC in database
            $dt = new DateTime($datetime, new DateTimeZone('UTC'));
        }
    } catch (Exception $e) {
        // Fallback to strtotime
        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return '-';
        }
        $dt = new DateTime('@' . $timestamp);
        $dt->setTimezone(new DateTimeZone('UTC'));
    }
    
    $dt->setTimezone($targetTz);
    return $dt->format($format);
}

/**
 * Format time for display
 */
function format_time($time, $format = 'g:i A') {
    return date($format, strtotime($time));
}

/**
 * Calculate time ago
 */
function time_ago($datetime) {
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
        return 'unknown';
    }
    
    // Ensure we're working with UTC timezone
    date_default_timezone_set('UTC');
    
    try {
        // Get current timestamp in UTC
        $now_timestamp = time();
        
        // Parse the datetime - handle MySQL TIMESTAMP format (Y-m-d H:i:s)
        if (is_string($datetime)) {
            // Try parsing as MySQL datetime format first
            $then_timestamp = strtotime($datetime . ' UTC');
            
            // If strtotime fails, try DateTime
            if ($then_timestamp === false) {
                $then = DateTime::createFromFormat('Y-m-d H:i:s', $datetime);
                if ($then) {
                    $then_timestamp = $then->getTimestamp();
                } else {
                    // Last resort: try generic DateTime parsing
                    $then = new DateTime($datetime, new DateTimeZone('UTC'));
                    $then_timestamp = $then->getTimestamp();
                }
            }
        } else {
            // Already a timestamp or DateTime object
            if ($datetime instanceof DateTime) {
                $then_timestamp = $datetime->getTimestamp();
            } else {
                $then_timestamp = (int)$datetime;
            }
        }
        
        // Calculate difference in seconds
        $diff = $now_timestamp - $then_timestamp;
        
        // Handle edge cases
        if ($diff < 0) {
            // Future date - shouldn't happen but handle gracefully
            return 'just now';
        }
        
        // Return appropriate time ago string
        if ($diff < 60) {
            return 'just now';
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            return $minutes . ' minute' . ($minutes != 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours != 1 ? 's' : '') . ' ago';
        } elseif ($diff < 2592000) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days != 1 ? 's' : '') . ' ago';
        } elseif ($diff < 31536000) {
            $months = floor($diff / 2592000);
            return $months . ' month' . ($months != 1 ? 's' : '') . ' ago';
        } else {
            $years = floor($diff / 31536000);
            return $years . ' year' . ($years != 1 ? 's' : '') . ' ago';
        }
    } catch (Exception $e) {
        // Fallback: use simple strtotime calculation
        error_log("time_ago error: " . $e->getMessage() . " for datetime: " . var_export($datetime, true));
        
        $then_timestamp = @strtotime($datetime);
        if ($then_timestamp === false) {
            return 'unknown';
        }
        
        $diff = time() - $then_timestamp;
        
        if ($diff < 0) return 'just now';
        if ($diff < 60) return 'just now';
        if ($diff < 3600) {
            $minutes = floor($diff / 60);
            return $minutes . ' minute' . ($minutes != 1 ? 's' : '') . ' ago';
        }
        if ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours != 1 ? 's' : '') . ' ago';
        }
        if ($diff < 2592000) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days != 1 ? 's' : '') . ' ago';
        }
        if ($diff < 31536000) {
            $months = floor($diff / 2592000);
            return $months . ' month' . ($months != 1 ? 's' : '') . ' ago';
        }
        $years = floor($diff / 31536000);
        return $years . ' year' . ($years != 1 ? 's' : '') . ' ago';
    }
}

/**
 * Material Bank Advertisements Helpers
 */
function ensureMaterialBankAdsTable() {
    static $table_checked = false;
    if ($table_checked) {
        return true;
    }

    global $db;
    try {
        // First, check if table exists
        $table_exists = false;
        try {
            $result = $db->query("SHOW TABLES LIKE 'material_bank_ads'");
            $table_exists = $result->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error checking if material_bank_ads table exists: " . $e->getMessage());
        }

        if (!$table_exists) {
            // Create the table
            $db->query("
                CREATE TABLE IF NOT EXISTS material_bank_ads (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    image_url TEXT NOT NULL,
                    link_url TEXT NULL,
                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                    display_order INT NOT NULL DEFAULT 0,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            error_log("Material bank ads table created successfully");
        } else {
            error_log("Material bank ads table already exists");
        }
        
        $table_checked = true;
        return true;
    } catch (Exception $e) {
        error_log("Failed to ensure material_bank_ads table exists: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        $table_checked = true; // Set to true to prevent infinite loops
        return false;
    }
}

function getActiveMaterialBankAds($limit = null) {
    if (!ensureMaterialBankAdsTable()) {
        error_log("Material bank ads table does not exist");
        return [];
    }

    global $db;
    try {
        $sql = "SELECT * FROM material_bank_ads WHERE is_active = 1 ORDER BY display_order DESC, created_at DESC";
        if ($limit !== null) {
            $limit = (int)$limit;
            if ($limit > 0) {
                $sql .= " LIMIT " . $limit;
            }
        }
        $results = $db->fetchAll($sql);
        error_log("Material bank ads query executed. Found " . count($results) . " active ads. SQL: " . $sql);
        return $results;
    } catch (Exception $e) {
        error_log("Failed to fetch active material bank ads: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return [];
    }
}

function getAllMaterialBankAds() {
    if (!ensureMaterialBankAdsTable()) {
        error_log("Material bank ads table does not exist (getAllMaterialBankAds)");
        return [];
    }

    global $db;
    try {
        $results = $db->fetchAll("SELECT * FROM material_bank_ads ORDER BY created_at DESC");
        error_log("getAllMaterialBankAds: Found " . count($results) . " ads");
        return $results;
    } catch (Exception $e) {
        error_log("Failed to fetch material bank ads: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return [];
    }
}

function createMaterialBankAd($image_url, $link_url = null, $is_active = 1, $display_order = 0) {
    if (!ensureMaterialBankAdsTable()) {
        return ['success' => false, 'message' => 'Failed to initialise advertisement storage'];
    }

    global $db;
    
    if (!filter_var($image_url, FILTER_VALIDATE_URL)) {
        return ['success' => false, 'message' => 'Invalid image URL'];
    }
    
    $link = null;
    if ($link_url) {
        if (!filter_var($link_url, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Invalid link URL'];
        }
        $link = $link_url;
    }
    
    $is_active = (int)($is_active ? 1 : 0);
    $display_order = (int)$display_order;
    
    try {
        $db->query(
            "INSERT INTO material_bank_ads (image_url, link_url, is_active, display_order) VALUES (?, ?, ?, ?)",
            [$image_url, $link, $is_active, $display_order]
        );
        $insert_id = $db->lastInsertId();
        error_log("Material bank ad created successfully with ID: " . $insert_id);
        
        // Verify the insert by fetching the new record
        $new_ad = $db->fetchOne("SELECT * FROM material_bank_ads WHERE id = ?", [$insert_id]);
        if ($new_ad) {
            error_log("Verified new ad exists: " . print_r($new_ad, true));
        } else {
            error_log("WARNING: Ad was created but cannot be fetched immediately!");
        }
        
        return ['success' => true, 'id' => $insert_id];
    } catch (Exception $e) {
        error_log("Failed to create material bank ad: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return ['success' => false, 'message' => 'Failed to create advertisement'];
    }
}

function updateMaterialBankAd($ad_id, array $data) {
    if (!ensureMaterialBankAdsTable()) {
        return ['success' => false, 'message' => 'Failed to initialise advertisement storage'];
    }

    global $db;
    $ad_id = (int)$ad_id;
    if ($ad_id <= 0) {
        return ['success' => false, 'message' => 'Invalid advertisement id'];
    }
    
    $fields = [];
    $params = [];
    
    if (isset($data['image_url'])) {
        if (!filter_var($data['image_url'], FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Invalid image URL'];
        }
        $fields[] = "image_url = ?";
        $params[] = $data['image_url'];
    }
    
    if (array_key_exists('link_url', $data)) {
        if ($data['link_url'] === null || $data['link_url'] === '') {
            $fields[] = "link_url = NULL";
        } elseif (!filter_var($data['link_url'], FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Invalid link URL'];
        } else {
            $fields[] = "link_url = ?";
            $params[] = $data['link_url'];
        }
    }
    
    if (isset($data['is_active'])) {
        $fields[] = "is_active = ?";
        $params[] = (int)($data['is_active'] ? 1 : 0);
    }
    
    if (isset($data['display_order'])) {
        $fields[] = "display_order = ?";
        $params[] = (int)$data['display_order'];
    }
    
    if (empty($fields)) {
        return ['success' => false, 'message' => 'No fields to update'];
    }
    
    $params[] = $ad_id;
    
    try {
        $db->query("UPDATE material_bank_ads SET " . implode(', ', $fields) . " WHERE id = ?", $params);
        return ['success' => true];
    } catch (Exception $e) {
        error_log("Failed to update material bank ad: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update advertisement'];
    }
}

function deleteMaterialBankAd($ad_id) {
    if (!ensureMaterialBankAdsTable()) {
        return ['success' => false, 'message' => 'Failed to initialise advertisement storage'];
    }

    global $db;
    $ad_id = (int)$ad_id;
    if ($ad_id <= 0) {
        return ['success' => false, 'message' => 'Invalid advertisement id'];
    }
    
    try {
        $db->query("DELETE FROM material_bank_ads WHERE id = ?", [$ad_id]);
        return ['success' => true];
    } catch (Exception $e) {
        error_log("Failed to delete material bank ad: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete advertisement'];
    }
}
/**
 * Get platform settings
 */
function get_setting($key, $default = '') {
    global $db;
    try {
        $result = $db->fetchOne("SELECT setting_value FROM platform_settings WHERE setting_key = ?", [$key]);
        return $result ? $result['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Get platform setting with language support
 * Returns language-specific setting if available, otherwise falls back to English or default
 */
function get_setting_lang($key, $default = '', $lang = null) {
    if ($lang === null) {
        $lang = get_current_language();
    }
    
    // Try language-specific key first (e.g., platform_name_ar, hero_title_en)
    $lang_key = $key . '_' . $lang;
    $value = get_setting($lang_key, '');
    
    if (!empty($value)) {
        return $value;
    }
    
    // Fallback to English
    if ($lang !== 'en') {
        $en_key = $key . '_en';
        $value = get_setting($en_key, '');
        if (!empty($value)) {
            return $value;
        }
    }
    
    // Fallback to old key (for backward compatibility)
    $value = get_setting($key, '');
    if (!empty($value)) {
        return $value;
    }
    
    // Return default
    return $default;
}

/**
 * Get logo URL with cache version parameter
 * This ensures the logo is cached by the browser but updates when the file changes
 * Uses static cache to avoid recalculating file modification time on every request
 */
function get_logo_url($relative_path = null) {
    static $logo_cache = [];
    
    if ($relative_path === null) {
        $relative_path = get_setting('logo_url', 'assets/images/logo.png');
    }
    
    if (empty($relative_path)) {
        return '';
    }
    
    // Check static cache first
    $cache_key = md5($relative_path);
    if (isset($logo_cache[$cache_key])) {
        return $logo_cache[$cache_key];
    }
    
    $site_url = get_setting('site_url', SITE_URL);
    
    // Clean the site URL (remove trailing slash)
    $site_url = rtrim($site_url, '/');
    
    // Clean the relative path (remove leading slash)
    $relative_path = ltrim($relative_path, '/');
    
    // Determine the base path
    $base_path = dirname(dirname(__DIR__));
    
    // Try multiple paths to find the file
    $possible_paths = [
        $base_path . '/' . $relative_path,
        $_SERVER['DOCUMENT_ROOT'] . '/' . $relative_path,
        dirname(dirname(__DIR__)) . '/' . $relative_path,
        __DIR__ . '/../' . $relative_path,
    ];
    
    // Normalize and filter paths
    $normalized_paths = [];
    foreach ($possible_paths as $path) {
        $normalized = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path);
        if (!in_array($normalized, $normalized_paths)) {
            $normalized_paths[] = $normalized;
        }
    }
    $possible_paths = $normalized_paths;
    
    // Get file modification time for cache versioning
    $version = '1'; // Default stable version
    $file_found = false;
    
    foreach ($possible_paths as $full_path) {
        if (file_exists($full_path) && is_file($full_path)) {
            $mtime = filemtime($full_path);
            if ($mtime !== false) {
                $version = (string)$mtime; // Convert to string for consistency
                $file_found = true;
                break;
            }
        }
    }
    
    // If file not found, try to construct path from SITE_URL structure
    if (!$file_found) {
        // Extract subdirectory from SITE_URL if present (e.g., /educational-platform)
        $url_parts = parse_url($site_url);
        $path_prefix = isset($url_parts['path']) ? trim($url_parts['path'], '/') : '';
        
        // Try with subdirectory prefix
        if ($path_prefix) {
            $test_paths = [
                $_SERVER['DOCUMENT_ROOT'] . '/' . $path_prefix . '/' . $relative_path,
                $_SERVER['DOCUMENT_ROOT'] . '/' . $relative_path, // Also try without prefix
            ];
            
            foreach ($test_paths as $test_path) {
                $test_path = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $test_path);
                if (file_exists($test_path) && is_file($test_path)) {
                    $mtime = filemtime($test_path);
                    if ($mtime !== false) {
                        $version = (string)$mtime;
                        $file_found = true;
                        break;
                    }
                }
            }
        }
        
        // Last resort: try relative to script location
        if (!$file_found) {
            $script_dir = dirname($_SERVER['SCRIPT_FILENAME']);
            $test_path = $script_dir . '/' . $relative_path;
            $test_path = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $test_path);
            if (file_exists($test_path) && is_file($test_path)) {
                $mtime = filemtime($test_path);
                if ($mtime !== false) {
                    $version = (string)$mtime;
                    $file_found = true;
                }
            }
        }
    }
    
    // Build the URL - use relative path instead of full URL
    // Option 1: Direct file URL (faster, relies on .htaccess for caching)
    $logo_url = '/' . $relative_path . '?v=' . $version;
    
    // Option 2: Use logo.php proxy (uncomment line below AND comment line above if .htaccess caching doesn't work)
    // Make sure logo.php exists in the root directory first!
    // $logo_url = '/logo.php?v=' . $version . '&path=' . urlencode($relative_path);
    
    // Cache the result for this request
    $logo_cache[$cache_key] = $logo_url;
    
    return $logo_url;
}

/**
 * Get forum logo URL - returns forum-specific logo if set, otherwise falls back to main logo
 * @return string Logo URL or empty string
 */
if (!function_exists('get_forum_logo_url')) {
    function get_forum_logo_url() {
        $forum_logo_url = get_setting('forum_logo_url', '');
        if (!empty($forum_logo_url)) {
            return get_logo_url($forum_logo_url);
        }
        // Fall back to main logo
        return get_logo_url();
    }
}

/**
 * Update platform settings
 */
function update_setting($key, $value, $updated_by = null) {
    global $db;
    try {
        $db->query("INSERT INTO platform_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?) 
                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)", 
                   [$key, $value, $updated_by]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Upload file
 */
function upload_file($file, $upload_dir = 'uploads/', $allowed_types = []) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file'];
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['success' => false, 'message' => 'No file uploaded'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'message' => 'File too large'];
        default:
            return ['success' => false, 'message' => 'Unknown error'];
    }
    
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'message' => 'File too large'];
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!empty($allowed_types) && !in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    $filename = uniqid() . '.' . $file_extension;
    $upload_path = $upload_dir . $filename;
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        return ['success' => false, 'message' => 'Failed to upload file'];
    }
    
    return ['success' => true, 'filename' => $filename, 'path' => $upload_path];
}

/**
 * Upload image file (for admin panel)
 * Handles image uploads with validation and returns relative path
 */
function upload_admin_image($file, $subfolder = 'admin') {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file'];
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['success' => false, 'message' => 'No file uploaded'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'message' => 'File too large. Maximum size is 5MB.'];
        default:
            return ['success' => false, 'message' => 'Unknown upload error'];
    }
    
    // Check file size (5MB max)
    $max_size = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File too large. Maximum size is 5MB.'];
    }
    
    // Validate image type
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
    $file_type = $file['type'];
    
    if (!in_array($file_type, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPEG, PNG, GIF, WebP, and SVG images are allowed.'];
    }
    
    // Get file extension
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return ['success' => false, 'message' => 'Invalid file extension.'];
    }
    
    // Create upload directory
    $upload_dir = '../assets/images/' . $subfolder . '/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $filename = $subfolder . '_' . time() . '_' . uniqid() . '.' . $file_extension;
    $upload_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        return ['success' => false, 'message' => 'Failed to upload file. Please check directory permissions.'];
    }
    
    // Return relative path from root
    $relative_path = 'assets/images/' . $subfolder . '/' . $filename;
    
    return ['success' => true, 'path' => $relative_path, 'filename' => $filename];
}

/**
 * Upload PDF file (for lessons)
 * Handles PDF uploads with validation and returns relative path
 */
function upload_lesson_pdf($file) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file'];
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['success' => false, 'message' => 'No file uploaded'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'message' => 'File too large. Maximum size is 50MB.'];
        default:
            return ['success' => false, 'message' => 'Unknown upload error'];
    }
    
    // Check file size (50MB max for PDFs)
    $max_size = 50 * 1024 * 1024; // 50MB
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File too large. Maximum size is 50MB.'];
    }
    
    // Validate PDF type
    $allowed_types = ['application/pdf'];
    $file_type = $file['type'];
    
    if (!in_array($file_type, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Only PDF files are allowed.'];
    }
    
    // Get file extension
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if ($file_extension !== 'pdf') {
        return ['success' => false, 'message' => 'Invalid file extension. Only PDF files are allowed.'];
    }
    
    // Create upload directory
    $upload_dir = '../uploads/lessons/pdfs/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $filename = 'lesson_' . time() . '_' . uniqid() . '.pdf';
    $upload_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        return ['success' => false, 'message' => 'Failed to upload file. Please check directory permissions.'];
    }
    
    // Return relative path from root
    $relative_path = 'uploads/lessons/pdfs/' . $filename;
    
    return ['success' => true, 'path' => $relative_path, 'filename' => $filename];
}

/**
 * Upload revision video file
 * Handles video uploads with validation and returns relative path
 */
function upload_revision_video($file) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file'];
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['success' => false, 'message' => 'No file uploaded'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'message' => 'File too large. Maximum size is 100MB.'];
        default:
            return ['success' => false, 'message' => 'Unknown upload error'];
    }
    
    // Check file size (100MB max for videos)
    $max_size = 100 * 1024 * 1024; // 100MB
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File too large. Maximum size is 100MB.'];
    }
    
    // Get file extension
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['mp4', 'webm', 'ogg', 'mov', 'avi'];
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return ['success' => false, 'message' => 'Invalid file type. Only MP4, WebM, OGG, MOV, and AVI videos are allowed.'];
    }
    
    // Create upload directory
    $upload_dir = '../assets/videos/revision/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $filename = 'revision_' . time() . '_' . uniqid() . '.' . $file_extension;
    $upload_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        return ['success' => false, 'message' => 'Failed to upload file. Please check directory permissions.'];
    }
    
    // Return relative path from root
    $relative_path = 'assets/videos/revision/' . $filename;
    
    return ['success' => true, 'path' => $relative_path, 'filename' => $filename];
}

/**
 * Send JSON response
 */
function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

/**
 * Log user activity
 */
function log_activity($user_id, $action, $details = '') {
    global $db;
    try {
        $db->query("INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())", 
                   [$user_id, $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

/**
 * Check if pack code is valid and available
 */
function validate_pack_code($code) {
    global $db;
    try {
        $result = $db->fetchOne("SELECT 
                                    pc.*, 
                                    p.id AS pack_id,
                                    p.name AS pack_name, 
                                    p.duration_months,
                                    p.subjects_included,
                                    p.chapters_included,
                                    p.level_id
                                FROM pack_codes pc 
                                JOIN packs p ON pc.pack_id = p.id 
                                WHERE pc.code = ? 
                                  AND pc.is_used = 0 
                                  AND (pc.expires_at IS NULL OR pc.expires_at > NOW())", 
                                [$code]);
        return $result;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Check if password matches any pack code (for security warning)
 */
function password_matches_pack_code($password) {
    global $db;
    try {
        // Check if password matches any pack code (case-insensitive)
        $result = $db->fetchOne("SELECT code FROM pack_codes WHERE UPPER(code) = UPPER(?) LIMIT 1", [trim($password)]);
        return $result !== false;
    } catch (Exception $e) {
        error_log("Error checking if password matches pack code: " . $e->getMessage());
        return false;
    }
}

/**
 * Activate pack for student
 */
function activate_pack_for_student($student_id, $pack_code) {
    global $db;
    try {
        $db->beginTransaction();
        
        // Get pack details
        $pack = validate_pack_code($pack_code);
        if (!$pack) {
            throw new Exception('Invalid or expired pack code');
        }

        // Fetch student educational level
        $student = $db->fetchOne("SELECT educational_level_id FROM users WHERE id = ?", [$student_id]);
        $student_level_id = $student['educational_level_id'] ?? null;

        if (empty($student_level_id)) {
            throw new Exception(__('student_level_not_set', 'We could not detect your educational level. Please update your profile before activating a pack.'));
        }

        if (!empty($pack['level_id']) && (int)$pack['level_id'] !== (int)$student_level_id) {
            throw new Exception(__('pack_level_mismatch', 'This pack is for a different level. Please enter a code that matches your level.'));
        }
        
        // Mark code as used
        $db->query("UPDATE pack_codes SET is_used = 1, used_by = ?, used_at = NOW() WHERE code = ?", 
                   [$student_id, $pack_code]);
        
        // Create student progress entries for all courses in the pack
        $subjects = isset($pack['subjects_included']) && $pack['subjects_included'] !== null 
            ? json_decode($pack['subjects_included'], true) 
            : [];
        $chapters = isset($pack['chapters_included']) && $pack['chapters_included'] !== null 
            ? json_decode($pack['chapters_included'], true) 
            : [];
        
        if (!empty($subjects) && !empty($chapters)) {
            $courses = $db->fetchAll("SELECT c.id FROM courses c 
                                     JOIN chapters ch ON c.chapter_id = ch.id 
                                     WHERE ch.id IN (" . implode(',', array_fill(0, count($chapters), '?')) . ") 
                                     AND c.is_active = 1", $chapters);
            
            foreach ($courses as $course) {
                $db->query("INSERT INTO student_progress (student_id, course_id, pack_id, status) VALUES (?, ?, ?, 'not_started') 
                           ON DUPLICATE KEY UPDATE pack_id = VALUES(pack_id)", 
                           [$student_id, $course['id'], $pack['pack_id']]);
            }
        }
        
        $db->commit();
        return ['success' => true, 'pack' => $pack];
    } catch (Exception $e) {
        $db->rollback();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Update or insert setting (alias for update_setting)
 */
function update_or_insert_setting($key, $value, $updated_by = null) {
    return update_setting($key, $value, $updated_by);
}

/**
 * Compute human-readable remaining time until expiry for a pack.
 * Prefers explicit expires_at; otherwise uses activated_at + duration.
 */
function compute_pack_expiry_info($activatedAt, $expiresAt = null, $durationDays = null, $durationMonths = null) {
    // Resolve end date
    if (!empty($expiresAt)) {
        $endTs = strtotime($expiresAt);
    } elseif (!empty($activatedAt) && ($durationDays || $durationMonths)) {
        $start = new DateTime($activatedAt);
        if (!empty($durationDays)) {
            $start->modify('+' . (int)$durationDays . ' days');
        } elseif (!empty($durationMonths)) {
            $start->modify('+' . (int)$durationMonths . ' months');
        }
        $endTs = $start->getTimestamp();
    } else {
        return ['label' => 'No expiry', 'status' => 'good', 'days' => null, 'months' => null];
    }

    $nowTs = time();
    $diffDays = (int)ceil(($endTs - $nowTs) / 86400);

    if ($diffDays < 0) {
        return ['label' => abs($diffDays) . ' days ago (expired)', 'status' => 'bad', 'days' => $diffDays, 'months' => 0];
    }
    if ($diffDays === 0) {
        return ['label' => 'Expires today', 'status' => 'warn', 'days' => 0, 'months' => 0];
    }

    // If >= 30 days, show months; else show days
    if ($diffDays >= 30) {
        $months = (int)floor($diffDays / 30);
        $label = $months . ' ' . ($months === 1 ? 'Month' : 'Months');
        $status = $diffDays <= 30 ? 'warn' : ($diffDays <= 14 ? 'warn' : 'good');
        return ['label' => $label, 'status' => $diffDays <= 45 ? 'warn' : 'good', 'days' => $diffDays, 'months' => $months];
    }

    // Less than 1 month → show days
    $status = $diffDays <= 14 ? 'warn' : 'good';
    return ['label' => $diffDays . ' days', 'status' => $status, 'days' => $diffDays, 'months' => 0];
}

/**
 * Get feature cards from settings with language support
 */
function get_features($lang = null) {
    if ($lang === null) {
        $lang = get_current_language();
    }
    
    // Try language-specific key first
    $lang_key = 'features_' . $lang;
    $features_json = get_setting($lang_key, '');
    
    if (!empty($features_json)) {
        $features = json_decode($features_json, true);
        if (is_array($features)) {
            return $features;
        }
    }
    
    // Fallback to English
    if ($lang !== 'en') {
        $en_features_json = get_setting('features_en', '');
        if (!empty($en_features_json)) {
            $features = json_decode($en_features_json, true);
            if (is_array($features)) {
                return $features;
            }
        }
    }
    
    // Fallback to old key for backward compatibility
    $features_json = get_setting('features', '[]');
    $features = json_decode($features_json, true);
    
    if (is_array($features)) {
        // If old format (with title/description), convert to language format
        $lang_features = [];
        foreach ($features as $feature) {
            $lang_features[] = [
                'icon' => $feature['icon'] ?? '',
                'title' => $feature['title'] ?? '',
                'description' => $feature['description'] ?? ''
            ];
        }
        return $lang_features;
    }
    
    return [];
}

/**
 * Update feature cards with language support
 */
function update_features($features_array, $lang = 'en') {
    $lang_key = 'features_' . $lang;
    $features_json = json_encode($features_array);
    $result = update_setting($lang_key, $features_json, $_SESSION['user_id'] ?? null);
    
    // Also update old key for backward compatibility if English
    if ($lang === 'en') {
        update_setting('features', $features_json, $_SESSION['user_id'] ?? null);
    }
    
    return $result;
}

/**
 * Get testimonials from settings with language support
 */
function get_testimonials($lang = null) {
    if ($lang === null) {
        $lang = get_current_language();
    }
    
    // Try language-specific key first
    $lang_key = 'testimonials_' . $lang;
    $testimonials_json = get_setting($lang_key, '');
    
    if (!empty($testimonials_json)) {
        $testimonials = json_decode($testimonials_json, true);
        if (is_array($testimonials)) {
            return $testimonials;
        }
    }
    
    // Fallback to English
    if ($lang !== 'en') {
        $en_testimonials_json = get_setting('testimonials_en', '');
        if (!empty($en_testimonials_json)) {
            $testimonials = json_decode($en_testimonials_json, true);
            if (is_array($testimonials)) {
                return $testimonials;
            }
        }
    }
    
    // Fallback to old key for backward compatibility
    $testimonials_json = get_setting('testimonials', '[]');
    $testimonials = json_decode($testimonials_json, true);
    
    if (is_array($testimonials)) {
        return $testimonials;
    }
    
    return [];
}

/**
 * Update testimonials with language support
 */
function update_testimonials($testimonials_array, $lang = 'en') {
    $lang_key = 'testimonials_' . $lang;
    $testimonials_json = json_encode($testimonials_array);
    $result = update_setting($lang_key, $testimonials_json, $_SESSION['user_id'] ?? null);
    
    // Also update old key for backward compatibility if English
    if ($lang === 'en') {
        update_setting('testimonials', $testimonials_json, $_SESSION['user_id'] ?? null);
    }
    
    return $result;
}

/**
 * Upload hero background image
 */
function upload_hero_image($file) {
    $allowed_types = ['jpg', 'jpeg', 'png', 'webp'];
    $result = upload_file($file, 'assets/images/hero/', $allowed_types);
    
    if ($result['success']) {
        $relative_path = 'assets/images/hero/' . $result['filename'];
        update_setting('hero_background_image', $relative_path, $_SESSION['user_id'] ?? null);
        return ['success' => true, 'path' => $relative_path];
    }
    
    return $result;
}

/**
 * Upload testimonial avatar
 */
function upload_testimonial_avatar($file) {
    $allowed_types = ['jpg', 'jpeg', 'png', 'webp'];
    $result = upload_file($file, 'assets/images/avatars/', $allowed_types);
    
    if ($result['success']) {
        return ['success' => true, 'path' => 'assets/images/avatars/' . $result['filename']];
    }
    
    return $result;
}

/**
 * Get icon HTML for Font Awesome icons
 */
function get_icon_html($icon_class, $size = 'md') {
    $size_classes = [
        'sm' => 'fa-sm',
        'md' => 'fa-lg',
        'lg' => 'fa-2x',
        'xl' => 'fa-3x'
    ];
    
    $size_class = $size_classes[$size] ?? $size_classes['md'];
    return '<i class="fa-solid ' . htmlspecialchars($icon_class) . ' ' . $size_class . '"></i>';
}

/**
 * Format inline text with bold and italic markdown syntax
 * Processes bold before italic to avoid conflicts
 */
function format_inline($text) {
    // Bold first (longer pattern with double asterisks)
    $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
    // Then italic (single asterisk, won't match double)
    $text = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $text);
    return $text;
}

/**
 * Format description text with simple markdown-like syntax
 * Converts formatting marks to HTML
 * 
 * Supported formats:
 * - **bold** → <strong>bold</strong>
 * - *italic* → <em>italic</em>
 * - ## Heading → <h4>Heading</h4>
 * - • List item → <li>List item</li>
 * - --- → <hr>
 */
function format_description($text) {
    if (empty($text)) {
        return '';
    }
    
    // Preserve SVG icons before escaping
    $svg_placeholders = [];
    $placeholder_index = 0;
    if (preg_match_all('/<svg[^>]*>.*?<\/svg>/is', $text, $svg_matches)) {
        foreach ($svg_matches[0] as $svg) {
            $placeholder = '___SVG_PLACEHOLDER_' . $placeholder_index . '___';
            $svg_placeholders[$placeholder] = $svg;
            $text = str_replace($svg, $placeholder, $text);
            $placeholder_index++;
        }
    }
    
    // Escape HTML first for security
    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    
    // Restore SVG icons after escaping
    foreach ($svg_placeholders as $placeholder => $svg) {
        $text = str_replace($placeholder, $svg, $text);
    }
    
    // Process line by line
    $lines = explode("\n", $text);
    $html = '';
    $inList = false;
    
    foreach ($lines as $line) {
        $trimmed = trim($line);
        
        // Skip empty lines (close lists if open)
        if (empty($trimmed)) {
            if ($inList) {
                $html .= '</ul>';
                $inList = false;
            }
            continue;
        }
        
        // Check for heading (## Heading)
        if (preg_match('/^##\s+(.+)$/', $trimmed, $matches)) {
            if ($inList) {
                $html .= '</ul>';
                $inList = false;
            }
            $heading = format_inline($matches[1]);
            $html .= '<h4>' . $heading . '</h4>';
            continue;
        }
        
        // Check for horizontal divider (---)
        if ($trimmed === '---') {
            if ($inList) {
                $html .= '</ul>';
                $inList = false;
            }
            $html .= '<hr>';
            continue;
        }
        
        // Check for bullet points (• or - at start)
        if (preg_match('/^[•\-]\s+(.+)$/', $trimmed, $matches)) {
            if (!$inList) {
                $html .= '<ul>';
                $inList = true;
            }
            $content = format_inline($matches[1]);
            $html .= '<li>' . $content . '</li>';
            continue;
        }
        
        // Regular paragraph
        if ($inList) {
            $html .= '</ul>';
            $inList = false;
        }
        $paragraph = format_inline($trimmed);
        $html .= '<p>' . $paragraph . '</p>';
    }
    
    // Close any open list at the end
    if ($inList) {
        $html .= '</ul>';
    }
    
    return $html;
}

/**
 * Ensure users table has language column
 */
function ensure_language_column() {
    static $column_checked = false;
    if ($column_checked) {
        return true;
    }
    
    global $db;
    try {
        // Check if column exists
        $result = $db->query("SHOW COLUMNS FROM users LIKE 'language'");
        if ($result->rowCount() == 0) {
            // Add language column
            $db->query("ALTER TABLE users ADD COLUMN language VARCHAR(2) DEFAULT 'ar' AFTER avatar");
        }
        $column_checked = true;
        return true;
    } catch (Exception $e) {
        error_log("Failed to ensure language column: " . $e->getMessage());
        $column_checked = true; // Prevent infinite loops
        return false;
    }
}

/**
 * Get current language from session, database, or default to Arabic
 */
function get_current_language() {
    global $db;
    
    // Check if language is set via GET parameter
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ar'])) {
        $lang = $_GET['lang'];
        $_SESSION['language'] = $lang;
        
        // Save to database if user is logged in
        if (is_logged_in() && isset($_SESSION['user_id'])) {
            save_user_language($_SESSION['user_id'], $lang);
        }
        
        return $lang;
    }
    
    // Check session for stored language
    if (isset($_SESSION['language']) && in_array($_SESSION['language'], ['en', 'ar'])) {
        return $_SESSION['language'];
    }
    
    // Check database for saved language preference if user is logged in
    if (is_logged_in() && isset($_SESSION['user_id'])) {
        try {
            ensure_language_column();
            $user = $db->fetchOne("SELECT language FROM users WHERE id = ?", [$_SESSION['user_id']]);
            if ($user && !empty($user['language']) && in_array($user['language'], ['en', 'ar'])) {
                $_SESSION['language'] = $user['language'];
                return $user['language'];
            }
        } catch (Exception $e) {
            error_log("Failed to get user language from database: " . $e->getMessage());
        }
    }
    
    // Default to Arabic
    return 'ar';
}

/**
 * Set current language and save to database if user is logged in
 */
function set_language($lang) {
    if (in_array($lang, ['en', 'ar'])) {
        $_SESSION['language'] = $lang;
        
        // Save to database if user is logged in
        if (is_logged_in() && isset($_SESSION['user_id'])) {
            save_user_language($_SESSION['user_id'], $lang);
        }
    }
}

/**
 * Save user language preference to database
 */
function save_user_language($user_id, $lang) {
    if (!in_array($lang, ['en', 'ar'])) {
        return false;
    }
    
    global $db;
    try {
        ensure_language_column();
        $db->query("UPDATE users SET language = ? WHERE id = ?", [$lang, $user_id]);
        return true;
    } catch (Exception $e) {
        error_log("Failed to save user language: " . $e->getMessage());
        return false;
    }
}

/**
 * Translation function
 */
function __($key, $default = null) {
    $lang = get_current_language();
    
    // Load translations
    static $translations = [];
    if (!isset($translations[$lang])) {
        $translation_file = __DIR__ . "/translations/{$lang}.php";
        if (file_exists($translation_file)) {
            $translations[$lang] = require $translation_file;
        } else {
            $translations[$lang] = [];
        }
    }
    
    // Return translation or default value
    if (isset($translations[$lang][$key])) {
        return $translations[$lang][$key];
    }
    
    return $default !== null ? $default : $key;
}

/**
 * Echo translation
 */
function _e($key, $default = null) {
    echo __($key, $default);
}
?>
