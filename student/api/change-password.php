<?php
/**
 * API endpoint to change student password
 */
require_once '../../config/config.php';
require_login('student');

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$current_lang = get_current_language();
$is_arabic = ($current_lang === 'ar');

$input = json_decode(file_get_contents('php://input'), true);
$current_password = $input['current_password'] ?? '';
$new_password = $input['new_password'] ?? '';
$confirm_password = $input['confirm_password'] ?? '';

// Validation
if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $is_arabic ? 'يرجى ملء جميع الحقول.' : 'Please fill in all fields.'
    ]);
    exit;
}

if ($new_password !== $confirm_password) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $is_arabic ? 'كلمات المرور غير متطابقة.' : 'Passwords do not match.'
    ]);
    exit;
}

if (strlen($new_password) < PASSWORD_MIN_LENGTH) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $is_arabic 
            ? 'يجب أن تكون كلمة المرور على الأقل ' . PASSWORD_MIN_LENGTH . ' أحرف.' 
            : 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.'
    ]);
    exit;
}

try {
    // Get current user password
    $user = $db->fetchOne("SELECT password FROM users WHERE id = ?", [$user_id]);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode([
            'success' => false, 
            'message' => $is_arabic ? 'المستخدم غير موجود.' : 'User not found.'
        ]);
        exit;
    }
    
    // Verify current password
    if (!password_verify($current_password, $user['password'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false, 
            'message' => $is_arabic ? 'كلمة المرور الحالية غير صحيحة.' : 'Current password is incorrect.'
        ]);
        exit;
    }
    
    // Hash new password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update password
    $db->query("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?", [$hashed_password, $user_id]);
    
    // Log activity
    log_activity($user_id, 'password_change', 'User changed password');
    
    echo json_encode([
        'success' => true,
        'message' => $is_arabic ? 'تم تغيير كلمة المرور بنجاح.' : 'Password changed successfully.'
    ]);
} catch (Exception $e) {
    error_log("Password change error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => $is_arabic ? 'فشل تغيير كلمة المرور. يرجى المحاولة مرة أخرى.' : 'Failed to change password. Please try again.'
    ]);
}
?>



