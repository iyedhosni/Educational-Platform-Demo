<?php
require_once 'config/config.php';

// Check if user is logged in
if (is_logged_in()) {
    $user_id = $_SESSION['user_id'] ?? null;
    $session_id = session_id();
    
    // Log activity before logout
    log_activity($user_id, 'logout', 'User logged out');
    
    // Delete session record from user_sessions table (for students)
    if ($user_id && $session_id) {
        try {
            global $db;
            ensure_user_sessions_table();
            $db->query("DELETE FROM user_sessions WHERE user_id = ? AND session_id = ?", [$user_id, $session_id]);
        } catch (Exception $e) {
            error_log("Failed to delete session record on logout: " . $e->getMessage());
        }
    }
    
    // Clear guest level from session before destroying
    unset($_SESSION['guest_level_id']);
    
    // Clear remember me cookie
    clear_remember_me_cookie();
    
    // Regenerate ID to invalidate old session ID, then destroy
    session_regenerate_id(true);
    session_unset();
    session_destroy();
    
    // Clear session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
} else {
    // Even if not logged in, clear guest level from session
    if (session_status() === PHP_SESSION_ACTIVE) {
        unset($_SESSION['guest_level_id']);
    }
}

// Redirect to login page
header('Location: login.php?message=logged_out');
exit();
?>
