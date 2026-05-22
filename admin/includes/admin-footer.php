        </main>
    </div>
    
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- JavaScript -->
    <script src="<?php echo get_setting('site_url', SITE_URL); ?>/assets/js/admin-interactions.js"></script>
    
    <?php if (isset($additional_js)): ?>
        <?php foreach ($additional_js as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <script>
        // Additional helper functions available globally
        
        // Smooth scroll to element
        function scrollToElement(elementId) {
            const element = document.getElementById(elementId);
            if (element) {
                element.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
        
        // Copy to clipboard
        function copyToClipboard(text) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => {
                    showToast('Copied to clipboard!', 'success');
                }).catch(() => {
                    showToast('Failed to copy', 'danger');
                });
            } else {
                // Fallback
                const textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();
                try {
                    document.execCommand('copy');
                    showToast('Copied to clipboard!', 'success');
                } catch (err) {
                    showToast('Failed to copy', 'danger');
                }
                document.body.removeChild(textarea);
            }
        }
        
        // Format number with commas
        function formatNumber(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
        
        // Format currency
        function formatCurrency(amount, currency = 'DTN') {
            return formatNumber(parseFloat(amount).toFixed(2)) + currency;
        }
        
        // Time ago function
        function timeAgo(date) {
            const seconds = Math.floor((new Date() - new Date(date)) / 1000);
            
            let interval = seconds / 31536000;
            if (interval > 1) return Math.floor(interval) + " years ago";
            
            interval = seconds / 2592000;
            if (interval > 1) return Math.floor(interval) + " months ago";
            
            interval = seconds / 86400;
            if (interval > 1) return Math.floor(interval) + " days ago";
            
            interval = seconds / 3600;
            if (interval > 1) return Math.floor(interval) + " hours ago";
            
            interval = seconds / 60;
            if (interval > 1) return Math.floor(interval) + " minutes ago";
            
            return Math.floor(seconds) + " seconds ago";
        }
        
        // Truncate text
        function truncateText(text, length = 100) {
            if (text.length <= length) return text;
            return text.substring(0, length) + '...';
        }
        
        // Validate email
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        // Validate URL
        function validateURL(url) {
            try {
                new URL(url);
                return true;
            } catch {
                return false;
            }
        }
        
        // Add loading overlay to specific element
        function addLoadingOverlay(elementId) {
            const element = document.getElementById(elementId);
            if (!element) return;
            
            const overlay = document.createElement('div');
            overlay.className = 'loading-overlay';
            overlay.style.cssText = `
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(255, 255, 255, 0.9);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 100;
            `;
            overlay.innerHTML = '<div class="spinner" style="width: 40px; height: 40px; border: 4px solid #e5e7eb; border-top-color: #3b82f6; border-radius: 50%; animation: spin 0.6s linear infinite;"></div>';
            
            element.style.position = 'relative';
            element.appendChild(overlay);
        }
        
        // Remove loading overlay
        function removeLoadingOverlay(elementId) {
            const element = document.getElementById(elementId);
            if (!element) return;
            
            const overlay = element.querySelector('.loading-overlay');
            if (overlay) overlay.remove();
        }
        
        // Log to console in development mode
        function devLog(...args) {
            if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
                console.log('[DEV]', ...args);
            }
        }
        
        devLog('Admin Panel Loaded', {
            page: '<?php echo $current_page; ?>',
            user: '<?php echo $user_name; ?>',
            timestamp: new Date().toISOString()
        });
        
        // ============================================
        // SIDEBAR SCROLL POSITION PERSISTENCE
        // ============================================
        (function() {
            const sidebarNav = document.querySelector('.admin-sidebar .sidebar-nav');
            const storageKey = 'admin_sidebar_scroll_position';
            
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
        
        // ============================================
        // GLOBAL ERROR LOGGING
        // ============================================
        
        // Log JavaScript errors to server
        function logJavaScriptError(error, context = {}) {
            const errorData = {
                type: error.name || 'JavaScript Error',
                message: error.message || String(error),
                file: error.filename || error.source || window.location.href,
                line: error.lineno || 0,
                column: error.colno || 0,
                stack: error.stack || null,
                url: window.location.href,
                userAgent: navigator.userAgent,
                context: context
            };
            
            // Send to server
            const apiUrl = '<?php 
                if (defined("SITE_URL")) {
                    echo rtrim(SITE_URL, "/") . "/api/log-error.php";
                } else {
                    echo "/api/log-error.php";
                }
            ?>';
            fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(errorData)
            }).catch(err => {
                // Silently fail - we don't want error logging to cause more errors
                console.error('Failed to log error to server:', err);
            });
        }
        
        // Global error handler
        window.addEventListener('error', function(event) {
            logJavaScriptError({
                name: 'Error',
                message: event.message,
                filename: event.filename,
                lineno: event.lineno,
                colno: event.colno,
                stack: event.error ? event.error.stack : null
            }, {
                target: event.target ? event.target.tagName : null,
                timestamp: new Date().toISOString()
            });
        }, true);
        
        // Unhandled promise rejection handler
        window.addEventListener('unhandledrejection', function(event) {
            logJavaScriptError({
                name: 'UnhandledPromiseRejection',
                message: event.reason ? (event.reason.message || String(event.reason)) : 'Unhandled promise rejection',
                stack: event.reason && event.reason.stack ? event.reason.stack : null
            }, {
                reason: event.reason,
                timestamp: new Date().toISOString()
            });
        });
        
        // Wrap fetch to catch network errors
        const originalFetch = window.fetch;
        window.fetch = function(...args) {
            return originalFetch.apply(this, args)
                .catch(error => {
                    logJavaScriptError({
                        name: 'FetchError',
                        message: error.message || 'Network request failed',
                        stack: error.stack
                    }, {
                        url: args[0],
                        method: args[1]?.method || 'GET',
                        timestamp: new Date().toISOString()
                    });
                    throw error; // Re-throw to maintain original behavior
                });
        };
    </script>
</body>
</html>
