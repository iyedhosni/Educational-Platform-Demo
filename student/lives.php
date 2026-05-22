<?php
require_once '../config/config.php';
require_login('student');
require_once '../includes/live_access_helper.php';

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = __('live_sessions', 'Live Sessions');
$additional_css = [];

// Get specific live session ID from URL
$live_id = (int)($_GET['id'] ?? 0);

// Get student's activated packs
try {
    $activated_packs = $db->fetchAll("SELECT DISTINCT p.id, p.name 
                                     FROM packs p 
                                     JOIN pack_codes pc ON p.id = pc.pack_id 
                                     WHERE pc.used_by = ? AND pc.is_used = 1", [$user_id]);
} catch (Exception $e) {
    $activated_packs = [];
}

$pack_ids = array_column($activated_packs, 'id');

if (empty($pack_ids)) {
    // Student has no activated packs
    $upcoming_lives = [];
    $live_now = [];
    $ended_lives = [];
    $current_live = null;
} else {
    // Get live sessions for student's packs
    $placeholders = str_repeat('?,', count($pack_ids) - 1) . '?';
    
    try {
        // Get level IDs from activated packs that have live sessions enabled
        $level_ids = array_unique(array_column(array_filter($activated_packs, fn($p) => $p['enable_live_session']), 'level_id'));
        
        if (empty($level_ids)) {
            $all_lives = [];
        } else {
            $level_placeholders = str_repeat('?,', count($level_ids) - 1) . '?';
            $all_lives = $db->fetchAll("SELECT l.*, lv.name as level_name, s.name as subject_name
                                       FROM lives l 
                                       JOIN levels lv ON l.level_id = lv.id 
                                       LEFT JOIN subjects s ON l.subject_id = s.id 
                                       WHERE l.level_id IN ($level_placeholders) 
                                       ORDER BY l.scheduled_at DESC", $level_ids);
        }
        
        $now = time();
        $upcoming_lives = [];
        $live_now = [];
        $ended_lives = [];
        
        foreach ($all_lives as $live) {
            $scheduled_time = strtotime($live['scheduled_at']);
            $end_time = $scheduled_time + ($live['duration_minutes'] * 60);
            
            if ($now < $scheduled_time) {
                $upcoming_lives[] = $live;
            } elseif ($now >= $scheduled_time && $now <= $end_time) {
                $live_now[] = $live;
                if ($live_id && $live['id'] == $live_id) {
                    $current_live = $live;
                }
            } else {
                $ended_lives[] = $live;
            }
        }
        
        // If specific live ID requested and not found in live_now, get it anyway
        if ($live_id && !$current_live && !empty($level_ids)) {
            $current_live = $db->fetchOne("SELECT l.*, lv.name as level_name, s.name as subject_name
                                          FROM lives l 
                                          JOIN levels lv ON l.level_id = lv.id 
                                          LEFT JOIN subjects s ON l.subject_id = s.id 
                                          WHERE l.id = ? AND l.level_id IN ($level_placeholders)", 
                                          array_merge([$live_id], $level_ids));
        }
        
    } catch (Exception $e) {
        $upcoming_lives = [];
        $live_now = [];
        $ended_lives = [];
        $current_live = null;
    }
}

include 'includes/student_header.php';
?>

<style>
    .lives-container {
        max-width: 1000px;
        margin: 0 auto;
    }
    
    .live-tabs {
        display: flex;
        border-bottom: 2px solid var(--gray-200);
        margin-bottom: 2rem;
        background: var(--white);
        border-radius: var(--border-radius) var(--border-radius) 0 0;
        overflow-x: auto;
    }
    
    .live-tab {
        padding: 1rem 2rem;
        background: none;
        border: none;
        cursor: pointer;
        font-size: 1rem;
        color: var(--gray-600);
        transition: var(--transition);
        white-space: nowrap;
        border-bottom: 3px solid transparent;
    }
    
    .live-tab.active {
        color: var(--primary-color);
        border-bottom-color: var(--primary-color);
        background: var(--gray-50);
    }
    
    .live-tab:hover {
        background: var(--gray-50);
        color: var(--gray-800);
    }
    
    .live-tab-badge {
        background: var(--gray-400);
        color: var(--white);
        padding: 0.25rem 0.5rem;
        border-radius: 50%;
        font-size: 0.75rem;
        margin-left: 0.5rem;
    }
    
    .live-tab.active .live-tab-badge {
        background: var(--primary-color);
    }
    
    .live-tab.live .live-tab-badge {
        background: var(--danger-color);
        animation: pulse 2s infinite;
    }
    
    .live-content {
        background: var(--white);
        border-radius: 0 0 var(--border-radius) var(--border-radius);
        box-shadow: var(--box-shadow);
        min-height: 400px;
    }
    
    .live-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 1.5rem;
        padding: 2rem;
    }
    
    .live-card {
        border: 2px solid var(--gray-200);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        transition: var(--transition);
        position: relative;
    }
    
    .live-card:hover {
        border-color: var(--primary-color);
        box-shadow: var(--box-shadow);
        transform: translateY(-2px);
    }
    
    .live-card.upcoming {
        border-color: var(--info-color);
        background: linear-gradient(135deg, #f0f9ff, #ffffff);
    }
    
    .live-card.live-now {
        border-color: var(--danger-color);
        background: linear-gradient(135deg, #fff5f5, #ffffff);
        animation: glow 2s ease-in-out infinite alternate;
    }
    
    .live-card.ended {
        border-color: var(--gray-400);
        background: linear-gradient(135deg, #f8f9fa, #ffffff);
    }
    
    .live-status {
        position: absolute;
        top: -10px;
        right: 10px;
        padding: 0.25rem 0.75rem;
        border-radius: var(--border-radius);
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .live-status.upcoming {
        background-color: var(--info-color);
        color: var(--white);
    }
    
    .live-status.live {
        background-color: var(--danger-color);
        color: var(--white);
        animation: pulse 2s infinite;
    }
    
    .live-status.ended {
        background-color: var(--gray-400);
        color: var(--white);
    }
    
    .live-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 1rem;
    }
    
    .live-description {
        color: var(--gray-600);
        margin-bottom: 1rem;
        line-height: 1.5;
    }
    
    .live-meta {
        margin-bottom: 1rem;
    }
    
    .live-meta-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }
    
    .live-meta-label {
        color: var(--gray-600);
    }
    
    .live-meta-value {
        color: var(--gray-800);
        font-weight: 500;
    }
    
    .live-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }
    
    .live-actions .btn {
        flex: 1;
    }
    
    .live-player {
        padding: 2rem;
        text-align: center;
    }
    
    .live-player-header {
        margin-bottom: 2rem;
    }
    
    .live-player-title {
        font-size: 2rem;
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 1rem;
    }
    
    .live-player-meta {
        color: var(--gray-600);
        margin-bottom: 1rem;
    }
    
    .live-indicator {
        display: inline-flex;
        align-items: center;
        padding: 0.5rem 1rem;
        background: var(--danger-color);
        color: var(--white);
        border-radius: var(--border-radius);
        font-weight: 500;
        margin-bottom: 2rem;
        animation: pulse 2s infinite;
    }
    
    .live-indicator::before {
        content: '';
        width: 10px;
        height: 10px;
        background-color: var(--white);
        border-radius: 50%;
        margin-right: 0.5rem;
        animation: pulse 2s infinite;
    }
    
    .video-container {
        position: relative;
        width: 100%;
        max-width: 800px;
        margin: 0 auto;
        height: 0;
        padding-bottom: 56.25%; /* 16:9 aspect ratio */
        background-color: var(--gray-900);
        border-radius: var(--border-radius);
        overflow: hidden;
    }
    
    .video-container iframe {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border: none;
    }
    
    .no-lives {
        text-align: center;
        padding: 3rem;
        color: var(--gray-600);
    }
    
    .no-lives h3 {
        margin-bottom: 1rem;
        color: var(--gray-800);
    }
    
    .no-lives p {
        margin-bottom: 2rem;
    }
    
    @keyframes glow {
        from { box-shadow: 0 0 5px rgba(231, 76, 60, 0.5); }
        to { box-shadow: 0 0 20px rgba(231, 76, 60, 0.8); }
    }
    
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.5; }
        100% { opacity: 1; }
    }
    
    /* Mobile Responsive Design */
    @media (max-width: 1200px) {
        .live-grid {
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        }
        
        .lives-container {
            max-width: 900px;
        }
    }
    
    @media (max-width: 992px) {
        .live-tabs {
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .live-tab {
            padding: 0.75rem 1.5rem;
            font-size: 0.9rem;
        }
        
        .live-grid {
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.25rem;
            padding: 1.5rem;
        }
        
        .live-card {
            padding: 1.25rem;
        }
        
        .live-title {
            font-size: 1.1rem;
        }
        
        .live-description {
            font-size: 0.9rem;
        }
        
        .live-meta-item {
            font-size: 0.85rem;
        }
        
        .live-player {
            padding: 1.5rem;
        }
        
        .live-player-title {
            font-size: 1.75rem;
        }
        
        .video-container {
            max-width: 700px;
        }
    }
    
    @media (max-width: 768px) {
        .lives-container {
            max-width: 100%;
            padding: 0 1rem;
        }
        
        .live-tabs {
            flex-direction: column;
            gap: 0;
        }
        
        .live-tab {
            padding: 1rem;
            font-size: 0.85rem;
            border-bottom: 1px solid var(--gray-200);
            border-radius: 0;
        }
        
        .live-tab:first-child {
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .live-tab:last-child {
            border-radius: 0 0 var(--border-radius) var(--border-radius);
        }
        
        .live-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
            padding: 1rem;
        }
        
        .live-card {
            padding: 1rem;
        }
        
        .live-status {
            position: static;
            margin-bottom: 1rem;
            display: inline-block;
        }
        
        .live-title {
            font-size: 1rem;
            margin-bottom: 0.75rem;
        }
        
        .live-description {
            font-size: 0.85rem;
            margin-bottom: 0.75rem;
        }
        
        .live-meta-item {
            font-size: 0.8rem;
            margin-bottom: 0.4rem;
        }
        
        .live-actions {
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .live-actions .btn {
            width: 100%;
            text-align: center;
        }
        
        .live-player {
            padding: 1rem;
        }
        
        .live-player-title {
            font-size: 1.5rem;
        }
        
        .live-player-meta {
            font-size: 0.9rem;
        }
        
        .live-indicator {
            padding: 0.4rem 0.8rem;
            font-size: 0.9rem;
        }
        
        .video-container {
            max-width: 100%;
            margin: 0;
        }
        
        .no-lives {
            padding: 2rem 1rem;
        }
        
        .no-lives h3 {
            font-size: 1.25rem;
        }
        
        .no-lives p {
            font-size: 0.9rem;
        }
    }
    
    @media (max-width: 576px) {
        .lives-container {
            padding: 0 0.5rem;
        }
        
        .live-tab {
            padding: 0.75rem;
            font-size: 0.8rem;
        }
        
        .live-tab-badge {
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
        }
        
        .live-grid {
            padding: 0.75rem;
        }
        
        .live-card {
            padding: 0.75rem;
        }
        
        .live-title {
            font-size: 0.95rem;
        }
        
        .live-description {
            font-size: 0.8rem;
        }
        
        .live-meta-item {
            font-size: 0.75rem;
        }
        
        .live-actions .btn {
            padding: 0.5rem 0.75rem;
            font-size: 0.8rem;
        }
        
        .live-player {
            padding: 0.75rem;
        }
        
        .live-player-title {
            font-size: 1.25rem;
        }
        
        .live-player-meta {
            font-size: 0.85rem;
        }
        
        .live-indicator {
            padding: 0.3rem 0.6rem;
            font-size: 0.8rem;
        }
        
        .no-lives {
            padding: 1.5rem 0.75rem;
        }
        
        .no-lives h3 {
            font-size: 1.1rem;
        }
        
        .no-lives p {
            font-size: 0.85rem;
        }
    }
    
    @media (max-width: 480px) {
        .lives-container {
            padding: 0 0.25rem;
        }
        
        .live-tab {
            padding: 0.6rem;
            font-size: 0.75rem;
        }
        
        .live-tab-badge {
            font-size: 0.65rem;
            padding: 0.15rem 0.3rem;
        }
        
        .live-grid {
            padding: 0.5rem;
        }
        
        .live-card {
            padding: 0.6rem;
        }
        
        .live-title {
            font-size: 0.9rem;
        }
        
        .live-description {
            font-size: 0.75rem;
        }
        
        .live-meta-item {
            font-size: 0.7rem;
        }
        
        .live-actions .btn {
            padding: 0.4rem 0.6rem;
            font-size: 0.75rem;
        }
        
        .live-player {
            padding: 0.5rem;
        }
        
        .live-player-title {
            font-size: 1.1rem;
        }
        
        .live-player-meta {
            font-size: 0.8rem;
        }
        
        .live-indicator {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        .no-lives {
            padding: 1rem 0.5rem;
        }
        
        .no-lives h3 {
            font-size: 1rem;
        }
        
        .no-lives p {
            font-size: 0.8rem;
        }
    }
</style>

<div class="lives-container">
    <h1 class="text-center mb-4"><?php _e('live_learning_sessions', 'Live Learning Sessions'); ?></h1>
    
    <?php if (empty($pack_ids)): ?>
        <div class="card text-center">
            <div class="card-body" style="padding: 3rem;">
                <h3><?php _e('no_active_packs', 'No Active Packs'); ?></h3>
                <p class="text-muted mb-4"><?php _e('activate_pack_for_live', 'You need to activate a learning pack to access live sessions.'); ?></p>
                <a href="activate-pack.php" class="btn btn-primary btn-lg"><?php _e('activate_first_pack', 'Activate Your First Pack'); ?></a>
            </div>
        </div>
    <?php else: ?>
        <!-- Live Tabs -->
        <div class="live-tabs">
            <button class="live-tab <?php echo !$live_id && empty($live_now) ? 'active' : ''; ?>" onclick="showTab('upcoming')">
                <?php _e('upcoming_sessions', 'Upcoming Sessions'); ?>
                <span class="live-tab-badge"><?php echo count($upcoming_lives); ?></span>
            </button>
            <button class="live-tab live <?php echo !empty($live_now) && !$live_id ? 'active' : ''; ?>" onclick="showTab('live')">
                <?php _e('live_now', 'Live Now'); ?>
                <span class="live-tab-badge"><?php echo count($live_now); ?></span>
            </button>
            <button class="live-tab <?php echo $live_id && $current_live ? 'active' : ''; ?>" onclick="showTab('ended')">
                <?php _e('past_sessions', 'Past Sessions'); ?>
                <span class="live-tab-badge"><?php echo count($ended_lives); ?></span>
            </button>
        </div>
        
        <!-- Live Content -->
        <div class="live-content">
            <!-- Upcoming Sessions -->
            <div id="upcoming-content" class="tab-content" style="<?php echo !$live_id && empty($live_now) ? '' : 'display: none;'; ?>">
                <?php if (empty($upcoming_lives)): ?>
                    <div class="no-lives">
                        <h3><?php _e('no_upcoming_sessions', 'No Upcoming Sessions'); ?></h3>
                        <p><?php _e('no_upcoming_live_sessions', 'There are no upcoming live sessions for your activated packs.'); ?></p>
                        <p><?php _e('check_back_later', 'Check back later or contact your teacher for more information.'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="live-grid">
                        <?php foreach ($upcoming_lives as $live): ?>
                            <div class="live-card upcoming">
                                <div class="live-status upcoming"><?php _e('upcoming', 'Upcoming'); ?></div>
                                
                                <h4 class="live-title"><?php echo htmlspecialchars($live['title']); ?></h4>
                                <p class="live-description"><?php echo htmlspecialchars($live['description']); ?></p>
                                
                                <div class="live-meta">
                                    <div class="live-meta-item">
                                        <span class="live-meta-label"><?php _e('level', 'Level'); ?>:</span>
                                        <span class="live-meta-value"><?php echo htmlspecialchars($live['level_name']); ?></span>
                                    </div>
                                    <?php if ($live['subject_name']): ?>
                                        <div class="live-meta-item">
                                            <span class="live-meta-label"><?php _e('subject', 'Subject'); ?>:</span>
                                            <span class="live-meta-value"><?php echo htmlspecialchars($live['subject_name']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="live-meta-item">
                                        <span class="live-meta-label"><?php _e('date_time', 'Date & Time'); ?>:</span>
                                        <span class="live-meta-value">
                                            <?php echo format_date($live['scheduled_at'], 'M j, Y'); ?><br>
                                            <?php echo format_time($live['scheduled_at']); ?>
                                        </span>
                                    </div>
                                    <div class="live-meta-item">
                                        <span class="live-meta-label"><?php _e('duration', 'Duration'); ?>:</span>
                                        <span class="live-meta-value"><?php echo $live['duration_minutes']; ?> <?php _e('minutes', 'minutes'); ?></span>
                                    </div>
                                </div>
                                
                                <div class="live-actions">
                                    <?php 
                                    $can_access = canAccessLive($user_id, $live['id']);
                                    ?>
                                    <?php if ($can_access): ?>
                                        <a href="join-live.php?id=<?php echo $live['id']; ?>&code=<?php echo $live['access_code']; ?>" class="btn btn-primary">
                                            <?php echo icon('video-camera', 'sm'); ?> <?php _e('join_meeting', 'Join Meeting'); ?>
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-outline" disabled title="<?php _e('need_active_pack', 'You need an active pack with live sessions enabled'); ?>">
                                            <?php echo icon('lock-closed', 'sm'); ?> <?php _e('no_access', 'No Access'); ?>
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-outline" onclick="addToCalendar(<?php echo json_encode($live); ?>)"><?php _e('add_to_calendar', 'Add to Calendar'); ?></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Live Now -->
            <div id="live-content" class="tab-content" style="<?php echo !empty($live_now) && !$live_id ? '' : 'display: none;'; ?>">
                <?php if (empty($live_now)): ?>
                    <div class="no-lives">
                        <h3><?php _e('no_live_sessions', 'No Live Sessions'); ?></h3>
                        <p><?php _e('no_live_sessions_now', 'There are currently no live sessions happening.'); ?></p>
                        <p><?php _e('check_upcoming_tab', 'Check the upcoming sessions tab to see what\'s coming next!'); ?></p>
                    </div>
                <?php else: ?>
                    <?php if ($current_live): ?>
                        <div class="live-player">
                            <div class="live-player-header">
                                <div class="live-indicator"><?php _e('live_now', 'LIVE NOW'); ?></div>
                                <h2 class="live-player-title"><?php echo htmlspecialchars($current_live['title']); ?></h2>
                                <div class="live-player-meta">
                                    <strong><?php _e('level', 'Level'); ?>:</strong> <?php echo htmlspecialchars($current_live['level_name']); ?>
                                    <?php if ($current_live['subject_name']): ?>
                                        • <strong><?php _e('subject', 'Subject'); ?>:</strong> <?php echo htmlspecialchars($current_live['subject_name']); ?>
                                    <?php endif; ?>
                                </div>
                                <p><?php echo htmlspecialchars($current_live['description']); ?></p>
                            </div>
                            
                            <div class="video-container">
                                <iframe src="<?php echo get_youtube_embed_url($current_live['youtube_embed_id']); ?>" 
                                        allowfullscreen></iframe>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="live-grid">
                            <?php foreach ($live_now as $live): ?>
                                <div class="live-card live-now">
                                    <div class="live-status live"><?php _e('live_now', 'LIVE NOW'); ?></div>
                                    
                                    <h4 class="live-title"><?php echo htmlspecialchars($live['title']); ?></h4>
                                    <p class="live-description"><?php echo htmlspecialchars($live['description']); ?></p>
                                    
                                    <div class="live-meta">
                                        <div class="live-meta-item">
                                            <span class="live-meta-label">Pack:</span>
                                            <span class="live-meta-value"><?php echo htmlspecialchars($live['pack_name']); ?></span>
                                        </div>
                                        <?php if ($live['subject_name']): ?>
                                            <div class="live-meta-item">
                                                <span class="live-meta-label">Subject:</span>
                                                <span class="live-meta-value"><?php echo htmlspecialchars($live['subject_name']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="live-meta-item">
                                            <span class="live-meta-label">Duration:</span>
                                            <span class="live-meta-value"><?php echo $live['duration_minutes']; ?> minutes</span>
                                        </div>
                                    </div>
                                    
                                    <div class="live-actions">
                                        <?php 
                                        $can_access = canAccessLive($user_id, $live['id']);
                                        ?>
                                        <?php if ($can_access): ?>
                                            <a href="join-live.php?id=<?php echo $live['id']; ?>&code=<?php echo $live['access_code']; ?>" class="btn btn-danger">
                                                <?php echo icon('video-camera', 'sm'); ?> <?php _e('join_live_session', 'Join Live Session'); ?>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-outline" disabled title="<?php _e('need_active_pack', 'You need an active pack with live sessions enabled'); ?>">
                                                <?php echo icon('lock-closed', 'sm'); ?> <?php _e('no_access', 'No Access'); ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <!-- Past Sessions -->
            <div id="ended-content" class="tab-content" style="<?php echo $live_id && $current_live ? '' : 'display: none;'; ?>">
                <?php if (empty($ended_lives) && !$current_live): ?>
                    <div class="no-lives">
                        <h3><?php _e('no_past_sessions', 'No Past Sessions'); ?></h3>
                        <p><?php _e('no_past_sessions_text', 'There are no past live sessions available for replay.'); ?></p>
                    </div>
                <?php else: ?>
                    <?php if ($current_live): ?>
                        <div class="live-player">
                            <div class="live-player-header">
                                <h2 class="live-player-title"><?php echo htmlspecialchars($current_live['title']); ?></h2>
                                <div class="live-player-meta">
                                    <strong><?php _e('level', 'Level'); ?>:</strong> <?php echo htmlspecialchars($current_live['level_name']); ?>
                                    <?php if ($current_live['subject_name']): ?>
                                        • <strong><?php _e('subject', 'Subject'); ?>:</strong> <?php echo htmlspecialchars($current_live['subject_name']); ?>
                                    <?php endif; ?>
                                    • <strong><?php _e('duration', 'Duration'); ?>:</strong> <?php echo $current_live['duration_minutes']; ?> <?php _e('minutes', 'minutes'); ?>
                                </div>
                                <p><?php echo htmlspecialchars($current_live['description']); ?></p>
                            </div>
                            
                            <div class="video-container">
                                <iframe src="<?php echo get_youtube_embed_url($current_live['youtube_embed_id']); ?>" 
                                        allowfullscreen></iframe>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="live-grid">
                            <?php foreach ($ended_lives as $live): ?>
                                <div class="live-card ended">
                                    <div class="live-status ended"><?php _e('ended', 'Ended'); ?></div>
                                    
                                    <h4 class="live-title"><?php echo htmlspecialchars($live['title']); ?></h4>
                                    <p class="live-description"><?php echo htmlspecialchars($live['description']); ?></p>
                                    
                                    <div class="live-meta">
                                        <div class="live-meta-item">
                                            <span class="live-meta-label">Pack:</span>
                                            <span class="live-meta-value"><?php echo htmlspecialchars($live['pack_name']); ?></span>
                                        </div>
                                        <?php if ($live['subject_name']): ?>
                                            <div class="live-meta-item">
                                                <span class="live-meta-label">Subject:</span>
                                                <span class="live-meta-value"><?php echo htmlspecialchars($live['subject_name']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="live-meta-item">
                                            <span class="live-meta-label">Duration:</span>
                                            <span class="live-meta-value"><?php echo $live['duration_minutes']; ?> minutes</span>
                                        </div>
                                    </div>
                                    
                                    <div class="live-actions">
                                        <?php 
                                        $can_access = canAccessLive($user_id, $live['id']);
                                        ?>
                                        <?php if ($can_access): ?>
                                            <a href="join-live.php?id=<?php echo $live['id']; ?>&code=<?php echo $live['access_code']; ?>" class="btn btn-primary">
                                                <?php echo icon('video-camera', 'sm'); ?> <?php _e('watch_replay', 'Watch Replay'); ?>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-outline" disabled title="<?php _e('need_active_pack', 'You need an active pack with live sessions enabled'); ?>">
                                                <?php echo icon('lock-closed', 'sm'); ?> <?php _e('no_access', 'No Access'); ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

<script>
    // Tab switching
    function showTab(tabName) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(content => {
            content.style.display = 'none';
        });
        
        // Remove active class from all tabs
        document.querySelectorAll('.live-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Show selected tab content
        document.getElementById(tabName + '-content').style.display = 'block';
        
        // Add active class to clicked tab
        event.target.classList.add('active');
    }
    
    // Add to calendar function
    function addToCalendar(live) {
        const startDate = new Date(live.scheduled_at);
        const endDate = new Date(startDate.getTime() + (live.duration_minutes * 60000));
        
        const formatDate = (date) => {
            return date.toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z';
        };
        
        const title = encodeURIComponent(live.title);
        const details = encodeURIComponent(live.description || '');
        const location = encodeURIComponent('Educational Platform');
        
        const start = formatDate(startDate);
        const end = formatDate(endDate);
        
        const googleUrl = `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${title}&dates=${start}/${end}&details=${details}&location=${location}`;
        
        window.open(googleUrl, '_blank');
    }
    
    // Auto-refresh live sessions every 30 seconds
    setInterval(function() {
        // Check for new live sessions
        const liveNowTab = document.querySelector('.live-tab.live .live-tab-badge');
        const upcomingTab = document.querySelector('.live-tab:first-child .live-tab-badge');
        
        // In a real implementation, you would make an AJAX call to check for updates
        // For now, this is just a placeholder
    }, 30000);
    
    // Auto-switch to live tab if there are live sessions
    document.addEventListener('DOMContentLoaded', function() {
        const liveTab = document.querySelector('.live-tab.live .live-tab-badge');
        if (liveTab && parseInt(liveTab.textContent) > 0) {
            // Switch to live tab automatically
            showTab('live');
            document.querySelector('.live-tab.live').classList.add('active');
            document.querySelector('.live-tab:first-child').classList.remove('active');
        }
    });
</script>

<?php include 'includes/student_footer.php'; ?>