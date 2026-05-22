<?php
require_once '../config/config.php';
require_login('admin');
require_once '../includes/user_management_functions.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = 'Dashboard';
$additional_css = [];

// Theme tokens
$primary_color = get_setting('primary_color', '#3b82f6');
$radius_px = 6; // max radius

// Get dashboard statistics
try {
    $stats = [
        'total_students' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student'")['count'],
        'total_teachers' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'")['count'],
        'total_managers' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'manager'")['count'],
        'total_packs' => $db->fetchOne("SELECT COUNT(*) as count FROM packs WHERE is_active = 1")['count'],
        'total_lessons' => $db->fetchOne("SELECT COUNT(*) as count FROM courses WHERE is_active = 1")['count'],
        'total_lives' => $db->fetchOne("SELECT COUNT(*) as count FROM lives")['count'],
        'active_codes' => $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes WHERE is_used = 0")['count'],
        'used_codes' => $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes WHERE is_used = 1")['count'],
        'upcoming_lives' => $db->fetchOne("SELECT COUNT(*) as count FROM lives WHERE scheduled_at > NOW() AND status = 'scheduled'")['count'],
        'pending_managers' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'manager' AND status = 'pending'")['count'],
    ];
    
    // Forum visitor statistics
    require_once '../ForumBeta/includes/forum_functions.php';
    $today = date('Y-m-d');
    $week_start = date('Y-m-d', strtotime('monday this week'));
    $week_end = date('Y-m-d', strtotime('sunday this week'));
    
    $forum_stats = [
        'today_visitors' => $db->fetchOne("SELECT COUNT(*) as count FROM forum_visitor_tracking WHERE visit_date = ?", [$today])['count'] ?? 0,
        'today_unique' => $db->fetchOne(
            "SELECT COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as count 
             FROM forum_visitor_tracking WHERE visit_date = ?", 
            [$today]
        )['count'] ?? 0,
        'week_visitors' => $db->fetchOne("SELECT COUNT(*) as count FROM forum_visitor_tracking WHERE visit_date >= ? AND visit_date <= ?", [$week_start, $week_end])['count'] ?? 0,
        'week_unique' => $db->fetchOne(
            "SELECT COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as count 
             FROM forum_visitor_tracking WHERE visit_date >= ? AND visit_date <= ?", 
            [$week_start, $week_end]
        )['count'] ?? 0,
    ];
    
    // Get forum visitor chart data (last 7 days)
    // Unique visits: count distinct users (if logged in) or sessions (if anonymous)
    $forum_daily_stats = $db->fetchAll(
        "SELECT 
            visit_date as date,
            COUNT(*) as total_visits,
            COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as unique_visits
         FROM forum_visitor_tracking
         WHERE visit_date >= DATE_SUB(?, INTERVAL 7 DAY)
         GROUP BY visit_date
         ORDER BY visit_date ASC",
        [$today]
    );
    $forum_daily_labels = array_map(function($stat) {
        return date('M j', strtotime($stat['date']));
    }, $forum_daily_stats);
    $forum_daily_total = array_map(function($stat) {
        return (int)$stat['total_visits'];
    }, $forum_daily_stats);
    $forum_daily_unique = array_map(function($stat) {
        return (int)$stat['unique_visits'];
    }, $forum_daily_stats);
    
    // Device type statistics (last 30 days)
    $device_stats = $db->fetchAll(
        "SELECT 
            device_type,
            COUNT(*) as total_visits
         FROM forum_visitor_tracking
         WHERE visit_date >= DATE_SUB(?, INTERVAL 30 DAY)
         GROUP BY device_type
         ORDER BY total_visits DESC",
        [$today]
    );
    
    $device_labels = array_map(function($stat) {
        return ucfirst($stat['device_type'] ?: 'unknown');
    }, $device_stats);
    $device_values = array_map(function($stat) {
        return (int)$stat['total_visits'];
    }, $device_stats);
    $device_colors = [
        'desktop' => 'rgb(59, 130, 246)',
        'mobile' => 'rgb(16, 185, 129)',
        'tablet' => 'rgb(245, 158, 11)',
        'unknown' => 'rgb(156, 163, 175)'
    ];
    
} catch (Exception $e) {
    $stats = [
        'total_students' => 0, 'total_teachers' => 0, 'total_managers' => 0, 'total_packs' => 0, 'total_lessons' => 0,
        'total_lives' => 0, 'active_codes' => 0, 'used_codes' => 0, 'upcoming_lives' => 0, 'pending_managers' => 0
    ];
    $forum_stats = ['today_visitors' => 0, 'today_unique' => 0, 'week_visitors' => 0, 'week_unique' => 0];
    $forum_daily_labels = [];
    $forum_daily_total = [];
    $forum_daily_unique = [];
    $device_stats = [];
    $device_labels = [];
    $device_values = [];
    $device_colors = [
        'desktop' => 'rgb(59, 130, 246)',
        'mobile' => 'rgb(16, 185, 129)',
        'tablet' => 'rgb(245, 158, 11)',
        'unknown' => 'rgb(156, 163, 175)'
    ];
}

// Revenue and analytics
try {
    // Total revenue (DTN) from used codes (sum of pack prices for used codes)
    $revenue_total_row = $db->fetchOne("SELECT COALESCE(SUM(p.price),0) AS total FROM pack_codes pc JOIN packs p ON pc.pack_id = p.id WHERE pc.is_used = 1");
    $revenue_total = $revenue_total_row ? (float)$revenue_total_row['total'] : 0.0;

    // Monthly revenue (last 6 months)
    $revenue_monthly_rows = $db->fetchAll("SELECT DATE_FORMAT(pc.used_at, '%Y-%m') AS ym, COALESCE(SUM(p.price),0) AS total
                                           FROM pack_codes pc
                                           JOIN packs p ON pc.pack_id = p.id
                                           WHERE pc.is_used = 1 AND pc.used_at IS NOT NULL AND pc.used_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                                           GROUP BY ym ORDER BY ym ASC");
    $revenue_month_labels = array_map(fn($r) => $r['ym'], $revenue_monthly_rows);
    $revenue_month_values = array_map(fn($r) => (float)$r['total'], $revenue_monthly_rows);

    // Student signups per month (last 6 months)
    $students_monthly_rows = $db->fetchAll("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt
                                            FROM users WHERE role='student' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                                            GROUP BY ym ORDER BY ym ASC");
    $students_month_labels = array_map(fn($r) => $r['ym'], $students_monthly_rows);
    $students_month_values = array_map(fn($r) => (int)$r['cnt'], $students_monthly_rows);

    // Code usage by pack (top 5 packs)
    $codes_by_pack_rows = $db->fetchAll("SELECT p.name, COUNT(*) AS used_count
                                         FROM pack_codes pc JOIN packs p ON pc.pack_id = p.id
                                         WHERE pc.is_used = 1
                                         GROUP BY p.id, p.name
                                         ORDER BY used_count DESC
                                         LIMIT 5");
    $codes_pack_labels = array_map(fn($r) => $r['name'], $codes_by_pack_rows);
    $codes_pack_values = array_map(fn($r) => (int)$r['used_count'], $codes_by_pack_rows);
} catch (Exception $e) {
    $revenue_total = 0.0;
    $revenue_month_labels = [];
    $revenue_month_values = [];
    $students_month_labels = [];
    $students_month_values = [];
    $codes_pack_labels = [];
    $codes_pack_values = [];
}

// Get recent activity
try {
    $recent_users = $db->fetchAll("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
    $recent_packs = $db->fetchAll("SELECT p.*, u.full_name as created_by_name 
                                  FROM packs p 
                                  JOIN users u ON p.created_by = u.id 
                                  ORDER BY p.created_at DESC LIMIT 5");
    $upcoming_lives = $db->fetchAll("SELECT l.*, lv.name as level_name, s.name as subject_name 
                                    FROM lives l 
                                    LEFT JOIN levels lv ON l.level_id = lv.id 
                                    LEFT JOIN subjects s ON l.subject_id = s.id 
                                    WHERE l.scheduled_at > NOW() 
                                    ORDER BY l.scheduled_at ASC LIMIT 5");
    $recent_activities = get_recent_activities(10);
} catch (Exception $e) {
    $recent_users = [];
    $recent_packs = [];
    $upcoming_lives = [];
    $recent_activities = [];
}

include 'includes/admin-header.php';
?>

<!-- Enhanced Modern Dashboard Styling -->
<style>
:root { 
    --primary-color: <?php echo $primary_color; ?>; 
    --radius: 12px;
    --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Enhanced Cards */
.card {
    border-radius: var(--radius);
    border: 1px solid #e2e8f0;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
    overflow: hidden;
}

.card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-2px);
}

.card-header {
    background: linear-gradient(to right, #f8fafc, #ffffff);
    border-bottom: 2px solid #e2e8f0;
    padding: 1.25rem 1.5rem;
}

.card-title {
    font-weight: 700;
    color: #1e293b;
    font-size: 1.125rem;
    margin: 0;
}

.flat-surface {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%) !important;
    border: none !important;
}

/* Welcome Banner Enhancement */
.flat-welcome {
    background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%) !important;
    border: none !important;
    box-shadow: var(--shadow-xl);
    position: relative;
    overflow: hidden;
}

.flat-welcome::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 50%;
    height: 100%;
    opacity: 0.1;
    background: radial-gradient(circle, white 1px, transparent 1px);
    background-size: 20px 20px;
}

.flat-welcome .card-body {
    position: relative;
    z-index: 1;
}

/* Statistics Cards Enhancement */
.stat-card {
    padding: 1.5rem;
    border-radius: var(--radius);
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(180deg, var(--primary-color), #8b5cf6);
}

.stat-card:hover {
    transform: translateY(-4px) scale(1.02);
    box-shadow: var(--shadow-xl);
}

.stat-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.kpi-number {
    font-size: 2.25rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary-color), #8b5cf6);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
}

.kpi-label {
    color: #64748b;
    font-size: 0.875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-icon {
    background: linear-gradient(135deg, var(--primary-color), #8b5cf6) !important;
    color: white !important;
    border-radius: 12px !important;
    width: 56px;
    height: 56px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: var(--shadow-md);
    transition: var(--transition);
}

.stat-icon:hover {
    transform: rotate(-10deg) scale(1.1);
    box-shadow: var(--shadow-lg);
}

.chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 20px;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    font-size: 0.75rem;
    font-weight: 500;
    color: #1e40af;
    margin-top: 0.75rem;
    border: 1px solid #bfdbfe;
}

/* Button Enhancements */
.btn {
    transition: var(--transition);
    font-weight: 500;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-color), #2563eb) !important;
    border: none !important;
    box-shadow: var(--shadow-sm);
}

.btn-primary:hover {
    background: linear-gradient(135deg, #2563eb, #1d4ed8) !important;
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.btn-outline {
    border: 2px solid #e2e8f0;
    background: white;
    color: #475569;
    font-weight: 600;
}

.btn-outline:hover {
    background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
    border-color: #cbd5e1;
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.btn-warning {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
    border: none;
    box-shadow: var(--shadow-sm);
}

.btn-warning:hover {
    background: linear-gradient(135deg, #d97706, #b45309);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

/* User Avatar Enhancement */
.user-avatar {
    background: linear-gradient(135deg, var(--primary-color), #8b5cf6);
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
}

.user-avatar:hover {
    transform: scale(1.1) rotate(5deg);
    box-shadow: var(--shadow-md);
}

/* Badge Enhancement */
.badge {
    padding: 0.4rem 0.8rem;
    font-weight: 600;
    border-radius: 6px;
    font-size: 0.75rem;
}

.badge-primary {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
}

.badge-info {
    background: linear-gradient(135deg, #06b6d4, #0891b2);
}

/* Chart Cards Enhancement */
.card canvas {
    border-radius: 8px;
}

/* Quick Actions Enhancement */
.btn-lg {
    padding: 1rem 1.5rem;
    font-size: 1rem;
    border-radius: 10px;
    font-weight: 600;
}

/* Activity Cards Enhancement */
.card-body[style*="max-height"] {
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f1f5f9;
}

.card-body[style*="max-height"]::-webkit-scrollbar {
    width: 6px;
}

.card-body[style*="max-height"]::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 3px;
}

.card-body[style*="max-height"]::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, var(--primary-color), #8b5cf6);
    border-radius: 3px;
}

/* Forum Stats Cards */
.border.rounded {
    border: 2px solid #e2e8f0 !important;
    border-radius: 10px !important;
    transition: var(--transition);
    background: linear-gradient(to bottom, #ffffff, #f8fafc);
}

.border.rounded:hover {
    border-color: var(--primary-color) !important;
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}

/* User Management Cards */
.p-3.border.rounded {
    padding: 1.25rem !important;
}

/* Animations */
.slide-in-up {
    animation: slideInUp 0.5s ease-out;
}

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Responsive */
@media (max-width: 768px) {
    .kpi-number {
        font-size: 1.75rem;
    }
    
    .stat-icon {
        width: 48px;
        height: 48px;
    }
    
    .row > div {
        margin-bottom: 1rem;
    }
}

<!-- Enhanced Welcome Banner -->
<div class="card mb-8 slide-in-up flat-welcome" style="border: none;">
    <div class="card-body" style="padding: 2rem 2.5rem;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div style="background: rgba(255,255,255,0.2); border-radius: 12px; padding: 0.75rem; backdrop-filter: blur(10px);">
                        <?php echo icon('sparkles', 'lg'); ?>
                    </div>
                    <h1 class="mb-0" style="color: white; font-size: 2rem; font-weight: 800; text-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        Welcome back, <?php echo htmlspecialchars($user_name); ?>!
                    </h1>
                </div>
                <p class="mb-0" style="color: rgba(255,255,255,0.95); font-size: 1rem; font-weight: 400;">
                    Here are your platform analytics and quick actions
                </p>
            </div>
            <div style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); border-radius: 10px; padding: 1rem 1.5rem;">
                <div style="color: rgba(255,255,255,0.9); font-size: 0.875rem; font-weight: 500; margin-bottom: 0.25rem;">Today</div>
                <div style="color: white; font-size: 1.5rem; font-weight: 700;"><?php echo date('M j, Y'); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Grid -->
<div class="row mb-8">
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.1s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total_students']); ?></div>
                    <div class="kpi-label">Total Students</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('arrow-trending-up','xs'); ?> Active Users</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('academic-cap', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.2s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total_teachers']); ?></div>
                    <div class="kpi-label">Total Teachers</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('user-group','xs'); ?> Instructors</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('user-group', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.3s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total_packs']); ?></div>
                    <div class="kpi-label">Learning Packs</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('cube','xs'); ?> Active Packs</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('cube', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.4s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total_lessons']); ?></div>
                    <div class="kpi-label">Total Lessons</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('book-open','xs'); ?> Content</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('book-open', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Revenue & Analytics -->
<div class="row mb-8">
    <div class="col-4">
        <div class="card flat-surface slide-in-up" style="animation-delay: 0.5s;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #10b981, #059669); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('chart-bar', 'sm'); ?>
                    </div>
                    <h3 class="card-title">Revenue (DTN)</h3>
                </div>
            </div>
            <div class="card-body">
                <div class="kpi-number" style="margin-bottom: .5rem;">
                    <?php echo number_format($revenue_total, 2); ?> DTN
                </div>
                <div class="kpi-label">From used activation codes</div>
                <canvas id="revenueMonthlyChart" height="140" style="margin-top: 1rem;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card flat-surface slide-in-up" style="animation-delay: 0.6s;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #3b82f6, #2563eb); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('users', 'sm'); ?>
                    </div>
                    <h3 class="card-title">Student Signups</h3>
                </div>
            </div>
            <div class="card-body">
                <div class="kpi-number" style="margin-bottom: .5rem;">
                    <?php echo number_format(array_sum($students_month_values)); ?> in last 6 months
                </div>
                <div class="kpi-label">New students per month</div>
                <canvas id="studentsMonthlyChart" height="140" style="margin-top: 1rem;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card flat-surface slide-in-up" style="animation-delay: 0.7s;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('cube', 'sm'); ?>
                    </div>
                    <h3 class="card-title">Code Usage by Pack</h3>
                </div>
            </div>
            <div class="card-body">
                <div class="kpi-label">Top 5 packs</div>
                <canvas id="codesByPackChart" height="140" style="margin-top: 1rem;"></canvas>
            </div>
        </div>
    </div>
    </div>

<!-- Forum Visitor Statistics -->
<div class="row mb-8">
    <div class="col-12">
        <div class="card flat-surface slide-in-up" style="animation-delay: 0.8s;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('chart-bar', 'sm'); ?>
                    </div>
                    <h3 class="card-title mb-0">Forum Visitor Statistics</h3>
                </div>
                <a href="forum-visitor-stats.php" class="btn btn-sm btn-outline">View Full Stats →</a>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="text-center p-3 border rounded">
                            <div class="kpi-number"><?php echo number_format($forum_stats['today_visitors']); ?></div>
                            <div class="kpi-label">Today's Visitors</div>
                            <small class="text-muted"><?php echo number_format($forum_stats['today_unique']); ?> unique</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center p-3 border rounded">
                            <div class="kpi-number"><?php echo number_format($forum_stats['week_visitors']); ?></div>
                            <div class="kpi-label">This Week's Visitors</div>
                            <small class="text-muted"><?php echo number_format($forum_stats['week_unique']); ?> unique</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="kpi-label mb-2">Last 7 Days Trend</div>
                        <div style="position: relative; height: 200px;">
                            <canvas id="forumVisitorChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="kpi-label mb-2">Device Type Distribution (Last 30 Days)</div>
                        <div style="position: relative; height: 250px;">
                            <canvas id="forumDeviceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- User Management Overview -->
<div class="card mb-8 slide-in-up flat-surface" style="animation-delay: 0.9s;">
    <div class="card-header">
        <div class="d-flex align-items-center gap-2">
            <div style="background: linear-gradient(135deg, #06b6d4, #0891b2); border-radius: 8px; padding: 0.5rem; color: white;">
                <?php echo icon('users', 'sm'); ?>
            </div>
            <h3 class="card-title">User Management Overview</h3>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-3">
                <div class="d-flex align-items-center gap-3 p-3 border rounded">
                    <div class="stat-icon">
                        <?php echo icon('academic-cap', 'lg'); ?>
                    </div>
                    <div>
                        <div class="kpi-number"><?php echo number_format($stats['total_students']); ?></div>
                        <div class="kpi-label">Students</div>
                        <a href="students.php" class="btn btn-sm btn-outline">Manage →</a>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="d-flex align-items-center gap-3 p-3 border rounded">
                    <div class="stat-icon">
                        <?php echo icon('user-group', 'lg'); ?>
                    </div>
                    <div>
                        <div class="kpi-number"><?php echo number_format($stats['total_teachers']); ?></div>
                        <div class="kpi-label">Teachers</div>
                        <a href="teachers.php" class="btn btn-sm btn-outline">Manage →</a>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="d-flex align-items-center gap-3 p-3 border rounded">
                    <div class="stat-icon">
                        <?php echo icon('users', 'lg'); ?>
                    </div>
                    <div>
                        <div class="kpi-number"><?php echo number_format($stats['total_managers']); ?></div>
                        <div class="kpi-label">Managers</div>
                        <a href="managers.php" class="btn btn-sm btn-outline">Manage →</a>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="d-flex align-items-center gap-3 p-3 border rounded">
                    <div class="stat-icon">
                        <?php echo icon('clock', 'lg'); ?>
                    </div>
                    <div>
                        <div class="kpi-number"><?php echo number_format($stats['pending_managers']); ?></div>
                        <div class="kpi-label">Pending Approval</div>
                        <?php if ($stats['pending_managers'] > 0): ?>
                            <a href="managers.php?status=pending" class="btn btn-sm btn-warning">Review →</a>
                        <?php else: ?>
                            <span class="text-muted text-sm">All approved</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card mb-8 slide-in-up flat-surface" style="animation-delay: 1s;">
    <div class="card-header">
        <div class="d-flex align-items-center gap-2">
            <div style="background: linear-gradient(135deg, #ec4899, #db2777); border-radius: 8px; padding: 0.5rem; color: white;">
                <?php echo icon('sparkles', 'sm'); ?>
            </div>
            <h3 class="card-title">Quick Actions</h3>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-4">
                <a href="packs.php" class="btn btn-primary btn-lg" style="width: 100%; justify-content: center;">
                    <?php echo icon('cube', 'md'); ?> Manage Packs
                </a>
            </div>
            <div class="col-4">
                <a href="generate-codes.php" class="btn btn-outline btn-lg" style="width: 100%; justify-content: center;">
                    <?php echo icon('key', 'md'); ?> Generate Codes
                </a>
            </div>
            <div class="col-4">
                <a href="lives.php" class="btn btn-outline btn-lg" style="width: 100%; justify-content: center;">
                    <?php echo icon('video-camera', 'md'); ?> Schedule Lives
                </a>
            </div>
        </div>
        <div class="row" style="margin-top: var(--space-4);">
            <div class="col-4">
                <a href="subjects-lessons.php" class="btn btn-outline btn-lg" style="width: 100%; justify-content: center;">
                    <?php echo icon('play-circle', 'md'); ?> Manage Curriculum
                </a>
            </div>
            <div class="col-4">
                <a href="students.php" class="btn btn-outline btn-lg" style="width: 100%; justify-content: center;">
                    <?php echo icon('academic-cap', 'md'); ?> Manage Students
                </a>
            </div>
            <div class="col-4">
                <a href="settings.php" class="btn btn-outline btn-lg" style="width: 100%; justify-content: center;">
                    <?php echo icon('cog-6-tooth', 'md'); ?> Settings
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Additional Statistics -->
<div class="row mb-8">
    <div class="col-3">
        <div class="card flat-surface slide-in-up" style="animation-delay: 1.1s;">
            <div class="card-body text-center">
                <div class="stat-icon" style="margin: 0 auto var(--space-4);">
                    <?php echo icon('video-camera', 'lg'); ?>
                </div>
                <div class="kpi-number"><?php echo number_format($stats['upcoming_lives']); ?></div>
                <div class="kpi-label">Upcoming Lives</div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="card flat-surface slide-in-up" style="animation-delay: 1.2s;">
            <div class="card-body text-center">
                <div class="stat-icon" style="margin: 0 auto var(--space-4);">
                    <?php echo icon('key', 'lg'); ?>
                </div>
                <div class="kpi-number"><?php echo number_format($stats['active_codes']); ?></div>
                <div class="kpi-label">Active Codes</div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="card flat-surface slide-in-up" style="animation-delay: 1.3s;">
            <div class="card-body text-center">
                <div class="stat-icon" style="margin: 0 auto var(--space-4);">
                    <?php echo icon('check-circle', 'lg'); ?>
                </div>
                <div class="kpi-number"><?php echo number_format($stats['used_codes']); ?></div>
                <div class="kpi-label">Used Codes</div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="card flat-surface slide-in-up" style="animation-delay: 1.4s;">
            <div class="card-body text-center">
                <div class="stat-icon" style="margin: 0 auto var(--space-4);">
                    <?php echo icon('chart-bar', 'lg'); ?>
                </div>
                <div class="kpi-number"><?php echo number_format($stats['total_lives']); ?></div>
                <div class="kpi-label">Total Lives</div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity Section -->
<div class="row">
    <!-- Recent Activity -->
    <div class="col-4">
        <div class="card slide-in-up flat-surface" style="animation-delay: 1.5s;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #3b82f6, #2563eb); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('clock', 'sm'); ?>
                    </div>
                    <h3 class="card-title">Recent Activity</h3>
                </div>
            </div>
            <div class="card-body" style="padding: 0; max-height: 400px; overflow-y: auto;">
                <?php if (empty($recent_activities)): ?>
                    <div style="padding: var(--space-8); text-align: center;">
                        <div style="margin-bottom: var(--space-4); opacity: 0.5;"><?php echo icon('clock', '2xl'); ?></div>
                        <p class="text-muted">No recent activity</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recent_activities as $activity): ?>
                        <div style="padding: var(--space-4); border-bottom: 1px solid var(--gray-200); transition: background var(--transition-fast);" 
                             onmouseover="this.style.backgroundColor='var(--gray-50)'" 
                             onmouseout="this.style.backgroundColor='transparent'">
                            <div class="d-flex align-items-center gap-3">
                                <div class="user-avatar" style="width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: var(--primary-color); color: white; font-weight: bold;">
                                    <?php echo strtoupper(substr($activity['full_name'], 0, 1)); ?>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <div class="font-semibold text-gray-900" style="font-size: var(--text-sm);">
                                        <?php echo htmlspecialchars($activity['full_name']); ?>
                                        <span class="badge badge-sm badge-primary">
                                            <?php echo ucfirst($activity['role']); ?>
                                        </span>
                                    </div>
                                    <div class="text-xs text-muted">
                                        <?php echo ucfirst(str_replace('_', ' ', $activity['action_type'])); ?>
                                    </div>
                                    <div class="text-xs text-muted"><?php echo time_ago($activity['created_at']); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Packs -->
    <div class="col-4">
        <div class="card slide-in-up flat-surface" style="animation-delay: 1.6s;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #10b981, #059669); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('cube', 'sm'); ?>
                    </div>
                    <h3 class="card-title">Recent Packs</h3>
                </div>
            </div>
            <div class="card-body" style="padding: 0; max-height: 400px; overflow-y: auto;">
                <?php if (empty($recent_packs)): ?>
                    <div style="padding: var(--space-8); text-align: center;">
                        <div style="margin-bottom: var(--space-4); opacity: 0.5;"><?php echo icon('cube', '2xl'); ?></div>
                        <p class="text-muted">No packs created yet</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recent_packs as $pack): ?>
                        <div style="padding: var(--space-4); border-bottom: 1px solid var(--gray-200); transition: background var(--transition-fast);"
                             onmouseover="this.style.backgroundColor='var(--gray-50)'" 
                             onmouseout="this.style.backgroundColor='transparent'">
                            <div class="font-semibold text-gray-900 mb-2">
                                <?php echo icon('cube', 'sm'); ?> <?php echo htmlspecialchars($pack['name']); ?>
                            </div>
                            <div class="text-xs text-muted mb-1">
                                Created by <?php echo htmlspecialchars($pack['created_by_name']); ?>
                            </div>
                            <div class="text-xs text-muted">
                                <?php echo time_ago($pack['created_at']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($recent_packs)): ?>
            <div class="card-footer">
                <a href="packs.php" class="btn btn-outline btn-sm" style="width: 100%; justify-content: center;">
                    View All Packs →
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Upcoming Live Sessions -->
    <div class="col-4">
        <div class="card slide-in-up flat-surface" style="animation-delay: 1.7s;">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <div style="background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 8px; padding: 0.5rem; color: white;">
                        <?php echo icon('video-camera', 'sm'); ?>
                    </div>
                    <h3 class="card-title">Upcoming Lives</h3>
                </div>
            </div>
            <div class="card-body" style="padding: 0; max-height: 400px; overflow-y: auto;">
                <?php if (empty($upcoming_lives)): ?>
                    <div style="padding: var(--space-8); text-align: center;">
                        <div style="margin-bottom: var(--space-4); opacity: 0.5;"><?php echo icon('video-camera', '2xl'); ?></div>
                        <p class="text-muted">No upcoming live sessions</p>
                        <a href="lives.php" class="btn btn-primary btn-sm" style="margin-top: var(--space-3);">
                            Schedule a Live
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($upcoming_lives as $live): ?>
                        <div style="padding: var(--space-4); border-bottom: 1px solid var(--gray-200); transition: background var(--transition-fast);"
                             onmouseover="this.style.backgroundColor='var(--gray-50)'" 
                             onmouseout="this.style.backgroundColor='transparent'">
                            <div class="font-semibold text-gray-900 mb-2">
                                <?php echo icon('video-camera', 'sm'); ?> <?php echo htmlspecialchars($live['title']); ?>
                            </div>
                            <?php if (isset($live['level_name'])): ?>
                                <div class="text-xs text-muted mb-1">
                                    Level: <?php echo htmlspecialchars($live['level_name']); ?>
                                </div>
                            <?php endif; ?>
                            <div class="text-xs mb-2">
                                <?php echo icon('calendar', 'xs'); ?> <?php echo format_date($live['scheduled_at'], 'M j, Y'); ?> at <?php echo format_time($live['scheduled_at']); ?>
                            </div>
                            <span class="badge badge-info badge-sm">Scheduled</span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($upcoming_lives)): ?>
            <div class="card-footer">
                <a href="lives.php" class="btn btn-outline btn-sm" style="width: 100%; justify-content: center;">
                    View All Lives →
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function(){
    const primary = getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim() || '#3b82f6';
    const grid = 'rgba(17,24,39,0.08)';
    const labelsRevenue = <?php echo json_encode($revenue_month_labels); ?>;
    const dataRevenue = <?php echo json_encode($revenue_month_values); ?>;
    const labelsStudents = <?php echo json_encode($students_month_labels); ?>;
    const dataStudents = <?php echo json_encode($students_month_values); ?>;
    const labelsPacks = <?php echo json_encode($codes_pack_labels); ?>;
    const dataPacks = <?php echo json_encode($codes_pack_values); ?>;
    const labelsForum = <?php echo json_encode($forum_daily_labels); ?>;
    const dataForumTotal = <?php echo json_encode($forum_daily_total); ?>;
    const dataForumUnique = <?php echo json_encode($forum_daily_unique); ?>;
    const deviceLabels = <?php echo json_encode($device_labels); ?>;
    const deviceValues = <?php echo json_encode($device_values); ?>;
    const deviceColors = <?php echo json_encode($device_colors); ?>;

    if (document.getElementById('revenueMonthlyChart')) {
        new Chart(document.getElementById('revenueMonthlyChart'), {
            type: 'line',
            data: { labels: labelsRevenue, datasets: [{
                label: 'Revenue (DTN)',
                data: dataRevenue,
                borderColor: primary,
                backgroundColor: primary + '22',
                fill: true,
                tension: 0.3,
            }]},
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: grid } },
                    y: { grid: { color: grid } }
                }
            }
        });
    }

    if (document.getElementById('studentsMonthlyChart')) {
        new Chart(document.getElementById('studentsMonthlyChart'), {
            type: 'bar',
            data: { labels: labelsStudents, datasets: [{
                label: 'New Students',
                data: dataStudents,
                backgroundColor: primary,
                borderRadius: <?php echo (int)$radius_px; ?>,
            }]},
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { grid: { color: grid } }
                }
            }
        });
    }

    if (document.getElementById('codesByPackChart')) {
        // Generate a palette based on primary
        const colors = labelsPacks.map((_, i) => {
            const alpha = 0.9 - (i * 0.12);
            return primary + Math.round(alpha * 255).toString(16).padStart(2,'0');
        });
        new Chart(document.getElementById('codesByPackChart'), {
            type: 'doughnut',
            data: { labels: labelsPacks, datasets: [{
                data: dataPacks,
                backgroundColor: colors,
                borderWidth: 0
            }]},
            options: { plugins: { legend: { position: 'bottom' } } }
        });
    }
    
    // Forum Visitor Chart
    if (document.getElementById('forumVisitorChart')) {
        new Chart(document.getElementById('forumVisitorChart'), {
            type: 'line',
            data: {
                labels: labelsForum,
                datasets: [{
                    label: 'Total Visits',
                    data: dataForumTotal,
                    borderColor: primary,
                    backgroundColor: primary + '22',
                    fill: true,
                    tension: 0.4
                }, {
                    label: 'Unique Visits',
                    data: dataForumUnique,
                    borderColor: '#10b981',
                    backgroundColor: '#10b98122',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 3,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: grid }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }
    
    // Forum Device Type Chart
    if (document.getElementById('forumDeviceChart') && deviceLabels.length > 0) {
        new Chart(document.getElementById('forumDeviceChart'), {
            type: 'doughnut',
            data: {
                labels: deviceLabels,
                datasets: [{
                    data: deviceValues,
                    backgroundColor: deviceLabels.map(label => {
                        const key = label.toLowerCase();
                        return deviceColors[key] || deviceColors['unknown'];
                    }),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return label + ': ' + value.toLocaleString() + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    }
})();
</script>

<?php include 'includes/admin-footer.php'; ?>
