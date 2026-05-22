<?php
// Forum Right Sidebar - Reddit Style
if (!defined('FORUM_RIGHTBAR_INCLUDED')) {
    define('FORUM_RIGHTBAR_INCLUDED', true);
    
    if (!function_exists('getFollowingUsers')) {
        require_once __DIR__ . '/forum_functions.php';
    }
    
    $user_id = $_SESSION['user_id'] ?? null;
    $following_users = $user_id ? getFollowingUsers($user_id) : [];
    $popular_posts = getPopularPosts(5);
    
    // Get user level for ad filtering
    $user_level_id = null;
    $is_guest = true;
    if ($user_id) {
        $is_guest = false;
        $user_level_id = getStudentLevel($user_id);
    }
    $forum_ads = getActiveForumAds(null, $user_level_id, $is_guest);
?>
    <aside class="forum-sidebar-right">
        <?php if (!empty($forum_ads)): ?>
            <div class="forum-sidebar-card forum-ads-card forum-ads-fixed">
                <div class="forum-ads-rotator" data-rotate-interval="5000">
                    <?php foreach ($forum_ads as $index => $ad): 
                        $has_link = !empty($ad['link_url']);
                        $tag = $has_link ? 'a' : 'div';
                        $attributes = $has_link ? ' href="' . htmlspecialchars($ad['link_url']) . '" target="_blank" rel="noopener"' : '';
                        // Handle uploaded images (relative paths) vs external URLs
                        $img_src = $ad['image_url'];
                        if (strpos($img_src, 'assets/images/') === 0) {
                            // Uploaded image - path is relative to root, so from ForumBeta it needs to go up one level
                            $img_src = '../' . $img_src;
                        }
                    ?>
                        <<?php echo $tag; ?> class="forum-ads-slide<?php echo $index === 0 ? ' active' : ''; ?>"<?php echo $attributes; ?>>
                            <img src="<?php echo htmlspecialchars($img_src); ?>" alt="Sponsored content" onerror="this.style.display='none';">
                        </<?php echo $tag; ?>>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="forum-sidebar-scrollable">
            <?php if ($user_id && !empty($following_users)): ?>
                <div class="forum-sidebar-card forum-following-section">
                    <div class="forum-sidebar-header"><?php _e('forum_following', 'Following'); ?></div>
                    <div class="forum-sidebar-content">
                        <?php foreach ($following_users as $user): ?>
                            <div class="forum-following-item">
                                <div class="forum-following-avatar">
                                    <?php echo strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)); ?>
                                </div>
                                <div class="forum-following-info">
                                    <a href="profile.php?id=<?php echo $user['id']; ?>" class="forum-following-name">
                                        <?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?>
                                    </a>
                                    <div class="forum-following-username">u/<?php echo htmlspecialchars($user['username']); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($popular_posts)): ?>
                <div class="forum-sidebar-card">
                    <div class="forum-sidebar-header"><?php _e('forum_popular_posts', 'Popular Posts'); ?></div>
                    <div class="forum-sidebar-content">
                        <?php foreach ($popular_posts as $post): ?>
                            <div class="forum-popular-item">
                                <a href="post.php?id=<?php echo $post['id']; ?>" class="forum-popular-title">
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </a>
                                <div class="forum-popular-meta">
                                    <span><?php echo $post['upvotes_count']; ?> <?php _e('forum_upvotes', 'upvotes'); ?></span>
                                    <span> • </span>
                                    <?php if (!empty($post['user_id'])): ?>
                                        <a href="profile.php?id=<?php echo (int)$post['user_id']; ?>" class="forum-popular-author">
                                            u/<?php echo htmlspecialchars($post['author_username'] ?? ''); ?>
                                        </a>
                                    <?php else: ?>
                                        <span>u/<?php echo htmlspecialchars($post['author_username'] ?? 'unknown'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Footer in Sidebar -->
            <div class="forum-sidebar-card forum-footer-sidebar">
                <div class="forum-footer-links">
                    <a href="index.php" class="forum-footer-link"><?php _e('forum_home', 'Home'); ?></a>
                    <a href="index.php?filter=popular" class="forum-footer-link"><?php _e('forum_popular', 'Popular'); ?></a>
                    <a href="index.php?filter=following" class="forum-footer-link"><?php _e('forum_following', 'Following'); ?></a>
                    <a href="#" class="forum-footer-link" onclick="showRules(); return false;"><?php _e('forum_rules', 'Rules'); ?></a>
                    <a href="#" class="forum-footer-link" onclick="showPrivacy(); return false;"><?php _e('forum_privacy_policy', 'Privacy Policy'); ?></a>
                    <a href="../student/dashboard.php" class="forum-footer-link"><?php _e('forum_dashboard', 'Dashboard'); ?></a>
                </div>
                <p class="forum-footer-copyright">&copy; <?php echo date('Y'); ?> <a href="https://weult.com">weult.com</a>. <?php _e('forum_all_rights_reserved', 'All rights reserved.'); ?></p>
            </div>
        </div>
    </aside>
<?php } ?>

