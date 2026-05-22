<?php
require_once '../config/config.php';
require_once __DIR__ . '/includes/forum_functions.php';

$page_title = 'Forum';
$user_id = $_SESSION['user_id'] ?? null;
$user_role = $_SESSION['user_role'] ?? null;

// Get filter and options
$filter = $_GET['filter'] ?? 'all';
// Always prioritize unseen posts (dynamic hide seen)
// This will show unseen posts first, then seen posts when unseen are exhausted
$hide_seen = false; // We handle this in the query ordering instead
$search = $_GET['search'] ?? '';
$level_id = getStudentLevel($user_id);

// Determine status based on filter
$status = 'approved'; // Default to approved posts
if ($filter === 'pending') {
    $status = 'pending'; // Show pending posts
} elseif (isset($_GET['status']) && in_array($_GET['status'], ['pending', 'rejected', 'approved'])) {
    $status = $_GET['status'];
}

// Get filter parameters for level and material
$filter_level_id = isset($_GET['level']) && $_GET['level'] ? (int)$_GET['level'] : null;
$filter_material_id = isset($_GET['material']) && $_GET['material'] ? (int)$_GET['material'] : null;
$filter_chapter_id = isset($_GET['chapter']) && $_GET['chapter'] ? (int)$_GET['chapter'] : null;

// Get all levels and materials for filter dropdowns
try {
    $all_levels = $db->fetchAll("SELECT id, name FROM levels WHERE is_active = 1 ORDER BY order_index, name");
    $all_materials = $db->fetchAll("SELECT s.id, s.name, s.level_id, l.name as level_name 
                                   FROM subjects s 
                                   JOIN levels l ON s.level_id = l.id 
                                   WHERE s.is_active = 1 
                                   ORDER BY l.order_index, s.name");
} catch (Exception $e) {
    $all_levels = [];
    $all_materials = [];
}

// Get posts
$options = [
    'user_id' => $user_id,
    'filter' => $filter,
    'hide_seen' => false, // Always false now - we prioritize unseen in ORDER BY instead
    'level_id' => $level_id, // User's level for prioritization
    'filter_level_id' => $filter_level_id, // Filter by selected level
    'filter_material_id' => $filter_material_id, // Filter by selected material
    'filter_chapter_id' => $filter_chapter_id, // Filter by selected chapter
    'limit' => 4,
    'offset' => 0,
    'status' => $status,
    'search' => $search
];

$posts = getForumPosts($options);

// Track forum visitor
trackForumVisitor($user_id, 'index.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));

// Get media for all posts
foreach ($posts as &$post) {
    $post_media = getPostMedia($post['id']);
    $post_images = array_filter($post_media, function($item) {
        return $item['media_type'] === 'image';
    });
    $post_pdf = null;
    foreach ($post_media as $item) {
        if ($item['media_type'] === 'pdf') {
            $post_pdf = $item;
            break;
        }
    }
    $post['images'] = array_values($post_images);
    $post['pdf'] = $post_pdf;
}
unset($post);

// Get ads for mobile insertion (will be inserted via JavaScript based on actual screen size)
// Get user level for ad filtering
$user_level_id_for_ads = null;
$is_guest_for_ads = true;
if ($user_id) {
    $is_guest_for_ads = false;
    $user_level_id_for_ads = getStudentLevel($user_id);
}
$forum_ads = getActiveForumAds(null, $user_level_id_for_ads, $is_guest_for_ads);
shuffle($forum_ads); // Randomize ads for JavaScript insertion

$active_filters = [];
if (!empty($search)) {
    $active_filters[] = [
        'label' => 'Search: ' . $search,
        'params' => ['search']
    ];
}

if ($filter !== 'all') {
    $filter_labels = [
        'popular' => 'Popular',
        'following' => 'Following',
        'recent' => 'Recent',
        'pending' => 'Pending',
        'rejected' => 'Rejected'
    ];
    $label = $filter_labels[$filter] ?? ucfirst($filter);
    $active_filters[] = [
        'label' => $label,
        'params' => ['filter']
    ];
}

if ($filter_level_id) {
    $level_name = null;
    foreach ($all_levels as $level) {
        if ((int)$level['id'] === (int)$filter_level_id) {
            $level_name = $level['name'];
            break;
        }
    }
    if ($level_name) {
        $active_filters[] = [
            'label' => 'Level: ' . $level_name,
            'params' => ['level']
        ];
    }
}

if ($filter_material_id) {
    $material_name = null;
    foreach ($all_materials as $material) {
        if ((int)$material['id'] === (int)$filter_material_id) {
            $material_name = $material['name'];
            break;
        }
    }
    if ($material_name) {
        $active_filters[] = [
            'label' => $material_name,
            'params' => ['material']
        ];
    }
}

if ($filter_chapter_id) {
    $chapter_name = null;
    try {
        $chapter_row = $db->fetchOne("SELECT name FROM chapters WHERE id = ?", [$filter_chapter_id]);
        if ($chapter_row) {
            $chapter_name = $chapter_row['name'];
        }
    } catch (Exception $e) {
        $chapter_name = null;
    }
    if ($chapter_name) {
        $active_filters[] = [
            'label' => 'Chapter: ' . $chapter_name,
            'params' => ['chapter']
        ];
    }
}

if (isset($_GET['status']) && $_GET['status'] !== '' && $_GET['status'] !== 'approved') {
    $status_label = ucfirst($_GET['status']);
    $active_filters[] = [
        'label' => 'Status: ' . $status_label,
        'params' => ['status']
    ];
}

include __DIR__ . '/includes/forum-header.php';

?>
<script>
    window.initialForumFilters = <?php echo json_encode($active_filters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    window.initialForumSearchValue = <?php echo json_encode($search, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    window.forumSearchMaterials = <?php
        $material_suggestions = [];
        foreach ($all_materials as $material) {
            $material_suggestions[] = [
                'id' => (int)$material['id'],
                'name' => $material['name'],
                'level' => $material['level_name'] ?? null
            ];
        }
        echo json_encode($material_suggestions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    ?>;
</script>
<script>
    window.forumSearchChapters = <?php
        $chapter_suggestions = [];
        try {
            $chapters_query = $db->fetchAll("SELECT c.id, c.name, s.name AS material_name FROM chapters c JOIN subjects s ON c.subject_id = s.id WHERE c.is_active = 1 ORDER BY c.name");
            foreach ($chapters_query as $chapter) {
                $chapter_suggestions[] = [
                    'id' => (int)$chapter['id'],
                    'name' => $chapter['name'],
                    'material' => $chapter['material_name']
                ];
            }
        } catch (Exception $e) {
            // ignore
        }
        echo json_encode($chapter_suggestions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    ?>;
    // Ads data for JavaScript insertion (mobile only)
    // Process image URLs to handle uploaded images
    window.forumAdsData = <?php
        $processed_ads = [];
        foreach ($forum_ads ?? [] as $ad) {
            $processed_ad = $ad;
            if (!empty($ad['image_url']) && strpos($ad['image_url'], 'assets/images/') === 0) {
                // Uploaded image - path is relative to root, so from ForumBeta it needs to go up one level
                $processed_ad['image_url'] = '../' . $ad['image_url'];
            }
            $processed_ads[] = $processed_ad;
        }
        echo json_encode($processed_ads, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    ?>;
</script>
<?php
?>

<div class="forum-container">
    <?php include __DIR__ . '/includes/forum-sidebar.php'; ?>
    
    <main class="forum-main">
        <!-- Quick Filters -->
        <div class="forum-quick-filters">
            <div class="forum-quick-filters-label"><?php _e('forum_quick_filters', 'Quick Filters'); ?>:</div>
            <div class="forum-quick-filters-buttons" id="quickFiltersButtons">
                <?php if ($user_id && $level_id): ?>
                    <?php 
                    // Get user's level name
                    $user_level_name = null;
                    foreach ($all_levels as $level) {
                        if ((int)$level['id'] === (int)$level_id) {
                            $user_level_name = $level['name'];
                            break;
                        }
                    }
                    
                    if ($user_level_name):
                    ?>
                        <!-- User's Level -->
                        <a href="index.php?level=<?php echo $level_id; ?>" class="forum-quick-filter-btn <?php echo ($filter_level_id && (int)$filter_level_id === (int)$level_id) ? 'active' : ''; ?>" data-filter-type="level" data-filter-value="<?php echo $level_id; ?>">
                            <i class="fas fa-layer-group"></i>
                            <span><?php _e('forum_my_level', 'My Level'); ?> (<?php echo htmlspecialchars($user_level_name); ?>)</span>
                        </a>
                    <?php endif; ?>
                    
                    <?php
                    // Get user's subjects from their level with post counts (ordered by post count desc)
                    $user_subjects = [];
                    try {
                        $user_subjects = $db->fetchAll("
                            SELECT s.id, s.name, 
                                   COUNT(fp.id) as post_count
                            FROM subjects s
                            LEFT JOIN forum_posts fp ON fp.material_id = s.id AND fp.status = 'approved'
                            WHERE s.level_id = ? AND s.is_active = 1
                            GROUP BY s.id, s.name
                            HAVING post_count > 0
                            ORDER BY post_count DESC, s.name ASC
                            LIMIT 10
                        ", [$level_id]);
                    } catch (Exception $e) {
                        $user_subjects = [];
                    }
                    
                    // Display user's subjects
                    foreach ($user_subjects as $subject):
                    ?>
                        <a href="index.php?material=<?php echo $subject['id']; ?>" class="forum-quick-filter-btn <?php echo ($filter_material_id && (int)$filter_material_id === (int)$subject['id']) ? 'active' : ''; ?>" data-filter-type="material" data-filter-value="<?php echo $subject['id']; ?>">
                            <i class="fas fa-book"></i>
                            <span><?php echo htmlspecialchars($subject['name']); ?></span>
                        </a>
                    <?php endforeach; ?>
                    
                    <?php
                    // Get user's chapters from their level subjects with post counts (ordered by post count desc)
                    $user_chapters = [];
                    if (!empty($user_subjects)) {
                        $subject_ids = array_column($user_subjects, 'id');
                        $placeholders = implode(',', array_fill(0, count($subject_ids), '?'));
                        try {
                            $user_chapters = $db->fetchAll("
                                SELECT ch.id, ch.name, ch.subject_id,
                                       COUNT(fp.id) as post_count
                                FROM chapters ch
                                LEFT JOIN forum_posts fp ON fp.chapter_id = ch.id AND fp.status = 'approved'
                                WHERE ch.subject_id IN ($placeholders) AND ch.is_active = 1
                                GROUP BY ch.id, ch.name, ch.subject_id
                                HAVING post_count > 0
                                ORDER BY post_count DESC, ch.name ASC
                                LIMIT 10
                            ", $subject_ids);
                        } catch (Exception $e) {
                            $user_chapters = [];
                        }
                    }
                    
                    // Display user's chapters
                    foreach ($user_chapters as $chapter):
                    ?>
                        <a href="index.php?chapter=<?php echo $chapter['id']; ?>" class="forum-quick-filter-btn <?php echo ($filter_chapter_id && (int)$filter_chapter_id === (int)$chapter['id']) ? 'active' : ''; ?>" data-filter-type="chapter" data-filter-value="<?php echo $chapter['id']; ?>">
                            <i class="fas fa-file-alt"></i>
                            <span><?php echo htmlspecialchars($chapter['name']); ?></span>
                        </a>
                    <?php endforeach; ?>
                    
                <?php else: ?>
                    <!-- Not logged in - show all levels only -->
                    <?php foreach ($all_levels as $level): ?>
                        <a href="index.php?level=<?php echo $level['id']; ?>" class="forum-quick-filter-btn <?php echo ($filter_level_id && (int)$filter_level_id === (int)$level['id']) ? 'active' : ''; ?>" data-filter-type="level" data-filter-value="<?php echo $level['id']; ?>">
                            <i class="fas fa-layer-group"></i>
                            <span><?php echo htmlspecialchars($level['name']); ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if ($filter_level_id || $filter_material_id || $filter_chapter_id): ?>
                    <a href="index.php" class="forum-quick-filter-btn forum-quick-filter-clear">
                        <i class="fas fa-times"></i>
                        <span>Clear Filters</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (empty($posts)): ?>
            <div class="forum-empty">
                <div class="forum-empty-icon">
                    <i class="fas fa-inbox"></i>
                </div>
                <div class="forum-empty-title">
                    <?php if ($filter === 'pending'): ?>
                        <?php _e('forum_no_pending_posts', 'No pending posts'); ?>
                    <?php elseif ($filter === 'rejected'): ?>
                        <?php _e('forum_no_rejected_posts', 'No rejected posts'); ?>
                    <?php else: ?>
                        <?php _e('forum_no_posts_found', 'No posts found'); ?>
                    <?php endif; ?>
                </div>
                <p>
                    <?php if ($filter === 'pending'): ?>
                        <?php _e('forum_pending_posts_message', 'Your pending posts will appear here once you create them. Posts are waiting for admin approval.'); ?>
                    <?php elseif ($filter === 'rejected'): ?>
                        <?php _e('forum_no_rejected_posts_message', 'You don\'t have any rejected posts.'); ?>
                    <?php else: ?>
                        <?php _e('forum_be_first_post', 'Be the first to create a post!'); ?>
                    <?php endif; ?>
                </p>
                <?php if (canStudentPost($user_id) && $filter !== 'rejected'): ?>
                    <button onclick="openCreatePostModal()" class="forum-btn forum-btn-primary" style="margin-top: 16px;">
                        <i class="fas fa-plus"></i>
                        <?php _e('forum_create_post', 'Create Post'); ?>
                    </button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div id="postsContainer">
                <?php foreach ($posts as $post): ?>
                    <div class="forum-post-separator"></div>
                    <div class="forum-post" data-post-id="<?php echo $post['id']; ?>">
                        <div class="forum-post-vote">
                            <button class="forum-vote-btn <?php echo ($post['user_upvoted'] ?? 0) > 0 ? 'upvoted' : ''; ?>" 
                                    data-upvote-id="<?php echo $post['id']; ?>"
                                    data-upvote-type="post"
                                    onclick="toggleUpvote(<?php echo $post['id']; ?>, 'post', this)"
                                    <?php echo !canInteractWithForum($user_id) ? 'disabled' : ''; ?>>
                                <i class="fas fa-arrow-up"></i>
                            </button>
                            <div class="forum-vote-count"><?php echo $post['upvote_count'] ?? $post['upvotes_count']; ?></div>
                        </div>
                        
                                <?php 
                                $role_badge_label = '';
                                if (!empty($post['author_role']) && in_array($post['author_role'], ['admin', 'manager'], true)) {
                                    $role_badge_label = 'Manager';
                                }
                                ?>
                                <div class="forum-post-content">
                            <div class="forum-post-header">
                                <div class="forum-post-author-wrapper">
                                    <a href="profile.php?id=<?php echo $post['user_id']; ?>" class="forum-post-avatar">
                                        <?php echo strtoupper(substr($post['author_username'] ?? 'U', 0, 1)); ?>
                                    </a>
                                    <div class="forum-post-meta">
                                        <a href="profile.php?id=<?php echo $post['user_id']; ?>" class="forum-post-author">
                                            u/<?php echo htmlspecialchars($post['author_username']); ?>
                                        </a>
                                        <span class="forum-post-meta-separator">•</span>
                                        <span class="forum-post-time"><?php echo time_ago($post['created_at']); ?></span>
                                                <?php if ($role_badge_label): ?>
                                                    <span class="forum-role-badge"><?php echo $role_badge_label; ?></span>
                                                <?php endif; ?>
                                    </div>
                                    <?php if ($user_id && $post['user_id'] != $user_id && canInteractWithForum($user_id)): ?>
                                        <button class="forum-post-follow-btn" onclick="toggleFollow(<?php echo $post['user_id']; ?>, this)" title="<?php echo ($post['is_following'] ?? 0) > 0 ? _e('forum_unfollow', 'Unfollow') : _e('forum_follow', 'Follow'); ?>">
                                            <i class="fas fa-user-<?php echo ($post['is_following'] ?? 0) > 0 ? 'minus' : 'plus'; ?>"></i>
                                            <span><?php echo ($post['is_following'] ?? 0) > 0 ? _e('forum_unfollow', 'Unfollow') : _e('forum_follow', 'Follow'); ?></span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php 
                            $material_id_for_link = isset($post['material_id']) ? (int)$post['material_id'] : 0;
                            $chapter_id_for_link = isset($post['chapter_id']) ? (int)$post['chapter_id'] : 0;
                            $level_id_for_link = isset($post['level_id']) ? (int)$post['level_id'] : 0;
                            if ($post['material_name'] || $post['chapter_name'] || $post['level_name']):
                                ?>
                                <div class="forum-post-tags">
                                    <span class="forum-tag-text"># 
                                        <?php
                                        $tag_parts = [];
                                        
                                        // Add level tag
                                        if ($post['level_name']):
                                            if ($level_id_for_link > 0):
                                                $tag_parts[] = '<a class="forum-tag-link" href="index.php?level=' . $level_id_for_link . '"><u>' . htmlspecialchars($post['level_name']) . '</u></a>';
                                            else:
                                                $tag_parts[] = '<u>' . htmlspecialchars($post['level_name']) . '</u>';
                                            endif;
                                        endif;
                                        
                                        // Add material tag
                                        if ($post['material_name']):
                                            if ($material_id_for_link > 0):
                                                $tag_parts[] = '<a class="forum-tag-link" href="index.php?material=' . $material_id_for_link . '"><u>' . htmlspecialchars($post['material_name']) . '</u></a>';
                                            else:
                                                $tag_parts[] = '<u>' . htmlspecialchars($post['material_name']) . '</u>';
                                            endif;
                                        endif;
                                        
                                        // Add chapter tag
                                        if ($post['chapter_name']):
                                            if ($chapter_id_for_link > 0):
                                                $tag_parts[] = '<a class="forum-tag-link" href="index.php?chapter=' . $chapter_id_for_link . '"><u>' . htmlspecialchars($post['chapter_name']) . '</u></a>';
                                            else:
                                                $tag_parts[] = '<u>' . htmlspecialchars($post['chapter_name']) . '</u>';
                                            endif;
                                        endif;
                                        
                                        echo implode(' • ', $tag_parts);
                                        ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            
                            <h2 class="forum-post-title">
                                <a href="post.php?id=<?php echo $post['id']; ?>">
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </a>
                                <?php if (isset($post['status']) && $post['status'] !== 'approved'): ?>
                                    <span class="forum-post-status-badge status-<?php echo $post['status']; ?>">
                                        <?php 
                                        echo $post['status'] === 'pending' ? 'Pending' : 
                                             ($post['status'] === 'rejected' ? 'Rejected' : ucfirst($post['status'])); 
                                        ?>
                                    </span>
                                <?php endif; ?>
                            </h2>
                            
                            <?php if (!empty($post['images'])): ?>
                                <div class="forum-post-media-container">
                                    <div class="forum-image-carousel" id="postImageCarousel-<?php echo $post['id']; ?>">
                                            <div class="forum-image-carousel-wrapper">
                                                <div class="forum-image-carousel-track">
                                                    <?php foreach ($post['images'] as $index => $image): ?>
                                                        <div class="forum-image-carousel-slide">
                                                            <img src="<?php echo htmlspecialchars($image['file_path']); ?>" 
                                                                 alt="Post image <?php echo $index + 1; ?>" 
                                                                 class="forum-post-image"
                                                                 onclick="openLightbox(this.src)">
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                                <?php if (count($post['images']) > 1): ?>
                                                    <button class="forum-image-carousel-nav prev" 
                                                            onclick="carouselPrev(<?php echo $post['id']; ?>)"
                                                            aria-label="Previous image">
                                                        <i class="fas fa-chevron-left"></i>
                                                    </button>
                                                    <button class="forum-image-carousel-nav next" 
                                                            onclick="carouselNext(<?php echo $post['id']; ?>)"
                                                            aria-label="Next image">
                                                        <i class="fas fa-chevron-right"></i>
                                                    </button>
                                                    <div class="forum-image-carousel-counter" id="carouselCounter-<?php echo $post['id']; ?>">
                                                        <?php for ($i = 0; $i < count($post['images']); $i++): ?>
                                                            <div class="forum-image-carousel-dot <?php echo $i === 0 ? 'active' : ''; ?>" 
                                                                 data-index="<?php echo $i; ?>"
                                                                 onclick="carouselGoTo(<?php echo $post['id']; ?>, <?php echo $i; ?>, event);"></div>
                                                        <?php endfor; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="forum-post-footer">
                                <!-- Mobile Vote Button (hidden on desktop) -->
                                <div class="forum-post-footer-vote" style="display: none;">
                                    <button class="forum-vote-btn <?php echo ($post['user_upvoted'] ?? 0) > 0 ? 'upvoted' : ''; ?>" 
                                            data-upvote-id="<?php echo $post['id']; ?>"
                                            data-upvote-type="post"
                                            onclick="toggleUpvote(<?php echo $post['id']; ?>, 'post', this)"
                                            <?php echo !canInteractWithForum($user_id) ? 'disabled' : ''; ?>>
                                        <i class="fas fa-arrow-up"></i>
                                    </button>
                                    <span class="forum-vote-count"><?php echo $post['upvote_count'] ?? $post['upvotes_count']; ?></span>
                                </div>
                                <div class="forum-post-footer-actions">
                                    <?php if ($post['pdf']): ?>
                                        <a href="<?php echo htmlspecialchars($post['pdf']['file_path']); ?>" 
                                           target="_blank" 
                                           class="forum-post-action">
                                            <i class="fas fa-file-pdf"></i>
                                            View PDF
                                        </a>
                                    <?php endif; ?>
                                    <a href="post.php?id=<?php echo $post['id']; ?>" class="forum-post-action">
                                        <i class="fas fa-comment"></i>
                                        <?php echo $post['replies_count']; ?> comments
                                    </a>
                                    <?php if ($user_id && $post['user_id'] == $user_id): ?>
                                        <button class="forum-post-action forum-post-delete-btn" 
                                                onclick="deletePost(<?php echo $post['id']; ?>, this)"
                                                title="Delete post">
                                            <i class="fas fa-trash"></i>
                                            Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <!-- Mobile dropdown for extra buttons (shown only on mobile when more than 2 buttons) -->
                                <div class="forum-post-footer-more" style="display: none;">
                                    <button class="forum-post-action forum-post-more-btn" onclick="togglePostFooterMore(this)" aria-label="More actions">
                                        <i class="fas fa-ellipsis-h"></i>
                                    </button>
                                    <div class="forum-post-footer-more-menu" style="display: none;">
                                        <!-- Extra buttons will be moved here by JavaScript -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div id="loadMoreContainer" style="text-align: center; margin-top: 16px; min-height: 60px;">
                <div id="loadMoreSpinner" style="display: none; padding: 20px;">
                    <div style="display: inline-block; width: 20px; height: 20px; border: 3px solid rgba(255,69,0,0.3); border-top-color: #ff4500; border-radius: 50%; animation: spin 0.8s linear infinite;"></div>
                    <span style="margin-left: 10px; color: var(--reddit-text-secondary);">Loading more posts...</span>
                </div>
            </div>
        <?php endif; ?>
    </main>
    
    <?php include __DIR__ . '/includes/forum-rightbar.php'; ?>
</div>

<script src="assets/js/forum.js"></script>
<script>
    // Toggle filter behavior - clicking active filter removes it
    (function initFilterToggle() {
        const quickFiltersContainer = document.getElementById('quickFiltersButtons');
        if (!quickFiltersContainer) return;
        
        let wasDragging = false;
        
        // Track if drag occurred (mouse)
        quickFiltersContainer.addEventListener('mousedown', function() {
            wasDragging = false;
        }, true);
        
        quickFiltersContainer.addEventListener('mousemove', function() {
            if (quickFiltersContainer.classList.contains('dragging')) {
                wasDragging = true;
            }
        }, true);
        
        // Track if drag occurred (touch)
        let touchStartPos = null;
        quickFiltersContainer.addEventListener('touchstart', function(e) {
            wasDragging = false;
            touchStartPos = {
                x: e.touches[0].clientX,
                y: e.touches[0].clientY
            };
        }, { passive: true, capture: true });
        
        quickFiltersContainer.addEventListener('touchmove', function(e) {
            if (touchStartPos) {
                const deltaX = Math.abs(e.touches[0].clientX - touchStartPos.x);
                const deltaY = Math.abs(e.touches[0].clientY - touchStartPos.y);
                // If moved more than 5px horizontally, consider it a drag
                if (deltaX > 5 && deltaX > deltaY) {
                    wasDragging = true;
                }
            }
        }, { passive: true, capture: true });
        
        quickFiltersContainer.addEventListener('click', function(e) {
            const button = e.target.closest('.forum-quick-filter-btn[data-filter-type]');
            
            // Only toggle if button is active and we didn't drag
            if (button && button.classList.contains('active') && !wasDragging) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                
                const filterType = button.dataset.filterType;
                
                // Get current URL parameters
                const urlParams = new URLSearchParams(window.location.search);
                
                // Remove the filter parameter
                if (filterType === 'level') {
                    urlParams.delete('level');
                } else if (filterType === 'material') {
                    urlParams.delete('material');
                } else if (filterType === 'chapter') {
                    urlParams.delete('chapter');
                }
                
                // Preserve other parameters (filter, search, etc.)
                const currentFilter = urlParams.get('filter');
                const currentSearch = urlParams.get('search');
                
                // Build new URL
                let newUrl = 'index.php';
                const newParams = [];
                if (currentFilter) newParams.push('filter=' + encodeURIComponent(currentFilter));
                if (currentSearch) newParams.push('search=' + encodeURIComponent(currentSearch));
                if (urlParams.get('level')) newParams.push('level=' + urlParams.get('level'));
                if (urlParams.get('material')) newParams.push('material=' + urlParams.get('material'));
                if (urlParams.get('chapter')) newParams.push('chapter=' + urlParams.get('chapter'));
                
                if (newParams.length > 0) {
                    newUrl += '?' + newParams.join('&');
                }
                
                // Navigate to new URL
                window.location.href = newUrl;
            }
            
            // Reset drag flag and touch position
            wasDragging = false;
            touchStartPos = null;
        }, true);
        
        // Also handle touch end for mobile
        quickFiltersContainer.addEventListener('touchend', function(e) {
            const button = e.target.closest('.forum-quick-filter-btn[data-filter-type]');
            
            // Only toggle if button is active and we didn't drag
            if (button && button.classList.contains('active') && !wasDragging && touchStartPos) {
                const touchEnd = e.changedTouches[0];
                const deltaX = Math.abs(touchEnd.clientX - touchStartPos.x);
                const deltaY = Math.abs(touchEnd.clientY - touchStartPos.y);
                
                // If it was a tap (not a drag), toggle the filter
                if (deltaX <= 5 && deltaY <= 5) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const filterType = button.dataset.filterType;
                    const urlParams = new URLSearchParams(window.location.search);
                    
                    // Remove the filter parameter
                    if (filterType === 'level') {
                        urlParams.delete('level');
                    } else if (filterType === 'material') {
                        urlParams.delete('material');
                    } else if (filterType === 'chapter') {
                        urlParams.delete('chapter');
                    }
                    
                    // Preserve other parameters
                    const currentFilter = urlParams.get('filter');
                    const currentSearch = urlParams.get('search');
                    
                    let newUrl = 'index.php';
                    const newParams = [];
                    if (currentFilter) newParams.push('filter=' + encodeURIComponent(currentFilter));
                    if (currentSearch) newParams.push('search=' + encodeURIComponent(currentSearch));
                    if (urlParams.get('level')) newParams.push('level=' + urlParams.get('level'));
                    if (urlParams.get('material')) newParams.push('material=' + urlParams.get('material'));
                    if (urlParams.get('chapter')) newParams.push('chapter=' + urlParams.get('chapter'));
                    
                    if (newParams.length > 0) {
                        newUrl += '?' + newParams.join('&');
                    }
                    
                    window.location.href = newUrl;
                }
            }
            
            touchStartPos = null;
        }, { passive: false, capture: true });
    })();
    
    let currentPage = 1;
    let isLoading = false;
    let hasMorePosts = true;
    const filter = '<?php echo $filter; ?>';
    // hideSeen is now always false - unseen posts are prioritized automatically in the query
    const hideSeen = false;
    const levelId = <?php echo $level_id ? $level_id : 'null'; ?>;
    const currentUserId = <?php echo $user_id ? $user_id : 'null'; ?>;
    const postsPerPage = 4;
    const filterLevelId = <?php echo $filter_level_id ? $filter_level_id : 'null'; ?>;
    const filterMaterialId = <?php echo $filter_material_id ? $filter_material_id : 'null'; ?>;
    const filterChapterId = <?php echo $filter_chapter_id ? $filter_chapter_id : 'null'; ?>;
    const postStatus = '<?php echo $status; ?>';
    
    // Initialize infinite scroll on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Apply saved view mode (if not already applied by header script)
        const savedView = localStorage.getItem('forumView') || 'card';
        const postsContainer = document.getElementById('postsContainer');
        if (postsContainer && !postsContainer.className.includes('forum-view-')) {
            postsContainer.className = 'forum-view-' + savedView;
        }
        
        // Update view toggle buttons to match saved view (for backward compatibility with sidebar if exists)
        const viewButtons = document.querySelectorAll('.forum-view-btn');
        viewButtons.forEach(btn => {
            if (btn.dataset.view === savedView) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });
        
        // Update header dropdown view options
        document.querySelectorAll('.forum-view-option').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-view') === savedView);
        });
        
        setupInfiniteScroll();
        
        // Show load more button if posts exist
        const initialPosts = document.querySelectorAll('.forum-post');
        if (initialPosts.length > 0) {
            const btn = document.getElementById('loadMoreBtn');
            if (btn) {
                btn.style.display = 'inline-block';
            }
        }
        
        // Mark initial posts as viewed (batched)
        const initialPostIds = Array.from(initialPosts).map(post => post.dataset.postId).filter(id => id);
        if (initialPostIds.length > 0 && typeof markPostsAsViewedImmediate === 'function') {
            markPostsAsViewedImmediate(initialPostIds);
        }
    });
    
    function setupInfiniteScroll() {
        let scrollTimeout;
        const scrollThreshold = window.innerHeight * 0.8; // Load when 80% of viewport scrolled
        
        function checkScrollAndLoad() {
            if (!hasMorePosts || isLoading) return;
            
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            const windowHeight = window.innerHeight;
            const documentHeight = document.documentElement.scrollHeight;
            
            // Check if user has scrolled near the bottom (within 80% of viewport height)
            if (scrollTop + windowHeight >= documentHeight - scrollThreshold) {
                loadMorePosts();
            }
        }
        
        // Throttled scroll handler
        window.addEventListener('scroll', () => {
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(checkScrollAndLoad, 200);
        }, { passive: true });
        
        // Also check on resize
        window.addEventListener('resize', checkScrollAndLoad);
    }
    
    // Track shown ads to ensure each ad appears only once
    const shownAdIds = new Set();
    // Merge with PHP-loaded ad IDs
    if (window.shownAdIds && Array.isArray(window.shownAdIds)) {
        window.shownAdIds.forEach(id => shownAdIds.add(id));
    }
    
    // Check if device is mobile
    function isMobileDevice() {
        return window.innerWidth <= 960; // Match forum mobile breakpoint
    }
    
    // Create ad post element
    function createAdPostElement(ad) {
        const container = document.createElement('div');
        
        // Create separator
        const separator = document.createElement('div');
        separator.className = 'forum-post-separator';
        container.appendChild(separator);
        
        // Create post
        const div = document.createElement('div');
        div.className = 'forum-post forum-post-sponsored';
        div.dataset.adId = ad.id;
        
        const hasLink = ad.link_url && ad.link_url.trim() !== '';
        const wrapperTag = hasLink ? 'a' : 'div';
        const wrapperAttributes = hasLink ? `href="${escapeHtml(ad.link_url)}" target="_blank" rel="noopener"` : '';
        
        div.innerHTML = `
            <div class="forum-post-vote" style="display: none;">
                <!-- No voting on ads -->
            </div>
            <div class="forum-post-content">
                <div class="forum-post-header">
                    <div class="forum-post-sponsored-label">
                        <i class="fas fa-bullhorn"></i>
                        <span>Sponsored</span>
                    </div>
                </div>
                <${wrapperTag} class="forum-post-sponsored-content" ${wrapperAttributes}>
                    ${ad.image_url ? `
                        <div class="forum-post-image-container">
                            <img src="${escapeHtml(ad.image_url)}" alt="Sponsored ad" class="forum-post-image forum-post-sponsored-image">
                        </div>
                    ` : ''}
                </${wrapperTag}>
            </div>
        `;
        
        container.appendChild(div);
        return container;
    }
    
    // Insert ads randomly into posts array (mobile only) - returns ads separately
    function insertAdsIntoPosts(posts, ads) {
        const items = posts.map(post => ({ type: 'post', data: post }));
        
        if (!isMobileDevice() || !ads || ads.length === 0) {
            return items;
        }
        
        // Filter out already shown ads
        const availableAds = ads.filter(ad => !shownAdIds.has(ad.id));
        if (availableAds.length === 0) {
            return items;
        }
        
        // Select one random ad to insert (one ad per load more)
        const randomAd = availableAds[Math.floor(Math.random() * availableAds.length)];
        shownAdIds.add(randomAd.id);
        
        // Add ad to items array (will be inserted after posts)
        if (items.length > 0) {
            // Insert ad after a random post (not first)
            const insertPosition = Math.min(Math.floor(Math.random() * items.length) + 1, items.length);
            items.splice(insertPosition, 0, { type: 'ad', data: randomAd });
        } else {
            items.push({ type: 'ad', data: randomAd });
        }
        
        return items;
    }
    
    function loadMorePosts() {
        if (isLoading || !hasMorePosts) return;
        isLoading = true;
        const pageToLoad = currentPage + 1; // Load next page (don't increment currentPage yet)
        
        const btn = document.getElementById('loadMoreBtn');
        const spinner = document.getElementById('loadMoreSpinner');
        if (btn) {
            btn.style.display = 'none';
        }
        if (spinner) {
            spinner.style.display = 'block';
        }
        
        const params = new URLSearchParams({
            page: pageToLoad,
            filter: filter
        });
        if (levelId) params.append('level_id', levelId);
        if (filterLevelId) params.append('level', filterLevelId);
        if (filterMaterialId) params.append('material', filterMaterialId);
        if (filterChapterId) params.append('chapter', filterChapterId);
        if (postStatus && postStatus !== 'approved') params.append('status', postStatus);
        // Add mobile parameter
        if (isMobileDevice()) {
            params.append('mobile', '1');
        }
        
        fetch(`api/load-posts.php?${params.toString()}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.posts && data.posts.length > 0) {
                    const container = document.getElementById('postsContainer');
                    // Preserve view mode class
                    const currentView = container.className.match(/forum-view-\w+/) ? container.className.match(/forum-view-(\w+)/)[1] : 'card';
                    const loadedPostIds = [];
                    
                    // Insert ads into posts (mobile only) - one ad per load more
                    const items = insertAdsIntoPosts(data.posts, data.ads || []);
                    
                    // First, add all posts
                    const postElements = [];
                    items.forEach(item => {
                        if (item.type === 'post') {
                            const postElement = createPostElement(item.data);
                            container.appendChild(postElement);
                            postElements.push({ element: postElement, isAd: false, data: item.data });
                            if (item.data.id) {
                                loadedPostIds.push(item.data.id);
                            }
                            // Enhance images for this specific post as soon as it's appended
                            if (typeof window.enhanceForumImages === 'function') {
                                window.enhanceForumImages(postElement);
                            }
                        }
                    });
                    
                    // Then insert ads at random positions
                    items.forEach(item => {
                        if (item.type === 'ad') {
                            const adElement = createAdPostElement(item.data);
                            // Insert ad after a random post (but not as first item)
                            if (postElements.length > 0) {
                                const randomIndex = Math.floor(Math.random() * postElements.length);
                                const insertAfter = postElements[randomIndex].element;
                                // Insert after the separator following this post
                                const separator = insertAfter.nextElementSibling;
                                if (separator && separator.classList.contains('forum-post-separator')) {
                                    container.insertBefore(adElement, separator.nextSibling);
                                } else {
                                    container.appendChild(adElement);
                                }
                            } else {
                                container.appendChild(adElement);
                            }
                            // Enhance images
                            if (typeof window.enhanceForumImages === 'function') {
                                window.enhanceForumImages(adElement);
                            }
                        }
                    });
                    
                    // Mark loaded posts as viewed (batched)
                    if (loadedPostIds.length > 0 && typeof markPostsAsViewedImmediate === 'function') {
                        markPostsAsViewedImmediate(loadedPostIds);
                    }
                    
                    // Initialize mobile footer dropdown for new posts
                    if (typeof initMobileFooterDropdown === 'function') {
                        setTimeout(initMobileFooterDropdown, 100);
                    }
                    
                    // Update current page only after successful load
                    currentPage = pageToLoad;
                    
                    // Check if we got fewer posts than expected (no more posts)
                    if (data.posts.length < postsPerPage) {
                        hasMorePosts = false;
                    }
                    
                    // Hide spinner, show button if more posts available
                    const spinner = document.getElementById('loadMoreSpinner');
                    if (spinner) spinner.style.display = 'none';
                    if (btn) {
                        if (hasMorePosts) {
                            btn.style.display = 'inline-block';
                            btn.disabled = false;
                            btn.textContent = 'Load More';
                        } else {
                            btn.style.display = 'none';
                        }
                    }
                } else {
                    // No more posts
                    hasMorePosts = false;
                    const spinner = document.getElementById('loadMoreSpinner');
                    if (spinner) spinner.style.display = 'none';
                    if (btn) {
                        btn.style.display = 'none';
                    }
                }
                isLoading = false;
            })
            .catch(error => {
                console.error('Error loading posts:', error);
                const spinner = document.getElementById('loadMoreSpinner');
                if (spinner) spinner.style.display = 'none';
                if (btn) {
                    btn.style.display = 'inline-block';
                    btn.disabled = false;
                    btn.textContent = 'Load More';
                }
                isLoading = false;
            });
    }
    
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function createPostElement(post) {
        const container = document.createElement('div');
        
        // Create separator
        const separator = document.createElement('div');
        separator.className = 'forum-post-separator';
        container.appendChild(separator);
        
        // Create post
        const div = document.createElement('div');
        div.className = 'forum-post';
        div.dataset.postId = post.id;
        
        // Determine if follow button should be shown
        const showFollowButton = currentUserId && post.user_id && post.user_id != currentUserId;
        const isFollowing = post.is_following && post.is_following > 0;
        
        // Get follow button text safely
        const translations = window.forumTranslations || { follow: 'Follow', unfollow: 'Unfollow' };
        const followButtonText = isFollowing ? (translations.unfollow || 'Unfollow') : (translations.follow || 'Follow');
        
        const materialId = post.material_id ? parseInt(post.material_id, 10) : null;
        const chapterId = post.chapter_id ? parseInt(post.chapter_id, 10) : null;
        const levelId = post.level_id ? parseInt(post.level_id, 10) : null;
        const tagParts = [];
        
        // Add level tag
        if (post.level_name) {
            const levelLabel = levelId
                ? `<a class="forum-tag-link" href="index.php?level=${levelId}"><u>${escapeHtml(post.level_name)}</u></a>`
                : `<u>${escapeHtml(post.level_name)}</u>`;
            tagParts.push(levelLabel);
        }
        
        // Add material tag
        if (post.material_name) {
            const materialLabel = materialId
                ? `<a class="forum-tag-link" href="index.php?material=${materialId}"><u>${escapeHtml(post.material_name)}</u></a>`
                : `<u>${escapeHtml(post.material_name)}</u>`;
            tagParts.push(materialLabel);
        }
        
        // Add chapter tag
        if (post.chapter_name) {
            const chapterLabel = chapterId
                ? `<a class="forum-tag-link" href="index.php?chapter=${chapterId}"><u>${escapeHtml(post.chapter_name)}</u></a>`
                : `<u>${escapeHtml(post.chapter_name)}</u>`;
            tagParts.push(chapterLabel);
        }
        
        const tagsMarkup = tagParts.length
            ? `<div class="forum-post-tags"><span class="forum-tag-text"># ${tagParts.join(' • ')}</span></div>`
            : '';
        
        div.innerHTML = `
            <div class="forum-post-vote">
                <button class="forum-vote-btn ${post.user_upvoted > 0 ? 'upvoted' : ''}" 
                        data-upvote-id="${post.id}"
                        data-upvote-type="post"
                        onclick="toggleUpvote(${post.id}, 'post', this)">
                    <i class="fas fa-arrow-up"></i>
                </button>
                <div class="forum-vote-count">${post.upvote_count || 0}</div>
            </div>
            <div class="forum-post-content">
                <div class="forum-post-header">
                    <div class="forum-post-author-wrapper">
                        <a href="profile.php?id=${post.user_id}" class="forum-post-avatar">
                            ${escapeHtml((post.author_username || 'U').charAt(0).toUpperCase())}
                        </a>
                        <div class="forum-post-meta">
                            <a href="profile.php?id=${post.user_id}" class="forum-post-author">u/${escapeHtml(post.author_username || '')}</a>
                            <span class="forum-post-meta-separator">•</span>
                            <span class="forum-post-time">${post.time_ago || 'just now'}</span>
                        </div>
                        ${showFollowButton && post.user_id ? `
                            <button class="forum-post-follow-btn" onclick="toggleFollow(${parseInt(post.user_id, 10) || 0}, this)" title="${escapeHtml(followButtonText)}">
                                <i class="fas fa-user-${isFollowing ? 'minus' : 'plus'}"></i>
                                <span>${escapeHtml(followButtonText)}</span>
                            </button>
                        ` : ''}
                    </div>
                </div>
                ${tagsMarkup}
                <h2 class="forum-post-title">
                    <a href="post.php?id=${post.id}">${escapeHtml(post.title || '')}</a>
                    ${post.status && post.status !== 'approved' ? `
                        <span class="forum-post-status-badge status-${post.status}">
                            ${post.status === 'pending' ? 'Pending' : (post.status === 'rejected' ? 'Rejected' : post.status)}
                        </span>
                    ` : ''}
                </h2>
                ${post.images && post.images.length > 0 ? `
                    <div class="forum-post-media-container">
                        <div class="forum-image-carousel" id="postImageCarousel-${post.id}">
                                <div class="forum-image-carousel-wrapper">
                                    <div class="forum-image-carousel-track">
                                        ${post.images.map((image, index) => `
                                            <div class="forum-image-carousel-slide">
                                                <img src="${escapeHtml(image.file_path)}" alt="Post image ${index + 1}" class="forum-post-image" onclick="openLightbox(this.src)">
                                            </div>
                                        `).join('')}
                                    </div>
                                    ${post.images.length > 1 ? `
                                        <button class="forum-image-carousel-nav prev" onclick="carouselPrev(${post.id})" aria-label="Previous image">
                                            <i class="fas fa-chevron-left"></i>
                                        </button>
                                        <button class="forum-image-carousel-nav next" onclick="carouselNext(${post.id})" aria-label="Next image">
                                            <i class="fas fa-chevron-right"></i>
                                        </button>
                                        <div class="forum-image-carousel-counter" id="carouselCounter-${post.id}">
                                            ${post.images.map((img, idx) => `
                                                <div class="forum-image-carousel-dot ${idx === 0 ? 'active' : ''}" 
                                                     data-index="${idx}"
                                                     onclick="carouselGoTo(${post.id}, ${idx}, event)"></div>
                                            `).join('')}
                                        </div>
                                    ` : ''}
                                </div>
                            </div>
                    </div>
                ` : ''}
                <div class="forum-post-footer">
                    <!-- Mobile Vote Button (hidden on desktop) -->
                    <div class="forum-post-footer-vote" style="display: none;">
                        <button class="forum-vote-btn ${post.user_upvoted > 0 ? 'upvoted' : ''}" 
                                data-upvote-id="${post.id}"
                                data-upvote-type="post"
                                onclick="toggleUpvote(${post.id}, 'post', this)">
                            <i class="fas fa-arrow-up"></i>
                        </button>
                        <span class="forum-vote-count">${post.upvote_count || 0}</span>
                    </div>
                    <div class="forum-post-footer-actions">
                        ${post.pdf ? `
                        <a href="${escapeHtml(post.pdf.file_path)}" target="_blank" class="forum-post-action">
                            <i class="fas fa-file-pdf"></i>
                            View PDF
                        </a>
                        ` : ''}
                        <a href="post.php?id=${post.id}" class="forum-post-action">
                            <i class="fas fa-comment"></i>
                            ${post.replies_count || 0} comments
                        </a>
                        ${currentUserId && post.user_id && post.user_id == currentUserId ? `
                        <button class="forum-post-action forum-post-delete-btn" 
                                onclick="deletePost(${post.id}, this)"
                                title="Delete post">
                            <i class="fas fa-trash"></i>
                            Delete
                        </button>
                        ` : ''}
                    </div>
                    <!-- Mobile dropdown for extra buttons (shown only on mobile when more than 2 buttons) -->
                    <div class="forum-post-footer-more" style="display: none;">
                        <button class="forum-post-action forum-post-more-btn" onclick="togglePostFooterMore(this)" aria-label="More actions">
                            <i class="fas fa-ellipsis-h"></i>
                        </button>
                        <div class="forum-post-footer-more-menu" style="display: none;">
                            <!-- Extra buttons will be moved here by JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        container.appendChild(div);
        return container;
    }
    
    function deletePost(postId, buttonElement) {
        if (!confirm('Are you sure you want to delete this post? This action cannot be undone and will delete all replies and associated data.')) {
            return;
        }
        
        // Disable button during deletion
        if (buttonElement) {
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
        }
        
        // API path (relative to current page)
        const apiUrl = 'api/delete-post.php';
        
        // Create form data
        const formData = new FormData();
        formData.append('post_id', postId);
        
        fetch(apiUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Find the post element and remove it
                const postElement = document.querySelector(`.forum-post[data-post-id="${postId}"]`);
                const postSeparator = postElement ? postElement.previousElementSibling : null;
                
                if (postElement) {
                    // Smooth fade out animation
                    postElement.style.transition = 'opacity 0.3s, height 0.3s';
                    postElement.style.opacity = '0';
                    postElement.style.height = postElement.offsetHeight + 'px';
                    
                    setTimeout(() => {
                        postElement.style.height = '0';
                        postElement.style.overflow = 'hidden';
                        setTimeout(() => {
                            // Remove post and its separator
                            postElement.remove();
                            if (postSeparator && postSeparator.classList.contains('forum-post-separator')) {
                                postSeparator.remove();
                            }
                            
                            // Check if posts container is now empty
                            const postsContainer = document.getElementById('postsContainer');
                            if (postsContainer && postsContainer.querySelectorAll('.forum-post').length === 0) {
                                postsContainer.innerHTML = `
                                    <div class="forum-empty">
                                        <div class="forum-empty-icon">
                                            <i class="fas fa-file-alt"></i>
                                        </div>
                                        <div class="forum-empty-title">No posts found</div>
                                        <p style="color: var(--reddit-text-muted);">Be the first to create a post!</p>
                                    </div>
                                `;
                            }
                        }, 300);
                    }, 300);
                } else {
                    // If element not found, reload the page
                    location.reload();
                }
            } else {
                alert('Failed to delete post: ' + (data.message || 'Unknown error'));
                if (buttonElement) {
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = '<i class="fas fa-trash"></i> Delete';
                }
            }
        })
        .catch(error => {
            console.error('Error deleting post:', error);
            alert('An error occurred while deleting the post. Please try again.');
            if (buttonElement) {
                buttonElement.disabled = false;
                buttonElement.innerHTML = '<i class="fas fa-trash"></i> Delete';
            }
        });
    }
    
    // Insert ads into initial posts on mobile after page load
    function insertInitialAds() {
        if (!isMobileDevice() || !window.forumAdsData || window.forumAdsData.length === 0) {
            return;
        }
        
        const container = document.getElementById('postsContainer');
        if (!container) return;
        
        const posts = Array.from(container.querySelectorAll('.forum-post:not(.forum-post-sponsored)'));
        if (posts.length === 0) return;
        
        // Get available ads (not yet shown)
        const availableAds = window.forumAdsData.filter(ad => !shownAdIds.has(ad.id));
        if (availableAds.length === 0) return;
        
        // Select one random ad
        const randomAd = availableAds[Math.floor(Math.random() * availableAds.length)];
        shownAdIds.add(randomAd.id);
        
        // Insert ad after first post
        if (posts.length > 0) {
            const firstPost = posts[0];
            const adElement = createAdPostElement(randomAd);
            // createAdPostElement returns container with separator and ad post
            // Insert after first post (before its next sibling which is the separator)
            const nextSibling = firstPost.nextSibling;
            if (nextSibling) {
                container.insertBefore(adElement, nextSibling);
            } else {
                container.appendChild(adElement);
            }
            // Enhance images
            if (typeof window.enhanceForumImages === 'function') {
                window.enhanceForumImages(adElement);
            }
        }
    }
    
    // Insert initial ads after DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(insertInitialAds, 300);
        });
    } else {
        setTimeout(insertInitialAds, 300);
    }
    
    // Carousel navigation functions
    const carouselStates = {};
    
    function initCarousel(postId) {
        const carousel = document.getElementById('postImageCarousel-' + postId);
        if (!carousel) return;
        
        const track = carousel.querySelector('.forum-image-carousel-track');
        const slides = carousel.querySelectorAll('.forum-image-carousel-slide');
        const totalSlides = slides.length;
        
        if (totalSlides <= 1) return;
        
        carouselStates[postId] = {
            currentIndex: 0,
            totalSlides: totalSlides
        };
        
        updateCarouselButtons(postId);
    }
    
    function carouselPrev(postId) {
        if (!carouselStates[postId]) {
            initCarousel(postId);
            return;
        }
        
        const state = carouselStates[postId];
        if (state.currentIndex > 0) {
            state.currentIndex--;
            updateCarousel(postId);
        }
    }
    
    function carouselNext(postId) {
        if (!carouselStates[postId]) {
            initCarousel(postId);
            return;
        }
        
        const state = carouselStates[postId];
        if (state.currentIndex < state.totalSlides - 1) {
            state.currentIndex++;
            updateCarousel(postId);
        }
    }
    
    function updateCarousel(postId) {
        const carousel = document.getElementById('postImageCarousel-' + postId);
        if (!carousel) return;
        
        const state = carouselStates[postId];
        const track = carousel.querySelector('.forum-image-carousel-track');
        const counter = document.getElementById('carouselCounter-' + postId);
        
        if (track) {
            track.style.transform = `translateX(-${state.currentIndex * 100}%)`;
        }
        
        // Update dots
        if (counter) {
            const dots = counter.querySelectorAll('.forum-image-carousel-dot');
            dots.forEach((dot, index) => {
                if (index === state.currentIndex) {
                    dot.classList.add('active');
                } else {
                    dot.classList.remove('active');
                }
            });
        }
        
        updateCarouselButtons(postId);
    }
    
    function carouselGoTo(postId, index, event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        
        if (!carouselStates[postId]) {
            initCarousel(postId);
        }
        
        const state = carouselStates[postId];
        if (index >= 0 && index < state.totalSlides) {
            state.currentIndex = index;
            updateCarousel(postId);
        }
    }
    
    function updateCarouselButtons(postId) {
        const carousel = document.getElementById('postImageCarousel-' + postId);
        if (!carousel) return;
        
        const state = carouselStates[postId];
        const prevBtn = carousel.querySelector('.forum-image-carousel-nav.prev');
        const nextBtn = carousel.querySelector('.forum-image-carousel-nav.next');
        
        if (prevBtn) {
            prevBtn.disabled = state.currentIndex === 0;
        }
        if (nextBtn) {
            nextBtn.disabled = state.currentIndex === state.totalSlides - 1;
        }
    }
    
    // Initialize carousels on page load and after loading more posts
    function initAllCarousels() {
        document.querySelectorAll('.forum-image-carousel').forEach(carousel => {
            const postId = carousel.id.replace('postImageCarousel-', '');
            if (postId && !carouselStates[postId]) {
                initCarousel(parseInt(postId));
            }
        });
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        initAllCarousels();
        
        // Initialize carousels after loading more posts
        const originalLoadMore = loadMorePosts;
        loadMorePosts = function() {
            originalLoadMore();
            setTimeout(initAllCarousels, 100);
        };
    });
</script>
<style>
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<?php include __DIR__ . '/includes/create-post-modal.php'; ?>
<?php include __DIR__ . '/includes/forum-footer.php'; ?>
