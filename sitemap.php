<?php
/**
 * Dynamic Sitemap Generator for Forum Posts
 * This generates a sitemap.xml for search engines to discover forum posts
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/ForumBeta/includes/forum_functions.php';

header('Content-Type: application/xml; charset=utf-8');

$site_url = rtrim(get_setting('site_url', SITE_URL), '/');

// Get all approved forum posts
global $db;
try {
    $posts = $db->fetchAll("
        SELECT id, title, updated_at, created_at 
        FROM forum_posts 
        WHERE status = 'approved' 
        ORDER BY created_at DESC 
        LIMIT 5000
    ");
} catch (Exception $e) {
    $posts = [];
    error_log("Sitemap generation error: " . $e->getMessage());
}

// Calculate lastmod date (use most recent post update or current date)
$lastmod = date('Y-m-d');
if (!empty($posts)) {
    $most_recent = $posts[0]['updated_at'] ?? $posts[0]['created_at'] ?? null;
    if ($most_recent) {
        $lastmod = date('Y-m-d', strtotime($most_recent));
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
echo '        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";

// Add homepage
echo '  <url>' . "\n";
echo '    <loc>' . htmlspecialchars($site_url . '/ForumBeta/', ENT_XML1, 'UTF-8') . '</loc>' . "\n";
echo '    <lastmod>' . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . '</lastmod>' . "\n";
echo '    <changefreq>daily</changefreq>' . "\n";
echo '    <priority>1.0</priority>' . "\n";
echo '  </url>' . "\n";

// Add forum index pages
echo '  <url>' . "\n";
echo '    <loc>' . htmlspecialchars($site_url . '/ForumBeta/index.php', ENT_XML1, 'UTF-8') . '</loc>' . "\n";
echo '    <lastmod>' . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . '</lastmod>' . "\n";
echo '    <changefreq>daily</changefreq>' . "\n";
echo '    <priority>0.9</priority>' . "\n";
echo '  </url>' . "\n";

// Add individual post pages
foreach ($posts as $post) {
    $post_url = $site_url . '/ForumBeta/post.php?id=' . (int)$post['id'];
    $post_lastmod = $post['updated_at'] ?? $post['created_at'] ?? date('Y-m-d');
    if ($post_lastmod) {
        $post_lastmod = date('Y-m-d', strtotime($post_lastmod));
    } else {
        $post_lastmod = date('Y-m-d');
    }
    
    echo '  <url>' . "\n";
    echo '    <loc>' . htmlspecialchars($post_url, ENT_XML1, 'UTF-8') . '</loc>' . "\n";
    echo '    <lastmod>' . htmlspecialchars($post_lastmod, ENT_XML1, 'UTF-8') . '</lastmod>' . "\n";
    echo '    <changefreq>weekly</changefreq>' . "\n";
    echo '    <priority>0.8</priority>' . "\n";
    echo '  </url>' . "\n";
}

echo '</urlset>' . "\n";
?>

