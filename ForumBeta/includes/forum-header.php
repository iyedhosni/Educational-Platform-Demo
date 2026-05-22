<?php
// Forum Header - Reddit Style
if (!defined('FORUM_HEADER_INCLUDED')) {
    define('FORUM_HEADER_INCLUDED', true);
    
    // Functions should be loaded by main pages, but ensure they exist
    if (!function_exists('canStudentPost')) {
        if (file_exists(__DIR__ . '/forum_functions.php')) {
            require_once __DIR__ . '/forum_functions.php';
        }
    }
    
    $user_id = $_SESSION['user_id'] ?? null;
    $user_name = $_SESSION['user_name'] ?? 'Guest';
    $user_role = $_SESSION['user_role'] ?? null;
    $is_logged_in = is_logged_in();
    $can_post = function_exists('canStudentPost') ? canStudentPost($user_id) : false;
    $can_interact = function_exists('canInteractWithForum') ? canInteractWithForum($user_id) : false;
?>
<?php
// Get current language and RTL support
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

// Get language switcher URL
$current_url = $_SERVER['REQUEST_URI'];
$lang_switch_url = preg_replace('/[?&]lang=[^&]*/', '', $current_url);
$lang_switch_url = rtrim($lang_switch_url, '?');
$separator = strpos($lang_switch_url, '?') !== false ? '&' : '?';
$lang_switch_en = $lang_switch_url . $separator . 'lang=en';
$lang_switch_ar = $lang_switch_url . $separator . 'lang=ar';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" <?php echo $is_rtl ? 'dir="rtl"' : 'dir="ltr"'; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') . ' - ' : ''; ?>ForumBeta - <?php echo SITE_NAME; ?></title>
    
    <?php
    // Platform Icon (Favicon)
    if (function_exists('get_setting')) {
        $platform_icon_url = get_setting('platform_icon_url', '');
        if (!empty($platform_icon_url)) {
            $site_url_base = rtrim(get_setting('site_url', SITE_URL), '/');
            $icon_path = (strpos($platform_icon_url, 'http') === 0) ? $platform_icon_url : $site_url_base . '/' . $platform_icon_url;
            ?>
            <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars($icon_path, ENT_QUOTES, 'UTF-8'); ?>">
            <link rel="shortcut icon" type="image/x-icon" href="<?php echo htmlspecialchars($icon_path, ENT_QUOTES, 'UTF-8'); ?>">
            <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($icon_path, ENT_QUOTES, 'UTF-8'); ?>">
            <?php
        }
    }
    ?>
    
    <?php
    // SEO Meta Tags - Set these variables in the page before including header
    if (isset($seo_description) && !empty($seo_description)): ?>
        <meta name="description" content="<?php echo htmlspecialchars($seo_description, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    
    <?php if (isset($seo_keywords) && !empty($seo_keywords)): ?>
        <meta name="keywords" content="<?php echo htmlspecialchars($seo_keywords, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    
    <?php if (isset($post_url) && !empty($post_url)): ?>
        <link rel="canonical" href="<?php echo htmlspecialchars($post_url, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    
    <?php
    // Add hreflang tags for multilingual content
    if (isset($post_url) && !empty($post_url)): 
        $post_url_en = $post_url . (strpos($post_url, '?') !== false ? '&' : '?') . 'lang=en';
        $post_url_ar = $post_url . (strpos($post_url, '?') !== false ? '&' : '?') . 'lang=ar';
    ?>
        <link rel="alternate" hreflang="en" href="<?php echo htmlspecialchars($post_url_en, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="alternate" hreflang="ar" href="<?php echo htmlspecialchars($post_url_ar, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="alternate" hreflang="x-default" href="<?php echo htmlspecialchars($post_url, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    
    <?php
    // Open Graph Meta Tags (for Facebook, LinkedIn, etc.)
    if (isset($seo_title) || isset($page_title)): 
        $og_title = isset($seo_title) ? $seo_title : (isset($page_title) ? $page_title : SITE_NAME . ' Forum');
        $og_description = isset($seo_description) ? $seo_description : 'Join the discussion on ' . SITE_NAME . ' forum';
        $site_url_base = isset($site_url) ? $site_url : rtrim(get_setting('site_url', SITE_URL), '/');
        $og_url = isset($post_url) ? $post_url : $site_url_base . '/ForumBeta/';
        $og_image = isset($seo_image) ? $seo_image : '';
        $og_site_name = SITE_NAME . ' Forum';
    ?>
        <meta property="og:type" content="article">
        <meta property="og:title" content="<?php echo htmlspecialchars($og_title, ENT_QUOTES, 'UTF-8'); ?>">
        <meta property="og:description" content="<?php echo htmlspecialchars($og_description, ENT_QUOTES, 'UTF-8'); ?>">
        <meta property="og:url" content="<?php echo htmlspecialchars($og_url, ENT_QUOTES, 'UTF-8'); ?>">
        <meta property="og:site_name" content="<?php echo htmlspecialchars($og_site_name, ENT_QUOTES, 'UTF-8'); ?>">
        <?php if (!empty($og_image)): ?>
            <meta property="og:image" content="<?php echo htmlspecialchars($og_image, ENT_QUOTES, 'UTF-8'); ?>">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="<?php echo htmlspecialchars($og_title, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endif; ?>
    <?php endif; ?>
    
    <?php
    // Twitter Card Meta Tags
    if (isset($seo_title) || isset($page_title)): 
        $twitter_title = isset($seo_title) ? $seo_title : (isset($page_title) ? $page_title : SITE_NAME . ' Forum');
        $twitter_description = isset($seo_description) ? $seo_description : 'Join the discussion on ' . SITE_NAME . ' forum';
        $twitter_image = isset($seo_image) ? $seo_image : '';
    ?>
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="<?php echo htmlspecialchars($twitter_title, ENT_QUOTES, 'UTF-8'); ?>">
        <meta name="twitter:description" content="<?php echo htmlspecialchars($twitter_description, ENT_QUOTES, 'UTF-8'); ?>">
        <?php if (!empty($twitter_image)): ?>
            <meta name="twitter:image" content="<?php echo htmlspecialchars($twitter_image, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endif; ?>
    <?php endif; ?>
    
    <?php
    // Structured Data (JSON-LD) for better SEO
    if (isset($post) && isset($post_id)): 
        $site_url_base = isset($site_url) ? $site_url : rtrim(get_setting('site_url', SITE_URL), '/');
        $author_name = isset($post['author_username']) ? 'u/' . htmlspecialchars($post['author_username'], ENT_QUOTES, 'UTF-8') : 'Anonymous';
        $post_date = isset($post['created_at']) ? date('c', strtotime($post['created_at'])) : date('c');
        $post_modified = isset($post['updated_at']) ? date('c', strtotime($post['updated_at'])) : $post_date;
        $post_title_escaped = htmlspecialchars($post['title'] ?? 'Post', ENT_QUOTES, 'UTF-8');
        $post_content_escaped = isset($post['content']) ? htmlspecialchars(strip_tags($post['content']), ENT_QUOTES, 'UTF-8') : '';
        $current_post_url = isset($post_url) ? $post_url : ($site_url_base . '/ForumBeta/post.php?id=' . $post_id);
        $current_seo_description = isset($seo_description) ? $seo_description : ($post_content_escaped ?: 'View this post on ' . SITE_NAME . ' forum');
    ?>
        <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "DiscussionForumPosting",
            "headline": <?php echo json_encode($post_title_escaped, JSON_UNESCAPED_UNICODE); ?>,
            "description": <?php echo json_encode($current_seo_description, JSON_UNESCAPED_UNICODE); ?>,
            "url": <?php echo json_encode($current_post_url, JSON_UNESCAPED_UNICODE); ?>,
            "datePublished": <?php echo json_encode($post_date, JSON_UNESCAPED_UNICODE); ?>,
            "dateModified": <?php echo json_encode($post_modified, JSON_UNESCAPED_UNICODE); ?>,
            "author": {
                "@type": "Person",
                "name": <?php echo json_encode($author_name, JSON_UNESCAPED_UNICODE); ?>
            },
            "publisher": {
                "@type": "Organization",
                "name": <?php echo json_encode(SITE_NAME, JSON_UNESCAPED_UNICODE); ?>,
                "url": <?php echo json_encode($site_url_base, JSON_UNESCAPED_UNICODE); ?>
            },
            "mainEntityOfPage": {
                "@type": "WebPage",
                "@id": <?php echo json_encode($current_post_url, JSON_UNESCAPED_UNICODE); ?>
            }
            <?php if (isset($seo_image) && !empty($seo_image)): ?>,
            "image": <?php echo json_encode($seo_image, JSON_UNESCAPED_UNICODE); ?>
            <?php endif; ?>
        }
        </script>
    <?php endif; ?>
    <script>
        // Dropdown toggle functions
        function toggleViewStyleDropdown(event) {
            if (event) event.stopPropagation();
            const dropdown = document.getElementById('viewStyleDropdown');
            const languageDropdown = document.getElementById('languageDropdown');
            
            if (languageDropdown) languageDropdown.style.display = 'none';
            
            if (dropdown) {
                const isVisible = dropdown.style.display !== 'none';
                dropdown.style.display = isVisible ? 'none' : 'block';
                
                // Update aria-expanded
                const btn = event?.target?.closest('button') || document.querySelector('[onclick*="toggleViewStyleDropdown"]');
                if (btn) {
                    btn.setAttribute('aria-expanded', !isVisible);
                    // On mobile, position dropdown relative to button
                    if (!isVisible && window.innerWidth <= 960) {
                        positionDropdownFixed(dropdown, btn);
                    } else if (isVisible) {
                        // Reset positioning
                        dropdown.style.position = '';
                        dropdown.style.top = '';
                        dropdown.style.left = '';
                        dropdown.style.right = '';
                    }
                }
            }
        }
        
        function toggleLanguageDropdown(event) {
            if (event) event.stopPropagation();
            const dropdown = document.getElementById('languageDropdown');
            const viewStyleDropdown = document.getElementById('viewStyleDropdown');
            
            if (viewStyleDropdown) viewStyleDropdown.style.display = 'none';
            
            if (dropdown) {
                const isVisible = dropdown.style.display !== 'none';
                dropdown.style.display = isVisible ? 'none' : 'block';
                
                // Update aria-expanded
                const btn = event?.target?.closest('button') || document.querySelector('[onclick*="toggleLanguageDropdown"]');
                if (btn) {
                    btn.setAttribute('aria-expanded', !isVisible);
                    // On mobile, position dropdown relative to button
                    if (!isVisible && window.innerWidth <= 960) {
                        positionDropdownFixed(dropdown, btn);
                    } else if (isVisible) {
                        // Reset positioning
                        dropdown.style.position = '';
                        dropdown.style.top = '';
                        dropdown.style.left = '';
                        dropdown.style.right = '';
                    }
                }
            }
        }
        
        // Position dropdown using fixed positioning on mobile
        function positionDropdownFixed(dropdown, button) {
            const rect = button.getBoundingClientRect();
            const isRTL = document.documentElement.dir === 'rtl';
            
            dropdown.style.position = 'fixed';
            dropdown.style.top = (rect.bottom + 8) + 'px';
            
            // Position right-aligned by default, adjust for RTL
            if (isRTL) {
                dropdown.style.left = rect.left + 'px';
                dropdown.style.right = 'auto';
            } else {
                dropdown.style.right = (window.innerWidth - rect.right) + 'px';
                dropdown.style.left = 'auto';
            }
        }
        
        function changeViewStyle(view, event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            const postsContainer = document.getElementById('postsContainer');
            if (!postsContainer) return;
            
            // Remove all view classes
            postsContainer.className = postsContainer.className.replace(/forum-view-\w+/g, '');
            // Add new view class
            postsContainer.classList.add('forum-view-' + view);
            
            // Save to localStorage
            if (typeof Storage !== 'undefined') {
                localStorage.setItem('forumView', view);
            }
            
            // Update active state in dropdown
            document.querySelectorAll('.forum-view-option').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-view') === view);
            });
            
            // Close dropdown
            const dropdown = document.getElementById('viewStyleDropdown');
            if (dropdown) {
                dropdown.style.display = 'none';
                // Reset positioning
                dropdown.style.position = '';
                dropdown.style.top = '';
                dropdown.style.left = '';
                dropdown.style.right = '';
            }
            
            // Update button aria-expanded
            const btn = document.querySelector('[onclick*="toggleViewStyleDropdown"]');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            const viewStyleDropdown = document.getElementById('viewStyleDropdown');
            const languageDropdown = document.getElementById('languageDropdown');
            const viewStyleBtn = event.target.closest('[onclick*="toggleViewStyleDropdown"]');
            const languageBtn = event.target.closest('[onclick*="toggleLanguageDropdown"]');
            const viewStyleMenu = event.target.closest('#viewStyleDropdown');
            const languageMenu = event.target.closest('#languageDropdown');
            
            if (viewStyleDropdown && !viewStyleBtn && !viewStyleMenu) {
                viewStyleDropdown.style.display = 'none';
                // Reset positioning
                viewStyleDropdown.style.position = '';
                viewStyleDropdown.style.top = '';
                viewStyleDropdown.style.left = '';
                viewStyleDropdown.style.right = '';
                const btn = document.querySelector('[onclick*="toggleViewStyleDropdown"]');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
            
            if (languageDropdown && !languageBtn && !languageMenu) {
                languageDropdown.style.display = 'none';
                // Reset positioning
                languageDropdown.style.position = '';
                languageDropdown.style.top = '';
                languageDropdown.style.left = '';
                languageDropdown.style.right = '';
                const btn = document.querySelector('[onclick*="toggleLanguageDropdown"]');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        });
        
        // Update dropdown positions on window resize (mobile)
        window.addEventListener('resize', function() {
            if (window.innerWidth <= 960) {
                const viewStyleDropdown = document.getElementById('viewStyleDropdown');
                const languageDropdown = document.getElementById('languageDropdown');
                const viewStyleBtn = document.querySelector('[onclick*="toggleViewStyleDropdown"]');
                const languageBtn = document.querySelector('[onclick*="toggleLanguageDropdown"]');
                
                if (viewStyleDropdown && viewStyleDropdown.style.display !== 'none' && viewStyleBtn) {
                    positionDropdownFixed(viewStyleDropdown, viewStyleBtn);
                }
                if (languageDropdown && languageDropdown.style.display !== 'none' && languageBtn) {
                    positionDropdownFixed(languageDropdown, languageBtn);
                }
            }
        });
        
        // Initialize view style on page load
        document.addEventListener('DOMContentLoaded', function() {
            const savedView = localStorage.getItem('forumView') || 'card';
            const postsContainer = document.getElementById('postsContainer');
            if (postsContainer) {
                postsContainer.className = postsContainer.className.replace(/forum-view-\w+/g, '');
                postsContainer.classList.add('forum-view-' + savedView);
            }
            
            // Set active state in dropdown
            document.querySelectorAll('.forum-view-option').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-view') === savedView);
            });
        });
        
        // Apply collapsed state before body renders to prevent flash
        (function() {
            if (typeof Storage !== 'undefined') {
                const isCollapsed = localStorage.getItem('forumSidebarCollapsed') === 'true';
                if (isCollapsed) {
                    // Add class to html to prevent transitions
                    document.documentElement.classList.add('forum-sidebar-state-loading');
                    // Store state for later application
                    window.__forumSidebarShouldBeCollapsed = true;
                }
            }
        })();
    </script>
    <script>
        // Apply container padding immediately based on localStorage to prevent flash
        (function() {
            if (typeof Storage !== 'undefined') {
                const isCollapsed = localStorage.getItem('forumSidebarCollapsed') === 'true';
                // Always account for right sidebar
                const style = document.createElement('style');
                style.id = 'forum-container-initial-padding';
                if (isCollapsed) {
                    style.textContent = '.forum-container { padding-left: 20px !important; padding-right: 336px !important; }';
                } else {
                    style.textContent = '.forum-container { padding-right: 336px !important; }';
                }
                document.head.appendChild(style);
            }
        })();
    </script>
    <link rel="stylesheet" href="assets/css/forum.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Almarai:wght@300;400;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        // Forum translations for JavaScript
        window.forumTranslations = {
            follow: <?php echo json_encode(__('forum_follow', 'Follow'), JSON_UNESCAPED_UNICODE); ?>,
            unfollow: <?php echo json_encode(__('forum_unfollow', 'Unfollow'), JSON_UNESCAPED_UNICODE); ?>,
            report: <?php echo json_encode(__('forum_report', 'Report'), JSON_UNESCAPED_UNICODE); ?>
        };
    </script>
    
    <?php
    // Google Search Console Verification
    if (function_exists('get_setting')) {
        $search_engine_verification = get_setting('search_engine_verification', '');
        if (!empty($search_engine_verification)): ?>
            <meta name="google-site-verification" content="<?php echo htmlspecialchars($search_engine_verification, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endif;
    }
    ?>
    
    <?php
    // Meta Pixel (Facebook Pixel)
    if (function_exists('get_setting')) {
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
        <?php endif;
    }
    ?>
    
    <style>
        :root {
            <?php
            // Get colors from database using get_setting function
            if (function_exists('get_setting')) {
                $primary = get_setting('primary_color', '#ff4500');
            } else {
                // Fallback if get_setting doesn't exist
                global $db;
                try {
                    $primary_color = $db->fetchOne("SELECT setting_value FROM platform_settings WHERE setting_key = 'primary_color'");
                    $primary = $primary_color['setting_value'] ?? '#ff4500';
                } catch (Exception $e) {
                    $primary = '#ff4500';
                }
            }
            
            // Convert hex to RGB for hover calculation (make it 15% lighter)
            $primary_clean = ltrim($primary, '#');
            if (strlen($primary_clean) == 6 && ctype_xdigit($primary_clean)) {
                $r = hexdec(substr($primary_clean, 0, 2));
                $g = hexdec(substr($primary_clean, 2, 2));
                $b = hexdec(substr($primary_clean, 4, 2));
                
                // Make hover color 15% lighter using blend with white
                $hover_r = min(255, round($r + (255 - $r) * 0.15));
                $hover_g = min(255, round($g + (255 - $g) * 0.15));
                $hover_b = min(255, round($b + (255 - $b) * 0.15));
                $hover_color = sprintf("#%02x%02x%02x", $hover_r, $hover_g, $hover_b);
            } else {
                // Fallback: if primary is invalid, use default and calculate hover
                $primary = '#ff4500';
                $hover_color = '#ff6b33'; // 15% lighter orange
            }
            ?>
            --reddit-upvote: <?php echo htmlspecialchars($primary); ?>;
            --reddit-button: <?php echo htmlspecialchars($primary); ?>;
            --reddit-button-hover: <?php echo htmlspecialchars($hover_color); ?>;
        }
    </style>
</head>
<body>
    <header class="forum-header">
        <div class="forum-header-content">
            <button class="forum-mobile-sidebar-toggle" id="mobileSidebarToggle" onclick="toggleSidebar()" aria-label="Toggle sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <a href="index.php" class="forum-logo">
                <?php
                $logo_url = get_forum_logo_url();
                if ($logo_url): ?>
                    <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="Logo">
                <?php endif; ?>
            </a>
            
            <!-- Desktop Search (full width) -->
            <div class="forum-search forum-search-desktop">
                <i class="fas fa-search forum-search-icon"></i>
                <div class="forum-search-field" id="forumSearchField">
                    <div class="forum-search-chips" id="forumSearchChips"></div>
                    <input type="text" placeholder="<?php _e('forum_search_placeholder', 'Search Forum...'); ?>" id="forumSearchInput" autocomplete="off">
                </div>
                <div class="forum-search-suggestions" id="forumSearchSuggestions"></div>
            </div>
            
            <div class="forum-header-right">
                <!-- View Style Toggle -->
                <div class="forum-header-dropdown">
                    <button class="forum-header-icon-btn" onclick="toggleViewStyleDropdown(event)" title="<?php _e('forum_view_style', 'View Style'); ?>" aria-label="<?php _e('forum_view_style', 'View Style'); ?>" aria-expanded="false" aria-haspopup="true">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <div class="forum-header-dropdown-menu" id="viewStyleDropdown" style="display: none;">
                        <button class="forum-dropdown-item forum-view-option" data-view="card" onclick="changeViewStyle('card', event)">
                            <i class="fas fa-th-large"></i>
                            <span><?php _e('forum_card_view', 'Card View'); ?></span>
                        </button>
                        <button class="forum-dropdown-item forum-view-option" data-view="compact" onclick="changeViewStyle('compact', event)">
                            <i class="fas fa-list"></i>
                            <span><?php _e('forum_compact_view', 'Compact View'); ?></span>
                        </button>
                        <button class="forum-dropdown-item forum-view-option" data-view="classic" onclick="changeViewStyle('classic', event)">
                            <i class="fas fa-th"></i>
                            <span><?php _e('forum_classic_view', 'Classic View'); ?></span>
                        </button>
                    </div>
                </div>
                
                <!-- Language Switcher -->
                <div class="forum-header-dropdown">
                    <button class="forum-header-icon-btn" onclick="toggleLanguageDropdown(event)" title="<?php _e('forum_language', 'Language'); ?>" aria-label="<?php _e('forum_language', 'Language'); ?>" aria-expanded="false" aria-haspopup="true">
                        <i class="fas fa-globe"></i>
                    </button>
                    <div class="forum-header-dropdown-menu" id="languageDropdown" style="display: none;">
                        <a href="<?php echo htmlspecialchars($lang_switch_en ?? '?lang=en'); ?>" 
                           class="forum-dropdown-item <?php echo ($current_lang ?? 'ar') === 'en' ? 'active' : ''; ?>">
                            <i class="fas fa-check" style="display: <?php echo ($current_lang ?? 'ar') === 'en' ? 'inline' : 'none'; ?>;"></i>
                            <span><?php _e('forum_english', 'English'); ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($lang_switch_ar ?? '?lang=ar'); ?>" 
                           class="forum-dropdown-item <?php echo ($current_lang ?? 'ar') === 'ar' ? 'active' : ''; ?>">
                            <i class="fas fa-check" style="display: <?php echo ($current_lang ?? 'ar') === 'ar' ? 'inline' : 'none'; ?>;"></i>
                            <span><?php _e('forum_arabic', 'العربية'); ?></span>
                        </a>
                    </div>
                </div>
                
                <!-- Dashboard Button -->
                <?php if ($is_logged_in): ?>
                    <?php
                    // Determine dashboard URL based on user role
                    $dashboard_url = '../dashboard.php';
                    if ($user_role === 'student') {
                        $dashboard_url = '../student/dashboard.php';
                    } elseif ($user_role === 'teacher') {
                        $dashboard_url = '../teacher/dashboard.php';
                    } elseif ($user_role === 'admin') {
                        $dashboard_url = '../admin/dashboard.php';
                    }
                    ?>
                    <a href="<?php echo htmlspecialchars($dashboard_url); ?>" class="forum-header-icon-btn" title="<?php _e('forum_dashboard', 'Dashboard'); ?>" aria-label="<?php _e('forum_dashboard', 'Dashboard'); ?>">
                        <i class="fas fa-home"></i>
                    </a>
                <?php endif; ?>
                
                <!-- Mobile Search Icon -->
                <button class="forum-header-icon-btn forum-search-mobile-toggle" onclick="toggleMobileSearch()" title="Search" aria-label="Search">
                    <i class="fas fa-search"></i>
                </button>
                
                <!-- Create Post Icon -->
                <?php if ($is_logged_in && $can_post): ?>
                    <button onclick="openCreatePostModal()" class="forum-header-icon-btn" title="<?php _e('forum_create_post', 'Create Post'); ?>" aria-label="<?php _e('forum_create_post', 'Create Post'); ?>">
                        <i class="fas fa-plus"></i>
                    </button>
                <?php endif; ?>
                    
                    <!-- Notifications -->
                <?php if ($is_logged_in): ?>
                    <div class="forum-notifications-menu">
                        <button class="forum-header-icon-btn forum-notifications-btn" onclick="toggleNotifications(event)" id="notificationsBtn" aria-label="<?php _e('forum_notifications', 'Notifications'); ?>" title="<?php _e('forum_notifications', 'Notifications'); ?>" aria-expanded="false" aria-haspopup="true">
                            <i class="fas fa-bell"></i>
                            <span class="forum-notification-badge" id="notificationBadge" style="display: none;">0</span>
                        </button>
                        <div class="forum-notifications-dropdown" id="notificationsDropdown" style="display: none;">
                            <div class="forum-notifications-header">
                                <h3><?php _e('forum_notifications', 'Notifications'); ?></h3>
                                <button class="forum-mark-all-read" onclick="markAllNotificationsRead()" id="markAllReadBtn" style="display: none;">
                                    <?php _e('forum_mark_all_read', 'Mark all as read'); ?>
                                </button>
                            </div>
                            <div class="forum-notifications-list" id="notificationsList">
                                <div class="forum-notifications-loading"><?php _e('forum_loading', 'Loading...'); ?></div>
                            </div>
                            <div class="forum-notifications-empty" id="notificationsEmpty" style="display: none;">
                                <p><?php _e('forum_no_notifications', 'No notifications'); ?></p>
                            </div>
                        </div>
                        <div class="forum-notifications-overlay" id="notificationsOverlay" style="display: none;"></div>
                    </div>
                <?php endif; ?>
                    
                <!-- User Avatar -->
                <?php if ($is_logged_in): ?>
                    <div class="forum-user-menu">
                        <button class="forum-user-avatar-btn" onclick="toggleUserMenu(event)" title="User Menu" aria-expanded="false" aria-haspopup="true">
                            <div class="forum-user-avatar-small">
                                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                            </div>
                        </button>
                        
                        <div class="forum-user-dropdown" id="userDropdown" role="menu">
                            <a href="../student/profile.php" class="forum-dropdown-item" role="menuitem">
                                <i class="fas fa-user"></i>
                                <?php _e('forum_profile', 'Profile'); ?>
                            </a>
                            <?php if ($user_role === 'admin'): ?>
                                <a href="../admin/forum-posts.php" class="forum-dropdown-item" role="menuitem">
                                    <i class="fas fa-shield-alt"></i>
                                    <?php _e('forum_moderate', 'Moderate Posts'); ?>
                                </a>
                            <?php endif; ?>
                            <a href="../logout.php" class="forum-dropdown-item" role="menuitem">
                                <i class="fas fa-sign-out-alt"></i>
                                <?php _e('forum_logout', 'Logout'); ?>
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="../login.php" class="forum-header-icon-btn" title="<?php _e('forum_login', 'Log In'); ?>">
                        <i class="fas fa-sign-in-alt"></i>
                    </a>
                    <a href="../register.php" class="forum-btn forum-btn-primary forum-signup-btn" style="padding: 6px 16px; font-size: 14px;">
                        <span class="forum-signup-text"><?php _e('forum_sign_up', 'Sign Up'); ?></span>
                    </a>
                <?php endif; ?>
            </div>
            
            <!-- Mobile Search Overlay -->
            <div class="forum-mobile-search-overlay" id="mobileSearchOverlay" style="display: none;">
                <div class="forum-mobile-search-container">
                        <div class="forum-search forum-search-mobile">
                        <i class="fas fa-search forum-search-icon"></i>
                        <div class="forum-search-field" id="forumSearchFieldMobile">
                            <div class="forum-search-chips" id="forumSearchChipsMobile"></div>
                            <input type="text" placeholder="<?php _e('forum_search_placeholder', 'Search Forum...'); ?>" id="forumSearchInputMobile" autocomplete="off">
                        </div>
                        <div class="forum-search-suggestions" id="forumSearchSuggestionsMobile"></div>
                    </div>
                    <button class="forum-mobile-search-close" onclick="toggleMobileSearch()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
    </header>
    
    <style>
        .forum-user-menu {
            position: relative;
            display: inline-block;
        }
        
        .forum-user-dropdown {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            background-color: var(--reddit-card);
            border: 1px solid var(--reddit-border);
            border-radius: 4px;
            min-width: 200px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
            z-index: 1001;
            overflow: hidden;
            display: none;
        }
        
        .forum-user-dropdown.show {
            display: block;
        }
        
        .forum-dropdown-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 16px;
            color: var(--reddit-text);
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.2s;
            border-bottom: 1px solid var(--reddit-border);
        }
        
        .forum-dropdown-item:last-child {
            border-bottom: none;
        }
        
        .forum-dropdown-item:hover {
            background-color: var(--reddit-hover);
        }
        
        .forum-dropdown-item i {
            width: 16px;
            text-align: center;
            color: var(--reddit-text-muted);
        }
        
        .forum-view-toggle {
            display: flex;
            gap: 4px;
            align-items: center;
            margin-left: 8px;
        }
        
        .forum-view-btn {
            background: transparent;
            border: 1px solid var(--reddit-border);
            color: var(--reddit-text-muted);
            padding: 6px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
        }
        
        .forum-view-btn:hover {
            background-color: var(--reddit-hover);
            border-color: var(--reddit-border-hover);
            color: var(--reddit-text);
        }
        
        .forum-view-btn.active {
            background-color: var(--reddit-hover);
            border-color: var(--reddit-text);
            color: var(--reddit-text);
        }
        
        /* Notifications */
        .forum-notifications-menu {
            position: relative;
        }
        
        .forum-notifications-btn {
            position: relative;
            background: transparent;
            border: 1px solid var(--reddit-border);
            color: var(--reddit-text);
            padding: 6px 12px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            height: 40px;
        }
        
        .forum-notifications-btn:hover {
            background-color: var(--reddit-hover);
            border-color: var(--reddit-border-hover);
        }
        
        .forum-notification-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background-color: var(--reddit-upvote);
            color: white;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 10px;
            min-width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }
        
        .forum-notifications-dropdown {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            background-color: var(--reddit-card);
            border: 1px solid var(--reddit-border);
            border-radius: 8px;
            width: 380px;
            max-height: 500px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            z-index: 1000;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .forum-notifications-header {
            padding: 16px;
            border-bottom: 1px solid var(--reddit-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }
        
        .forum-notifications-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: var(--reddit-text);
        }
        
        .forum-mark-all-read {
            background: none;
            border: none;
            color: var(--reddit-link);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            transition: background-color 0.15s;
        }
        
        .forum-mark-all-read:hover {
            background-color: var(--reddit-hover);
        }
        
        .forum-notifications-list {
            overflow-y: auto;
            max-height: 400px;
            -webkit-overflow-scrolling: touch; /* Smooth scrolling on iOS */
        }
        
        .forum-notification-item {
            display: flex;
            gap: 12px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--reddit-border);
            text-decoration: none;
            color: var(--reddit-text);
            transition: background-color 0.15s;
        }
        
        .forum-notification-item:hover {
            background-color: var(--reddit-hover);
        }
        
        .forum-notification-item.unread {
            background-color: var(--reddit-hover);
            border-left: 3px solid var(--reddit-link);
        }
        
        .forum-notification-icon {
            flex-shrink: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        
        .forum-notification-content {
            flex: 1;
            min-width: 0;
        }
        
        .forum-notification-message {
            font-size: 14px;
            font-weight: 500;
            color: var(--reddit-text);
            margin-bottom: 4px;
        }
        
        .forum-notification-title {
            font-size: 12px;
            color: var(--reddit-text-muted);
            margin-bottom: 4px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .forum-notification-time {
            font-size: 11px;
            color: var(--reddit-text-muted);
        }
        
        .forum-notifications-empty {
            padding: 32px 16px;
            text-align: center;
            color: var(--reddit-text-muted);
        }
        
        .forum-notifications-loading {
            padding: 32px 16px;
            text-align: center;
            color: var(--reddit-text-muted);
        }
        
        @media (max-width: 640px) {
            /* Hide header view toggle on mobile (sidebar version is used instead) */
            .forum-header .forum-view-toggle {
                display: none;
            }
            
            .forum-notifications-dropdown {
                width: calc(100vw - 20px) !important;
                max-width: 380px;
                position: fixed !important;
                right: 10px !important;
                left: 10px !important;
                top: 64px !important;
                margin-top: 0 !important;
                max-height: calc(100vh - 80px) !important;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.5) !important;
            }
            
            .forum-notifications-menu {
                position: relative;
            }
            
            .forum-notifications-list {
                max-height: calc(100vh - 180px) !important;
            }
            
            .forum-notifications-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background-color: rgba(0, 0, 0, 0.5);
                z-index: 1001;
                display: none;
            }
            
            .forum-user-dropdown {
                right: 0;
                min-width: 180px;
                max-width: calc(100vw - 20px);
                position: fixed;
                top: auto;
                margin-top: 0;
            }
            
            .forum-user-menu {
                position: static;
            }
        }
        
        @media (max-width: 960px) {
            .forum-user-dropdown {
                z-index: 1002;
            }
            
            .forum-notifications-dropdown {
                z-index: 1002;
            }
            
            .forum-notifications-header {
                padding: 12px 16px;
            }
            
            .forum-notifications-header h3 {
                font-size: 15px;
            }
            
            .forum-notification-item {
                padding: 10px 12px;
                font-size: 13px;
            }
        }
        
        @media (max-width: 640px) {
            .forum-notifications-dropdown {
                border-radius: 8px 8px 0 0;
            }
            
            .forum-notifications-list {
                max-height: calc(100vh - 160px) !important;
            }
        }
    </style>
    
    <script>
        (function() {
            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
            function resetScroll() {
                window.scrollTo(0, 0);
            }
            window.addEventListener('pageshow', resetScroll);
            window.addEventListener('load', resetScroll);
        })();
        
        function toggleUserMenu(event) {
            if (event) {
                event.stopPropagation();
                event.preventDefault();
            }
            const dropdown = document.getElementById('userDropdown');
            const button = document.querySelector('.forum-user-avatar-btn');
            if (dropdown && button) {
                const isVisible = dropdown.classList.contains('show');
                const isMobile = window.innerWidth <= 960;
                
                if (isVisible) {
                    dropdown.classList.remove('show');
                    dropdown.style.display = 'none';
                    button.setAttribute('aria-expanded', 'false');
                } else {
                    dropdown.classList.add('show');
                    dropdown.style.display = 'block';
                    button.setAttribute('aria-expanded', 'true');
                    
                    // On mobile, position dropdown relative to button
                    if (isMobile) {
                        const buttonRect = button.getBoundingClientRect();
                        dropdown.style.position = 'fixed';
                        dropdown.style.top = (buttonRect.bottom + 8) + 'px';
                        dropdown.style.right = (window.innerWidth - buttonRect.right) + 'px';
                        dropdown.style.left = 'auto';
                    } else {
                        dropdown.style.position = 'absolute';
                        dropdown.style.top = 'calc(100% + 8px)';
                        dropdown.style.right = '0';
                        dropdown.style.left = 'auto';
                    }
                }
            }
        }
        
        // Close dropdown when clicking outside or on dropdown items
        document.addEventListener('click', function(event) {
            const menu = document.querySelector('.forum-user-menu');
            const dropdown = document.getElementById('userDropdown');
            const button = document.querySelector('.forum-user-avatar-btn');
            
            if (dropdown && menu && button) {
                // Check if click is outside the menu container
                const clickedInsideMenu = menu.contains(event.target);
                const clickedOnButton = button.contains(event.target);
                
                // Close if clicking outside, but allow button click to toggle
                if (!clickedInsideMenu) {
                    dropdown.classList.remove('show');
                dropdown.style.display = 'none';
                    button.setAttribute('aria-expanded', 'false');
                }
            }
        });
        
        // Handle touch events for mobile (improves responsiveness)
        document.addEventListener('touchstart', function(event) {
            const menu = document.querySelector('.forum-user-menu');
            const dropdown = document.getElementById('userDropdown');
            const button = document.querySelector('.forum-user-avatar-btn');
            
            if (dropdown && menu && button && dropdown.classList.contains('show')) {
                // Close if touching outside the menu
                if (!menu.contains(event.target)) {
                    dropdown.classList.remove('show');
                    dropdown.style.display = 'none';
                    button.setAttribute('aria-expanded', 'false');
                }
            }
        }, { passive: true });
        
        // Close dropdown when clicking on dropdown items
        document.addEventListener('DOMContentLoaded', function() {
            const dropdownItems = document.querySelectorAll('.forum-dropdown-item');
            const dropdown = document.getElementById('userDropdown');
            const button = document.querySelector('.forum-user-avatar-btn');
            
            dropdownItems.forEach(item => {
                item.addEventListener('click', function() {
                    if (dropdown) {
                        dropdown.classList.remove('show');
                        dropdown.style.display = 'none';
                        if (button) {
                            button.setAttribute('aria-expanded', 'false');
                        }
                    }
                });
            });
        });
        
        function removeForumFilter(filter) {
            const url = new URL(window.location.href);
            const params = Array.isArray(filter?.params) ? filter.params : [];
            params.forEach(param => url.searchParams.delete(param));
            if (filter?.remove && typeof filter.remove === 'object') {
                Object.keys(filter.remove).forEach(key => {
                    if (url.searchParams.get(key) === String(filter.remove[key])) {
                        url.searchParams.delete(key);
                    }
                });
            }
            const newQuery = url.searchParams.toString();
            window.location.href = url.pathname + (newQuery ? '?' + newQuery : '');
        }
        
        function renderForumSearchChips(filters) {
            // Render chips in both desktop and mobile containers
            const containers = [
                document.getElementById('forumSearchChips'),
                document.getElementById('forumSearchChipsMobile')
            ].filter(Boolean);
            
            if (!containers.length) return;
            
            containers.forEach(container => {
                container.innerHTML = '';
                if (!filters || !filters.length) {
                    container.style.display = 'none';
                    updateSearchIconIndicators();
                    return;
                }
                
                container.style.display = 'flex';
                filters.forEach(filter => {
                    const chip = document.createElement('div');
                    chip.className = 'forum-search-chip';
                    
                    const label = document.createElement('span');
                    label.textContent = filter.label || '';
                    chip.appendChild(label);
                    
                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'forum-search-chip-remove';
                    removeBtn.setAttribute('aria-label', 'Remove filter');
                    removeBtn.innerHTML = '&times;';
                    removeBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        removeForumFilter(filter);
                    });
                    
                    chip.appendChild(removeBtn);
                    container.appendChild(chip);
                });
                updateSearchIconIndicators();
            });
        }
        
        // Update search icon indicators for both desktop and mobile
        function updateSearchIconIndicators() {
            const desktopSearchInput = document.getElementById('forumSearchInput');
            const mobileSearchInput = document.getElementById('forumSearchInputMobile');
            const desktopChips = document.getElementById('forumSearchChips');
            const mobileChips = document.getElementById('forumSearchChipsMobile');
            const desktopIcon = document.querySelector('.forum-search-desktop .forum-search-icon');
            const mobileIcon = document.querySelector('.forum-search-mobile .forum-search-icon');
            const mobileToggleButton = document.querySelector('.forum-search-mobile-toggle');
            
            // Check if there's an active search or filter
            const hasDesktopQuery = desktopSearchInput && desktopSearchInput.value.trim().length > 0;
            const hasMobileQuery = mobileSearchInput && mobileSearchInput.value.trim().length > 0;
            const hasDesktopFilters = desktopChips && desktopChips.children.length > 0;
            const hasMobileFilters = mobileChips && mobileChips.children.length > 0;
            const hasActiveSearch = hasDesktopQuery || hasMobileQuery || hasDesktopFilters || hasMobileFilters;
            
            // Update desktop search icon
            if (desktopIcon) {
                if (hasDesktopQuery || hasDesktopFilters) {
                    desktopIcon.classList.add('has-active-search');
                } else {
                    desktopIcon.classList.remove('has-active-search');
                }
            }
            
            // Update mobile search icon (inside search field)
            if (mobileIcon) {
                if (hasMobileQuery || hasMobileFilters) {
                    mobileIcon.classList.add('has-active-search');
                } else {
                    mobileIcon.classList.remove('has-active-search');
                }
            }
            
            // Update mobile search toggle button (the button that opens the overlay)
            if (mobileToggleButton) {
                if (hasActiveSearch) {
                    mobileToggleButton.classList.add('has-active-search');
                } else {
                    mobileToggleButton.classList.remove('has-active-search');
                }
            }
        }
        
        function buildForumIndexUrl(params = {}) {
            const marker = '/ForumBeta/';
            const path = window.location.pathname;
            let base = 'index.php';
            if (path.includes(marker)) {
                base = path.substring(0, path.indexOf(marker) + marker.length) + 'index.php';
            }
            const query = new URLSearchParams(params);
            const qs = query.toString();
            return base + (qs ? '?' + qs : '');
        }
        
        // Search functionality
        (function initForumSearch() {
            const searchInput = document.getElementById('forumSearchInput');
            if (!searchInput) return;
            
            searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                    e.preventDefault();
                const query = this.value.trim();
                if (query) {
                        window.location.href = buildForumIndexUrl({ search: query });
                    } else {
                        window.location.href = buildForumIndexUrl();
                    }
                }
            });
        })();
        
        function setupForumSearchSuggestions() {
            const searchInput = document.getElementById('forumSearchInput');
            const suggestionsEl = document.getElementById('forumSearchSuggestions');
            if (!searchInput || !suggestionsEl) return;
            
            const materials = Array.isArray(window.forumSearchMaterials) ? window.forumSearchMaterials : [];
            const chapters = Array.isArray(window.forumSearchChapters) ? window.forumSearchChapters : [];
            if (!materials.length && !chapters.length) {
                return;
            }
            
            function hideSuggestions() {
                suggestionsEl.classList.remove('active');
                suggestionsEl.innerHTML = '';
            }
            
            function buildSuggestionItem(type, data) {
                const div = document.createElement('div');
                div.className = 'forum-search-suggestion';
                div.dataset.type = type;
                div.dataset.id = data.id;
                
                const label = document.createElement('span');
                label.className = 'forum-search-suggestion-label';
                label.textContent = data.name;
                div.appendChild(label);
                
                if (data.meta) {
                    const meta = document.createElement('span');
                    meta.className = 'forum-search-suggestion-meta';
                    meta.textContent = data.meta;
                    div.appendChild(meta);
                }
                
                return div;
            }
            
            let userFetchController = null;
            
            async function fetchUsers(term) {
                const apiBase = window.location.pathname.includes('/ForumBeta/') 
                    ? 'api/search-users.php' 
                    : 'ForumBeta/api/search-users.php';
                try {
                    if (userFetchController) {
                        userFetchController.abort();
                    }
                    userFetchController = new AbortController();
                    const resp = await fetch(`${apiBase}?q=${encodeURIComponent(term)}&limit=8`, {
                        signal: userFetchController.signal
                    });
                    if (!resp.ok) return [];
                    const data = await resp.json();
                    return (data && data.success && Array.isArray(data.users)) ? data.users : [];
                } catch (e) {
                    return [];
                }
            }
            
            async function renderSuggestions(term) {
                const query = term.trim().toLowerCase();
                if (!query) {
                    hideSuggestions();
                    return;
                }
                
                const materialMatches = materials
                    .filter(item => item.name && item.name.toLowerCase().includes(query))
                    .slice(0, 6);
                
                const chapterMatches = chapters
                    .filter(item => item.name && item.name.toLowerCase().includes(query))
                    .slice(0, 6);
                
                // Fetch user matches from API
                const userMatches = await fetchUsers(query);
                
                suggestionsEl.innerHTML = '';
                
                if (!materialMatches.length && !chapterMatches.length && !userMatches.length) {
                    const empty = document.createElement('div');
                    empty.className = 'forum-search-suggestions-empty';
                    empty.textContent = 'No matches found';
                    suggestionsEl.appendChild(empty);
                    suggestionsEl.classList.add('active');
                    return;
                }
                
                materialMatches.forEach(item => {
                    suggestionsEl.appendChild(buildSuggestionItem('material', {
                        id: item.id,
                        name: item.name,
                        meta: item.level ? `Material • ${item.level}` : 'Material'
                    }));
                });
                
                chapterMatches.forEach(item => {
                    suggestionsEl.appendChild(buildSuggestionItem('chapter', {
                        id: item.id,
                        name: item.name,
                        meta: item.material ? `Chapter • ${item.material}` : 'Chapter'
                    }));
                });
                
                userMatches.forEach(u => {
                    const display = u.username ? ('u/' + u.username) : (u.full_name || 'User');
                    const meta = u.full_name && u.username ? u.full_name : (u.username ? 'User' : '');
                    suggestionsEl.appendChild(buildSuggestionItem('user', {
                        id: u.id,
                        name: display,
                        meta
                    }));
                });
                
                suggestionsEl.classList.add('active');
            }
            
            searchInput.addEventListener('input', function() {
                renderSuggestions(this.value || '');
                updateSearchIconIndicators();
            });
            
            searchInput.addEventListener('focus', function() {
                renderSuggestions(this.value || '');
                updateSearchIconIndicators();
            });
            
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    hideSuggestions();
                }
            });
            
            document.addEventListener('click', function(e) {
                if (!suggestionsEl.contains(e.target) && e.target !== searchInput) {
                    hideSuggestions();
                }
            });
            
            suggestionsEl.addEventListener('mousedown', function(e) {
                const suggestion = e.target.closest('.forum-search-suggestion');
                if (!suggestion) return;
                e.preventDefault();
                
                const type = suggestion.dataset.type;
                const id = suggestion.dataset.id;
                if (!type || !id) return;
                
                if (type === 'user') {
                    // Navigate directly to user's profile
                    searchInput.value = '';
                    window.location.href = 'profile.php?id=' + id;
                    return;
                }
                // Clear free-text search when selecting a structured suggestion
                // so typing "ma" then choosing "Mathematics" doesn't keep "ma"
                searchInput.value = '';
                const params = {};
                if (type === 'material') {
                    params.material = id;
                } else if (type === 'chapter') {
                    params.chapter = id;
                }
                window.location.href = buildForumIndexUrl(params);
            });
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('forumSearchInput');
            if (searchInput && typeof window.initialForumSearchValue !== 'undefined') {
                searchInput.value = window.initialForumSearchValue || '';
            }
            renderForumSearchChips(window.initialForumFilters || []);
            setupForumSearchSuggestions();
            updateSearchIconIndicators();
        });
        
        // Notifications functionality
        let notificationsPollInterval = null;
        
        function loadNotifications() {
            const apiUrl = window.location.pathname.includes('/ForumBeta/') 
                ? 'api/notifications.php' 
                : 'ForumBeta/api/notifications.php';
            
            fetch(apiUrl + '?action=list&limit=20')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        displayNotifications(data.notifications);
                        updateNotificationBadge();
                    } else {
                        console.error('Error loading notifications:', data.message || 'Unknown error');
                    }
                })
                .catch(error => {
                    console.error('Error loading notifications:', error);
                });
        }
        
        function updateNotificationBadge() {
            const apiUrl = window.location.pathname.includes('/ForumBeta/') 
                ? 'api/notifications.php' 
                : 'ForumBeta/api/notifications.php';
            
            fetch(apiUrl + '?action=count')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok: ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const badge = document.getElementById('notificationBadge');
                        if (badge) {
                            if (data.count > 0) {
                                badge.textContent = data.count > 99 ? '99+' : data.count;
                                badge.style.display = 'flex';
                            } else {
                                badge.style.display = 'none';
                            }
                        }
                    } else {
                        console.error('Error updating notification badge:', data.message || 'Unknown error');
                    }
                })
                .catch(error => {
                    console.error('Error updating notification badge:', error);
                });
        }
        
        function displayNotifications(notifications) {
            const list = document.getElementById('notificationsList');
            const empty = document.getElementById('notificationsEmpty');
            const markAllBtn = document.getElementById('markAllReadBtn');
            
            if (notifications.length === 0) {
                list.style.display = 'none';
                empty.style.display = 'block';
                markAllBtn.style.display = 'none';
                return;
            }
            
            list.style.display = 'block';
            empty.style.display = 'none';
            
            const hasUnread = notifications.some(n => !n.is_read);
            markAllBtn.style.display = hasUnread ? 'block' : 'none';
            
            list.innerHTML = notifications.map(notif => {
                const timeAgo = getTimeAgo(notif.created_at);
                const readClass = notif.is_read ? '' : 'unread';
                let icon = 'fa-bell';
                let iconColor = 'var(--reddit-link)';
                if (notif.type === 'reply') {
                    icon = 'fa-comment';
                    iconColor = 'var(--reddit-link)';
                } else if (notif.type === 'post_approved') {
                    icon = 'fa-check-circle';
                    iconColor = 'var(--reddit-upvote)';
                } else if (notif.type === 'post_rejected') {
                    icon = 'fa-times-circle';
                    iconColor = 'var(--reddit-text-muted)';
                } else if (notif.type === 'follow') {
                    icon = 'fa-user-plus';
                    iconColor = 'var(--reddit-upvote)';
                }
                
                let link = '#';
                const postId = notif.post_id || (notif.related_type === 'post' ? notif.related_id : null);
                if (postId) {
                    link = 'post.php?id=' + postId;
                    if (notif.related_type === 'reply') {
                        link += '#reply-' + notif.related_id;
                    }
                } else if (notif.type === 'follow' && notif.related_type === 'user' && notif.related_id) {
                    link = 'profile.php?id=' + notif.related_id;
                }
                
                return `
                    <a href="${link}" class="forum-notification-item ${readClass}" onclick="markNotificationRead(${notif.id}, event)">
                        <div class="forum-notification-icon" style="color: ${iconColor};">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div class="forum-notification-content">
                            <div class="forum-notification-message">${escapeHtml(notif.message)}</div>
                            ${notif.post_title ? `<div class="forum-notification-title">${escapeHtml(notif.post_title)}</div>` : ''}
                            <div class="forum-notification-time">${timeAgo}</div>
                        </div>
                    </a>
                `;
            }).join('');
        }
        
        function markNotificationRead(notificationId, event) {
            event.preventDefault();
            const href = event.currentTarget.href;
            
            const apiUrl = window.location.pathname.includes('/ForumBeta/') 
                ? 'api/notifications.php' 
                : 'ForumBeta/api/notifications.php';
            
            fetch(apiUrl + '?action=mark_read', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'notification_id=' + notificationId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateNotificationBadge();
                    loadNotifications();
                    // Navigate to the link
                    if (href && href !== '#') {
                        window.location.href = href;
                    }
                }
            })
            .catch(error => {
                console.error('Error marking notification as read:', error);
                // Still navigate even if marking as read fails
                if (href && href !== '#') {
                    window.location.href = href;
                }
            });
        }
        
        function markAllNotificationsRead() {
            const apiUrl = window.location.pathname.includes('/ForumBeta/') 
                ? 'api/notifications.php' 
                : 'ForumBeta/api/notifications.php';
            
            fetch(apiUrl + '?action=mark_all_read', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateNotificationBadge();
                    loadNotifications();
                }
            })
            .catch(error => {
                console.error('Error marking all notifications as read:', error);
            });
        }
        
        function toggleNotifications(event) {
            if (event) {
                event.stopPropagation();
                event.preventDefault();
            }
            const dropdown = document.getElementById('notificationsDropdown');
            const button = document.getElementById('notificationsBtn');
            const isMobile = window.innerWidth <= 960;
            const isVisible = dropdown.style.display === 'block';
            
            if (!isVisible) {
                dropdown.style.display = 'block';
                if (button) {
                    button.setAttribute('aria-expanded', 'true');
                }
                
                // On mobile, position dropdown below header with overlay
                const overlay = document.getElementById('notificationsOverlay');
                if (isMobile) {
                    dropdown.style.position = 'fixed';
                    dropdown.style.top = '64px';
                    dropdown.style.left = '10px';
                    dropdown.style.right = '10px';
                    dropdown.style.width = 'calc(100vw - 20px)';
                    dropdown.style.maxWidth = '380px';
                    dropdown.style.maxHeight = 'calc(100vh - 80px)';
                    // Show overlay on mobile
                    if (overlay) {
                        overlay.style.display = 'block';
                    }
                } else {
                    dropdown.style.position = 'absolute';
                    dropdown.style.top = 'calc(100% + 8px)';
                    dropdown.style.right = '0';
                    dropdown.style.left = 'auto';
                    dropdown.style.width = '380px';
                    dropdown.style.maxHeight = '500px';
                    // Hide overlay on desktop
                    if (overlay) {
                        overlay.style.display = 'none';
                    }
                }
                
                loadNotifications();
                // Start polling for new notifications every 30 seconds
                if (!notificationsPollInterval) {
                    notificationsPollInterval = setInterval(() => {
                        updateNotificationBadge();
                        if (dropdown.style.display === 'block') {
                            loadNotifications();
                        }
                    }, 30000);
                }
            } else {
                dropdown.style.display = 'none';
                if (button) {
                    button.setAttribute('aria-expanded', 'false');
                }
                // Hide overlay when closing
                const overlay = document.getElementById('notificationsOverlay');
                if (overlay) {
                    overlay.style.display = 'none';
                }
            }
        }
        
        function getTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000);
            
            if (diff < 60) return 'just now';
            if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
            if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
            if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
            return date.toLocaleDateString();
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Close notifications dropdown when clicking outside or on overlay
        document.addEventListener('click', function(event) {
            const menu = document.querySelector('.forum-notifications-menu');
            const dropdown = document.getElementById('notificationsDropdown');
            const button = document.getElementById('notificationsBtn');
            const overlay = document.getElementById('notificationsOverlay');
            
            // Close if clicking on overlay
            if (event.target === overlay) {
                if (dropdown) dropdown.style.display = 'none';
                if (button) button.setAttribute('aria-expanded', 'false');
                if (overlay) overlay.style.display = 'none';
                return;
            }
            
            if (dropdown && menu && button) {
                // Check if click is outside the menu container
                if (!menu.contains(event.target)) {
                dropdown.style.display = 'none';
                    button.setAttribute('aria-expanded', 'false');
                    if (overlay) overlay.style.display = 'none';
                }
            }
        });
        
        // Handle touch events for mobile notifications
        document.addEventListener('touchstart', function(event) {
            const menu = document.querySelector('.forum-notifications-menu');
            const dropdown = document.getElementById('notificationsDropdown');
            const button = document.getElementById('notificationsBtn');
            const overlay = document.getElementById('notificationsOverlay');
            
            // Close if touching overlay
            if (event.target === overlay) {
                if (dropdown) dropdown.style.display = 'none';
                if (button) button.setAttribute('aria-expanded', 'false');
                if (overlay) overlay.style.display = 'none';
                return;
            }
            
            if (dropdown && menu && button && dropdown.style.display === 'block') {
                // Close if touching outside the menu
                if (!menu.contains(event.target)) {
                    dropdown.style.display = 'none';
                    button.setAttribute('aria-expanded', 'false');
                    if (overlay) overlay.style.display = 'none';
                }
            }
        }, { passive: true });
        
        // Load notifications on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateNotificationBadge();
            // Poll for new notifications every 60 seconds
            setInterval(updateNotificationBadge, 60000);
        });
        
        // Mobile search toggle
        function toggleMobileSearch() {
            const overlay = document.getElementById('mobileSearchOverlay');
            if (overlay) {
                const isVisible = overlay.style.display !== 'none';
                overlay.style.display = isVisible ? 'none' : 'block';
                
                if (!isVisible) {
                    // Focus on search input when opening
                    setTimeout(() => {
                        const input = document.getElementById('forumSearchInputMobile');
                        if (input) {
                            input.focus();
                            // Setup mobile search suggestions if not already done
                            setupMobileSearchSuggestions();
                        }
                    }, 100);
                } else {
                    // Hide suggestions when closing
                    const suggestionsEl = document.getElementById('forumSearchSuggestionsMobile');
                    if (suggestionsEl) {
                        suggestionsEl.classList.remove('active');
                        suggestionsEl.innerHTML = '';
                    }
                }
            }
        }
        
        // Setup mobile search suggestions
        function setupMobileSearchSuggestions() {
            const searchInput = document.getElementById('forumSearchInputMobile');
            const suggestionsEl = document.getElementById('forumSearchSuggestionsMobile');
            if (!searchInput || !suggestionsEl) return;
            
            // Check if already set up
            if (searchInput.dataset.suggestionsSetup === 'true') return;
            searchInput.dataset.suggestionsSetup = 'true';
            
            const materials = Array.isArray(window.forumSearchMaterials) ? window.forumSearchMaterials : [];
            const chapters = Array.isArray(window.forumSearchChapters) ? window.forumSearchChapters : [];
            
            function hideSuggestions() {
                suggestionsEl.classList.remove('active');
                suggestionsEl.innerHTML = '';
            }
            
            function buildSuggestionItem(type, data) {
                const div = document.createElement('div');
                div.className = 'forum-search-suggestion';
                div.dataset.type = type;
                div.dataset.id = data.id;
                
                const label = document.createElement('span');
                label.className = 'forum-search-suggestion-label';
                label.textContent = data.name;
                div.appendChild(label);
                
                if (data.meta) {
                    const meta = document.createElement('span');
                    meta.className = 'forum-search-suggestion-meta';
                    meta.textContent = data.meta;
                    div.appendChild(meta);
                }
                
                return div;
            }
            
            let userFetchController = null;
            
            async function fetchUsers(term) {
                const apiBase = window.location.pathname.includes('/ForumBeta/') 
                    ? 'api/search-users.php' 
                    : 'ForumBeta/api/search-users.php';
                try {
                    if (userFetchController) {
                        userFetchController.abort();
                    }
                    userFetchController = new AbortController();
                    const resp = await fetch(`${apiBase}?q=${encodeURIComponent(term)}&limit=8`, {
                        signal: userFetchController.signal
                    });
                    if (!resp.ok) return [];
                    const data = await resp.json();
                    return (data && data.success && Array.isArray(data.users)) ? data.users : [];
                } catch (e) {
                    return [];
                }
            }
            
            async function renderSuggestions(term) {
                const query = term.trim().toLowerCase();
                if (!query) {
                    hideSuggestions();
                    return;
                }
                
                const materialMatches = materials
                    .filter(item => item.name && item.name.toLowerCase().includes(query))
                    .slice(0, 6);
                
                const chapterMatches = chapters
                    .filter(item => item.name && item.name.toLowerCase().includes(query))
                    .slice(0, 6);
                
                // Fetch user matches from API
                const userMatches = await fetchUsers(query);
                
                suggestionsEl.innerHTML = '';
                
                if (!materialMatches.length && !chapterMatches.length && !userMatches.length) {
                    const empty = document.createElement('div');
                    empty.className = 'forum-search-suggestions-empty';
                    empty.textContent = 'No matches found';
                    suggestionsEl.appendChild(empty);
                    suggestionsEl.classList.add('active');
                    return;
                }
                
                materialMatches.forEach(item => {
                    suggestionsEl.appendChild(buildSuggestionItem('material', {
                        id: item.id,
                        name: item.name,
                        meta: item.level ? `Material • ${item.level}` : 'Material'
                    }));
                });
                
                chapterMatches.forEach(item => {
                    suggestionsEl.appendChild(buildSuggestionItem('chapter', {
                        id: item.id,
                        name: item.name,
                        meta: item.material ? `Chapter • ${item.material}` : 'Chapter'
                    }));
                });
                
                userMatches.forEach(u => {
                    const display = u.username ? ('u/' + u.username) : (u.full_name || 'User');
                    const meta = u.full_name && u.username ? u.full_name : (u.username ? 'User' : '');
                    suggestionsEl.appendChild(buildSuggestionItem('user', {
                        id: u.id,
                        name: display,
                        meta
                    }));
                });
                
                suggestionsEl.classList.add('active');
            }
            
            searchInput.addEventListener('input', function() {
                renderSuggestions(this.value || '');
                updateSearchIconIndicators();
            });
            
            searchInput.addEventListener('focus', function() {
                renderSuggestions(this.value || '');
                updateSearchIconIndicators();
            });
            
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    hideSuggestions();
                }
            });
            
            document.addEventListener('click', function(e) {
                if (!suggestionsEl.contains(e.target) && e.target !== searchInput && !e.target.closest('.forum-mobile-search-overlay')) {
                    hideSuggestions();
                }
            });
            
            suggestionsEl.addEventListener('mousedown', function(e) {
                const suggestion = e.target.closest('.forum-search-suggestion');
                if (!suggestion) return;
                e.preventDefault();
                
                const type = suggestion.dataset.type;
                const id = suggestion.dataset.id;
                if (!type || !id) return;
                
                if (type === 'user') {
                    // Navigate directly to user's profile
                    searchInput.value = '';
                    window.location.href = 'profile.php?id=' + id;
                    return;
                }
                // Clear free-text search when selecting a structured suggestion
                searchInput.value = '';
                const params = {};
                if (type === 'material') {
                    params.material = id;
                } else if (type === 'chapter') {
                    params.chapter = id;
                }
                window.location.href = buildForumIndexUrl(params);
            });
        }
        
        // View toggle functionality - works with sidebar buttons
        document.addEventListener('DOMContentLoaded', function() {
            // Find all view toggle containers (sidebar and header if exists)
            const viewToggles = document.querySelectorAll('.forum-view-toggle');
                const savedView = localStorage.getItem('forumView') || 'card';
                const postsContainer = document.getElementById('postsContainer');
                
                // Set initial view
            if (postsContainer) {
                postsContainer.className = 'forum-view-' + savedView;
            }
            
            // Initialize all view toggle buttons
            viewToggles.forEach(viewToggle => {
                const viewButtons = viewToggle.querySelectorAll('.forum-view-btn');
                
                // Set initial active state
                viewButtons.forEach(btn => {
                    if (btn.dataset.view === savedView) {
                        btn.classList.add('active');
                    } else {
                        btn.classList.remove('active');
                    }
                });
                
                // Handle view toggle clicks
                viewButtons.forEach(btn => {
                    btn.addEventListener('click', function() {
                        const view = this.dataset.view;
                        
                        // Update active state in all toggle containers
                        document.querySelectorAll('.forum-view-btn').forEach(b => {
                            if (b.dataset.view === view) {
                                b.classList.add('active');
                            } else {
                                b.classList.remove('active');
                            }
                        });
                        
                        // Save preference
                        localStorage.setItem('forumView', view);
                        
                        // Apply view class
                        if (postsContainer) {
                            postsContainer.className = 'forum-view-' + view;
                        }
                    });
                });
            });
        });
    </script>
    
    <?php
    // Include create post modal if user can post
    if ($is_logged_in && $can_post && !defined('CREATE_POST_MODAL_INCLUDED')) {
        include __DIR__ . '/create-post-modal.php';
    }
    ?>
<?php } ?>

