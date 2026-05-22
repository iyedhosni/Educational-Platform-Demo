<?php
require_once '../config/config.php';
require_login('teacher');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = 'Teacher Dashboard';
$additional_css = [];

// Get teacher's assigned subjects
try {
    $assigned_subjects = $db->fetchAll("SELECT s.*, l.name as level_name 
                                       FROM subjects s 
                                       JOIN teacher_subjects ts ON s.id = ts.subject_id 
                                       JOIN levels l ON s.level_id = l.id 
                                       WHERE ts.teacher_id = ? AND s.is_active = 1 
                                       ORDER BY l.name, s.name", [$user_id]);
} catch (Exception $e) {
    $assigned_subjects = [];
}

$subject_ids = array_column($assigned_subjects, 'id');

// Get statistics for assigned subjects
try {
    if (!empty($subject_ids)) {
        $placeholders = str_repeat('?,', count($subject_ids) - 1) . '?';
        
        $stats = [
            'total_chapters' => $db->fetchOne("SELECT COUNT(*) as count FROM chapters WHERE subject_id IN ($placeholders) AND is_active = 1", $subject_ids)['count'],
            'total_lessons' => $db->fetchOne("SELECT COUNT(*) as count FROM courses c JOIN chapters ch ON c.chapter_id = ch.id WHERE ch.subject_id IN ($placeholders) AND c.is_active = 1", $subject_ids)['count'],
            'total_students' => $db->fetchOne("SELECT COUNT(DISTINCT sp.student_id) as count FROM student_progress sp JOIN courses c ON sp.course_id = c.id JOIN chapters ch ON c.chapter_id = ch.id WHERE ch.subject_id IN ($placeholders)", $subject_ids)['count'],
        ];
        
        // Get recent lessons for assigned subjects
        $recent_lessons = $db->fetchAll("SELECT c.*, ch.name as chapter_name, s.name as subject_name, l.name as level_name
                                        FROM courses c 
                                        JOIN chapters ch ON c.chapter_id = ch.id 
                                        JOIN subjects s ON ch.subject_id = s.id 
                                        JOIN levels l ON s.level_id = l.id 
                                        WHERE ch.subject_id IN ($placeholders) AND c.is_active = 1 
                                        ORDER BY c.created_at DESC LIMIT 5", $subject_ids);
        
        // Get upcoming live sessions for assigned subjects
        $upcoming_lives = $db->fetchAll("SELECT l.*, p.name as pack_name, s.name as subject_name 
                                        FROM lives l 
                                        JOIN packs p ON l.pack_id = p.id 
                                        JOIN subjects s ON l.subject_id = s.id 
                                        WHERE l.subject_id IN ($placeholders) AND l.scheduled_at > NOW() 
                                        ORDER BY l.scheduled_at ASC LIMIT 3", $subject_ids);
    } else {
        $stats = ['total_chapters' => 0, 'total_lessons' => 0, 'total_students' => 0];
        $recent_lessons = [];
        $upcoming_lives = [];
    }
} catch (Exception $e) {
    $stats = ['total_chapters' => 0, 'total_lessons' => 0, 'total_students' => 0];
    $recent_lessons = [];
    $upcoming_lives = [];
}

include '../includes/header.php';
?>

<style>
    .dashboard-welcome {
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        color: var(--white);
        padding: 2rem;
        border-radius: var(--border-radius);
        margin-bottom: 2rem;
    }
    
    .welcome-title {
        font-size: 2rem;
        margin-bottom: 0.5rem;
    }
    
    .welcome-subtitle {
        opacity: 0.9;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .stat-card {
        background: var(--white);
        padding: 1.5rem;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        text-align: center;
        transition: var(--transition);
        border-left: 4px solid var(--primary-color);
    }
    

    
    .stat-card.chapters { border-left-color: var(--info-color); }
    .stat-card.lessons { border-left-color: var(--success-color); }
    .stat-card.students { border-left-color: var(--warning-color); }
    
    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        color: var(--gray-800);
        margin-bottom: 0.5rem;
    }
    
    .stat-label {
        color: var(--gray-600);
        font-size: 0.9rem;
    }
    
    .subjects-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .subject-card {
        background: var(--white);
        border: 2px solid var(--gray-200);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        transition: var(--transition);
        position: relative;
    }
    
    .subject-card:hover {
        border-color: var(--primary-color);
        box-shadow: var(--box-shadow);
        transform: translateY(-2px);
    }
    
    .subject-header {
        margin-bottom: 1rem;
    }
    
    .subject-name {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 0.5rem;
    }
    
    .subject-level {
        color: var(--gray-600);
        font-size: 0.9rem;
    }
    
    .subject-description {
        color: var(--gray-600);
        margin-bottom: 1rem;
        line-height: 1.5;
    }
    
    .subject-stats {
        background: var(--gray-100);
        padding: 1rem;
        border-radius: var(--border-radius);
        margin-bottom: 1rem;
    }
    
    .subject-stat {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
    }
    
    .subject-stat:last-child {
        margin-bottom: 0;
    }
    
    .subject-stat-label {
        color: var(--gray-600);
    }
    
    .subject-stat-value {
        color: var(--gray-800);
        font-weight: 500;
    }
    
    .subject-actions {
        display: flex;
        gap: 0.5rem;
    }
    
    .subject-actions .btn {
        flex: 1;
        font-size: 0.875rem;
    }
    
    .recent-activity {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .activity-card {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        overflow: hidden;
    }
    
    .activity-card-header {
        background: var(--gray-100);
        padding: 1rem;
        border-bottom: 1px solid var(--gray-200);
    }
    
    .activity-card-title {
        margin: 0;
        font-size: 1.1rem;
        color: var(--gray-800);
    }
    
    .activity-list {
        max-height: 300px;
        overflow-y: auto;
    }
    
    .activity-item {
        padding: 1rem;
        border-bottom: 1px solid var(--gray-200);
        transition: var(--transition);
    }
    
    .activity-item:hover {
        background-color: var(--gray-50);
    }
    
    .activity-item:last-child {
        border-bottom: none;
    }
    
    .activity-item-title {
        font-weight: 500;
        margin-bottom: 0.25rem;
        color: var(--gray-800);
    }
    
    .activity-item-meta {
        font-size: 0.875rem;
        color: var(--gray-600);
        margin-bottom: 0.25rem;
    }
    
    .activity-item-time {
        font-size: 0.8rem;
        color: var(--gray-500);
    }
    
    .lesson-type-badge {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        border-radius: var(--border-radius);
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: uppercase;
        margin-left: 0.5rem;
    }
    
    .lesson-type-badge.video {
        background-color: var(--danger-color);
        color: var(--white);
    }
    
    .lesson-type-badge.pdf {
        background-color: var(--warning-color);
        color: var(--white);
    }
    
    .lesson-type-badge.exercise {
        background-color: var(--info-color);
        color: var(--white);
    }
    
    .lesson-type-badge.text {
        background-color: var(--secondary-color);
        color: var(--white);
    }
    
    .no-assignments {
        text-align: center;
        padding: 3rem;
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
    }
    
    .no-assignments h3 {
        margin-bottom: 1rem;
        color: var(--gray-800);
    }
    
    .no-assignments p {
        margin-bottom: 2rem;
        color: var(--gray-600);
    }
</style>

<div class="container">
    <!-- Welcome Section -->
    <div class="dashboard-welcome">
        <h1 class="welcome-title">Welcome, <?php echo htmlspecialchars($user_name); ?>!</h1>
        <p class="welcome-subtitle">Monitor your assigned subjects and track student progress</p>
    </div>
    
    <?php if (empty($assigned_subjects)): ?>
        <!-- No Assignments -->
        <div class="no-assignments">
            <h3>No Subject Assignments</h3>
            <p>You haven't been assigned to any subjects yet. Please contact the administrator to get access to subject content.</p>
            <a href="mailto:<?php echo get_setting('admin_email', 'admin@Platform.com'); ?>" class="btn btn-primary">Contact Administrator</a>
        </div>
    <?php else: ?>
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card chapters">
                <div class="stat-number"><?php echo number_format($stats['total_chapters']); ?></div>
                <div class="stat-label">Chapters in Your Subjects</div>
            </div>
            
            <div class="stat-card lessons">
                <div class="stat-number"><?php echo number_format($stats['total_lessons']); ?></div>
                <div class="stat-label">Total Lessons</div>
            </div>
            
            <div class="stat-card students">
                <div class="stat-number"><?php echo number_format($stats['total_students']); ?></div>
                <div class="stat-label">Students Learning Your Subjects</div>
            </div>
        </div>
        
        <!-- Assigned Subjects -->
        <h3 class="text-center mb-4">Your Assigned Subjects</h3>
        <div class="subjects-grid">
            <?php foreach ($assigned_subjects as $subject): ?>
                <div class="subject-card">
                    <div class="subject-header">
                        <h4 class="subject-name"><?php echo htmlspecialchars($subject['name']); ?></h4>
                        <p class="subject-level"><?php echo htmlspecialchars($subject['level_name']); ?></p>
                    </div>
                    
                    <p class="subject-description"><?php echo htmlspecialchars($subject['description']); ?></p>
                    
                    <div class="subject-stats">
                        <?php
                        try {
                            $subject_stats = $db->fetchOne("SELECT 
                                (SELECT COUNT(*) FROM chapters WHERE subject_id = ? AND is_active = 1) as chapters,
                                (SELECT COUNT(*) FROM courses c JOIN chapters ch ON c.chapter_id = ch.id WHERE ch.subject_id = ? AND c.is_active = 1) as lessons,
                                (SELECT COUNT(DISTINCT sp.student_id) FROM student_progress sp JOIN courses c ON sp.course_id = c.id JOIN chapters ch ON c.chapter_id = ch.id WHERE ch.subject_id = ?) as students",
                                [$subject['id'], $subject['id'], $subject['id']]);
                        } catch (Exception $e) {
                            $subject_stats = ['chapters' => 0, 'lessons' => 0, 'students' => 0];
                        }
                        ?>
                        
                        <div class="subject-stat">
                            <span class="subject-stat-label">Chapters:</span>
                            <span class="subject-stat-value"><?php echo $subject_stats['chapters']; ?></span>
                        </div>
                        <div class="subject-stat">
                            <span class="subject-stat-label">Lessons:</span>
                            <span class="subject-stat-value"><?php echo $subject_stats['lessons']; ?></span>
                        </div>
                        <div class="subject-stat">
                            <span class="subject-stat-label">Active Students:</span>
                            <span class="subject-stat-value"><?php echo $subject_stats['students']; ?></span>
                        </div>
                    </div>
                    
                    <div class="subject-actions">
                        <a href="lessons.php?subject_id=<?php echo $subject['id']; ?>" class="btn btn-primary">View Lessons</a>
                        <a href="chapters.php?subject_id=<?php echo $subject['id']; ?>" class="btn btn-outline">View Chapters</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Recent Activity -->
        <div class="recent-activity">
            <!-- Recent Lessons -->
            <div class="activity-card">
                <div class="activity-card-header">
                    <h3 class="activity-card-title">Recent Lessons</h3>
                </div>
                <div class="activity-list">
                    <?php if (empty($recent_lessons)): ?>
                        <div class="activity-item">
                            <p class="text-muted">No lessons available for your subjects.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_lessons as $lesson): ?>
                            <div class="activity-item">
                                <div class="activity-item-title">
                                    <?php echo htmlspecialchars($lesson['title']); ?>
                                    <span class="lesson-type-badge <?php echo $lesson['content_type']; ?>">
                                        <?php echo ucfirst($lesson['content_type']); ?>
                                    </span>
                                </div>
                                <div class="activity-item-meta">
                                    <?php echo htmlspecialchars($lesson['level_name']); ?> • 
                                    <?php echo htmlspecialchars($lesson['subject_name']); ?> • 
                                    <?php echo htmlspecialchars($lesson['chapter_name']); ?>
                                </div>
                                <div class="activity-item-time">
                                    <?php echo time_ago($lesson['created_at']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Upcoming Live Sessions -->
            <div class="activity-card">
                <div class="activity-card-header">
                    <h3 class="activity-card-title">Upcoming Live Sessions</h3>
                </div>
                <div class="activity-list">
                    <?php if (empty($upcoming_lives)): ?>
                        <div class="activity-item">
                            <p class="text-muted">No upcoming live sessions for your subjects.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcoming_lives as $live): ?>
                            <div class="activity-item">
                                <div class="activity-item-title"><?php echo htmlspecialchars($live['title']); ?></div>
                                <div class="activity-item-meta">
                                    <?php echo htmlspecialchars($live['subject_name']); ?> • 
                                    <?php echo htmlspecialchars($live['pack_name']); ?>
                                </div>
                                <div class="activity-item-time">
                                    <?php echo format_date($live['scheduled_at'], 'M j, Y'); ?> at <?php echo format_time($live['scheduled_at']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    // Auto-refresh data every 60 seconds
    setInterval(function() {
        // In a real implementation, you would make AJAX calls to refresh data
        // For now, this is just a placeholder
    }, 60000);
</script>

<?php include '../includes/footer.php'; ?>
