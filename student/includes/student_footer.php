<?php
// Student Footer
if (!defined('STUDENT_FOOTER_INCLUDED')) {
    define('STUDENT_FOOTER_INCLUDED', true);
    
    // Get current language
    $current_lang = get_current_language();
?>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav class="bottom-nav" aria-label="<?php _e('bottom_navigation', 'Bottom Navigation'); ?>" style="display:none;"></nav>
    
    <!-- JavaScript -->
    <script>
        // Render bottom nav on mobile only
        (function(){
            function isMobile(){ return window.innerWidth <= 768; }
            const bottom = document.querySelector('.bottom-nav');
            const current = '<?php echo basename($_SERVER['PHP_SELF']); ?>';
            const subjectPages = ['subject.php', 'subject-lessons.php'];
            const items = [
                { href: 'dashboard.php', icon: 'fa-home', label: <?php echo json_encode(__('home', 'Home')); ?> },
                { href: 'materials.php', icon: 'fa-book', label: <?php echo json_encode(__('materials', 'Materials')); ?> },
                { href: 'progress.php', icon: 'fa-chart-line', label: <?php echo json_encode(__('track_progress', 'Track Progress')); ?> },
                { href: '../ForumBeta/index.php', icon: 'fa-comments', label: <?php echo json_encode(__('forum', 'Forum')); ?>, isForum: true },
                { href: 'activate-pack.php', icon: 'fa-key', label: <?php echo json_encode(__('activate', 'Activate')); ?> },
                { href: 'profile.php', icon: 'fa-user', label: <?php echo json_encode(__('profile', 'Profile')); ?> },
            ];
            function render(){
                if (!bottom) return;
                if (isMobile()) {
                    bottom.style.display = 'grid';
                    bottom.innerHTML = items.map(it => {
                        // Check if current page matches the href (accounting for forum paths)
                        let isActive = false;
                        if (it.isForum || it.href.includes('ForumBeta')) {
                            // Check if we're on the forum page
                            isActive = window.location.pathname.includes('ForumBeta');
                        } else {
                            // Regular page matching - check both full href and just filename
                            const hrefFilename = it.href.split('/').pop();
                            isActive = current === it.href || current === hrefFilename || 
                                      (it.href.startsWith('./') && current === it.href.substring(2));
                            if (!isActive && subjectPages.includes(current) && hrefFilename === 'materials.php') {
                                isActive = true;
                            }
                        }
                        
                        const classes = [isActive ? 'active' : '', it.locked ? 'disabled' : ''].filter(Boolean).join(' ');
                        const href = it.locked ? 'javascript:void(0)' : it.href;
                        const lock = it.locked ? ' <i class="fas fa-lock" style="font-size:0.7rem;"></i>' : '';
                        return `
                            <a href="${href}" class="${classes}" ${it.locked ? 'aria-disabled="true" tabindex="-1"' : ''}>
                                <i class="fas ${it.icon}"></i>
                                <span>${it.label}${lock}</span>
                            </a>
                        `;
                    }).join('');
                } else {
                    bottom.style.display = 'none';
                }
            }
            window.addEventListener('resize', render);
            document.addEventListener('DOMContentLoaded', render);
        })();

        // Sidebar toggle functionality
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('sidebar-collapsed');
            
            // Store preference in localStorage
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        }
        
        // Restore sidebar state on page load (without animation)
        function restoreStudentSidebarState() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            if (!sidebar || !mainContent) return;
            
            if (window.innerWidth > 768) {
                const savedState = localStorage.getItem('sidebarCollapsed');
                const isCollapsed = savedState === 'true';
                
                // Always ensure the state matches what's saved (force application)
                if (savedState !== null) {
                    // Disable transitions during restoration
                    sidebar.classList.add('no-transition');
                    mainContent.classList.add('no-transition');
                    
                    // Force apply the correct state
                    if (isCollapsed) {
                        sidebar.classList.add('collapsed');
                        mainContent.classList.add('sidebar-collapsed');
                    } else {
                        sidebar.classList.remove('collapsed');
                        mainContent.classList.remove('sidebar-collapsed');
                    }
                    
                    // Re-enable transitions after state is applied
                    setTimeout(function() {
                        sidebar.classList.remove('no-transition');
                        mainContent.classList.remove('no-transition');
                    }, 150);
                }
            }
        }
        
        // Restore state on page load - but check if inline script already applied it
        function ensureStudentSidebarState() {
            // Wait a bit to let inline script run first, then ensure state is correct
            setTimeout(function() {
                restoreStudentSidebarState();
            }, 50);
        }
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', ensureStudentSidebarState);
        } else {
            ensureStudentSidebarState();
        }
        
        // Save state before page unload and on visibility change
        window.addEventListener('beforeunload', function() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar && window.innerWidth > 768) {
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed').toString());
            }
        });
        
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                const sidebar = document.getElementById('sidebar');
                if (sidebar && window.innerWidth > 768) {
                    localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed').toString());
                }
            }
        });
        
        // Mobile sidebar toggle
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('mobile-open');
        }
        
        // Close mobile sidebar when clicking outside
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.querySelector('.sidebar-toggle');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(e.target) && 
                !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('mobile-open');
            }
        });
        
        // Search functionality
        document.querySelector('.search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const query = this.value.trim();
                if (query) {
                    // Redirect to search results
                    window.location.href = `courses.php?search=${encodeURIComponent(query)}`;
                }
            }
        });
        
        // Logout function
        function logout() {
            if (confirm(<?php echo json_encode(__('confirm_logout', 'Are you sure you want to logout?')); ?>)) {
                window.location.href = '../logout.php';
            }
        }
        
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => {
                        alert.remove();
                    }, 300);
                }, 5000);
            });
        });
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Add loading states to buttons
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('click', function() {
                if (this.type === 'submit' || this.href) {
                    this.style.opacity = '0.7';
                    this.style.pointerEvents = 'none';
                    
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php _e('loading', 'Loading...'); ?>';
                    
                    // Reset after 3 seconds if no redirect happens
                    setTimeout(() => {
                        this.style.opacity = '1';
                        this.style.pointerEvents = 'auto';
                        this.innerHTML = originalText;
                    }, 3000);
                }
            });
        });
        
        // Responsive handling
        function handleResize() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            if (!sidebar || !mainContent) return;
            
            if (window.innerWidth <= 768) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('sidebar-collapsed');
            } else {
                // Restore desktop state (without animation)
                const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                // Disable transitions during resize restoration
                sidebar.classList.add('no-transition');
                mainContent.classList.add('no-transition');
                
                if (isCollapsed) {
                    sidebar.classList.add('collapsed');
                    mainContent.classList.add('sidebar-collapsed');
                } else {
                    sidebar.classList.remove('collapsed');
                    mainContent.classList.remove('sidebar-collapsed');
                }
                
                // Re-enable transitions after a brief delay
                setTimeout(function() {
                    sidebar.classList.remove('no-transition');
                    mainContent.classList.remove('no-transition');
                }, 50);
            }
        }
        
        window.addEventListener('resize', handleResize);
        document.addEventListener('DOMContentLoaded', handleResize);
        
        // ============================================
        // SIDEBAR SCROLL POSITION PERSISTENCE
        // ============================================
        (function() {
            const sidebarNav = document.querySelector('.admin-sidebar .sidebar-nav, #sidebar .sidebar-nav');
            const storageKey = 'student_sidebar_scroll_position';
            
            if (!sidebarNav) return;
            
            // Restore scroll position on page load
            function restoreScrollPosition() {
                const savedPosition = localStorage.getItem(storageKey);
                if (savedPosition !== null && parseInt(savedPosition, 10) > 0) {
                    // User has scrolled before, restore their position
                    sidebarNav.scrollTop = parseInt(savedPosition, 10);
                } else {
                    // First time or no saved position - scroll active item into view
                    const activeLink = sidebarNav.querySelector('.nav-link.active');
                    if (activeLink) {
                        activeLink.scrollIntoView({ behavior: 'auto', block: 'center' });
                    }
                }
            }
            
            // Wait for DOM and sidebar to be ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function() {
                    setTimeout(restoreScrollPosition, 150);
                });
            } else {
                setTimeout(restoreScrollPosition, 150);
            }
            
            // Save scroll position when user scrolls (debounced)
            let scrollTimeout;
            sidebarNav.addEventListener('scroll', function() {
                clearTimeout(scrollTimeout);
                scrollTimeout = setTimeout(function() {
                    localStorage.setItem(storageKey, sidebarNav.scrollTop.toString());
                }, 150);
            });
            
            // Save scroll position before page unload
            window.addEventListener('beforeunload', function() {
                localStorage.setItem(storageKey, sidebarNav.scrollTop.toString());
            });
            
            // Save scroll position when clicking navigation links
            const navLinks = sidebarNav.querySelectorAll('.nav-link:not(.disabled)');
            navLinks.forEach(function(link) {
                link.addEventListener('click', function() {
                    localStorage.setItem(storageKey, sidebarNav.scrollTop.toString());
                });
            });
        })();
    </script>
    
    <!-- Plyr JS -->
    <script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
    <script>
        // Initialize Plyr for any existing video/audio elements on page load
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Plyr !== 'undefined') {
                // Initialize Plyr for any HTML5 video/audio elements
                const mediaElements = document.querySelectorAll('video:not(.plyr), audio:not(.plyr)');
                mediaElements.forEach(element => {
                    new Plyr(element, {
                        controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen'],
                        settings: ['quality', 'speed'],
                        keyboard: { focused: true, global: false },
                        tooltips: { controls: true, seek: true }
                    });
                });
            }
        });
    </script>
    
    <?php if (isset($additional_js) && is_array($additional_js)): ?>
        <?php foreach ($additional_js as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php
    // Meta Pixel Noscript Fallback (Facebook Pixel)
    $meta_pixel_id = get_setting('meta_pixel_id', '');
    if (!empty($meta_pixel_id)): ?>
        <!-- Meta Pixel Code (Noscript) -->
        <noscript>
            <img height="1" width="1" style="display:none"
                 src="https://www.facebook.com/tr?id=<?php echo htmlspecialchars($meta_pixel_id, ENT_QUOTES, 'UTF-8'); ?>&ev=PageView&noscript=1"/>
        </noscript>
        <!-- End Meta Pixel Code (Noscript) -->
    <?php endif; ?>
</body>
</html>
<?php } ?>
