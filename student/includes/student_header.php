<?php
// Student Header with Sidebar
if (!defined('STUDENT_HEADER_INCLUDED')) {
    define('STUDENT_HEADER_INCLUDED', true);
    
    // Get current language
    $current_lang = get_current_language();
    $is_rtl = ($current_lang === 'ar');
    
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
    
    $user_id = $_SESSION['user_id'] ?? null;
    $user_name = $_SESSION['user_name'] ?? 'Student';
    $user_role = $_SESSION['user_role'] ?? 'student';
    
    // Get student's activated packs count
    try {
        $activated_packs_count = $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes WHERE used_by = ? AND is_used = 1", [$user_id])['count'] ?? 0;
    } catch (Exception $e) {
        $activated_packs_count = 0;
    }
    
    // Get upcoming lives count
    try {
        $upcoming_lives_count = $db->fetchOne("SELECT COUNT(*) as count FROM lives WHERE scheduled_at > NOW()")['count'] ?? 0;
    } catch (Exception $e) {
        $upcoming_lives_count = 0;
    }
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
        <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars('../' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="shortcut icon" type="image/x-icon" href="<?php echo htmlspecialchars('../' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="apple-touch-icon" href="<?php echo htmlspecialchars('../' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    
    <script>
        // Apply collapsed state before body renders
        (function() {
            if (typeof Storage !== 'undefined' && window.innerWidth > 768) {
                const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                if (isCollapsed) {
                    // Add class to html to prevent transitions
                    document.documentElement.classList.add('sidebar-state-loading');
                    // Store state for later application
                    window.__studentSidebarShouldBeCollapsed = true;
                }
            }
        })();
    </script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Almarai:wght@300;400;700;800&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-modern.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Plyr CSS -->
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />
    
    <!-- GSAP for CardNav animations -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    
    <!-- CardNav CSS -->
    <link rel="stylesheet" href="../assets/css/card-nav.css">
    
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
    
    <!-- Student Dashboard CSS -->
    <style>
        :root {
            --sidebar-width: 280px;
            --header-height: 70px;
            --primary-blue: #2563eb;
            --light-blue: #dbeafe;
            --dark-blue: #1e40af;
            --accent-orange: #f97316;
            --accent-green: #10b981;
            --accent-red: #ef4444;
            --text-gray: #6b7280;
            --bg-gray: #f8fafc;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-gray);
            color: #1f2937;
            line-height: 1.6;
            <?php if ($is_rtl): ?>
            direction: rtl;
            text-align: right;
            <?php else: ?>
            direction: ltr;
            text-align: left;
            <?php endif; ?>
        }
        
        /* Prevent sidebar animation on initial load if collapsed state is saved */
        html.sidebar-state-loading .sidebar,
        html.sidebar-state-loading .main-content {
            transition: none !important;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, var(--primary-blue) 0%, var(--dark-blue) 100%);
            color: white;
            z-index: 1000;
            overflow: hidden;
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        /* Disable transitions during state restoration */
        .sidebar.no-transition,
        .sidebar.no-transition *,
        .main-content.no-transition {
            transition: none !important;
        }
        
        .sidebar.collapsed {
            transform: translateX(-100%);
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            flex-shrink: 0;
        }
        
        .sidebar-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }
        
        .sidebar-logo img { width: 80%; height: auto; display: block; }
        
        .sidebar-nav {
            padding: 1rem 0;
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            min-height: 0;
            scrollbar-width: none; /* Firefox */
            -ms-overflow-style: none; /* IE and Edge */
        }
        
        .sidebar-nav::-webkit-scrollbar {
            display: none; /* Chrome, Safari, Opera */
        }
        
        .nav-section {
            margin-bottom: 1.5rem;
        }
        
        .nav-section-title {
            padding: 0.5rem 1.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: rgba(255, 255, 255, 0.6);
            margin: 0;
            transition: opacity 0.3s ease;
        }
        
        .admin-sidebar.collapsed .nav-section-title {
            opacity: 0;
            height: 0;
            padding: 0;
            margin: 0;
            overflow: hidden;
        }
        
        .nav-item {
            margin: 0.25rem 0;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        


        
        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }
        
        .nav-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }
        
        .nav-link.disabled:hover {
            background-color: transparent;
            color: rgba(255, 255, 255, 0.5);
            border-left-color: transparent;
        }
        
        .nav-lock {
            margin-left: auto;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.6);
        }
        
        .nav-badge {
            background-color: var(--accent-orange);
            color: white;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 10px;
            margin-left: auto;
        }
        
        .sidebar-footer {
            padding: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            flex-shrink: 0;
        }
        
        .logout-btn {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 8px;
            min-height: 48px;
            height: 48px;
            box-sizing: border-box;
        }
        
        .logout-btn:hover {
            background-color: rgba(239, 68, 68, 0.2);
            color: rgba(255, 255, 255, 1);
        }
        
        .admin-sidebar.collapsed .logout-btn:hover {
            background-color: transparent;
            color: inherit;
        }
        
        .admin-sidebar.collapsed .logout-btn:hover .nav-icon {
            color: #ef4444;
        }
        
        .logout-btn .nav-icon {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        
        .logout-btn .nav-text {
            transition: opacity 0.3s ease;
        }
        
        /* When sidebar is collapsed */
        .admin-sidebar.collapsed .logout-btn {
            justify-content: center;
            padding: 0.875rem;
            min-height: 48px;
            height: 48px;
        }
        
        .admin-sidebar.collapsed .logout-btn .nav-text {
            opacity: 0;
            width: 0;
            overflow: hidden;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--accent-orange);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .user-details h4 {
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        
        .user-details p {
            font-size: 0.8rem;
            opacity: 0.8;
        }
        

        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }
        
        .main-content.sidebar-collapsed {
            margin-left: 70px;
        }
        
        /* Header */
        .top-header {
            background: white;
            height: var(--header-height);
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--text-gray);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .sidebar-toggle:hover {
            background: none;
            color: var(--text-gray);
        }
        
        .search-bar {
            position: relative;
            width: 400px;
        }
        
        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 1px solid #d1d5db;
            border-radius: 25px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-gray);
            pointer-events: none;
            z-index: 2;
        }

        .search-close {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-gray);
            cursor: pointer;
            z-index: 2;
            padding: 0.25rem;
            transition: color 0.2s ease;
        }

        .search-close:hover {
            color: var(--primary-blue);
        }

        .search-suggestions {
            position: absolute;
            top: calc(100% + 0.5rem);
            left: 0;
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            border: 1px solid #e5e7eb;
        }

        .search-suggestions.show {
            display: block;
        }

        .search-suggestions .suggestion-item {
            padding: 0.875rem 1rem;
            cursor: pointer;
            transition: background 0.2s ease;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .search-suggestions .suggestion-item:last-child {
            border-bottom: none;
        }

        .search-suggestions .suggestion-item:hover {
            background: #f9fafb;
        }

        .search-suggestions .suggestion-item.active {
            background: #eff6ff;
        }

        .search-suggestions .suggestion-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.875rem;
            flex-shrink: 0;
        }

        .search-suggestions .suggestion-content {
            flex: 1;
            min-width: 0;
        }

        .search-suggestions .suggestion-title {
            font-weight: 600;
            color: #1f2937;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .search-suggestions .suggestion-meta {
            font-size: 0.75rem;
            color: #6b7280;
        }

        .search-suggestions .suggestion-type {
            font-size: 0.7rem;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .search-suggestions .no-results {
            padding: 1.5rem;
            text-align: center;
            color: #6b7280;
            font-size: 0.9rem;
        }

        .search-suggestions .loading {
            padding: 1.5rem;
            text-align: center;
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        
        .user-info-simple {
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: var(--light-blue);
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .user-info-simple:hover {
            background: #bfdbfe;
        }
        
        .user-avatar-small {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--accent-orange);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.9rem;
            color: white;
        }
        
        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            min-width: 200px;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }
        
        /* RTL support - position dropdown on the left for Arabic */
        html[dir="rtl"] .user-dropdown {
            right: auto;
            left: 0;
        }
        
        .user-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .dropdown-header {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            background: #f8fafc;
            display: block !important;
        }
        
        .dropdown-user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        /* RTL support for dropdown */
        html[dir="rtl"] .dropdown-user-info {
            flex-direction: row-reverse;
        }
        
        .dropdown-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--accent-orange);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }
        
        .dropdown-user-details h4 {
            margin: 0 0 0.25rem 0;
            font-size: 0.9rem;
            color: #1f2937;
        }
        
        .dropdown-user-details p {
            margin: 0;
            font-size: 0.8rem;
            color: #6b7280;
        }
        
        .dropdown-menu {
            padding: 0.5rem 0;
            display: block !important;
        }
        
        .dropdown-item {
            display: flex !important;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: #374151;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .dropdown-item:hover {
            background: #f8fafc;
            color: var(--primary-blue);
        }
        
        .dropdown-item i {
            width: 16px;
            text-align: center;
            display: inline-block !important;
        }
        
        .dropdown-item span {
            display: inline-block !important;
            visibility: visible !important;
        }
        
        /* RTL support for dropdown items */
        html[dir="rtl"] .dropdown-item {
            flex-direction: row-reverse;
        }
        
        .dropdown-divider {
            height: 1px;
            background: #e5e7eb;
            margin: 0.5rem 0;
            display: block !important;
        }
        
        /* Ensure dropdown is visible in RTL */
        html[dir="rtl"] .user-dropdown.show {
            opacity: 1 !important;
            visibility: visible !important;
            display: block !important;
        }
        
        /* Content Area */
        .content-area {
            padding: 2rem;
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .search-bar {
                width: 300px;
            }
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 260px;
            }
            
            .main-content {
                margin-left: 260px;
            }
            
            .search-bar {
                width: 250px;
            }
            
            .top-header {
                padding: 0 1.5rem;
            }
            
            .content-area {
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            /* Hide sidebar toggle button on mobile */
            .admin-sidebar .sidebar-header .sidebar-toggle { display: none !important; }
            .top-header .sidebar-toggle { display: none !important; }
            /* Bottom navigation appears on mobile */
            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 60px;
                background: #ffffff;
                border-top: 1px solid #e5e7eb;
                display: grid;
                grid-template-columns: repeat(6, 1fr);
                z-index: 1001;
                box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.1);
            }
            
            /* Add bottom padding to main content for mobile bottom navigation */
            .main-content {
                padding-bottom: 80px;
            }
            .bottom-nav a {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-decoration: none;
                color: #6b7280;
                font-size: 0.65rem;
                gap: 3px;
                padding: 4px 2px;
                transition: color 0.2s ease;
            }
            .bottom-nav a:hover {
                color: var(--primary-blue);
            }
            .bottom-nav a i { 
                font-size: 1rem; 
            }
            .bottom-nav a.active { 
                color: var(--primary-blue); 
                font-weight: 600;
            }
            .bottom-nav a.disabled { 
                opacity: 0.6; 
                pointer-events: none; 
                cursor: default; 
            }
            .bottom-nav a span {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 100%;
            }

            /* Prevent content underlap */
            .content-area { padding-bottom: 80px; }
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0 !important;
            }
            
            .main-content.sidebar-collapsed {
                margin-left: 0 !important;
            }
            
            .top-header {
                padding: 0 1rem;
                height: 60px;
            }
            
            .search-bar {
                width: auto;
                min-width: 40px;
            }

            .search-bar.mobile-icon-only .search-input {
                width: 0;
                padding: 0.6rem 0;
                opacity: 0;
                pointer-events: none;
            }

            .search-bar.mobile-expanded {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                width: 100% !important;
                z-index: 1002;
                background: white;
                padding: 0.75rem 1rem;
                border-radius: 0;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }

            .search-bar.mobile-expanded .search-input {
                width: 100% !important;
                padding: 0.75rem 1rem 0.75rem 2.5rem !important;
                opacity: 1 !important;
                pointer-events: auto !important;
                border-radius: 25px;
            }

            .search-bar.mobile-expanded .search-icon {
                left: 1.75rem;
            }

            .search-bar.mobile-icon-only .search-icon {
                position: static;
                transform: none;
                padding: 0.6rem;
                cursor: pointer;
                pointer-events: auto;
                color: var(--text-gray);
                transition: color 0.2s ease;
                -webkit-tap-highlight-color: rgba(37, 99, 235, 0.1);
            }

            .search-bar.mobile-icon-only .search-icon:hover,
            .search-bar.mobile-icon-only .search-icon:active {
                color: var(--primary-blue);
            }
            
            .search-input {
                padding: 0.6rem 0.8rem 0.6rem 2rem;
                font-size: 0.85rem;
            }

            .search-suggestions {
                max-height: calc(100vh - 120px);
            }
            
            .search-bar.mobile-expanded .search-suggestions {
                position: fixed;
                top: calc(var(--header-height) + 0.5rem);
                left: 1rem;
                right: 1rem;
                width: auto;
                z-index: 1003;
                max-height: calc(100vh - var(--header-height) - 2rem);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                border-radius: 12px;
            }
            
            .search-bar.mobile-expanded .search-suggestions .suggestion-item {
                min-height: 48px;
                padding: 0.875rem 1rem;
                -webkit-tap-highlight-color: rgba(37, 99, 235, 0.1);
            }
            
            .user-info-simple {
                padding: 0.4rem;
                gap: 0;
            }
            
            .user-avatar-small {
                width: 28px;
                height: 28px;
                font-size: 0.8rem;
            }
            
            .user-info-simple span {
                display: none;
            }
            
            .user-info-simple i.fa-chevron-down {
                display: none;
            }
            
            .content-area {
                padding: 1rem;
            }
            
            .sidebar-header {
                padding: 1rem;
            }
            
            .sidebar-logo {
                font-size: 1.25rem;
            }
            
            .sidebar-logo i {
                font-size: 1.5rem;
            }
            
            .nav-link {
                padding: 0.75rem 1rem;
                font-size: 0.9rem;
            }
            
            .nav-link i {
                font-size: 1rem;
            }
            
            .nav-lock {
                font-size: 0.8rem;
            }
            
            .nav-badge {
                font-size: 0.7rem;
                padding: 0.2rem 0.4rem;
            }
            
            .sidebar-footer {
                padding: 1rem;
            }
            
            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
            
            .user-details h4 {
                font-size: 0.85rem;
            }
            
            .user-details p {
                font-size: 0.75rem;
            }
            
            .logout-btn {
                padding: 0.6rem;
                font-size: 0.85rem;
            }
        }
        
        @media (max-width: 576px) {
            .main-content {
                margin-left: 0 !important;
            }
            
            .main-content.sidebar-collapsed {
                margin-left: 0 !important;
            }
            
            .top-header {
                padding: 0 0.75rem;
                height: 55px;
            }
            
            .search-bar {
                width: 150px;
            }
            
            .search-input {
                padding: 0.5rem 0.6rem 0.5rem 1.5rem;
                font-size: 0.8rem;
            }
            
            .search-icon {
                left: 0.75rem;
                font-size: 0.8rem;
            }
            
            .user-info-simple {
                padding: 0.3rem;
                gap: 0;
            }
            
            .user-avatar-small {
                width: 24px;
                height: 24px;
                font-size: 0.75rem;
            }
            
            .user-info-simple span {
                display: none;
            }
            
            .user-info-simple i.fa-chevron-down {
                display: none;
            }
            
            .content-area {
                padding: 0.75rem;
            }
            
            .sidebar {
                width: 260px;
            }
            
            .sidebar-header {
                padding: 0.75rem;
            }
            
            .sidebar-logo {
                font-size: 1.1rem;
            }
            
            .sidebar-logo i {
                font-size: 1.3rem;
            }
            
            .nav-link {
                padding: 0.6rem 0.8rem;
                font-size: 0.85rem;
            }
            
            .nav-link i {
                font-size: 0.9rem;
            }
            
            .nav-lock {
                font-size: 0.75rem;
            }
            
            .nav-badge {
                font-size: 0.65rem;
                padding: 0.15rem 0.3rem;
            }
            
            .sidebar-footer {
                padding: 0.75rem;
            }
            
            .user-avatar {
                width: 32px;
                height: 32px;
                font-size: 0.9rem;
            }
            
            .user-details h4 {
                font-size: 0.8rem;
            }
            
            .user-details p {
                font-size: 0.7rem;
            }
            
            .logout-btn {
                padding: 0.5rem;
                font-size: 0.8rem;
            }
        }
        
        @media (max-width: 480px) {
            .main-content {
                margin-left: 0 !important;
            }
            
            .main-content.sidebar-collapsed {
                margin-left: 0 !important;
            }
            
            .top-header {
                padding: 0 0.5rem;
                height: 50px;
            }
            
            .search-bar {
                width: 120px;
            }
            
            .search-input {
                padding: 0.4rem 0.5rem 0.4rem 1.25rem;
                font-size: 0.75rem;
            }
            
            .search-icon {
                left: 0.6rem;
                font-size: 0.75rem;
            }
            
            .user-info-simple {
                padding: 0.25rem;
                gap: 0;
            }
            
            .user-avatar-small {
                width: 22px;
                height: 22px;
                font-size: 0.7rem;
            }
            
            .user-info-simple span {
                display: none;
            }
            
            .user-info-simple i.fa-chevron-down {
                display: none;
            }
            
            .content-area {
                padding: 0.5rem;
            }
            
            .sidebar {
                width: 240px;
            }
            
            .sidebar-header {
                padding: 0.6rem;
            }
            
            .sidebar-logo {
                font-size: 1rem;
            }
            
            .sidebar-logo i {
                font-size: 1.2rem;
            }
            
            .nav-link {
                padding: 0.5rem 0.6rem;
                font-size: 0.8rem;
            }
            
            .nav-link i {
                font-size: 0.85rem;
            }
            
            .nav-lock {
                font-size: 0.7rem;
            }
            
            .nav-badge {
                font-size: 0.6rem;
                padding: 0.1rem 0.25rem;
            }
            
            .sidebar-footer {
                padding: 0.6rem;
            }
            
            .user-avatar {
                width: 30px;
                height: 30px;
                font-size: 0.85rem;
            }
            
            .user-details h4 {
                font-size: 0.75rem;
            }
            
            .user-details p {
                font-size: 0.65rem;
            }
            
            .logout-btn {
                padding: 0.4rem;
                font-size: 0.75rem;
            }
        }
        
        /* Cards */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            background: #f8fafc;
        }
        
        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary-blue);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--dark-blue);
            transform: translateY(-1px);
        }
        
        .btn-success {
            background: var(--accent-green);
            color: white;
        }
        
        .btn-outline {
            background: transparent;
            color: var(--primary-blue);
            border: 1px solid var(--primary-blue);
        }
        
        .btn-outline:hover {
            background: var(--primary-blue);
            color: white;
        }
        
        /* Grid */
        .grid {
            display: grid;
            gap: 1.5rem;
        }
        
        .grid-2 {
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        }
        
        .grid-3 {
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        }
        
        .grid-4 {
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        }
        <?php if ($is_rtl): ?>
        .admin-sidebar {
            left: auto;
            right: 0;
        }
        
        .admin-sidebar.collapsed {
            left: auto;
            right: 0;
        }
        
        .main-content {
            margin-left: 0;
            margin-right: var(--sidebar-width);
        }
        
        .main-content.sidebar-collapsed {
            margin-left: 0;
            margin-right: 70px;
        }
        
        .nav-link {
            border-left: none;
            border-right: 3px solid transparent;
        }
        
        .nav-link:hover,
        .nav-link.active {
            border-right-color: var(--primary-blue);
        }
        
        .nav-link.disabled:hover {
            border-right-color: transparent;
        }
        <?php endif; ?>
    </style>
    
    <?php 
    $primary_color = get_setting('primary_color', '#667eea');
    // Ensure color has # prefix
    if (substr($primary_color, 0, 1) !== '#') {
        $primary_color = '#' . $primary_color;
    }
    // Convert hex to RGB for rgba
    $hex = ltrim($primary_color, '#');
    // Handle 3-digit hex codes
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    // Ensure we have 6 digits
    if (strlen($hex) === 6) {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    } else {
        // Fallback to default blue
        $r = 37;
        $g = 99;
        $b = 235;
        $primary_color = '#2563eb';
    }
    ?>
    <style>
        /* Theme tokens sourced from DB */
        :root {
            --primary-color: <?php echo $primary_color; ?>;
            --radius: 6px;
        }

        /* Flat theme overrides - remove gradients, cap radius */
        .welcome-section { background: var(--primary-color) !important; border-radius: var(--radius) !important; }
        .welcome-section::before { display: none !important; }

        .card, .live-sessions, .recent-lessons, .user-dropdown, .pack-card { border-radius: var(--radius) !important; }
        .btn, .logout-btn, .sidebar-toggle, .user-info-simple, .search-input { border-radius: var(--radius) !important; }

        /* Replace stat/icon gradients with flat primary */
        .stat-icon.primary, .stat-icon.success, .stat-icon.warning, .stat-icon.info { background: var(--primary-color) !important; }
        .progress-bar { background: var(--primary-color) !important; }

        /* Lesson and live icons flat colors (no gradients) */
        .live-icon { background: #ef4444 !important; border-radius: var(--radius) !important; }
        .lesson-icon { border-radius: var(--radius) !important; }
        .lesson-icon.video { background: #ef4444 !important; }
        .lesson-icon.pdf { background: #f59e0b !important; }
        .lesson-icon.exercise { background: #3b82f6 !important; }

        /* Sidebar/background flattening */
        .sidebar { background: var(--dark-blue) !important; }
        
        /* Use primary color from database for active nav links */
        .nav-link.active {
            background-color: rgba(<?php echo $r; ?>, <?php echo $g; ?>, <?php echo $b; ?>, 0.15);
            border-left-color: <?php echo $primary_color; ?>;
        }
        .nav-link:hover {
            border-left-color: <?php echo $primary_color; ?>;
        }
        
        <?php if ($is_rtl): ?>
        /* RTL nav link colors */
        .nav-link.active {
            border-left-color: transparent;
            border-right-color: <?php echo $primary_color; ?>;
        }
        .nav-link:hover {
            border-left-color: transparent;
            border-right-color: <?php echo $primary_color; ?>;
        }
        <?php endif; ?>
    </style>
    
    <?php if (isset($additional_css) && is_array($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <!-- Sidebar (Admin-style for Student) -->
    <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
    <aside class="admin-sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <?php 
                // Check for sidebar logo first, fallback to main logo
                $sidebar_logo_url = get_setting('sidebar_logo_url', '');
                if ($sidebar_logo_url) {
                    $logo_url = get_logo_url($sidebar_logo_url);
                } else {
                    $logo_url = get_logo_url();
                }
                if ($logo_url): ?>
                    <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="Logo" style="max-height: 60px; max-width: 200px; width: auto;">
                <?php else: ?>
                    <?php 
                    // Fallback to default logo with caching
                    $default_logo = get_logo_url('assets/images/logo.svg');
                    if (!$default_logo) {
                        $default_logo = get_logo_url('assets/images/logo.png');
                    }
                    if ($default_logo): ?>
                        <img src="<?php echo htmlspecialchars($default_logo); ?>" alt="Logo" style="max-height: 60px; max-width: 200px; width: auto;">
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <button class="sidebar-toggle" aria-label="Toggle Sidebar" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <nav class="sidebar-nav">
            <div class="nav-section">
                <h6 class="nav-section-title"><?php _e('main', 'Main'); ?></h6>
                <a href="dashboard.php" class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-home"></i></span>
                    <span class="nav-text"><?php _e('dashboard', 'Dashboard'); ?></span>
                </a>
                <a href="materials.php" class="nav-link <?php echo $current_page === 'materials.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-book"></i></span>
                    <span class="nav-text"><?php _e('materials', 'Materials'); ?></span>
                </a>
            </div>
            
            <div class="nav-section">
                <h6 class="nav-section-title"><?php _e('learning_tools', 'Learning Tools'); ?></h6>
                <a href="progress.php" class="nav-link <?php echo $current_page === 'progress.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-chart-line"></i></span>
                    <span class="nav-text"><?php _e('track_progress', 'Track Progress'); ?></span>
                </a>
                <a href="revision.php" class="nav-link <?php echo $current_page === 'revision.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-redo"></i></span>
                    <span class="nav-text"><?php _e('revision', 'Revision'); ?></span>
                </a>
                <a href="lives.php" class="nav-link disabled <?php echo $current_page === 'lives.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-video"></i></span>
                    <span class="nav-text"><?php _e('live_sessions', 'Live Sessions'); ?></span>
                    <span class="nav-lock"><i class="fas fa-lock"></i></span>
                </a>
            </div>
            
            <div class="nav-section">
                <h6 class="nav-section-title"><?php _e('account', 'Account'); ?></h6>
                <a href="activate-pack.php" class="nav-link <?php echo $current_page === 'activate-pack.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-key"></i></span>
                    <span class="nav-text"><?php _e('activate_pack', 'Activate Pack'); ?></span>
                </a>
                <a href="my-moyen.php" class="nav-link <?php echo $current_page === 'my-moyen.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-calculator"></i></span>
                    <span class="nav-text"><?php _e('my_moyen', 'My Moyen'); ?></span>
                </a>
                <a href="profile.php" class="nav-link <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-user"></i></span>
                    <span class="nav-text"><?php _e('my_profile', 'My Profile'); ?></span>
                </a>
                <a href="change-password.php" class="nav-link <?php echo $current_page === 'change-password.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-lock"></i></span>
                    <span class="nav-text"><?php _e('change_password', 'Change Password'); ?></span>
                </a>
            </div>
            
            <div class="nav-section">
                <h6 class="nav-section-title"><?php _e('community', 'Community'); ?></h6>
                <a href="../ForumBeta/index.php" class="nav-link">
                    <span class="nav-icon"><i class="fas fa-comments"></i></span>
                    <span class="nav-text"><?php _e('forum', 'Forum'); ?></span>
                </a>
            </div>
        </nav>
        
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn">
                <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span>
                <span class="nav-text"><?php _e('logout', 'Logout'); ?></span>
            </a>
        </div>
    </aside>
    
    <!-- Apply sidebar state immediately after sidebar element exists -->
    <script>
        (function() {
            function applySidebarStateNow() {
                if (window.__studentSidebarShouldBeCollapsed) {
                    const sidebar = document.getElementById('sidebar');
                    const mainContent = document.getElementById('mainContent');
                    
                    if (sidebar && mainContent) {
                        // Apply state immediately without transition
                        sidebar.classList.add('no-transition', 'collapsed');
                        mainContent.classList.add('no-transition', 'sidebar-collapsed');
                        
                        // Remove loading class from html
                        document.documentElement.classList.remove('sidebar-state-loading');
                        
                        // Re-enable transitions after a delay
                        setTimeout(function() {
                            sidebar.classList.remove('no-transition');
                            mainContent.classList.remove('no-transition');
                        }, 300);
                        
                        return true;
                    }
                }
                return false;
            }
            
            // Try immediately (elements should exist now)
            if (!applySidebarStateNow()) {
                // If not ready, try on DOMContentLoaded
                document.addEventListener('DOMContentLoaded', function() {
                    applySidebarStateNow();
                });
            }
        })();
    </script>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Header -->
        <header class="top-header">
            <div class="header-left">
                <div class="search-bar" id="searchBar">
                    <i class="fas fa-search search-icon" id="searchIcon"></i>
                    <input type="text" class="search-input" id="searchInput" placeholder="<?php _e('search_placeholder', 'Search courses, lessons...'); ?>" autocomplete="off" dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>">
                    <i class="fas fa-times search-close" id="searchClose" style="display: none;"></i>
                    <div class="search-suggestions" id="searchSuggestions"></div>
                </div>
            </div>
            
            <div class="header-right">
                <!-- Language Switcher -->
                <div class="language-switcher" style="display: flex; align-items: center; gap: 0.5rem; margin-right: 1rem;">
                    <a href="<?php echo htmlspecialchars($lang_switch_en); ?>" class="language-link <?php echo $current_lang === 'en' ? 'active' : ''; ?>" style="padding: 0.5rem 0.75rem; border-radius: 8px; background: <?php echo $current_lang === 'en' ? 'var(--light-blue)' : 'transparent'; ?>; color: var(--primary-blue); text-decoration: none; font-weight: <?php echo $current_lang === 'en' ? '600' : '500'; ?>; transition: all 0.3s ease; font-size: 0.875rem;" title="English">
                        English
                    </a>
                    <span style="color: #d1d5db;">|</span>
                    <a href="<?php echo htmlspecialchars($lang_switch_ar); ?>" class="language-link <?php echo $current_lang === 'ar' ? 'active' : ''; ?>" style="padding: 0.5rem 0.75rem; border-radius: 8px; background: <?php echo $current_lang === 'ar' ? 'var(--light-blue)' : 'transparent'; ?>; color: var(--primary-blue); text-decoration: none; font-weight: <?php echo $current_lang === 'ar' ? '600' : '500'; ?>; transition: all 0.3s ease; font-size: 0.875rem;" title="العربية">
                        العربية
                    </a>
                </div>
                
                <!-- CardNav Menu Container -->
                <div id="cardNavContainer" style="position: relative;"></div>
            </div>
        </header>
        
        <!-- Content Area -->
        <div class="content-area">
            <?php if (isset($error_message) && $error_message): ?>
                <div class="alert alert-danger" style="background: #fef2f2; color: #dc2626; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; border: 1px solid #fecaca;">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($success_message) && $success_message): ?>
                <div class="alert alert-success" style="background: #f0fdf4; color: #16a34a; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; border: 1px solid #bbf7d0;">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <script>
                // Toggle sidebar (desktop collapses, mobile slides)
                function toggleSidebar() {
                    const sidebar = document.getElementById('sidebar');
                    const mainContent = document.getElementById('mainContent');
                    if (window.innerWidth <= 768) {
                        sidebar.classList.toggle('mobile-open');
                    } else {
                        sidebar.classList.toggle('collapsed');
                        mainContent.classList.toggle('sidebar-collapsed');
                    }
                }
                
                // CardNav will be initialized below
                
                // Logout function
                function logout() {
                    if (confirm('<?php echo __('confirm_logout', 'Are you sure you want to logout?'); ?>')) {
                        window.location.href = '../logout.php';
                    }
                }
                
                // Close mobile sidebar when clicking outside
                document.addEventListener('click', function(event) {
                    const sidebar = document.getElementById('sidebar');
                    const toggleBtn = document.querySelector('.sidebar-toggle');
                    
                    if (window.innerWidth <= 768 && !sidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
                        sidebar.classList.remove('mobile-open');
                    }
                });

                // Close mobile sidebar with ESC
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        const sidebar = document.getElementById('sidebar');
                        sidebar.classList.remove('mobile-open');
                    }
                });
            </script>

    <!-- Search Functionality -->
    <script>
    (function() {
        const searchBar = document.getElementById('searchBar');
        const searchInput = document.getElementById('searchInput');
        const searchIcon = document.getElementById('searchIcon');
        const searchClose = document.getElementById('searchClose');
        const searchSuggestions = document.getElementById('searchSuggestions');
        
        let searchTimeout = null;
        let currentResults = [];
        let selectedIndex = -1;
        let isMobile = window.innerWidth <= 768;
        
        // Initialize mobile icon-only mode
        function initMobileSearch() {
            if (window.innerWidth <= 768) {
                searchBar.classList.add('mobile-icon-only');
                if (searchClose) searchClose.style.display = 'none';
            } else {
                searchBar.classList.remove('mobile-icon-only', 'mobile-expanded');
                if (searchClose) searchClose.style.display = searchInput.value.trim().length > 0 ? 'block' : 'none';
            }
        }
        
        initMobileSearch();
        window.addEventListener('resize', initMobileSearch);
        
        // Toggle mobile search (with touch support)
        if (searchIcon) {
            const expandMobileSearch = function(e) {
                if (window.innerWidth <= 768 && searchBar.classList.contains('mobile-icon-only')) {
                    e.preventDefault();
                    e.stopPropagation();
                    searchBar.classList.remove('mobile-icon-only');
                    searchBar.classList.add('mobile-expanded');
                    if (searchClose) searchClose.style.display = 'block';
                    // Focus input after a short delay to ensure the search bar is visible
                    setTimeout(() => {
                        searchInput.focus();
                        // On mobile, sometimes we need to trigger a click to show keyboard
                        if (window.innerWidth <= 768) {
                            searchInput.click();
                        }
                    }, 150);
                }
            };
            
            searchIcon.addEventListener('click', expandMobileSearch);
            searchIcon.addEventListener('touchend', expandMobileSearch);
        }
        
        // Close mobile search
        function closeMobileSearch() {
            if (window.innerWidth <= 768) {
                searchBar.classList.remove('mobile-expanded');
                searchBar.classList.add('mobile-icon-only');
                searchInput.value = '';
                hideSuggestions();
                if (searchClose) searchClose.style.display = 'none';
            }
        }
        
        // Close button handler
        if (searchClose) {
            searchClose.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (window.innerWidth <= 768) {
                    closeMobileSearch();
                } else {
                    // Desktop: just clear input
                    searchInput.value = '';
                    searchInput.focus();
                    hideSuggestions();
                    searchClose.style.display = 'none';
                }
            });
        }
        
        // Close on click outside (but not when clicking on suggestions)
        document.addEventListener('click', function(e) {
            // Don't close if clicking inside search bar or suggestions
            if (searchBar.contains(e.target) || searchSuggestions.contains(e.target)) {
                return;
            }
            // Only close mobile search if it's expanded
            if (window.innerWidth <= 768 && searchBar.classList.contains('mobile-expanded')) {
                closeMobileSearch();
            } else if (window.innerWidth > 768) {
                // Desktop: just hide suggestions
                hideSuggestions();
            }
        });
        
        // Search function
        function performSearch(query) {
            if (query.length < 2) {
                hideSuggestions();
                return;
            }
            
            showLoading();
            
            fetch(`api/search.php?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        currentResults = data.results || [];
                        displaySuggestions(currentResults);
                    } else {
                        showNoResults();
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    showNoResults();
                });
        }
        
        // Show loading state
        function showLoading() {
            searchSuggestions.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
            searchSuggestions.classList.add('show');
        }
        
        // Display suggestions
        function displaySuggestions(results) {
            if (results.length === 0) {
                showNoResults();
                return;
            }
            
            let html = '';
            results.forEach((result, index) => {
                const iconClass = result.type === 'subject' ? 'fa-book' : 
                                 result.type === 'chapter' ? 'fa-layer-group' : 
                                 'fa-graduation-cap';
                const color = result.color || '#6366f1';
                const typeLabel = result.type === 'subject' ? 'Subject' : 
                                 result.type === 'chapter' ? 'Chapter' : 
                                 'Lesson';
                
                html += `
                    <div class="suggestion-item" data-index="${index}" data-url="${result.url}">
                        <div class="suggestion-icon" style="background: ${color};">
                            <i class="fas ${iconClass}"></i>
                        </div>
                        <div class="suggestion-content">
                            <div class="suggestion-title">${escapeHtml(result.title)}</div>
                            ${result.description ? `<div class="suggestion-meta">${escapeHtml(result.description.substring(0, 60))}${result.description.length > 60 ? '...' : ''}</div>` : ''}
                        </div>
                        <div class="suggestion-type">${typeLabel}</div>
                    </div>
                `;
            });
            
            searchSuggestions.innerHTML = html;
            searchSuggestions.classList.add('show');
            selectedIndex = -1;
            
            // Add click and touch handlers for mobile compatibility
            searchSuggestions.querySelectorAll('.suggestion-item').forEach(item => {
                const handleSelection = function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const url = item.dataset.url;
                    if (url) {
                        // Close mobile search before navigating
                        if (window.innerWidth <= 768) {
                            closeMobileSearch();
                        }
                        window.location.href = url;
                    }
                };
                
                item.addEventListener('click', handleSelection);
                item.addEventListener('touchend', handleSelection);
            });
        }
        
        // Show no results
        function showNoResults() {
            searchSuggestions.innerHTML = '<div class="no-results">No results found</div>';
            searchSuggestions.classList.add('show');
        }
        
        // Hide suggestions
        function hideSuggestions() {
            searchSuggestions.classList.remove('show');
            currentResults = [];
            selectedIndex = -1;
        }
        
        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Input event handler (works for both keyboard and mobile input)
        if (searchInput) {
            const handleInput = function(e) {
                const query = e.target.value.trim();
                
                // Show/hide close button
                if (searchClose) {
                    if (window.innerWidth > 768) {
                        searchClose.style.display = query.length > 0 ? 'block' : 'none';
                    } else if (window.innerWidth <= 768 && searchBar.classList.contains('mobile-expanded')) {
                        searchClose.style.display = query.length > 0 ? 'block' : 'none';
                    }
                }
                
                clearTimeout(searchTimeout);
                
                if (query.length >= 2) {
                    searchTimeout = setTimeout(() => {
                        performSearch(query);
                    }, 300);
                } else {
                    hideSuggestions();
                }
            };
            
            // Support both input and keyup for better mobile compatibility
            searchInput.addEventListener('input', handleInput);
            searchInput.addEventListener('keyup', handleInput);
            
            // Also handle paste events
            searchInput.addEventListener('paste', function(e) {
                setTimeout(handleInput, 10);
            });
            
            // Keyboard navigation
            searchInput.addEventListener('keydown', function(e) {
                const items = searchSuggestions.querySelectorAll('.suggestion-item');
                
                if (e.key === 'Enter') {
                    e.preventDefault();
                    e.stopPropagation();
                    // Only allow Enter if suggestions are shown AND a suggestion is selected AND URL is valid
                    if (searchSuggestions.classList.contains('show') && 
                        selectedIndex >= 0 && 
                        items.length > 0 && 
                        items[selectedIndex] && 
                        items[selectedIndex].dataset.url) {
                        const url = items[selectedIndex].dataset.url;
                        // Ensure URL is valid and doesn't contain unwanted parameters
                        if (url && url.trim() && !url.includes('courses.php')) {
                            window.location.href = url;
                        }
                    }
                    // Prevent any other Enter action (no form submission, no navigation to courses.php)
                    return false;
                }
                
                if (!searchSuggestions.classList.contains('show')) return;
                
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
                    updateSelection(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = Math.max(selectedIndex - 1, -1);
                    updateSelection(items);
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    hideSuggestions();
                    closeMobileSearch();
                }
            });
            
            // Focus event
            searchInput.addEventListener('focus', function() {
                if (this.value.trim().length >= 2 && currentResults.length > 0) {
                    displaySuggestions(currentResults);
                }
            });
        }
        
        // Update selection highlight
        function updateSelection(items) {
            items.forEach((item, index) => {
                if (index === selectedIndex) {
                    item.classList.add('active');
                    item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                } else {
                    item.classList.remove('active');
                }
            });
        }
    })();
    </script>
    
    <!-- CardNav Script -->
    <script src="../assets/js/card-nav.js"></script>
    <script>
    // Initialize CardNav when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        const cardNavContainer = document.getElementById('cardNavContainer');
        if (cardNavContainer && typeof CardNav !== 'undefined') {
            // Get logo URL
            const logoUrl = '<?php echo get_logo_url() ?: ""; ?>';
            
            // Configure CardNav items based on user menu
            const cardNav = new CardNav({
                container: cardNavContainer,
                logo: logoUrl || '',
                logoAlt: '<?php echo htmlspecialchars(get_setting_lang("platform_name", "Educational Platform")); ?>',
                userName: '<?php echo htmlspecialchars($user_name); ?>',
                userInitial: '<?php echo strtoupper(substr($user_name, 0, 1)); ?>',
                items: [
                    {
                        label: '<?php _e("account", "Account"); ?>',
                        bgColor: '#0D0716',
                        textColor: '#fff',
                        links: [
                            { 
                                label: '<?php _e("my_profile", "My Profile"); ?>', 
                                ariaLabel: '<?php _e("my_profile", "My Profile"); ?>',
                                href: 'profile.php',
                                icon: 'fas fa-user'
                            },
                            { 
                                label: '<?php _e("change_password", "Change Password"); ?>', 
                                ariaLabel: '<?php _e("change_password", "Change Password"); ?>',
                                href: 'change-password.php',
                                icon: 'fas fa-lock'
                            },
                            { 
                                label: '<?php _e("activate_pack", "Activate Pack"); ?>', 
                                ariaLabel: '<?php _e("activate_pack", "Activate Pack"); ?>',
                                href: 'activate-pack.php',
                                icon: 'fas fa-key'
                            }
                        ]
                    },
                    {
                        label: '<?php _e("learning_tools", "Learning Tools"); ?>',
                        bgColor: '#170D27',
                        textColor: '#fff',
                        links: [
                            { 
                                label: '<?php _e("track_progress", "Track Progress"); ?>', 
                                ariaLabel: '<?php _e("track_progress", "Track Progress"); ?>',
                                href: 'progress.php',
                                icon: 'fas fa-chart-line'
                            },
                            { 
                                label: '<?php _e("revision", "Revision"); ?>', 
                                ariaLabel: '<?php _e("revision", "Revision"); ?>',
                                href: 'revision.php',
                                icon: 'fas fa-redo'
                            }
                        ]
                    },
                    {
                        label: '<?php _e("actions", "Actions"); ?>',
                        bgColor: '#271E37',
                        textColor: '#fff',
                        links: [
                            { 
                                label: '<?php _e("logout", "Logout"); ?>', 
                                ariaLabel: '<?php _e("logout", "Logout"); ?>',
                                href: '../logout.php',
                                icon: 'fas fa-sign-out-alt'
                            }
                        ]
                    }
                ],
                baseColor: '#fff',
                menuColor: '#000',
                buttonBgColor: '#2563eb',
                buttonTextColor: '#fff',
                buttonText: '<?php echo htmlspecialchars($user_name); ?>',
                buttonHref: 'profile.php',
                ease: 'power3.out'
            });
            
            // Store reference for potential cleanup
            window.cardNavInstance = cardNav;
        }
    });
    </script>
<?php } ?>
