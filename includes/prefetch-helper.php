<?php
/**
 * Prefetch Helper
 * Adds prefetch/preload links dynamically based on current page
 */

function add_prefetch_links() {
    $current_page = basename($_SERVER['PHP_SELF']);
    $user_role = $_SESSION['user_role'] ?? 'guest';
    
    $prefetch_pages = [];
    
    // Role-based prefetching
    switch ($user_role) {
        case 'student':
            $prefetch_pages = [
                '/student/dashboard.php',
                '/student/courses.php',
                '/student/profile.php',
                '/ForumBeta/index.php'
            ];
            break;
            
        case 'teacher':
            $prefetch_pages = [
                '/teacher/dashboard.php',
                '/teacher/students.php',
                '/teacher/courses.php'
            ];
            break;
            
        case 'admin':
            $prefetch_pages = [
                '/admin/dashboard.php',
                '/admin/students.php',
                '/admin/settings.php'
            ];
            break;
            
        default:
            $prefetch_pages = [
                '/login.php',
                '/register.php',
                '/index.php'
            ];
    }
    
    // Page-specific prefetching
    switch ($current_page) {
        case 'index.php':
            $prefetch_pages = array_merge($prefetch_pages, [
                '/courses.php',
                '/login.php'
            ]);
            break;
            
        case 'login.php':
            $prefetch_pages = array_merge($prefetch_pages, [
                '/dashboard.php',
                '/register.php'
            ]);
            break;
            
        case 'dashboard.php':
            $prefetch_pages = array_merge($prefetch_pages, [
                '/student/courses.php',
                '/ForumBeta/index.php'
            ]);
            break;
    }
    
    // Remove duplicates
    $prefetch_pages = array_unique($prefetch_pages);
    
    // Output prefetch links
    foreach ($prefetch_pages as $page) {
        echo '<link rel="prefetch" href="' . htmlspecialchars($page, ENT_QUOTES, 'UTF-8') . '">' . "\n    ";
    }
}

function add_preload_images() {
    $logo_url = get_logo_url();
    $platform_icon = get_setting('platform_icon_url', '');
    
    // Preload critical images
    if ($logo_url) {
        echo '<link rel="preload" href="' . htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8') . '" as="image">' . "\n    ";
    }
    
    if ($platform_icon) {
        echo '<link rel="preload" href="' . htmlspecialchars($platform_icon, ENT_QUOTES, 'UTF-8') . '" as="image">' . "\n    ";
    }
    
    // Preload PWA icons
    $icon_sizes = [192, 512];
    foreach ($icon_sizes as $size) {
        echo '<link rel="preload" href="/assets/images/icon-' . $size . 'x' . $size . '.png" as="image">' . "\n    ";
    }
}

