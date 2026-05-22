<?php
require_once '../config/config.php';
require_login('student');
require_once '../includes/live_access_helper.php';

$user_id = $_SESSION['user_id'];
$live_id = (int)($_GET['id'] ?? 0);
$access_code = $_GET['code'] ?? '';

if (!$live_id || !$access_code) {
    header('Location: lives.php?error=invalid_params');
    exit;
}

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$page_title = __('join_live_session', 'Join Live Session');
$additional_css = ['join-live.css'];

// Get live session details
try {
    $live = $db->fetchOne("SELECT l.*, lv.name as level_name, s.name as subject_name
                           FROM lives l 
                           JOIN levels lv ON l.level_id = lv.id 
                           LEFT JOIN subjects s ON l.subject_id = s.id 
                           WHERE l.id = ?", [$live_id]);
    
    if (!$live) {
        header('Location: lives.php?error=session_not_found');
        exit;
    }
} catch (Exception $e) {
    header('Location: lives.php?error=database_error');
    exit;
}

// Verify access code
if ($live['access_code'] !== $access_code) {
    header('Location: lives.php?error=invalid_access_code');
    exit;
}

// Check if student has access
if (!canAccessLive($user_id, $live_id)) {
    $access_requirements = getLiveAccessRequirements($live_id);
    $access_denied = true;
} else {
    $access_denied = false;
}

// Check if session is active (can join)
$is_active = isLiveSessionActive($live_id);
$can_join = !$access_denied && $is_active;

// Log attendance if joining
if ($can_join && isset($_GET['join'])) {
    logLiveAttendance($user_id, $live_id);
    // Redirect to Google Meet
    header('Location: ' . $live['google_meet_link']);
    exit;
}

include 'includes/student_header.php';
?>

<div class="container py-8">
    <div class="max-w-2xl mx-auto">
        
        <?php if ($access_denied): ?>
            <!-- Access Denied -->
            <div class="card border-red-200 bg-red-50">
                <div class="card-body text-center">
                    <div class="text-red-500 text-6xl mb-4">
                        <?php echo icon('x-circle', '2xl'); ?>
                    </div>
                    <h2 class="text-2xl font-bold text-red-700 mb-3"><?php _e('access_denied', 'Access Denied'); ?></h2>
                    <p class="text-red-600 mb-4">
                        <?php _e('no_access_live_session', 'You don\'t have access to this live session. You need an active pack with live sessions enabled.'); ?>
                    </p>
                    
                    <?php if ($access_requirements): ?>
                        <div class="bg-white p-4 rounded-lg border mb-4">
                            <h4 class="font-semibold mb-2"><?php _e('required_access', 'Required Access'); ?>:</h4>
                            <ul class="text-left space-y-1">
                                <li><strong><?php _e('level', 'Level'); ?>:</strong> <?php echo htmlspecialchars($access_requirements['level']); ?></li>
                                <li><strong><?php _e('subject', 'Subject'); ?>:</strong> <?php echo htmlspecialchars($access_requirements['subject']); ?></li>
                                <li><strong><?php _e('pack', 'Pack'); ?>:</strong> <?php _e('must_have_live_enabled', 'Must have live sessions enabled'); ?></li>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <a href="dashboard.php" class="btn btn-primary">
                        <?php echo icon('arrow-left', 'sm'); ?> <?php _e('back_to_dashboard', 'Back to Dashboard'); ?>
                    </a>
                </div>
            </div>
            
        <?php elseif (!$is_active): ?>
            <!-- Session Not Active -->
            <div class="card border-yellow-200 bg-yellow-50">
                <div class="card-body text-center">
                    <div class="text-yellow-500 text-6xl mb-4">
                        <?php echo icon('clock', '2xl'); ?>
                    </div>
                    <h2 class="text-2xl font-bold text-yellow-700 mb-3"><?php _e('session_not_available', 'Session Not Available'); ?></h2>
                    
                    <?php
                    $now = time();
                    $startTime = strtotime($live['scheduled_at']);
                    $joinTime = $startTime - (10 * 60); // 10 minutes before
                    $endTime = $startTime + ($live['duration_minutes'] * 60);
                    
                    if ($now < $joinTime) {
                        $timeUntil = $joinTime - $now;
                        $hours = floor($timeUntil / 3600);
                        $minutes = floor(($timeUntil % 3600) / 60);
                        echo "<p class='text-yellow-600 mb-4'>" . str_replace(['{hours}', '{minutes}'], [$hours, $minutes], __('join_session_in', 'You can join this session in {hours}h {minutes}m')) . "</p>";
                    } elseif ($now > $endTime) {
                        echo "<p class='text-yellow-600 mb-4'>" . __('session_ended', 'This session has ended') . "</p>";
                    }
                    ?>
                    
                    <div class="bg-white p-4 rounded-lg border mb-4">
                        <h4 class="font-semibold mb-2"><?php _e('session_details', 'Session Details'); ?>:</h4>
                        <p><strong><?php _e('title', 'Title'); ?>:</strong> <?php echo htmlspecialchars($live['title']); ?></p>
                        <p><strong><?php _e('level', 'Level'); ?>:</strong> <?php echo htmlspecialchars($live['level_name']); ?></p>
                        <?php if ($live['subject_name']): ?>
                            <p><strong><?php _e('subject', 'Subject'); ?>:</strong> <?php echo htmlspecialchars($live['subject_name']); ?></p>
                        <?php endif; ?>
                        <p><strong><?php _e('start_time', 'Start Time'); ?>:</strong> <?php echo format_date($live['scheduled_at'], 'M j, Y g:i A'); ?></p>
                        <p><strong><?php _e('duration', 'Duration'); ?>:</strong> <?php echo $live['duration_minutes']; ?> <?php _e('minutes', 'minutes'); ?></p>
                    </div>
                    
                    <a href="lives.php" class="btn btn-primary">
                        <?php echo icon('arrow-left', 'sm'); ?> <?php _e('back_to_live_sessions', 'Back to Live Sessions'); ?>
                    </a>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Ready to Join -->
            <div class="card border-green-200 bg-green-50">
                <div class="card-body text-center">
                    <div class="text-green-500 text-6xl mb-4">
                        <?php echo icon('video-camera', '2xl'); ?>
                    </div>
                    <h2 class="text-2xl font-bold text-green-700 mb-3"><?php _e('ready_to_join', 'Ready to Join'); ?></h2>
                    <p class="text-green-600 mb-4">
                        <?php _e('have_access_join', 'You have access to this live session. Click the button below to join the Google Meet.'); ?>
                    </p>
                    
                    <div class="bg-white p-4 rounded-lg border mb-6">
                        <h4 class="font-semibold mb-2"><?php _e('session_details', 'Session Details'); ?>:</h4>
                        <p><strong><?php _e('title', 'Title'); ?>:</strong> <?php echo htmlspecialchars($live['title']); ?></p>
                        <p><strong><?php _e('level', 'Level'); ?>:</strong> <?php echo htmlspecialchars($live['level_name']); ?></p>
                        <?php if ($live['subject_name']): ?>
                            <p><strong><?php _e('subject', 'Subject'); ?>:</strong> <?php echo htmlspecialchars($live['subject_name']); ?></p>
                        <?php endif; ?>
                        <p><strong><?php _e('duration', 'Duration'); ?>:</strong> <?php echo $live['duration_minutes']; ?> <?php _e('minutes', 'minutes'); ?></p>
                    </div>
                    
                    <div class="space-y-3">
                        <a href="?id=<?php echo $live_id; ?>&code=<?php echo $access_code; ?>&join=1" 
                           class="btn btn-primary btn-lg w-full">
                            <?php echo icon('video-camera', 'md'); ?> <?php _e('join_google_meet', 'Join Google Meet'); ?>
                        </a>
                        
                        <a href="lives.php" class="btn btn-outline w-full">
                            <?php echo icon('arrow-left', 'sm'); ?> <?php _e('back_to_live_sessions', 'Back to Live Sessions'); ?>
                        </a>
                    </div>
                </div>
            </div>
            
        <?php endif; ?>
        
    </div>
</div>

<?php include 'includes/student_footer.php'; ?>
