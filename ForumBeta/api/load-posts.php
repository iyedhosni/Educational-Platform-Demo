<?php
// Suppress errors that might output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/forum_functions.php';

header('Content-Type: application/json');

try {
    $page = (int)($_GET['page'] ?? 1);
    $filter = $_GET['filter'] ?? 'all';
    // hide_seen is now always false - unseen posts are prioritized automatically in the query
    $hide_seen = false;
    $level_id = isset($_GET['level_id']) && $_GET['level_id'] ? (int)$_GET['level_id'] : null;
    $filter_level_id = isset($_GET['level']) && $_GET['level'] ? (int)$_GET['level'] : null;
    $filter_material_id = isset($_GET['material']) && $_GET['material'] ? (int)$_GET['material'] : null;
    $filter_chapter_id = isset($_GET['chapter']) && $_GET['chapter'] ? (int)$_GET['chapter'] : null;
    $user_id = $_SESSION['user_id'] ?? null;

    // Determine status based on filter
    $status = 'approved'; // Default to approved posts
    if ($filter === 'pending') {
        $status = 'pending'; // Show pending posts
    } elseif (isset($_GET['status']) && in_array($_GET['status'], ['pending', 'rejected', 'approved'])) {
        $status = $_GET['status'];
    }

    $limit = 4;
    $offset = ($page - 1) * $limit;

    $options = [
        'user_id' => $user_id,
        'filter' => $filter,
        'hide_seen' => false, // Always false - unseen posts prioritized in ORDER BY
        'level_id' => $level_id, // User's level for prioritization
        'filter_level_id' => $filter_level_id, // Filter by selected level
        'filter_material_id' => $filter_material_id, // Filter by selected material
        'filter_chapter_id' => $filter_chapter_id, // Filter by selected chapter
        'limit' => $limit,
        'offset' => $offset,
        'status' => $status
    ];

    $posts = getForumPosts($options);

    // Format posts for JSON response
    $formatted_posts = [];
    foreach ($posts as $post) {
        // Get media for this post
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
        
        $formatted_posts[] = [
            'id' => $post['id'],
            'title' => $post['title'],
            'content' => $post['content'],
            'image_path' => $post['image_path'], // Keep for backward compatibility
            'images' => array_values($post_images), // New: array of images
            'pdf' => $post_pdf, // New: PDF object or null
            'material_id' => $post['material_id'] ?? null,
            'chapter_id' => $post['chapter_id'] ?? null,
            'level_id' => $post['level_id'] ?? null,
            'author_username' => $post['author_username'],
            'user_id' => $post['user_id'],
            'upvote_count' => $post['upvote_count'] ?? $post['upvotes_count'],
            'user_upvoted' => $post['user_upvoted'] ?? 0,
            'replies_count' => $post['replies_count'],
            'time_ago' => time_ago($post['created_at']),
            'material_name' => $post['material_name'] ?? '',
            'chapter_name' => $post['chapter_name'] ?? '',
            'level_name' => $post['level_name'] ?? '',
            'is_following' => $post['is_following'] ?? 0,
            'status' => $post['status'] ?? 'approved'
        ];
    }

    // Get ads for mobile (check user agent or client-side detection)
    // We'll return ads and let client-side decide if mobile
    $ads = [];
    $is_mobile = isset($_GET['mobile']) && $_GET['mobile'] === '1';
    if ($is_mobile) {
        require_once __DIR__ . '/../includes/forum_functions.php';
        // Get user level for ad filtering
        $user_level_id_for_ads = null;
        $is_guest_for_ads = true;
        if ($user_id) {
            $is_guest_for_ads = false;
            $user_level_id_for_ads = getStudentLevel($user_id);
        }
        $all_ads = getActiveForumAds(null, $user_level_id_for_ads, $is_guest_for_ads);
        // Process image URLs to handle uploaded images
        foreach ($all_ads as &$ad) {
            if (!empty($ad['image_url']) && strpos($ad['image_url'], 'assets/images/') === 0) {
                // Uploaded image - path is relative to root, so from ForumBeta it needs to go up one level
                $ad['image_url'] = '../' . $ad['image_url'];
            }
        }
        unset($ad);
        // Shuffle ads for randomness
        shuffle($all_ads);
        $ads = $all_ads;
    }

    echo json_encode([
        'success' => true, 
        'posts' => $formatted_posts,
        'ads' => $ads,
        'current_user_id' => $user_id
    ]);
    exit();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
    error_log("Load posts API error: " . $e->getMessage());
    exit();
}
?>

