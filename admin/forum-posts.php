<?php
require_once '../config/config.php';
require_once '../ForumBeta/includes/forum_functions.php';
require_login(['admin', 'forum_moderator']);

$user_id = $_SESSION['user_id'];
$page_title = 'Forum Posts Moderation';
$additional_css = [];

// Ensure forum_ads table has level_ids and show_to_guests columns
try {
    global $db;
    // Check if level_ids column exists
    $columns = $db->fetchAll("SHOW COLUMNS FROM forum_ads LIKE 'level_ids'");
    if (empty($columns)) {
        $db->query("ALTER TABLE forum_ads ADD COLUMN level_ids TEXT DEFAULT NULL COMMENT 'JSON array of level IDs, NULL means all levels'");
    }
    // Check if show_to_guests column exists
    $columns = $db->fetchAll("SHOW COLUMNS FROM forum_ads LIKE 'show_to_guests'");
    if (empty($columns)) {
        $db->query("ALTER TABLE forum_ads ADD COLUMN show_to_guests TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Show ad to guests (non-logged-in users)'");
    }
} catch (Exception $e) {
    // Columns might already exist, ignore error
    error_log("Forum ads table update: " . $e->getMessage());
}

$error_message = '';
$success_message = '';
$ads_redirect_anchor = '#ads-management';
$reports_redirect_anchor = '#reports-management';

// Handle report status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_action'])) {
    $report_action = $_POST['report_action'];
    $report_id = (int)($_POST['report_id'] ?? 0);
    $admin_notes = trim($_POST['admin_notes'] ?? '');
    
    if ($report_id <= 0) {
        $error_message = 'Invalid report ID';
    } else {
        $status = '';
        switch ($report_action) {
            case 'dismiss':
                $status = 'dismissed';
                break;
            case 'resolve':
                $status = 'resolved';
                break;
            case 'review':
                $status = 'reviewed';
                break;
            default:
                $error_message = 'Invalid action';
        }
        
        if ($status) {
            $result = updateReportStatus($report_id, $status, $user_id, $admin_notes ?: null);
            if ($result['success']) {
                $success_message = 'Report status updated successfully';
            } else {
                $error_message = $result['message'] ?? 'Failed to update report';
            }
        }
    }
    
    if ($error_message || $success_message) {
        $section_param = isset($_GET['section']) ? 'section=' . urlencode($_GET['section']) . '&' : '';
        header('Location: forum-posts.php?' . $section_param . ($error_message ? 'reports_err=' . urlencode($error_message) : 'reports_msg=updated') . $reports_redirect_anchor);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ads_action'])) {
    $ads_action = $_POST['ads_action'];
    $redirect_params = $_GET;
    unset($redirect_params['ads_msg'], $redirect_params['ads_err']);
    
    $addMessageAndRedirect = function(array $params) use ($redirect_params, $ads_redirect_anchor) {
        $merged = array_merge($redirect_params, $params);
        $query = http_build_query($merged);
        $location = 'forum-posts.php' . ($query ? ('?' . $query) : '') . $ads_redirect_anchor;
        header('Location: ' . $location);
        exit();
    };
    
    switch ($ads_action) {
        case 'create':
            $image_url = trim($_POST['ads_image_url'] ?? '');
            $link_url = trim($_POST['ads_link_url'] ?? '');
            $display_order = (int)($_POST['ads_display_order'] ?? 0);
            $is_active = isset($_POST['ads_is_active']) ? 1 : 0;
            
            // Handle level_ids - if empty or "all", set to NULL (all levels)
            $level_ids = null;
            if (isset($_POST['ads_level_ids']) && is_array($_POST['ads_level_ids']) && !empty($_POST['ads_level_ids'])) {
                $level_ids_array = array_filter(array_map('intval', $_POST['ads_level_ids']));
                if (!empty($level_ids_array)) {
                    $level_ids = json_encode($level_ids_array);
                }
            }
            
            // Handle show_to_guests
            $show_to_guests = isset($_POST['ads_show_to_guests']) ? 1 : 0;
            
            // Handle image upload
            if (isset($_FILES['ads_image_file']) && $_FILES['ads_image_file']['error'] === UPLOAD_ERR_OK) {
                $upload_result = upload_admin_image($_FILES['ads_image_file'], 'ads');
                if ($upload_result['success']) {
                    $image_url = $upload_result['path'];
                } else {
                    $addMessageAndRedirect(['ads_err' => $upload_result['message'] ?? 'Failed to upload image.']);
                }
            }
            
            if ($image_url === '') {
                $addMessageAndRedirect(['ads_err' => 'Image is required. Please upload an image file.']);
            }
            
            $result = createForumAd($image_url, $link_url !== '' ? $link_url : null, $is_active, $display_order, $level_ids, $show_to_guests);
            if (!empty($result['success'])) {
                $addMessageAndRedirect(['ads_msg' => 'created']);
            } else {
                $addMessageAndRedirect(['ads_err' => $result['message'] ?? 'Failed to create ad.']);
            }
            break;
        
        case 'update':
            $ad_id = (int)($_POST['ad_id'] ?? 0);
            $image_url = trim($_POST['ads_image_url'] ?? '');
            $link_url = trim($_POST['ads_link_url'] ?? '');
            $display_order = isset($_POST['ads_display_order']) ? (int)$_POST['ads_display_order'] : 0;
            $is_active = isset($_POST['ads_is_active']) ? 1 : 0;
            
            // Handle level_ids - if empty or "all", set to NULL (all levels)
            $level_ids = null;
            if (isset($_POST['ads_level_ids']) && is_array($_POST['ads_level_ids']) && !empty($_POST['ads_level_ids'])) {
                $level_ids_array = array_filter(array_map('intval', $_POST['ads_level_ids']));
                if (!empty($level_ids_array)) {
                    $level_ids = json_encode($level_ids_array);
                }
            }
            
            // Handle show_to_guests
            $show_to_guests = isset($_POST['ads_show_to_guests']) ? 1 : 0;
            
            // Handle image upload
            if (isset($_FILES['ads_image_file']) && $_FILES['ads_image_file']['error'] === UPLOAD_ERR_OK) {
                $upload_result = upload_admin_image($_FILES['ads_image_file'], 'ads');
                if ($upload_result['success']) {
                    // Delete old image if it exists and is a local file
                    if (!empty($image_url) && strpos($image_url, 'assets/images/') === 0) {
                        $old_path = '../' . $image_url;
                        if (file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }
                    $image_url = $upload_result['path'];
                } else {
                    $addMessageAndRedirect(['ads_err' => $upload_result['message'] ?? 'Failed to upload image.']);
                }
            }
            
            if ($ad_id <= 0) {
                $addMessageAndRedirect(['ads_err' => 'Invalid advertisement selected.']);
            }
            if ($image_url === '') {
                $addMessageAndRedirect(['ads_err' => 'Image is required. Please upload an image file.']);
            }
            
            $data = [
                'image_url' => $image_url,
                'is_active' => $is_active,
                'display_order' => $display_order,
                'link_url' => $link_url !== '' ? $link_url : null,
                'level_ids' => $level_ids,
                'show_to_guests' => $show_to_guests
            ];
            
            $result = updateForumAd($ad_id, $data);
            if (!empty($result['success'])) {
                $addMessageAndRedirect(['ads_msg' => 'updated']);
            } else {
                $addMessageAndRedirect(['ads_err' => $result['message'] ?? 'Failed to update ad.']);
            }
            break;
        
        case 'delete':
            $ad_id = (int)($_POST['ad_id'] ?? 0);
            if ($ad_id <= 0) {
                $addMessageAndRedirect(['ads_err' => 'Invalid advertisement selected.']);
            }
            $result = deleteForumAd($ad_id);
            if (!empty($result['success'])) {
                $addMessageAndRedirect(['ads_msg' => 'deleted']);
            } else {
                $addMessageAndRedirect(['ads_err' => $result['message'] ?? 'Failed to delete ad.']);
            }
            break;
        
        default:
            $addMessageAndRedirect(['ads_err' => 'Unknown ads action.']);
    }
}

// Handle post approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && !isset($_POST['bulk_action'])) {
    $post_id = (int)($_POST['post_id'] ?? 0);
    $action = $_POST['action']; // 'approve' or 'reject'
    $reason = sanitize_input($_POST['reason'] ?? '');
    $current_filter = $_POST['current_filter'] ?? $_GET['filter'] ?? 'pending';
    
    if ($post_id > 0 && in_array($action, ['approve', 'reject'])) {
        try {
            global $db;
            
            $status = $action === 'approve' ? 'approved' : 'rejected';
            
            try {
                $db->beginTransaction();
                
                // Get post owner before updating
                $post = $db->fetchOne("SELECT user_id FROM forum_posts WHERE id = ?", [$post_id]);
                
                // Update post status
                $db->query("UPDATE forum_posts SET status = ?, updated_at = NOW() WHERE id = ?", [$status, $post_id]);
                
                // Log approval/rejection
                $db->query("INSERT INTO forum_post_approvals (post_id, admin_id, action, reason) VALUES (?, ?, ?, ?)", 
                           [$post_id, $user_id, $status, $reason]);
                
                // Create notification for post owner
                if ($post && function_exists('createNotification')) {
                    $notification_type = $action === 'approve' ? 'post_approved' : 'post_rejected';
                    createNotification(
                        $post['user_id'],
                        $notification_type,
                        $post_id,
                        'post',
                        $action === 'approve' ? 'Your post has been approved' : 'Your post has been rejected'
                    );
                }
                
                $db->commit();
                
                // Redirect to prevent form resubmission
                $section_param = isset($_GET['section']) ? 'section=' . urlencode($_GET['section']) . '&' : '';
                header('Location: forum-posts.php?' . $section_param . 'filter=' . urlencode($current_filter) . '&message=post_' . $action . 'd');
                exit();
            } catch (Exception $e) {
                try {
                    $db->rollback();
                } catch (Exception $rollback_error) {
                    // Ignore rollback errors
                }
                throw $e;
            }
        } catch (Exception $e) {
            $error_message = 'Failed to update post status: ' . $e->getMessage();
            error_log("Post moderation error: " . $e->getMessage());
        }
    }
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $bulk_action = $_POST['bulk_action'] ?? '';
    $post_ids = $_POST['post_ids'] ?? [];
    
    // Validate bulk action
    if (empty($bulk_action) || !in_array($bulk_action, ['approve', 'reject', 'delete'])) {
        $error_message = 'Invalid bulk action selected.';
    } elseif (empty($post_ids)) {
        $error_message = 'Please select at least one post.';
    } else {
        // Ensure post_ids is an array
        if (!is_array($post_ids)) {
            $post_ids = [$post_ids];
        }
        
        // Filter and validate post IDs
        $post_ids = array_filter(array_map('intval', $post_ids));
        
        if (empty($post_ids)) {
            $error_message = 'No valid posts selected.';
        } else {
            try {
                global $db;
                $current_filter = $_POST['current_filter'] ?? $_GET['filter'] ?? 'pending';
                $transaction_started = false;
                
                try {
                    $db->beginTransaction();
                    $transaction_started = true;
                    
                    $placeholders = implode(',', array_fill(0, count($post_ids), '?'));
                    
                    if ($bulk_action === 'delete') {
                        // Delete posts (cascade will handle related records)
                        $db->query("DELETE FROM forum_posts WHERE id IN ($placeholders)", $post_ids);
                        $affected = count($post_ids);
                    } else {
                        // Get post owners before updating
                        $posts = $db->fetchAll("SELECT id, user_id FROM forum_posts WHERE id IN ($placeholders)", $post_ids);
                        
                        // Update post status
                        $status = $bulk_action === 'approve' ? 'approved' : 'rejected';
                        $db->query("UPDATE forum_posts SET status = ?, updated_at = NOW() WHERE id IN ($placeholders)", 
                                   array_merge([$status], $post_ids));
                        
                        // Log approvals/rejections in batch (more efficient)
                        $approval_values = [];
                        $approval_params = [];
                        foreach ($post_ids as $pid) {
                            $approval_values[] = "(?, ?, ?)";
                            $approval_params[] = $pid;
                            $approval_params[] = $user_id;
                            $approval_params[] = $status;
                        }
                        
                        if (!empty($approval_values)) {
                            $approval_sql = "INSERT INTO forum_post_approvals (post_id, admin_id, action) VALUES " . 
                                          implode(', ', $approval_values) . 
                                          " ON DUPLICATE KEY UPDATE action = VALUES(action), created_at = NOW()";
                            $db->query($approval_sql, $approval_params);
                        }
                        
                        // Create notifications for post owners
                        if (function_exists('createNotification')) {
                            $notification_type = $bulk_action === 'approve' ? 'post_approved' : 'post_rejected';
                            foreach ($posts as $post) {
                                createNotification(
                                    $post['user_id'],
                                    $notification_type,
                                    $post['id'],
                                    'post',
                                    $bulk_action === 'approve' ? 'Your post has been approved' : 'Your post has been rejected'
                                );
                            }
                        }
                        
                        $affected = count($post_ids);
                    }
                    
                    $db->commit();
                    
                    // Redirect to prevent form resubmission
                    $section_param = isset($_GET['section']) ? 'section=' . urlencode($_GET['section']) . '&' : '';
                    header('Location: forum-posts.php?' . $section_param . 'filter=' . urlencode($current_filter) . '&message=bulk_' . $bulk_action);
                    exit();
                } catch (Exception $e) {
                    if ($transaction_started) {
                        try {
                            $db->rollback();
                        } catch (Exception $rollback_error) {
                            // Ignore rollback errors
                        }
                    }
                    throw $e;
                }
            } catch (Exception $e) {
                $error_message = 'Failed to perform bulk action: ' . $e->getMessage();
                error_log("Bulk moderation error: " . $e->getMessage());
                error_log("Stack trace: " . $e->getTraceAsString());
            }
        }
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'pending'; // pending, approved, rejected, all

// Get counts for filter badges
try {
    $pending_count = $db->fetchOne("SELECT COUNT(*) as count FROM forum_posts WHERE status = 'pending'")['count'];
    $approved_count = $db->fetchOne("SELECT COUNT(*) as count FROM forum_posts WHERE status = 'approved'")['count'];
    $rejected_count = $db->fetchOne("SELECT COUNT(*) as count FROM forum_posts WHERE status = 'rejected'")['count'];
    $all_count = $db->fetchOne("SELECT COUNT(*) as count FROM forum_posts")['count'];
} catch (Exception $e) {
    $pending_count = 0;
    $approved_count = 0;
    $rejected_count = 0;
    $all_count = 0;
    error_log("Failed to get post counts: " . $e->getMessage());
}

// Build query
$where_clause = "1=1";
$params = [];

if ($filter !== 'all') {
    $where_clause = "fp.status = ?";
    $params[] = $filter;
}

// Get posts
try {
    $posts = $db->fetchAll("SELECT fp.*, 
                                   u.full_name as author_name, 
                                   u.username as author_username,
                                   u.email as author_email,
                                   s.name as material_name,
                                   ch.name as chapter_name,
                                   l.name as level_name,
                                   (SELECT COUNT(*) FROM forum_replies WHERE post_id = fp.id) as replies_count,
                                   (SELECT COUNT(*) FROM forum_post_upvotes WHERE post_id = fp.id) as upvotes_count
                            FROM forum_posts fp
                            JOIN users u ON fp.user_id = u.id
                            LEFT JOIN subjects s ON fp.material_id = s.id
                            LEFT JOIN chapters ch ON fp.chapter_id = ch.id
                            LEFT JOIN levels l ON s.level_id = l.id
                            WHERE $where_clause
                            ORDER BY fp.created_at DESC", $params);
    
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
} catch (Exception $e) {
    $posts = [];
    error_log("Failed to fetch forum posts: " . $e->getMessage());
}

$all_ads = getAllForumAds();

// Get all levels for level selection
try {
    $all_levels = $db->fetchAll("SELECT id, name FROM levels WHERE is_active = 1 ORDER BY order_index ASC, name ASC");
} catch (Exception $e) {
    $all_levels = [];
    error_log("Failed to fetch levels: " . $e->getMessage());
}

include 'includes/admin-header.php';
?>

<style>
    /* Shadcn-inspired Modern Forum Moderation Styles */
    .forum-moderation {
        padding: 2rem;
        width: 100%;
        max-width: 100%;
        margin: 0;
        min-height: 100vh;
    }

    /* Scroll to top smooth */
    html {
        scroll-behavior: smooth;
    }

    .page-header {
        margin-bottom: 2rem;
    }

    .page-header h1 {
        font-size: 1.875rem;
        font-weight: 700;
        color: var(--gray-900);
        margin: 0;
    }

    /* Alert Components - Shadcn Style */
    .alert {
        padding: 1rem 1.25rem;
        border-radius: 0.5rem;
        margin-bottom: 1.5rem;
        border: 1px solid;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .alert-success {
        background-color: #f0fdf4;
        border-color: #bbf7d0;
        color: #166534;
    }

    .alert-danger {
        background-color: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    .alert-info {
        background-color: #eff6ff;
        border-color: #bfdbfe;
        color: #1e40af;
    }

    .alert i {
        font-size: 1.125rem;
    }

    /* Tabs Component - Shadcn Style */
    .tabs-container {
        margin-bottom: 0;
        border-bottom: 1px solid var(--gray-200);
    }

    .tabs-list {
        display: flex;
        gap: 0.5rem;
        margin-bottom: -1px;
        overflow-x: auto;
    }

    .tabs-trigger {
        padding: 0.75rem 1.25rem;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--gray-600);
        background: transparent;
        border: none;
        border-bottom: 2px solid transparent;
        cursor: pointer;
        transition: all 0.2s;
        white-space: nowrap;
        position: relative;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
    }

    .tabs-trigger:hover {
        color: var(--gray-900);
    }

    .tabs-trigger.active {
        color: var(--gray-900);
        border-bottom-color: var(--primary-500);
    }

    /* Main Section Tabs */
    .main-tabs-container {
        margin-bottom: 2rem;
    }

    .main-tabs-list {
        display: flex;
        gap: 0.5rem;
        border-bottom: 2px solid var(--gray-200);
        margin-bottom: 2rem;
    }

    .main-tabs-trigger {
        padding: 0.875rem 1.5rem;
        font-size: 0.9375rem;
        font-weight: 500;
        color: var(--gray-600);
        background: transparent;
        border: none;
        border-bottom: 3px solid transparent;
        cursor: pointer;
        transition: all 0.2s;
        white-space: nowrap;
        position: relative;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: -2px;
    }

    .main-tabs-trigger:hover {
        color: var(--gray-900);
        background: var(--gray-50);
    }

    .main-tabs-trigger.active {
        color: var(--primary-600);
        border-bottom-color: var(--primary-500);
        background: var(--gray-50);
    }

    .main-tabs-trigger .badge {
        padding: 0.125rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        background: var(--gray-200);
        color: var(--gray-700);
    }

    .main-tabs-trigger.active .badge {
        background: var(--primary-100);
        color: var(--primary-700);
    }

    /* Tab Content */
    .tab-content {
        display: none !important;
    }

    .tab-content.active {
        display: block !important;
    }

    .tabs-trigger .badge {
        padding: 0.125rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        background: var(--gray-200);
        color: var(--gray-700);
    }

    .tabs-trigger.active .badge {
        background: var(--primary-100);
        color: var(--primary-700);
    }

    /* Badge Component - Shadcn Style */
    .badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1;
    }
    
    .badge-pending {
        background-color: #fef3c7;
        color: #92400e;
    }
    
    .badge-approved {
        background-color: #d1fae5;
        color: #065f46;
    }
    
    .badge-rejected {
        background-color: #fee2e2;
        color: #991b1b;
    }
    
    .badge-post {
        background-color: #dbeafe;
        color: #1e40af;
    }

    .badge-comment {
        background-color: #e9d5ff;
        color: #6b21a8;
    }

    /* Card Component - Shadcn Style */
    .card {
        background: white;
        border: 1px solid var(--gray-200);
        border-radius: 0.75rem;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        margin-bottom: 1.5rem;
        transition: all 0.2s;
    }

    .card:hover {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        border-color: var(--gray-300);
    }

    .card-header {
        padding: 1.5rem;
        border-bottom: 1px solid var(--gray-200);
    }

    .card-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--gray-900);
        margin: 0 0 0.5rem 0;
    }

    .card-description {
        font-size: 0.875rem;
        color: var(--gray-600);
        margin: 0;
    }

    .card-content {
        padding: 1.5rem;
    }

    .card-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid var(--gray-200);
        background: var(--gray-50);
    }

    /* Post Card */
    .post-card {
        background: white;
        border: 1px solid var(--gray-200);
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-bottom: 1rem;
        transition: all 0.2s;
        width: 100%;
        max-width: 100%;
    }

    .post-card:hover {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        border-color: var(--gray-300);
    }

    .post-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
        gap: 1rem;
    }

    .post-card-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--gray-900);
        margin: 0 0 0.5rem 0;
    }

    .post-card-meta {
        font-size: 0.875rem;
        color: var(--gray-600);
        line-height: 1.6;
        margin-bottom: 0.5rem;
    }

    .post-card-meta strong {
        color: var(--gray-900);
        font-weight: 500;
    }

    .post-card-content {
        color: var(--gray-700);
        line-height: 1.6;
        white-space: pre-wrap;
        margin-bottom: 1rem;
    }

    .post-card-actions {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--gray-200);
    }

    .post-checkbox-wrapper {
        display: flex;
        align-items: flex-start;
        padding-top: 0.25rem;
    }

    .post-checkbox {
        width: 1.125rem;
        height: 1.125rem;
        cursor: pointer;
        accent-color: var(--primary-500);
    }

    /* Bulk Actions */
    .bulk-actions-bar {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        background: var(--gray-50);
        border: 1px solid var(--gray-200);
        border-radius: 0.5rem;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
    }
    
    .bulk-actions-bar select {
        padding: 0.5rem 0.75rem;
        border: 1px solid var(--gray-300);
        border-radius: 0.375rem;
        background: white;
        font-size: 0.875rem;
        cursor: pointer;
        min-width: 150px;
    }

    .bulk-actions-bar select:focus {
        outline: none;
        border-color: var(--primary-500);
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .bulk-actions-bar label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
        cursor: pointer;
        user-select: none;
    }
    
    .bulk-actions-bar input[type="checkbox"] {
        width: 1rem;
        height: 1rem;
        cursor: pointer;
        accent-color: var(--primary-500);
    }

    /* Button Styles */
    .btn {
        padding: 0.5rem 1rem;
        border-radius: 0.375rem;
        font-size: 0.875rem;
        font-weight: 500;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-sm {
        padding: 0.375rem 0.75rem;
        font-size: 0.8125rem;
    }

    .btn-primary {
        background-color: var(--primary-500);
        color: white;
    }

    .btn-primary:hover {
        background-color: var(--primary-600);
    }

    .btn-success {
        background-color: #10b981;
        color: white;
    }

    .btn-success:hover {
        background-color: #059669;
    }

    .btn-danger {
        background-color: #ef4444;
        color: white;
    }

    .btn-danger:hover {
        background-color: #dc2626;
    }

    .btn-info {
        background-color: #3b82f6;
        color: white;
    }

    .btn-info:hover {
        background-color: #2563eb;
    }

    .btn-warning {
        background-color: #f59e0b;
        color: white;
    }

    .btn-warning:hover {
        background-color: #d97706;
    }

    .btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    
    /* Form Styles */
    .form-group {
        margin-bottom: 1rem;
    }

    .form-label {
        display: block;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--gray-700);
        margin-bottom: 0.5rem;
    }

    .form-input {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border: 1px solid var(--gray-300);
        border-radius: 0.375rem;
        font-size: 0.875rem;
        transition: all 0.2s;
    }

    .form-input:focus {
        outline: none;
        border-color: var(--primary-500);
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .form-checkbox {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .form-checkbox input[type="checkbox"] {
        width: 1rem;
        height: 1rem;
        accent-color: var(--primary-500);
    }

    /* Image Carousel */
    .forum-image-carousel {
        position: relative;
        margin: 1rem 0;
        border-radius: 0.5rem;
        overflow: hidden;
    }

    .forum-image-carousel-wrapper {
        position: relative;
    }

    .forum-image-carousel-track {
        display: flex;
        transition: transform 0.3s ease;
    }

    .forum-image-carousel-slide {
        min-width: 100%;
        flex-shrink: 0;
    }

    .forum-image-carousel-slide img {
        width: 100%;
        max-width: 100%;
        max-height: 600px;
        height: auto;
        object-fit: contain;
        border-radius: 0.5rem;
        cursor: pointer;
    }

    .forum-image-carousel-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(0, 0, 0, 0.5);
        color: white;
        border: none;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
        z-index: 10;
    }

    .forum-image-carousel-nav:hover {
        background: rgba(0, 0, 0, 0.7);
    }

    .forum-image-carousel-nav.prev {
        left: 0.5rem;
    }

    .forum-image-carousel-nav.next {
        right: 0.5rem;
    }

    .forum-image-carousel-nav:disabled {
        opacity: 0.3;
        cursor: not-allowed;
    }

    .forum-image-carousel-counter {
        display: flex;
        gap: 0.5rem;
        justify-content: center;
        margin-top: 0.75rem;
    }

    .forum-image-carousel-dot {
        width: 0.5rem;
        height: 0.5rem;
        border-radius: 50%;
        background: var(--gray-300);
        cursor: pointer;
        transition: all 0.2s;
    }

    .forum-image-carousel-dot.active {
        background: var(--primary-500);
        width: 1.5rem;
        border-radius: 9999px;
    }

    /* Reports Section */
    .report-card {
        background: white;
        border: 1px solid var(--gray-200);
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-bottom: 1rem;
    }

    .report-header {
        margin-bottom: 1rem;
    }

    .report-badges {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
        flex-wrap: wrap;
    }

    .report-meta {
        font-size: 0.875rem;
        color: var(--gray-600);
        line-height: 1.6;
    }
    
    .report-content-section {
        margin-top: 1rem;
        padding: 0.75rem;
        background: var(--gray-50);
        border-radius: 0.5rem;
        border-left: 3px solid;
    }

    .report-content-section.reason {
        border-left-color: #f59e0b;
    }

    .report-content-section.preview {
        border-left-color: #3b82f6;
    }

    .report-content-section strong {
        display: block;
        margin-bottom: 0.5rem;
        color: var(--gray-900);
        font-size: 0.875rem;
    }
    
    .report-content-section p,
    .report-content-section div {
        font-size: 0.875rem;
        color: var(--gray-700);
        margin: 0;
        white-space: pre-wrap;
    }

    .report-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
        flex-wrap: wrap;
    }
    
    /* Ads Section */
    .ads-form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 1rem;
    }

    .ads-item {
        background: var(--gray-50);
        border: 1px solid var(--gray-200);
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-bottom: 1rem;
    }

    .ads-preview {
        margin-bottom: 1rem;
        text-align: center;
    }

    .ads-preview img {
        max-width: 100%;
        width: 100%;
        max-height: 500px;
        height: auto;
        object-fit: contain;
        border-radius: 0.5rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--gray-600);
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .empty-state p {
        font-size: 1rem;
        margin: 0;
    }
</style>

<div class="forum-moderation">
    <div class="page-header">
        <h1>Forum Posts Moderation</h1>
    </div>
    
    <?php
    // Handle success messages from redirects
    if (isset($_GET['message'])) {
        $messages = [
            'post_approved' => ['type' => 'success', 'text' => 'Post approved successfully!'],
            'post_rejected' => ['type' => 'success', 'text' => 'Post rejected successfully!'],
            'bulk_approve' => ['type' => 'success', 'text' => 'Posts approved successfully!'],
            'bulk_reject' => ['type' => 'success', 'text' => 'Posts rejected successfully!'],
            'bulk_delete' => ['type' => 'success', 'text' => 'Posts deleted successfully!']
        ];
        if (isset($messages[$_GET['message']])) {
            $success_message = $messages[$_GET['message']]['text'];
        }
    }
    ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($error_message); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo htmlspecialchars($success_message); ?></span>
        </div>
    <?php endif; ?>
    
    <?php
    $ads_success_map = [
        'created' => 'Advertisement created successfully.',
        'updated' => 'Advertisement updated successfully.',
        'deleted' => 'Advertisement deleted successfully.'
    ];
    ?>
    <?php if (isset($_GET['ads_msg']) && isset($ads_success_map[$_GET['ads_msg']])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo htmlspecialchars($ads_success_map[$_GET['ads_msg']]); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['ads_err'])): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($_GET['ads_err']); ?></span>
        </div>
    <?php endif; ?>

    <!-- Main Section Tabs -->
    <?php
    $active_section = $_GET['section'] ?? 'posts';
    $sections = ['posts', 'reports', 'ads'];
    if (!in_array($active_section, $sections)) {
        $active_section = 'posts';
    }
    ?>

    <div class="main-tabs-container">
        <div class="main-tabs-list">
            <button type="button" class="main-tabs-trigger <?php echo $active_section === 'posts' ? 'active' : ''; ?>" 
                    onclick="switchSection('posts')" 
                    data-section="posts">
                <i class="fas fa-comments"></i> Posts
                <span class="badge"><?php echo $all_count; ?></span>
            </button>
            <button type="button" class="main-tabs-trigger <?php echo $active_section === 'reports' ? 'active' : ''; ?>" 
                    onclick="switchSection('reports')" 
                    data-section="reports">
                <i class="fas fa-flag"></i> Reports
                <?php
                $reports_count = 0;
                try {
                    $reports_count = $db->fetchOne("SELECT COUNT(*) as count FROM forum_reports WHERE status = 'pending'")['count'];
                } catch (Exception $e) {
                    $reports_count = 0;
                }
                ?>
                <?php if ($reports_count > 0): ?>
                    <span class="badge"><?php echo $reports_count; ?></span>
                <?php endif; ?>
            </button>
            <button type="button" class="main-tabs-trigger <?php echo $active_section === 'ads' ? 'active' : ''; ?>" 
                    onclick="switchSection('ads')" 
                    data-section="ads">
                <i class="fas fa-image"></i> Advertisements
                <span class="badge"><?php echo count($all_ads); ?></span>
            </button>
        </div>
    </div>

    <!-- Posts Section -->
    <div class="tab-content <?php echo $active_section === 'posts' ? 'active' : ''; ?>" id="tab-posts">
        <div class="card">
            <div class="card-content" style="padding-bottom: 0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <div class="tabs-container" style="flex: 1;">
                        <div class="tabs-list">
                        <a href="?section=posts&filter=pending" class="tabs-trigger <?php echo $filter === 'pending' ? 'active' : ''; ?>">
                            Pending
                            <?php if ($pending_count > 0): ?>
                                <span class="badge"><?php echo $pending_count; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="?section=posts&filter=approved" class="tabs-trigger <?php echo $filter === 'approved' ? 'active' : ''; ?>">
                            Approved
                            <span class="badge"><?php echo $approved_count; ?></span>
                        </a>
                        <a href="?section=posts&filter=rejected" class="tabs-trigger <?php echo $filter === 'rejected' ? 'active' : ''; ?>">
                            Rejected
                            <span class="badge"><?php echo $rejected_count; ?></span>
                        </a>
                        <a href="?section=posts&filter=all" class="tabs-trigger <?php echo $filter === 'all' ? 'active' : ''; ?>">
                            All Posts
                            <span class="badge"><?php echo $all_count; ?></span>
                        </a>
                        </div>
                    </div>
                    <button type="button" onclick="openCreatePostModal()" class="btn btn-primary" style="margin-left: 1rem; white-space: nowrap;">
                        <i class="fas fa-plus"></i> Create Post
                    </button>
                </div>
            </div>
            <div class="card-content">
    <!-- Bulk Actions -->
    <?php if (!empty($posts)): ?>
        <form method="POST" id="bulkActionForm" onsubmit="return validateBulkAction();">
            <input type="hidden" name="current_filter" value="<?php echo htmlspecialchars($filter); ?>">
                    <div class="bulk-actions-bar">
                        <label>
                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                            Select All
                        </label>
                <select name="bulk_action" id="bulkActionSelect" required>
                    <option value="">Bulk Actions</option>
                    <option value="approve">Approve Selected</option>
                    <option value="reject">Reject Selected</option>
                    <option value="delete">Delete Selected</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm" id="bulkActionBtn" disabled>Apply</button>
                        <span id="bulkActionMessage" style="color: #ef4444; font-size: 0.875rem; display: none;"></span>
            </div>
    <?php endif; ?>
    
    <!-- Posts List -->
    <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No posts found.</p>
        </div>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
                    <div class="post-card">
                        <div class="post-card-header">
                            <div style="flex: 1;">
                                <h3 class="post-card-title">
                            <?php echo htmlspecialchars($post['title']); ?>
                                </h3>
                                <div class="post-card-meta">
                            <strong>Author:</strong> <?php echo htmlspecialchars($post['author_name']); ?> 
                            (<?php echo htmlspecialchars($post['author_email']); ?>)
                            <br>
                            <strong>Posted:</strong> <?php echo date('M j, Y g:i A', strtotime($post['created_at'])); ?>
                            <?php if ($post['material_name']): ?>
                                        <br>
                                <strong>Material:</strong> <?php echo htmlspecialchars($post['material_name']); ?>
                                <?php if ($post['chapter_name']): ?>
                                    • <?php echo htmlspecialchars($post['chapter_name']); ?>
                                <?php endif; ?>
                            <?php endif; ?>
                                    <br>
                            <strong>Upvotes:</strong> <?php echo $post['upvotes_count']; ?> | 
                            <strong>Replies:</strong> <?php echo $post['replies_count']; ?>
                        </div>
                            </div>
                            <div style="display: flex; align-items: flex-start; gap: 1rem;">
                                <span class="badge badge-<?php echo $post['status']; ?>">
                            <?php echo ucfirst($post['status']); ?>
                        </span>
                                <div class="post-checkbox-wrapper">
                                    <input type="checkbox" name="post_ids[]" value="<?php echo $post['id']; ?>" class="post-checkbox" onchange="updateBulkActionButton()">
                    </div>
                    </div>
                </div>
                
                <?php if ($post['content']): ?>
                            <div class="post-card-content">
                        <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($post['images'])): ?>
                            <div class="forum-post-media-container">
                        <div class="forum-image-carousel" id="adminPostImageCarousel-<?php echo $post['id']; ?>">
                                <div class="forum-image-carousel-wrapper">
                                    <div class="forum-image-carousel-track">
                                        <?php foreach ($post['images'] as $index => $image): ?>
                                            <div class="forum-image-carousel-slide">
                                                <img src="../ForumBeta/<?php echo htmlspecialchars($image['file_path']); ?>" 
                                                     alt="Post image <?php echo $index + 1; ?>" 
                                                     onclick="window.open(this.src, '_blank')"
                                                     title="Click to view full size"
                                                     onerror="this.onerror=null; this.style.display='none';"
                                                     loading="lazy">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if (count($post['images']) > 1): ?>
                                            <button type="button" class="forum-image-carousel-nav prev" 
                                                onclick="adminCarouselPrev(<?php echo $post['id']; ?>)"
                                                aria-label="Previous image">
                                            <i class="fas fa-chevron-left"></i>
                                        </button>
                                            <button type="button" class="forum-image-carousel-nav next" 
                                                onclick="adminCarouselNext(<?php echo $post['id']; ?>)"
                                                aria-label="Next image">
                                            <i class="fas fa-chevron-right"></i>
                                        </button>
                                        <div class="forum-image-carousel-counter" id="adminCarouselCounter-<?php echo $post['id']; ?>">
                                            <?php for ($i = 0; $i < count($post['images']); $i++): ?>
                                                <div class="forum-image-carousel-dot <?php echo $i === 0 ? 'active' : ''; ?>" 
                                                     data-index="<?php echo $i; ?>"
                                                     onclick="adminCarouselGoTo(<?php echo $post['id']; ?>, <?php echo $i; ?>, event);"></div>
                                            <?php endfor; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                    </div>
                <?php endif; ?>
                
                        <div class="post-card-actions">
                    <?php if ($post['pdf']): ?>
                        <a href="../ForumBeta/<?php echo htmlspecialchars($post['pdf']['file_path']); ?>" 
                           target="_blank" 
                                   class="btn btn-danger btn-sm">
                            <i class="fas fa-file-pdf"></i> View PDF
                        </a>
                    <?php endif; ?>
                    <?php if ($post['status'] !== 'approved'): ?>
                        <button type="button" class="btn btn-success btn-sm" onclick="approvePost(<?php echo $post['id']; ?>, '<?php echo htmlspecialchars($filter); ?>')">
                            <i class="fas fa-check"></i> Approve
                        </button>
                    <?php endif; ?>
                    <?php if ($post['status'] !== 'rejected'): ?>
                        <button type="button" class="btn btn-danger btn-sm" onclick="rejectPost(<?php echo $post['id']; ?>, '<?php echo htmlspecialchars($filter); ?>')">
                            <i class="fas fa-times"></i> Reject
                        </button>
                    <?php endif; ?>
                    <a href="../ForumBeta/post.php?id=<?php echo $post['id']; ?>" 
                       class="btn btn-info btn-sm" 
                       target="_blank">
                        <i class="fas fa-eye"></i> View
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php if (!empty($posts)): ?>
        </form>
    <?php endif; ?>
            </div>
        </div>
        
        <!-- Individual action forms (outside bulk form to avoid nesting) -->
        <?php if (!empty($posts)): ?>
            <?php foreach ($posts as $post): ?>
                <?php if ($post['status'] !== 'approved'): ?>
                    <form method="POST" id="approveForm<?php echo $post['id']; ?>" style="display: none;">
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="current_filter" value="<?php echo htmlspecialchars($filter); ?>">
                    </form>
                <?php endif; ?>
                
                <?php if ($post['status'] !== 'rejected'): ?>
                    <form method="POST" id="rejectForm<?php echo $post['id']; ?>" style="display: none;">
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="current_filter" value="<?php echo htmlspecialchars($filter); ?>">
                        <input type="hidden" name="reason" id="rejectReason<?php echo $post['id']; ?>" value="">
                    </form>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Reports Section -->
    <div class="tab-content <?php echo $active_section === 'reports' ? 'active' : ''; ?>" id="tab-reports">
        <?php
        $reports = getForumReports('pending', 50);
        ?>
        
        <?php if (isset($_GET['reports_msg'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Report status updated successfully.</span>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['reports_err'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($_GET['reports_err']); ?></span>
            </div>
        <?php endif; ?>

        <div class="card" id="reports-management">
            <div class="card-header">
                <h2 class="card-title">Reported Comments</h2>
                <p class="card-description">Review and manage reports submitted by users for posts and comments.</p>
            </div>
            <div class="card-content">
            <?php if (empty($reports)): ?>
                <div class="empty-state">
                    <i class="fas fa-flag"></i>
                    <p>No pending reports.</p>
                </div>
            <?php else: ?>
                <?php foreach ($reports as $report): ?>
                    <div class="report-card">
                        <div class="report-header">
                            <div class="report-badges">
                                <span class="badge badge-<?php echo $report['reported_type'] === 'post' ? 'post' : 'comment'; ?>">
                                    <?php echo ucfirst($report['reported_type']); ?>
                                </span>
                                <span class="badge badge-<?php echo $report['status'] === 'pending' ? 'pending' : ($report['status'] === 'resolved' ? 'approved' : 'rejected'); ?>">
                                    <?php echo ucfirst($report['status']); ?>
                                </span>
                            </div>
                            <div class="report-meta">
                                <strong>Reported by:</strong> <?php echo htmlspecialchars($report['reporter_username'] ?? 'Unknown'); ?>
                                <?php if (!empty($report['reporter_full_name'])): ?>
                                    (<?php echo htmlspecialchars($report['reporter_full_name'] ?? ''); ?>)
                                <?php endif; ?>
                                <br>
                                <strong>Reported user:</strong> <?php echo htmlspecialchars($report['reported_username'] ?? 'Unknown'); ?>
                                <br>
                                <strong>Reported on:</strong> <?php echo date('M j, Y g:i A', strtotime($report['created_at'])); ?>
                            </div>
                        </div>
                        
                        <div class="report-content-section reason">
                            <strong>Reason:</strong>
                            <p><?php echo nl2br(htmlspecialchars($report['reason'] ?? '')); ?></p>
                        </div>
                        
                        <?php if (!empty($report['content_preview'])): ?>
                            <div class="report-content-section preview">
                                <strong>Content Preview:</strong>
                                <div>
                                    <?php 
                                    $preview = $report['content_preview'] ?? '';
                                    if (strlen($preview) > 200) {
                                        $preview = substr($preview, 0, 200) . '...';
                                    }
                                    echo nl2br(htmlspecialchars($preview)); 
                                    ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="report-actions">
                            <a href="../ForumBeta/<?php echo $report['reported_type'] === 'post' ? 'post.php?id=' . $report['reported_id'] : 'post.php?id=' . ($report['reply_post_id'] ?? $report['reported_id']); ?>" 
                               class="btn btn-info btn-sm" 
                               target="_blank">
                                <i class="fas fa-eye"></i> View Content
                            </a>
                            
                            <form method="POST" style="display: inline-block;" onsubmit="return confirm('Mark this report as resolved?');">
                                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                <input type="hidden" name="report_action" value="resolve">
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="fas fa-check"></i> Resolve
                                </button>
                            </form>
                            
                            <form method="POST" style="display: inline-block;" onsubmit="return confirm('Dismiss this report?');">
                                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                <input type="hidden" name="report_action" value="dismiss">
                                <button type="submit" class="btn btn-warning btn-sm">
                                    <i class="fas fa-times"></i> Dismiss
                                </button>
                            </form>
                        </div>
                        
                        <?php if (!empty($report['admin_notes'])): ?>
                            <div class="report-content-section preview" style="margin-top: 1rem;">
                                <strong>Admin Notes:</strong>
                                <p><?php echo nl2br(htmlspecialchars($report['admin_notes'] ?? '')); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar Advertisements Section -->
    <div class="tab-content <?php echo $active_section === 'ads' ? 'active' : ''; ?>" id="tab-ads">
        <div class="card" id="ads-management">
            <div class="card-header">
                <h2 class="card-title">Sidebar Advertisements</h2>
                <p class="card-description">Manage image-based ads displayed above the forum sidebar.</p>
            </div>
            <div class="card-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="ads-form-grid">
                    <div class="form-group">
                        <label class="form-label" for="ads_image_file_new">Image *</label>
                        <input type="file" id="ads_image_file_new" name="ads_image_file" class="form-input" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml" required>
                        <small style="display: block; margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280;">Max 5MB</small>
                        <input type="hidden" id="ads_image_url_new" name="ads_image_url" value="">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="ads_link_url_new">Link URL</label>
                        <input type="url" id="ads_link_url_new" name="ads_link_url" class="form-input" placeholder="https://destination.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="ads_display_order_new">Display Order</label>
                        <input type="number" id="ads_display_order_new" name="ads_display_order" class="form-input" value="0">
                    </div>
                    <div class="form-group">
                        <div class="form-checkbox" style="margin-top: 1.75rem;">
                            <input type="checkbox" id="ads_is_active_new" name="ads_is_active" value="1" checked>
                            <label for="ads_is_active_new" class="form-label" style="margin: 0; cursor: pointer;">Active</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 1rem;">
                    <label class="form-label">Target Levels</label>
                    <small style="display: block; margin-bottom: 0.5rem; font-size: 0.875rem; color: #6b7280;">Select specific levels (leave all unchecked for all levels)</small>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; padding: 0.75rem; background: #f9fafb; border-radius: 0.375rem; max-height: 200px; overflow-y: auto;">
                        <?php foreach ($all_levels as $level): ?>
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem;">
                                <input type="checkbox" name="ads_level_ids[]" value="<?php echo (int)$level['id']; ?>" style="width: 1rem; height: 1rem; accent-color: var(--primary-500);">
                                <span><?php echo htmlspecialchars($level['name']); ?></span>
                            </label>
                        <?php endforeach; ?>
                        <?php if (empty($all_levels)): ?>
                            <span style="color: #6b7280; font-size: 0.875rem;">No active levels available</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 1rem;">
                    <div class="form-checkbox">
                        <input type="checkbox" id="ads_show_to_guests_new" name="ads_show_to_guests" value="1" checked>
                        <label for="ads_show_to_guests_new" class="form-label" style="margin: 0; cursor: pointer;">Show to Guests (Non-logged-in users)</label>
                    </div>
                    <small style="display: block; margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280;">If unchecked, this ad will only be shown to logged-in users</small>
                </div>
                
                <button type="submit" name="ads_action" value="create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Advertisement
                </button>
            </form>

            <?php if (!empty($all_ads)): ?>
                <div style="margin-top: 2rem;">
                    <?php foreach ($all_ads as $ad): 
                        $is_active = !empty($ad['is_active']);
                    ?>
                        <div class="ads-item">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="ad_id" value="<?php echo (int)$ad['id']; ?>">
                                
                                <?php if (!empty($ad['image_url'])): ?>
                                    <div class="ads-preview">
                                        <?php 
                                        $img_src = $ad['image_url'];
                                        // If it's a relative path, make it absolute
                                        if (strpos($img_src, 'assets/images/') === 0) {
                                            $img_src = '../' . $img_src;
                                        }
                                        ?>
                                        <img src="<?php echo htmlspecialchars($img_src); ?>" alt="Advertisement preview" onerror="this.style.display='none';">
                                    </div>
                                <?php endif; ?>
                                
                                <div class="ads-form-grid">
                                    <div class="form-group">
                                        <label class="form-label">Image *</label>
                                        <input type="file" name="ads_image_file" class="form-input" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml">
                                        <small style="display: block; margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280;">Upload new image to replace existing (Max 5MB)</small>
                                        <input type="hidden" name="ads_image_url" value="<?php echo htmlspecialchars($ad['image_url'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Link URL</label>
                                        <input type="url" name="ads_link_url" class="form-input" value="<?php echo htmlspecialchars($ad['link_url'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Display Order</label>
                                        <input type="number" name="ads_display_order" class="form-input" value="<?php echo (int)$ad['display_order']; ?>">
                                    </div>
                                    <div class="form-group">
                                        <div class="form-checkbox" style="margin-top: 1.75rem;">
                                            <input type="checkbox" id="ads_is_active_<?php echo (int)$ad['id']; ?>" name="ads_is_active" value="1" <?php echo $is_active ? 'checked' : ''; ?>>
                                            <label for="ads_is_active_<?php echo (int)$ad['id']; ?>" class="form-label" style="margin: 0; cursor: pointer;">Active</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php
                                // Parse existing level_ids
                                $selected_level_ids = [];
                                if (!empty($ad['level_ids'])) {
                                    $decoded = json_decode($ad['level_ids'], true);
                                    if (is_array($decoded)) {
                                        $selected_level_ids = array_map('intval', $decoded);
                                    }
                                }
                                $show_to_guests = isset($ad['show_to_guests']) ? (int)$ad['show_to_guests'] : 1;
                                ?>
                                
                                <div class="form-group" style="margin-top: 1rem;">
                                    <label class="form-label">Target Levels</label>
                                    <small style="display: block; margin-bottom: 0.5rem; font-size: 0.875rem; color: #6b7280;">Select specific levels (leave all unchecked for all levels)</small>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; padding: 0.75rem; background: #f9fafb; border-radius: 0.375rem; max-height: 200px; overflow-y: auto;">
                                        <?php foreach ($all_levels as $level): ?>
                                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.875rem;">
                                                <input type="checkbox" name="ads_level_ids[]" value="<?php echo (int)$level['id']; ?>" 
                                                       <?php echo in_array((int)$level['id'], $selected_level_ids) ? 'checked' : ''; ?>
                                                       style="width: 1rem; height: 1rem; accent-color: var(--primary-500);">
                                                <span><?php echo htmlspecialchars($level['name']); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                        <?php if (empty($all_levels)): ?>
                                            <span style="color: #6b7280; font-size: 0.875rem;">No active levels available</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="form-group" style="margin-top: 1rem;">
                                    <div class="form-checkbox">
                                        <input type="checkbox" id="ads_show_to_guests_<?php echo (int)$ad['id']; ?>" name="ads_show_to_guests" value="1" <?php echo $show_to_guests ? 'checked' : ''; ?>>
                                        <label for="ads_show_to_guests_<?php echo (int)$ad['id']; ?>" class="form-label" style="margin: 0; cursor: pointer;">Show to Guests (Non-logged-in users)</label>
                                    </div>
                                    <small style="display: block; margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280;">If unchecked, this ad will only be shown to logged-in users</small>
                                </div>
                                
                                <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                                    <button type="submit" name="ads_action" value="update" class="btn btn-success btn-sm">
                                        <i class="fas fa-save"></i> Update
                                    </button>
                                    <button type="submit" name="ads_action" value="delete" class="btn btn-danger btn-sm" onclick="return confirm('Delete this advertisement?');" formnovalidate>
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-image"></i>
                    <p>No ads configured yet. Add one using the form above.</p>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    // Main section tab switching
    function switchSection(section) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Show selected tab content
        const selectedTab = document.getElementById('tab-' + section);
        if (selectedTab) {
            selectedTab.classList.add('active');
        }
        
        // Update active tab trigger
        document.querySelectorAll('.main-tabs-trigger').forEach(trigger => {
            trigger.classList.remove('active');
        });
        const activeTrigger = document.querySelector('[data-section="' + section + '"]');
        if (activeTrigger) {
            activeTrigger.classList.add('active');
        }
        
        // Update URL without page reload
        const url = new URL(window.location);
        url.searchParams.set('section', section);
        // Preserve filter for posts section
        if (section === 'posts') {
            const currentFilter = url.searchParams.get('filter') || 'pending';
            url.searchParams.set('filter', currentFilter);
        }
        window.history.pushState({}, '', url);
        
        // Scroll to top smoothly
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Handle browser back/forward buttons
    window.addEventListener('popstate', function() {
        const url = new URL(window.location);
        const section = url.searchParams.get('section') || 'posts';
        switchSection(section);
    });

    // Initialize section based on URL on page load
    document.addEventListener('DOMContentLoaded', function() {
        const url = new URL(window.location);
        let section = url.searchParams.get('section');
        
        // If no section in URL, check which tab-content has 'active' class from PHP
        if (!section) {
            const activeTab = document.querySelector('.tab-content.active');
            if (activeTab) {
                section = activeTab.id.replace('tab-', '');
            } else {
                section = 'posts'; // default
            }
        }
        
        // Ensure correct section is active
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        const selectedTab = document.getElementById('tab-' + section);
        if (selectedTab) {
            selectedTab.classList.add('active');
        }
        
        document.querySelectorAll('.main-tabs-trigger').forEach(trigger => {
            trigger.classList.remove('active');
        });
        const activeTrigger = document.querySelector('[data-section="' + section + '"]');
        if (activeTrigger) {
            activeTrigger.classList.add('active');
        }
        
        // Update URL if section wasn't in URL
        if (!url.searchParams.get('section')) {
            url.searchParams.set('section', section);
            window.history.replaceState({}, '', url);
        }
    });

    function toggleSelectAll() {
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.post-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = selectAll.checked;
        });
        updateBulkActionButton();
    }
    
    function updateBulkActionButton() {
        const checkboxes = document.querySelectorAll('.post-checkbox:checked');
        const bulkActionBtn = document.getElementById('bulkActionBtn');
        const bulkActionSelect = document.getElementById('bulkActionSelect');
        const message = document.getElementById('bulkActionMessage');
        
        if (checkboxes.length === 0) {
            if (bulkActionBtn) {
                bulkActionBtn.disabled = true;
            }
            if (message) {
                message.style.display = 'none';
            }
        } else {
            if (bulkActionBtn) {
                bulkActionBtn.disabled = false;
            }
            if (message) {
                message.style.display = 'none';
            }
        }

        // Update select all checkbox state
        const selectAll = document.getElementById('selectAll');
        if (selectAll) {
            const allChecked = document.querySelectorAll('.post-checkbox:checked').length === document.querySelectorAll('.post-checkbox').length;
            const someChecked = document.querySelectorAll('.post-checkbox:checked').length > 0;
            selectAll.checked = allChecked;
            selectAll.indeterminate = someChecked && !allChecked;
        }
    }
    
    function validateBulkAction() {
        const checkboxes = document.querySelectorAll('.post-checkbox:checked');
        const bulkActionSelect = document.getElementById('bulkActionSelect');
        const message = document.getElementById('bulkActionMessage');
        
        if (checkboxes.length === 0) {
            if (message) {
                message.textContent = 'Please select at least one post.';
                message.style.display = 'inline';
            }
            return false;
        }
        
        if (!bulkActionSelect || !bulkActionSelect.value) {
            if (message) {
                message.textContent = 'Please select a bulk action.';
                message.style.display = 'inline';
            }
            return false;
        }
        
        const action = bulkActionSelect.value;
        const actionText = action === 'approve' ? 'approve' : action === 'reject' ? 'reject' : 'delete';
        const confirmMessage = `Are you sure you want to ${actionText} ${checkboxes.length} selected post(s)?`;
        
        if (!confirm(confirmMessage)) {
            return false;
        }
        
        return true;
    }
    
    function approvePost(postId, filter) {
        if (confirm('Approve this post?')) {
            const form = document.getElementById('approveForm' + postId);
            if (form) {
                form.submit();
            }
        }
    }
    
    function rejectPost(postId, filter) {
        const reason = prompt('Enter rejection reason (optional):');
        if (reason !== null) {
            const form = document.getElementById('rejectForm' + postId);
            const reasonInput = document.getElementById('rejectReason' + postId);
            if (form && reasonInput) {
                reasonInput.value = reason || '';
                form.submit();
            }
        }
    }
    
    // Admin carousel navigation functions
    const adminCarouselStates = {};
    
    function initAdminCarousel(postId) {
        const carousel = document.getElementById('adminPostImageCarousel-' + postId);
        if (!carousel) return;
        
        const slides = carousel.querySelectorAll('.forum-image-carousel-slide');
        const totalSlides = slides.length;
        
        if (totalSlides <= 1) return;
        
        adminCarouselStates[postId] = {
            currentIndex: 0,
            totalSlides: totalSlides
        };
        
        updateAdminCarouselButtons(postId);
    }
    
    function adminCarouselPrev(postId) {
        if (!adminCarouselStates[postId]) {
            initAdminCarousel(postId);
            return;
        }
        
        const state = adminCarouselStates[postId];
        if (state.currentIndex > 0) {
            state.currentIndex--;
            updateAdminCarousel(postId);
        }
    }
    
    function adminCarouselNext(postId) {
        if (!adminCarouselStates[postId]) {
            initAdminCarousel(postId);
            return;
        }
        
        const state = adminCarouselStates[postId];
        if (state.currentIndex < state.totalSlides - 1) {
            state.currentIndex++;
            updateAdminCarousel(postId);
        }
    }
    
    function updateAdminCarousel(postId) {
        const carousel = document.getElementById('adminPostImageCarousel-' + postId);
        if (!carousel) return;
        
        const state = adminCarouselStates[postId];
        const track = carousel.querySelector('.forum-image-carousel-track');
        const counter = document.getElementById('adminCarouselCounter-' + postId);
        
        if (track) {
            track.style.transform = `translateX(-${state.currentIndex * 100}%)`;
        }
        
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
        
        updateAdminCarouselButtons(postId);
    }
    
    function adminCarouselGoTo(postId, index, event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        
        if (!adminCarouselStates[postId]) {
            initAdminCarousel(postId);
        }
        
        const state = adminCarouselStates[postId];
        if (index >= 0 && index < state.totalSlides) {
            state.currentIndex = index;
            updateAdminCarousel(postId);
        }
    }
    
    function updateAdminCarouselButtons(postId) {
        const carousel = document.getElementById('adminPostImageCarousel-' + postId);
        if (!carousel) return;
        
        const state = adminCarouselStates[postId];
        const prevBtn = carousel.querySelector('.forum-image-carousel-nav.prev');
        const nextBtn = carousel.querySelector('.forum-image-carousel-nav.next');
        
        if (prevBtn) {
            prevBtn.disabled = state.currentIndex === 0;
        }
        if (nextBtn) {
            nextBtn.disabled = state.currentIndex === state.totalSlides - 1;
        }
    }
    
    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        updateBulkActionButton();
        
        // Initialize all admin carousels
        document.querySelectorAll('.forum-image-carousel[id^="adminPostImageCarousel-"]').forEach(carousel => {
            const postId = carousel.id.replace('adminPostImageCarousel-', '');
            if (postId) {
                initAdminCarousel(parseInt(postId));
            }
        });
    });
</script>

<?php 
// Include create post modal for admins when in posts section
if ($active_section === 'posts') {
    include '../ForumBeta/includes/create-post-modal.php';
}
?>

<?php include 'includes/admin-footer.php'; ?>
