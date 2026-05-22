<?php
require_once __DIR__ . '/../config/config.php';

// Check session validity for logged-in users (single device restriction)
if (is_logged_in()) {
    check_session_validity();
}

// Cleanup expired sessions periodically (10% chance on each request to avoid overhead)
if (rand(1, 10) === 1) {
    cleanup_expired_sessions();
}

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

// Check if user is logged in
$is_logged_in = is_logged_in();
$user_role = $_SESSION['user_role'] ?? '';
$user_name = $_SESSION['user_name'] ?? '';
$user_email = $_SESSION['user_email'] ?? '';

// Get language switcher URL
$current_url = $_SERVER['REQUEST_URI'];
// Remove existing lang parameter if present
$lang_switch_url = preg_replace('/[?&]lang=[^&]*/', '', $current_url);
// Remove trailing ? if present
$lang_switch_url = rtrim($lang_switch_url, '?');
// Determine separator
$separator = strpos($lang_switch_url, '?') !== false ? '&' : '?';
$lang_switch_en = $lang_switch_url . $separator . 'lang=en';
$lang_switch_ar = $lang_switch_url . $separator . 'lang=ar';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" <?php echo $is_rtl ? 'dir="rtl"' : 'dir="ltr"'; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo get_setting_lang('platform_name', 'Educational Platform'); ?></title>
    
    <?php
    // Platform Icon (Favicon)
    $platform_icon_url = get_setting('platform_icon_url', '');
    if (!empty($platform_icon_url)): ?>
        <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars(SITE_URL . '/' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="shortcut icon" type="image/x-icon" href="<?php echo htmlspecialchars(SITE_URL . '/' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="apple-touch-icon" href="<?php echo htmlspecialchars(SITE_URL . '/' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    
    <!-- Modern Design System -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Almarai:wght@300;400;700;800&display=swap" rel="stylesheet">
    
    <!-- Core Styles -->
    <link rel="stylesheet" href="<?php echo get_setting('site_url', SITE_URL); ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo get_setting('site_url', SITE_URL); ?>/assets/css/modern-design.css">
    
    <!-- Page Loader -->
    <link rel="stylesheet" href="<?php echo get_setting('site_url', SITE_URL); ?>/assets/css/loader.css">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Plyr CSS -->
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />
    
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php
    // Google Search Console Verification
    $search_engine_verification = get_setting('search_engine_verification', '');
    if (!empty($search_engine_verification)): ?>
        <meta name="google-site-verification" content="<?php echo htmlspecialchars($search_engine_verification, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    
    <?php
    // Meta Pixel (Facebook Pixel)
    $meta_pixel_id = get_setting('meta_pixel_id', '');
    if (!empty($meta_pixel_id)): ?>
        <!-- Meta Pixel Code -->
        <script>
        !function(f,b,e,v,n,t,s)
        {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};
        if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
        n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t,s)}(window, document,'script',
        'https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '<?php echo htmlspecialchars($meta_pixel_id, ENT_QUOTES, 'UTF-8'); ?>');
        fbq('track', 'PageView');
        </script>
        <!-- End Meta Pixel Code -->
    <?php endif; ?>
    
    <script>
    // Unregister any existing service workers (disable SW)
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistrations().then(regs => {
            regs.forEach(reg => reg.unregister().catch(() => {}));
        }).catch(() => {});
    }
    </script>
    <style>
        /* Sub Header Styles */
        .sub-header {
            background: var(--corporate-secondary, #2c3e50);
            color: var(--white);
            padding: 0.5rem 0;
            font-size: 0.875rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sub-header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .sub-header-left .sub-header-text {
            font-weight: 500;
        }
        
        .sub-header-right {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }
        
        .language-switcher {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        .language-link {
            color: var(--white);
            text-decoration: none;
            padding: 0.25rem 0.75rem;
            border-radius: 4px;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .language-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--white);
        }
        
        .language-link.active {
            background: rgba(255, 255, 255, 0.2);
            font-weight: 600;
        }
        
        .language-link i {
            font-size: 0.75rem;
        }
        
        .sub-header-link {
            color: var(--white);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: color 0.3s ease;
        }
        
        .sub-header-link:hover {
            color: var(--corporate-primary, #3498db);
        }
        
        .sub-header-link i {
            font-size: 0.75rem;
        }
        
        /* Responsive Sub Header */
        @media (max-width: 768px) {
            .sub-header {
                padding: 0.5rem 0;
                font-size: 0.8rem;
            }
            
            .sub-header-content {
                flex-direction: column;
                gap: 0.75rem;
                text-align: center;
            }
            
            .sub-header-left .sub-header-text {
                font-size: 0.75rem;
            }
            
            .sub-header-right {
                gap: 1rem;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .language-switcher {
                gap: 0.25rem;
            }
            
            .language-link {
                padding: 0.4rem 0.6rem;
                font-size: 0.75rem;
                min-height: 44px;
                min-width: 44px;
                justify-content: center;
            }
            
            .sub-header-link {
                font-size: 0.75rem;
                padding: 0.4rem 0.6rem;
                min-height: 44px;
                min-width: 44px;
                justify-content: center;
            }
            
            .sub-header-link i {
                font-size: 0.875rem;
            }
        }
        
        @media (max-width: 640px) {
            .sub-header {
                padding: 0.5rem 0;
                font-size: 0.75rem;
            }
            
            .sub-header-content {
                gap: 0.5rem;
            }
            
            .sub-header-right {
                gap: 0.75rem;
            }
            
            .language-link {
                padding: 0.35rem 0.5rem;
                font-size: 0.7rem;
            }
            
            .sub-header-link {
                font-size: 0.7rem;
                padding: 0.35rem 0.5rem;
            }
        }
        
        @media (max-width: 480px) {
            .sub-header {
                padding: 0.4rem 0;
            }
            
            .sub-header-left .sub-header-text {
                display: none;
            }
            
            .sub-header-link {
                font-size: 0;
                padding: 0.5rem;
                min-width: 44px;
                min-height: 44px;
            }
            
            .sub-header-link i {
                font-size: 1rem;
            }
            
            .sub-header-link span,
            .sub-header-link::after {
                display: none;
            }
            
            .language-link {
                padding: 0.4rem 0.5rem;
                font-size: 0.65rem;
            }
        }
        
        /* Header Left Section (Logo + Banka Link) */
        .header-left {
            display: flex;
            flex-direction: row;
            flex-wrap: nowrap;
            align-items: center;
            gap: 1.5rem;
            flex-shrink: 1;
            min-width: 0;
        }
        
        .banka-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--white, #ffffff);
            text-decoration: none;
            font-weight: 500;
            font-size: 1rem;
            transition: all 0.3s ease;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            min-height: 44px;
            min-width: 44px;
        }
        
        .banka-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--white, #ffffff);
            text-decoration: none;
        }
        
        /* Homepage, Material Bank, and Packs Browse specific banka-link styling */
        <?php if (in_array(basename($_SERVER['PHP_SELF']), ['index.php', 'banka.php', 'packs-browse.php', 'unauthorized.php', 'my-moyen.php'])): ?>
        .banka-link {
            color: var(--gray-700, #495057);
        }
        
        .banka-link:hover {
            color: var(--corporate-primary, #3498db);
            background: rgba(52, 152, 219, 0.1);
        }
        <?php endif; ?>
        
        .banka-link i {
            font-size: 0.9rem;
        }
        
        /* Mobile Menu Toggle Button */
        .mobile-menu-toggle {
            display: none;
            background: transparent;
            border: none;
            color: var(--white, #ffffff);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            transition: all 0.3s ease;
            align-items: center;
            justify-content: center;
        }
        
        .mobile-menu-toggle:hover {
            color: var(--corporate-primary, #3498db);
        }
        
        /* Homepage, Material Bank, and Packs Browse specific mobile menu toggle styling */
        <?php if (in_array(basename($_SERVER['PHP_SELF']), ['index.php', 'banka.php', 'packs-browse.php', 'unauthorized.php', 'my-moyen.php'])): ?>
        .mobile-menu-toggle {
            color: var(--gray-700, #495057);
        }
        
        .mobile-menu-toggle:hover {
            color: var(--corporate-primary, #3498db);
        }
        <?php endif; ?>
        
        /* Mobile Menu Overlay */
        .mobile-menu-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .mobile-menu-overlay.active {
            display: block;
            opacity: 1;
        }
        
        /* Mobile Menu Drawer */
        .mobile-menu {
            position: fixed;
            top: 0;
            <?php echo $is_rtl ? 'left' : 'right'; ?>: -100%;
            width: 280px;
            max-width: 85vw;
            height: 100vh;
            background: white;
            z-index: 1000;
            transition: <?php echo $is_rtl ? 'left' : 'right'; ?> 0.3s ease;
            box-shadow: -2px 0 10px rgba(0, 0, 0, 0.1);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        
        .mobile-menu.active {
            <?php echo $is_rtl ? 'left' : 'right'; ?>: 0;
        }
        
        .mobile-menu-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--corporate-primary, #3498db);
            color: white;
        }
        
        .mobile-menu-header h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
        }
        
        .mobile-menu-close {
            background: transparent;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s ease;
        }
        
        .mobile-menu-close:hover {
            transform: rotate(90deg);
        }
        
        .mobile-menu-links {
            padding: 1rem 0;
            flex: 1;
        }
        
        .mobile-menu-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            color: var(--gray-700, #495057);
            text-decoration: none;
            font-weight: 500;
            font-size: 1rem;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            min-height: 44px;
        }
        
        .mobile-menu-link:hover,
        .mobile-menu-link:active {
            background: rgba(52, 152, 219, 0.1);
            color: var(--corporate-primary, #3498db);
            border-left-color: var(--corporate-primary, #3498db);
        }
        
        .mobile-menu-link i {
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }
        
        /* Touch-friendly improvements for mobile menu */
        @media (max-width: 768px) {
            .mobile-menu-link {
                padding: 1.25rem 1.5rem;
                min-height: 48px;
            }
            
            .mobile-menu-close {
                min-width: 44px;
                min-height: 44px;
                padding: 0.5rem;
            }
        }
        
        /* Prevent body scroll when menu is open */
        body.mobile-menu-open {
            overflow: hidden;
        }
        
        /* Responsive Header */
        @media (max-width: 768px) {
            .header {
                padding: 0.75rem 0;
            }
            
            .header .container {
                display: flex;
                flex-direction: row;
                flex-wrap: nowrap;
                align-items: center;
                justify-content: space-between;
                padding: 0 1rem;
                gap: 0.75rem;
                width: 100%;
                box-sizing: border-box;
            }
            
            .header-left {
                gap: 0;
                flex: 0 0 auto;
                min-width: 0;
                display: flex;
                align-items: center;
                order: 1;
            }
            
            .header .logo {
                flex-shrink: 0;
                display: flex;
                align-items: center;
                margin: 0;
                padding: 0;
            }
            
            .header .logo img {
                height: 40px;
                max-width: 150px;
                width: auto;
                display: block;
                margin: 0;
                padding: 0;
            }
            
            /* Hide banka-link on mobile - use !important to override any conflicting styles */
            .header-left .banka-link,
            .header .banka-link,
            .banka-link {
                display: none !important;
                visibility: hidden !important;
                width: 0 !important;
                height: 0 !important;
                padding: 0 !important;
                margin: 0 !important;
                overflow: hidden !important;
                opacity: 0 !important;
            }
            
            /* Show hamburger menu toggle */
            .mobile-menu-toggle {
                display: flex !important;
                flex-shrink: 0;
                min-width: 44px;
                min-height: 44px;
                padding: 0.5rem;
                align-items: center;
                justify-content: center;
                order: 2;
                margin-left: 1rem;
            }
            
            .header .nav {
                flex-shrink: 1;
                display: flex;
                align-items: center;
                order: 3;
                margin-left: auto;
                min-width: 0;
                max-width: 50%;
            }
            
            .header .user-menu-toggle {
                font-size: 0.9rem;
                padding: 0.5rem 0.75rem;
                min-height: 44px;
                white-space: nowrap;
                max-width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            
            .header .user-menu-toggle i {
                font-size: 0.85rem;
                flex-shrink: 0;
            }
            
            .header .user-menu-toggle {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
            }
            
            .header .user-menu-toggle span {
                max-width: 120px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                display: inline-block;
            }
            
            .header .login-link {
                font-size: 0.9rem;
                padding: 0.5rem 0.75rem;
                min-height: 44px;
                white-space: nowrap;
            }
            
            .header .user-dropdown {
                right: 0;
                left: auto;
                min-width: 200px;
                max-width: calc(100vw - 2rem);
            }
        }
        
        @media (max-width: 640px) {
            .header {
                padding: 0.5rem 0;
            }
            
            .header .container {
                display: flex;
                flex-direction: row;
                flex-wrap: nowrap;
                align-items: center;
                justify-content: space-between;
                padding: 0 0.75rem;
                gap: 0.5rem;
                width: 100%;
                box-sizing: border-box;
            }
            
            .header .logo img {
                height: 35px;
                max-width: 120px;
            }
            
            .header-left {
                gap: 0;
                flex: 0 0 auto;
            }
            
            .header-left .banka-link,
            .header .banka-link,
            .banka-link {
                display: none !important;
            }
            
            .mobile-menu-toggle {
                margin-left: 0.75rem;
            }
            
            .header .nav {
                max-width: 45%;
            }
            
            .header .user-menu-toggle {
                font-size: 0.85rem;
                padding: 0.5rem;
                white-space: nowrap;
                max-width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            
            .header .user-menu-toggle {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
            }
            
            .header .user-menu-toggle span {
                max-width: 100px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                display: inline-block;
            }
            
            .header .login-link {
                font-size: 0.85rem;
                padding: 0.5rem;
                white-space: nowrap;
            }
        }
        
        @media (max-width: 480px) {
            .header {
                padding: 0.5rem 0;
            }
            
            .header .container {
                display: flex;
                flex-direction: row;
                flex-wrap: nowrap;
                align-items: center;
                justify-content: space-between;
                padding: 0 0.5rem;
                gap: 0.5rem;
                width: 100%;
                box-sizing: border-box;
            }
            
            .header .logo img {
                height: 32px;
                max-width: 100px;
            }
            
            .header-left {
                gap: 0;
                flex: 0 0 auto;
            }
            
            .header-left .banka-link,
            .header .banka-link,
            .banka-link {
                display: none !important;
            }
            
            .mobile-menu-toggle {
                font-size: 1.25rem;
                padding: 0.5rem;
                flex-shrink: 0;
                margin-left: 0.5rem;
            }
            
            .header .nav {
                max-width: 40%;
            }
            
            .header .user-menu-toggle {
                font-size: 0.8rem;
                padding: 0.4rem 0.5rem;
                white-space: nowrap;
                flex-shrink: 1;
                max-width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            
            .header .user-menu-toggle {
                display: inline-flex;
                align-items: center;
                gap: 0.5rem;
            }
            
            .header .user-menu-toggle span {
                max-width: 80px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                display: inline-block;
            }
            
            .header .user-menu-toggle i {
                font-size: 0.8rem;
            }
            
            .header .login-link {
                font-size: 0.8rem;
                padding: 0.4rem 0.5rem;
                white-space: nowrap;
                flex-shrink: 0;
            }
            
            .header .login-link span {
                display: none;
            }
            
            .header .login-link i {
                font-size: 1rem;
            }
            
            .header .user-dropdown {
                right: 0;
                left: 0;
                min-width: auto;
                width: calc(100vw - 1rem);
                max-width: 280px;
            }
        }
        
        /* Transparent Header for Homepage, Material Bank, and Packs Browse */
        <?php if (in_array(basename($_SERVER['PHP_SELF']), ['index.php', 'banka.php', 'packs-browse.php', 'unauthorized.php', 'my-moyen.php'])): ?>
        .header {
            background: rgba(255, 255, 255, 0.95) !important;
            position: relative;
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .header .container {
            display: flex;
            flex-direction: row;
            flex-wrap: nowrap;
            justify-content: space-between;
            align-items: center;
            gap: 0.5rem;
            width: 100%;
            box-sizing: border-box;
        }
        
        .header .logo {
            color: var(--corporate-secondary);
        }
        
        .header .nav a {
            color: var(--gray-700);
            transition: all 0.3s ease;
        }
        
        .header .nav a:hover {
            color: var(--corporate-primary);
        }
        
        .header .btn-outline {
            border-color: var(--corporate-primary);
            color: var(--corporate-primary);
            background: transparent;
        }
        
        .header .btn-outline:hover {
            background-color: var(--corporate-primary);
            color: var(--white);
        }
        
        /* Minimal Login Link Styling */
        .header .login-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            font-size: 1rem;
            font-weight: 500;
            color: var(--corporate-primary);
            text-decoration: none;
            position: relative;
            transition: all 0.3s ease;
            min-height: 44px;
            min-width: 44px;
        }
        
        .header .login-link i {
            font-size: 0.9rem;
            transition: transform 0.3s ease;
        }
        
        .header .login-link::after {
            content: '';
            position: absolute;
            bottom: 0.25rem;
            left: 1rem;
            right: 1rem;
            height: 2px;
            background-color: var(--corporate-primary);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }
        
        .header .login-link:hover {
            color: var(--corporate-secondary);
        }
        
        .header .login-link:hover::after {
            transform: scaleX(1);
        }
        
        .header .login-link:hover i {
            transform: translateX(-2px);
        }
        
        .header .btn-primary {
            background-color: var(--corporate-primary);
            color: var(--white);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }
        
        .header .btn-primary:hover {
            background-color: var(--corporate-secondary);
        }
        <?php endif; ?>
        
        /* Navigation Link Styles (applies to all pages) */
        .header .nav .nav-link {
            color: var(--white, #ffffff);
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-right: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .header .nav .nav-link:hover {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
        }
        
        /* Homepage, Material Bank, and Packs Browse specific nav-link styling */
        <?php if (in_array(basename($_SERVER['PHP_SELF']), ['index.php', 'banka.php', 'packs-browse.php', 'unauthorized.php', 'my-moyen.php'])): ?>
        .header .nav .nav-link {
            color: var(--gray-700, #495057);
        }
        
        .header .nav .nav-link:hover {
            color: var(--corporate-primary, #3498db);
        }
        <?php endif; ?>
        
        /* Modern Minimal User Menu */
        <?php if (in_array(basename($_SERVER['PHP_SELF']), ['index.php', 'banka.php', 'packs-browse.php', 'unauthorized.php', 'my-moyen.php'])): ?>
        .header .user-menu {
            position: relative;
        }
        
        .header .user-menu-toggle {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            font-size: 1rem;
            font-weight: 500;
            color: var(--corporate-primary);
            background: transparent;
            border: none;
            cursor: pointer;
            position: relative;
            transition: all 0.3s ease;
            min-height: 44px;
            min-width: 44px;
            max-width: 100%;
            overflow: hidden;
        }
        
        .header .user-menu-toggle span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: inline-block;
        }
        
        .header .user-menu-toggle i {
            font-size: 0.9rem;
            transition: transform 0.3s ease;
        }
        
        .header .user-menu-toggle::after {
            content: '';
            position: absolute;
            bottom: 0.25rem;
            left: 1rem;
            right: 1rem;
            height: 2px;
            background-color: var(--corporate-primary);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }
        
        .header .user-menu-toggle:hover {
            color: var(--corporate-secondary);
        }
        
        .header .user-menu-toggle:hover::after {
            transform: scaleX(1);
        }
        
        .header .user-menu-toggle:hover i {
            transform: translateY(-2px);
        }
        
        /* Modern Dropdown */
        .header .user-dropdown {
            position: absolute;
            top: calc(100% + 0.5rem);
            right: 0;
            min-width: 200px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
            overflow: hidden;
        }
        
        .header .user-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .header .user-dropdown::before {
            content: '';
            position: absolute;
            top: -8px;
            right: 20px;
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-bottom: 8px solid white;
        }
        
        .header .user-dropdown a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1.25rem;
            color: var(--gray-700);
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }
        
        .header .user-dropdown a:hover {
            background: linear-gradient(90deg, 
                rgba(<?php 
                    $hex = str_replace('#', '', $primary_color);
                    $r = hexdec(substr($hex, 0, 2));
                    $g = hexdec(substr($hex, 2, 2));
                    $b = hexdec(substr($hex, 4, 2));
                    echo "$r, $g, $b";
                ?>, 0.08) 0%, 
                transparent 100%);
            color: var(--corporate-primary);
            border-left-color: var(--corporate-primary);
            padding-left: 1.5rem;
        }
        
        .header .user-dropdown a:not(:last-child) {
            border-bottom: 1px solid var(--gray-100);
        }
        
        .header .user-dropdown a:last-child {
            color: #e74c3c;
        }
        
        .header .user-dropdown a:last-child:hover {
            background: linear-gradient(90deg, rgba(231, 76, 60, 0.08) 0%, transparent 100%);
            color: #c0392b;
            border-left-color: #e74c3c;
        }
        
        /* Adjust main content since header is not fixed */
        .main-content {
            padding-top: 0;
        }
        
        .hero-corporate {
            padding-top: 6rem;
        }
        <?php endif; ?>
    </style>
</head>
<body>
    <!-- Page Loader -->
    <?php include __DIR__ . '/loader.php'; ?>
    
    <!-- Sub Header Start -->
    <div class="sub-header">
        <div class="container">
            <div class="sub-header-content">
                <div class="sub-header-left">
                    <span class="sub-header-text"><?php _e('welcome_to', 'Welcome to'); ?> <?php echo get_setting_lang('platform_name', 'Educational Platform'); ?></span>
                </div>
                <div class="sub-header-right">
                    <div class="language-switcher">
                        <a href="<?php echo htmlspecialchars($lang_switch_en); ?>" class="language-link <?php echo $current_lang === 'en' ? 'active' : ''; ?>" title="English">
                            <i class="fa-solid fa-language"></i> English
                        </a>
                        <span style="color: rgba(255, 255, 255, 0.5);">|</span>
                        <a href="<?php echo htmlspecialchars($lang_switch_ar); ?>" class="language-link <?php echo $current_lang === 'ar' ? 'active' : ''; ?>" title="العربية">
                            <i class="fa-solid fa-language"></i> العربية
                        </a>
                    </div>
                    <?php 
                    $contact_phone = get_setting('contact_phone', '+1 (234) 567-890');
                    $contact_email = get_setting('contact_email', 'info@example.com');
                    if (!empty($contact_phone)): ?>
                    <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $contact_phone)); ?>" class="sub-header-link">
                        <i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($contact_phone); ?>
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($contact_email)): ?>
                    <a href="mailto:<?php echo htmlspecialchars($contact_email); ?>" class="sub-header-link">
                        <i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($contact_email); ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <!-- Sub Header End -->
    
    <header class="header" id="mainHeader">
        <div class="container">
            <div class="header-left">
                <a href="<?php echo $is_logged_in ? 'dashboard.php' : 'index.php'; ?>" class="logo">
                    <?php 
                    $logo_url = get_logo_url();
                    if ($logo_url): ?>
                        <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="<?php echo get_setting_lang('platform_name', 'Educational Platform'); ?>" style="height: 50px;">
                    <?php endif; ?>
                </a>
                <a href="banka.php" class="banka-link">
                    <i class="fa-solid fa-book-open"></i> <?php echo $current_lang === 'ar' ? 'بنكا' : _e('banka', "Bank'a"); ?>
                </a>
                <a href="ForumBeta/index.php" class="banka-link">
                    <i class="fa-solid fa-comments"></i> <?php _e('forum', 'Forum'); ?>
                </a>
                <a href="packs-browse.php" class="banka-link">
                    <i class="fa-solid fa-gift"></i> <?php _e('our_offers', 'Our Offers'); ?>
                </a>
                <a href="my-moyen.php" class="banka-link">
                    <i class="fa-solid fa-calculator"></i> <?php _e('my_moyen', 'My Moyen'); ?>
                </a>
            </div>
            
            <button class="mobile-menu-toggle" onclick="toggleMobileMenu()" type="button" aria-label="Toggle mobile menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            
            <!-- Mobile Menu Overlay -->
            <div class="mobile-menu-overlay" id="mobileMenuOverlay" onclick="closeMobileMenu()"></div>
            
            <!-- Mobile Menu Drawer -->
            <div class="mobile-menu" id="mobileMenu">
                <div class="mobile-menu-header">
                    <h3><?php _e('menu', 'Menu'); ?></h3>
                    <button class="mobile-menu-close" onclick="closeMobileMenu()" type="button" aria-label="Close menu">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
                <div class="mobile-menu-links">
                    <a href="banka.php" class="mobile-menu-link" onclick="closeMobileMenu()">
                        <i class="fa-solid fa-book-open"></i>
                        <span><?php echo $current_lang === 'ar' ? 'بنكا' : _e('banka', "Bank'a"); ?></span>
                    </a>
                    <a href="ForumBeta/index.php" class="mobile-menu-link" onclick="closeMobileMenu()">
                        <i class="fa-solid fa-comments"></i>
                        <span><?php _e('forum', 'Forum'); ?></span>
                    </a>
                    <a href="packs-browse.php" class="mobile-menu-link" onclick="closeMobileMenu()">
                        <i class="fa-solid fa-gift"></i>
                        <span><?php _e('our_offers', 'Our Offers'); ?></span>
                    </a>
                    <a href="my-moyen.php" class="mobile-menu-link" onclick="closeMobileMenu()">
                        <i class="fa-solid fa-calculator"></i>
                        <span><?php _e('my_moyen', 'My Moyen'); ?></span>
                    </a>
                </div>
            </div>
            
            <nav class="nav">
                <?php if ($is_logged_in): ?>
                    <div class="user-menu">
                        <button class="user-menu-toggle" onclick="toggleUserMenu()" type="button">
                            <i class="fa-solid fa-user-circle"></i> <span><?php echo htmlspecialchars($user_name); ?></span>
                        </button>
                        <div class="user-dropdown" id="userDropdown">
                            <?php if ($user_role === 'admin'): ?>
                                <a href="admin/dashboard.php">
                                    <i class="fa-solid fa-tachometer-alt"></i> <?php _e('dashboard', 'Dashboard'); ?>
                                </a>
                                <a href="admin/settings.php">
                                    <i class="fa-solid fa-gear"></i> <?php _e('account_settings', 'Account Settings'); ?>
                                </a>
                            <?php elseif ($user_role === 'student'): ?>
                                <a href="student/profile.php">
                                    <i class="fa-solid fa-user"></i> <?php _e('my_profile', 'My Profile'); ?>
                                </a>
                                <a href="student/activate-pack.php">
                                    <i class="fa-solid fa-box"></i> <?php _e('activate_pack', 'Activate Pack'); ?>
                                </a>
                                <a href="settings.php">
                                    <i class="fa-solid fa-gear"></i> <?php _e('account_settings', 'Account Settings'); ?>
                                </a>
                            <?php else: ?>
                                <a href="profile.php">
                                    <i class="fa-solid fa-user"></i> <?php _e('my_profile', 'My Profile'); ?>
                                </a>
                                <a href="settings.php">
                                    <i class="fa-solid fa-gear"></i> <?php _e('account_settings', 'Account Settings'); ?>
                                </a>
                            <?php endif; ?>
                            <a href="logout.php">
                                <i class="fa-solid fa-right-from-bracket"></i> <?php _e('logout', 'Logout'); ?>
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="login-link">
                        <i class="fa-solid fa-user"></i> <?php _e('login', 'Login'); ?>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    
    <main class="main-content">
        <?php if (isset($_GET['message'])): ?>
            <?php
            $messages = [
                'logged_out' => ['type' => 'success', 'text' => 'You have been logged out successfully.'],
                'login_required' => ['type' => 'warning', 'text' => 'Please login to access this page.'],
                'unauthorized' => ['type' => 'danger', 'text' => 'You do not have permission to access this page.'],
                'pack_activated' => ['type' => 'success', 'text' => 'Pack activated successfully!'],
                'settings_updated' => ['type' => 'success', 'text' => 'Settings updated successfully.'],
            ];
            
            $message = $_GET['message'];
            if (isset($messages[$message])): ?>
                <div class="container">
                    <div class="alert alert-<?php echo $messages[$message]['type']; ?>">
                        <?php echo $messages[$message]['text']; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
