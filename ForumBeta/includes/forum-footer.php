<?php
// Forum Footer - Reddit Style
if (!defined('FORUM_FOOTER_INCLUDED')) {
    define('FORUM_FOOTER_INCLUDED', true);
?>
    
    <!-- Lightbox for images -->
    <div class="forum-lightbox" id="imageLightbox" onclick="closeLightbox()">
        <div class="forum-lightbox-content" onclick="event.stopPropagation()">
            <button class="forum-lightbox-close" onclick="closeLightbox()">&times;</button>
            <img src="" alt="" class="forum-lightbox-image" id="lightboxImage">
        </div>
    </div>
    
    <!-- Rules Modal -->
    <div id="rulesModal" class="forum-modal">
        <div class="forum-modal-overlay" onclick="closeRules()"></div>
        <div class="forum-modal-content">
            <div class="forum-modal-header">
                <h2 style="margin: 0; color: var(--reddit-text); font-size: 18px; font-weight: 600;"><?php _e('forum_rules', 'Forum Rules'); ?></h2>
                <button class="forum-modal-close" onclick="closeRules()" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="forum-modal-body">
                <ol style="color: var(--reddit-text); line-height: 1.8; padding-left: 20px; margin: 0;">
                    <li><?php _e('forum_rule_1', 'Be respectful and kind to other users.'); ?></li>
                    <li><?php _e('forum_rule_2', 'Stay on topic - posts should relate to educational materials and chapters.'); ?></li>
                    <li><?php _e('forum_rule_3', 'No spam, advertising, or self-promotion.'); ?></li>
                    <li><?php _e('forum_rule_4', 'No harassment, hate speech, or discriminatory content.'); ?></li>
                    <li><?php _e('forum_rule_5', 'No posting of inappropriate or offensive content.'); ?></li>
                    <li><?php _e('forum_rule_6', 'Respect copyright - don\'t share copyrighted materials without permission.'); ?></li>
                    <li><?php _e('forum_rule_7', 'Posts are subject to admin approval before appearing on the forum.'); ?></li>
                    <li><?php _e('forum_rule_8', 'Follow the community guidelines and terms of service.'); ?></li>
                </ol>
            </div>
            <div class="forum-modal-footer">
                <button onclick="closeRules()" class="forum-btn forum-btn-primary"><?php _e('forum_close', 'Close'); ?></button>
            </div>
        </div>
    </div>
    
    <!-- Privacy Policy Modal -->
    <div id="privacyModal" class="forum-modal">
        <div class="forum-modal-overlay" onclick="closePrivacy()"></div>
        <div class="forum-modal-content">
            <div class="forum-modal-header">
                <h2 style="margin: 0; color: var(--reddit-text); font-size: 18px; font-weight: 600;"><?php _e('forum_privacy_policy', 'Privacy Policy'); ?></h2>
                <button class="forum-modal-close" onclick="closePrivacy()" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="forum-modal-body">
                <div style="color: var(--reddit-text); line-height: 1.8;">
                    <p style="margin-bottom: 12px;"><strong><?php _e('forum_privacy_info_collect', 'Information We Collect:'); ?></strong></p>
                    <ul style="padding-left: 20px; margin-bottom: 16px;">
                        <li><?php _e('forum_privacy_info_1', 'Account information (name, email, username)'); ?></li>
                        <li><?php _e('forum_privacy_info_2', 'Posts, replies, and content you submit'); ?></li>
                        <li><?php _e('forum_privacy_info_3', 'Activity data (upvotes, follows, views)'); ?></li>
                    </ul>
                    
                    <p style="margin-bottom: 12px;"><strong><?php _e('forum_privacy_how_use', 'How We Use Your Information:'); ?></strong></p>
                    <ul style="padding-left: 20px; margin-bottom: 16px;">
                        <li><?php _e('forum_privacy_use_1', 'To provide and improve forum services'); ?></li>
                        <li><?php _e('forum_privacy_use_2', 'To moderate content and ensure safety'); ?></li>
                        <li><?php _e('forum_privacy_use_3', 'To personalize your experience'); ?></li>
                    </ul>
                    
                    <p style="margin-bottom: 12px;"><strong><?php _e('forum_privacy_your_rights', 'Your Rights:'); ?></strong></p>
                    <ul style="padding-left: 20px; margin-bottom: 16px;">
                        <li><?php _e('forum_privacy_rights_1', 'You can edit or delete your posts'); ?></li>
                        <li><?php _e('forum_privacy_rights_2', 'You can control your privacy settings'); ?></li>
                        <li><?php _e('forum_privacy_rights_3', 'You can request account deletion'); ?></li>
                    </ul>
                    
                    <p><?php _e('forum_privacy_contact', 'For more details, please contact us at'); ?> <?php echo ADMIN_EMAIL; ?></p>
                </div>
            </div>
            <div class="forum-modal-footer">
                <button onclick="closePrivacy()" class="forum-btn forum-btn-primary"><?php _e('forum_close', 'Close'); ?></button>
            </div>
        </div>
    </div>
    
    <script>
        // Lightbox functionality
        function openLightbox(imageSrc) {
            const lightbox = document.getElementById('imageLightbox');
            const image = document.getElementById('lightboxImage');
            image.src = imageSrc;
            lightbox.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeLightbox() {
            const lightbox = document.getElementById('imageLightbox');
            lightbox.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Close lightbox on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeLightbox();
                closeRules();
                closePrivacy();
            }
        });
        
        // Enhance post/reply images: wrap with a blur-fill background and enable lightbox
        function enhanceForumImages(root) {
            const scope = root instanceof Element ? root : document;
            
            // 1) Wrap images to create blurred side fill while preserving 100% width
            scope.querySelectorAll('.forum-post-image, .forum-reply-image').forEach(img => {
                if (img.parentElement && img.parentElement.classList.contains('forum-image-blur-wrap')) {
                    return; // already wrapped
                }
                
                const wrapper = document.createElement('div');
                wrapper.className = 'forum-image-blur-wrap';
                
                // Max height: posts default to 70vh, replies keep their existing 400px cap
                if (img.classList.contains('forum-reply-image')) {
                    wrapper.style.setProperty('--forum-image-max-h', '400px');
                }
                
                // Use the same image as a blurred background
                wrapper.style.setProperty('--forum-image-bg', `url("${img.src}")`);
                
                // Insert wrapper and move the image inside it
                if (img.parentNode) {
                    img.parentNode.insertBefore(wrapper, img);
                    wrapper.appendChild(img);
                }
            });
            
            // 2) Make images clickable to open lightbox
            scope.querySelectorAll('.forum-post-image, .forum-reply-image').forEach(img => {
                img.style.cursor = 'pointer';
                if (!img.dataset.lightboxBound) {
                    img.addEventListener('click', function() {
                        openLightbox(this.src);
                    });
                    img.dataset.lightboxBound = '1';
                }
            });
        }
        window.enhanceForumImages = enhanceForumImages;
        
        document.addEventListener('DOMContentLoaded', function() {
            enhanceForumImages(document);
            
            // Observe future DOM additions and enhance new images automatically
            if (!window.__forumImageEnhanceObserver) {
                const observer = new MutationObserver((mutations) => {
                    mutations.forEach(m => {
                        m.addedNodes.forEach(node => {
                            if (!(node instanceof Element)) return;
                            if (node.matches && (node.matches('.forum-post-image, .forum-reply-image') || node.querySelector('.forum-post-image, .forum-reply-image'))) {
                                enhanceForumImages(node);
                            }
                        });
                    });
                });
                observer.observe(document.body, { childList: true, subtree: true });
                window.__forumImageEnhanceObserver = observer;
            }
            
            // Initialize sidebar ad rotators
            document.querySelectorAll('.forum-ads-rotator').forEach(rotator => {
                const slides = rotator.querySelectorAll('.forum-ads-slide');
                if (!slides.length) {
                    return;
                }
                if (slides.length === 1) {
                    slides[0].classList.add('active');
                    return;
                }
                let current = 0;
                slides.forEach((slide, index) => {
                    slide.classList.toggle('active', index === 0);
                });
                const interval = parseInt(rotator.getAttribute('data-rotate-interval'), 10) || 5000;
                setInterval(() => {
                    slides[current].classList.remove('active');
                    current = (current + 1) % slides.length;
                    slides[current].classList.add('active');
                }, interval);
            });
            
            // Hide Following section on scroll
            const followingSection = document.querySelector('.forum-following-section');
            const sidebarScrollable = document.querySelector('.forum-sidebar-scrollable');
            if (followingSection && sidebarScrollable) {
                let scrollTimeout;
                sidebarScrollable.addEventListener('scroll', function() {
                    clearTimeout(scrollTimeout);
                    scrollTimeout = setTimeout(() => {
                        const scrollTop = sidebarScrollable.scrollTop;
                        if (scrollTop > 50) {
                            followingSection.classList.add('scrolled');
                        } else {
                            followingSection.classList.remove('scrolled');
                        }
                    }, 10);
                });
            }
        });
        
        // Make entire post card clickable (excluding interactive elements)
        (function attachPostClickDelegation(){
            document.addEventListener('click', function(e){
                const post = e.target.closest('.forum-post');
                if (!post) return;
                
                // Ignore if clicking on interactive controls or links/images/lightbox triggers
                const interactive = e.target.closest('a, button, .forum-vote-btn, .forum-post-action, .forum-post-delete-btn, .forum-post-avatar, .forum-image-blur-wrap, img');
                if (interactive) return;
                
                const postId = post.dataset.postId;
                if (postId) {
                    window.location.href = 'post.php?id=' + postId;
                }
            }, { passive: true });
        })();
        
        // Rules and Privacy modals
        function showRules() {
            const modal = document.getElementById('rulesModal');
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }
        
        function closeRules() {
            const modal = document.getElementById('rulesModal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        }
        
        function showPrivacy() {
            const modal = document.getElementById('privacyModal');
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }
        
        function closePrivacy() {
            const modal = document.getElementById('privacyModal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        }
    </script>
    
    <?php
    // Meta Pixel Noscript Fallback (Facebook Pixel)
    if (function_exists('get_setting')) {
        $meta_pixel_id = get_setting('meta_pixel_id', '');
        if (!empty($meta_pixel_id)): ?>
            <!-- Meta Pixel Code (Noscript) -->
            <noscript>
                <img height="1" width="1" style="display:none"
                     src="https://www.facebook.com/tr?id=<?php echo htmlspecialchars($meta_pixel_id, ENT_QUOTES, 'UTF-8'); ?>&ev=PageView&noscript=1"/>
            </noscript>
            <!-- End Meta Pixel Code (Noscript) -->
        <?php endif;
    }
    ?>
</body>
</html>
<?php } ?>

