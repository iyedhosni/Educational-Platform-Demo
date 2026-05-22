<?php
require_once '../config/config.php';
require_once __DIR__ . '/includes/forum_functions.php';

// Only logged-in students can access
require_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? 'student';

// Check if user is a student
if (!in_array($user_role, ['student'])) {
    header('Location: index.php');
    exit();
}

$page_title = 'احنا معاك - مساحتك الآمنة';
$error_message = '';
$success_message = '';

// Get user info
$user = $db->fetchOne("SELECT full_name, username FROM users WHERE id = ?", [$user_id]);

// Get messages between student and any admin
try {
    $messages = $db->fetchAll("
        SELECT 
            m.*,
            CASE 
                WHEN m.is_from_student = 1 THEN 'student'
                ELSE 'admin'
            END as sender_type,
            CASE 
                WHEN m.is_from_student = 1 THEN NULL
                ELSE u.full_name
            END as admin_name
        FROM forum_anonymous_messages m
        LEFT JOIN users u ON m.admin_id = u.id
        WHERE m.student_id = ?
        ORDER BY m.created_at ASC
    ", [$user_id]);
    
    // Mark admin messages as read
    $db->query("UPDATE forum_anonymous_messages SET is_read = 1 WHERE student_id = ? AND is_from_student = 0 AND is_read = 0", [$user_id]);
} catch (Exception $e) {
    $messages = [];
    error_log("Failed to get messages: " . $e->getMessage());
}

include __DIR__ . '/includes/forum-header.php';
?>

<style>
    .forum-main {
        background: #000000 !important;
        padding: 20px !important;
        position: relative;
        overflow: hidden;
    }
    
    .forum-main::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: 
            radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
            radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
            radial-gradient(circle at 40% 20%, rgba(255, 255, 255, 0.03) 0%, transparent 40%);
        pointer-events: none;
    }
    
    .forum-main::after {
        content: '';
        position: absolute;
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
    }
    
    @keyframes scan {
        0% {
            transform: translateY(0);
        }
        100% {
            transform: translateY(50px);
        }
    }
    
    .whatsapp-chat-container {
        max-width: 1200px;
        margin: 0 auto;
        height: calc(100vh - 160px);
        display: flex;
        flex-direction: column;
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(40px) saturate(180%);
        -webkit-backdrop-filter: blur(40px) saturate(180%);
        border-radius: 32px;
        border: 2px solid rgba(255, 255, 255, 0.18);
        box-shadow: 
            0 8px 32px 0 rgba(0, 0, 0, 0.6),
            inset 0 2px 4px 0 rgba(255, 255, 255, 0.15),
            0 24px 80px rgba(0, 0, 0, 0.8),
            inset 0 -2px 8px rgba(255, 255, 255, 0.05);
        overflow: hidden;
        position: relative;
        z-index: 1;
        transform: perspective(1000px) translateZ(0);
    }
    
    .whatsapp-chat-container::before {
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
    
    .whatsapp-chat-wrapper {
        width: 100%;
        height: 100%;
    }
    
    .whatsapp-chat-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: rgba(0, 0, 0, 0.4);
        position: relative;
        overflow: hidden;
    }
    
    .whatsapp-chat-content::before {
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
    
    .whatsapp-chat-content::after {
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
    
    .whatsapp-header {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.12) 100%);
        backdrop-filter: blur(30px) saturate(180%);
        -webkit-backdrop-filter: blur(30px) saturate(180%);
        color: white;
        padding: 20px 28px;
        display: flex;
        align-items: center;
        gap: 16px;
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
        background: linear-gradient(90deg, 
            transparent, 
            rgba(255, 255, 255, 0.5) 20%,
            rgba(255, 255, 255, 0.5) 80%,
            transparent
        );
    }
    
    .whatsapp-header-avatar {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.2) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 24px;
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
    }
    
    .whatsapp-header-avatar::before {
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
    
    @keyframes shimmer {
        0% {
            transform: rotate(45deg) translateX(-100%);
        }
        100% {
            transform: rotate(45deg) translateX(100%);
        }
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
    }
    
    .whatsapp-messages::-webkit-scrollbar {
        width: 6px;
    }
    
    .whatsapp-messages::-webkit-scrollbar-track {
        background: transparent;
    }
    
    .whatsapp-messages::-webkit-scrollbar-thumb {
        background: rgba(0,0,0,0.2);
        border-radius: 3px;
    }
    
    .whatsapp-messages::-webkit-scrollbar-thumb:hover {
        background: rgba(0,0,0,0.3);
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
    
    .whatsapp-message.received .whatsapp-message-avatar,
    .whatsapp-message-avatar.received-avatar {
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
        background: linear-gradient(135deg, rgba(33, 216, 216, 0.12) 0%, rgba(0, 158, 250, 0.57) 100%);
        border-top-left-radius: 6px;
        border-bottom-left-radius: 6px;
        box-shadow: 
            0 8px 24px rgba(255, 255, 255, 0.15),
            inset 0 2px 4px rgba(255, 255, 255, 0.2),
            0 12px 40px rgba(0, 0, 0, 0.6),
            inset 0 -1px 2px rgba(0, 0, 0, 0.2);
        border: 1.5px solid rgba(255, 255, 255, 0.3);
        color: #ffffff;
    }
    
    .whatsapp-message.sent .whatsapp-message-bubble:hover {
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
    }
    
    .whatsapp-message.received .whatsapp-message-bubble:hover {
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
        gap: 8px;
        padding: 8px 16px;
        background: #f0f2f5;
        border-top: 1px solid rgba(0,0,0,0.08);
        flex-wrap: wrap;
    }
    
    .whatsapp-image-preview-item {
        position: relative;
        width: 80px;
        height: 80px;
        border-radius: 8px;
        overflow: hidden;
        background: #e5e7eb;
        flex-shrink: 0;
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
        background: rgba(0,0,0,0.6);
        border: none;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 12px;
        transition: background 0.2s;
    }
    
    .whatsapp-image-preview-remove:hover {
        background: rgba(220, 38, 38, 0.9);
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
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.2) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: none;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 
            0 8px 24px rgba(255, 255, 255, 0.2),
            0 0 0 2px rgba(255, 255, 255, 0.25),
            inset 0 2px 8px rgba(255, 255, 255, 0.2),
            inset 0 -2px 8px rgba(0, 0, 0, 0.3);
        border: 1.5px solid rgba(255, 255, 255, 0.3);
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
        transform: rotate(45deg) translateX(-100%);
        transition: transform 0.6s;
    }
    
    .whatsapp-send-btn:hover::before {
        transform: rotate(45deg) translateX(100%);
    }
    
    .whatsapp-send-btn:hover {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.25) 0%, rgba(255, 255, 255, 0.3) 100%);
        transform: perspective(1000px) translateZ(15px) translateY(-2px) scale(1.05);
        box-shadow: 
            0 12px 32px rgba(255, 255, 255, 0.3),
            0 0 0 2px rgba(255, 255, 255, 0.4),
            inset 0 2px 8px rgba(255, 255, 255, 0.3),
            inset 0 -2px 8px rgba(0, 0, 0, 0.2);
        border-color: rgba(255, 255, 255, 0.5);
    }
    
    .whatsapp-send-btn:active {
        transform: perspective(1000px) translateZ(5px) scale(0.98);
    }
    
    .whatsapp-send-btn:disabled {
        background: linear-gradient(135deg, #d1d5db 0%, #9ca3af 100%);
        cursor: not-allowed;
        transform: none;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .whatsapp-info-banner {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.12) 100%);
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);
        border: 1.5px solid rgba(255, 255, 255, 0.25);
        border-radius: 18px;
        padding: 18px 24px;
        margin: 16px 20px;
        text-align: center;
        color: rgba(255, 255, 255, 0.9);
        font-size: 13px;
        font-weight: 500;
        line-height: 1.7;
        box-shadow: 
            0 8px 24px rgba(255, 255, 255, 0.1),
            inset 0 2px 4px rgba(255, 255, 255, 0.15),
            inset 0 -1px 2px rgba(0, 0, 0, 0.2);
        position: relative;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.4);
    }
    
    .whatsapp-info-banner::before {
        content: '🔒';
        margin-left: 8px;
        font-size: 16px;
        filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
    }
    
    .whatsapp-info-banner::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 20px;
        right: 20px;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    }
    
    .chat-empty-state {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        text-align: center;
        padding: 60px 40px;
        position: relative;
    }
    
    .chat-empty-state::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.08) 0%, transparent 70%);
        border-radius: 50%;
        animation: pulse 3s ease-in-out infinite;
    }
    
    @keyframes pulse {
        0%, 100% {
            transform: translate(-50%, -50%) scale(1);
            opacity: 0.5;
        }
        50% {
            transform: translate(-50%, -50%) scale(1.1);
            opacity: 0.3;
        }
    }
    
    .chat-empty-state-icon {
        font-size: 90px;
        margin-bottom: 24px;
        color: rgba(255, 255, 255, 0.9);
        filter: drop-shadow(0 4px 12px rgba(255, 255, 255, 0.3));
        position: relative;
        z-index: 1;
        animation: float 3s ease-in-out infinite;
    }
    
    @keyframes float {
        0%, 100% {
            transform: translateY(0);
        }
        50% {
            transform: translateY(-10px);
        }
    }
    
    .chat-empty-state h3 {
        font-size: 28px;
        font-weight: 700;
        margin: 0 0 20px 0;
        color: #ffffff;
        text-shadow: 0 2px 8px rgba(255, 255, 255, 0.3), 0 0 20px rgba(255, 255, 255, 0.2);
        position: relative;
        z-index: 1;
    }
    
    .chat-empty-state p {
        font-size: 15px;
        line-height: 1.8;
        color: rgba(255, 255, 255, 0.8);
        max-width: 600px;
        font-weight: 400;
        position: relative;
        z-index: 1;
        text-shadow: 0 1px 4px rgba(0, 0, 0, 0.5);
    }
    
    /* Mobile Responsive */
    @media (max-width: 960px) {
        .forum-main {
            padding: 10px !important;
        }
        
        .whatsapp-chat-container {
            height: calc(100vh - 80px);
            border-radius: 8px;
            max-width: 100%;
        }
    }
    
    @media (max-width: 768px) {
        .forum-main {
            padding: 8px !important;
        }
        
        .whatsapp-chat-container {
            height: calc(100vh - 70px);
            border-radius: 6px;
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
        
        .whatsapp-info-banner {
            margin: 12px;
            padding: 12px 14px;
            font-size: 12px;
        }
        
        .chat-empty-state {
            padding: 40px 20px;
        }
        
        .chat-empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .chat-empty-state h3 {
            font-size: 20px;
        }
        
        .chat-empty-state p {
            font-size: 14px;
        }
    }
    
    @media (max-width: 480px) {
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
    }
</style>

<div class="forum-container">
    <?php include __DIR__ . '/includes/forum-sidebar.php'; ?>
    
    <main class="forum-main">
        <div class="whatsapp-chat-wrapper">
            <div class="whatsapp-chat-container">
                <div class="whatsapp-chat-content">
                    <div class="whatsapp-header">
                <div class="whatsapp-header-avatar">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="whatsapp-header-info">
                    <h3 class="whatsapp-header-title">الإدارة - سلكها</h3>
                    <p class="whatsapp-header-subtitle">مساحتك الآمنة والخاصة</p>
                </div>
                <button class="whatsapp-settings-btn" id="settingsBtn" title="الإعدادات">
                    <i class="fas fa-cog"></i>
                </button>
            </div>
            
            <?php if (empty($messages)): ?>
                <div class="chat-empty-state">
                    <div class="chat-empty-state-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>مرحباً بك في مساحتك الآمنة</h3>
                    <p>
                        احنا معاك هي مساحتك الآمنة والخاصة جدا داخل منصة "سلكها". لأننا ندرك أن ضغط البكالوريا ليس دراسيا فقط بل نفسيا أيضا، أتحنا لك هذه القناة لتتحدث بحرية عن مخاوفك قلقك، أو أي مشكلة تعيق تركيزك. راسل الإدارة واشرح ما بداخلك بسرية تامة وخاصية إخفاء الهوية (Anonymous). لا أحد سيعرف من أنت، لكننا سنكون هنا لنسمعك، ندعمك، ونوجهك.
                    </p>
                </div>
            <?php else: ?>
                <div class="whatsapp-info-banner">
                    رسائلك محمية ومشفرة. يمكنك التحدث بحرية تامة.
                </div>
                
                <div class="whatsapp-messages" id="messagesContainer">
                    <?php foreach ($messages as $message): ?>
                        <div class="whatsapp-message <?php echo $message['is_from_student'] ? 'sent' : 'received'; ?>" data-message-id="<?php echo $message['id']; ?>">
                            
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
                        
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
                    <div id="imagePreviewContainer" class="whatsapp-image-preview" style="display: none;"></div>
                    <form id="messageForm" class="whatsapp-input-container">
                        <div class="whatsapp-input-wrapper">
                            <button type="button" class="whatsapp-attach-btn" id="attachBtn" title="إرفاق صورة">
                                <i class="fas fa-image"></i>
                            </button>
                            <textarea 
                                id="messageInput" 
                                class="whatsapp-input" 
                                placeholder="اكتب رسالتك أو أرفق صورة..."
                                rows="1"
                                maxlength="5000"></textarea>
                            <input type="file" id="fileInput" class="whatsapp-file-input" accept="image/*" multiple>
                        </div>
                        <button type="submit" class="whatsapp-send-btn" id="sendBtn">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
    
    <?php include __DIR__ . '/includes/forum-rightbar.php'; ?>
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
                        <input type="color" class="color-picker" id="gradientColor1" value="#21d8d8">
                        <span class="color-value" id="gradientColor1Value">#21d8d8</span>
                    </div>
                </div>
                <div class="settings-group">
                    <label class="settings-label">اللون الثاني (إلى)</label>
                    <div class="color-picker-wrapper">
                        <input type="color" class="color-picker" id="gradientColor2" value="#009efa">
                        <span class="color-value" id="gradientColor2Value">#009efa</span>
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
    
    // Auto-resize textarea
    messageInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 100) + 'px';
    });
    
    // Scroll to bottom on load
    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
    
    // Silently refresh messages by re-fetching the page and swapping the messages DOM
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
                selectedImages.push(file);
                addImagePreview(file);
            }
        });
        updateImagePreview();
    });
    
    function addImagePreview(file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewItem = document.createElement('div');
            previewItem.className = 'whatsapp-image-preview-item';
            previewItem.dataset.filename = file.name;
            
            const img = document.createElement('img');
            img.src = e.target.result;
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
        };
        reader.readAsDataURL(file);
    }
    
    function updateImagePreview() {
        if (selectedImages.length === 0) {
            imagePreviewContainer.style.display = 'none';
        }
    }
    
    // Define openImageModal as a global function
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
        
        // Add animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }
            @keyframes fadeOut {
                from { opacity: 1; }
                to { opacity: 0; }
            }
            @keyframes zoomIn {
                from { transform: scale(0.8); opacity: 0; }
                to { transform: scale(1); opacity: 1; }
            }
        `;
        if (!document.querySelector('#imageModalStyles')) {
            style.id = 'imageModalStyles';
            document.head.appendChild(style);
        }
    };
    
    // Append a message to the list with a small pop animation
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
        // Remove pop-in after animation end to keep DOM clean
        setTimeout(() => wrapper.classList.remove('pop-in'), 600);
        return wrapper;
    }
    
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const message = messageInput.value.trim();
        if (!message && selectedImages.length === 0) return;
        
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        
        // Prepare optimistic render
        const tempId = 'temp-' + Date.now();
        const previewImages = selectedImages
            .map(file => file.preview || '')
            .filter(Boolean);
        const tempNode = appendMessage({ text: message, imageSrcs: previewImages, isSent: true, temporaryId: tempId });
        if (tempNode) tempNode.classList.add('message-sending');
        
        const formData = new FormData();
        formData.append('message', message || '');
        formData.append('action', 'send');
        
        selectedImages.forEach((file, index) => {
            formData.append(`image_${index}`, file);
        });
        
        fetch('api/anonymous-chat.php', {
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
                imagePreviewContainer.innerHTML = '';
                imagePreviewContainer.style.display = 'none';
                fileInput.value = '';
                if (tempNode) tempNode.classList.remove('message-sending');
                // Trigger a silent refresh for any new admin replies
                if (typeof checkForUpdates === 'function') {
                    checkForUpdates();
                }
            } else {
                if (tempNode) tempNode.remove();
                alert('فشل إرسال الرسالة: ' + (data.message || 'خطأ غير معروف'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (tempNode) tempNode.remove();
            alert('حدث خطأ أثناء إرسال الرسالة');
        })
        .finally(() => {
            sendBtn.disabled = false;
            sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
        });
    });
    
    // Auto-refresh messages every 15 seconds (only if page is visible and user is not typing)
    let isTyping = false;
    let refreshInterval;
    
    messageInput.addEventListener('focus', function() {
        isTyping = true;
    });
    
    messageInput.addEventListener('blur', function() {
        isTyping = false;
    });
    
    function checkForUpdates() {
        // Only refresh if page is visible, user is not typing, and form is not being submitted
        if (document.visibilityState === 'visible' && !isTyping && !sendBtn.disabled) {
            // Check for new messages via AJAX first
            fetch('api/anonymous-chat.php?action=check&last_message_id=' + getLastMessageId())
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
    
    // Only start auto-refresh if there's a messages container (i.e., messages exist)
    if (messagesContainer) {
        // Start auto-refresh after 2 seconds, then every 5 seconds
        setTimeout(function() {
            refreshInterval = setInterval(checkForUpdates, 5000);
        }, 2000);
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
        gradientColor1: '#21d8d8',
        gradientColor2: '#009efa',
        backgroundColor: '#000000',
        backgroundImage: null
    };
    
    // Load saved settings
    function loadSettings() {
        const saved = localStorage.getItem('chatSettings');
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
        const chatContent = document.querySelector('.whatsapp-chat-content');
        const forumMain = document.querySelector('.forum-main');
        
        if (settings.backgroundImage) {
            if (chatContent) {
                chatContent.style.backgroundColor = 'transparent';
                chatContent.style.backgroundImage = `url(${settings.backgroundImage})`;
                chatContent.style.backgroundSize = 'cover';
                chatContent.style.backgroundPosition = 'center';
                chatContent.style.backgroundAttachment = 'fixed';
            }
            if (forumMain) {
                forumMain.style.backgroundColor = 'transparent';
                forumMain.style.backgroundImage = `url(${settings.backgroundImage})`;
                forumMain.style.backgroundSize = 'cover';
                forumMain.style.backgroundPosition = 'center';
                forumMain.style.backgroundAttachment = 'fixed';
            }
        } else {
            if (chatContent) {
                chatContent.style.backgroundColor = settings.backgroundColor;
                chatContent.style.backgroundImage = 'none';
            }
            if (forumMain) {
                forumMain.style.backgroundColor = settings.backgroundColor;
                forumMain.style.backgroundImage = 'none';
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
        
        localStorage.setItem('chatSettings', JSON.stringify(settings));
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
            localStorage.removeItem('chatSettings');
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

<?php include __DIR__ . '/includes/forum-footer.php'; ?>

