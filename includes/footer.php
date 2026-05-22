    </main>
    
    <?php
    // Ensure variables are available (they should be from header.php, but adding safety check)
    if (!isset($current_lang)) {
        $current_lang = get_current_language();
    }
    if (!isset($is_logged_in)) {
        $is_logged_in = is_logged_in();
    }
    ?>
    
    <footer class="footer-corporate" role="contentinfo" dir="rtl">
        <div class="footer-container">
            <div class="footer-main">
                <!-- العمود الأول: معلومات المنصة والعلامة التجارية -->
                <section class="footer-column footer-column-left">
                    <div class="footer-brand-group">
                        <div class="footer-logo">
                            <?php 
                            $sidebar_logo_url = get_setting('sidebar_logo_url', '');
                            if ($sidebar_logo_url) {
                                $logo_url = get_logo_url($sidebar_logo_url);
                            } else {
                                $logo_url = get_logo_url();
                            }
                            if ($logo_url): ?>
                                <a href="<?php echo $is_logged_in ? 'dashboard.php' : 'index.php'; ?>" class="footer-logo-link" aria-label="<?php echo get_setting_lang('platform_name', 'Educational Platform'); ?>">
                                    <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="<?php echo get_setting_lang('platform_name', 'Educational Platform'); ?>" class="footer-logo-image">
                                </a>
                            <?php else: ?>
                                <a href="<?php echo $is_logged_in ? 'dashboard.php' : 'index.php'; ?>" class="footer-logo-link" aria-label="<?php echo get_setting_lang('platform_name', 'Educational Platform'); ?>">
                                    <span class="footer-logo-text"><?php echo get_setting_lang('platform_name', 'Educational Platform'); ?></span>
                                </a>
                            <?php endif; ?>
                        </div>
                        <p class="footer-description"><?php echo htmlspecialchars(get_setting_lang('footer_text', 'Dedicated to providing exceptional educational experiences for students worldwide.')); ?></p>
                    </div>
                </section>

                <!-- العمود الثاني: روابط المنصة الرئيسية -->
                <nav class="footer-column footer-column-center" aria-label="<?php _e('platform', 'المنصة'); ?>">
                    <h2 class="footer-section-title"><?php _e('platform', 'المنصة'); ?></h2>
                    <ul class="footer-links" role="list">
                        <li role="listitem">
                            <a href="index.php" class="footer-link">
                                <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-home"></i></span>
                                <span class="footer-link-text"><?php _e('home', 'الرئيسية'); ?></span>
                            </a>
                        </li>
                        <li role="listitem">
                            <a href="banka.php" class="footer-link">
                                <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-book-open"></i></span>
                                <span class="footer-link-text"><?php echo $current_lang === 'ar' ? 'بنكا' : _e('banka', "Bank'a"); ?></span>
                            </a>
                        </li>
                        <li role="listitem">
                            <a href="ForumBeta/index.php" class="footer-link">
                                <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-comments"></i></span>
                                <span class="footer-link-text"><?php echo $current_lang === 'ar' ? 'سلكها' : _e('forum', 'Forum'); ?></span>
                            </a>
                        </li>
                        <li role="listitem">
                            <a href="packs-browse.php" class="footer-link">
                                <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-gift"></i></span>
                                <span class="footer-link-text"><?php _e('our_offers', 'عروضنا'); ?></span>
                            </a>
                        </li>
                        <li role="listitem">
                            <a href="my-moyen.php" class="footer-link">
                                <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-calculator"></i></span>
                                <span class="footer-link-text"><?php _e('my_moyen', 'معدلي'); ?></span>
                            </a>
                        </li>
                    </ul>
                </nav>

                <!-- العمود الثالث: الموارد -->
                <nav class="footer-column footer-column-right" aria-label="<?php _e('resources', 'الموارد'); ?>">
                    <h2 class="footer-section-title"><?php _e('resources', 'الموارد'); ?></h2>
                    <ul class="footer-links" role="list">
                        <li role="listitem">
                            <a href="register.php" class="footer-link">
                                <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-rocket"></i></span>
                                <span class="footer-link-text"><?php _e('get_started', 'ابدأ الآن'); ?></span>
                            </a>
                        </li>
                        <li role="listitem">
                            <a href="login.php" class="footer-link">
                                <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-sign-in-alt"></i></span>
                                <span class="footer-link-text"><?php _e('sign_in', 'تسجيل الدخول'); ?></span>
                            </a>
                        </li>
                        <li role="listitem">
                            <a href="#programs" class="footer-link">
                                <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-graduation-cap"></i></span>
                                <span class="footer-link-text"><?php _e('programs', 'البرامج'); ?></span>
                            </a>
                        </li>
                        <li role="listitem">
                            <a href="#features" class="footer-link">
                                <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-star"></i></span>
                                <span class="footer-link-text"><?php _e('features', 'الميزات'); ?></span>
                            </a>
                        </li>
                    </ul>
                </nav>

                <!-- العمود الرابع: الدعم -->
                <nav class="footer-column footer-column-support" aria-label="<?php _e('support', 'الدعم'); ?>">
                    <h2 class="footer-section-title"><?php _e('support', 'الدعم'); ?></h2>
                    <address class="footer-contact">
                        <ul class="footer-links" role="list">
                            <?php 
                            $contact_phone = get_setting('contact_phone', '');
                            $contact_email = get_setting('contact_email', '');
                            if (!empty($contact_phone)): ?>
                            <li role="listitem">
                                <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $contact_phone)); ?>" class="footer-link">
                                    <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-phone"></i></span>
                                    <span class="footer-link-text"><?php echo htmlspecialchars($contact_phone); ?></span>
                                </a>
                            </li>
                            <?php endif; ?>
                            <?php if (!empty($contact_email)): ?>
                            <li role="listitem">
                                <a href="mailto:<?php echo htmlspecialchars($contact_email); ?>" class="footer-link">
                                    <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-envelope"></i></span>
                                    <span class="footer-link-text"><?php echo htmlspecialchars($contact_email); ?></span>
                                </a>
                            </li>
                            <?php endif; ?>
                            <?php if (empty($contact_phone) && empty($contact_email)): ?>
                            <li role="listitem">
                                <a href="mailto:<?php echo get_setting('admin_email', 'admin@example.com'); ?>" class="footer-link">
                                    <span class="footer-link-icon" aria-hidden="true"><i class="fa-solid fa-envelope"></i></span>
                                    <span class="footer-link-text"><?php _e('contact_us', 'تواصل معنا'); ?></span>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </address>
                </nav>
            </div>

            <div class="footer-bottom">
                <p class="footer-copyright">
                    <span>&copy; <?php echo date('Y'); ?></span>
                    <a href="https://weult.com" target="_blank" rel="noopener noreferrer" class="footer-copyright-link">WeUlt</a>
                    <span><?php echo $current_lang === 'ar' ? 'المنصة' : _e('platform', 'Platform'); ?>. <?php echo $current_lang === 'ar' ? 'جميع الحقوق محفوظة.' : _e('all_rights_reserved', 'All rights reserved.'); ?></span>
                </p>
            </div>
        </div>
    </footer>
    
    <style>
        .footer-corporate {
            background-color: var(--gray-900, #111827);
            color: var(--gray-300, #d1d5db);
            padding: 0;
            position: relative;
            z-index: 99;
        }

        .footer-container {
            max-width: var(--container-max-width, 1280px);
            margin: 0 auto;
            padding: 0;
        }

        .footer-main {
            display: grid;
            grid-template-columns: 2fr repeat(3, 1fr);
            gap: 3rem;
            padding: 4rem 2rem 2.5rem;
            align-items: start;
        }

        .footer-column {
            display: flex;
            flex-direction: column;
        }

        .footer-brand-group {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .footer-logo {
            margin: 0;
        }

        .footer-logo-link {
            display: inline-block;
            text-decoration: none;
        }

        .footer-logo-link:focus-visible {
            outline: 2px solid var(--corporate-primary, #3498db);
            outline-offset: 4px;
            border-radius: 4px;
        }

        .footer-logo-image {
            height: 40px;
            width: auto;
            display: block;
        }

        .footer-logo-text {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--white, #ffffff);
        }

        .footer-description {
            font-size: 0.9375rem;
            line-height: 1.6;
            color: var(--gray-400, #9ca3af);
            margin: 0;
        }


        .footer-section-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--white, #ffffff);
            margin: 0 0 1.25rem 0;
            line-height: 1.2;
        }

        .footer-contact {
            font-style: normal;
            margin: 0;
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
        }

        .footer-link {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--gray-400, #9ca3af);
            text-decoration: none;
            font-size: 0.9375rem;
            line-height: 1.5;
            padding: 0.25rem 0;
        }

        .footer-link:focus-visible {
            outline: 2px solid var(--corporate-primary, #3498db);
            outline-offset: 2px;
            border-radius: 2px;
        }

        .footer-link:hover {
            color: var(--white, #ffffff);
        }

        .footer-link-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            font-size: 0.875rem;
            line-height: 1;
        }

        .footer-link-icon i {
            display: block;
            line-height: 1;
        }

        .footer-link-text {
            flex: 1;
        }

        .footer-column-center .footer-links,
        .footer-column-right .footer-links {
            gap: 1rem;
        }

        .footer-bottom {
            border-top: 1px solid var(--gray-800, #1f2937);
            padding: 1.5rem 2rem;
            text-align: center;
        }

        .footer-copyright {
            font-size: 0.875rem;
            color: var(--gray-500, #6b7280);
            margin: 0;
            line-height: 1.6;
        }

        .footer-copyright-link {
            color: var(--corporate-primary, #6366f1);
            text-decoration: none;
            margin: 0 0.25rem;
        }

        .footer-copyright-link:hover,
        .footer-copyright-link:focus-visible {
            text-decoration: underline;
        }

        .footer-copyright-link:focus-visible {
            outline: 2px solid var(--corporate-primary, #3498db);
            outline-offset: 2px;
            border-radius: 2px;
        }

        @media (max-width: 1200px) {
            .footer-main {
                grid-template-columns: 1.5fr repeat(3, 1fr);
                gap: 2.5rem;
            }
        }

        @media (max-width: 1024px) {
            .footer-main {
                grid-template-columns: 1fr;
                gap: 3rem;
            }

            .footer-column-left {
                order: 1;
            }

            .footer-column-center {
                order: 2;
            }

            .footer-column-right {
                order: 3;
            }

            .footer-column-support {
                order: 4;
            }
        }

        @media (max-width: 768px) {
            .footer-main {
                padding: 3rem 1.5rem 2rem;
                gap: 2.5rem;
            }

            .footer-section-title {
                font-size: 1.0625rem;
                margin-bottom: 1rem;
            }

            .footer-link {
                font-size: 0.9375rem;
                gap: 0.625rem;
            }

            .footer-link-icon {
                width: 16px;
                height: 16px;
                font-size: 0.8125rem;
            }

            .footer-bottom {
                padding: 1.25rem 1.5rem;
            }

            .footer-copyright {
                font-size: 0.8125rem;
            }
        }

        @media (max-width: 480px) {
            .footer-main {
                padding: 2.5rem 1rem 1.5rem;
                gap: 2rem;
            }

            .footer-section-title {
                font-size: 1rem;
            }

            .footer-links {
                gap: 0.75rem;
            }

            .footer-link {
                font-size: 0.875rem;
                padding: 0.375rem 0;
            }

            .footer-logo-image {
                height: 35px;
            }

            .footer-description {
                font-size: 0.875rem;
            }

            .footer-bottom {
                padding: 1rem;
            }
        }

        @media (prefers-contrast: high) {
            .footer-link {
                color: var(--gray-300, #d1d5db);
            }

            .footer-link:hover {
                color: var(--white, #ffffff);
                text-decoration: underline;
            }

            .footer-copyright-link {
                text-decoration: underline;
            }
        }
    </style>
    
    <script>
        // Header scroll effects removed - header is now static
        
        // User menu toggle
        function toggleUserMenu() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('show');
        }
        
        // Close user menu when clicking outside
        document.addEventListener('click', function(event) {
            const userMenu = document.querySelector('.user-menu');
            const dropdown = document.getElementById('userDropdown');
            
            if (userMenu && !userMenu.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
        
        // Mobile menu toggle
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const overlay = document.getElementById('mobileMenuOverlay');
            const body = document.body;
            
            if (menu && overlay) {
                menu.classList.toggle('active');
                overlay.classList.toggle('active');
                body.classList.toggle('mobile-menu-open');
            }
        }
        
        // Close mobile menu
        function closeMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const overlay = document.getElementById('mobileMenuOverlay');
            const body = document.body;
            
            if (menu && overlay) {
                menu.classList.remove('active');
                overlay.classList.remove('active');
                body.classList.remove('mobile-menu-open');
            }
        }
        
        // Close mobile menu when window is resized to desktop size
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeMobileMenu();
            }
        });
        
        // Close mobile menu on ESC key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeMobileMenu();
            }
        });
        
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(function() {
                        alert.remove();
                    }, 500);
                }, 5000);
            });
        });
        
        // Form validation helpers
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        function validatePassword(password) {
            return password.length >= <?php echo PASSWORD_MIN_LENGTH; ?>;
        }
        
        function validateUsername(username) {
            const re = /^[a-zA-Z0-9_]+$/;
            return re.test(username) && username.length >= 3 && username.length <= 20;
        }
        
        // AJAX helper function
        function makeRequest(url, method = 'GET', data = null) {
            return fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                },
                body: data ? JSON.stringify(data) : null
            })
            .then(response => response.json())
            .catch(error => {
                console.error('Error:', error);
                return { success: false, message: 'Network error occurred' };
            });
        }
        
        // Show loading spinner
        function showLoading(element) {
            element.innerHTML = '<span class="spinner"></span> Loading...';
            element.disabled = true;
        }
        
        // Hide loading spinner
        function hideLoading(element, originalText) {
            element.innerHTML = originalText;
            element.disabled = false;
        }
        
        // Confirm dialog
        function confirmAction(message, callback) {
            if (confirm(message)) {
                callback();
            }
        }
        
        // Toast notification
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = `alert alert-${type}`;
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                min-width: 300px;
                opacity: 0;
                transition: opacity 0.3s ease;
            `;
            toast.textContent = message;
            
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '1';
            }, 100);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 3000);
        }
        
        // ============================================
        // GLOBAL ERROR LOGGING
        // ============================================
        
        // Log JavaScript errors to server
        function logJavaScriptError(error, context = {}) {
            // Extract message properly, handling objects and various error types
            let errorMessage = '';
            if (error.message) {
                errorMessage = typeof error.message === 'string' ? error.message : JSON.stringify(error.message);
            } else if (typeof error === 'string') {
                errorMessage = error;
            } else if (error && typeof error === 'object') {
                // Try to extract meaningful information from error object
                if (error.toString && error.toString !== Object.prototype.toString) {
                    errorMessage = error.toString();
                } else {
                    errorMessage = JSON.stringify(error);
                }
            } else {
                errorMessage = 'Unknown error';
            }
            
            const errorData = {
                type: error.name || 'JavaScript Error',
                message: errorMessage,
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
            // Handle image load errors specifically
            if (event.target && event.target.tagName === 'IMG') {
                const img = event.target;
                logJavaScriptError({
                    name: 'ImageLoadError',
                    message: `Failed to load image: ${img.src || 'unknown source'}`,
                    filename: event.filename || window.location.href,
                    lineno: event.lineno || 0,
                    colno: event.colno || 0,
                    stack: event.error ? event.error.stack : null
                }, {
                    target: 'IMG',
                    src: img.src || null,
                    alt: img.alt || null,
                    timestamp: new Date().toISOString()
                });
                return; // Don't process image errors as regular errors
            }
            
            // Handle regular JavaScript errors
            let errorMessage = event.message || 'Unknown error';
            if (typeof errorMessage === 'object') {
                errorMessage = JSON.stringify(errorMessage);
            }
            
            logJavaScriptError({
                name: 'Error',
                message: errorMessage,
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
    
    <!-- Plyr JS -->
    <script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
    
    <!-- Page Loader JS -->
    <script src="<?php echo get_setting('site_url', SITE_URL); ?>/assets/js/loader.js"></script>
    
    <?php if (isset($additional_js)): ?>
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
