<?php
/**
 * Forum Helper Functions
 * ForumBeta - Reddit-style Forum
 */

/**
 * Check if current user can create forum posts
 * (students by default, plus staff accounts such as admins/managers)
 */
function canStudentPost($user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return false;
    }
    
    global $db;
    try {
        $user = $db->fetchOne("SELECT role, is_active FROM users WHERE id = ?", [$user_id]);
        if (!$user || (int)$user['is_active'] !== 1) {
            return false;
        }
        
        $allowed_roles = ['student', 'admin', 'manager', 'forum_moderator'];
        return in_array($user['role'], $allowed_roles, true);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get student's level from their activated packs
 */
function getStudentLevel($user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return null;
    }
    
    global $db;
    try {
        // Get level from user's educational_level_id first
        $user = $db->fetchOne("SELECT educational_level_id FROM users WHERE id = ?", [$user_id]);
        if ($user && $user['educational_level_id']) {
            return $user['educational_level_id'];
        }
        
        // Fallback: Get level from activated packs
        $level = $db->fetchOne("SELECT DISTINCT p.level_id 
                               FROM packs p 
                               JOIN pack_codes pc ON p.id = pc.pack_id 
                               WHERE pc.used_by = ? AND pc.is_used = 1 
                               LIMIT 1", [$user_id]);
        return $level ? $level['level_id'] : null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Check if user has viewed a post
 */
function hasViewedPost($post_id, $user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return false;
    }
    
    global $db;
    try {
        $view = $db->fetchOne("SELECT id FROM forum_post_views WHERE post_id = ? AND user_id = ?", [$post_id, $user_id]);
        return $view !== false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Mark post as viewed
 */
function markPostAsViewed($post_id, $user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return false;
    }
    
    global $db;
    try {
        $db->query("INSERT INTO forum_post_views (post_id, user_id) VALUES (?, ?) 
                   ON DUPLICATE KEY UPDATE viewed_at = NOW()", [$post_id, $user_id]);
        return true;
    } catch (Exception $e) {
        error_log("Failed to mark post as viewed: " . $e->getMessage());
        return false;
    }
}

/**
 * Mark multiple posts as viewed (batch)
 */
function markPostsAsViewed($post_ids, $user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id || empty($post_ids) || !is_array($post_ids)) {
        return ['success' => false, 'marked' => 0];
    }
    
    // Filter and validate post IDs
    $post_ids = array_filter(array_map('intval', $post_ids));
    if (empty($post_ids)) {
        return ['success' => false, 'marked' => 0];
    }
    
    global $db;
    $transaction_started = false;
    try {
        $db->beginTransaction();
        $transaction_started = true;
        
        $marked = 0;
        
        // Insert all views (ON DUPLICATE KEY UPDATE will handle duplicates)
        $values = [];
        $params = [];
        foreach ($post_ids as $post_id) {
            $values[] = "(?, ?)";
            $params[] = $post_id;
            $params[] = $user_id;
        }
        
        $sql = "INSERT INTO forum_post_views (post_id, user_id) VALUES " . implode(', ', $values) . 
               " ON DUPLICATE KEY UPDATE viewed_at = NOW()";
        
        $db->query($sql, $params);
        $marked = count($post_ids);
        
        $db->commit();
        return ['success' => true, 'marked' => $marked];
    } catch (Exception $e) {
        if ($transaction_started) {
            try {
                $db->rollback();
            } catch (Exception $rollback_error) {
                // Ignore rollback errors
            }
        }
        error_log("Failed to mark posts as viewed: " . $e->getMessage());
        return ['success' => false, 'marked' => 0, 'message' => $e->getMessage()];
    }
}

/**
 * Get forum posts with filtering and sorting
 */
function getForumPosts($options = []) {
    global $db;
    
    $user_id = $options['user_id'] ?? ($_SESSION['user_id'] ?? null);
    $filter = $options['filter'] ?? 'all'; // all, following, popular, recent
    $hide_seen = $options['hide_seen'] ?? false;
    $level_id = $options['level_id'] ?? null; // User's level for prioritization
    $filter_level_id = $options['filter_level_id'] ?? null; // Filter by selected level
    $filter_material_id = $options['filter_material_id'] ?? null; // Filter by selected material
    $filter_chapter_id = $options['filter_chapter_id'] ?? null; // Filter by selected chapter
    $search = $options['search'] ?? '';
    $limit = $options['limit'] ?? 4;
    $offset = $options['offset'] ?? 0;
    $status = $options['status'] ?? 'approved'; // Only show approved posts by default
    
    try {
        $where_clauses = ["fp.status = ?"];
        $params = [$status];
        
        // For pending/rejected posts, only show user's own posts
        if ($status === 'pending' || $status === 'rejected') {
            if ($user_id) {
                $where_clauses[] = "fp.user_id = ?";
                $params[] = $user_id;
            } else {
                // If not logged in, return empty array for pending/rejected
                return [];
            }
        }
        
        // Filter by following
        if ($filter === 'following' && $user_id) {
            $where_clauses[] = "fp.user_id IN (SELECT following_id FROM forum_follows WHERE follower_id = ?)";
            $params[] = $user_id;
        }
        
        // Filter by level (if selected)
        if ($filter_level_id) {
            $where_clauses[] = "s.level_id = ?";
            $params[] = $filter_level_id;
        }
        
        // Filter by material/subject (if selected)
        if ($filter_material_id) {
            $where_clauses[] = "fp.material_id = ?";
            $params[] = $filter_material_id;
        }
        
        // Filter by chapter (if selected)
        if ($filter_chapter_id) {
            $where_clauses[] = "fp.chapter_id = ?";
            $params[] = $filter_chapter_id;
        }
        
        // Search filter
        if ($search) {
            $where_clauses[] = "(fp.title LIKE ? OR fp.content LIKE ?)";
            $search_term = '%' . $search . '%';
            $params[] = $search_term;
            $params[] = $search_term;
        }
        
        $where_sql = implode(' AND ', $where_clauses);
        
        // Determine sorting with specific priority order:
        // 0. Admin/Manager posts (pinned-like behavior) - always first
        // 1. Unseen - following persons - material in user's level
        // 2. Unseen - best votes - material in user's level
        // 3. Unseen - material in user's level
        // 4. Unseen - best votes
        // 5. Unseen - other
        // 6. Seen - best votes - material in user's level
        // 7. Seen - other
        $order_parts = [];
        
        // Priority 0: Admin/Manager posts come first (like pinned posts)
        $order_parts[] = "CASE WHEN u.role IN ('admin', 'manager') THEN 0 ELSE 1 END";
        
        if ($user_id) {
            // Priority 1: Unseen (0) vs Seen (1)
            // This ensures all unseen posts come before all seen posts
            $order_parts[] = "CASE WHEN fp.id NOT IN (SELECT post_id FROM forum_post_views WHERE user_id = $user_id) THEN 0 ELSE 1 END";
            
            // Priority 2: Within unseen posts, prioritize following users
            // Unseen + Following = 0 (highest priority within unseen)
            // Unseen + Not Following = 1 (lower priority within unseen)
            // Seen posts = 1 (no difference, they're already last)
            if ($filter !== 'popular') {
                // Only apply following priority if not in 'popular' filter
                $order_parts[] = "CASE 
                    WHEN fp.id NOT IN (SELECT post_id FROM forum_post_views WHERE user_id = $user_id) 
                         AND fp.user_id IN (SELECT following_id FROM forum_follows WHERE follower_id = $user_id) 
                    THEN 0 
                    ELSE 1 
                END";
            }
        }
        
        // Priority 3: Level/Material matching
        // Posts with material matching user's level get priority (0)
        // Posts without level match get lower priority (1)
        // Only apply this prioritization if we're not filtering by a specific level
        // (when filtering by level, all posts already match the level, so no need to prioritize)
        if ($level_id && !$filter_level_id) {
            $order_parts[] = "CASE WHEN s.level_id = $level_id THEN 0 ELSE 1 END";
        }
        
        // For pending/rejected posts, use simple ordering (no need for view/seen logic)
        if ($status === 'pending' || $status === 'rejected') {
            // Still prioritize admin posts even for pending/rejected
            $order_by = implode(', ', $order_parts) . ", fp.created_at DESC, fp.id DESC";
        } else {
            // Priority 4: Votes (upvotes_count) - higher votes first
            // This applies to all posts, ensuring best voted posts come first within each group
            // For 'popular' filter, we use a more complex formula with time decay
            if ($filter === 'popular') {
                // Popular = upvotes + time decay (recent posts get boost)
                $order_parts[] = "(fp.upvotes_count * 10 + UNIX_TIMESTAMP(fp.created_at) / 3600) DESC";
            } else {
                // Standard: votes first, then recency
                $order_parts[] = "fp.upvotes_count DESC";
            }
            
            // Priority 5: Recent posts (created_at) - more recent first
            // This ensures newer posts come before older posts when votes are equal
            $order_parts[] = "fp.created_at DESC";
            
            // Priority 6: Post ID for consistent ordering
            // Ensures deterministic ordering when everything else is equal
            $order_parts[] = "fp.id DESC";
            
            $order_by = implode(', ', $order_parts);
        }
        
        // Build user-specific subqueries
        $user_upvoted_sql = $user_id ? 
            "(SELECT COUNT(*) FROM forum_post_upvotes WHERE post_id = fp.id AND user_id = $user_id)" : 
            "0";
        $is_following_sql = $user_id ? 
            "(SELECT COUNT(*) FROM forum_follows WHERE follower_id = $user_id AND following_id = fp.user_id)" : 
            "0";
        
        // Ensure limit and offset are integers with proper validation
        $limit = max(1, (int)$limit);  // Ensure at least 1
        $offset = max(0, (int)$offset); // Ensure at least 0
        
        // Sanitize limit to prevent excessive queries (max 100 posts per request)
        if ($limit > 100) $limit = 100;
        
        $sql = "SELECT fp.*, 
                       u.full_name as author_name, 
                       u.username as author_username,
                       u.role as author_role,
                       u.id as user_id,
                       s.name as material_name,
                       s.level_id,
                       l.name as level_name,
                       ch.name as chapter_name,
                       (SELECT COUNT(*) FROM forum_post_upvotes WHERE post_id = fp.id) as upvote_count,
                       (SELECT COUNT(*) FROM forum_replies WHERE post_id = fp.id) as actual_replies_count,
                       $user_upvoted_sql as user_upvoted,
                       $is_following_sql as is_following
                FROM forum_posts fp
                JOIN users u ON fp.user_id = u.id
                LEFT JOIN subjects s ON fp.material_id = s.id
                LEFT JOIN levels l ON s.level_id = l.id
                LEFT JOIN chapters ch ON fp.chapter_id = ch.id
                WHERE $where_sql
                ORDER BY $order_by
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        
        $results = $db->fetchAll($sql, $params);
        
        // Sync reply counts and use actual count for display
        foreach ($results as &$result) {
            $actual_count = (int)($result['actual_replies_count'] ?? 0);
            $stored_count = (int)($result['replies_count'] ?? 0);
            
            // If counts don't match, sync them (but don't block the query)
            if ($actual_count != $stored_count) {
                try {
                    syncReplyCount($result['id']);
                } catch (Exception $e) {
                    // Log but don't fail
                    error_log("Failed to sync reply count for post {$result['id']}: " . $e->getMessage());
                }
            }
            
            // Use actual count for display
            $result['replies_count'] = $actual_count;
            unset($result['actual_replies_count']);
        }
        unset($result); // Break reference
        
        return $results;
    } catch (Exception $e) {
        error_log("Failed to get forum posts: " . $e->getMessage());
        return [];
    }
}

/**
 * Get single post with replies
 */
function getForumPost($post_id, $user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    global $db;
    try {
        $post = $db->fetchOne("SELECT fp.*, 
                                      u.full_name as author_name, 
                                      u.username as author_username,
                                      u.role as author_role,
                                      u.id as author_id,
                                      s.name as material_name,
                                      s.level_id,
                                      l.name as level_name,
                                      ch.name as chapter_name,
                                      (SELECT COUNT(*) FROM forum_post_upvotes WHERE post_id = fp.id) as upvote_count,
                                      (SELECT COUNT(*) FROM forum_replies WHERE post_id = fp.id) as actual_replies_count,
                                      " . ($user_id ? "(SELECT COUNT(*) FROM forum_post_upvotes WHERE post_id = fp.id AND user_id = $user_id) as user_upvoted" : "0 as user_upvoted") . ",
                                      " . ($user_id ? "(SELECT COUNT(*) FROM forum_follows WHERE follower_id = $user_id AND following_id = fp.user_id) as is_following" : "0 as is_following") . "
                               FROM forum_posts fp
                               JOIN users u ON fp.user_id = u.id
                               LEFT JOIN subjects s ON fp.material_id = s.id
                               LEFT JOIN levels l ON s.level_id = l.id
                               LEFT JOIN chapters ch ON fp.chapter_id = ch.id
                               WHERE fp.id = ?", [$post_id]);
        
        if ($post) {
            // Sync reply count and use actual count
            $actual_count = (int)($post['actual_replies_count'] ?? 0);
            $stored_count = (int)($post['replies_count'] ?? 0);
            
            if ($actual_count != $stored_count) {
                try {
                    syncReplyCount($post_id);
                } catch (Exception $e) {
                    error_log("Failed to sync reply count for post $post_id: " . $e->getMessage());
                }
            }
            
            // Use actual count for display
            $post['replies_count'] = $actual_count;
            unset($post['actual_replies_count']);
            
            // Mark as viewed if user is logged in
            if ($user_id) {
                markPostAsViewed($post_id, $user_id);
            }
        }
        
        return $post;
    } catch (Exception $e) {
        error_log("Failed to get forum post: " . $e->getMessage());
        return null;
    }
}

/**
 * Get actual reply count for a post (from database)
 */
function getActualReplyCount($post_id) {
    global $db;
    try {
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM forum_replies WHERE post_id = ?", [$post_id]);
        return $result ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        error_log("Failed to get actual reply count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Sync reply count for a post (update stored count to match actual count)
 */
function syncReplyCount($post_id) {
    global $db;
    try {
        $actual_count = getActualReplyCount($post_id);
        $db->query("UPDATE forum_posts SET replies_count = ? WHERE id = ?", [$actual_count, $post_id]);
        return $actual_count;
    } catch (Exception $e) {
        error_log("Failed to sync reply count: " . $e->getMessage());
        return false;
    }
}

function getPostReplies($post_id, $user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    global $db;
    try {
        // Check if parent_id column exists
        $has_parent_id = false;
        try {
            $column_check = $db->fetchOne("SHOW COLUMNS FROM forum_replies LIKE 'parent_id'");
            $has_parent_id = !empty($column_check);
        } catch (Exception $e) {
            // Column doesn't exist, continue without parent_id support
            $has_parent_id = false;
        }
        
        $replies = $db->fetchAll("SELECT fr.*, 
                                         u.full_name as author_name, 
                                         u.username as author_username,
                                         u.role as author_role,
                                         (SELECT COUNT(*) FROM forum_reply_upvotes WHERE reply_id = fr.id) as upvote_count,
                                         " . ($user_id ? "(SELECT COUNT(*) FROM forum_reply_upvotes WHERE reply_id = fr.id AND user_id = $user_id) as user_upvoted" : "0 as user_upvoted") . ",
                                         " . ($user_id ? "(SELECT COUNT(*) FROM forum_follows WHERE follower_id = $user_id AND following_id = fr.user_id) as is_following" : "0 as is_following") . "
                                  FROM forum_replies fr
                                  JOIN users u ON fr.user_id = u.id
                                  WHERE fr.post_id = ?
                                  ORDER BY fr.created_at ASC", [$post_id]);
        
        // If parent_id column doesn't exist, return flat structure
        if (!$has_parent_id) {
            // Ensure all replies have empty children array
            foreach ($replies as &$reply) {
                $reply['children'] = [];
                $reply['parent_id'] = null;
            }
            return $replies;
        }
        
        // Build tree structure - return tree for nested rendering
        return buildReplyTree($replies, true);
    } catch (Exception $e) {
        error_log("Failed to get post replies: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return [];
    }
}

/**
 * Calculate the depth of a reply by traversing up the parent chain
 */
function getReplyDepth($reply_id, $all_replies_indexed = null) {
    global $db;
    
    if ($all_replies_indexed === null) {
        // If not provided, fetch from database
        $reply = $db->fetchOne("SELECT parent_id FROM forum_replies WHERE id = ?", [$reply_id]);
        if (!$reply || !$reply['parent_id']) {
            return 0;
        }
        
        $depth = 0;
        $current_parent_id = $reply['parent_id'];
        while ($current_parent_id) {
            $depth++;
            if ($depth > 20) break; // Prevent infinite loops
            
            $parent = $db->fetchOne("SELECT parent_id FROM forum_replies WHERE id = ?", [$current_parent_id]);
            if ($parent && $parent['parent_id']) {
                $current_parent_id = $parent['parent_id'];
            } else {
                break;
            }
        }
        return $depth;
    } else {
        // Use indexed array for faster lookup
        if (!isset($all_replies_indexed[$reply_id])) {
            return 0;
        }
        
        $depth = 0;
        $current_parent_id = $all_replies_indexed[$reply_id]['parent_id'] ?? null;
        while ($current_parent_id && isset($all_replies_indexed[$current_parent_id])) {
            $depth++;
            if ($depth > 20) break; // Prevent infinite loops
            
            $current_parent_id = $all_replies_indexed[$current_parent_id]['parent_id'] ?? null;
        }
        return $depth;
    }
}

/**
 * Helper function to recursively add children to a parent reply
 */
function addChildrenToParent(&$parent, $all_replies, $depth = 0) {
    // Prevent infinite recursion
    if ($depth > 20) {
        return;
    }
    
    foreach ($all_replies as $reply_id => $reply) {
        $parent_id = null;
        if (isset($reply['parent_id']) && $reply['parent_id'] !== null && $reply['parent_id'] !== '' && $reply['parent_id'] !== 0) {
            $parent_id = (int)$reply['parent_id'];
        }
        
        // Check if this reply is a direct child of the current parent
        if ($parent_id && $parent_id == $parent['id']) {
            // This reply is a child of the current parent
            $child = $reply;
            $child['depth'] = $depth + 1;
            if (!isset($child['children']) || !is_array($child['children'])) {
                $child['children'] = [];
            }
            
            // Recursively add this child's children BEFORE adding the child itself
            // This ensures the child has all its descendants before being added to parent
            addChildrenToParent($child, $all_replies, $depth + 1);
            
            // Add the child (with all its descendants) to the parent's children array
            $parent['children'][] = $child;
        }
    }
}

/**
 * Build nested reply tree structure
 */
function buildReplyTree($replies, $return_tree = false) {
    if (empty($replies)) {
        return [];
    }
    
    $indexed = [];
    $tree = [];
    
    // Step 1: Index all replies by ID and initialize children arrays
    foreach ($replies as $reply) {
        $reply['children'] = [];
        $reply['depth'] = 0;
        $indexed[$reply['id']] = $reply;
    }
    
    // Step 2: Identify top-level replies (replies without parent or with invalid parent)
    foreach ($indexed as $reply_id => $reply) {
        $parent_id = null;
        if (isset($reply['parent_id']) && $reply['parent_id'] !== null && $reply['parent_id'] !== '' && $reply['parent_id'] !== 0) {
            $parent_id = (int)$reply['parent_id'];
        }
        
        if (!$parent_id || !isset($indexed[$parent_id])) {
            // This is a top-level reply
            $reply['depth'] = 0;
            $tree[] = $reply;
        }
    }
    
    // Step 3: Recursively add children to all replies in the tree
    foreach ($tree as &$top_level_reply) {
        addChildrenToParent($top_level_reply, $indexed, 0);
    }
    unset($top_level_reply);
    
    // Return tree structure if requested, otherwise flatten
    if ($return_tree) {
        return $tree;
    }
    
    // Flatten tree for display (depth-first)
    return flattenReplyTree($tree);
}

/**
 * Flatten reply tree maintaining depth information
 */
function flattenReplyTree($tree) {
    $result = [];
    
    foreach ($tree as $reply) {
        $result[] = $reply;
        if (!empty($reply['children'])) {
            $children = flattenReplyTree($reply['children']);
            $result = array_merge($result, $children);
        }
    }
    
    return $result;
}

/**
 * Toggle upvote on post
 */
function togglePostUpvote($post_id, $user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return ['success' => false, 'message' => 'Not logged in'];
    }
    
    global $db;
    try {
        $db->beginTransaction();
        
        // Check if already upvoted
        $existing = $db->fetchOne("SELECT id FROM forum_post_upvotes WHERE post_id = ? AND user_id = ?", [$post_id, $user_id]);
        
        if ($existing) {
            // Remove upvote
            $db->query("DELETE FROM forum_post_upvotes WHERE post_id = ? AND user_id = ?", [$post_id, $user_id]);
            $db->query("UPDATE forum_posts SET upvotes_count = GREATEST(0, upvotes_count - 1) WHERE id = ?", [$post_id]);
            $action = 'removed';
        } else {
            // Add upvote
            $db->query("INSERT INTO forum_post_upvotes (post_id, user_id) VALUES (?, ?)", [$post_id, $user_id]);
            $db->query("UPDATE forum_posts SET upvotes_count = upvotes_count + 1 WHERE id = ?", [$post_id]);
            $action = 'added';
        }
        
        $db->commit();
        
        // Get updated count
        $post = $db->fetchOne("SELECT upvotes_count FROM forum_posts WHERE id = ?", [$post_id]);
        
        return ['success' => true, 'action' => $action, 'upvotes_count' => $post['upvotes_count'] ?? 0];
    } catch (Exception $e) {
        $db->rollback();
        error_log("Failed to toggle post upvote: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update upvote'];
    }
}

/**
 * Toggle upvote on reply
 */
function toggleReplyUpvote($reply_id, $user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return ['success' => false, 'message' => 'Not logged in'];
    }
    
    global $db;
    try {
        $db->beginTransaction();
        
        // Check if already upvoted
        $existing = $db->fetchOne("SELECT id FROM forum_reply_upvotes WHERE reply_id = ? AND user_id = ?", [$reply_id, $user_id]);
        
        if ($existing) {
            // Remove upvote
            $db->query("DELETE FROM forum_reply_upvotes WHERE reply_id = ? AND user_id = ?", [$reply_id, $user_id]);
            $db->query("UPDATE forum_replies SET upvotes_count = GREATEST(0, upvotes_count - 1) WHERE id = ?", [$reply_id]);
            $action = 'removed';
        } else {
            // Add upvote
            $db->query("INSERT INTO forum_reply_upvotes (reply_id, user_id) VALUES (?, ?)", [$reply_id, $user_id]);
            $db->query("UPDATE forum_replies SET upvotes_count = upvotes_count + 1 WHERE id = ?", [$reply_id]);
            $action = 'added';
        }
        
        $db->commit();
        
        // Get updated count
        $reply = $db->fetchOne("SELECT upvotes_count FROM forum_replies WHERE id = ?", [$reply_id]);
        
        return ['success' => true, 'action' => $action, 'upvotes_count' => $reply['upvotes_count'] ?? 0];
    } catch (Exception $e) {
        $db->rollback();
        error_log("Failed to toggle reply upvote: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update upvote'];
    }
}

/**
 * Toggle follow user
 */
function toggleFollowUser($following_id, $user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return ['success' => false, 'message' => 'Not logged in'];
    }
    
    if ($user_id == $following_id) {
        return ['success' => false, 'message' => 'Cannot follow yourself'];
    }
    
    global $db;
    try {
        $db->beginTransaction();
        
        // Check if already following
        $existing = $db->fetchOne("SELECT id FROM forum_follows WHERE follower_id = ? AND following_id = ?", [$user_id, $following_id]);
        
        if ($existing) {
            // Unfollow
            $db->query("DELETE FROM forum_follows WHERE follower_id = ? AND following_id = ?", [$user_id, $following_id]);
            $action = 'unfollowed';
        } else {
            // Follow
            $db->query("INSERT INTO forum_follows (follower_id, following_id) VALUES (?, ?)", [$user_id, $following_id]);
            $action = 'followed';
        }
        
        $db->commit();
        
        if ($action === 'followed') {
            try {
                $follower = $db->fetchOne("SELECT username, full_name FROM users WHERE id = ?", [$user_id]);
                $follower_label = null;
                if ($follower) {
                    if (!empty($follower['username'])) {
                        $follower_label = 'u/' . $follower['username'];
                    } elseif (!empty($follower['full_name'])) {
                        $follower_label = $follower['full_name'];
                    }
                }
                if (!$follower_label) {
                    $follower_label = 'Someone';
                }
                $message = $follower_label . ' started following you';
                createNotification($following_id, 'follow', $user_id, 'user', $message);
            } catch (Exception $e) {
                error_log("Failed to create follow notification: " . $e->getMessage());
            }
        }
        
        return ['success' => true, 'action' => $action];
    } catch (Exception $e) {
        $db->rollback();
        error_log("Failed to toggle follow: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update follow status'];
    }
}

/**
 * Get users that current user is following
 */
function getFollowingUsers($user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return [];
    }
    
    global $db;
    try {
        return $db->fetchAll("SELECT u.id, u.full_name, u.username, u.avatar
                              FROM users u
                              JOIN forum_follows f ON u.id = f.following_id
                              WHERE f.follower_id = ?
                              ORDER BY f.created_at DESC", [$user_id]);
    } catch (Exception $e) {
        error_log("Failed to get following users: " . $e->getMessage());
        return [];
    }
}

/**
 * Get popular posts (for sidebar)
 */
function getPopularPosts($limit = 5) {
    global $db;
    try {
        return $db->fetchAll("SELECT fp.id, fp.title, fp.upvotes_count, fp.replies_count,
                                     fp.user_id,
                                     u.username as author_username
                              FROM forum_posts fp
                              JOIN users u ON fp.user_id = u.id
                              WHERE fp.status = 'approved'
                              ORDER BY (fp.upvotes_count * 10 + UNIX_TIMESTAMP(fp.created_at) / 3600) DESC
                              LIMIT ?", [$limit]);
    } catch (Exception $e) {
        error_log("Failed to get popular posts: " . $e->getMessage());
        return [];
    }
}

/**
 * Upload forum image (post or reply)
 */
function uploadForumImage($file, $type = 'post') {
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    // Validate file upload
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        ];
        $error_code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        return ['success' => false, 'message' => $error_messages[$error_code] ?? 'Unknown upload error'];
    }
    
    // Get the base directory (project root) - ForumBeta is in the project root
    // __DIR__ is ForumBeta/includes, so go up one level to ForumBeta, then up to project root
    $base_dir = dirname(dirname(__DIR__));
    
    // Determine upload directory based on type
    if ($type === 'chat') {
        $upload_dir = $base_dir . '/ForumBeta/uploads/forum/chat/';
        $relative_upload_dir = 'uploads/forum/chat/';
    } else {
    $upload_dir = $base_dir . '/ForumBeta/' . ($type === 'post' ? 'uploads/forum/posts/' : 'uploads/forum/replies/');
        $relative_upload_dir = ($type === 'post' ? 'uploads/forum/posts/' : 'uploads/forum/replies/');
    }
    
    // Create directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            error_log("Failed to create upload directory: $upload_dir");
            return ['success' => false, 'message' => 'Failed to create upload directory'];
        }
    }
    
    // Check if directory is writable
    if (!is_writable($upload_dir)) {
        error_log("Upload directory is not writable: $upload_dir");
        return ['success' => false, 'message' => 'Upload directory is not writable'];
    }
    
    // Manual file upload (don't rely on upload_file which may use wrong base path)
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Allowed: ' . implode(', ', $allowed_types)];
    }
    
    // Check file size (max 10MB)
    $max_size = 10 * 1024 * 1024; // 10MB
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File size exceeds maximum allowed size (10MB)'];
    }
    
    // Generate unique filename
    $filename = uniqid() . '.' . $file_extension;
    $file_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        error_log("Failed to move uploaded file from {$file['tmp_name']} to $file_path");
        return ['success' => false, 'message' => 'Failed to save uploaded file'];
    }
    
    // Verify file was moved successfully
    if (!file_exists($file_path)) {
        error_log("File does not exist after move: $file_path");
        return ['success' => false, 'message' => 'File upload failed - file not found after move'];
    }
    
    $image_path = $relative_upload_dir . $filename;
    
    // Resize image if too large (max 1920x1080)
    $full_path = $file_path; // Already the full path
    
    if (file_exists($full_path)) {
        $image_info = @getimagesize($full_path);
        if ($image_info) {
            $max_width = 1920;
            $max_height = 1080;
            
            if ($image_info[0] > $max_width || $image_info[1] > $max_height) {
                resizeImage($full_path, $max_width, $max_height);
            }
        }
    }
    
    return ['success' => true, 'file_path' => $image_path, 'path' => $image_path];
}

/**
 * Resize image
 */
function resizeImage($image_path, $max_width, $max_height) {
    $image_info = getimagesize($image_path);
    if (!$image_info) {
        return false;
    }
    
    $original_width = $image_info[0];
    $original_height = $image_info[1];
    $mime_type = $image_info['mime'];
    
    // Calculate new dimensions
    $ratio = min($max_width / $original_width, $max_height / $original_height);
    $new_width = round($original_width * $ratio);
    $new_height = round($original_height * $ratio);
    
    // Create image resource
    switch ($mime_type) {
        case 'image/jpeg':
            $source = imagecreatefromjpeg($image_path);
            break;
        case 'image/png':
            $source = imagecreatefrompng($image_path);
            break;
        case 'image/gif':
            $source = imagecreatefromgif($image_path);
            break;
        case 'image/webp':
            $source = imagecreatefromwebp($image_path);
            break;
        default:
            return false;
    }
    
    if (!$source) {
        return false;
    }
    
    // Create new image
    $destination = imagecreatetruecolor($new_width, $new_height);
    
    // Preserve transparency for PNG and GIF
    if ($mime_type === 'image/png' || $mime_type === 'image/gif') {
        imagealphablending($destination, false);
        imagesavealpha($destination, true);
        $transparent = imagecolorallocatealpha($destination, 255, 255, 255, 127);
        imagefill($destination, 0, 0, $transparent);
    }
    
    // Resize
    imagecopyresampled($destination, $source, 0, 0, 0, 0, $new_width, $new_height, $original_width, $original_height);
    
    // Save
    switch ($mime_type) {
        case 'image/jpeg':
            imagejpeg($destination, $image_path, 85);
            break;
        case 'image/png':
            imagepng($destination, $image_path, 9);
            break;
        case 'image/gif':
            imagegif($destination, $image_path);
            break;
        case 'image/webp':
            imagewebp($destination, $image_path, 85);
            break;
    }
    
    // Clean up
    imagedestroy($source);
    imagedestroy($destination);
    
    return true;
}

/**
 * Get materials (subjects) for dropdown
 */
function getMaterials($level_id = null) {
    global $db;
    try {
        if ($level_id) {
            return $db->fetchAll("SELECT id, name FROM subjects WHERE level_id = ? AND is_active = 1 ORDER BY name", [$level_id]);
        } else {
            return $db->fetchAll("SELECT id, name FROM subjects WHERE is_active = 1 ORDER BY name");
        }
    } catch (Exception $e) {
        error_log("Failed to get materials: " . $e->getMessage());
        return [];
    }
}

/**
 * Get chapters for a material
 */
function getChapters($material_id) {
    global $db;
    try {
        return $db->fetchAll("SELECT id, name FROM chapters WHERE subject_id = ? AND is_active = 1 ORDER BY order_index, name", [$material_id]);
    } catch (Exception $e) {
        error_log("Failed to get chapters: " . $e->getMessage());
        return [];
    }
}

/**
 * Check if user can interact with forum (reply, upvote, follow)
 */
function canInteractWithForum($user_id = null) {
    if (!$user_id) {
        $user_id = $_SESSION['user_id'] ?? null;
    }
    
    if (!$user_id) {
        return false;
    }
    
    global $db;
    try {
        $user = $db->fetchOne("SELECT role, is_active FROM users WHERE id = ?", [$user_id]);
        return $user && $user['is_active'] == 1 && in_array($user['role'], ['student', 'teacher', 'admin']);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Create a notification for a user
 */
function createNotification($user_id, $type, $related_id, $related_type, $message = null) {
    global $db;
    try {
        // Auto-generate message if not provided
        if (!$message) {
            switch ($type) {
                case 'reply':
                    $message = 'Someone replied to your post';
                    break;
                case 'post_approved':
                    $message = 'Your post has been approved';
                    break;
                case 'post_rejected':
                    $message = 'Your post has been rejected';
                    break;
                case 'follow':
                    $message = 'You have a new follower';
                    break;
                default:
                    $message = 'You have a new notification';
            }
        }
        
        $db->query("INSERT INTO forum_notifications (user_id, type, related_id, related_type, message) 
                   VALUES (?, ?, ?, ?, ?)", 
                   [$user_id, $type, $related_id, $related_type, $message]);
        return true;
    } catch (Exception $e) {
        error_log("Failed to create notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Get notifications for a user
 */
function getNotifications($user_id, $limit = 20, $unread_only = false) {
    global $db;
    try {
        $sql = "SELECT fn.*, 
                       CASE 
                           WHEN fn.related_type = 'post' THEN fn.related_id
                           WHEN fn.related_type = 'reply' THEN fr.post_id
                           ELSE NULL
                       END as post_id,
                       COALESCE(fp.title, fp2.title) as post_title,
                       COALESCE(u.username, uf.username) as from_username,
                       COALESCE(u.full_name, uf.full_name) as from_name
                FROM forum_notifications fn
                LEFT JOIN forum_posts fp ON (fn.related_type = 'post' AND fn.related_id = fp.id)
                LEFT JOIN forum_replies fr ON (fn.related_type = 'reply' AND fn.related_id = fr.id)
                LEFT JOIN forum_posts fp2 ON (fn.related_type = 'reply' AND fr.post_id = fp2.id)
                LEFT JOIN users u ON (fn.related_type = 'reply' AND fr.user_id = u.id)
                LEFT JOIN users uf ON (fn.related_type = 'user' AND fn.related_id = uf.id)
                WHERE fn.user_id = ?";
        
        $params = [$user_id];
        
        if ($unread_only) {
            $sql .= " AND fn.is_read = 0";
        }
        
        $sql .= " ORDER BY fn.created_at DESC LIMIT ?";
        $params[] = $limit;
        
        $notifications = $db->fetchAll($sql, $params);
        
        // If no user info was found for replies, try to get it separately
        foreach ($notifications as &$notif) {
            if (empty($notif['from_username']) && $notif['related_type'] === 'reply' && !empty($notif['related_id'])) {
                // Try to get the replier's info
                try {
                    $replier = $db->fetchOne("SELECT u.username, u.full_name 
                                             FROM forum_replies fr 
                                             JOIN users u ON fr.user_id = u.id 
                                             WHERE fr.id = ?", [$notif['related_id']]);
                    if ($replier) {
                        $notif['from_username'] = $replier['username'];
                        $notif['from_name'] = $replier['full_name'];
                    }
                } catch (Exception $e) {
                    error_log("Error fetching replier info: " . $e->getMessage());
                }
            }
            
            if (empty($notif['from_username']) && $notif['related_type'] === 'user' && !empty($notif['related_id'])) {
                try {
                    $follower = $db->fetchOne("SELECT username, full_name FROM users WHERE id = ?", [$notif['related_id']]);
                    if ($follower) {
                        $notif['from_username'] = $follower['username'] ?? null;
                        $notif['from_name'] = $follower['full_name'] ?? null;
                    }
                } catch (Exception $e) {
                    error_log("Error fetching follower info: " . $e->getMessage());
                }
            }
        }
        
        return $notifications;
    } catch (Exception $e) {
        error_log("Failed to get notifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount($user_id) {
    global $db;
    try {
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM forum_notifications WHERE user_id = ? AND is_read = 0", [$user_id]);
        return $result ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        error_log("Failed to get unread notification count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($notification_id, $user_id) {
    global $db;
    try {
        $db->query("UPDATE forum_notifications SET is_read = 1 WHERE id = ? AND user_id = ?", 
                   [$notification_id, $user_id]);
        return true;
    } catch (Exception $e) {
        error_log("Failed to mark notification as read: " . $e->getMessage());
        return false;
    }
}

/**
 * Mark all notifications as read for a user
 */
function markAllNotificationsAsRead($user_id) {
    global $db;
    try {
        $db->query("UPDATE forum_notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0", [$user_id]);
        return true;
    } catch (Exception $e) {
        error_log("Failed to mark all notifications as read: " . $e->getMessage());
        return false;
    }
}

/**
 * Forum Ads Helpers
 */
function getActiveForumAds($limit = null, $user_level_id = null, $is_guest = true) {
    global $db;
    try {
        $sql = "SELECT * FROM forum_ads WHERE is_active = 1";
        $params = [];
        
        // Filter by level and guest status
        $conditions = [];
        
        // If user is a guest (not logged in)
        if ($is_guest) {
            // Show ads that are marked for guests
            $conditions[] = "show_to_guests = 1";
        } else {
            // User is logged in - show ads that are either:
            // 1. For all levels (level_ids IS NULL)
            // 2. For guests (show_to_guests = 1)
            // 3. For the user's specific level
            $level_conditions = [];
            $level_conditions[] = "level_ids IS NULL"; // All levels
            $level_conditions[] = "show_to_guests = 1"; // Also show to guests
            
            if ($user_level_id) {
                // Check if user's level is in the level_ids JSON array
                // Use JSON_SEARCH or JSON_CONTAINS depending on MySQL version
                // For compatibility, we'll use a simpler approach: check if the level_id exists in the JSON array
                $level_conditions[] = "(level_ids IS NOT NULL AND JSON_CONTAINS(level_ids, ?))";
                $params[] = json_encode((int)$user_level_id);
            }
            
            $conditions[] = "(" . implode(" OR ", $level_conditions) . ")";
        }
        
        if (!empty($conditions)) {
            $sql .= " AND (" . implode(" AND ", $conditions) . ")";
        }
        
        $sql .= " ORDER BY display_order DESC, created_at DESC";
        
        if ($limit !== null) {
            $limit = (int)$limit;
            if ($limit > 0) {
                $sql .= " LIMIT " . $limit;
            }
        }
        
        return $db->fetchAll($sql, $params);
    } catch (Exception $e) {
        error_log("Failed to fetch active forum ads: " . $e->getMessage());
        // Fallback: return all active ads if filtering fails
        try {
            $fallback_sql = "SELECT * FROM forum_ads WHERE is_active = 1 ORDER BY display_order DESC, created_at DESC";
            if ($limit !== null && $limit > 0) {
                $fallback_sql .= " LIMIT " . (int)$limit;
            }
            return $db->fetchAll($fallback_sql);
        } catch (Exception $e2) {
            return [];
        }
    }
}

function getAllForumAds() {
    global $db;
    try {
        return $db->fetchAll("SELECT * FROM forum_ads ORDER BY created_at DESC");
    } catch (Exception $e) {
        error_log("Failed to fetch forum ads: " . $e->getMessage());
        return [];
    }
}

function createForumAd($image_url, $link_url = null, $is_active = 1, $display_order = 0, $level_ids = null, $show_to_guests = 1) {
    global $db;
    // Allow both URLs and relative paths (for uploaded images)
    if (empty($image_url)) {
        return ['success' => false, 'message' => 'Image URL is required'];
    }
    $link = null;
    if ($link_url) {
        if (!filter_var($link_url, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Invalid link URL'];
        }
        $link = $link_url;
    }
    $is_active = (int)($is_active ? 1 : 0);
    $display_order = (int)$display_order;
    $show_to_guests = (int)($show_to_guests ? 1 : 0);
    
    // Validate level_ids if provided
    if ($level_ids !== null && $level_ids !== '') {
        $decoded = json_decode($level_ids, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return ['success' => false, 'message' => 'Invalid level_ids format'];
        }
    } else {
        $level_ids = null; // NULL means all levels
    }
    
    try {
        $db->query(
            "INSERT INTO forum_ads (image_url, link_url, is_active, display_order, level_ids, show_to_guests) VALUES (?, ?, ?, ?, ?, ?)",
            [$image_url, $link, $is_active, $display_order, $level_ids, $show_to_guests]
        );
        return ['success' => true, 'id' => $db->lastInsertId()];
    } catch (Exception $e) {
        error_log("Failed to create forum ad: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to create ad'];
    }
}

function updateForumAd($ad_id, array $data) {
    global $db;
    $ad_id = (int)$ad_id;
    if ($ad_id <= 0) {
        return ['success' => false, 'message' => 'Invalid ad id'];
    }
    $fields = [];
    $params = [];
    if (isset($data['image_url'])) {
        // Allow both URLs and relative paths (for uploaded images)
        if (empty($data['image_url'])) {
            return ['success' => false, 'message' => 'Image URL is required'];
        }
        $fields[] = "image_url = ?";
        $params[] = $data['image_url'];
    }
    if (array_key_exists('link_url', $data)) {
        if ($data['link_url'] === null || $data['link_url'] === '') {
            $fields[] = "link_url = NULL";
        } elseif (!filter_var($data['link_url'], FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Invalid link URL'];
        } else {
            $fields[] = "link_url = ?";
            $params[] = $data['link_url'];
        }
    }
    if (isset($data['is_active'])) {
        $fields[] = "is_active = ?";
        $params[] = (int)($data['is_active'] ? 1 : 0);
    }
    if (isset($data['display_order'])) {
        $fields[] = "display_order = ?";
        $params[] = (int)$data['display_order'];
    }
    if (array_key_exists('level_ids', $data)) {
        if ($data['level_ids'] === null || $data['level_ids'] === '') {
            $fields[] = "level_ids = NULL";
        } else {
            // Validate JSON format
            $decoded = json_decode($data['level_ids'], true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                return ['success' => false, 'message' => 'Invalid level_ids format'];
            }
            $fields[] = "level_ids = ?";
            $params[] = $data['level_ids'];
        }
    }
    if (isset($data['show_to_guests'])) {
        $fields[] = "show_to_guests = ?";
        $params[] = (int)($data['show_to_guests'] ? 1 : 0);
    }
    if (empty($fields)) {
        return ['success' => false, 'message' => 'No fields to update'];
    }
    $params[] = $ad_id;
    try {
        $db->query("UPDATE forum_ads SET " . implode(', ', $fields) . " WHERE id = ?", $params);
        return ['success' => true];
    } catch (Exception $e) {
        error_log("Failed to update forum ad: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update ad'];
    }
}

function deleteForumAd($ad_id) {
    global $db;
    $ad_id = (int)$ad_id;
    if ($ad_id <= 0) {
        return ['success' => false, 'message' => 'Invalid ad id'];
    }
    try {
        $db->query("DELETE FROM forum_ads WHERE id = ?", [$ad_id]);
        return ['success' => true];
    } catch (Exception $e) {
        error_log("Failed to delete forum ad: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete ad'];
    }
}

/**
 * Forum Reports Helpers
 */
function getForumReports($status = 'pending', $limit = 50) {
    global $db;
    try {
        $sql = "SELECT r.*, 
                       u1.username as reporter_username, u1.full_name as reporter_full_name,
                       u2.username as admin_username,
                       CASE 
                           WHEN r.reported_type = 'post' THEN p.title
                           WHEN r.reported_type = 'reply' THEN SUBSTRING(rp.content, 1, 200)
                       END as content_preview,
                       CASE 
                           WHEN r.reported_type = 'post' THEN p.user_id
                           WHEN r.reported_type = 'reply' THEN rp.user_id
                       END as reported_user_id,
                       CASE 
                           WHEN r.reported_type = 'post' THEN u3.username
                           WHEN r.reported_type = 'reply' THEN u4.username
                       END as reported_username,
                       CASE 
                           WHEN r.reported_type = 'reply' THEN rp.post_id
                           ELSE NULL
                       END as reply_post_id
                FROM forum_reports r
                LEFT JOIN users u1 ON r.reporter_id = u1.id
                LEFT JOIN users u2 ON r.admin_id = u2.id
                LEFT JOIN forum_posts p ON r.reported_type = 'post' AND r.reported_id = p.id
                LEFT JOIN forum_replies rp ON r.reported_type = 'reply' AND r.reported_id = rp.id
                LEFT JOIN users u3 ON p.user_id = u3.id
                LEFT JOIN users u4 ON rp.user_id = u4.id
                WHERE r.status = ?
                ORDER BY r.created_at DESC
                LIMIT ?";
        return $db->fetchAll($sql, [$status, $limit]);
    } catch (Exception $e) {
        error_log("Failed to fetch forum reports: " . $e->getMessage());
        return [];
    }
}

function getAllForumReports($limit = 100) {
    global $db;
    try {
        $sql = "SELECT r.*, 
                       u1.username as reporter_username, u1.full_name as reporter_full_name,
                       u2.username as admin_username,
                       CASE 
                           WHEN r.reported_type = 'post' THEN p.title
                           WHEN r.reported_type = 'reply' THEN SUBSTRING(rp.content, 1, 100)
                       END as content_preview,
                       CASE 
                           WHEN r.reported_type = 'post' THEN p.user_id
                           WHEN r.reported_type = 'reply' THEN rp.user_id
                       END as reported_user_id,
                       CASE 
                           WHEN r.reported_type = 'post' THEN u3.username
                           WHEN r.reported_type = 'reply' THEN u4.username
                       END as reported_username
                FROM forum_reports r
                LEFT JOIN users u1 ON r.reporter_id = u1.id
                LEFT JOIN users u2 ON r.admin_id = u2.id
                LEFT JOIN forum_posts p ON r.reported_type = 'post' AND r.reported_id = p.id
                LEFT JOIN forum_replies rp ON r.reported_type = 'reply' AND r.reported_id = rp.id
                LEFT JOIN users u3 ON p.user_id = u3.id
                LEFT JOIN users u4 ON rp.user_id = u4.id
                ORDER BY r.created_at DESC
                LIMIT ?";
        return $db->fetchAll($sql, [$limit]);
    } catch (Exception $e) {
        error_log("Failed to fetch all forum reports: " . $e->getMessage());
        return [];
    }
}

function updateReportStatus($report_id, $status, $admin_id = null, $admin_notes = null) {
    global $db;
    $report_id = (int)$report_id;
    if ($report_id <= 0) {
        return ['success' => false, 'message' => 'Invalid report ID'];
    }
    
    if (!in_array($status, ['pending', 'reviewed', 'dismissed', 'resolved'])) {
        return ['success' => false, 'message' => 'Invalid status'];
    }
    
    try {
        $params = [$status];
        $sql = "UPDATE forum_reports SET status = ?";
        
        if ($admin_id) {
            $sql .= ", admin_id = ?";
            $params[] = (int)$admin_id;
        }
        
        if ($admin_notes !== null) {
            $sql .= ", admin_notes = ?";
            $params[] = $admin_notes;
        }
        
        if ($status !== 'pending') {
            $sql .= ", reviewed_at = NOW()";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $report_id;
        
        $db->query($sql, $params);
        return ['success' => true];
    } catch (Exception $e) {
        error_log("Failed to update report status: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update report'];
    }
}

/**
 * Upload forum PDF (post or reply)
 */
function uploadForumPDF($file, $type = 'post') {
    // Validate file upload
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        ];
        $error_code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        return ['success' => false, 'message' => $error_messages[$error_code] ?? 'Unknown upload error'];
    }
    
    // Get the base directory (project root)
    $base_dir = dirname(dirname(__DIR__));
    $upload_dir = $base_dir . '/ForumBeta/' . ($type === 'post' ? 'uploads/forum/posts/' : 'uploads/forum/replies/');
    
    // Create directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            error_log("Failed to create upload directory: $upload_dir");
            return ['success' => false, 'message' => 'Failed to create upload directory'];
        }
    }
    
    // Check if directory is writable
    if (!is_writable($upload_dir)) {
        error_log("Upload directory is not writable: $upload_dir");
        return ['success' => false, 'message' => 'Upload directory is not writable'];
    }
    
    // Use relative path for database storage (relative to ForumBeta)
    $relative_upload_dir = ($type === 'post' ? 'uploads/forum/posts/' : 'uploads/forum/replies/');
    
    // Check file extension
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($file_extension !== 'pdf') {
        return ['success' => false, 'message' => 'Invalid file type. Only PDF files are allowed.'];
    }
    
    // Check file size (max 10MB)
    $max_size = 10 * 1024 * 1024; // 10MB
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File size exceeds maximum allowed size (10MB)'];
    }
    
    // Generate unique filename
    $filename = uniqid() . '.pdf';
    $file_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        error_log("Failed to move uploaded file from {$file['tmp_name']} to $file_path");
        return ['success' => false, 'message' => 'Failed to save uploaded file'];
    }
    
    // Verify file was moved successfully
    if (!file_exists($file_path)) {
        error_log("File does not exist after move: $file_path");
        return ['success' => false, 'message' => 'File upload failed - file not found after move'];
    }
    
    $pdf_path = $relative_upload_dir . $filename;
    
    return ['success' => true, 'path' => $pdf_path];
}

/**
 * Get all media for a post (images and PDFs)
 */
function getPostMedia($post_id) {
    global $db;
    try {
        $media = $db->fetchAll("SELECT * FROM forum_post_media WHERE post_id = ? ORDER BY sort_order ASC, created_at ASC", [$post_id]);
        return $media ?: [];
    } catch (Exception $e) {
        error_log("Failed to get post media: " . $e->getMessage());
        return [];
    }
}

/**
 * Save media items for a post
 * @param int $post_id Post ID
 * @param array $media_items Array of ['media_type' => 'image'|'pdf', 'file_path' => string, 'sort_order' => int]
 */
function savePostMedia($post_id, $media_items) {
    global $db;
    try {
        $db->beginTransaction();
        
        foreach ($media_items as $item) {
            $db->query("INSERT INTO forum_post_media (post_id, media_type, file_path, sort_order) VALUES (?, ?, ?, ?)",
                      [$post_id, $item['media_type'], $item['file_path'], $item['sort_order']]);
        }
        
        $db->commit();
        return ['success' => true];
    } catch (Exception $e) {
        $db->rollback();
        error_log("Failed to save post media: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save media'];
    }
}

/**
 * Delete media for a post (used when deleting post or updating media)
 */
function deletePostMedia($post_id) {
    global $db;
    try {
        // Get media paths before deleting
        $media = getPostMedia($post_id);
        
        // Delete from database
        $db->query("DELETE FROM forum_post_media WHERE post_id = ?", [$post_id]);
        
        // Delete files from filesystem
        $base_dir = dirname(dirname(__DIR__));
        foreach ($media as $item) {
            $file_path = $base_dir . '/ForumBeta/' . $item['file_path'];
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Failed to delete post media: " . $e->getMessage());
        return false;
    }
}

/**
 * Track forum visitor
 * Prevents duplicate tracking within 15 minutes for the same session/user/page
 */
function trackForumVisitor($user_id = null, $page_url = null) {
    global $db;
    
    try {
        // Get or create session ID
        if (!isset($_SESSION['forum_session_id'])) {
            $_SESSION['forum_session_id'] = bin2hex(random_bytes(16));
        }
        $session_id = $_SESSION['forum_session_id'];
        
        // Get IP address
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip_address = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }
        
        // Get user agent
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        // Detect device type from user agent
        $device_type = detectDeviceType($user_agent);
        
        // Get current page URL (normalize it - remove query params for filter comparison)
        if (!$page_url) {
            $page_url = $_SERVER['REQUEST_URI'] ?? null;
        }
        // Normalize page URL - extract base path for comparison
        $parsed_url = parse_url($page_url);
        $base_page = $parsed_url['path'] ?? $page_url;
        
        $visit_date = date('Y-m-d');
        $visit_datetime = date('Y-m-d H:i:s');
        $fifteen_minutes_ago = date('Y-m-d H:i:s', strtotime('-15 minutes'));
        
        // Check if this session/user already visited this page in the last 15 minutes
        // This prevents spam from refresh or filter changes
        $recent_visit = $db->fetchOne(
            "SELECT id FROM forum_visitor_tracking 
             WHERE session_id = ? 
             AND page_url LIKE ?
             AND visit_datetime >= ?
             ORDER BY visit_datetime DESC LIMIT 1",
            [$session_id, $base_page . '%', $fifteen_minutes_ago]
        );
        
        // If there's a recent visit within 15 minutes, skip tracking
        if ($recent_visit) {
            return false; // Already tracked recently, skip
        }
        
        // For unique visitor tracking: Check if this is the first visit today for this session
        // We'll use a combination of session_id and user_id (if logged in) for uniqueness
        $unique_key = $user_id ? "user_{$user_id}" : "session_{$session_id}";
        
        // Check if this is a unique visitor today (first visit of the day for this session/user)
        $is_unique_today = false;
        $first_visit_today = $db->fetchOne(
            "SELECT id FROM forum_visitor_tracking 
             WHERE visit_date = ? 
             AND (session_id = ? OR (user_id = ? AND user_id IS NOT NULL))
             ORDER BY visit_datetime ASC LIMIT 1",
            [$visit_date, $session_id, $user_id]
        );
        
        // If no visit found for today, this is a unique visitor
        if (!$first_visit_today) {
            $is_unique_today = true;
        }
        
        // Insert visit record
        $db->query(
            "INSERT INTO forum_visitor_tracking 
             (user_id, session_id, ip_address, user_agent, device_type, page_url, visit_date, visit_datetime) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [$user_id, $session_id, $ip_address, $user_agent, $device_type, $page_url, $visit_date, $visit_datetime]
        );
        
        // Update top 10 visitors points (only for logged-in users)
        // Only update if this is a new visit (not a duplicate)
        if ($user_id && $is_unique_today) {
            updateTop10VisitorPoints($user_id, $visit_date);
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Forum visitor tracking error: " . $e->getMessage());
        return false;
    }
}

/**
 * Detect device type from user agent string
 * Returns: 'desktop', 'mobile', 'tablet', or 'unknown'
 */
function detectDeviceType($user_agent = null) {
    if (!$user_agent) {
        return 'unknown';
    }
    
    $user_agent_lower = strtolower($user_agent);
    
    // Check for mobile devices
    $mobile_patterns = [
        'mobile', 'android', 'iphone', 'ipod', 'blackberry', 
        'windows phone', 'opera mini', 'iemobile', 'mobile safari'
    ];
    
    // Check for tablets
    $tablet_patterns = [
        'ipad', 'tablet', 'playbook', 'kindle', 'silk'
    ];
    
    // Check for tablets (Android tablets often have "mobile" in user agent)
    if (preg_match('/android/i', $user_agent_lower) && !preg_match('/mobile/i', $user_agent_lower)) {
        return 'tablet';
    }
    
    // Check tablet patterns
    foreach ($tablet_patterns as $pattern) {
        if (strpos($user_agent_lower, $pattern) !== false) {
            return 'tablet';
        }
    }
    
    // Check mobile patterns
    foreach ($mobile_patterns as $pattern) {
        if (strpos($user_agent_lower, $pattern) !== false) {
            return 'mobile';
        }
    }
    
    // Default to desktop if no mobile/tablet patterns found
    return 'desktop';
}

/**
 * Update top 10 visitor points for a given date
 * This function recalculates points for the entire day
 */
function updateTop10VisitorPoints($user_id, $date) {
    global $db;
    
    try {
        // Check if points have already been calculated for this date today
        // We'll recalculate once per day, but only if it's the current date or if forced
        $last_update = $db->fetchOne(
            "SELECT MAX(updated_at) as last_update FROM forum_visitor_points WHERE points_date = ?",
            [$date]
        );
        
        // Only recalculate if it's today and hasn't been updated in the last hour
        // This prevents excessive recalculations while still keeping data fresh
        $should_recalculate = true;
        if ($last_update && $last_update['last_update']) {
            $last_update_time = strtotime($last_update['last_update']);
            $one_hour_ago = time() - 3600;
            if ($last_update_time > $one_hour_ago && $date === date('Y-m-d')) {
                $should_recalculate = false;
            }
        }
        
        if (!$should_recalculate) {
            return true; // Already updated recently
        }
        
        // Get top 10 visitors for this date (by visit count)
        $top_visitors = $db->fetchAll(
            "SELECT user_id, COUNT(*) as visit_count
             FROM forum_visitor_tracking
             WHERE user_id IS NOT NULL AND visit_date = ?
             GROUP BY user_id
             ORDER BY visit_count DESC
             LIMIT 10",
            [$date]
        );
        
        // Clear existing points for this date
        $db->query("DELETE FROM forum_visitor_points WHERE points_date = ?", [$date]);
        
        // Award points to top 10
        foreach ($top_visitors as $index => $visitor) {
            $rank = $index + 1;
            $db->query(
                "INSERT INTO forum_visitor_points 
                 (user_id, points_date, points, rank_position, total_visits) 
                 VALUES (?, ?, 1, ?, ?)",
                [
                    $visitor['user_id'], 
                    $date, 
                    $rank, 
                    $visitor['visit_count']
                ]
            );
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Update top 10 visitor points error: " . $e->getMessage());
        return false;
    }
}

