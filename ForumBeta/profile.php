<?php
require_once '../config/config.php';
require_once __DIR__ . '/includes/forum_functions.php';

// Allow viewing profiles without login (for viewing other users)
// But require login to view own profile
$user_id = $_SESSION['user_id'] ?? null;
$view_user_id = isset($_GET['id']) ? (int)$_GET['id'] : ($user_id ?? null);

// If no user ID specified and not logged in, redirect
if (!$view_user_id) {
    header('Location: index.php');
    exit();
}

// Get user info
global $db;
try {
    $user = $db->fetchOne("SELECT id, username, full_name, email, role, created_at FROM users WHERE id = ? AND is_active = 1", [$view_user_id]);
    if (!$user) {
        header('Location: index.php');
        exit();
    }
    
    // Get user statistics
    $posts_count = $db->fetchOne("SELECT COUNT(*) as count FROM forum_posts WHERE user_id = ?", [$view_user_id])['count'] ?? 0;
    $followers_count = $db->fetchOne("SELECT COUNT(*) as count FROM forum_follows WHERE following_id = ?", [$view_user_id])['count'] ?? 0;
    $following_count = $db->fetchOne("SELECT COUNT(*) as count FROM forum_follows WHERE follower_id = ?", [$view_user_id])['count'] ?? 0;
    
    // Calculate Karma (total upvotes received on all posts)
    $karma_result = $db->fetchOne("SELECT COALESCE(SUM(upvotes_count), 0) as karma FROM forum_posts WHERE user_id = ?", [$view_user_id]);
    $karma = $karma_result['karma'] ?? 0;
    
    // Check if current user is following this user (only if logged in)
    $is_following = false;
    if ($user_id && $user_id != $view_user_id) {
        $follow = $db->fetchOne("SELECT COUNT(*) as count FROM forum_follows WHERE follower_id = ? AND following_id = ?", [$user_id, $view_user_id]);
        $is_following = ($follow['count'] ?? 0) > 0;
    }
    
    // Get user's posts
    $posts = [];
    $total_posts = 0;
    $total_pages = 0;
    
    $filter = $_GET['filter'] ?? 'all'; // all, approved, pending, rejected
    $page = (int)($_GET['page'] ?? 1);
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $where_clauses = ["fp.user_id = ?"];
    $params = [$view_user_id];
    
    if ($filter === 'approved') {
        $where_clauses[] = "fp.status = ?";
        $params[] = 'approved';
    } elseif ($filter === 'pending') {
        $where_clauses[] = "fp.status = ?";
        $params[] = 'pending';
    } elseif ($filter === 'rejected') {
        $where_clauses[] = "fp.status = ?";
        $params[] = 'rejected';
    }
    
    $where_sql = implode(' AND ', $where_clauses);
    
    // Build the user_upvoted subquery - embed user_id directly to avoid parameter binding issues
    $user_upvoted_select = "";
    if ($user_id) {
        $user_id_safe = (int)$user_id; // Sanitize for direct embedding
        $user_upvoted_select = ", (SELECT COUNT(*) FROM forum_post_upvotes WHERE post_id = fp.id AND user_id = $user_id_safe) as user_upvoted";
    }
    
    $sql = "SELECT fp.*, 
                   u.username as author_username,
                   u.full_name as author_name,
                   u.role as author_role,
                   s.name as material_name,
                   ch.name as chapter_name,
                   l.name as level_name,
                   l.id as level_id,
                   (SELECT COUNT(*) FROM forum_post_upvotes WHERE post_id = fp.id) as upvote_count,
                   (SELECT COUNT(*) FROM forum_replies WHERE post_id = fp.id) as replies_count" .
                   $user_upvoted_select . "
            FROM forum_posts fp
            JOIN users u ON fp.user_id = u.id
            LEFT JOIN subjects s ON fp.material_id = s.id
            LEFT JOIN chapters ch ON fp.chapter_id = ch.id
            LEFT JOIN levels l ON s.level_id = l.id
            WHERE $where_sql
            ORDER BY fp.created_at DESC
            LIMIT ? OFFSET ?";
    
    // Build params array correctly (no user_id param needed since it's embedded)
    $query_params = [$view_user_id];
    
    // Add status filter if not 'all'
    if ($filter !== 'all') {
        $query_params[] = $filter;
    }
    
    // Add limit and offset
    $query_params[] = $limit;
    $query_params[] = $offset;
    
    try {
        $posts = $db->fetchAll($sql, $query_params);
        if ($posts === false) {
            $posts = [];
        }
    } catch (Exception $e) {
        error_log("Profile posts query error: " . $e->getMessage());
        $posts = [];
    } catch (Error $e) {
        error_log("Profile posts query fatal error: " . $e->getMessage());
        $posts = [];
    }
    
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
    
    // Get total count for pagination
    $count_params = [$view_user_id];
    if ($filter !== 'all') {
        $count_params[] = $filter;
    }
    $total_posts_sql = "SELECT COUNT(*) as count FROM forum_posts fp WHERE $where_sql";
    try {
        $total_posts_result = $db->fetchOne($total_posts_sql, $count_params);
        $total_posts = $total_posts_result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Profile count query error: " . $e->getMessage());
        $total_posts = 0;
    }
    $total_pages = ceil($total_posts / $limit);
    
    // Track forum visitor
    trackForumVisitor($user_id, 'profile.php?id=' . $view_user_id);
    
} catch (Exception $e) {
    error_log("Profile page error: " . $e->getMessage());
    header('Location: index.php');
    exit();
}

$page_title = ($user_id && $user_id == $view_user_id) ? __('forum_my_profile', 'My Profile') : __('forum_profile_title', 'Profile') . ' - ' . htmlspecialchars($user['username']);
$current_filter = 'profile';
include __DIR__ . '/includes/forum-header.php';
?>

<div class="forum-container">
    <?php include __DIR__ . '/includes/forum-sidebar.php'; ?>
    
    <main class="forum-main">
        <!-- Enhanced Profile Header -->
        <div class="forum-profile-header-enhanced">
            <div class="forum-profile-header-top">
                <div class="forum-profile-avatar-large">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <div class="forum-profile-info-main">
                    <div class="forum-profile-name-section">
                        <h1 class="forum-profile-name"><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></h1>
                        <p class="forum-profile-username">u/<?php echo htmlspecialchars($user['username']); ?></p>
                        <?php if (!empty($user['role']) && in_array($user['role'], ['admin', 'manager'], true)): ?>
                            <span class="forum-role-badge forum-role-badge-profile"><?php echo ucfirst($user['role']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="forum-profile-meta">
                        <span class="forum-profile-joined">
                            <i class="fas fa-calendar"></i>
                            <?php _e('forum_joined', 'Joined'); ?> <?php echo date('F Y', strtotime($user['created_at'])); ?>
                        </span>
                        <?php if ($user_id && $user_id == $view_user_id): ?>
                            <span class="forum-profile-email">
                                <i class="fas fa-envelope"></i>
                                <?php echo htmlspecialchars($user['email']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($user_id && $user_id != $view_user_id): ?>
                    <div class="forum-profile-actions">
                        <button class="forum-btn <?php echo $is_following ? 'forum-btn-secondary' : 'forum-btn-primary'; ?>" 
                                onclick="toggleFollow(<?php echo $view_user_id; ?>, this)">
                            <i class="fas fa-user-<?php echo $is_following ? 'minus' : 'plus'; ?>"></i>
                            <?php echo $is_following ? _e('forum_unfollow', 'Unfollow') : _e('forum_follow', 'Follow'); ?>
                        </button>
                    </div>
                <?php elseif (!$user_id): ?>
                    <div class="forum-profile-actions">
                        <a href="../login.php" class="forum-btn forum-btn-primary">
                            <i class="fas fa-sign-in-alt"></i>
                            <?php _e('forum_log_in_to_follow', 'Log In to Follow'); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Enhanced Stats Section -->
        <div class="forum-profile-stats-enhanced">
            <div class="forum-profile-stat-card">
                <div class="forum-profile-stat-icon">
                    <i class="fas fa-fire"></i>
                </div>
                <div class="forum-profile-stat-content">
                    <div class="forum-profile-stat-value"><?php echo number_format($karma); ?></div>
                    <div class="forum-profile-stat-label"><?php _e('forum_karma', 'Karma'); ?></div>
                </div>
            </div>
            <div class="forum-profile-stat-card">
                <div class="forum-profile-stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="forum-profile-stat-content">
                    <div class="forum-profile-stat-value"><?php echo number_format($posts_count); ?></div>
                    <div class="forum-profile-stat-label"><?php _e('forum_posts', 'Posts'); ?></div>
                </div>
            </div>
            <a href="profile.php?id=<?php echo $view_user_id; ?>&tab=followers" class="forum-profile-stat-card forum-profile-stat-link">
                <div class="forum-profile-stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="forum-profile-stat-content">
                    <div class="forum-profile-stat-value"><?php echo number_format($followers_count); ?></div>
                    <div class="forum-profile-stat-label"><?php _e('forum_followers', 'Followers'); ?></div>
                </div>
            </a>
            <a href="profile.php?id=<?php echo $view_user_id; ?>&tab=following" class="forum-profile-stat-card forum-profile-stat-link">
                <div class="forum-profile-stat-icon">
                    <i class="fas fa-user-friends"></i>
                </div>
                <div class="forum-profile-stat-content">
                    <div class="forum-profile-stat-value"><?php echo number_format($following_count); ?></div>
                    <div class="forum-profile-stat-label"><?php _e('forum_following', 'Following'); ?></div>
                </div>
            </a>
        </div>
        
        <!-- Posts Content -->
        <div class="forum-profile-posts">
                <?php if (empty($posts)): ?>
                    <div class="forum-empty">
                        <div class="forum-empty-icon">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <div class="forum-empty-title"><?php _e('forum_no_posts_found', 'No posts found'); ?></div>
                        <p><?php _e('forum_no_posts_found_text', 'This user hasn\'t posted anything yet.'); ?></p>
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
                                            <?php echo (!$user_id || !canInteractWithForum($user_id)) ? 'disabled' : ''; ?>>
                                        <i class="fas fa-arrow-up"></i>
                                    </button>
                                    <div class="forum-vote-count"><?php echo $post['upvote_count'] ?? 0; ?></div>
                                </div>
                                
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
                                                <?php if (!empty($post['author_role']) && in_array($post['author_role'], ['admin', 'manager'], true)): ?>
                                                    <span class="forum-role-badge"><?php echo ucfirst($post['author_role']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php if ($post['status'] !== 'approved'): ?>
                                            <span class="forum-post-status-badge status-<?php echo $post['status']; ?>">
                                                <?php echo __('forum_status_' . $post['status'], ucfirst($post['status'])); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php 
                                    $material_id_for_link = isset($post['material_id']) ? (int)$post['material_id'] : 0;
                                    $chapter_id_for_link = isset($post['chapter_id']) ? (int)$post['chapter_id'] : 0;
                                    $level_id_for_link = isset($post['level_id']) ? (int)$post['level_id'] : 0;
                                    if ($post['material_name'] || $post['chapter_name'] || $post['level_name']): ?>
                                        <div class="forum-post-tags">
                                            <span class="forum-tag-text"># 
                                                <?php
                                                $tag_parts = [];
                                                
                                                if ($post['level_name']):
                                                    if ($level_id_for_link > 0):
                                                        $tag_parts[] = '<a class="forum-tag-link" href="index.php?level=' . $level_id_for_link . '"><u>' . htmlspecialchars($post['level_name']) . '</u></a>';
                                                    else:
                                                        $tag_parts[] = '<u>' . htmlspecialchars($post['level_name']) . '</u>';
                                                    endif;
                                                endif;
                                                
                                                if ($post['material_name']):
                                                    if ($material_id_for_link > 0):
                                                        $tag_parts[] = '<a class="forum-tag-link" href="index.php?material=' . $material_id_for_link . '"><u>' . htmlspecialchars($post['material_name']) . '</u></a>';
                                                    else:
                                                        $tag_parts[] = '<u>' . htmlspecialchars($post['material_name']) . '</u>';
                                                    endif;
                                                endif;
                                                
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
                                    </h2>
                                    
                                    <?php if ($post['content']): ?>
                                        <div class="forum-post-body">
                                            <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                                        </div>
                                    <?php endif; ?>
                                    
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
                                        <div class="forum-post-footer-actions">
                                            <?php if ($post['pdf']): ?>
                                                <a href="<?php echo htmlspecialchars($post['pdf']['file_path']); ?>" 
                                                   target="_blank" 
                                                   class="forum-post-action">
                                                    <i class="fas fa-file-pdf"></i>
                                                    <?php _e('forum_view_pdf', 'View PDF'); ?>
                                                </a>
                                            <?php endif; ?>
                                            <a href="post.php?id=<?php echo $post['id']; ?>" class="forum-post-action">
                                                <i class="fas fa-comment"></i>
                                                <?php echo $post['replies_count'] ?? 0; ?> <?php _e('forum_comments', 'comments'); ?>
                                            </a>
                                            <?php if ($user_id && $post['user_id'] == $user_id): ?>
                                                <button class="forum-post-action forum-post-delete-btn" 
                                                        onclick="deletePost(<?php echo $post['id']; ?>, this)"
                                                        title="<?php _e('forum_delete_post', 'Delete post'); ?>">
                                                    <i class="fas fa-trash"></i>
                                                    <?php _e('forum_delete', 'Delete'); ?>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if ($total_pages > 1): ?>
                        <div class="forum-profile-pagination">
                            <?php if ($page > 1): ?>
                                <a href="profile.php?page=<?php echo $page - 1; ?>&filter=<?php echo $_GET['filter'] ?? 'all'; ?><?php echo $view_user_id != $user_id ? '&id=' . $view_user_id : ''; ?>" 
                                   class="forum-btn forum-btn-secondary"><?php _e('forum_previous', 'Previous'); ?></a>
                            <?php endif; ?>
                            
                            <span class="forum-profile-page-info">
                                <?php _e('forum_page', 'Page'); ?> <?php echo $page; ?> <?php _e('forum_of', 'of'); ?> <?php echo $total_pages; ?>
                            </span>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="profile.php?page=<?php echo $page + 1; ?>&filter=<?php echo $_GET['filter'] ?? 'all'; ?><?php echo $view_user_id != $user_id ? '&id=' . $view_user_id : ''; ?>" 
                                   class="forum-btn forum-btn-secondary"><?php _e('forum_next', 'Next'); ?></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
    </main>
    
    <?php include __DIR__ . '/includes/forum-rightbar.php'; ?>
</div>

<style>
/* Enhanced Profile Styles */
.forum-profile-header-enhanced {
    background-color: var(--reddit-card);
    border: 1px solid var(--reddit-border);
    border-radius: 8px;
    margin-bottom: 16px;
    padding: 24px;
}

.forum-profile-header-top {
    display: flex;
    align-items: flex-start;
    gap: 20px;
}

.forum-profile-avatar-large {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: var(--reddit-button);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
    font-weight: 700;
    color: white;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.forum-profile-info-main {
    flex: 1;
}

.forum-profile-name-section {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 8px;
}

.forum-profile-name {
    font-size: 28px;
    font-weight: 700;
    color: var(--reddit-text);
    margin: 0;
}

.forum-profile-username {
    font-size: 16px;
    color: var(--reddit-text-muted);
    margin: 0;
}

.forum-profile-meta {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-top: 8px;
}

.forum-profile-meta span {
    font-size: 14px;
    color: var(--reddit-text-muted);
    display: flex;
    align-items: center;
    gap: 6px;
}

.forum-profile-meta i {
    font-size: 12px;
    width: 16px;
}

.forum-profile-stats-enhanced {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}

.forum-profile-stat-card {
    background-color: var(--reddit-card);
    border: 1px solid var(--reddit-border);
    border-radius: 8px;
    padding: 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: all 0.2s ease;
    text-decoration: none;
    color: inherit;
}

.forum-profile-stat-card:hover {
    background-color: var(--reddit-hover);
    border-color: var(--reddit-border-hover);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.forum-profile-stat-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: var(--reddit-button);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 18px;
    flex-shrink: 0;
}

.forum-profile-stat-content {
    flex: 1;
    min-width: 0;
}

.forum-profile-stat-value {
    font-size: 20px;
    font-weight: 700;
    color: var(--reddit-text);
    line-height: 1.2;
}

.forum-profile-stat-label {
    font-size: 12px;
    color: var(--reddit-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-top: 2px;
}

.forum-profile-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.forum-profile-user-card {
    background-color: var(--reddit-card);
    border: 1px solid var(--reddit-border);
    border-radius: 8px;
    padding: 16px;
    display: flex;
    align-items: center;
    gap: 16px;
    transition: all 0.2s ease;
}

.forum-profile-user-card:hover {
    background-color: var(--reddit-hover);
    border-color: var(--reddit-border-hover);
}

.forum-profile-user-avatar {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background: var(--reddit-button);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    font-weight: 700;
    color: white;
    flex-shrink: 0;
    text-decoration: none;
}

.forum-profile-user-info {
    flex: 1;
    min-width: 0;
}

.forum-profile-user-name {
    font-size: 16px;
    font-weight: 600;
    color: var(--reddit-text);
    text-decoration: none;
    display: block;
    margin-bottom: 4px;
}

.forum-profile-user-name:hover {
    color: var(--reddit-link);
}

.forum-profile-user-username {
    font-size: 14px;
    color: var(--reddit-text-muted);
    margin: 0 0 6px 0;
}

.forum-profile-user-stats {
    font-size: 12px;
    color: var(--reddit-text-muted);
    display: flex;
    align-items: center;
    gap: 6px;
}

.forum-role-badge-profile {
    padding: 4px 10px;
    background: var(--reddit-hover);
    border: 1px solid var(--reddit-border);
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    color: var(--reddit-button);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

@media (max-width: 768px) {
    .forum-profile-header-top {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .forum-profile-info-main {
        width: 100%;
        text-align: center;
    }
    
    .forum-profile-name-section {
        justify-content: center;
    }
    
    .forum-profile-stats-enhanced {
        grid-template-columns: repeat(2, 1fr);
    }
    
}
</style>

<script src="assets/js/forum.js"></script>
<script>
    // Initialize carousels for post images
    document.addEventListener('DOMContentLoaded', function() {
        // Carousel functionality (from index.php)
        const carouselStates = {};
        
        function initCarousel(postId) {
            const carousel = document.getElementById('postImageCarousel-' + postId);
            if (!carousel) return;
            
            if (!carouselStates[postId]) {
                carouselStates[postId] = {
                    currentIndex: 0,
                    totalSlides: carousel.querySelectorAll('.forum-image-carousel-slide').length
                };
            }
            
            updateCarouselUI(postId);
        }
        
        function updateCarouselUI(postId) {
            const carousel = document.getElementById('postImageCarousel-' + postId);
            if (!carousel) return;
            
            const state = carouselStates[postId];
            const track = carousel.querySelector('.forum-image-carousel-track');
            const prevBtn = carousel.querySelector('.forum-image-carousel-nav.prev');
            const nextBtn = carousel.querySelector('.forum-image-carousel-nav.next');
            const dots = carousel.querySelectorAll('.forum-image-carousel-dot');
            
            if (track) {
                track.style.transform = `translateX(-${state.currentIndex * 100}%)`;
            }
            
            if (prevBtn) prevBtn.disabled = state.currentIndex === 0;
            if (nextBtn) nextBtn.disabled = state.currentIndex === state.totalSlides - 1;
            
            dots.forEach((dot, index) => {
                dot.classList.toggle('active', index === state.currentIndex);
            });
        }
        
        window.carouselPrev = function(postId) {
            if (carouselStates[postId] && carouselStates[postId].currentIndex > 0) {
                carouselStates[postId].currentIndex--;
                updateCarouselUI(postId);
            }
        };
        
        window.carouselNext = function(postId) {
            if (carouselStates[postId] && carouselStates[postId].currentIndex < carouselStates[postId].totalSlides - 1) {
                carouselStates[postId].currentIndex++;
                updateCarouselUI(postId);
            }
        };
        
        window.carouselGoTo = function(postId, index, event) {
            if (event) event.stopPropagation();
            if (carouselStates[postId]) {
                carouselStates[postId].currentIndex = index;
                updateCarouselUI(postId);
            }
        };
        
        // Initialize all carousels
        document.querySelectorAll('.forum-image-carousel').forEach(carousel => {
            const postId = carousel.id.replace('postImageCarousel-', '');
            if (postId) {
                initCarousel(parseInt(postId));
            }
        });
    });
    
    function deletePost(postId, buttonElement) {
        if (!confirm('<?php echo addslashes(__('forum_delete_post_confirm', 'Are you sure you want to delete this post? This action cannot be undone and will delete all replies and associated data.')); ?>')) {
            return;
        }
        
        if (buttonElement) {
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo addslashes(__('forum_deleting', 'Deleting...')); ?>';
        }
        
        const formData = new FormData();
        formData.append('post_id', postId);
        
        fetch('api/delete-post.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const postElement = document.querySelector(`.forum-post[data-post-id="${postId}"]`);
                if (postElement) {
                    postElement.style.transition = 'opacity 0.3s, height 0.3s';
                    postElement.style.opacity = '0';
                    postElement.style.height = postElement.offsetHeight + 'px';
                    
                    setTimeout(() => {
                        postElement.style.height = '0';
                        postElement.style.overflow = 'hidden';
                        setTimeout(() => {
                            const separator = postElement.previousElementSibling;
                            if (separator && separator.classList.contains('forum-post-separator')) {
                                separator.remove();
                            }
                            postElement.remove();
                            
                            const postsCountElement = document.querySelector('.forum-profile-stat-value');
                            if (postsCountElement && postsCountElement.textContent.includes('Posts')) {
                                const parent = postsCountElement.closest('.forum-profile-stat-card');
                                const valueEl = parent.querySelector('.forum-profile-stat-value');
                                if (valueEl) {
                                    const currentCount = parseInt(valueEl.textContent.replace(/,/g, '')) || 0;
                                    valueEl.textContent = number_format(Math.max(0, currentCount - 1));
                                }
                            }
                            
                            const postsContainer = document.querySelector('.forum-profile-posts');
                            if (postsContainer) {
                                    const remainingPosts = postsContainer.querySelectorAll('.forum-post');
                                    if (remainingPosts.length === 0) {
                                        postsContainer.innerHTML = `
                                            <div class="forum-empty">
                                                <div class="forum-empty-icon">
                                                    <i class="fas fa-file-alt"></i>
                                                </div>
                                                <div class="forum-empty-title"><?php echo addslashes(__('forum_no_posts_yet', 'No posts yet')); ?></div>
                                                <p style="color: var(--reddit-text-muted);"><?php echo addslashes(__('forum_no_posts_created', 'This user hasn\'t created any posts.')); ?></p>
                                            </div>
                                        `;
                                    }
                            }
                            
                            setTimeout(() => location.reload(), 500);
                        }, 300);
                    }, 300);
                } else {
                    location.reload();
                }
            } else {
                alert('<?php echo addslashes(__('forum_failed_delete_post', 'Failed to delete post:')); ?> ' + (data.message || '<?php echo addslashes(__('forum_unknown_error', 'Unknown error')); ?>'));
                if (buttonElement) {
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = '<i class="fas fa-trash"></i> <?php echo addslashes(__('forum_delete', 'Delete')); ?>';
                }
            }
        })
        .catch(error => {
            console.error('Error deleting post:', error);
            alert('<?php echo addslashes(__('forum_error_deleting_post', 'An error occurred while deleting the post. Please try again.')); ?>');
            if (buttonElement) {
                buttonElement.disabled = false;
                buttonElement.innerHTML = '<i class="fas fa-trash"></i> <?php echo addslashes(__('forum_delete', 'Delete')); ?>';
            }
        });
    }
    
    function number_format(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }
</script>

<?php include __DIR__ . '/includes/forum-footer.php'; ?>
