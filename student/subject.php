<?php
require_once '../config/config.php';
require_once __DIR__ . '/includes/subject_helpers.php';
require_login('student');

$user_id = (int)$_SESSION['user_id'];
$subject_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$subject_id) {
    header('Location: materials.php');
    exit();
}

$subject = get_subject_details($db, $subject_id);
if (!$subject) {
    header('Location: materials.php');
    exit();
}

// Debug logging
error_log("subject.php - Requested Subject ID: $subject_id, Subject Name: {$subject['name']}");

$chapters = get_subject_chapters($db, $subject_id, $user_id);

// Debug logging
error_log("subject.php - Chapters returned: " . count($chapters));
foreach ($chapters as $ch) {
    error_log("  Chapter ID: {$ch['id']}, Name: {$ch['name']}, Subject ID: " . ($ch['subject_id'] ?? 'N/A'));
}
$total_chapters = count($chapters);
$total_lessons = array_sum(array_map(fn($chapter) => (int)($chapter['lesson_count'] ?? 0), $chapters));
$accessible_chapters = count(array_filter($chapters, 'student_has_chapter_access'));

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$page_title = sprintf(__('subject_title', 'Subject: %s'), $subject['name']);

include 'includes/student_header.php';
?>

<style>
    .subject-page {
        display: flex;
        flex-direction: column;
        gap: 2.5rem;
        padding-bottom: 2.5rem;
    }

    .subject-breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        color: #64748b;
        flex-wrap: wrap;
        margin-bottom: -0.5rem;
    }

    .subject-breadcrumb a {
        color: var(--primary-color);
        text-decoration: none;
        padding: 0.35rem 0.65rem;
        border-radius: 8px;
        transition: all 0.2s ease;
        font-weight: 500;
    }

    .subject-breadcrumb a:hover {
        background: rgba(99, 102, 241, 0.1);
        color: #4338ca;
    }

    .subject-breadcrumb i {
        font-size: 0.75rem;
        color: #94a3b8;
    }

    /* Hero Section */
    .subject-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 24px;
        padding: 3rem 2.5rem;
        color: white;
        position: relative;
        overflow: hidden;
        box-shadow: 0 20px 60px -12px rgba(102, 126, 234, 0.4);
    }

    .subject-hero::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
        border-radius: 50%;
        transform: translate(30%, -30%);
    }

    .subject-hero.teacher-subject {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        box-shadow: 0 20px 60px -12px rgba(245, 158, 11, 0.4);
    }

    .subject-hero-content {
        position: relative;
        z-index: 1;
    }

    .subject-hero h1 {
        margin: 0 0 1rem 0;
        font-size: 2.5rem;
        font-weight: 800;
        line-height: 1.2;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .subject-hero .subject-description {
        font-size: 1.1rem;
        opacity: 0.95;
        line-height: 1.6;
        max-width: 700px;
        margin-bottom: 1.5rem;
    }

    .subject-stats {
        display: flex;
        gap: 2rem;
        flex-wrap: wrap;
        margin-top: 2rem;
    }

    .subject-stat {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .subject-stat-value {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1;
    }

    .subject-stat-label {
        font-size: 0.9rem;
        opacity: 0.9;
        font-weight: 500;
    }

    .teacher-badge-hero {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 1rem;
    }

    /* Chapters Section */
    .chapters-section {
        margin-top: 1rem;
    }

    .section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .section-title {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-size: 1.75rem;
        font-weight: 700;
        color: #1e293b;
    }

    .section-title i {
        font-size: 1.5rem;
        color: var(--primary-color);
    }

    .chapter-grid {
        display: grid;
        gap: 1.75rem;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    }

    .chapter-card {
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 20px;
        padding: 2rem;
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
        color: inherit;
        position: relative;
        overflow: hidden;
    }

    .chapter-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--primary-color), #8b5cf6);
        transform: scaleX(0);
        transition: transform 0.3s ease;
    }

    .chapter-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 24px 48px -12px rgba(99, 102, 241, 0.25);
        border-color: var(--primary-color);
    }

    .chapter-card:hover::before {
        transform: scaleX(1);
    }

    .chapter-card.locked {
        border-color: #fcd34d;
        background: linear-gradient(to bottom, #fffbeb, #ffffff);
        opacity: 0.85;
    }

    .chapter-card.locked::before {
        background: linear-gradient(90deg, #f59e0b, #d97706);
    }

    .chapter-card.locked:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px -8px rgba(245, 158, 11, 0.2);
        border-color: #f59e0b;
    }

    .chapter-heading {
        display: flex;
        gap: 1.25rem;
        align-items: flex-start;
    }

    .chapter-index {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: #ffffff;
        display: grid;
        place-items: center;
        font-weight: 800;
        font-size: 1.25rem;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }

    .chapter-card.locked .chapter-index {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
    }

    .chapter-content {
        flex: 1;
    }

    .chapter-content h3 {
        margin: 0 0 0.5rem 0;
        font-size: 1.35rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }

    .chapter-content p {
        margin: 0;
        color: #64748b;
        font-size: 0.95rem;
        line-height: 1.6;
    }

    .chapter-meta {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding: 1rem;
        background: #f8fafc;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }

    .chapter-meta span {
        display: inline-flex;
        gap: 0.5rem;
        align-items: center;
        padding: 0.5rem 1rem;
        border-radius: 10px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        font-size: 0.85rem;
        font-weight: 600;
        color: #475569;
        transition: all 0.2s ease;
    }

    .chapter-meta span i {
        color: var(--primary-color);
        font-size: 0.9rem;
    }

    .chapter-card:hover .chapter-meta span {
        border-color: var(--primary-color);
        background: rgba(99, 102, 241, 0.05);
    }

    .chapter-action {
        margin-top: 0.5rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        padding: 0.85rem 1.5rem;
        border-radius: 12px;
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
        color: #4338ca;
        font-weight: 700;
        font-size: 0.95rem;
        transition: all 0.2s ease;
        border: 2px solid transparent;
    }

    .chapter-card.locked .chapter-action {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(217, 119, 6, 0.15));
        color: #92400e;
    }

    .chapter-card:hover .chapter-action {
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: white;
        border-color: transparent;
        transform: translateX(4px);
    }

    .chapter-card.locked:hover .chapter-action {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: white;
    }

    /* Alternative Teacher Subject Styling */
    .chapter-card.teacher-subject {
        border-left: 5px solid #f59e0b;
        background: linear-gradient(to right, rgba(255, 251, 235, 0.5), #ffffff);
    }

    .chapter-card.teacher-subject::before {
        background: linear-gradient(90deg, #f59e0b, #d97706);
    }

    .chapter-card.teacher-subject .chapter-index {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
    }

    .chapter-card.teacher-subject:hover {
        box-shadow: 0 24px 48px -12px rgba(245, 158, 11, 0.25);
        border-color: #f59e0b;
    }

    .chapter-card.teacher-subject.locked {
        background: linear-gradient(to right, #fffbeb, #fffbeb);
    }

    /* Teacher badge indicator */
    .teacher-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.4rem 0.9rem;
        border-radius: 10px;
        font-size: 0.8rem;
        font-weight: 700;
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(217, 119, 6, 0.15));
        color: #92400e;
        margin-top: 0.75rem;
        border: 1px solid rgba(245, 158, 11, 0.3);
    }

    .teacher-badge i {
        font-size: 0.85rem;
    }

    .empty-state {
        padding: 5rem 2rem;
        text-align: center;
        background: linear-gradient(135deg, #f8fafc, #ffffff);
        border: 2px dashed #cbd5e1;
        border-radius: 24px;
    }

    .empty-state i {
        font-size: 4rem;
        color: #cbd5e1;
        margin-bottom: 1.5rem;
    }

    .empty-state h3 {
        margin: 0 0 0.75rem;
        font-size: 1.75rem;
        font-weight: 700;
        color: #1e293b;
    }

    .empty-state p {
        color: #64748b;
        font-size: 1rem;
        margin: 0;
    }

    @media (max-width: 768px) {
        .subject-page {
            gap: 2rem;
            padding-bottom: calc(90px + env(safe-area-inset-bottom, 0px));
        }

        .subject-hero {
            padding: 2rem 1.5rem;
        }

        .subject-hero h1 {
            font-size: 2rem;
        }

        .subject-hero .subject-description {
            font-size: 1rem;
        }

        .subject-stats {
            gap: 1.5rem;
        }

        .subject-stat-value {
            font-size: 1.75rem;
        }

        .section-title {
            font-size: 1.5rem;
        }

        .chapter-grid {
            gap: 1.5rem;
            grid-template-columns: 1fr;
        }

        .chapter-card {
            padding: 1.5rem;
            border-radius: 16px;
        }

        .chapter-index {
            width: 50px;
            height: 50px;
            font-size: 1.1rem;
        }

        .chapter-content h3 {
            font-size: 1.2rem;
        }

        .chapter-meta {
            padding: 0.75rem;
        }

        .chapter-meta span {
            padding: 0.4rem 0.85rem;
            font-size: 0.8rem;
        }

        .chapter-action {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 640px) {
        .subject-hero {
            padding: 1.75rem 1.25rem;
        }

        .subject-hero h1 {
            font-size: 1.75rem;
        }

        .subject-stats {
            gap: 1.25rem;
        }

        .subject-stat-value {
            font-size: 1.5rem;
        }
    }

    @media (max-width: 520px) {
        .subject-page {
            padding-bottom: calc(110px + env(safe-area-inset-bottom, 0px));
        }

        .subject-hero {
            padding: 1.5rem 1rem;
        }

        .chapter-card {
            padding: 1.25rem;
        }

        .chapter-index {
            width: 45px;
            height: 45px;
            font-size: 1rem;
        }

        .chapter-content h3 {
            font-size: 1.15rem;
        }

        .chapter-meta {
            flex-direction: column;
        }

        .chapter-meta span {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="subject-page">
    <nav class="subject-breadcrumb">
        <a href="materials.php"><i class="fas fa-home"></i> <?php _e('materials', 'Materials'); ?></a>
        <i class="fas fa-chevron-<?php echo $is_rtl ? 'left' : 'right'; ?>"></i>
        <span><?php echo htmlspecialchars($subject['name']); ?></span>
    </nav>

    <?php 
    // Get debug info from helper function
    global $debug_subject_chapters;
    $debug_data = $debug_subject_chapters[$subject_id] ?? null;
    
    // Also check what chapters exist in DB for all subjects to compare
    $all_chapters_in_db = [];
    try {
        $all_chapters_in_db = $db->fetchAll("SELECT id, subject_id, name FROM chapters WHERE is_active = 1 ORDER BY subject_id, order_index");
    } catch (Exception $e) {
        // Ignore
    }
    ?>
    
    <?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
        <div style="background: #fef3c7; border: 1px solid #f59e0b; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem;">
            <h3 style="margin: 0 0 1rem 0; color: #92400e;">🐛 Debug Information</h3>
            <div style="font-family: monospace; font-size: 0.85rem; color: #78350f;">
                <p><strong>Requested Subject ID:</strong> <?php echo $subject_id; ?></p>
                <p><strong>Subject Name:</strong> <?php echo htmlspecialchars($subject['name']); ?></p>
                <p><strong>Subject ID from DB:</strong> <?php echo $subject['id']; ?></p>
                <p><strong>Total Chapters Returned:</strong> <?php echo count($chapters); ?></p>
                
                <?php if ($debug_data): ?>
                    <details style="margin-top: 1rem;" open>
                        <summary style="cursor: pointer; font-weight: bold; color: #92400e;">Function Debug Data (Click to expand)</summary>
                        <div style="margin-top: 0.5rem; background: white; padding: 1rem; border-radius: 4px; border: 1px solid #d1d5db;">
                            <p><strong>Subject ID Parameter:</strong> <?php echo $debug_data['subject_id_parameter'] ?? 'N/A'; ?> (<?php echo $debug_data['subject_id_type'] ?? 'N/A'; ?>)</p>
                            
                            <?php if (!empty($debug_data['wrong_chapters_in_simple_query'])): ?>
                                <div style="margin-top: 1rem; padding: 1rem; background: #fee2e2; border: 1px solid #dc2626; border-radius: 4px;">
                                    <p style="color: #dc2626; font-weight: bold; margin: 0 0 0.5rem 0;">🚨 CRITICAL: Simple Query Returned Wrong Chapters!</p>
                                    <ul style="margin: 0; padding-left: 1.5rem;">
                                        <?php foreach ($debug_data['wrong_chapters_in_simple_query'] as $ch): ?>
                                            <li>Chapter ID: <?php echo $ch['id']; ?>, Subject ID: <?php echo $ch['subject_id']; ?> (Expected: <?php echo $subject_id; ?>)</li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <p style="margin-top: 1rem;"><strong>Query Parameter Used:</strong> <?php echo $debug_data['query_parameter_used'] ?? 'N/A'; ?></p>
                            <p><strong>Simple Query Result (chapters WHERE subject_id = <?php echo $subject_id; ?>):</strong> <?php echo $debug_data['simple_query_result_count'] ?? 0; ?> chapters</p>
                            <?php if (!empty($debug_data['chapters_in_db_for_subject'])): ?>
                                <ul style="margin: 0.5rem 0; padding-left: 1.5rem;">
                                    <?php foreach ($debug_data['chapters_in_db_for_subject'] as $ch): ?>
                                        <li style="color: <?php echo ($ch['subject_id'] == $subject_id) ? '#059669' : '#dc2626'; ?>;">
                                            ID: <?php echo $ch['id']; ?>, Name: <?php echo htmlspecialchars($ch['name']); ?>, Subject ID: <?php echo $ch['subject_id']; ?>
                                            <?php if ($ch['subject_id'] != $subject_id): ?>
                                                <strong style="color: #dc2626;"> ⚠️ WRONG!</strong>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p style="color: #dc2626;">❌ No chapters found in database for this subject!</p>
                            <?php endif; ?>
                            
                            <?php if (!empty($debug_data['wrong_chapters_in_basic_query'])): ?>
                                <div style="margin-top: 1rem; padding: 1rem; background: #fee2e2; border: 1px solid #dc2626; border-radius: 4px;">
                                    <p style="color: #dc2626; font-weight: bold; margin: 0 0 0.5rem 0;">🚨 CRITICAL: Basic Query Returned Wrong Chapters!</p>
                                    <ul style="margin: 0; padding-left: 1.5rem;">
                                        <?php foreach ($debug_data['wrong_chapters_in_basic_query'] as $ch): ?>
                                            <li>Chapter ID: <?php echo $ch['id']; ?>, Subject ID: <?php echo $ch['subject_id'] ?? 'NULL'; ?> (Expected: <?php echo $subject_id; ?>)</li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <p style="margin-top: 1rem;"><strong>Basic Chapters Query Result:</strong> <?php echo $debug_data['basic_chapters_query_count'] ?? 0; ?> chapters</p>
                            <?php if (!empty($debug_data['basic_chapters'])): ?>
                                <ul style="margin: 0.5rem 0; padding-left: 1.5rem;">
                                    <?php foreach ($debug_data['basic_chapters'] as $ch): ?>
                                        <li style="color: <?php echo ($ch['subject_id'] == $subject_id) ? '#059669' : '#dc2626'; ?>;">
                                            ID: <?php echo $ch['id']; ?>, Name: <?php echo htmlspecialchars($ch['name']); ?>, Subject ID: <?php echo $ch['subject_id']; ?>
                                            <?php if ($ch['subject_id'] != $subject_id): ?>
                                                <strong style="color: #dc2626;"> ⚠️ WRONG!</strong>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            
                            <p style="margin-top: 1rem;"><strong>Final Chapters Before Access Check:</strong></p>
                            <?php if (!empty($debug_data['final_chapters_before_access_check'])): ?>
                                <ul style="margin: 0.5rem 0; padding-left: 1.5rem;">
                                    <?php foreach ($debug_data['final_chapters_before_access_check'] as $ch): ?>
                                        <li style="color: <?php echo ($ch['subject_id'] == $subject_id) ? '#059669' : '#dc2626'; ?>;">
                                            ID: <?php echo $ch['id']; ?>, Name: <?php echo htmlspecialchars($ch['name']); ?>, Subject ID: <?php echo $ch['subject_id']; ?>
                                            <?php if ($ch['subject_id'] != $subject_id): ?>
                                                <strong style="color: #dc2626;"> ⚠️ WRONG!</strong>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            
                            <?php if (!empty($debug_data['wrong_subject_chapters'])): ?>
                                <div style="margin-top: 1rem; padding: 1rem; background: #fee2e2; border: 1px solid #dc2626; border-radius: 4px;">
                                    <p style="color: #dc2626; font-weight: bold; margin: 0 0 0.5rem 0;">⚠️ WRONG SUBJECT CHAPTERS FOUND:</p>
                                    <ul style="margin: 0; padding-left: 1.5rem;">
                                        <?php foreach ($debug_data['wrong_subject_chapters'] as $ch): ?>
                                            <li>Chapter ID: <?php echo $ch['id']; ?>, Subject ID: <?php echo $ch['subject_id'] ?? 'NULL'; ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <p style="margin-top: 1rem;"><strong>Chapters Filtered Out:</strong> <?php echo $debug_data['chapters_filtered_out'] ?? 0; ?></p>
                            <p><strong>Final Chapters Count:</strong> <?php echo $debug_data['chapters_after_filter_count'] ?? 0; ?></p>
                        </div>
                    </details>
                <?php endif; ?>
                
                <?php if (!empty($all_chapters_in_db)): ?>
                    <details style="margin-top: 1rem;">
                        <summary style="cursor: pointer; font-weight: bold; color: #92400e;">All Chapters in Database (for reference)</summary>
                        <div style="margin-top: 0.5rem; background: white; padding: 1rem; border-radius: 4px; border: 1px solid #d1d5db; max-height: 300px; overflow-y: auto;">
                            <?php 
                            $chapters_by_subject = [];
                            foreach ($all_chapters_in_db as $ch) {
                                $subj_id = $ch['subject_id'];
                                if (!isset($chapters_by_subject[$subj_id])) {
                                    $chapters_by_subject[$subj_id] = [];
                                }
                                $chapters_by_subject[$subj_id][] = $ch;
                            }
                            ?>
                            <?php foreach ($chapters_by_subject as $subj_id => $ch_list): ?>
                                <div style="margin-bottom: 1rem; padding: 0.5rem; background: <?php echo $subj_id == $subject_id ? '#d1fae5' : '#f3f4f6'; ?>; border-radius: 4px;">
                                    <strong>Subject ID <?php echo $subj_id; ?>:</strong>
                                    <ul style="margin: 0.5rem 0; padding-left: 1.5rem;">
                                        <?php foreach ($ch_list as $ch): ?>
                                            <li>Chapter ID: <?php echo $ch['id']; ?>, Name: <?php echo htmlspecialchars($ch['name']); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>
                
                <?php if (!empty($chapters)): ?>
                    <details style="margin-top: 1rem;">
                        <summary style="cursor: pointer; font-weight: bold; color: #92400e;">Chapters Being Displayed (Click to expand)</summary>
                        <div style="margin-top: 0.5rem;">
                            <?php foreach ($chapters as $ch): ?>
                                <div style="background: white; padding: 0.75rem; margin: 0.5rem 0; border-radius: 4px; border: 1px solid <?php echo ($ch['subject_id'] ?? 0) == $subject_id ? '#10b981' : '#ef4444'; ?>;">
                                    <strong>Chapter ID:</strong> <?php echo $ch['id']; ?><br>
                                    <strong>Chapter Name:</strong> <?php echo htmlspecialchars($ch['name']); ?><br>
                                    <strong>Chapter Subject ID:</strong> <span style="color: <?php echo ($ch['subject_id'] ?? 0) == $subject_id ? '#059669' : '#dc2626'; ?>; font-weight: bold;">
                                        <?php echo $ch['subject_id'] ?? 'N/A'; ?>
                                        <?php if (($ch['subject_id'] ?? 0) != $subject_id): ?>
                                            <strong style="color: #dc2626;"> ⚠️ WRONG SUBJECT! Expected <?php echo $subject_id; ?></strong>
                                        <?php endif; ?>
                                    </span><br>
                                    <strong>Has Access:</strong> <?php echo ($ch['has_access'] ?? 0) ? '✅ YES' : '❌ NO'; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>
                
                <p style="margin-top: 1rem; font-size: 0.75rem; color: #92400e;"><em>Check server error logs for more detailed information.</em></p>
            </div>
        </div>
    <?php endif; ?>

    <?php 
    // Check if this is an alternative teacher subject and if student has access
    $is_teacher_subject = is_alternative_teacher_subject($db, $subject_id);
    $has_teacher_access = false;
    $teacher_name = '';
    
    if ($is_teacher_subject) {
        $has_teacher_access = has_alternative_teacher_access($db, $user_id, $subject_id);
        if ($has_teacher_access) {
            $teacher_info = get_subject_teacher_info($db, $subject_id);
            $teacher_name = $teacher_info['full_name'] ?? '';
        }
    }
    ?>

    <!-- Subject Hero Section -->
    <section class="subject-hero <?php echo ($is_teacher_subject && $has_teacher_access) ? 'teacher-subject' : ''; ?>">
        <div class="subject-hero-content">
            <?php if ($is_teacher_subject && $has_teacher_access && $teacher_name): ?>
                <div class="teacher-badge-hero">
                    <i class="fas fa-user-tie"></i>
                    <?php echo htmlspecialchars($teacher_name); ?> - <?php _e('teacher_course', 'Teacher Course'); ?>
                </div>
            <?php endif; ?>
            <h1><?php echo htmlspecialchars($subject['name']); ?></h1>
            <?php if (!empty($subject['description'])): ?>
                <p class="subject-description"><?php echo htmlspecialchars($subject['description']); ?></p>
            <?php endif; ?>
            <div class="subject-stats">
                <div class="subject-stat">
                    <div class="subject-stat-value"><?php echo $total_chapters; ?></div>
                    <div class="subject-stat-label"><?php _e('chapters', 'Chapters'); ?></div>
                </div>
                <div class="subject-stat">
                    <div class="subject-stat-value"><?php echo $total_lessons; ?></div>
                    <div class="subject-stat-label"><?php _e('lessons', 'Lessons'); ?></div>
                </div>
                <div class="subject-stat">
                    <div class="subject-stat-value"><?php echo $accessible_chapters; ?></div>
                    <div class="subject-stat-label"><?php _e('accessible', 'Accessible'); ?></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Chapters Section -->
    <section class="chapters-section">
        <div class="section-header">
            <div class="section-title">
                <i class="fas fa-book-open"></i>
                <span><?php _e('chapters', 'Chapters'); ?></span>
            </div>
        </div>

        <?php if (empty($chapters)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3><?php _e('no_chapters_available', 'No chapters available'); ?></h3>
                <p><?php _e('preparing_content', 'We\'re still preparing content for this subject. Check back soon!'); ?></p>
            </div>
        <?php else: ?>
            <div class="chapter-grid">
                <?php foreach ($chapters as $index => $chapter): 
                    $chapter_url = sprintf('subject-lessons.php?subject=%d&chapter=%d', $subject_id, $chapter['id']);
                    $lesson_count = (int)($chapter['lesson_count'] ?? 0);
                    $course_count = (int)($chapter['course_count'] ?? 0);
                    $exercise_count = (int)($chapter['exercise_count'] ?? 0);
                    $has_access = student_has_chapter_access($chapter);
                    
                    // Add teacher-subject class if applicable
                    $card_class = $has_access ? '' : 'locked';
                    if ($is_teacher_subject && $has_teacher_access) {
                        $card_class .= ' teacher-subject';
                    }
                    ?>
                    <a class="chapter-card <?php echo trim($card_class); ?>" href="<?php echo $chapter_url; ?>">
                        <div class="chapter-heading">
                            <div class="chapter-index"><?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?></div>
                            <div class="chapter-content">
                                <h3><?php echo htmlspecialchars($chapter['name']); ?></h3>
                                <?php if (!empty($chapter['description'])): ?>
                                    <p><?php echo htmlspecialchars($chapter['description']); ?></p>
                                <?php endif; ?>
                                <?php if ($is_teacher_subject && $has_teacher_access && $teacher_name): ?>
                                    <div class="teacher-badge">
                                        <i class="fas fa-user-tie"></i>
                                        <?php echo htmlspecialchars($teacher_name); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="chapter-meta">
                            <span><i class="fas fa-book-open"></i><?php echo $lesson_count; ?> <?php _e('lessons', 'lessons'); ?></span>
                            <span><i class="fas fa-graduation-cap"></i><?php echo $course_count; ?> <?php _e('courses', 'courses'); ?></span>
                            <span><i class="fas fa-pencil-alt"></i><?php echo $exercise_count; ?> <?php _e('exercises', 'exercises'); ?></span>
                        </div>
                        <div class="chapter-action">
                            <i class="fas <?php echo $has_access ? 'fa-play-circle' : 'fa-lock'; ?>"></i>
                            <span><?php echo $has_access ? __('start_learning', 'Start learning') : __('preview_lessons', 'Preview lessons'); ?></span>
                            <i class="fas fa-arrow-<?php echo $is_rtl ? 'left' : 'right'; ?>"></i>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php include 'includes/student_footer.php'; ?>

