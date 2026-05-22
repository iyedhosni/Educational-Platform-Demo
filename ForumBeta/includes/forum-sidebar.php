<?php
// Forum Left Sidebar - Reddit Style
if (!defined('FORUM_SIDEBAR_INCLUDED')) {
    define('FORUM_SIDEBAR_INCLUDED', true);
    
    if (!function_exists('getFollowingUsers')) {
        require_once __DIR__ . '/forum_functions.php';
    }
    
    $user_id = $_SESSION['user_id'] ?? null;
    $current_filter = $_GET['filter'] ?? 'all';
    $hide_seen = isset($_GET['hide_seen']) && $_GET['hide_seen'] == '1';
    
    // Get current language and language switcher URLs
    $current_lang = get_current_language();
    $current_url = $_SERVER['REQUEST_URI'];
    $lang_switch_url = preg_replace('/[?&]lang=[^&]*/', '', $current_url);
    $lang_switch_url = rtrim($lang_switch_url, '?');
    $separator = strpos($lang_switch_url, '?') !== false ? '&' : '?';
    $lang_switch_en = $lang_switch_url . $separator . 'lang=en';
    $lang_switch_ar = $lang_switch_url . $separator . 'lang=ar';
?>
    <aside class="forum-sidebar-left forum-sidebar-initial-load" id="forumSidebar">
        <div class="forum-sidebar-header-area">
            <button class="forum-sidebar-collapse-btn" id="sidebarCollapseBtn" onclick="toggleSidebar()" aria-label="Toggle sidebar">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        <div class="forum-sidebar-scrollable">
            <!-- Navigation Section (No Title) -->
            <nav class="forum-sidebar-nav">
                <a href="index.php" class="forum-nav-link <?php echo $current_filter === 'all' ? 'active' : ''; ?>">
                    <svg class="forum-nav-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10 2L3 7V17H8V12H12V17H17V7L10 2Z" stroke="currentColor" stroke-width="1.5" fill="none"/>
                    </svg>
                    <span><?php _e('forum_home', 'Home'); ?></span>
                </a>
                <a href="index.php?filter=popular" class="forum-nav-link <?php echo $current_filter === 'popular' ? 'active' : ''; ?>">
                    <svg class="forum-nav-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.5" fill="none"/>
                        <path d="M10 7L10 13M10 7L7 10M10 7L13 10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span><?php _e('forum_popular', 'Popular'); ?></span>
                </a>
                <?php if ($user_id): ?>
                    <a href="index.php?filter=following" class="forum-nav-link <?php echo $current_filter === 'following' ? 'active' : ''; ?>">
                        <svg class="forum-nav-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="10" cy="8" r="3" stroke="currentColor" stroke-width="1.5" fill="none"/>
                            <path d="M6 15C6 12 7.5 10 10 10C12.5 10 14 12 14 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                        <span><?php _e('forum_following', 'Following'); ?></span>
                    </a>
                <?php endif; ?>
                <a href="index.php?filter=recent" class="forum-nav-link <?php echo $current_filter === 'recent' ? 'active' : ''; ?>">
                    <svg class="forum-nav-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.5" fill="none"/>
                        <path d="M10 6V10L12 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                    <span><?php _e('forum_recent', 'Recent'); ?></span>
                </a>
            </nav>
            
            
            <!-- Profile Section -->
            <?php if ($user_id): ?>
                <div class="forum-sidebar-section">
                    <div class="forum-sidebar-section-header">
                        <span><?php _e('forum_profile', 'PROFILE'); ?></span>
                    </div>
                    <a href="profile.php" class="forum-nav-link <?php echo ($current_filter === 'profile' || basename($_SERVER['PHP_SELF']) === 'profile.php') ? 'active' : ''; ?>">
                        <svg class="forum-nav-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="10" cy="8" r="3" stroke="currentColor" stroke-width="1.5" fill="none"/>
                            <path d="M6 15C6 12 7.5 10 10 10C12.5 10 14 12 14 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                        <span><?php _e('forum_profile', 'Profile'); ?></span>
                    </a>
                    <?php if (canStudentPost($user_id)): ?>
                        <a href="index.php?filter=pending" class="forum-nav-link <?php echo $current_filter === 'pending' ? 'active' : ''; ?>">
                            <svg class="forum-nav-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M10 3L4 7V17H16V7L10 3Z" stroke="currentColor" stroke-width="1.5" fill="none"/>
                                <path d="M7 10H13M7 13H13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            <span><?php _e('forum_pending', 'Pending'); ?></span>
                        </a>
                    <?php endif; ?>
                    <?php if ($user_id): ?>
                        <a href="anonymous-chat.php" class="forum-nav-link <?php echo (basename($_SERVER['PHP_SELF']) === 'anonymous-chat.php') ? 'active' : ''; ?>">
                            <svg class="forum-nav-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M17 5H3C2.45 5 2 5.45 2 6V14C2 14.55 2.45 15 3 15H17C17.55 15 18 14.55 18 14V6C18 5.45 17.55 5 17 5Z" stroke="currentColor" stroke-width="1.5" fill="none"/>
                                <path d="M10 9L3 6V14L10 11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M17 6L10 9M17 14L10 11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>احنا معاك</span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </aside>
    
    <script>
        // Sidebar collapse functionality
        function toggleSidebar() {
            const sidebar = document.getElementById('forumSidebar');
            const container = document.querySelector('.forum-container');
            const body = document.body;
            const isMobile = window.innerWidth <= 960;
            
            if (sidebar) {
                const wasCollapsed = sidebar.classList.contains('collapsed');
                sidebar.classList.toggle('collapsed');
                const isCollapsed = sidebar.classList.contains('collapsed');
                
                // Save state to localStorage
                localStorage.setItem('forumSidebarCollapsed', isCollapsed);
                
                // Update container padding for desktop
                if (!isMobile && container) {
                    const isRTL = document.documentElement.dir === 'rtl';
                    
                    // Always account for right sidebar
                    if (isRTL) {
                        // RTL: right sidebar is on left, left sidebar is on right
                        // When left sidebar (on right) collapses, reduce padding-right to move container right
                        container.style.setProperty('padding-left', '336px', 'important'); // Right sidebar on left stays
                        if (isCollapsed) {
                            container.style.setProperty('padding-right', '20px', 'important'); // Left sidebar collapsed - container moves right
                            container.classList.add('sidebar-collapsed');
                        } else {
                            container.style.setProperty('padding-right', '332px', 'important'); // Left sidebar visible
                            container.classList.remove('sidebar-collapsed');
                        }
                    } else {
                        // LTR: left sidebar on left, right sidebar on right
                        container.style.paddingRight = '336px';
                        if (isCollapsed) {
                            container.style.paddingLeft = '20px';
                            container.classList.add('sidebar-collapsed');
                        } else {
                            container.style.paddingLeft = '332px';
                            container.classList.remove('sidebar-collapsed');
                        }
                    }
                }
                
                // On mobile, toggle body class for overlay
                if (isMobile) {
                    if (isCollapsed) {
                        body.classList.remove('sidebar-open');
                    } else {
                        body.classList.add('sidebar-open');
                    }
                }
            }
        }
        
        // Restore sidebar state on page load - run immediately if possible
        (function applySidebarState() {
            const sidebar = document.getElementById('forumSidebar');
            const container = document.querySelector('.forum-container');
            const isMobile = window.innerWidth <= 960;
            
            // Check if we should be collapsed (from inline script in head)
            const shouldBeCollapsed = window.__forumSidebarShouldBeCollapsed || 
                                     (!isMobile && localStorage.getItem('forumSidebarCollapsed') === 'true');
            
            if (sidebar) {
                if (!isMobile) {
                    const isRTL = document.documentElement.dir === 'rtl';
                    
                    // Always account for right sidebar
                    if (container) {
                        if (isRTL) {
                            container.style.setProperty('padding-left', '336px', 'important'); // Right sidebar on left
                        } else {
                            container.style.paddingRight = '336px';
                        }
                    }
                    // Apply state immediately
                    if (shouldBeCollapsed) {
                        sidebar.classList.add('collapsed');
                        if (container) {
                            if (isRTL) {
                                container.style.setProperty('padding-right', '20px', 'important'); // Left sidebar collapsed - container moves right
                                container.classList.add('sidebar-collapsed');
                            } else {
                                container.style.paddingLeft = '20px';
                                container.classList.add('sidebar-collapsed');
                            }
                        }
                    } else {
                        sidebar.classList.remove('collapsed');
                        if (container) {
                            if (isRTL) {
                                container.style.setProperty('padding-right', '332px', 'important'); // Left sidebar visible
                                container.classList.remove('sidebar-collapsed');
                            } else {
                                container.style.paddingLeft = '332px';
                                container.classList.remove('sidebar-collapsed');
                            }
                        }
                    }
                } else {
                    // Mobile: sidebar hidden by default
                    sidebar.classList.add('collapsed');
                }
                
                // Remove the loading class after a short delay to re-enable transitions
                setTimeout(function() {
                    document.documentElement.classList.remove('forum-sidebar-state-loading');
                }, 100);
            } else {
                // If sidebar doesn't exist yet, wait a tiny bit and try again
                setTimeout(applySidebarState, 10);
            }
        })();
        
        // Handle window resize
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                const sidebar = document.getElementById('forumSidebar');
                const container = document.querySelector('.forum-container');
                const isMobile = window.innerWidth <= 960;
                const isCollapsed = sidebar && sidebar.classList.contains('collapsed');
                
                if (!isMobile && container) {
                    const isRTL = document.documentElement.dir === 'rtl';
                    
                    // Always account for right sidebar
                    if (isRTL) {
                        container.style.setProperty('padding-left', '336px', 'important'); // Right sidebar on left
                        if (isCollapsed) {
                            container.style.setProperty('padding-right', '20px', 'important'); // Left sidebar collapsed - container moves right
                            container.classList.add('sidebar-collapsed');
                        } else {
                            container.style.setProperty('padding-right', '332px', 'important'); // Left sidebar visible
                            container.classList.remove('sidebar-collapsed');
                        }
                    } else {
                        container.style.paddingRight = '336px';
                        if (isCollapsed) {
                            container.style.paddingLeft = '20px';
                            container.classList.add('sidebar-collapsed');
                        } else {
                            container.style.paddingLeft = '332px';
                            container.classList.remove('sidebar-collapsed');
                        }
                    }
                }
            }, 250);
        });
    </script>
<?php } ?>

