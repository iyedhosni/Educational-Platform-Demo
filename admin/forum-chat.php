<?php
require_once '../config/config.php';
require_once '../ForumBeta/includes/forum_functions.php';
require_login('admin');

// Hide page loader for better chat experience
$hide_loader = true;

$user_id = $_SESSION['user_id'];
$page_title = 'احنا معاك - Chat System';
$selected_student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

// Get all students who have sent messages with full details
try {
    $students = $db->fetchAll("
        SELECT DISTINCT
            u.id,
            u.full_name,
            u.username,
            u.email,
            u.phone,
            u.created_at as registration_date,
            u.educational_level_id as level_id,
            l.name as level_name,
            (SELECT COUNT(*) FROM forum_anonymous_messages 
             WHERE student_id = u.id AND is_read = 0 AND is_from_student = 1) as unread_count,
            (SELECT MAX(created_at) FROM forum_anonymous_messages 
             WHERE student_id = u.id) as last_message_time
        FROM users u
        INNER JOIN forum_anonymous_messages m ON u.id = m.student_id
        LEFT JOIN levels l ON u.educational_level_id = l.id
        WHERE u.role = 'student'
        GROUP BY u.id, u.full_name, u.username, u.email, u.phone, u.created_at, u.educational_level_id, l.name
        ORDER BY last_message_time DESC
    ");
} catch (Exception $e) {
    $students = [];
    error_log("Failed to get students: " . $e->getMessage());
}

// Get messages for selected student
$messages = [];
$selected_student = null;
if ($selected_student_id > 0) {
    $selected_student = $db->fetchOne("
        SELECT 
            u.id, 
            u.full_name, 
            u.username, 
            u.email,
            u.phone,
            u.created_at as registration_date,
            u.educational_level_id as level_id,
            l.name as level_name
        FROM users u
        LEFT JOIN levels l ON u.educational_level_id = l.id
        WHERE u.id = ? AND u.role = 'student'
    ", [$selected_student_id]);
    
    if ($selected_student) {
        try {
            $messages = $db->fetchAll("
                SELECT 
                    m.*,
                    CASE 
                        WHEN m.is_from_student = 1 THEN 'student'
                        ELSE 'admin'
                    END as sender_type
                FROM forum_anonymous_messages m
                WHERE m.student_id = ?
                ORDER BY m.created_at ASC
            ", [$selected_student_id]);
            
            // Mark messages as read
            $db->query("UPDATE forum_anonymous_messages SET is_read = 1 WHERE student_id = ? AND is_from_student = 1 AND is_read = 0", [$selected_student_id]);
        } catch (Exception $e) {
            error_log("Failed to get messages: " . $e->getMessage());
        }
    }
}

include 'includes/admin-header.php';
?>

<style>
    body {
        background: #000000 !important;
        overflow-x: hidden;
    }
    
    .admin-container {
        background: #000000 !important;
        position: relative;
    }
    
    .admin-container::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: 
            radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
            radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
            radial-gradient(circle at 40% 20%, rgba(255, 255, 255, 0.03) 0%, transparent 40%);
        pointer-events: none;
        z-index: 0;
    }
    
    .admin-container::after {
        content: '';
        position: fixed;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: 
            repeating-linear-gradient(
                0deg,
                transparent,
                transparent 2px,
                rgba(255, 255, 255, 0.01) 2px,
                rgba(255, 255, 255, 0.01) 4px
            );
        pointer-events: none;
        animation: scan 8s linear infinite;
        z-index: 0;
    }
    
    @keyframes scan {
        0% {
            transform: translateY(0);
        }
        100% {
            transform: translateY(50px);
        }
    }
    
    .forum-chat-container {
        display: flex;
        height: calc(100vh - 120px);
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(40px) saturate(180%);
        -webkit-backdrop-filter: blur(40px) saturate(180%);
        border-radius: 32px;
        overflow: hidden;
        border: 2px solid rgba(255, 255, 255, 0.18);
        box-shadow: 
            0 8px 32px 0 rgba(0, 0, 0, 0.6),
            inset 0 2px 4px 0 rgba(255, 255, 255, 0.15),
            0 24px 80px rgba(0, 0, 0, 0.8),
            inset 0 -2px 8px rgba(255, 255, 255, 0.05);
        position: relative;
        transform: perspective(1000px) translateZ(0);
    }
    
    .forum-chat-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, 
            transparent, 
            rgba(255, 255, 255, 0.8) 20%, 
            rgba(255, 255, 255, 0.8) 80%, 
            transparent
        );
        opacity: 0.6;
    }
    
    .chat-sidebar {
        width: 350px;
        border-right: 1px solid rgba(255, 255, 255, 0.15);
        display: flex;
        flex-direction: column;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        box-shadow: 2px 0 16px rgba(0,0,0,0.5);
    }
    
    .chat-sidebar-header {
        padding: 20px;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.12) 100%);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        color: white;
        box-shadow: 0 4px 16px rgba(0,0,0,0.3), inset 0 1px 2px rgba(255, 255, 255, 0.2);
        position: relative;
    }
    
    .chat-sidebar-toggle-mobile {
        display: none;
        position: absolute;
        right: 20px;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        cursor: pointer;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        transition: background 0.2s;
    }
    
    .chat-sidebar-toggle-mobile:hover {
        background: rgba(255,255,255,0.3);
    }
    
    .chat-sidebar-header h3 {
        margin: 0;
        font-size: 20px;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
    
    .chat-students-list {
        flex: 1;
        overflow-y: auto;
        background: rgba(0, 0, 0, 0.3);
    }
    
    .chat-students-list::-webkit-scrollbar {
        width: 6px;
    }
    
    .chat-students-list::-webkit-scrollbar-track {
        background: rgba(0, 0, 0, 0.2);
    }
    
    .chat-students-list::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 3px;
    }
    
    .chat-students-list::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.3);
    }
    
    .chat-student-item {
        padding: 14px 18px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 14px;
        background: transparent;
        text-decoration: none;
        color: rgba(255, 255, 255, 0.9);
    }
    
    .chat-student-item:hover {
        background: rgba(255, 255, 255, 0.08);
        transform: translateX(2px);
    }
    
    .chat-student-item.active {
        background: linear-gradient(90deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.1) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-left: 3px solid rgba(255, 255, 255, 0.6);
        box-shadow: 0 2px 8px rgba(255, 255, 255, 0.15), inset 0 0 20px rgba(255, 255, 255, 0.08);
    }
    
    .chat-student-avatar {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.2) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(255, 255, 255, 0.2), inset 0 2px 4px rgba(255, 255, 255, 0.3);
        border: 2px solid rgba(255, 255, 255, 0.25);
        font-weight: bold;
        font-size: 20px;
        color: white;
        flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        border: 2px solid rgba(255,255,255,0.3);
    }
    
    .chat-student-info {
        flex: 1;
        min-width: 0;
    }
    
    .chat-student-name {
        font-weight: 500;
        font-size: 15px;
        color: rgba(255, 255, 255, 0.95);
        margin: 0 0 4px 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    .chat-student-last {
        font-size: 13px;
        color: rgba(255, 255, 255, 0.6);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    .chat-student-badge {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.25) 0%, rgba(255, 255, 255, 0.3) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        color: white;
        border-radius: 12px;
        padding: 2px 8px;
        box-shadow: 0 2px 8px rgba(255, 255, 255, 0.2), inset 0 1px 2px rgba(255, 255, 255, 0.3);
        font-size: 12px;
        font-weight: 600;
        min-width: 20px;
        text-align: center;
    }
    
    .chat-student-avatar {
        cursor: pointer;
        transition: transform 0.2s ease;
    }
    
    .chat-student-avatar:hover {
        transform: scale(1.1);
    }
    
    .whatsapp-header-avatar {
        cursor: pointer;
        transition: transform 0.2s ease;
    }
    
    .whatsapp-header-avatar:hover {
        transform: scale(1.05);
    }
    
    /* Student Details Modal */
    .student-details-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.85);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        padding: 20px;
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
    }
    
    .student-details-modal.show {
        display: flex;
    }
    
    .student-details-content {
        background: rgba(0, 0, 0, 0.95);
        backdrop-filter: blur(40px);
        -webkit-backdrop-filter: blur(40px);
        border-radius: 24px;
        max-width: 500px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 
            0 20px 60px rgba(0,0,0,0.8),
            0 0 0 1px rgba(255, 255, 255, 0.2),
            inset 0 1px 0 rgba(255, 255, 255, 0.1);
        animation: modalSlideIn 0.3s ease;
        border: 2px solid rgba(255, 255, 255, 0.15);
    }
    
    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(-20px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    
    .student-details-header {
        padding: 24px;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.12) 100%);
        backdrop-filter: blur(30px);
        -webkit-backdrop-filter: blur(30px);
        color: white;
        border-radius: 16px 16px 0 0;
        display: flex;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3), inset 0 2px 4px rgba(255, 255, 255, 0.2);
        align-items: center;
        justify-content: space-between;
    }
    
    .student-details-header h3 {
        margin: 0;
        font-size: 22px;
        font-weight: 600;
    }
    
    .student-details-close {
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        transition: background 0.2s;
    }
    
    .student-details-close:hover {
        background: rgba(255,255,255,0.3);
    }
    
    .student-details-body {
        padding: 24px;
        background: rgba(0, 0, 0, 0.4);
    }
    
    .student-details-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.2) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 
            0 8px 24px rgba(255, 255, 255, 0.2), 
            0 0 0 2px rgba(255, 255, 255, 0.25),
            inset 0 2px 8px rgba(255, 255, 255, 0.25),
            inset 0 -2px 8px rgba(0, 0, 0, 0.3);
        border: 2px solid rgba(255, 255, 255, 0.35);
        font-size: 36px;
        font-weight: bold;
        color: white;
        margin: 0 auto 20px;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
        position: relative;
        overflow: hidden;
    }
    
    .student-details-avatar::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent, rgba(255,255,255,0.4), transparent);
        transform: rotate(45deg);
        animation: shimmer 3s infinite;
    }
    
    .student-details-field {
        padding: 12px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .student-details-field:last-child {
        border-bottom: none;
    }
    
    .student-details-label {
        font-size: 13px;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.5);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    .student-details-value {
        font-size: 15px;
        color: rgba(255, 255, 255, 0.95);
        font-weight: 500;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
    }
    
    .chat-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: rgba(0, 0, 0, 0.4);
        position: relative;
        overflow: hidden;
    }
    
    .chat-main::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: 
            radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.04) 0%, transparent 50%),
            radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.04) 0%, transparent 50%),
            radial-gradient(circle at 40% 20%, rgba(255, 255, 255, 0.03) 0%, transparent 50%);
        pointer-events: none;
    }
    
    .chat-main::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: repeating-linear-gradient(
            0deg,
            rgba(255, 255, 255, 0.02) 0px,
            transparent 1px,
            transparent 2px,
            rgba(255, 255, 255, 0.02) 3px
        );
        pointer-events: none;
        opacity: 0.3;
    }
    
    .chat-main-empty {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        color: rgba(255, 255, 255, 0.6);
        font-size: 18px;
        font-weight: 500;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.08) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    .whatsapp-header {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.12) 100%);
        backdrop-filter: blur(30px) saturate(180%);
        -webkit-backdrop-filter: blur(30px) saturate(180%);
        color: white;
        padding: 18px 24px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 
            0 4px 24px rgba(0,0,0,0.5),
            inset 0 2px 4px rgba(255,255,255,0.2),
            inset 0 -1px 2px rgba(0,0,0,0.3);
        z-index: 10;
        border-bottom: 1px solid rgba(255,255,255,0.2);
        position: relative;
    }
    
    .whatsapp-header::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5) 20%, rgba(255, 255, 255, 0.5) 80%, transparent);
    }
    
    .whatsapp-header-avatar {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.2) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 22px;
        color: white;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
        box-shadow: 
            0 8px 24px rgba(255, 255, 255, 0.2),
            0 0 0 2px rgba(255, 255, 255, 0.25),
            inset 0 2px 8px rgba(255, 255, 255, 0.25),
            inset 0 -2px 8px rgba(0, 0, 0, 0.3);
        border: 2px solid rgba(255,255,255,0.35);
        position: relative;
        overflow: hidden;
        transform: translateZ(20px);
        cursor: pointer;
    }
    
    .whatsapp-header-avatar::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent, rgba(255,255,255,0.3), transparent);
        transform: rotate(45deg);
    }
    
    .whatsapp-header-info {
        flex: 1;
    }
    
    .whatsapp-header-title {
        font-size: 16px;
        font-weight: 500;
        margin: 0;
    }
    
    .whatsapp-header-subtitle {
        font-size: 13px;
        opacity: 0.8;
        margin: 2px 0 0 0;
    }
    
    .whatsapp-settings-btn {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1.5px solid rgba(255, 255, 255, 0.2);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 18px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }
    
    .whatsapp-settings-btn:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: rotate(90deg) scale(1.1);
        box-shadow: 0 6px 20px rgba(255, 255, 255, 0.3);
    }
    
    .mobile-back-btn {
        display: none;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1.5px solid rgba(255, 255, 255, 0.2);
        color: white;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 18px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        align-items: center;
        justify-content: center;
    }
    
    .mobile-back-btn:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: scale(1.1);
    }
    
    /* Settings Modal */
    .settings-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.85);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        z-index: 10000;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    
    .settings-modal.show {
        display: flex;
    }
    
    .settings-content {
        background: rgba(0, 0, 0, 0.95);
        backdrop-filter: blur(40px);
        -webkit-backdrop-filter: blur(40px);
        border-radius: 24px;
        max-width: 500px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 
            0 20px 60px rgba(0,0,0,0.8),
            0 0 0 1px rgba(255, 255, 255, 0.2),
            inset 0 1px 0 rgba(255, 255, 255, 0.1);
        animation: modalSlideIn 0.3s ease;
        border: 2px solid rgba(255, 255, 255, 0.15);
    }
    
    .settings-header {
        padding: 24px;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.12) 100%);
        backdrop-filter: blur(30px);
        -webkit-backdrop-filter: blur(30px);
        color: white;
        border-radius: 24px 24px 0 0;
        display: flex;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3), inset 0 2px 4px rgba(255, 255, 255, 0.2);
        align-items: center;
        justify-content: space-between;
    }
    
    .settings-header h3 {
        margin: 0;
        font-size: 22px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .settings-close {
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        transition: all 0.2s;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .settings-close:hover {
        background: rgba(255,255,255,0.3);
        transform: rotate(90deg);
    }
    
    .settings-body {
        padding: 24px;
        background: rgba(0, 0, 0, 0.4);
    }
    
    .settings-section {
        margin-bottom: 28px;
    }
    
    .settings-section:last-child {
        margin-bottom: 0;
    }
    
    .settings-section-title {
        font-size: 15px;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.9);
        margin-bottom: 16px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .settings-group {
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 16px;
        padding: 16px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        margin-bottom: 12px;
    }
    
    .settings-group:last-child {
        margin-bottom: 0;
    }
    
    .settings-label {
        font-size: 13px;
        color: rgba(255, 255, 255, 0.7);
        margin-bottom: 10px;
        display: block;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    .color-picker-wrapper {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
    }
    
    .color-picker-wrapper:last-child {
        margin-bottom: 0;
    }
    
    .color-picker {
        width: 60px;
        height: 40px;
        border-radius: 8px;
        border: 2px solid rgba(255, 255, 255, 0.3);
        background: transparent;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
    }
    
    .color-picker:hover {
        transform: scale(1.05);
        border-color: rgba(255, 255, 255, 0.5);
        box-shadow: 0 6px 20px rgba(255, 255, 255, 0.2);
    }
    
    .color-value {
        flex: 1;
        background: rgba(255, 255, 255, 0.08);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 8px;
        padding: 10px 14px;
        color: rgba(255, 255, 255, 0.9);
        font-size: 13px;
        font-family: 'Courier New', monospace;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    .file-upload-wrapper {
        position: relative;
    }
    
    .file-upload-btn {
        width: 100%;
        padding: 12px 16px;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 2px dashed rgba(255, 255, 255, 0.3);
        border-radius: 12px;
        color: rgba(255, 255, 255, 0.9);
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 14px;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    .file-upload-btn:hover {
        background: rgba(255, 255, 255, 0.15);
        border-color: rgba(255, 255, 255, 0.5);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(255, 255, 255, 0.2);
    }
    
    .file-upload-input {
        display: none;
    }
    
    .background-preview {
        width: 100%;
        height: 100px;
        border-radius: 12px;
        margin-top: 12px;
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        border: 2px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        display: none;
    }
    
    .background-preview.show {
        display: block;
    }
    
    .settings-actions {
        display: flex;
        gap: 12px;
        margin-top: 20px;
    }
    
    .settings-btn {
        flex: 1;
        padding: 12px 20px;
        border-radius: 12px;
        border: none;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    
    .settings-btn-primary {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.25) 0%, rgba(255, 255, 255, 0.3) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        color: white;
        border: 1.5px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 4px 16px rgba(255, 255, 255, 0.2);
    }
    
    .settings-btn-primary:hover {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.3) 0%, rgba(255, 255, 255, 0.35) 100%);
        transform: translateY(-2px);
        box-shadow: 0 6px 24px rgba(255, 255, 255, 0.3);
    }
    
    .settings-btn-secondary {
        background: rgba(255, 255, 255, 0.08);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        color: rgba(255, 255, 255, 0.9);
        border: 1.5px solid rgba(255, 255, 255, 0.2);
    }
    
    .settings-btn-secondary:hover {
        background: rgba(255, 255, 255, 0.12);
        transform: translateY(-2px);
    }
    
    .whatsapp-messages {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        scroll-behavior: smooth;
        position: relative;
        z-index: 1;
    }
    
    .whatsapp-messages::-webkit-scrollbar {
        width: 6px;
    }
    
    .whatsapp-messages::-webkit-scrollbar-track {
        background: transparent;
    }
    
    .whatsapp-messages::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 3px;
    }
    
    .whatsapp-messages::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.3);
    }
    
    .whatsapp-message {
        display: flex;
        gap: 8px;
        max-width: 65%;
        animation: fadeIn 0.2s ease-in;
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .whatsapp-message.sent {
        align-self: flex-end;
        flex-direction: row-reverse;
        margin-left: auto;
        margin-right: 0;
    }
    
    .whatsapp-message.received {
        align-self: flex-start;
        flex-direction: row;
        margin-right: auto;
        margin-left: 0;
    }
    
    .whatsapp-message-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.25) 0%, rgba(255, 255, 255, 0.2) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 14px;
        color: white;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
        flex-shrink: 0;
        box-shadow: 
            0 4px 12px rgba(255, 255, 255, 0.2),
            0 0 0 2px rgba(255, 255, 255, 0.3),
            inset 0 2px 4px rgba(255, 255, 255, 0.3);
        border: 2px solid rgba(255, 255, 255, 0.4);
        position: relative;
        overflow: hidden;
    }
    
    .whatsapp-message-avatar::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent, rgba(255,255,255,0.3), transparent);
        transform: rotate(45deg);
    }
    
    .whatsapp-message.received .whatsapp-message-avatar {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.2) 0%, rgba(255, 255, 255, 0.25) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        box-shadow: 
            0 4px 12px rgba(255, 255, 255, 0.2),
            0 0 0 2px rgba(255, 255, 255, 0.3),
            inset 0 2px 4px rgba(255, 255, 255, 0.3);
    }
    
    .whatsapp-message-bubble {
        padding: 14px 18px;
        border-radius: 18px;
        position: relative;
        word-wrap: break-word;
        max-width: 100%;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);
        transform: perspective(1000px) translateZ(0);
    }
    
    .whatsapp-message-bubble:hover {
        transform: perspective(1000px) translateZ(10px) translateY(-2px);
    }
    
    .whatsapp-message.sent .whatsapp-message-bubble {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.2) 100%);
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);
        border-top-left-radius: 6px;
        border-bottom-left-radius: 6px;
        box-shadow: 
            0 8px 24px rgba(255, 255, 255, 0.15),
            inset 0 2px 4px rgba(255, 255, 255, 0.2),
            0 12px 40px rgba(0, 0, 0, 0.6),
            inset 0 -1px 2px rgba(0, 0, 0, 0.2);
        border: 1.5px solid rgba(255, 255, 255, 0.3);
        color: #ffffff;
        padding: 14px 18px;
        border-radius: 18px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        transform: perspective(1000px) translateZ(0);
    }
    
    .whatsapp-message.sent .whatsapp-message-bubble:hover {
        transform: perspective(1000px) translateZ(10px) translateY(-2px);
        box-shadow: 
            0 12px 32px rgba(255, 255, 255, 0.2),
            inset 0 2px 4px rgba(255, 255, 255, 0.25),
            0 16px 48px rgba(0, 0, 0, 0.7),
            inset 0 -1px 2px rgba(0, 0, 0, 0.2);
        border-color: rgba(255, 255, 255, 0.4);
    }
    
    .whatsapp-message.received .whatsapp-message-bubble {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);
        border-top-right-radius: 6px;
        border-bottom-right-radius: 6px;
        box-shadow: 
            0 8px 24px rgba(255, 255, 255, 0.12),
            inset 0 2px 4px rgba(255, 255, 255, 0.2),
            0 12px 40px rgba(0, 0, 0, 0.6),
            inset 0 -1px 2px rgba(0, 0, 0, 0.2);
        border: 1.5px solid rgba(255, 255, 255, 0.22);
        color: #ffffff;
        padding: 14px 18px;
        border-radius: 18px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        transform: perspective(1000px) translateZ(0);
    }
    
    .whatsapp-message.received .whatsapp-message-bubble:hover {
        transform: perspective(1000px) translateZ(10px) translateY(-2px);
        box-shadow: 
            0 12px 32px rgba(255, 255, 255, 0.18),
            inset 0 2px 4px rgba(255, 255, 255, 0.25),
            0 16px 48px rgba(0, 0, 0, 0.7),
            inset 0 -1px 2px rgba(0, 0, 0, 0.2);
        border-color: rgba(255, 255, 255, 0.3);
    }
    
    .whatsapp-message-text {
        font-size: 14px;
        line-height: 1.5;
        color: #ffffff;
        margin: 0;
        white-space: pre-wrap;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
    }
    
    .whatsapp-message-time {
        font-size: 11px;
        color: rgba(255, 255, 255, 0.7);
        margin-top: 4px;
        text-align: right;
        direction: ltr;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    .whatsapp-message.sent .whatsapp-message-time {
        text-align: right;
        direction: ltr;
    }
    
    .whatsapp-message.received .whatsapp-message-time {
        text-align: left;
        direction: ltr;
    }
    
    .message-sending {
        opacity: 0.6;
    }
    
    .pop-in {
        animation: popIn 0.45s ease;
    }
    
    .soft-reloading {
        opacity: 0.8;
        transition: opacity 0.25s ease;
    }
    
    @keyframes popIn {
        0% { transform: translateY(12px) scale(0.97); opacity: 0; }
        60% { transform: translateY(-2px) scale(1.02); opacity: 1; }
        100% { transform: translateY(0) scale(1); opacity: 1; }
    }
    
    .whatsapp-input-container {
        background: linear-gradient(135deg, rgba(0, 0, 0, 0.5) 0%, rgba(0, 0, 0, 0.6) 100%);
        backdrop-filter: blur(30px) saturate(180%);
        -webkit-backdrop-filter: blur(30px) saturate(180%);
        padding: 16px 20px;
        display: flex;
        gap: 14px;
        align-items: flex-end;
        border-top: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 
            0 -8px 24px rgba(0,0,0,0.6),
            inset 0 2px 4px rgba(255, 255, 255, 0.1),
            inset 0 -1px 2px rgba(0, 0, 0, 0.3);
        position: relative;
        flex-wrap: nowrap;
        z-index: 10;
    }
    
    .whatsapp-input-wrapper {
        flex: 1;
        background: rgba(255, 255, 255, 0.08);
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);
        border-radius: 30px;
        padding: 12px 16px 12px 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 54px;
        max-height: 120px;
        box-shadow: 
            0 4px 16px rgba(0,0,0,0.4),
            inset 0 2px 4px rgba(255, 255, 255, 0.1),
            0 8px 24px rgba(14, 165, 233, 0.15),
            inset 0 -1px 2px rgba(0, 0, 0, 0.3);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        overflow: hidden;
        position: relative;
        border: 1.5px solid rgba(255, 255, 255, 0.2);
        transform: perspective(1000px) translateZ(0);
    }
    
    .whatsapp-input-wrapper:focus-within {
        box-shadow: 
            0 8px 24px rgba(255, 255, 255, 0.25),
            inset 0 2px 4px rgba(255, 255, 255, 0.2),
            0 12px 32px rgba(255, 255, 255, 0.2),
            inset 0 -1px 2px rgba(0, 0, 0, 0.2);
        transform: perspective(1000px) translateZ(10px) translateY(-2px);
        border-color: rgba(255, 255, 255, 0.4);
    }
    
    .whatsapp-input {
        flex: 1;
        border: none;
        outline: none;
        font-size: 15px;
        resize: none;
        max-height: 100px;
        min-height: 30px;
        font-family: inherit;
        overflow-y: auto;
        overflow-x: hidden;
        word-wrap: break-word;
        line-height: 1.5;
        padding: 0;
        margin: 0;
        width: 100%;
        background: transparent;
        color: #ffffff;
    }
    
    .whatsapp-input::placeholder {
        color: rgba(255, 255, 255, 0.5);
    }
    
    .whatsapp-input::-webkit-scrollbar {
        width: 4px;
    }
    
    .whatsapp-input::-webkit-scrollbar-thumb {
        background: rgba(0,0,0,0.2);
        border-radius: 2px;
    }
    
    .whatsapp-attach-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: transparent;
        border: none;
        color: rgba(255, 255, 255, 0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: all 0.2s ease;
        font-size: 20px;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    .whatsapp-attach-btn:hover {
        background: rgba(255, 255, 255, 0.15);
        color: rgba(255, 255, 255, 0.95);
        box-shadow: 0 4px 12px rgba(255, 255, 255, 0.2);
    }
    
    .whatsapp-attach-btn:active {
        transform: scale(0.95);
    }
    
    .whatsapp-file-input {
        display: none;
    }
    
    .whatsapp-image-preview {
        display: flex;
        gap: 12px;
        padding: 12px 20px;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-top: 1px solid rgba(255, 255, 255, 0.15);
        flex-wrap: wrap;
        box-shadow: 
            0 -4px 16px rgba(0,0,0,0.4),
            inset 0 2px 4px rgba(255, 255, 255, 0.05);
    }
    
    .whatsapp-image-preview-item {
        position: relative;
        width: 80px;
        height: 80px;
        border-radius: 12px;
        overflow: hidden;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        flex-shrink: 0;
        border: 1.5px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
    }
    
    .whatsapp-image-preview-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .whatsapp-image-preview-remove {
        position: absolute;
        top: 4px;
        right: 4px;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: rgba(0,0,0,0.8);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 12px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
    }
    
    .whatsapp-image-preview-remove:hover {
        background: rgba(220, 38, 38, 0.9);
        transform: scale(1.1);
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.5);
    }
    
    .whatsapp-message-image {
        max-width: 180px;
        max-height: 180px;
        object-fit: cover;
        border-radius: 8px;
        margin-bottom: 4px;
        cursor: pointer;
        transition: transform 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
    }
    
    .whatsapp-message-image:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 16px rgba(255, 255, 255, 0.2);
    }
    
    .whatsapp-message-bubble.has-image {
        padding: 8px;
    }
    
    .whatsapp-message-bubble.has-image .whatsapp-message-text {
        margin-top: 8px;
    }
    
    .whatsapp-send-btn {
        width: 54px;
        height: 54px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.25) 0%, rgba(255, 255, 255, 0.3) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1.5px solid rgba(255, 255, 255, 0.3);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 
            0 8px 24px rgba(255, 255, 255, 0.25), 
            inset 0 2px 4px rgba(255, 255, 255, 0.3),
            0 4px 16px rgba(0, 0, 0, 0.4);
        font-size: 20px;
        position: relative;
        overflow: hidden;
        transform: perspective(1000px) translateZ(0);
    }
    
    .whatsapp-send-btn::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent, rgba(255,255,255,0.3), transparent);
        transform: rotate(45deg);
    }
    
    .whatsapp-send-btn:hover {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.3) 0%, rgba(255, 255, 255, 0.35) 100%);
        transform: perspective(1000px) translateZ(10px) scale(1.05);
        box-shadow: 
            0 12px 32px rgba(255, 255, 255, 0.35), 
            inset 0 2px 4px rgba(255, 255, 255, 0.4),
            0 8px 24px rgba(0, 0, 0, 0.5);
        border-color: rgba(255, 255, 255, 0.5);
    }
    
    .whatsapp-send-btn:active {
        transform: perspective(1000px) translateZ(0) scale(0.95);
    }
    
    .whatsapp-send-btn:disabled {
        background: rgba(255, 255, 255, 0.1);
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
        opacity: 0.5;
    }
    
    /* Tablet Responsive */
    @media (max-width: 1024px) {
        .forum-chat-container {
            height: calc(100vh - 100px);
        }
        
        .chat-sidebar {
            width: 300px;
        }
    }
    
    /* Mobile Responsive - Stack sidebar and chat vertically */
    @media (max-width: 768px) {
        .forum-chat-container {
            flex-direction: column;
            height: calc(100vh - 80px);
        }
        
        /* Show sidebar by default on mobile */
        .chat-sidebar {
            width: 100%;
            height: 100%;
            border-right: none;
            border-bottom: none;
            position: relative;
            transform: none;
            box-shadow: none;
            z-index: 1;
        }
        
        /* Hide chat main by default on mobile if student is selected */
        .chat-main {
            display: none;
            width: 100%;
            height: 100%;
        }
        
        /* When a student is selected, show chat and hide sidebar */
        .chat-main.mobile-active {
            display: flex;
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 2;
            background: rgba(0, 0, 0, 0.4);
        }
        
        .chat-sidebar.mobile-hidden {
            display: none;
        }
        
        /* Mobile back button */
        .mobile-back-btn {
            display: flex !important;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1.5px solid rgba(255, 255, 255, 0.2);
            color: white;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 18px;
            margin-left: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }
        
        .mobile-back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: scale(1.1);
        }
        
        .chat-sidebar-overlay {
            display: none;
        }
        
        .chat-students-list {
            max-height: calc(100vh - 140px);
            overflow-y: auto;
        }
        
        .chat-students-list::-webkit-scrollbar {
            width: 4px;
        }
        
        .chat-students-list::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 2px;
        }
    
    @media (max-width: 768px) {
        .forum-chat-container {
            height: calc(100vh - 80px);
            border-radius: 8px;
        }
        
        .chat-sidebar {
            max-height: 35%;
        }
        
        .chat-sidebar-header {
            padding: 14px 16px;
        }
        
        .chat-sidebar-header h3 {
            font-size: 18px;
        }
        
        .chat-student-item {
            padding: 12px 14px;
            gap: 12px;
        }
        
        .chat-student-avatar {
            width: 46px;
            height: 46px;
            font-size: 18px;
        }
        
        .chat-student-name {
            font-size: 14px;
        }
        
        .chat-student-last {
            font-size: 12px;
        }
        
        .chat-student-badge {
            font-size: 11px;
            padding: 2px 6px;
        }
        
        .chat-main-empty {
            font-size: 16px;
            padding: 40px 20px;
        }
        
        .chat-main-empty button {
            display: inline-flex !important;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.2) 100%);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(255, 255, 255, 0.15), inset 0 1px 2px rgba(255, 255, 255, 0.3);
            transition: all 0.2s;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
        }
        
        .chat-main-empty button:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2) 0%, rgba(255, 255, 255, 0.25) 100%);
            box-shadow: 0 8px 24px rgba(255, 255, 255, 0.2), inset 0 1px 2px rgba(255, 255, 255, 0.35);
        }
        
        .whatsapp-header {
            padding: 12px 16px;
        }
        
        .whatsapp-header-avatar {
            width: 40px;
            height: 40px;
            font-size: 18px;
        }
        
        .whatsapp-header-title {
            font-size: 15px;
        }
        
        .whatsapp-header-subtitle {
            font-size: 12px;
        }
        
        .whatsapp-messages {
            padding: 12px;
            gap: 10px;
        }
        
        .whatsapp-message {
            max-width: 85%;
        }
        
        .whatsapp-message-bubble {
            padding: 8px 12px;
        }
        
        .whatsapp-message-text {
            font-size: 14px;
        }
        
        .whatsapp-message-avatar {
            width: 30px;
            height: 30px;
            font-size: 13px;
        }
        
        .whatsapp-input-container {
            padding: 10px 12px;
            gap: 8px;
        }
        
        .whatsapp-input-wrapper {
            padding: 6px 10px 6px 12px;
            min-height: 42px;
            max-height: 100px;
            border-radius: 20px;
        }
        
        .whatsapp-input {
            font-size: 14px;
            max-height: 80px;
        }
        
        .whatsapp-attach-btn {
            width: 32px;
            height: 32px;
            font-size: 18px;
        }
        
        .whatsapp-image-preview {
            padding: 6px 12px;
        }
        
        .whatsapp-image-preview-item {
            width: 60px;
            height: 60px;
        }
        
        .whatsapp-send-btn {
            width: 42px;
            height: 42px;
        }
    }
    
    @media (max-width: 480px) {
        .forum-chat-container {
            height: calc(100vh - 70px);
        }
        
        .chat-sidebar {
            max-height: 30%;
        }
        
        .chat-student-item {
            padding: 10px 12px;
        }
        
        .chat-student-avatar {
            width: 42px;
            height: 42px;
            font-size: 16px;
        }
        
        .whatsapp-message {
            max-width: 90%;
        }
        
        .whatsapp-message-avatar {
            width: 28px;
            height: 28px;
            font-size: 12px;
        }
        
        .whatsapp-header {
            padding: 10px 14px;
        }
        
        .whatsapp-input-container {
            padding: 8px 10px;
        }
    }
</style>

    <div class="forum-chat-container" style="position: relative; z-index: 1;">
        <div class="chat-sidebar-overlay" id="chatSidebarOverlay" onclick="toggleChatSidebar()"></div>
        <div class="chat-sidebar" id="chatSidebar">
            <div class="chat-sidebar-header">
                <h3>الطلاب</h3>
                <button class="chat-sidebar-toggle-mobile" onclick="toggleChatSidebar()" aria-label="Toggle sidebar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <div class="chat-students-list">
            <?php if (empty($students)): ?>
                <div style="padding: 40px 20px; text-align: center; color: #6b7280;">
                    <i class="fas fa-inbox" style="font-size: 48px; opacity: 0.3; margin-bottom: 12px; display: block;"></i>
                    <p style="margin: 0; font-size: 15px;">لا توجد رسائل حتى الآن</p>
                </div>
            <?php else: ?>
                <?php foreach ($students as $student): ?>
                    <a href="?student_id=<?php echo $student['id']; ?>" 
                       class="chat-student-item <?php echo $selected_student_id == $student['id'] ? 'active' : ''; ?>">
                        <div class="chat-student-avatar" onclick="event.preventDefault(); showStudentDetails(<?php echo htmlspecialchars(json_encode($student, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>);">
                            <?php echo strtoupper(substr($student['username'] ?? 'S', 0, 1)); ?>
                        </div>
                        <div class="chat-student-info">
                            <div class="chat-student-name"><?php echo htmlspecialchars($student['full_name'] ?? $student['username'] ?? 'طالب'); ?></div>
                            <div class="chat-student-last"><?php echo date('Y-m-d H:i', strtotime($student['last_message_time'])); ?></div>
                        </div>
                        <?php if ($student['unread_count'] > 0): ?>
                            <div class="chat-student-badge"><?php echo $student['unread_count']; ?></div>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="chat-main">
        <?php if (!$selected_student): ?>
            <div class="chat-main-empty">
                <button class="btn btn-primary" onclick="toggleChatSidebar()" style="margin-top: 16px; display: none;" id="showStudentsBtn">
                    <i class="fas fa-users"></i> اختر طالب
                </button>
                <p>اختر طالباً لعرض المحادثة</p>
            </div>
        <?php else: ?>
            <div class="whatsapp-header">
                <button class="mobile-back-btn" onclick="goBackToStudentsList()" aria-label="Back to students" style="display: none;" id="mobileBackBtn">
                    <i class="fas fa-arrow-right"></i>
                </button>
                <div class="whatsapp-header-avatar" onclick="showStudentDetails(<?php echo htmlspecialchars(json_encode($selected_student, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>);" style="cursor: pointer;" title="انقر لعرض بيانات الطالب">
                    <?php echo strtoupper(substr($selected_student['username'] ?? 'S', 0, 1)); ?>
                </div>
                <div class="whatsapp-header-info">
                    <h3 class="whatsapp-header-title" onclick="showStudentDetails(<?php echo htmlspecialchars(json_encode($selected_student, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>);" style="cursor: pointer;">
                        <?php echo htmlspecialchars($selected_student['full_name'] ?? $selected_student['username'] ?? 'طالب'); ?>
                    </h3>
                    <p class="whatsapp-header-subtitle">
                        <?php if (!empty($selected_student['level_name'])): ?>
                            <?php echo htmlspecialchars($selected_student['level_name']); ?>
                        <?php else: ?>
                            رسائل محمية
                        <?php endif; ?>
                    </p>
                </div>
                <button class="whatsapp-settings-btn" id="settingsBtn" title="الإعدادات">
                    <i class="fas fa-cog"></i>
                </button>
            </div>
            
            <div class="whatsapp-messages" id="messagesContainer">
                <?php foreach ($messages as $message): ?>
                    <div class="whatsapp-message <?php echo $message['is_from_student'] ? 'received' : 'sent'; ?>" data-message-id="<?php echo $message['id']; ?>">
                        <?php if ($message['is_from_student']): ?>
                            <div class="whatsapp-message-avatar" onclick="showStudentDetails(<?php echo htmlspecialchars(json_encode($selected_student, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>);" style="cursor: pointer;" title="انقر لعرض بيانات الطالب">
                                <?php echo strtoupper(substr($selected_student['username'] ?? 'S', 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="whatsapp-message-bubble <?php echo !empty($message['image_path']) ? 'has-image' : ''; ?>">
                            <?php if (!empty($message['image_path'])): ?>
                                <img src="../ForumBeta/<?php echo htmlspecialchars($message['image_path']); ?>" 
                                     alt="Image" 
                                     class="whatsapp-message-image"
                                     onclick="openImageModal('../ForumBeta/<?php echo htmlspecialchars($message['image_path']); ?>')">
                            <?php endif; ?>
                            <?php if (!empty($message['message'])): ?>
                                <p class="whatsapp-message-text"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                            <?php endif; ?>
                            <div class="whatsapp-message-time">
                                <?php echo date('H:i', strtotime($message['created_at'])); ?>
                            </div>
                        </div>
                        <?php if (!$message['is_from_student']): ?>
                            <div class="whatsapp-message-avatar">
                                <i class="fas fa-user-shield"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div id="imagePreviewContainer" class="whatsapp-image-preview" style="display: none;"></div>
            <form id="messageForm" class="whatsapp-input-container">
                <input type="hidden" name="student_id" value="<?php echo $selected_student_id; ?>">
                <div class="whatsapp-input-wrapper">
                    <button type="button" class="whatsapp-attach-btn" id="attachBtn" title="إرفاق صورة">
                        <i class="fas fa-image"></i>
                    </button>
                    <textarea 
                        id="messageInput" 
                        class="whatsapp-input" 
                        placeholder="اكتب ردك أو أرفق صورة..."
                        rows="1"
                        maxlength="5000"></textarea>
                    <input type="file" id="fileInput" class="whatsapp-file-input" accept="image/*" multiple>
                </div>
                <button type="submit" class="whatsapp-send-btn" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Student Details Modal -->
<div class="student-details-modal" id="studentDetailsModal">
    <div class="student-details-content">
        <div class="student-details-header">
            <h3>بيانات الطالب</h3>
            <button class="student-details-close" onclick="closeStudentDetails()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="student-details-body" id="studentDetailsBody">
            <!-- Content will be populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Settings Modal -->
<div class="settings-modal" id="settingsModal">
    <div class="settings-content">
        <div class="settings-header">
            <h3>
                <i class="fas fa-palette"></i>
                تخصيص المحادثة
            </h3>
            <button class="settings-close" id="settingsCloseBtn">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="settings-body">
            <!-- Message Colors Section -->
            <div class="settings-section">
                <div class="settings-section-title">
                    <i class="fas fa-paint-brush"></i>
                    ألوان الرسائل المرسلة
                </div>
                <div class="settings-group">
                    <label class="settings-label">اللون الأول (من)</label>
                    <div class="color-picker-wrapper">
                        <input type="color" class="color-picker" id="gradientColor1" value="#ffffff">
                        <span class="color-value" id="gradientColor1Value">#ffffff</span>
                    </div>
                </div>
                <div class="settings-group">
                    <label class="settings-label">اللون الثاني (إلى)</label>
                    <div class="color-picker-wrapper">
                        <input type="color" class="color-picker" id="gradientColor2" value="#ffffff">
                        <span class="color-value" id="gradientColor2Value">#ffffff</span>
                    </div>
                </div>
            </div>
            
            <!-- Background Section -->
            <div class="settings-section">
                <div class="settings-section-title">
                    <i class="fas fa-image"></i>
                    خلفية المحادثة
                </div>
                <div class="settings-group">
                    <label class="settings-label">لون الخلفية</label>
                    <div class="color-picker-wrapper">
                        <input type="color" class="color-picker" id="backgroundColor" value="#000000">
                        <span class="color-value" id="backgroundColorValue">#000000</span>
                    </div>
                </div>
                <div class="settings-group">
                    <label class="settings-label">أو ارفع صورة خلفية</label>
                    <div class="file-upload-wrapper">
                        <label for="backgroundImage" class="file-upload-btn">
                            <i class="fas fa-upload"></i>
                            اختر صورة الخلفية
                        </label>
                        <input type="file" id="backgroundImage" class="file-upload-input" accept="image/*">
                    </div>
                    <div class="background-preview" id="backgroundPreview"></div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="settings-actions">
                <button class="settings-btn settings-btn-secondary" id="resetSettingsBtn">
                    <i class="fas fa-undo"></i>
                    إعادة تعيين
                </button>
                <button class="settings-btn settings-btn-primary" id="saveSettingsBtn">
                    <i class="fas fa-save"></i>
                    حفظ التغييرات
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('messageForm');
    const messageInput = document.getElementById('messageInput');
    const sendBtn = document.getElementById('sendBtn');
    const messagesContainer = document.getElementById('messagesContainer');
    
    // Image preview handling
    const attachBtn = document.getElementById('attachBtn');
    const fileInput = document.getElementById('fileInput');
    const imagePreviewContainer = document.getElementById('imagePreviewContainer');
    let selectedImages = [];
    
    attachBtn?.addEventListener('click', function() {
        fileInput?.click();
    });
    
    fileInput?.addEventListener('change', function(e) {
        const files = Array.from(e.target.files);
        files.forEach(file => {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(ev) {
                    file.preview = ev.target.result;
                    selectedImages.push(file);
                    addImagePreview(file);
                    updateImagePreview();
                };
                reader.readAsDataURL(file);
            }
        });
    });
    
    function addImagePreview(file) {
        if (!imagePreviewContainer) return;
        const previewItem = document.createElement('div');
        previewItem.className = 'whatsapp-image-preview-item';
        previewItem.dataset.filename = file.name;
        
        const img = document.createElement('img');
        img.src = file.preview || '';
        img.alt = file.name;
        
        const removeBtn = document.createElement('button');
        removeBtn.className = 'whatsapp-image-preview-remove';
        removeBtn.innerHTML = '<i class="fas fa-times"></i>';
        removeBtn.onclick = function() {
            selectedImages = selectedImages.filter(f => f !== file);
            previewItem.remove();
            updateImagePreview();
        };
        
        previewItem.appendChild(img);
        previewItem.appendChild(removeBtn);
        imagePreviewContainer.appendChild(previewItem);
        imagePreviewContainer.style.display = 'flex';
    }
    
    function updateImagePreview() {
        if (imagePreviewContainer && selectedImages.length === 0) {
            imagePreviewContainer.style.display = 'none';
        }
    }
    
        window.openImageModal = function(imageSrc) {
            const modal = document.createElement('div');
            modal.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.95); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); z-index: 10000; display: flex; align-items: center; justify-content: center; cursor: pointer; animation: fadeIn 0.3s ease;';
            modal.onclick = function() { 
                modal.style.animation = 'fadeOut 0.2s ease';
                setTimeout(() => modal.remove(), 200);
            };
            
            const img = document.createElement('img');
            img.src = imageSrc;
            img.style.cssText = 'max-width: 90%; max-height: 90%; object-fit: contain; border-radius: 16px; box-shadow: 0 20px 80px rgba(0,0,0,0.8), 0 0 0 1px rgba(255,255,255,0.2); animation: zoomIn 0.3s ease;';
            img.onclick = function(e) { e.stopPropagation(); };
            
            // Add close button
            const closeBtn = document.createElement('button');
            closeBtn.innerHTML = '<i class="fas fa-times"></i>';
            closeBtn.style.cssText = 'position: absolute; top: 20px; right: 20px; width: 44px; height: 44px; border-radius: 50%; background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); border: 1.5px solid rgba(255,255,255,0.3); color: white; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s; box-shadow: 0 4px 12px rgba(0,0,0,0.4);';
            closeBtn.onclick = function(e) {
                e.stopPropagation();
                modal.style.animation = 'fadeOut 0.2s ease';
                setTimeout(() => modal.remove(), 200);
            };
            closeBtn.onmouseover = function() {
                this.style.background = 'rgba(255,255,255,0.3)';
                this.style.transform = 'rotate(90deg) scale(1.1)';
            };
            closeBtn.onmouseout = function() {
                this.style.background = 'rgba(255,255,255,0.2)';
                this.style.transform = 'none';
            };
            
            modal.appendChild(img);
            modal.appendChild(closeBtn);
            document.body.appendChild(modal);
            
            // Add animations once
            if (!document.querySelector('#imageModalStylesAdmin')) {
                const style = document.createElement('style');
                style.id = 'imageModalStylesAdmin';
                style.textContent = `
                    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
                    @keyframes fadeOut { from { opacity: 1; } to { opacity: 0; } }
                    @keyframes zoomIn { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }
                `;
                document.head.appendChild(style);
            }
        }
    
    if (form && messageInput) {
        // Auto-resize textarea
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        });
        
        // Scroll to bottom on load
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
        
        // Helper: append message with pop animation
        function appendMessage({ text, imageSrcs = [], isSent = true, temporaryId = null }) {
            if (!messagesContainer) return null;
            const wrapper = document.createElement('div');
            wrapper.className = `whatsapp-message ${isSent ? 'sent' : 'received'} pop-in`;
            if (temporaryId) wrapper.dataset.tempId = temporaryId;
            
            const bubble = document.createElement('div');
            bubble.className = `whatsapp-message-bubble ${imageSrcs.length ? 'has-image' : ''}`;
            
            imageSrcs.forEach(src => {
                const img = document.createElement('img');
                img.src = src;
                img.alt = 'Image';
                img.className = 'whatsapp-message-image';
                bubble.appendChild(img);
            });
            
            if (text) {
                const p = document.createElement('p');
                p.className = 'whatsapp-message-text';
                p.textContent = text;
                bubble.appendChild(p);
            }
            
            const time = document.createElement('div');
            time.className = 'whatsapp-message-time';
            const now = new Date();
            time.textContent = now.toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
            bubble.appendChild(time);
            
            wrapper.appendChild(bubble);
            messagesContainer.appendChild(wrapper);
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
            setTimeout(() => wrapper.classList.remove('pop-in'), 600);
            return wrapper;
        }
        
        // Silent refresh: swap only the messages container
        async function refreshMessagesSilently() {
            if (!messagesContainer) return;
            try {
                messagesContainer.classList.add('soft-reloading');
                const res = await fetch(window.location.href, { credentials: 'same-origin' });
                const html = await res.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newMessages = doc.querySelector('#messagesContainer');
                if (newMessages) {
                    messagesContainer.innerHTML = newMessages.innerHTML;
                    messagesContainer.scrollTop = messagesContainer.scrollHeight;
                }
            } catch (err) {
                console.error('Silent refresh failed', err);
            } finally {
                messagesContainer.classList.remove('soft-reloading');
            }
        }
        
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const message = messageInput.value.trim();
            const studentId = form.querySelector('input[name="student_id"]')?.value;
            
            if (!message && selectedImages.length === 0) return;
            if (!studentId) return;
            
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            // Optimistic render
            const tempId = 'temp-' + Date.now();
            const previewImages = selectedImages
                .map(file => file.preview || '')
                .filter(Boolean);
            const tempNode = appendMessage({ text: message, imageSrcs: previewImages, isSent: false, temporaryId: tempId });
            if (tempNode) tempNode.classList.add('message-sending');
            
            const formData = new FormData();
            formData.append('message', message || '');
            formData.append('student_id', studentId);
            formData.append('action', 'send');
            
            selectedImages.forEach((file, index) => {
                formData.append(`image_${index}`, file);
            });
            
            fetch('api/forum-chat.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    messageInput.style.height = 'auto';
                    selectedImages = [];
                    if (imagePreviewContainer) {
                        imagePreviewContainer.innerHTML = '';
                        imagePreviewContainer.style.display = 'none';
                    }
                    if (fileInput) fileInput.value = '';
                    if (tempNode) tempNode.classList.remove('message-sending');
                    // Silent refresh to reconcile IDs/new replies
                    refreshMessagesSilently();
                } else {
                    if (tempNode) tempNode.remove();
                    alert('فشل إرسال الرسالة: ' + (data.message || 'خطأ غير معروف'));
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                if (tempNode) tempNode.remove();
                alert('حدث خطأ أثناء إرسال الرسالة: ' + error.message);
            })
            .finally(() => {
                sendBtn.disabled = false;
                sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
            });
        });
        
        // Mobile sidebar toggle
        function toggleChatSidebar() {
            const sidebar = document.getElementById('chatSidebar');
            const overlay = document.getElementById('chatSidebarOverlay');
            if (sidebar && overlay) {
                const isShowing = sidebar.classList.contains('show');
                if (isShowing) {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                } else {
                    sidebar.classList.add('show');
                    overlay.classList.add('show');
                }
            }
        }
        
        // Show/hide toggle button on mobile
        function updateMobileToggle() {
            const isMobile = window.innerWidth <= 768;
            const headerToggle = document.getElementById('headerToggleBtn');
            const showStudentsBtn = document.getElementById('showStudentsBtn');
            const sidebar = document.getElementById('chatSidebar');
            const overlay = document.getElementById('chatSidebarOverlay');
            const studentId = document.querySelector('input[name="student_id"]')?.value;
            
            if (isMobile) {
                if (headerToggle) {
                    headerToggle.style.display = studentId ? 'flex' : 'none';
                }
                if (showStudentsBtn) {
                    showStudentsBtn.style.display = 'inline-flex';
                }
                // Show sidebar by default if no student selected
                if (sidebar && !studentId) {
                    sidebar.classList.add('show');
                    if (overlay) overlay.classList.add('show');
                } else if (sidebar && studentId) {
                    sidebar.classList.remove('show');
                    if (overlay) overlay.classList.remove('show');
                }
            } else {
                if (headerToggle) headerToggle.style.display = 'none';
                if (showStudentsBtn) showStudentsBtn.style.display = 'none';
                if (sidebar) sidebar.classList.remove('show');
                if (overlay) overlay.classList.remove('show');
            }
        }
        
        window.addEventListener('resize', updateMobileToggle);
        updateMobileToggle();
        
        // Close sidebar when student is selected on mobile
        const studentLinks = document.querySelectorAll('.chat-student-item');
        studentLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    setTimeout(function() {
                        const sidebar = document.getElementById('chatSidebar');
                        const overlay = document.getElementById('chatSidebarOverlay');
                        if (sidebar) sidebar.classList.remove('show');
                        if (overlay) overlay.classList.remove('show');
                    }, 300);
                }
            });
        });
        
        // Mobile navigation functions
        window.goBackToStudentsList = function() {
            const sidebar = document.getElementById('chatSidebar');
            const chatMain = document.querySelector('.chat-main');
            
            if (sidebar && chatMain) {
                sidebar.classList.remove('mobile-hidden');
                chatMain.classList.remove('mobile-active');
            }
        };
        
        function updateMobileView() {
            const isMobile = window.innerWidth <= 768;
            const chatMain = document.querySelector('.chat-main');
            const sidebar = document.getElementById('chatSidebar');
            const mobileBackBtn = document.getElementById('mobileBackBtn');
            const studentId = document.querySelector('input[name="student_id"]')?.value;
            
            if (isMobile) {
                if (studentId && chatMain && sidebar) {
                    // Student is selected, show chat and hide sidebar
                    chatMain.classList.add('mobile-active');
                    sidebar.classList.add('mobile-hidden');
                    if (mobileBackBtn) {
                        mobileBackBtn.style.display = 'flex';
                    }
                } else {
                    // No student selected, show sidebar
                    if (chatMain) chatMain.classList.remove('mobile-active');
                    if (sidebar) sidebar.classList.remove('mobile-hidden');
                    if (mobileBackBtn) {
                        mobileBackBtn.style.display = 'none';
                    }
                }
            } else {
                // Desktop view - reset mobile classes
                if (chatMain) chatMain.classList.remove('mobile-active');
                if (sidebar) sidebar.classList.remove('mobile-hidden');
                if (mobileBackBtn) {
                    mobileBackBtn.style.display = 'none';
                }
            }
        }
        
        // Call on load and resize
        updateMobileView();
        window.addEventListener('resize', updateMobileView);
        
        // Student Details Modal Functions - Define as global
        window.showStudentDetails = function(student) {
            if (!student) return;
            
            const modal = document.getElementById('studentDetailsModal');
            const body = document.getElementById('studentDetailsBody');
            
            if (!modal || !body) return;
            
            // Build student details HTML
            const html = `
                <div class="student-details-avatar">
                    ${(student.username || 'S').charAt(0).toUpperCase()}
                </div>
                <div class="student-details-field">
                    <div class="student-details-label">الاسم الكامل</div>
                    <div class="student-details-value">${escapeHtml(student.full_name || student.username || 'غير متوفر')}</div>
                </div>
                <div class="student-details-field">
                    <div class="student-details-label">اسم المستخدم</div>
                    <div class="student-details-value">${escapeHtml(student.username || 'غير متوفر')}</div>
                </div>
                <div class="student-details-field">
                    <div class="student-details-label">البريد الإلكتروني</div>
                    <div class="student-details-value">${escapeHtml(student.email || 'غير متوفر')}</div>
                </div>
                ${student.phone ? `
                <div class="student-details-field">
                    <div class="student-details-label">رقم الهاتف</div>
                    <div class="student-details-value">${escapeHtml(student.phone)}</div>
                </div>
                ` : ''}
                ${student.level_name ? `
                <div class="student-details-field">
                    <div class="student-details-label">المستوى التعليمي</div>
                    <div class="student-details-value">${escapeHtml(student.level_name)}</div>
                </div>
                ` : ''}
                ${student.registration_date ? `
                <div class="student-details-field">
                    <div class="student-details-label">تاريخ التسجيل</div>
                    <div class="student-details-value">${new Date(student.registration_date).toLocaleDateString('ar-SA', { year: 'numeric', month: 'long', day: 'numeric' })}</div>
                </div>
                ` : ''}
                <div class="student-details-field">
                    <div class="student-details-label">معرف الطالب</div>
                    <div class="student-details-value">#${student.id}</div>
                </div>
            `;
            
            body.innerHTML = html;
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        
        window.closeStudentDetails = function() {
            const modal = document.getElementById('studentDetailsModal');
            if (modal) {
                modal.classList.remove('show');
                document.body.style.overflow = '';
            }
        }
        
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Close modal when clicking outside
        document.getElementById('studentDetailsModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                closeStudentDetails();
            }
        });
        
        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeStudentDetails();
            }
        });
        
        // Auto-refresh messages every 15 seconds (only if page is visible and user is not typing)
        let isTyping = false;
        let refreshInterval;
        
        if (messageInput) {
            messageInput.addEventListener('focus', function() {
                isTyping = true;
            });
            
            messageInput.addEventListener('blur', function() {
                isTyping = false;
            });
        }
        
        function checkForUpdates() {
            // Only refresh if page is visible, user is not typing, and form is not being submitted
            if (document.visibilityState === 'visible' && !isTyping && (!sendBtn || !sendBtn.disabled) && messagesContainer) {
                // Check for new messages via AJAX first
                const studentId = form.querySelector('input[name="student_id"]');
                if (!studentId || !studentId.value) return;
                
                fetch('api/forum-chat.php?action=check&student_id=' + studentId.value + '&last_message_id=' + getLastMessageId())
                    .then(response => response.json())
                    .then(data => {
                        if (data.has_new_messages) {
                            // Only refresh messages silently if there are actually new messages
                            refreshMessagesSilently();
                        }
                    })
                    .catch(error => {
                        // If check fails, don't refresh
                        console.error('Error checking for updates:', error);
                    });
            }
        }
        
        function getLastMessageId() {
            if (!messagesContainer) return '0';
            const lastMessage = messagesContainer.querySelector('.whatsapp-message:last-child');
            if (lastMessage) {
                return lastMessage.dataset.messageId || '0';
            }
            return '0';
        }
        
        // Only start auto-refresh if there's a messages container and a student is selected
        if (messagesContainer && form && form.querySelector('input[name="student_id"]') && form.querySelector('input[name="student_id"]').value) {
            // Start auto-refresh after 2 seconds, then every 5 seconds
            setTimeout(function() {
                refreshInterval = setInterval(checkForUpdates, 5000);
            }, 2000);
        }
    }
    
    // ============================================
    // Settings System
    // ============================================
    
    const settingsBtn = document.getElementById('settingsBtn');
    const settingsModal = document.getElementById('settingsModal');
    const settingsCloseBtn = document.getElementById('settingsCloseBtn');
    const saveSettingsBtn = document.getElementById('saveSettingsBtn');
    const resetSettingsBtn = document.getElementById('resetSettingsBtn');
    
    const gradientColor1 = document.getElementById('gradientColor1');
    const gradientColor2 = document.getElementById('gradientColor2');
    const backgroundColor = document.getElementById('backgroundColor');
    const backgroundImage = document.getElementById('backgroundImage');
    const backgroundPreview = document.getElementById('backgroundPreview');
    
    const gradientColor1Value = document.getElementById('gradientColor1Value');
    const gradientColor2Value = document.getElementById('gradientColor2Value');
    const backgroundColorValue = document.getElementById('backgroundColorValue');
    
    // Default settings
    const defaultSettings = {
        gradientColor1: '#ffffff',
        gradientColor2: '#ffffff',
        backgroundColor: '#000000',
        backgroundImage: null
    };
    
    // Load saved settings
    function loadSettings() {
        const saved = localStorage.getItem('adminChatSettings');
        if (saved) {
            try {
                const settings = JSON.parse(saved);
                gradientColor1.value = settings.gradientColor1 || defaultSettings.gradientColor1;
                gradientColor2.value = settings.gradientColor2 || defaultSettings.gradientColor2;
                backgroundColor.value = settings.backgroundColor || defaultSettings.backgroundColor;
                
                updateColorValues();
                applySettings(settings);
                
                if (settings.backgroundImage) {
                    backgroundPreview.style.backgroundImage = `url(${settings.backgroundImage})`;
                    backgroundPreview.classList.add('show');
                }
            } catch (e) {
                console.error('Error loading settings:', e);
            }
        }
    }
    
    // Apply settings to page
    function applySettings(settings) {
        const sentMessages = document.querySelectorAll('.whatsapp-message.sent .whatsapp-message-bubble');
        sentMessages.forEach(bubble => {
            bubble.style.background = `linear-gradient(135deg, ${settings.gradientColor1} 0%, ${settings.gradientColor2} 100%)`;
        });
        
        // Apply background
        const chatMain = document.querySelector('.chat-main');
        const whatsappMessages = document.querySelector('.whatsapp-messages');
        
        if (settings.backgroundImage) {
            if (chatMain) {
                chatMain.style.backgroundColor = 'transparent';
                chatMain.style.backgroundImage = `url(${settings.backgroundImage})`;
                chatMain.style.backgroundSize = 'cover';
                chatMain.style.backgroundPosition = 'center';
                chatMain.style.backgroundAttachment = 'fixed';
            }
            if (whatsappMessages) {
                whatsappMessages.style.backgroundColor = 'transparent';
            }
        } else {
            if (chatMain) {
                chatMain.style.backgroundColor = settings.backgroundColor;
                chatMain.style.backgroundImage = 'none';
            }
        }
    }
    
    // Save settings
    function saveSettings() {
        const settings = {
            gradientColor1: gradientColor1.value,
            gradientColor2: gradientColor2.value,
            backgroundColor: backgroundColor.value,
            backgroundImage: backgroundPreview.style.backgroundImage ? 
                backgroundPreview.style.backgroundImage.replace(/^url\(["']?/, '').replace(/["']?\)$/, '') : null
        };
        
        localStorage.setItem('adminChatSettings', JSON.stringify(settings));
        applySettings(settings);
        closeSettings();
        
        // Show success message
        const btn = saveSettingsBtn;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> تم الحفظ!';
        btn.disabled = true;
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }, 2000);
    }
    
    // Reset to defaults
    function resetSettings() {
        if (confirm('هل تريد إعادة تعيين جميع الإعدادات إلى الإعدادات الافتراضية؟')) {
            gradientColor1.value = defaultSettings.gradientColor1;
            gradientColor2.value = defaultSettings.gradientColor2;
            backgroundColor.value = defaultSettings.backgroundColor;
            backgroundPreview.style.backgroundImage = '';
            backgroundPreview.classList.remove('show');
            backgroundImage.value = '';
            
            updateColorValues();
            localStorage.removeItem('adminChatSettings');
            applySettings(defaultSettings);
        }
    }
    
    // Update color value displays
    function updateColorValues() {
        gradientColor1Value.textContent = gradientColor1.value;
        gradientColor2Value.textContent = gradientColor2.value;
        backgroundColorValue.textContent = backgroundColor.value;
    }
    
    // Open settings
    function openSettings() {
        settingsModal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
    
    // Close settings
    function closeSettings() {
        settingsModal.classList.remove('show');
        document.body.style.overflow = '';
    }
    
    // Event listeners for settings
    if (settingsBtn) {
        settingsBtn.addEventListener('click', openSettings);
    }
    
    if (settingsCloseBtn) {
        settingsCloseBtn.addEventListener('click', closeSettings);
    }
    
    if (settingsModal) {
        settingsModal.addEventListener('click', function(e) {
            if (e.target === settingsModal) {
                closeSettings();
            }
        });
    }
    
    if (saveSettingsBtn) {
        saveSettingsBtn.addEventListener('click', saveSettings);
    }
    
    if (resetSettingsBtn) {
        resetSettingsBtn.addEventListener('click', resetSettings);
    }
    
    // Color picker changes
    if (gradientColor1) {
        gradientColor1.addEventListener('input', updateColorValues);
    }
    
    if (gradientColor2) {
        gradientColor2.addEventListener('input', updateColorValues);
    }
    
    if (backgroundColor) {
        backgroundColor.addEventListener('input', updateColorValues);
    }
    
    // Background image upload
    if (backgroundImage) {
        backgroundImage.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    backgroundPreview.style.backgroundImage = `url(${event.target.result})`;
                    backgroundPreview.classList.add('show');
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Close on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && settingsModal.classList.contains('show')) {
            closeSettings();
        }
    });
    
    // Load settings on page load
    loadSettings();
});
</script>

<?php include 'includes/admin-footer.php'; ?>

