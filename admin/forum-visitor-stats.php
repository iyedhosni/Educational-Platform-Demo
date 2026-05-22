<?php
require_once '../config/config.php';
require_login(['admin', 'forum_moderator']);
require_once '../ForumBeta/includes/forum_functions.php';

$page_title = 'Forum Visitor Statistics';
$additional_css = [];

// Get date range (default: last 30 days)
$days = isset($_GET['days']) ? (int)$_GET['days'] : 30;
$start_date = date('Y-m-d', strtotime("-$days days"));
$end_date = date('Y-m-d');

// Get statistics
try {
    // Total visitors (all time)
    $total_visitors = $db->fetchOne("SELECT COUNT(*) as count FROM forum_visitor_tracking")['count'] ?? 0;
    
    // Unique visitors (all time) - count distinct users (if logged in) or sessions (if anonymous)
    $unique_visitors = $db->fetchOne(
        "SELECT COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as count 
         FROM forum_visitor_tracking"
    )['count'] ?? 0;
    
    // Today's statistics
    $today = date('Y-m-d');
    $today_visitors = $db->fetchOne("SELECT COUNT(*) as count FROM forum_visitor_tracking WHERE visit_date = ?", [$today])['count'] ?? 0;
    // Unique visitors today: count distinct users (if logged in) or sessions (if anonymous)
    $today_unique = $db->fetchOne(
        "SELECT COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as count 
         FROM forum_visitor_tracking WHERE visit_date = ?", 
        [$today]
    )['count'] ?? 0;
    
    // This week's statistics
    $week_start = date('Y-m-d', strtotime('monday this week'));
    $week_end = date('Y-m-d', strtotime('sunday this week'));
    $week_visitors = $db->fetchOne("SELECT COUNT(*) as count FROM forum_visitor_tracking WHERE visit_date >= ? AND visit_date <= ?", [$week_start, $week_end])['count'] ?? 0;
    // Unique visitors this week: count distinct users (if logged in) or sessions (if anonymous)
    $week_unique = $db->fetchOne(
        "SELECT COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as count 
         FROM forum_visitor_tracking WHERE visit_date >= ? AND visit_date <= ?", 
        [$week_start, $week_end]
    )['count'] ?? 0;
    
    // Daily statistics for chart (last N days)
    // Unique visits: count distinct users (if logged in) or sessions (if anonymous)
    $daily_stats = $db->fetchAll(
        "SELECT 
            visit_date as date,
            COUNT(*) as total_visits,
            COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as unique_visits,
            COUNT(DISTINCT user_id) as logged_in_visits
         FROM forum_visitor_tracking
         WHERE visit_date >= ? AND visit_date <= ?
         GROUP BY visit_date
         ORDER BY visit_date ASC",
        [$start_date, $end_date]
    );
    
    // Weekly statistics for chart
    // Unique visits: count distinct users (if logged in) or sessions (if anonymous)
    $weekly_stats = $db->fetchAll(
        "SELECT 
            YEARWEEK(visit_date, 1) as week,
            MIN(visit_date) as week_start,
            COUNT(*) as total_visits,
            COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as unique_visits,
            COUNT(DISTINCT user_id) as logged_in_visits
         FROM forum_visitor_tracking
         WHERE visit_date >= DATE_SUB(?, INTERVAL 12 WEEK)
         GROUP BY YEARWEEK(visit_date, 1)
         ORDER BY week ASC",
        [$end_date]
    );
    
    // Top 10 visitors (by total visits)
    $top_visitors = $db->fetchAll(
        "SELECT 
            u.id,
            u.username,
            u.full_name,
            COUNT(fvt.id) as total_visits,
            COUNT(DISTINCT fvt.visit_date) as days_visited,
            MAX(fvt.visit_datetime) as last_visit
         FROM forum_visitor_tracking fvt
         JOIN users u ON fvt.user_id = u.id
         WHERE fvt.user_id IS NOT NULL
         GROUP BY u.id, u.username, u.full_name
         ORDER BY total_visits DESC
         LIMIT 10"
    );
    
    // Top 10 visitors by points (current month)
    $current_month = date('Y-m');
    $top_visitors_points = $db->fetchAll(
        "SELECT 
            u.id,
            u.username,
            u.full_name,
            SUM(fvp.points) as total_points,
            COUNT(DISTINCT fvp.points_date) as days_with_points
         FROM forum_visitor_points fvp
         JOIN users u ON fvp.user_id = u.id
         WHERE DATE_FORMAT(fvp.points_date, '%Y-%m') = ?
         GROUP BY u.id, u.username, u.full_name
         ORDER BY total_points DESC, days_with_points DESC
         LIMIT 10",
        [$current_month]
    );
    
    // Top 10 visitors today
    $top_visitors_today = $db->fetchAll(
        "SELECT 
            u.id,
            u.username,
            u.full_name,
            COUNT(fvt.id) as visit_count,
            fvp.rank_position,
            fvp.points
         FROM forum_visitor_tracking fvt
         JOIN users u ON fvt.user_id = u.id
         LEFT JOIN forum_visitor_points fvp ON fvp.user_id = u.id AND fvp.points_date = ?
         WHERE fvt.user_id IS NOT NULL AND fvt.visit_date = ?
         GROUP BY u.id, u.username, u.full_name, fvp.rank_position, fvp.points
         ORDER BY visit_count DESC
         LIMIT 10",
        [$today, $today]
    );
    
    // Device type statistics
    $device_stats = $db->fetchAll(
        "SELECT 
            device_type,
            COUNT(*) as total_visits,
            COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as unique_visits
         FROM forum_visitor_tracking
         WHERE visit_date >= DATE_SUB(?, INTERVAL 30 DAY)
         GROUP BY device_type
         ORDER BY total_visits DESC",
        [$end_date]
    );
    
    // Prepare device chart data
    $device_labels = [];
    $device_values = [];
    $device_colors = [
        'desktop' => 'rgb(59, 130, 246)',
        'mobile' => 'rgb(16, 185, 129)',
        'tablet' => 'rgb(245, 158, 11)',
        'unknown' => 'rgb(156, 163, 175)'
    ];
    
    foreach ($device_stats as $stat) {
        $device_type = $stat['device_type'] ?: 'unknown';
        $device_labels[] = ucfirst($device_type);
        $device_values[] = (int)$stat['total_visits'];
    }
    
    // All-time device statistics
    $device_stats_all_time = $db->fetchAll(
        "SELECT 
            device_type,
            COUNT(*) as total_visits,
            COUNT(DISTINCT CASE WHEN user_id IS NOT NULL THEN user_id ELSE session_id END) as unique_visits
         FROM forum_visitor_tracking
         GROUP BY device_type
         ORDER BY total_visits DESC"
    );
    
} catch (Exception $e) {
    error_log("Forum visitor stats error: " . $e->getMessage());
    $total_visitors = 0;
    $unique_visitors = 0;
    $today_visitors = 0;
    $today_unique = 0;
    $week_visitors = 0;
    $week_unique = 0;
    $daily_stats = [];
    $weekly_stats = [];
    $top_visitors = [];
    $top_visitors_points = [];
    $top_visitors_today = [];
    $device_stats = [];
    $device_labels = [];
    $device_values = [];
    $device_stats_all_time = [];
}

// Prepare chart data
$daily_labels = array_map(function($stat) {
    return date('M j', strtotime($stat['date']));
}, $daily_stats);
$daily_total_values = array_map(function($stat) {
    return (int)$stat['total_visits'];
}, $daily_stats);
$daily_unique_values = array_map(function($stat) {
    return (int)$stat['unique_visits'];
}, $daily_stats);

$weekly_labels = array_map(function($stat) {
    return date('M j', strtotime($stat['week_start']));
}, $weekly_stats);
$weekly_total_values = array_map(function($stat) {
    return (int)$stat['total_visits'];
}, $weekly_stats);
$weekly_unique_values = array_map(function($stat) {
    return (int)$stat['unique_visits'];
}, $weekly_stats);

include 'includes/admin-header.php';
?>

<style>
    .stats-page {
        padding: 2rem;
        background: #f8fafc;
        min-height: 100vh;
    }
    
    .page-header-modern {
        margin-bottom: 2rem;
    }
    
    .page-header-modern h1 {
        font-size: 2rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.5rem;
    }
    
    .page-header-modern p {
        color: #64748b;
        font-size: 1rem;
    }
    
    .date-filter-card {
        background: white;
        border-radius: 1rem;
        padding: 1.25rem 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
        border: 1px solid #e2e8f0;
    }
    
    .date-filter-card form {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .date-filter-card label {
        font-weight: 500;
        color: #475569;
        margin: 0;
    }
    
    .date-filter-card select {
        padding: 0.5rem 1rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.5rem;
        font-size: 0.9375rem;
        background: white;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .date-filter-card select:hover {
        border-color: #94a3b8;
    }
    
    .stats-card {
        background: white;
        border-radius: 1rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        border: 1px solid #e2e8f0;
        transition: all 0.3s;
        height: 100%;
        position: relative;
        overflow: hidden;
    }
    
    .stats-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #3b82f6, #8b5cf6);
    }
    
    .stats-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .stats-card-icon {
        width: 48px;
        height: 48px;
        border-radius: 0.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
        font-size: 1.5rem;
    }
    
    .stats-card-icon.blue {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: white;
    }
    
    .stats-card-icon.green {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
    }
    
    .stats-card-icon.purple {
        background: linear-gradient(135deg, #8b5cf6, #7c3aed);
        color: white;
    }
    
    .stats-card-icon.orange {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: white;
    }
    
    .stats-card-label {
        font-size: 0.875rem;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .stats-card-value {
        font-size: 2rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.25rem;
        line-height: 1.2;
    }
    
    .stats-card-subvalue {
        font-size: 0.875rem;
        color: #64748b;
    }
    
    .chart-card {
        background: white;
        border-radius: 1rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        border: 1px solid #e2e8f0;
        margin-bottom: 2rem;
    }
    
    .chart-card-header {
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .chart-card-header h5 {
        font-size: 1.125rem;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
    }
    
    .table-card {
        background: white;
        border-radius: 1rem;
        padding: 1.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        border: 1px solid #e2e8f0;
        height: 100%;
    }
    
    .table-card-header {
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .table-card-header h5 {
        font-size: 1.125rem;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
    }
    
    .table-card table {
        margin: 0;
    }
    
    .table-card table thead th {
        font-weight: 600;
        color: #475569;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 2px solid #e2e8f0;
        padding: 0.75rem;
    }
    
    .table-card table tbody td {
        padding: 0.75rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    
    .table-card table tbody tr:hover {
        background: #f8fafc;
    }
    
    .table-card table tbody tr:last-child td {
        border-bottom: none;
    }
    
    .rank-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 0.5rem;
        font-weight: 600;
        font-size: 0.875rem;
    }
    
    .rank-badge.gold {
        background: linear-gradient(135deg, #fbbf24, #f59e0b);
        color: white;
    }
    
    .rank-badge.silver {
        background: linear-gradient(135deg, #94a3b8, #64748b);
        color: white;
    }
    
    .rank-badge.bronze {
        background: linear-gradient(135deg, #f97316, #ea580c);
        color: white;
    }
    
    .rank-badge.default {
        background: #e2e8f0;
        color: #475569;
    }
    
    @media (max-width: 768px) {
        .stats-page {
            padding: 1rem;
        }
        
        .stats-card-value {
            font-size: 1.5rem;
        }
    }
</style>

<div class="stats-page">
    <div class="page-header-modern">
        <h1>Forum Visitor Statistics</h1>
        <p>Track forum visitors, unique visitors, and top contributors</p>
    </div>
    
    <!-- Date Range Filter -->
    <div class="date-filter-card">
        <form method="GET">
            <label>Show last:</label>
            <select name="days" onchange="this.form.submit()">
                            <option value="7" <?php echo $days == 7 ? 'selected' : ''; ?>>7 days</option>
                            <option value="14" <?php echo $days == 14 ? 'selected' : ''; ?>>14 days</option>
                            <option value="30" <?php echo $days == 30 ? 'selected' : ''; ?>>30 days</option>
                            <option value="60" <?php echo $days == 60 ? 'selected' : ''; ?>>60 days</option>
                            <option value="90" <?php echo $days == 90 ? 'selected' : ''; ?>>90 days</option>
                        </select>
                    </form>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4" style="margin: 0 -0.75rem;">
        <div class="col-md-3" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="stats-card">
                <div class="stats-card-icon blue">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stats-card-label">Total Visitors</div>
                <div class="stats-card-value"><?php echo number_format($total_visitors); ?></div>
                <div class="stats-card-subvalue"><?php echo number_format($unique_visitors); ?> unique visitors</div>
            </div>
        </div>
        <div class="col-md-3" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="stats-card">
                <div class="stats-card-icon green">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stats-card-label">Today</div>
                <div class="stats-card-value"><?php echo number_format($today_visitors); ?></div>
                <div class="stats-card-subvalue"><?php echo number_format($today_unique); ?> unique</div>
            </div>
        </div>
        <div class="col-md-3" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="stats-card">
                <div class="stats-card-icon purple">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stats-card-label">This Week</div>
                <div class="stats-card-value"><?php echo number_format($week_visitors); ?></div>
                <div class="stats-card-subvalue"><?php echo number_format($week_unique); ?> unique</div>
            </div>
        </div>
        <div class="col-md-3" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="stats-card">
                <div class="stats-card-icon orange">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stats-card-label">Last <?php echo $days; ?> Days</div>
                <div class="stats-card-value"><?php echo number_format(array_sum($daily_total_values)); ?></div>
                <div class="stats-card-subvalue"><?php echo number_format(array_sum($daily_unique_values)); ?> unique</div>
            </div>
        </div>
    </div>
    
    <!-- Charts -->
    <div class="row mb-4" style="margin: 0 -0.75rem;">
        <div class="col-md-6" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="chart-card">
                <div class="chart-card-header">
                    <h5>Daily Visitors (Last <?php echo $days; ?> Days)</h5>
                </div>
                <div style="position: relative; height: 350px;">
                        <canvas id="dailyChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="chart-card">
                <div class="chart-card-header">
                    <h5>Weekly Visitors (Last 12 Weeks)</h5>
                </div>
                <div style="position: relative; height: 350px;">
                        <canvas id="weeklyChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Device Type Charts -->
    <div class="row mb-4" style="margin: 0 -0.75rem;">
        <div class="col-md-6" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="chart-card">
                <div class="chart-card-header">
                    <h5>Device Type Distribution (Last 30 Days)</h5>
                </div>
                <div style="position: relative; height: 350px;">
                        <canvas id="deviceChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="chart-card">
                <div class="chart-card-header">
                    <h5>Device Type Distribution (All Time)</h5>
                </div>
                <div style="position: relative; height: 350px;">
                        <canvas id="deviceChartAllTime"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Top Visitors Tables -->
    <div class="row" style="margin: 0 -0.75rem;">
        <div class="col-md-4" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="table-card">
                <div class="table-card-header">
                    <h5>Top 10 Visitors Today</h5>
                </div>
                    <?php if (empty($top_visitors_today)): ?>
                    <p class="text-muted mb-0" style="padding: 1rem 0;">No visitors today</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>User</th>
                                        <th>Visits</th>
                                        <th>Points</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($top_visitors_today as $index => $visitor): 
                                    $rank = $visitor['rank_position'] ?? ($index + 1);
                                    $rankClass = $rank == 1 ? 'gold' : ($rank == 2 ? 'silver' : ($rank == 3 ? 'bronze' : 'default'));
                                ?>
                                    <tr>
                                        <td>
                                            <span class="rank-badge <?php echo $rankClass; ?>">
                                                <?php echo $rank; ?>
                                            </span>
                                        </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($visitor['username']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($visitor['full_name']); ?></small>
                                            </td>
                                        <td><strong><?php echo $visitor['visit_count']; ?></strong></td>
                                            <td>
                                                <?php if ($visitor['points']): ?>
                                                <span class="badge" style="background: linear-gradient(135deg, #10b981, #059669); color: white; padding: 0.25rem 0.75rem; border-radius: 0.5rem;"><?php echo $visitor['points']; ?> pt</span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <div class="col-md-4" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="table-card">
                <div class="table-card-header">
                    <h5>Top 10 Visitors (All Time)</h5>
                </div>
                    <?php if (empty($top_visitors)): ?>
                    <p class="text-muted mb-0" style="padding: 1rem 0;">No visitors yet</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>User</th>
                                        <th>Total Visits</th>
                                        <th>Days</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($top_visitors as $index => $visitor): 
                                    $rank = $index + 1;
                                    $rankClass = $rank == 1 ? 'gold' : ($rank == 2 ? 'silver' : ($rank == 3 ? 'bronze' : 'default'));
                                ?>
                                    <tr>
                                        <td>
                                            <span class="rank-badge <?php echo $rankClass; ?>">
                                                <?php echo $rank; ?>
                                            </span>
                                        </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($visitor['username']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($visitor['full_name']); ?></small>
                                            </td>
                                        <td><strong><?php echo number_format($visitor['total_visits']); ?></strong></td>
                                            <td><?php echo $visitor['days_visited']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <div class="col-md-4" style="padding: 0 0.75rem; margin-bottom: 1.5rem;">
            <div class="table-card">
                <div class="table-card-header">
                    <h5>Top 10 by Points (This Month)</h5>
                </div>
                    <?php if (empty($top_visitors_points)): ?>
                    <p class="text-muted mb-0" style="padding: 1rem 0;">No points awarded this month</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>User</th>
                                        <th>Points</th>
                                        <th>Days</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($top_visitors_points as $index => $visitor): 
                                    $rank = $index + 1;
                                    $rankClass = $rank == 1 ? 'gold' : ($rank == 2 ? 'silver' : ($rank == 3 ? 'bronze' : 'default'));
                                ?>
                                    <tr>
                                        <td>
                                            <span class="rank-badge <?php echo $rankClass; ?>">
                                                <?php echo $rank; ?>
                                            </span>
                                        </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($visitor['username']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($visitor['full_name']); ?></small>
                                            </td>
                                        <td><span class="badge" style="background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; padding: 0.25rem 0.75rem; border-radius: 0.5rem;"><?php echo $visitor['total_points']; ?> pts</span></td>
                                            <td><?php echo $visitor['days_with_points']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
    // Daily Chart
    const dailyCtx = document.getElementById('dailyChart');
    if (dailyCtx) {
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($daily_labels); ?>,
                datasets: [{
                    label: 'Total Visits',
                    data: <?php echo json_encode($daily_total_values); ?>,
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Unique Visits',
                    data: <?php echo json_encode($daily_unique_values); ?>,
                    borderColor: 'rgb(16, 185, 129)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        padding: 12,
                        titleFont: {
                            size: 13,
                            weight: '600'
                        },
                        bodyFont: {
                            size: 12
                        },
                        borderColor: 'rgba(255, 255, 255, 0.1)',
                        borderWidth: 1,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(226, 232, 240, 0.5)'
                        },
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Weekly Chart
    const weeklyCtx = document.getElementById('weeklyChart');
    if (weeklyCtx) {
        new Chart(weeklyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($weekly_labels); ?>,
                datasets: [{
                    label: 'Total Visits',
                    data: <?php echo json_encode($weekly_total_values); ?>,
                    backgroundColor: 'rgba(59, 130, 246, 0.6)'
                }, {
                    label: 'Unique Visits',
                    data: <?php echo json_encode($weekly_unique_values); ?>,
                    backgroundColor: 'rgba(16, 185, 129, 0.6)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        padding: 12,
                        titleFont: {
                            size: 13,
                            weight: '600'
                        },
                        bodyFont: {
                            size: 12
                        },
                        borderColor: 'rgba(255, 255, 255, 0.1)',
                        borderWidth: 1,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(226, 232, 240, 0.5)'
                        },
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Device Type Chart (Last 30 Days)
    const deviceCtx = document.getElementById('deviceChart');
    if (deviceCtx && <?php echo json_encode($device_labels); ?>.length > 0) {
        const deviceColors = <?php echo json_encode($device_colors); ?>;
        const deviceLabels = <?php echo json_encode($device_labels); ?>;
        const deviceValues = <?php echo json_encode($device_values); ?>;
        
        new Chart(deviceCtx, {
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
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        padding: 12,
                        titleFont: {
                            size: 13,
                            weight: '600'
                        },
                        bodyFont: {
                            size: 12
                        },
                        borderColor: 'rgba(255, 255, 255, 0.1)',
                        borderWidth: 1,
                        cornerRadius: 8,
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
    
    // Device Type Chart (All Time)
    const deviceAllTimeCtx = document.getElementById('deviceChartAllTime');
    if (deviceAllTimeCtx && <?php echo !empty($device_stats_all_time) ? 'true' : 'false'; ?>) {
        const deviceAllTimeLabels = <?php echo json_encode(array_map(function($s) { return ucfirst($s['device_type'] ?: 'unknown'); }, $device_stats_all_time)); ?>;
        const deviceAllTimeValues = <?php echo json_encode(array_map(function($s) { return (int)$s['total_visits']; }, $device_stats_all_time)); ?>;
        const deviceColors = <?php echo json_encode($device_colors); ?>;
        
        new Chart(deviceAllTimeCtx, {
            type: 'doughnut',
            data: {
                labels: deviceAllTimeLabels,
                datasets: [{
                    data: deviceAllTimeValues,
                    backgroundColor: deviceAllTimeLabels.map(label => {
                        const key = label.toLowerCase();
                        return deviceColors[key] || deviceColors['unknown'];
                    }),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 15,
                            font: {
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        padding: 12,
                        titleFont: {
                            size: 13,
                            weight: '600'
                        },
                        bodyFont: {
                            size: 12
                        },
                        borderColor: 'rgba(255, 255, 255, 0.1)',
                        borderWidth: 1,
                        cornerRadius: 8,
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
</script>

<?php include 'includes/admin-footer.php'; ?>

