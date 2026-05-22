<?php
require_once 'config/config.php';

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$page_title = __('browse_programs', 'Browse Learning Programs');
$additional_css = ['assets/css/homepage-corporate.css'];

// Get platform settings - language aware
$platform_name = get_setting_lang('platform_name', 'Educational Platform');
$primary_color = get_setting('primary_color', '#3498db');
$secondary_color = get_setting('secondary_color', '#2c3e50');

// Get all active packs with full details (only displayed packs)
try {
    // Check if display column exists
    $display_column_exists = false;
    try {
        $db->query("SELECT display FROM packs LIMIT 1");
        $display_column_exists = true;
    } catch (Exception $e) {
        // Column doesn't exist, will use default behavior
    }
    
    $query = "SELECT p.*, l.name as level_name 
              FROM packs p 
              JOIN levels l ON p.level_id = l.id 
              WHERE p.is_active = 1";
    
    if ($display_column_exists) {
        $query .= " AND (p.display = 1 OR p.display IS NULL)";
    }
    
    $query .= " ORDER BY p.created_at DESC";
    
    $all_packs = $db->fetchAll($query);
    
    // Get subjects, chapters, and lessons for each pack
    foreach ($all_packs as &$pack) {
        // Get subjects
        $subjects = [];
        if (!empty($pack['subjects_included'])) {
            $subject_ids = json_decode($pack['subjects_included'], true);
            if (is_array($subject_ids) && !empty($subject_ids)) {
                $placeholders = str_repeat('?,', count($subject_ids) - 1) . '?';
                $subjects = $db->fetchAll("SELECT id, name, color_code FROM subjects WHERE id IN ($placeholders)", $subject_ids);
            }
        }
        $pack['subjects'] = $subjects;
        
        // Get chapters count
        $chapters_count = 0;
        if (!empty($pack['chapters_included'])) {
            $chapter_ids = json_decode($pack['chapters_included'], true);
            if (is_array($chapter_ids)) {
                $chapters_count = count($chapter_ids);
            }
        }
        $pack['chapters_count'] = $chapters_count;
        
        // Get lessons count for this pack
        $lessons_count = 0;
        if (!empty($pack['chapters_included'])) {
            $chapter_ids = json_decode($pack['chapters_included'], true);
            if (is_array($chapter_ids) && !empty($chapter_ids)) {
                $placeholders = str_repeat('?,', count($chapter_ids) - 1) . '?';
                $result = $db->fetchOne("SELECT COUNT(*) as count FROM courses WHERE chapter_id IN ($placeholders)", $chapter_ids);
                $lessons_count = $result ? $result['count'] : 0;
            }
        }
        $pack['lessons_count'] = $lessons_count;
    }
} catch (Exception $e) {
    $all_packs = [];
}

// No filters needed - removed

include 'includes/header.php';
?>

<style>
    :root {
        --corporate-primary: <?php echo $primary_color; ?>;
        --corporate-secondary: <?php echo $secondary_color; ?>;
    }
    
    /* RTL Support for Arabic */
    <?php if ($is_rtl): ?>
    body {
        direction: rtl;
        text-align: right;
    }
    
    .packs-grid,
    .pack-badges,
    .pack-stats,
    .price-section,
    .subjects-list {
        direction: rtl;
    }
    
    .price-section {
        flex-direction: row-reverse;
    }
    
    .price {
        direction: ltr;
        text-align: left;
    }
    
    .pack-badges {
        flex-direction: row-reverse;
    }
    
    .pack-description ul {
        padding-right: 1.5rem;
        padding-left: 0;
    }
    <?php else: ?>
    body {
        direction: ltr;
        text-align: left;
    }
    <?php endif; ?>
    
    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, 
            <?php 
                $hex = str_replace('#', '', $primary_color);
                $r = hexdec(substr($hex, 0, 2));
                $g = hexdec(substr($hex, 2, 2));
                $b = hexdec(substr($hex, 4, 2));
                echo "rgba($r, $g, $b, 0.05)";
            ?> 0%, 
            <?php 
                $hex2 = str_replace('#', '', $secondary_color);
                $r2 = hexdec(substr($hex2, 0, 2));
                $g2 = hexdec(substr($hex2, 2, 2));
                $b2 = hexdec(substr($hex2, 4, 2));
                echo "rgba($r2, $g2, $b2, 0.08)";
            ?> 100%);
        padding: 4rem 0 3rem;
        margin-bottom: 3rem;
    }
    
    .page-title {
        font-size: 2.75rem;
        font-weight: 800;
        color: #111827;
        margin-bottom: 1rem;
        text-align: center;
        letter-spacing: -0.02em;
    }
    
    .page-subtitle {
        font-size: 1.15rem;
        color: #6b7280;
        text-align: center;
        max-width: 700px;
        margin: 0 auto;
        line-height: 1.6;
    }
    
    /* Pack Cards Grid */
    .packs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 2.5rem;
        margin-bottom: 4rem;
        padding: 0;
    }
    
    .pack-card {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid #f0f0f0;
        position: relative;
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    
    .pack-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        border-color: var(--corporate-primary);
    }
    
    /* Pack Image */
    .pack-image-wrapper {
        position: relative;
        width: 100%;
        aspect-ratio: 3 / 2;
        overflow: hidden;
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    }
    
    .pack-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .pack-card:hover .pack-image {
        transform: scale(1.1);
    }
    
    .pack-image-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, 
            <?php 
                $hex = str_replace('#', '', $primary_color);
                $r = hexdec(substr($hex, 0, 2));
                $g = hexdec(substr($hex, 2, 2));
                $b = hexdec(substr($hex, 4, 2));
                echo "rgba($r, $g, $b, 0.1)";
            ?>, 
            <?php 
                $hex2 = str_replace('#', '', $secondary_color);
                $r2 = hexdec(substr($hex2, 0, 2));
                $g2 = hexdec(substr($hex2, 2, 2));
                $b2 = hexdec(substr($hex2, 4, 2));
                echo "rgba($r2, $g2, $b2, 0.15)";
            ?>);
        color: var(--corporate-primary);
        font-size: 3rem;
    }
    
    /* Badges Overlay */
    .pack-badges-overlay {
        position: absolute;
        top: 1rem;
        left: 1rem;
        right: 1rem;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        z-index: 2;
    }
    
    .pack-header {
        padding: 1.75rem 1.75rem 1.25rem;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }
    
    .level-badge {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        color: var(--corporate-primary);
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.8);
    }
    
    .live-badge {
        background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
        color: white;
        padding: 0.5rem 0.9rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        box-shadow: 0 2px 8px rgba(34, 197, 94, 0.3);
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.9; }
    }
    
    .pack-name {
        font-size: 1.5rem;
        font-weight: 800;
        color: #111827;
        margin: 0 0 0.75rem 0;
        line-height: 1.3;
        letter-spacing: -0.01em;
    }
    
    .pack-description {
        color: #6b7280;
        font-size: 0.95rem;
        line-height: 1.7;
        margin: 0 0 1.25rem 0;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    /* Formatted Description Styles */
    .pack-description h4 {
        color: #111827;
        font-size: 1.05rem;
        font-weight: 600;
        margin: 0.75rem 0 0.5rem 0;
    }
    
    .pack-description h4:first-child {
        margin-top: 0;
    }
    
    .pack-description ul {
        margin: 0.5rem 0;
        padding-left: 1.5rem;
        list-style-type: disc;
    }
    
    .pack-description li {
        margin: 0.25rem 0;
        line-height: 1.5;
    }
    
    .pack-description strong {
        font-weight: 600;
        color: #111827;
    }
    
    .pack-description em {
        font-style: italic;
    }
    
    .pack-description hr {
        border: none;
        border-top: 1px solid #e5e7eb;
        margin: 0.75rem 0;
    }
    
    .pack-description p {
        margin: 0.5rem 0;
    }
    
    .pack-description p:first-child {
        margin-top: 0;
    }
    
    .pack-description p:last-child {
        margin-bottom: 0;
    }
    
    /* SVG Icon Styles in Description */
    .pack-description svg {
        display: inline-block;
        vertical-align: middle;
        width: 1em;
        height: 1em;
        margin: 0 0.25rem;
        color: var(--corporate-primary);
    }
    
    .pack-description svg.icon-sm {
        width: 1.2em;
        height: 1.2em;
    }
    
    .pack-description p svg,
    .pack-description li svg {
        margin-left: 0;
        margin-right: 0.5rem;
    }
    
    .pack-stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.5rem;
        margin: 1rem 0 1.25rem;
        padding: 1rem;
        background: #f9fafb;
        border-radius: 8px;
    }
    
    .stat-item {
        text-align: center;
        padding: 0.5rem;
    }
    
    .stat-number {
        font-size: 1.25rem;
        font-weight: 800;
        color: var(--corporate-primary);
        display: block;
        line-height: 1.2;
    }
    
    .stat-label {
        font-size: 0.7rem;
        color: #6b7280;
        margin-top: 0.3rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    
    .subjects-preview {
        margin: 1rem 0;
    }
    
    .subjects-list {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .subject-badge {
        background: white;
        border: 2px solid;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    
    .pack-footer {
        padding: 1.5rem 1.75rem;
        border-top: 1px solid #f3f4f6;
        background: #fafbfc;
        margin-top: auto;
    }
    
    .pack-footer:has(.price-section:only-child) {
        padding-bottom: 1.5rem;
    }
    
    .price-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.25rem;
    }
    
    .price {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--corporate-primary);
        letter-spacing: -0.01em;
        direction: ltr;
        text-align: left;
    }
    
    .price-currency {
        font-size: 0.85rem;
        font-weight: 500;
        margin-left: 0.25rem;
    }
    
    .duration {
        color: #6b7280;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        font-weight: 500;
    }
    
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .page-title {
            font-size: 2rem;
        }
        
        .page-subtitle {
            font-size: 1rem;
        }
        
        .packs-grid {
            grid-template-columns: 1fr;
            gap: 2rem;
        }
        
        .pack-image-wrapper {
            aspect-ratio: 3 / 2;
        }
        
        .pack-stats {
            grid-template-columns: repeat(3, 1fr);
        }
        
        .price-section {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.75rem;
        }
    }
    
    @media (max-width: 480px) {
        .pack-stats {
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }
    }
</style>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <h1 class="page-title"><?php _e('explore_programs', 'Explore Learning Programs'); ?></h1>
        <p class="page-subtitle"><?php _e('explore_programs_subtitle', 'Find the perfect educational program tailored to your learning goals and academic level'); ?></p>
    </div>
</section>

<div class="container">
    <!-- Pack Cards Grid -->
    <div class="packs-grid">
        <?php foreach ($all_packs as $pack): 
            // Get image URL
            $image_url = $pack['image_url'] ?? '';
            if ($image_url && strpos($image_url, 'assets/images/') === 0) {
                $image_url = SITE_URL . '/' . $image_url;
            } elseif ($image_url && !filter_var($image_url, FILTER_VALIDATE_URL)) {
                $image_url = SITE_URL . '/' . $image_url;
            }
        ?>
        <div class="pack-card">
            <!-- Pack Image -->
            <div class="pack-image-wrapper">
                <?php if (!empty($image_url)): ?>
                    <img src="<?php echo htmlspecialchars($image_url); ?>" 
                         alt="<?php echo htmlspecialchars($pack['name']); ?>" 
                         class="pack-image"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="pack-image-placeholder" style="display: none;">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                <?php else: ?>
                    <div class="pack-image-placeholder">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                <?php endif; ?>
                
                <!-- Badges Overlay -->
                <div class="pack-badges-overlay">
                    <div class="level-badge"><?php echo htmlspecialchars($pack['level_name']); ?></div>
                    <?php if ($pack['enable_live_session']): ?>
                        <div class="live-badge">
                            <i class="fa-solid fa-video"></i> <?php _e('live', 'Live'); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="pack-header">
                <h3 class="pack-name"><?php echo htmlspecialchars($pack['name']); ?></h3>
                
                <?php if ($pack['description']): ?>
                    <div class="pack-description"><?php echo format_description($pack['description']); ?></div>
                <?php endif; ?>
                
                <div class="pack-stats">
                    <div class="stat-item">
                        <span class="stat-number"><?php echo count($pack['subjects']); ?></span>
                        <span class="stat-label"><?php _e('subjects', 'Subjects'); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $pack['chapters_count']; ?></span>
                        <span class="stat-label"><?php _e('chapters', 'Chapters'); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number"><?php echo $pack['lessons_count']; ?></span>
                        <span class="stat-label"><?php _e('lessons', 'Lessons'); ?></span>
                    </div>
                </div>
                
                <?php if (!empty($pack['subjects'])): ?>
                <div class="subjects-preview">
                    <div class="subjects-list">
                        <?php 
                        $display_subjects = array_slice($pack['subjects'], 0, 3);
                        foreach ($display_subjects as $subject): 
                        ?>
                            <span class="subject-badge" style="border-color: <?php echo $subject['color_code']; ?>; color: <?php echo $subject['color_code']; ?>;">
                                <i class="fa-solid fa-book"></i>
                                <?php echo htmlspecialchars($subject['name']); ?>
                            </span>
                        <?php endforeach; ?>
                        <?php if (count($pack['subjects']) > 3): ?>
                            <span class="subject-badge" style="border-color: #6b7280; color: #6b7280;">
                                +<?php echo count($pack['subjects']) - 3; ?> <?php _e('more', 'more'); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="pack-footer">
                <div class="price-section">
                    <div class="price">
                        <?php echo number_format($pack['price'], 2); ?> <span class="price-currency">DTN</span>
                    </div>
                    <div class="duration">
                        <i class="fa-solid fa-clock"></i>
                        <?php echo $pack['duration_months']; ?> <?php echo $pack['duration_months'] > 1 ? __('months', 'Months') : __('month', 'Month'); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if (empty($all_packs)): ?>
        <div style="grid-column: 1 / -1; text-align: center; padding: 4rem 2rem; color: #6b7280;">
            <i class="fa-solid fa-inbox" style="font-size: 3rem; color: #d1d5db; margin-bottom: 1rem; display: block;"></i>
            <h3><?php _e('no_programs_found', 'No programs found'); ?></h3>
            <p><?php _e('no_programs_available', 'There are no learning programs available at the moment.'); ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Smooth image loading
document.addEventListener('DOMContentLoaded', function() {
    const images = document.querySelectorAll('.pack-image');
    
    images.forEach(img => {
        if (img.complete) {
            img.style.opacity = '1';
        } else {
            img.style.opacity = '0';
            img.style.transition = 'opacity 0.3s ease';
            img.addEventListener('load', function() {
                this.style.opacity = '1';
            });
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
