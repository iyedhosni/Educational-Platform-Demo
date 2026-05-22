<?php
// Start output buffering to prevent headers already sent errors
ob_start();

require_once '../config/config.php';
require_once __DIR__ . '/includes/forum_functions.php';

$post_id = (int)($_GET['id'] ?? 0);
if (!$post_id) {
    ob_clean();
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'] ?? null;
$page_title = 'Post';

// Get post
$post = getForumPost($post_id, $user_id);
if (!$post || $post['status'] !== 'approved') {
    ob_clean();
    header('Location: index.php?error=post_not_found');
    exit();
}

// Track forum visitor
trackForumVisitor($user_id, 'post.php?id=' . $post_id);

// Get post media (images and PDFs) - do this early for SEO
$post_media = getPostMedia($post_id);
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
// Re-index images array
$post_images = array_values($post_images);

// Prepare SEO meta tags
$seo_title = htmlspecialchars($post['title'] ?? 'Post', ENT_QUOTES, 'UTF-8');
$seo_description = '';
if (!empty($post['content'])) {
    // Create description from content (strip HTML, limit to 160 chars)
    $content_text = strip_tags($post['content']);
    $content_text = preg_replace('/\s+/', ' ', $content_text); // Normalize whitespace
    $seo_description = mb_substr(trim($content_text), 0, 160);
    if (mb_strlen($content_text) > 160) {
        $seo_description .= '...';
    }
} else {
    $seo_description = 'View this post on ' . SITE_NAME . ' forum';
}

// Build keywords from post tags (material, chapter, level)
$seo_keywords = [];
if (!empty($post['level_name'])) {
    $seo_keywords[] = $post['level_name'];
}
if (!empty($post['material_name'])) {
    $seo_keywords[] = $post['material_name'];
}
if (!empty($post['chapter_name'])) {
    $seo_keywords[] = $post['chapter_name'];
}
$seo_keywords[] = SITE_NAME . ' Forum';
$seo_keywords[] = 'Discussion';
$seo_keywords = implode(', ', $seo_keywords);

// Build post URL
$site_url = rtrim(get_setting('site_url', SITE_URL), '/');
$post_url = $site_url . '/ForumBeta/post.php?id=' . $post_id;

// Get post image for Open Graph (first image if available)
$seo_image = '';
if (!empty($post_images)) {
    $first_image = reset($post_images);
    $seo_image = $site_url . '/ForumBeta/' . $first_image['file_path'];
} else {
    // Use default logo or site image
    $logo_url = get_logo_url();
    if ($logo_url) {
        $seo_image = $site_url . '/' . $logo_url;
    }
}

// Set page title for header
$page_title = $seo_title;

// Get replies
$replies = getPostReplies($post_id, $user_id);

// Note: Reply count is already synced in getForumPost() function

// Handle reply submission
$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply') {
    if (!canInteractWithForum($user_id)) {
        $error_message = 'You must be logged in to reply.';
    } else {
        $content = trim($_POST['content'] ?? '');
        if (empty($content)) {
            $error_message = 'Reply content is required.';
        } else {
            try {
                global $db;
                
                $image_path = null;
                
                // Handle image upload
                if (isset($_FILES['reply_image']) && $_FILES['reply_image']['error'] === UPLOAD_ERR_OK) {
                    $upload_result = uploadForumImage($_FILES['reply_image'], 'reply');
                    if ($upload_result['success']) {
                        $image_path = $upload_result['path'];
                    } else {
                        // Image upload failed, but allow reply without image
                        $upload_error = $upload_result['message'] ?? 'Image upload failed';
                        error_log("Reply image upload error: " . $upload_error);
                        // Continue without image - don't block reply creation
                    }
                }
                
                // Validate content length
                if (strlen($content) > 10000) {
                    $error_message = 'Reply content is too long. Maximum 10,000 characters.';
                } else {
                    // Validate post exists and get owner info
                    $post_check = $db->fetchOne("SELECT id, status, user_id FROM forum_posts WHERE id = ?", [$post_id]);
                    if (!$post_check) {
                        $error_message = 'Post not found.';
                    } elseif ($post_check['status'] !== 'approved') {
                        $error_message = 'Cannot reply to this post.';
                    } else {
                        $post_owner_id = $post_check['user_id'];
                        $parent_id = isset($_POST['parent_id']) && $_POST['parent_id'] > 0 ? (int)$_POST['parent_id'] : null;
                        
                        // If replying to a reply, validate parent exists and belongs to same post
                        if ($parent_id) {
                            // Get parent reply with depth calculation
                            $parent_reply = $db->fetchOne("SELECT id, post_id, user_id, parent_id FROM forum_replies WHERE id = ?", [$parent_id]);
                            if (!$parent_reply) {
                                $error_message = 'Parent reply not found.';
                            } elseif ($parent_reply['post_id'] != $post_id) {
                                $error_message = 'Invalid parent reply.';
                            } else {
                                // Calculate parent's depth using helper function
                                $parent_depth = getReplyDepth($parent_id);
                                
                                // Maximum depth is 2 (0 = top-level, 1 = one level deep, 2 = two levels deep)
                                if ($parent_depth >= 2) {
                                    $error_message = 'Maximum reply depth reached. You cannot reply to replies that are already 2 levels deep.';
                                } else {
                                    // Notification should go to parent reply owner, not post owner
                                    $post_owner_id = $parent_reply['user_id'];
                                }
                            }
                        }
                        
                        if (empty($error_message)) {
                            // Sanitize content (remove null bytes and trim)
                            $content = trim($content);
                            $content = str_replace("\0", '', $content); // Remove null bytes
                            
                            // Ensure image_path is null if empty string
                            if (empty($image_path)) {
                                $image_path = null;
                            }
                            
                            // Create reply - let upvotes_count use default value
                            try {
                                if ($parent_id) {
                                    $db->query("INSERT INTO forum_replies (post_id, parent_id, user_id, content, image_path) VALUES (?, ?, ?, ?, ?)", 
                                               [$post_id, $parent_id, $user_id, $content, $image_path]);
                                } else {
                                    $db->query("INSERT INTO forum_replies (post_id, user_id, content, image_path) VALUES (?, ?, ?, ?)", 
                                               [$post_id, $user_id, $content, $image_path]);
                                }
                                
                                $reply_id = $db->lastInsertId();
                                
                                if ($reply_id) {
                                    // Update reply count
                                    $db->query("UPDATE forum_posts SET replies_count = replies_count + 1 WHERE id = ?", [$post_id]);
                                    
                                    // Create notification for post/reply owner (if not replying to own post/reply)
                                    if ($post_owner_id != $user_id && function_exists('createNotification')) {
                                        $replier = $db->fetchOne("SELECT username, full_name FROM users WHERE id = ?", [$user_id]);
                                        $replier_name = $replier['full_name'] ?? $replier['username'] ?? 'Someone';
                                        createNotification(
                                            $post_owner_id,
                                            'reply',
                                            $reply_id,
                                            'reply',
                                            $replier_name . ' replied to your ' . ($parent_id ? 'comment' : 'post')
                                        );
                                    }
                                    
                                    ob_clean();
                                    header('Location: post.php?id=' . $post_id . '&message=reply_added' . ($parent_id ? '#reply-' . $parent_id : ''));
                                    exit();
                                } else {
                                    $error_message = 'Failed to create reply. No reply ID returned.';
                                    error_log("Reply creation failed: No ID returned from INSERT");
                                }
                            } catch (PDOException $db_error) {
                                // Re-throw to be caught by outer catch block
                                throw $db_error;
                            }
                        }
                    }
                }
            } catch (PDOException $e) {
                // Get detailed error information
                $error_info = $e->errorInfo ?? [];
                $error_code = $e->getCode();
                $error_msg = $e->getMessage();
                
                error_log("Reply creation PDO error: " . $error_msg);
                error_log("Reply creation error code: " . $error_code);
                error_log("Reply creation error info: " . print_r($error_info, true));
                error_log("Reply creation SQL: INSERT INTO forum_replies (post_id, user_id, content, image_path, upvotes_count) VALUES ($post_id, $user_id, ...)");
                error_log("Reply creation data: post_id=$post_id, user_id=$user_id, content_length=" . strlen($content) . ", image_path=" . ($image_path ?? 'NULL'));
                
                // Check for specific database errors
                if (strpos($error_msg, 'Column') !== false && strpos($error_msg, "doesn't exist") !== false) {
                    $error_message = 'Database table structure error. Please contact administrator.';
                } elseif (strpos($error_msg, 'Foreign key constraint') !== false) {
                    $error_message = 'Invalid post or user. Please refresh the page and try again.';
                } elseif (strpos($error_msg, 'Duplicate entry') !== false) {
                    $error_message = 'This reply already exists. Please refresh the page.';
                } else {
                    $error_message = 'Database error. Please try again. Error: ' . htmlspecialchars(substr($error_msg, 0, 100));
                }
            } catch (Exception $e) {
                $error_message = 'Failed to add reply: ' . htmlspecialchars($e->getMessage());
                error_log("Reply creation error: " . $e->getMessage());
                error_log("Reply creation stack trace: " . $e->getTraceAsString());
            }
        }
    }
}

include __DIR__ . '/includes/forum-header.php';
?>

<div class="forum-container">
    <?php include __DIR__ . '/includes/forum-sidebar.php'; ?>
    
    <main class="forum-main">
        <!-- Post -->
        <div class="forum-post forum-post-detail">
            <div class="forum-post-vote">
                <button class="forum-vote-btn <?php echo ($post['user_upvoted'] ?? 0) > 0 ? 'upvoted' : ''; ?>" 
                        data-upvote-id="<?php echo $post['id']; ?>"
                        data-upvote-type="post"
                        onclick="toggleUpvote(<?php echo $post['id']; ?>, 'post', this)"
                        <?php echo !canInteractWithForum($user_id) ? 'disabled' : ''; ?>>
                    <i class="fas fa-arrow-up"></i>
                </button>
                <div class="forum-vote-count" id="postUpvoteCount"><?php echo $post['upvote_count'] ?? $post['upvotes_count']; ?></div>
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
                    </div>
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
                
                <h1 class="forum-post-title"><?php echo htmlspecialchars($post['title']); ?></h1>
                
                <?php if (!empty($post_images)): ?>
                    <div class="forum-post-media-container">
                        <div class="forum-image-carousel" id="postImageCarousel-<?php echo $post_id; ?>">
                                <div class="forum-image-carousel-wrapper">
                                    <div class="forum-image-carousel-track">
                                        <?php foreach ($post_images as $index => $image): ?>
                                            <div class="forum-image-carousel-slide">
                                                <img src="../ForumBeta/<?php echo htmlspecialchars($image['file_path']); ?>" 
                                                     alt="Post image <?php echo $index + 1; ?>" 
                                                     onclick="openLightbox(this.src)">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if (count($post_images) > 1): ?>
                                        <button class="forum-image-carousel-nav prev" 
                                                onclick="carouselPrev(<?php echo $post_id; ?>)"
                                                aria-label="Previous image">
                                            <i class="fas fa-chevron-left"></i>
                                        </button>
                                        <button class="forum-image-carousel-nav next" 
                                                onclick="carouselNext(<?php echo $post_id; ?>)"
                                                aria-label="Next image">
                                            <i class="fas fa-chevron-right"></i>
                                        </button>
                                        <div class="forum-image-carousel-counter" id="carouselCounter-<?php echo $post_id; ?>">
                                            <?php for ($i = 0; $i < count($post_images); $i++): ?>
                                                <div class="forum-image-carousel-dot <?php echo $i === 0 ? 'active' : ''; ?>" 
                                                     data-index="<?php echo $i; ?>"
                                                     onclick="carouselGoTo(<?php echo $post_id; ?>, <?php echo $i; ?>, event);"></div>
                                            <?php endfor; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($post['content']): ?>
                    <div class="forum-post-body">
                        <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                    </div>
                <?php endif; ?>
                
                <div class="forum-post-footer">
                    <?php if ($post_pdf): ?>
                        <a href="../ForumBeta/<?php echo htmlspecialchars($post_pdf['file_path']); ?>" 
                           target="_blank" 
                           class="forum-post-action">
                            <i class="fas fa-file-pdf"></i>
                            View PDF
                        </a>
                    <?php endif; ?>
                    <span class="forum-post-action">
                        <i class="fas fa-comment"></i>
                        <?php echo $post['replies_count']; ?> comments
                    </span>
                    <?php if ($user_id && $post['user_id'] != $user_id && canInteractWithForum($user_id)): ?>
                        <button class="forum-post-action" onclick="toggleFollow(<?php echo $post['user_id']; ?>, this)">
                            <i class="fas fa-user-plus"></i>
                            <?php echo ($post['is_following'] ?? 0) > 0 ? _e('forum_unfollow', 'Unfollow') : _e('forum_follow', 'Follow'); ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($user_id && $post['user_id'] == $user_id): ?>
                        <button class="forum-post-action forum-post-delete-btn" 
                                onclick="deletePost(<?php echo $post['id']; ?>, this)"
                                title="Delete post">
                            <i class="fas fa-trash"></i>
                            Delete
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Reply Form -->
        <?php if (canInteractWithForum($user_id)): ?>
            <div class="forum-reply-section" style="margin-top: 16px;">
                <?php if ($error_message): ?>
                    <div style="background: rgba(255, 69, 0, 0.1); border: 1px solid #ff4500; color: #ff4500; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data" class="forum-reply-form">
                    <input type="hidden" name="action" value="reply">
                    
                    <div class="forum-reply-input-wrapper">
                        <textarea name="content" 
                                  class="forum-reply-textarea" 
                                  rows="4"
                                  placeholder="Add your reply"
                                  required></textarea>
                        <button type="button" class="forum-reply-image-btn" onclick="document.getElementById('replyImageInput').click()" title="Upload image">
                            <i class="fas fa-image"></i>
                        </button>
                    </div>
                    
                    <input type="file" 
                           name="reply_image" 
                           id="replyImageInput"
                           style="display: none;"
                           accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                           onchange="previewReplyImage(this)">
                    <div id="replyImagePreview" style="margin-top: 12px;"></div>
                    
                    <button type="submit" class="forum-reply-submit-btn" style="display: none;">
                        Comment
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div style="margin-top: 16px; padding: 24px; background: var(--reddit-card); border: 1px solid var(--reddit-border); border-radius: 8px; text-align: center;">
                <p style="color: var(--reddit-text-muted); margin-bottom: 16px; font-size: 14px;">You must be logged in to reply.</p>
                <a href="../login.php" class="forum-btn forum-btn-primary">Log In</a>
            </div>
        <?php endif; ?>
        
        <!-- Comment Controls -->
        <div class="forum-comment-controls" style="margin-top: 12px; margin-bottom: 16px;">
            <div class="forum-comment-controls-left">
                <div class="forum-sort-dropdown">
                    <span class="forum-sort-label">Sort by:</span>
                    <div class="forum-sort-wrapper">
                        <button class="forum-sort-btn" id="sortCommentsBtn" onclick="toggleSortDropdown()">
                            <span class="forum-sort-btn-content">
                                <i class="fas fa-rocket forum-sort-icon"></i>
                                <span class="forum-sort-btn-text">Best</span>
                                <i class="fas fa-chevron-down forum-sort-chevron"></i>
                            </span>
                        </button>
                        <div class="forum-sort-menu" id="sortCommentsMenu" style="display: none;">
                            <button class="forum-sort-option active" data-sort="best" onclick="changeSort('best')">
                                <i class="fas fa-rocket"></i>
                                <span>Best</span>
                            </button>
                            <button class="forum-sort-option" data-sort="top" onclick="changeSort('top')">
                                <i class="fas fa-arrow-up"></i>
                                <span>Top</span>
                            </button>
                            <button class="forum-sort-option" data-sort="new" onclick="changeSort('new')">
                                <i class="fas fa-sync-alt"></i>
                                <span>New</span>
                            </button>
                            <button class="forum-sort-option" data-sort="controversial" onclick="changeSort('controversial')">
                                <i class="fas fa-exchange-alt"></i>
                                <span>Controversial</span>
                            </button>
                            <button class="forum-sort-option" data-sort="old" onclick="changeSort('old')">
                                <i class="fas fa-folder"></i>
                                <span>Old</span>
                            </button>
                            <button class="forum-sort-option" data-sort="qa" onclick="changeSort('qa')">
                                <i class="fas fa-microphone"></i>
                                <span>Q&A</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="forum-comment-controls-right">
                <button class="forum-search-comments-btn" onclick="toggleCommentSearch()">
                    <i class="fas fa-search"></i>
                    Search Comments
                </button>
            </div>
        </div>
        
        <!-- Replies -->
        <div style="margin-top: 16px;">
            <?php if (empty($replies)): ?>
                <div class="forum-empty">
                    <div class="forum-empty-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="forum-empty-title">No comments yet</div>
                    <p style="color: var(--reddit-text-muted);">Be the first to comment!</p>
                </div>
            <?php else: ?>
                <div id="repliesContainer" style="background: var(--reddit-card); border: 1px solid var(--reddit-border); border-radius: 8px; overflow: hidden;">
                    <?php 
                    // Function to count all nested replies recursively
                    function countNestedReplies($reply) {
                        $count = 0;
                        if (isset($reply['children']) && is_array($reply['children'])) {
                            $count = count($reply['children']);
                            foreach ($reply['children'] as $child) {
                                $count += countNestedReplies($child);
                            }
                        }
                        return $count;
                    }
                    
                    function renderReply($reply, $user_id, $depth = 0, $is_last = false) {
                        // Check if reply has children - handle both array and count
                        $has_children = false;
                        $children_count = 0;
                        if (isset($reply['children']) && is_array($reply['children']) && count($reply['children']) > 0) {
                            $has_children = true;
                            $children_count = countNestedReplies($reply);
                        }
                        // Based on desired HTML pattern: 
                        // - Reply-6 (depth 1, not last): NO thread line
                        // - Reply-7 (depth 1, not last): NO thread line  
                        // - Reply-8 (depth 1, last): NO thread line
                        // - Reply-13 (depth 2, not last): YES thread line
                        // - Reply-14 (depth 2, last): YES thread line
                        // Pattern: Only depth 2+ get thread lines. Depth 1 never gets thread lines.
                        $show_thread_line = ($depth >= 2);
                        ?>
                        <?php 
                        $reply_role_label = '';
                        if (!empty($reply['author_role']) && in_array($reply['author_role'], ['admin', 'manager'], true)) {
                            $reply_role_label = 'Manager';
                        }
                        ?>
                        <div class="forum-reply-wrapper" data-reply-id="<?php echo $reply['id']; ?>" data-depth="<?php echo $depth; ?>">
                            <div class="forum-reply" id="reply-<?php echo $reply['id']; ?>">
                                <?php if ($show_thread_line): ?>
                                    <div class="forum-reply-thread-line"></div>
                                <?php endif; ?>
                                
                                <div class="forum-reply-content-wrapper">
                                    <div class="forum-reply-header">
                                        <div class="forum-reply-author-wrapper">
                                            <a href="profile.php?id=<?php echo $reply['user_id']; ?>" class="forum-reply-avatar">
                                                <?php echo strtoupper(substr($reply['author_username'] ?? 'U', 0, 1)); ?>
                                            </a>
                                            <a href="profile.php?id=<?php echo $reply['user_id']; ?>" class="forum-reply-author">
                                                u/<?php echo htmlspecialchars($reply['author_username']); ?>
                                            </a>
                                            <?php if ($reply_role_label): ?>
                                                <span class="forum-role-badge small"><?php echo $reply_role_label; ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="forum-post-time" data-timestamp="<?php echo date('c', strtotime($reply['created_at'])); ?>"><?php echo time_ago($reply['created_at']); ?></span>
                                    </div>
                                    
                                    <div class="forum-reply-content">
                                        <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                                    </div>
                                    
                                    <?php if ($reply['image_path']): ?>
                                        <div style="margin: 8px 0;">
                                            <img src="<?php echo htmlspecialchars($reply['image_path']); ?>" 
                                                 alt="Reply image" 
                                                 class="forum-reply-image"
                                                 onclick="openLightbox(this.src)">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="forum-reply-footer">
                                        <div class="forum-reply-vote">
                                            <button class="forum-vote-btn forum-reply-vote-btn <?php echo ($reply['user_upvoted'] ?? 0) > 0 ? 'upvoted' : ''; ?>" 
                                                    data-upvote-id="<?php echo $reply['id']; ?>"
                                                    data-upvote-type="reply"
                                                    onclick="toggleUpvote(<?php echo $reply['id']; ?>, 'reply', this)"
                                                    <?php echo !canInteractWithForum($user_id) ? 'disabled' : ''; ?>>
                                                <i class="fas fa-arrow-up"></i>
                                            </button>
                                            <span class="forum-reply-vote-count" id="replyUpvoteCount<?php echo $reply['id']; ?>">
                                                <?php echo $reply['upvote_count'] ?? $reply['upvotes_count']; ?>
                                            </span>
                                        </div>
                                        <?php 
                                        // Maximum reply depth is 2 (0 = top-level, 1 = one level, 2 = two levels)
                                        // Hide reply button if already at maximum depth
                                        $can_reply = canInteractWithForum($user_id) && $depth < 2;
                                        if ($can_reply): ?>
                                            <button class="forum-reply-action-btn" onclick="showReplyForm(<?php echo $reply['id']; ?>)">
                                                <i class="fas fa-reply"></i>
                                                Reply
                                            </button>
                                        <?php elseif ($depth >= 2 && canInteractWithForum($user_id)): ?>
                                            <span class="forum-reply-depth-limit" title="Maximum reply depth reached">
                                                <i class="fas fa-info-circle"></i>
                                                Max depth
                                            </span>
                                        <?php endif; ?>
                                        
                                        <!-- 3-dot menu for reply actions (only show for other users' comments) -->
                                        <?php if ($user_id && $reply['user_id'] != $user_id): ?>
                                            <div class="forum-reply-menu-wrapper">
                                                <button class="forum-reply-menu-btn" onclick="toggleReplyMenu(<?php echo $reply['id']; ?>, event)" title="More options">
                                                    <i class="fas fa-ellipsis-h"></i>
                                                </button>
                                                <div class="forum-reply-menu" id="replyMenu<?php echo $reply['id']; ?>" style="display: none;">
                                                    <button class="forum-reply-menu-item" onclick="followReplyUser(<?php echo $reply['user_id']; ?>, <?php echo $reply['id']; ?>, <?php echo $reply['is_following'] ?? 0; ?>)">
                                                        <i class="fas fa-<?php echo ($reply['is_following'] ?? 0) ? 'user-minus' : 'user-plus'; ?>"></i>
                                                        <?php echo ($reply['is_following'] ?? 0) ? _e('forum_unfollow', 'Unfollow') : _e('forum_follow', 'Follow'); ?>
                                                    </button>
                                                    <button class="forum-reply-menu-item" onclick="reportReply(<?php echo $reply['id']; ?>)">
                                                        <i class="fas fa-flag"></i>
                                                        <?php _e('forum_report', 'Report'); ?>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($user_id && $reply['user_id'] == $user_id): ?>
                                            <button class="forum-reply-action-btn forum-reply-delete-btn" 
                                                    onclick="deleteReply(<?php echo $reply['id']; ?>, this)"
                                                    title="Delete reply">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Nested Reply Form (hidden by default) -->
                                    <?php 
                                    // Only show reply form if depth is less than 2
                                    $can_reply = canInteractWithForum($user_id) && $depth < 2;
                                    if ($can_reply): ?>
                                        <div class="forum-nested-reply-form" id="replyForm-<?php echo $reply['id']; ?>" style="display: none;">
                                            <form method="POST" enctype="multipart/form-data" class="forum-reply-form">
                                                <input type="hidden" name="action" value="reply">
                                                <input type="hidden" name="parent_id" value="<?php echo $reply['id']; ?>">
                                                
                                                <div class="forum-reply-input-wrapper">
                                                    <textarea name="content" 
                                                              class="forum-reply-textarea" 
                                                              rows="3"
                                                              placeholder="Add your reply"
                                                              required></textarea>
                                                    <button type="button" class="forum-reply-image-btn" onclick="document.getElementById('replyImageInput-<?php echo $reply['id']; ?>').click()" title="Upload image">
                                                        <i class="fas fa-image"></i>
                                                    </button>
                                                </div>
                                                
                                                <input type="file" 
                                                       name="reply_image" 
                                                       id="replyImageInput-<?php echo $reply['id']; ?>"
                                                       style="display: none;"
                                                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                                                       onchange="previewReplyImage(this, 'replyImagePreview-<?php echo $reply['id']; ?>')">
                                                <div id="replyImagePreview-<?php echo $reply['id']; ?>" style="margin-top: 12px;"></div>
                                                
                                                <div style="display: flex; gap: 8px; margin-top: 8px;">
                                                    <button type="submit" class="forum-reply-submit-btn">
                                                        Comment
                                                    </button>
                                                    <button type="button" class="forum-reply-cancel-btn" onclick="hideReplyForm(<?php echo $reply['id']; ?>)">
                                                        Cancel
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($has_children): ?>
                                <!-- Show replies button -->
                                <div class="forum-reply-show-more">
                                    <button class="forum-reply-show-btn" onclick="toggleReplyChildren(<?php echo $reply['id']; ?>, event)" data-reply-id="<?php echo $reply['id']; ?>" data-original-text="<?php echo htmlspecialchars($children_count . ' ' . ($children_count === 1 ? 'reply' : 'replies')); ?>">
                                        <i class="fas fa-chevron-down" id="replyToggleIcon<?php echo $reply['id']; ?>"></i>
                                        <span id="replyToggleText<?php echo $reply['id']; ?>">
                                            <?php 
                                            echo $children_count . ' ' . ($children_count === 1 ? 'reply' : 'replies');
                                            ?>
                                        </span>
                                    </button>
                                </div>
                                
                                <!-- Nested replies (hidden by default) -->
                                <div class="forum-reply-children" id="replyChildren<?php echo $reply['id']; ?>" style="display: none;">
                                    <?php 
                                    $direct_children_count = count($reply['children']);
                                    $child_index = 0;
                                    foreach ($reply['children'] as $child): 
                                        $child_index++;
                                        $is_last_child = ($child_index === $direct_children_count);
                                        renderReply($child, $user_id, $depth + 1, $is_last_child);
                                    endforeach; 
                                    ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php 
                    }
                    
                    // Replies are already in tree structure from getPostReplies
                    // Top-level replies are in the array, each with their children nested
                    if (!empty($replies)) {
                        // Debug: Check if we have nested replies
                        // Uncomment for debugging: var_dump(array_map(function($r) { return ['id' => $r['id'], 'parent_id' => $r['parent_id'] ?? null, 'children_count' => count($r['children'] ?? [])]; }, $replies));
                        foreach ($replies as $reply): 
                            renderReply($reply, $user_id, 0);
                        endforeach;
                    } 
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include __DIR__ . '/includes/forum-rightbar.php'; ?>
</div>

<script src="assets/js/forum.js"></script>
<script>
    function previewReplyImage(input, previewId) {
        const preview = document.getElementById(previewId || 'replyImagePreview');
        if (!preview) return;
        
        preview.innerHTML = '';
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'forum-image-preview';
                preview.appendChild(img);
            };
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    function showReplyForm(replyId) {
        // Check if this reply is at maximum depth (depth 2)
        const replyWrapper = document.querySelector(`.forum-reply-wrapper[data-reply-id="${replyId}"]`);
        if (replyWrapper) {
            const depth = parseInt(replyWrapper.getAttribute('data-depth') || '0');
            if (depth >= 2) {
                alert('Maximum reply depth reached. You cannot reply to replies that are already 2 levels deep.');
                return;
            }
        }
        
        const form = document.getElementById('replyForm-' + replyId);
        if (form) {
            form.style.display = 'block';
            const textarea = form.querySelector('.forum-reply-textarea');
            if (textarea) {
                textarea.focus();
            }
        }
    }
    
    function hideReplyForm(replyId) {
        const form = document.getElementById('replyForm-' + replyId);
        if (form) {
            form.style.display = 'none';
            const textarea = form.querySelector('.forum-reply-textarea');
            if (textarea) {
                textarea.value = '';
            }
            const preview = document.getElementById('replyImagePreview-' + replyId);
            if (preview) {
                preview.innerHTML = '';
            }
        }
    }
    
    // Toggle reply children (show/hide nested replies)
    function toggleReplyChildren(replyId, event) {
        if (event) {
            event.stopPropagation();
        }
        
        const childrenContainer = document.getElementById('replyChildren' + replyId);
        const toggleBtn = document.querySelector(`.forum-reply-show-btn[data-reply-id="${replyId}"]`);
        const toggleIcon = document.getElementById('replyToggleIcon' + replyId);
        const toggleText = document.getElementById('replyToggleText' + replyId);
        
        if (!childrenContainer || !toggleBtn) return;
        
        const isHidden = childrenContainer.style.display === 'none' || !childrenContainer.style.display;
        
        if (isHidden) {
            // Show children
            childrenContainer.style.display = 'block';
            toggleBtn.classList.add('expanded');
            if (toggleIcon) {
                toggleIcon.style.transform = 'rotate(180deg)';
            }
            // Get original text from data attribute
            const originalText = toggleBtn.getAttribute('data-original-text') || toggleText.textContent;
            if (!toggleBtn.hasAttribute('data-stored-text')) {
                toggleBtn.setAttribute('data-stored-text', originalText);
            }
            if (toggleText) {
                toggleText.textContent = 'Hide replies';
            }
        } else {
            // Hide children
            childrenContainer.style.display = 'none';
            toggleBtn.classList.remove('expanded');
            if (toggleIcon) {
                toggleIcon.style.transform = 'rotate(0deg)';
            }
            // Restore original text
            const storedText = toggleBtn.getAttribute('data-stored-text') || toggleBtn.getAttribute('data-original-text');
            if (toggleText && storedText) {
                toggleText.textContent = storedText;
            }
        }
    }
    
    // Toggle reply menu
    function toggleReplyMenu(replyId, event) {
        event.stopPropagation();
        const menu = document.getElementById('replyMenu' + replyId);
        if (!menu) return;
        
        // Close all other menus
        document.querySelectorAll('.forum-reply-menu').forEach(m => {
            if (m.id !== 'replyMenu' + replyId) {
                m.style.display = 'none';
            }
        });
        
        // Toggle current menu
        if (menu.style.display === 'none' || !menu.style.display) {
            menu.style.display = 'block';
        } else {
            menu.style.display = 'none';
        }
    }
    
    // Close menus when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.forum-reply-menu-wrapper')) {
            document.querySelectorAll('.forum-reply-menu').forEach(menu => {
                menu.style.display = 'none';
            });
        }
    });
    
    // Follow user from reply menu
    function followReplyUser(userId, replyId, isFollowing) {
        const menu = document.getElementById('replyMenu' + replyId);
        if (!menu) return;
        
        fetch('api/follow.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'user_id=' + userId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the button text and icon
                const menuItems = menu.querySelectorAll('.forum-reply-menu-item');
                menuItems.forEach(menuItem => {
                    const onclickAttr = menuItem.getAttribute('onclick') || '';
                    if (onclickAttr.includes('followReplyUser')) {
                        const newIsFollowing = data.action === 'followed';
                        const translations = window.forumTranslations || { follow: 'Follow', unfollow: 'Unfollow' };
                        menuItem.innerHTML = '<i class="fas fa-' + (newIsFollowing ? 'user-minus' : 'user-plus') + '"></i> ' + (newIsFollowing ? translations.unfollow : translations.follow);
                        menuItem.setAttribute('onclick', 'followReplyUser(' + userId + ', ' + replyId + ', ' + (newIsFollowing ? 1 : 0) + ')');
                    }
                });
            } else {
                alert(data.message || 'An error occurred');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while following the user');
        });
    }
    
    // Report reply
    function reportReply(replyId) {
        const menu = document.getElementById('replyMenu' + replyId);
        
        // Find the report button before hiding menu
        const reportBtn = menu ? menu.querySelector('.forum-reply-menu-item[onclick*="reportReply"]') : null;
        
        // Hide menu
        if (menu) menu.style.display = 'none';
        
        fetch('api/report-content.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'type=reply&id=' + replyId + '&reason='
        })
        .then(async response => {
            const text = await response.text();
            let data;
            
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON response:', text);
                console.error('Response status:', response.status);
                console.error('Response headers:', response.headers);
                throw new Error('Server returned invalid response. Status: ' + response.status + '. Response: ' + text.substring(0, 200));
            }
            
            if (!response.ok && !data.success) {
                throw new Error(data.message || 'HTTP error! status: ' + response.status);
            }
            
            return data;
        })
        .then(data => {
            if (data.success) {
                alert('Thank you for your report. We will review it shortly.');
            } else {
                alert(data.message || 'An error occurred');
            }
        })
        .catch(error => {
            console.error('Report error:', error);
            console.error('Error stack:', error.stack);
            alert('Error: ' + (error.message || 'An error occurred while submitting the report'));
        });
    }
    
    function deleteReply(replyId, buttonElement) {
        if (!confirm('Are you sure you want to delete this reply? This action cannot be undone.')) {
            return;
        }
        
        // Disable button during deletion
        if (buttonElement) {
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
        }
        
        // Determine API path
        let apiUrl = 'api/delete-reply.php';
        if (window.location.pathname.includes('/ForumBeta/')) {
            apiUrl = 'api/delete-reply.php';
        }
        
        // Create form data
        const formData = new FormData();
        formData.append('reply_id', replyId);
        
        fetch(apiUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Find the reply wrapper and remove it
                const replyWrapper = document.querySelector(`.forum-reply-wrapper[data-reply-id="${replyId}"]`);
                if (replyWrapper) {
                    // Smooth fade out animation
                    replyWrapper.style.transition = 'opacity 0.3s, height 0.3s';
                    replyWrapper.style.opacity = '0';
                    replyWrapper.style.height = replyWrapper.offsetHeight + 'px';
                    
                    setTimeout(() => {
                        replyWrapper.style.height = '0';
                        replyWrapper.style.overflow = 'hidden';
                        setTimeout(() => {
                            replyWrapper.remove();
                            
                            // Update reply count in post footer if it exists
                            const replyCountElement = document.querySelector('.forum-post-footer .forum-post-action');
                            if (replyCountElement) {
                                const currentText = replyCountElement.textContent.trim();
                                const match = currentText.match(/(\d+)\s+comments?/i);
                                if (match) {
                                    const currentCount = parseInt(match[1]);
                                    // Subtract the number of replies deleted (including nested)
                                    const deletedCount = data.deleted_count || 1;
                                    const newCount = Math.max(0, currentCount - deletedCount);
                                    replyCountElement.innerHTML = `<i class="fas fa-comment"></i> ${newCount} ${newCount === 1 ? 'comment' : 'comments'}`;
                                }
                            }
                            
                            // Check if replies container is now empty
                            const repliesContainer = document.getElementById('repliesContainer');
                            if (repliesContainer && repliesContainer.querySelectorAll('.forum-reply-wrapper').length === 0) {
                                repliesContainer.innerHTML = `
                                    <div class="forum-empty">
                                        <div class="forum-empty-icon">
                                            <i class="fas fa-comments"></i>
                                        </div>
                                        <div class="forum-empty-title">No comments yet</div>
                                        <p style="color: var(--reddit-text-muted);">Be the first to comment!</p>
                                    </div>
                                `;
                            }
                        }, 300);
                    }, 300);
                } else {
                    // If wrapper not found, just reload the page
                    location.reload();
                }
            } else {
                alert('Failed to delete reply: ' + (data.message || 'Unknown error'));
                if (buttonElement) {
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = '<i class="fas fa-trash"></i> Delete';
                }
            }
        })
        .catch(error => {
            console.error('Error deleting reply:', error);
            alert('An error occurred while deleting the reply. Please try again.');
            if (buttonElement) {
                buttonElement.disabled = false;
                buttonElement.innerHTML = '<i class="fas fa-trash"></i> Delete';
            }
        });
    }
    
    let currentSort = 'best';
    const sortOptions = {
        best: { icon: 'fa-rocket', text: 'Best' },
        top: { icon: 'fa-arrow-up', text: 'Top' },
        new: { icon: 'fa-sync-alt', text: 'New' },
        controversial: { icon: 'fa-exchange-alt', text: 'Controversial' },
        old: { icon: 'fa-folder', text: 'Old' },
        qa: { icon: 'fa-microphone', text: 'Q&A' }
    };
    
    function toggleSortDropdown() {
        const menu = document.getElementById('sortCommentsMenu');
        const wrapper = document.querySelector('.forum-sort-wrapper');
        const isVisible = menu.style.display !== 'none';
        
        if (isVisible) {
            menu.style.display = 'none';
            wrapper.classList.remove('active');
        } else {
            menu.style.display = 'block';
            wrapper.classList.add('active');
        }
    }
    
    function changeSort(sortType) {
        currentSort = sortType;
        const option = sortOptions[sortType];
        const btn = document.getElementById('sortCommentsBtn');
        const btnIcon = btn.querySelector('.forum-sort-icon');
        const btnText = btn.querySelector('.forum-sort-btn-text');
        
        // Update button
        btnIcon.className = 'fas ' + option.icon + ' forum-sort-icon';
        btnText.textContent = option.text;
        
        // Update active state
        document.querySelectorAll('.forum-sort-option').forEach(opt => {
            opt.classList.remove('active');
        });
        document.querySelector(`.forum-sort-option[data-sort="${sortType}"]`).classList.add('active');
        
        // Close dropdown
        toggleSortDropdown();
        
        // Sort comments
        sortComments(sortType);
    }
    
    function sortComments(sortType) {
        const container = document.getElementById('repliesContainer');
        if (!container) return;
        
        // Get all top-level reply wrappers (depth 0)
        const topLevelReplies = Array.from(container.querySelectorAll('.forum-reply-wrapper[data-depth="0"]'));
        
        topLevelReplies.sort((a, b) => {
            const aData = getReplyData(a);
            const bData = getReplyData(b);
            
            switch(sortType) {
                case 'best':
                    // Best = highest upvotes, then newest
                    if (bData.upvotes !== aData.upvotes) {
                        return bData.upvotes - aData.upvotes;
                    }
                    return new Date(bData.date) - new Date(aData.date);
                case 'top':
                    // Top = highest upvotes
                    return bData.upvotes - aData.upvotes;
                case 'new':
                    // New = newest first
                    return new Date(bData.date) - new Date(aData.date);
                case 'old':
                    // Old = oldest first
                    return new Date(aData.date) - new Date(bData.date);
                case 'controversial':
                    // Controversial = most upvotes with lower ratio (for now just by upvotes)
                    return bData.upvotes - aData.upvotes;
                case 'qa':
                    // Q&A = most upvotes first
                    return bData.upvotes - aData.upvotes;
                default:
                    return 0;
            }
        });
        
        // Re-append sorted top-level replies (children stay with their parents)
        topLevelReplies.forEach(reply => container.appendChild(reply));
    }
    
    function getReplyData(replyElement) {
        const voteCount = replyElement.querySelector('.forum-reply-vote-count');
        const timeElement = replyElement.querySelector('.forum-post-time[data-timestamp]');
        
        return {
            upvotes: parseInt(voteCount?.textContent.trim() || '0'),
            date: timeElement?.getAttribute('data-timestamp') || new Date().toISOString()
        };
    }
    
    function toggleCommentSearch() {
        const searchInput = document.getElementById('commentSearchInput');
        const searchContainer = document.getElementById('commentSearchContainer');
        
        if (!searchInput || !searchContainer) {
            // Create search input if it doesn't exist
            const controlsRight = document.querySelector('.forum-comment-controls-right');
            if (!controlsRight) return;
            
            const searchDiv = document.createElement('div');
            searchDiv.id = 'commentSearchContainer';
            searchDiv.className = 'forum-comment-search-container';
            searchDiv.style.cssText = 'display: none; margin-top: 12px; width: 100%;';
            searchDiv.innerHTML = `
                <div style="position: relative;">
                    <input type="text" 
                           id="commentSearchInput" 
                           class="forum-comment-search-input" 
                           placeholder="Search comments..." 
                           style="width: 100%; padding: 8px 12px; padding-right: 36px; border: 1px solid var(--reddit-border); border-radius: 4px; background: var(--reddit-input); color: var(--reddit-text); font-size: 14px;">
                    <button onclick="clearCommentSearch()" 
                            id="clearSearchBtn"
                            style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--reddit-text-muted); cursor: pointer; padding: 4px; display: none;"
                            title="Clear search">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            // Insert after the comment controls section
            const commentControls = document.querySelector('.forum-comment-controls');
            if (commentControls && commentControls.parentElement) {
                commentControls.parentElement.insertBefore(searchDiv, commentControls.nextSibling);
            } else {
                controlsRight.parentElement.insertBefore(searchDiv, controlsRight.nextSibling);
            }
            
            // Setup search input
            const newInput = document.getElementById('commentSearchInput');
            const clearBtn = document.getElementById('clearSearchBtn');
            
            newInput.addEventListener('input', function() {
                const query = this.value.trim();
                clearBtn.style.display = query ? 'block' : 'none';
                searchComments(query);
            });
            
            newInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    clearCommentSearch();
                }
            });
            
            // Show the search container
            searchDiv.style.display = 'block';
            newInput.focus();
        } else {
            // Toggle visibility
            const isVisible = searchContainer.style.display !== 'none';
            searchContainer.style.display = isVisible ? 'none' : 'block';
            
            if (!isVisible) {
                searchInput.focus();
            } else {
                clearCommentSearch();
            }
        }
    }
    
    function clearCommentSearch() {
        const searchInput = document.getElementById('commentSearchInput');
        const searchContainer = document.getElementById('commentSearchContainer');
        const clearBtn = document.getElementById('clearSearchBtn');
        
        if (searchInput) {
            searchInput.value = '';
        }
        if (clearBtn) {
            clearBtn.style.display = 'none';
        }
        searchComments('');
    }
    
    function searchComments(query) {
        const container = document.getElementById('repliesContainer');
        if (!container) return;
        
        const searchTerm = query.toLowerCase().trim();
        
        if (!searchTerm) {
            // Show all replies
            container.querySelectorAll('.forum-reply-wrapper').forEach(wrapper => {
                wrapper.style.display = '';
            });
            return;
        }
        
        // Helper function to check if a reply matches
        function replyMatches(wrapper) {
            const replyContent = wrapper.querySelector('.forum-reply-content');
            const authorName = wrapper.querySelector('.forum-reply-author');
            
            if (!replyContent && !authorName) {
                return false;
            }
            
            const contentText = replyContent ? replyContent.textContent.toLowerCase() : '';
            const authorText = authorName ? authorName.textContent.toLowerCase() : '';
            const combinedText = contentText + ' ' + authorText;
            
            return combinedText.includes(searchTerm);
        }
        
        // Helper function to check if any descendant matches
        function hasMatchingDescendant(wrapper) {
            const childrenContainer = wrapper.querySelector('.forum-reply-children');
            if (!childrenContainer) return false;
            
            const children = childrenContainer.querySelectorAll('.forum-reply-wrapper');
            for (let child of children) {
                if (replyMatches(child) || hasMatchingDescendant(child)) {
                    return true;
                }
            }
            return false;
        }
        
        // Get all reply wrappers (process from deepest to shallowest)
        const allReplies = Array.from(container.querySelectorAll('.forum-reply-wrapper'));
        // Sort by depth descending to process children before parents
        allReplies.sort((a, b) => {
            const aDepth = parseInt(a.getAttribute('data-depth') || '0');
            const bDepth = parseInt(b.getAttribute('data-depth') || '0');
            return bDepth - aDepth;
        });
        
        allReplies.forEach(wrapper => {
            const matches = replyMatches(wrapper);
            const hasMatchingChild = hasMatchingDescendant(wrapper);
            
            if (matches || hasMatchingChild) {
                // Show this reply
                wrapper.style.display = '';
                
                // Show and expand parent containers if needed
                let parent = wrapper.parentElement;
                while (parent && parent.classList.contains('forum-reply-children')) {
                    parent.style.display = '';
                    
                    // Expand parent if it's collapsed
                    const parentWrapper = parent.closest('.forum-reply-wrapper');
                    if (parentWrapper) {
                        const replyId = parseInt(parentWrapper.getAttribute('data-reply-id'));
                        const childrenDiv = parentWrapper.querySelector('.forum-reply-children');
                        if (childrenDiv && childrenDiv.style.display === 'none') {
                            // Temporarily expand to show matching child
                            childrenDiv.style.display = 'block';
                            const showBtn = parentWrapper.querySelector('.forum-reply-show-btn');
                            if (showBtn) {
                                showBtn.classList.add('expanded');
                                const toggleIcon = document.getElementById('replyToggleIcon' + replyId);
                                if (toggleIcon) {
                                    toggleIcon.style.transform = 'rotate(180deg)';
                                }
                            }
                        }
                    }
                    
                    parent = parent.parentElement;
                }
            } else {
                // Hide this reply
                wrapper.style.display = 'none';
            }
        });
    }
    
    // Close sort dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const wrapper = document.querySelector('.forum-sort-wrapper');
        const menu = document.getElementById('sortCommentsMenu');
        if (wrapper && !wrapper.contains(event.target)) {
            menu.style.display = 'none';
            wrapper.classList.remove('active');
        }
    });
    
    // Show submit button when textarea has content (for all reply forms)
    document.addEventListener('DOMContentLoaded', function() {
        // Handle all reply textareas (main and nested)
        function setupTextareaEvents(textarea) {
            const form = textarea.closest('form');
            const submitBtn = form ? form.querySelector('.forum-reply-submit-btn') : null;
            
            if (!submitBtn) return;
            
            // Initially hide submit button for nested forms
            if (textarea.closest('.forum-nested-reply-form')) {
                submitBtn.style.display = 'none';
            }
            
            textarea.addEventListener('input', function() {
                if (this.value.trim().length > 0) {
                    submitBtn.style.display = 'block';
                } else {
                    // Only hide for nested forms, main form stays visible when empty
                    if (this.closest('.forum-nested-reply-form')) {
                        submitBtn.style.display = 'none';
                    }
                }
            });
            
            // Handle form submission on Enter (Ctrl+Enter or Cmd+Enter)
            textarea.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                    if (this.value.trim().length > 0) {
                        e.preventDefault();
                        this.closest('form').submit();
                    }
                }
            });
        }
        
        // Setup events for all textareas (both main and nested)
        const allTextareas = document.querySelectorAll('.forum-reply-textarea');
        allTextareas.forEach(setupTextareaEvents);
        
        // For the main reply form, ensure submit button is hidden initially
        const mainForm = document.querySelector('.forum-reply-section .forum-reply-form');
        if (mainForm) {
            const mainSubmitBtn = mainForm.querySelector('.forum-reply-submit-btn');
            if (mainSubmitBtn) {
                mainSubmitBtn.style.display = 'none'; // Hidden by default, shown when typing
            }
        }
    });
    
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
                // Redirect to index page after successful deletion
                window.location.href = 'index.php?message=post_deleted';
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
    
    // Initialize carousels on page load
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (!empty($post_images) && count($post_images) > 1): ?>
            initCarousel(<?php echo $post_id; ?>);
        <?php endif; ?>
        
        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
            
            <?php if (!empty($post_images) && count($post_images) > 1): ?>
                if (e.key === 'ArrowLeft') {
                    carouselPrev(<?php echo $post_id; ?>);
                } else if (e.key === 'ArrowRight') {
                    carouselNext(<?php echo $post_id; ?>);
                }
            <?php endif; ?>
        });
        
        // Touch/swipe support
        <?php if (!empty($post_images) && count($post_images) > 1): ?>
            const carousel = document.getElementById('postImageCarousel-<?php echo $post_id; ?>');
            if (carousel) {
                let touchStartX = 0;
                let touchEndX = 0;
                
                carousel.addEventListener('touchstart', function(e) {
                    touchStartX = e.changedTouches[0].screenX;
                });
                
                carousel.addEventListener('touchend', function(e) {
                    touchEndX = e.changedTouches[0].screenX;
                    handleSwipe();
                });
                
                function handleSwipe() {
                    const swipeThreshold = 50;
                    const diff = touchStartX - touchEndX;
                    
                    if (Math.abs(diff) > swipeThreshold) {
                        if (diff > 0) {
                            // Swipe left - next
                            carouselNext(<?php echo $post_id; ?>);
                        } else {
                            // Swipe right - previous
                            carouselPrev(<?php echo $post_id; ?>);
                        }
                    }
                }
            }
        <?php endif; ?>
    });
</script>

<?php include __DIR__ . '/includes/forum-footer.php'; ?>

