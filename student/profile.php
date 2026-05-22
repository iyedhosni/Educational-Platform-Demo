<?php
require_once '../config/config.php';
require_login('student');

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = __('my_profile', 'My Profile');

// Get user information
try {
    $user = $db->fetchOne("SELECT u.*, l.name as level_name 
                          FROM users u 
                          LEFT JOIN levels l ON u.educational_level_id = l.id 
                          WHERE u.id = ?", [$user_id]);
} catch (Exception $e) {
    $user = null;
}

// Get user's activated packs (with expiry fields)
try {
    $activated_packs = $db->fetchAll("SELECT DISTINCT p.*, pc.used_at as activated_at, pc.expires_at 
                                     FROM packs p 
                                     JOIN pack_codes pc ON p.id = pc.pack_id 
                                     WHERE pc.used_by = ? AND pc.is_used = 1 
                                     ORDER BY pc.used_at DESC", [$user_id]);
} catch (Exception $e) {
    $activated_packs = [];
}

// Get user's progress statistics
try {
    $progress_stats = $db->fetchOne("SELECT 
        COUNT(DISTINCT sp.course_id) as completed_courses,
        COUNT(DISTINCT c.chapter_id) as completed_chapters,
        COUNT(DISTINCT ch.subject_id) as completed_subjects
        FROM student_progress sp 
        JOIN courses c ON sp.course_id = c.id 
        JOIN chapters ch ON c.chapter_id = ch.id
        WHERE sp.student_id = ? AND sp.status = 'completed'", [$user_id]);
} catch (Exception $e) {
    $progress_stats = ['completed_courses' => 0, 'completed_chapters' => 0, 'completed_subjects' => 0];
}

include 'includes/student_header.php';
?>

<style>
    /* RTL Support for Arabic */
    <?php if ($is_rtl): ?>
    .profile-header-content,
    .profile-stats,
    .profile-content,
    .info-item,
    .pack-item,
    .progress-item {
        direction: rtl;
    }
    
    .profile-header-content,
    .profile-stats,
    .info-item,
    .pack-item,
    .progress-item {
        flex-direction: row-reverse;
    }
    <?php endif; ?>
    
    /* Profile Page Styles */
    .profile-header {
        background: var(--primary-color);
        color: white;
        padding: 2rem;
        border-radius: var(--radius);
        margin-bottom: 2rem;
        position: relative;
        overflow: hidden;
    }
    
    .profile-header::before { display: none; }
    
    .profile-header-content {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 2rem;
    }
    
    .profile-avatar {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: white;
        border: 4px solid rgba(255, 255, 255, 0.3);
        backdrop-filter: blur(10px);
    }
    
    .profile-info h1 {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .profile-info p {
        font-size: 1.1rem;
        opacity: 0.9;
        margin-bottom: 1rem;
    }
    
    .profile-stats {
        display: flex;
        gap: 2rem;
        flex-wrap: wrap;
    }
    
    .stat-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: rgba(255, 255, 255, 0.2);
        padding: 0.75rem 1.5rem;
        border-radius: 25px;
        backdrop-filter: blur(10px);
    }
    
    .stat-item i {
        font-size: 1.2rem;
    }
    
    .profile-content {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin-bottom: 2rem;
    }
    
    .profile-card {
        background: white;
        border-radius: var(--radius);
        padding: 2rem;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        border: 1px solid #f1f5f9;
    }
    
    .card-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .info-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 0;
        border-bottom: 1px solid #f1f5f9;
    }
    
    .info-item:last-child {
        border-bottom: none;
    }
    
    .info-label {
        font-weight: 600;
        color: #374151;
    }
    
    .info-value {
        color: #6b7280;
    }
    
    .pack-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1rem;
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: var(--radius);
        margin-bottom: 1rem;
    }
    
    .pack-item:last-child {
        margin-bottom: 0;
    }
    
    .pack-info h4 {
        margin: 0 0 0.25rem 0;
        color: #1f2937;
        font-size: 1.1rem;
        font-weight: 600;
    }
    
    .pack-info p {
        margin: 0;
        color: #6b7280;
        font-size: 0.9rem;
    }
    
    .pack-status {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        background: #dcfce7;
        color: #166534;
    }
    
    .progress-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 0;
        border-bottom: 1px solid #f1f5f9;
    }
    
    .progress-item:last-child {
        border-bottom: none;
    }
    
    .progress-label {
        font-weight: 600;
        color: #374151;
    }
    
    .progress-number {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary-color);
    }
    
    .empty-state {
        text-align: center;
        padding: 2rem;
        color: #6b7280;
    }
    
    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }
    
    .empty-state h3 {
        margin-bottom: 0.5rem;
        color: #374151;
        font-size: 1.2rem;
    }
    
    .empty-state p {
        margin-bottom: 1.5rem;
        font-size: 1rem;
    }
    
    /* Mobile Responsive Design */
    @media (max-width: 1200px) {
        .profile-content {
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
    }
    
    @media (max-width: 992px) {
        .profile-header {
            padding: 1.5rem;
        }
        
        .profile-header-content {
            gap: 1.5rem;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            font-size: 2.5rem;
        }
        
        .profile-info h1 {
            font-size: 2rem;
        }
        
        .profile-info p {
            font-size: 1rem;
        }
        
        .profile-stats {
            gap: 1.5rem;
        }
        
        .stat-item {
            padding: 0.6rem 1.25rem;
            font-size: 0.9rem;
        }
        
        .profile-card {
            padding: 1.5rem;
        }
        
        .card-title {
            font-size: 1.25rem;
        }
        
        .info-item {
            padding: 0.75rem 0;
        }
        
        .info-label {
            font-size: 0.9rem;
        }
        
        .info-value {
            font-size: 0.9rem;
        }
        
        .pack-item {
            padding: 0.75rem;
        }
        
        .pack-info h4 {
            font-size: 1rem;
        }
        
        .pack-info p {
            font-size: 0.85rem;
        }
        
        .pack-status {
            padding: 0.4rem 0.8rem;
            font-size: 0.75rem;
        }
        
        .progress-item {
            padding: 0.75rem 0;
        }
        
        .progress-label {
            font-size: 0.9rem;
        }
        
        .progress-number {
            font-size: 1.25rem;
        }
    }
    
    @media (max-width: 768px) {
        .profile-header {
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }
        
        .profile-header-content {
            flex-direction: column;
            text-align: center;
            gap: 1.25rem;
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            font-size: 2rem;
        }
        
        .profile-info h1 {
            font-size: 1.75rem;
        }
        
        .profile-info p {
            font-size: 0.95rem;
        }
        
        .profile-stats {
            justify-content: center;
            gap: 1rem;
        }
        
        .stat-item {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }
        
        .profile-content {
            grid-template-columns: 1fr;
            gap: 1.25rem;
        }
        
        .profile-card {
            padding: 1.25rem;
        }
        
        .card-title {
            font-size: 1.1rem;
        }
        
        .info-item {
            padding: 0.6rem 0;
        }
        
        .info-label {
            font-size: 0.85rem;
        }
        
        .info-value {
            font-size: 0.85rem;
        }
        
        .pack-item {
            padding: 0.6rem;
        }
        
        .pack-info h4 {
            font-size: 0.95rem;
        }
        
        .pack-info p {
            font-size: 0.8rem;
        }
        
        .pack-status {
            padding: 0.3rem 0.6rem;
            font-size: 0.7rem;
        }
        
        .progress-item {
            padding: 0.6rem 0;
        }
        
        .progress-label {
            font-size: 0.85rem;
        }
        
        .progress-number {
            font-size: 1.1rem;
        }
        
        .empty-state {
            padding: 1.5rem;
        }
        
        .empty-state i {
            font-size: 2.5rem;
        }
        
        .empty-state h3 {
            font-size: 1.1rem;
        }
        
        .empty-state p {
            font-size: 0.9rem;
        }
    }
    
    @media (max-width: 576px) {
        .profile-header {
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .profile-header-content {
            gap: 1rem;
        }
        
        .profile-avatar {
            width: 70px;
            height: 70px;
            font-size: 1.75rem;
        }
        
        .profile-info h1 {
            font-size: 1.5rem;
        }
        
        .profile-info p {
            font-size: 0.9rem;
        }
        
        .profile-stats {
            gap: 0.75rem;
        }
        
        .stat-item {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        
        .profile-content {
            gap: 1rem;
        }
        
        .profile-card {
            padding: 1rem;
        }
        
        .card-title {
            font-size: 1rem;
        }
        
        .info-item {
            padding: 0.5rem 0;
        }
        
        .info-label {
            font-size: 0.8rem;
        }
        
        .info-value {
            font-size: 0.8rem;
        }
        
        .pack-item {
            padding: 0.5rem;
        }
        
        .pack-info h4 {
            font-size: 0.9rem;
        }
        
        .pack-info p {
            font-size: 0.75rem;
        }
        
        .pack-status {
            padding: 0.25rem 0.5rem;
            font-size: 0.65rem;
        }
        
        .progress-item {
            padding: 0.5rem 0;
        }
        
        .progress-label {
            font-size: 0.8rem;
        }
        
        .progress-number {
            font-size: 1rem;
        }
        
        .empty-state {
            padding: 1.25rem;
        }
        
        .empty-state i {
            font-size: 2rem;
        }
        
        .empty-state h3 {
            font-size: 1rem;
        }
        
        .empty-state p {
            font-size: 0.85rem;
        }
    }
    
    @media (max-width: 480px) {
        .profile-header {
            padding: 0.75rem;
        }
        
        .profile-header-content {
            gap: 0.75rem;
        }
        
        .profile-avatar {
            width: 60px;
            height: 60px;
            font-size: 1.5rem;
        }
        
        .profile-info h1 {
            font-size: 1.25rem;
        }
        
        .profile-info p {
            font-size: 0.85rem;
        }
        
        .profile-stats {
            gap: 0.5rem;
        }
        
        .stat-item {
            padding: 0.35rem 0.6rem;
            font-size: 0.75rem;
        }
        
        .profile-content {
            gap: 0.75rem;
        }
        
        .profile-card {
            padding: 0.75rem;
        }
        
        .card-title {
            font-size: 0.95rem;
        }
        
        .info-item {
            padding: 0.4rem 0;
        }
        
        .info-label {
            font-size: 0.75rem;
        }
        
        .info-value {
            font-size: 0.75rem;
        }
        
        .pack-item {
            padding: 0.4rem;
        }
        
        .pack-info h4 {
            font-size: 0.85rem;
        }
        
        .pack-info p {
            font-size: 0.7rem;
        }
        
        .pack-status {
            padding: 0.2rem 0.4rem;
            font-size: 0.6rem;
        }
        
        .progress-item {
            padding: 0.4rem 0;
        }
        
        .progress-label {
            font-size: 0.75rem;
        }
        
        .progress-number {
            font-size: 0.9rem;
        }
        
        .empty-state {
            padding: 1rem;
        }
        
        .empty-state i {
            font-size: 1.75rem;
        }
        
        .empty-state h3 {
            font-size: 0.95rem;
        }
        
        .empty-state p {
            font-size: 0.8rem;
        }
    }
</style>

<!-- Profile Header -->
<div class="profile-header">
    <div class="profile-header-content">
        <div class="profile-avatar">
            <i class="fas fa-user"></i>
        </div>
        <div class="profile-info">
            <h1><?php echo htmlspecialchars($user['full_name']); ?></h1>
            <p><?php echo htmlspecialchars($user['email']); ?></p>
            <div class="profile-stats">
                <div class="stat-item">
                    <i class="fas fa-graduation-cap"></i>
                    <span><?php echo htmlspecialchars($user['level_name'] ?? __('not_set', 'Not Set')); ?></span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-book"></i>
                    <span><?php echo $progress_stats['completed_courses']; ?> <?php _e('courses', 'Courses'); ?></span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-trophy"></i>
                    <span><?php echo $progress_stats['completed_chapters']; ?> <?php _e('chapters', 'Chapters'); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Profile Content -->
<div class="profile-content">
    <!-- Personal Information -->
    <div class="profile-card">
        <h2 class="card-title">
            <i class="fas fa-user"></i>
            <?php _e('personal_information', 'Personal Information'); ?>
        </h2>
        
        <div class="info-item">
            <span class="info-label"><?php _e('full_name', 'Full Name'); ?></span>
            <span class="info-value"><?php echo htmlspecialchars($user['full_name']); ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label"><?php _e('email', 'Email'); ?></span>
            <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label"><?php _e('username', 'Username'); ?></span>
            <span class="info-value"><?php echo htmlspecialchars($user['username']); ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label"><?php _e('phone', 'Phone'); ?></span>
            <span class="info-value"><?php echo htmlspecialchars($user['phone'] ?? __('not_provided', 'Not provided')); ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label"><?php _e('educational_level', 'Educational Level'); ?></span>
            <span class="info-value"><?php echo htmlspecialchars($user['level_name'] ?? __('not_set', 'Not set')); ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label"><?php _e('school_address', 'School Address'); ?></span>
            <span class="info-value"><?php echo htmlspecialchars($user['school_address'] ?? __('not_provided', 'Not provided')); ?></span>
        </div>
        
        <div class="info-item">
            <span class="info-label"><?php _e('member_since', 'Member Since'); ?></span>
            <span class="info-value"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
        </div>
        
        <div class="info-item" style="padding-top: 1rem; border-top: 1px solid #e5e7eb; margin-top: 1rem;">
            <a href="change-password.php" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; background: var(--primary-color, #667eea); color: white; border-radius: 12px; text-decoration: none; font-weight: 600; transition: all 0.2s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                <i class="fas fa-lock"></i>
                <?php _e('change_password', 'Change Password'); ?>
            </a>
        </div>
        
        <?php if (!empty($user['last_login_at'])): ?>
        <div class="info-item">
            <span class="info-label"><?php _e('last_login', 'Last Login'); ?></span>
            <span class="info-value"><?php echo format_local_datetime($user['last_login_at'], 'F j, Y g:i A'); ?></span>
        </div>
        <?php else: ?>
        <div class="info-item">
            <span class="info-label"><?php _e('last_login', 'Last Login'); ?></span>
            <span class="info-value"><?php _e('never', 'Never'); ?></span>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Learning Progress -->
    <div class="profile-card">
        <h2 class="card-title">
            <i class="fas fa-chart-line"></i>
            <?php _e('learning_progress', 'Learning Progress'); ?>
        </h2>
        
        <div class="progress-item">
            <span class="progress-label"><?php _e('completed_courses', 'Completed Courses'); ?></span>
            <span class="progress-number"><?php echo $progress_stats['completed_courses']; ?></span>
        </div>
        
        <div class="progress-item">
            <span class="progress-label"><?php _e('completed_chapters', 'Completed Chapters'); ?></span>
            <span class="progress-number"><?php echo $progress_stats['completed_chapters']; ?></span>
        </div>
        
        <div class="progress-item">
            <span class="progress-label"><?php _e('subjects_mastered', 'Subjects Mastered'); ?></span>
            <span class="progress-number"><?php echo $progress_stats['completed_subjects']; ?></span>
        </div>
    </div>
</div>

<!-- Activated Packs -->
<div class="profile-card">
    <h2 class="card-title">
        <i class="fas fa-gift"></i>
        <?php _e('activated_learning_packs', 'Activated Learning Packs'); ?>
    </h2>
    
    <?php if (empty($activated_packs)): ?>
        <div class="empty-state">
            <i class="fas fa-gift"></i>
            <h3><?php _e('no_activated_packs', 'No Activated Packs'); ?></h3>
            <p><?php _e('no_activated_packs_text', 'You haven\'t activated any learning packs yet.'); ?></p>
            <a href="activate-pack.php" class="btn btn-primary">
                <i class="fas fa-key"></i>
                <?php _e('activate_first_pack', 'Activate Your First Pack'); ?>
            </a>
        </div>
    <?php else: ?>
        <?php foreach ($activated_packs as $pack): ?>
            <?php 
                $remaining = compute_pack_expiry_info(
                    $pack['activated_at'] ?? null,
                    $pack['expires_at'] ?? null,
                    null,
                    $pack['duration_months'] ?? null
                );
                $statusClass = $remaining['status'] === 'good' ? 'style="background:#dcfce7;color:#166534;"' : ($remaining['status']==='warn' ? 'style="background:#fef3c7;color:#92400e;"' : 'style="background:#fee2e2;color:#991b1b;"');
            ?>
            <div class="pack-item">
                <div class="pack-info">
                    <h4><?php echo htmlspecialchars($pack['name']); ?></h4>
                    <p><?php _e('activated_on', 'Activated on'); ?> <?php echo date('F j, Y', strtotime($pack['activated_at'])); ?></p>
                </div>
                <div class="pack-status" <?php echo $statusClass; ?>>
                    <i class="fas fa-hourglass-half"></i>
                    <?php echo htmlspecialchars($remaining['label']); ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/student_footer.php'; ?>
