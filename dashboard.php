<?php
require_once 'config/config.php';

// Require login
require_login();

$user_role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];

// Redirect based on user role
switch ($user_role) {
    case 'admin':
        header('Location: admin/dashboard.php');
        exit();
    case 'student':
        header('Location: student/dashboard.php');
        exit();
    case 'teacher':
        header('Location: teacher/dashboard.php');
        exit();
    case 'forum_moderator':
        header('Location: admin/forum-moderator.php');
        exit();
    default:
        // Invalid role, logout user
        session_destroy();
        header('Location: login.php?message=invalid_role');
        exit();
}
?>