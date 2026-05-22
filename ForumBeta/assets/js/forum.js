// ForumBeta JavaScript Functions

/**
 * Toggle upvote on post or reply
 */
function toggleUpvote(id, type, buttonElement) {
    if (!id || !type) return;
    
    // Get button element if not passed
    let voteBtn = buttonElement;
    if (!voteBtn) {
        // Try to find button by data attribute or closest to clicked element
        voteBtn = document.querySelector(`.forum-vote-btn[data-upvote-id="${id}"][data-upvote-type="${type}"]`);
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('type', type);
    
    fetch('api/upvote.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update button if we have it
            if (voteBtn) {
                if (data.action === 'added') {
                    voteBtn.classList.add('upvoted');
                } else {
                    voteBtn.classList.remove('upvoted');
                }
                
                // Update count near the button
                const voteCount = voteBtn.parentElement?.querySelector('.forum-vote-count');
                if (voteCount) {
                    voteCount.textContent = data.upvotes_count;
                }
            }
            
            // Update specific count element if on post page
            if (type === 'post') {
                const postUpvoteCount = document.getElementById('postUpvoteCount');
                if (postUpvoteCount) {
                    postUpvoteCount.textContent = data.upvotes_count;
                }
                
                // Also update all post upvote counts on the page
                document.querySelectorAll('.forum-vote-count').forEach(countEl => {
                    const btn = countEl.parentElement?.querySelector('.forum-vote-btn[data-upvote-type="post"]');
                    if (btn && btn.getAttribute('data-upvote-id') == id) {
                        countEl.textContent = data.upvotes_count;
                    }
                });
            } else if (type === 'reply') {
                const replyUpvoteCount = document.getElementById('replyUpvoteCount' + id);
                if (replyUpvoteCount) {
                    replyUpvoteCount.textContent = data.upvotes_count;
                }
            }
        } else {
            alert(data.message || 'Failed to update upvote');
        }
    })
    .catch(error => {
        console.error('Error toggling upvote:', error);
        alert('An error occurred. Please try again.');
    });
}

/**
 * Toggle follow user
 */
function toggleFollow(userId, buttonElement) {
    if (!userId) return;
    
    const formData = new FormData();
    formData.append('user_id', userId);
    
    fetch('api/follow.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update button text, icon, and title
            if (buttonElement) {
                const icon = buttonElement.querySelector('i');
                const span = buttonElement.querySelector('span');
                const isFollowing = data.action === 'followed';
                
                // Get translations once
                const translations = window.forumTranslations || { follow: 'Follow', unfollow: 'Unfollow' };
                
                // Update icon
                if (icon) {
                    icon.className = isFollowing ? 'fas fa-user-minus' : 'fas fa-user-plus';
                }
                
                // Update span text (for mobile/accessibility)
                if (span) {
                    span.textContent = isFollowing ? translations.unfollow : translations.follow;
                }
                
                // Update title attribute
                const newTitle = isFollowing ? translations.unfollow : translations.follow;
                buttonElement.setAttribute('title', newTitle);
                buttonElement.title = newTitle; // Also set directly as property for better browser compatibility
            }
        } else {
            alert(data.message || 'Failed to update follow status');
        }
    })
    .catch(error => {
        console.error('Error toggling follow:', error);
        alert('An error occurred. Please try again.');
    });
}

/**
 * Batch mark posts as viewed (groups posts together)
 */
let pendingViewedPosts = new Set();
let viewedPostsBatchTimeout = null;
const BATCH_DELAY = 500; // Wait 500ms before sending batch
const MAX_BATCH_SIZE = 50; // Max posts per batch

function markPostAsViewed(postId) {
    if (!postId) return;
    
    // Add to pending batch
    pendingViewedPosts.add(postId);
    
    // Clear existing timeout
    if (viewedPostsBatchTimeout) {
        clearTimeout(viewedPostsBatchTimeout);
    }
    
    // Send batch if we've reached max size
    if (pendingViewedPosts.size >= MAX_BATCH_SIZE) {
        sendViewedPostsBatch();
    } else {
        // Otherwise, set timeout to send batch after delay
        viewedPostsBatchTimeout = setTimeout(() => {
            sendViewedPostsBatch();
        }, BATCH_DELAY);
    }
}

/**
 * Send batched viewed posts to server
 */
function sendViewedPostsBatch() {
    if (pendingViewedPosts.size === 0) {
        return;
    }
    
    // Copy the set and clear it immediately
    const postsToMark = Array.from(pendingViewedPosts);
    pendingViewedPosts.clear();
    
    // Clear timeout
    if (viewedPostsBatchTimeout) {
        clearTimeout(viewedPostsBatchTimeout);
        viewedPostsBatchTimeout = null;
    }
    
    const formData = new FormData();
    postsToMark.forEach(postId => {
        formData.append('post_ids[]', postId);
    });
    
    fetch('api/mark-viewed.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Silently handle - no UI update needed
        // Optional: log for debugging
        // console.log('Marked', data.marked || 0, 'posts as viewed');
    })
    .catch(error => {
        console.error('Error marking posts as viewed:', error);
        // Re-add to pending if error (optional - could implement retry logic)
    });
}

/**
 * Mark multiple posts as viewed immediately (for loaded posts)
 */
function markPostsAsViewedImmediate(postIds) {
    if (!postIds || postIds.length === 0) return;
    
    // Add all to pending batch
    postIds.forEach(postId => {
        if (postId) {
            pendingViewedPosts.add(postId);
        }
    });
    
    // Send batch immediately (or wait for delay)
    if (pendingViewedPosts.size >= MAX_BATCH_SIZE) {
        sendViewedPostsBatch();
    } else {
        // Clear existing timeout and set new one
        if (viewedPostsBatchTimeout) {
            clearTimeout(viewedPostsBatchTimeout);
        }
        viewedPostsBatchTimeout = setTimeout(() => {
            sendViewedPostsBatch();
        }, BATCH_DELAY);
    }
}

// Send any pending posts when page is about to unload
window.addEventListener('beforeunload', () => {
    if (pendingViewedPosts.size > 0) {
        sendViewedPostsBatch();
    }
});

/**
 * Image preview for file inputs
 */
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId || 'imagePreview');
    if (!preview) return;
    
    preview.innerHTML = '';
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'forum-image-preview';
            img.style.maxWidth = '300px';
            img.style.borderRadius = '4px';
            img.style.marginTop = '8px';
            preview.appendChild(img);
        };
        reader.readAsDataURL(input.files[0]);
    }
}

/**
 * Lightbox functionality (defined in footer, but ensure it's available)
 */
if (typeof openLightbox === 'undefined') {
    function openLightbox(imageSrc) {
        const lightbox = document.getElementById('imageLightbox');
        const image = document.getElementById('lightboxImage');
        if (lightbox && image) {
            image.src = imageSrc;
            lightbox.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }
}

if (typeof closeLightbox === 'undefined') {
    function closeLightbox() {
        const lightbox = document.getElementById('imageLightbox');
        if (lightbox) {
            lightbox.classList.remove('active');
            document.body.style.overflow = '';
        }
    }
}

// Make sure lightbox closes on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLightbox();
    }
});

/**
 * Initialize drag-to-scroll for Quick Filters
 * React-like drag-to-scroll with smooth momentum and visual feedback
 */
function initQuickFiltersDragScroll() {
    const quickFiltersButtons = document.getElementById('quickFiltersButtons');
    if (!quickFiltersButtons) return;
    
    let isDown = false;
    let startX;
    let scrollLeft;
    let velocity = 0;
    let lastX = 0;
    let lastTime = 0;
    let animationFrame;
    let startTime = 0;
    
    // Track if we actually dragged (moved mouse while down)
    let hasDragged = false;
    let dragThreshold = 5; // pixels to move before considering it a drag
    
    // Mouse events - allow dragging on buttons too
    quickFiltersButtons.addEventListener('mousedown', (e) => {
        // Allow dragging even on buttons/links
        isDown = true;
        hasDragged = false;
        startTime = Date.now();
        quickFiltersButtons.classList.add('dragging');
        startX = e.pageX - quickFiltersButtons.offsetLeft;
        scrollLeft = quickFiltersButtons.scrollLeft;
        lastX = e.pageX;
        lastTime = Date.now();
        velocity = 0;
        
        // Always prevent default to stop link navigation during drag
        e.preventDefault();
        e.stopPropagation();
        
        // Store the target link for potential click later (if no drag)
        const link = e.target.closest('a');
        if (link) {
            link.dataset.pendingClick = 'true';
        }
    });
    
    quickFiltersButtons.addEventListener('mouseleave', (e) => {
        if (isDown) {
            // Clear any pending clicks
            quickFiltersButtons.querySelectorAll('a[data-pending-click]').forEach(link => {
                delete link.dataset.pendingClick;
            });
            
            isDown = false;
            quickFiltersButtons.classList.remove('dragging');
            // Apply momentum scrolling only if we actually dragged
            if (hasDragged) {
                applyMomentum();
            } else {
                // Reset everything if no drag occurred
                velocity = 0;
            }
            hasDragged = false;
        }
    });
    
    quickFiltersButtons.addEventListener('mouseup', (e) => {
        if (isDown) {
            const wasDragging = hasDragged;
            const timeSinceStart = Date.now() - startTime;
            
            isDown = false;
            quickFiltersButtons.classList.remove('dragging');
            
            // If we didn't drag and it was a quick click, allow the link click
            if (!hasDragged && timeSinceStart < 200) {
                const pendingLink = quickFiltersButtons.querySelector('a[data-pending-click]');
                if (pendingLink) {
                    // Small delay to ensure drag state is cleared
                    setTimeout(() => {
                        if (!hasDragged && Math.abs(velocity) < 0.1) {
                            window.location.href = pendingLink.href;
                        }
                        delete pendingLink.dataset.pendingClick;
                    }, 10);
                }
            } else {
                // Clear pending clicks if we dragged
                quickFiltersButtons.querySelectorAll('a[data-pending-click]').forEach(link => {
                    delete link.dataset.pendingClick;
                });
            }
            
            // Apply momentum scrolling only if we actually dragged
            if (hasDragged) {
                applyMomentum();
            } else {
                // Reset everything if no drag occurred
                velocity = 0;
            }
            hasDragged = false;
        }
    });
    
    quickFiltersButtons.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        
        const x = e.pageX - quickFiltersButtons.offsetLeft;
        const walk = (x - startX) * 1.2; // Scroll speed multiplier (smoother)
        
        // Always prevent default during mousemove when dragging
        e.preventDefault();
        e.stopPropagation();
        
        // Check if we've actually moved (dragged) beyond threshold
        if (Math.abs(walk) > dragThreshold) {
            hasDragged = true;
            // Clear any pending clicks since we're dragging
            quickFiltersButtons.querySelectorAll('a[data-pending-click]').forEach(link => {
                delete link.dataset.pendingClick;
            });
        }
        
        // Smooth scrolling with easing
        const scrollAmount = scrollLeft - walk;
        quickFiltersButtons.scrollLeft = scrollAmount;
        
        // Calculate velocity for momentum (React-like smooth calculation)
        const currentTime = Date.now();
        const timeDelta = currentTime - lastTime;
        if (timeDelta > 0) {
            const xDelta = e.pageX - lastX;
            // Exponential moving average for smoother velocity
            velocity = velocity * 0.7 + (xDelta / timeDelta) * 0.3;
        }
        lastX = e.pageX;
        lastTime = currentTime;
    });
    
    // Touch events for mobile (React-like touch handling)
    let touchStartX;
    let touchScrollLeft;
    let touchHasDragged = false;
    let touchStartTime = 0;
    
    quickFiltersButtons.addEventListener('touchstart', (e) => {
        // Allow dragging on buttons/links too
        touchStartX = e.touches[0].pageX - quickFiltersButtons.offsetLeft;
        touchScrollLeft = quickFiltersButtons.scrollLeft;
        lastX = e.touches[0].pageX;
        lastTime = Date.now();
        touchStartTime = Date.now();
        touchHasDragged = false;
        velocity = 0;
        
        // Store the target link for potential tap later (if no drag)
        const link = e.target.closest('a');
        if (link) {
            link.dataset.pendingTouch = 'true';
        }
    }, { passive: true });
    
    quickFiltersButtons.addEventListener('touchmove', (e) => {
        if (touchStartX === undefined) return;
        
        const x = e.touches[0].pageX - quickFiltersButtons.offsetLeft;
        const walk = (x - touchStartX) * 1.2;
        
        // Check if we've actually moved (dragged)
        if (Math.abs(walk) > dragThreshold) {
            touchHasDragged = true;
            // Clear any pending touches since we're dragging
            quickFiltersButtons.querySelectorAll('a[data-pending-touch]').forEach(link => {
                delete link.dataset.pendingTouch;
            });
        }
        
        quickFiltersButtons.scrollLeft = touchScrollLeft - walk;
        
        // Calculate velocity for momentum (React-like)
        const currentTime = Date.now();
        const timeDelta = currentTime - lastTime;
        if (timeDelta > 0) {
            const xDelta = e.touches[0].pageX - lastX;
            // Exponential moving average for smoother velocity
            velocity = velocity * 0.7 + (xDelta / timeDelta) * 0.3;
        }
        lastX = e.touches[0].pageX;
        lastTime = currentTime;
    }, { passive: true });
    
    quickFiltersButtons.addEventListener('touchend', (e) => {
        if (touchStartX !== undefined) {
            const timeSinceStart = Date.now() - touchStartTime;
            
            // If we didn't drag and it was a quick tap, allow the link tap
            if (!touchHasDragged && timeSinceStart < 200) {
                const pendingLink = quickFiltersButtons.querySelector('a[data-pending-touch]');
                if (pendingLink) {
                    // Small delay to ensure drag state is cleared
                    setTimeout(() => {
                        if (!touchHasDragged && Math.abs(velocity) < 0.1) {
                            window.location.href = pendingLink.href;
                        }
                        delete pendingLink.dataset.pendingTouch;
                    }, 10);
                }
            } else {
                // Clear pending touches if we dragged
                quickFiltersButtons.querySelectorAll('a[data-pending-touch]').forEach(link => {
                    delete link.dataset.pendingTouch;
                });
            }
            
            touchStartX = undefined;
            // Apply momentum scrolling only if we actually dragged
            if (touchHasDragged) {
                applyMomentum();
            } else {
                // Reset everything if no drag occurred
                velocity = 0;
            }
            touchHasDragged = false;
        }
    }, { passive: true });
    
    // Momentum scrolling (React-like smooth deceleration with easing)
    function applyMomentum() {
        if (Math.abs(velocity) < 0.05) {
            velocity = 0;
            if (animationFrame) {
                cancelAnimationFrame(animationFrame);
            }
            return;
        }
        
        // Apply velocity with smooth friction (React-like)
        const scrollDelta = velocity * 16;
        quickFiltersButtons.scrollLeft -= scrollDelta;
        
        // Exponential decay for smooth deceleration (React momentum pattern)
        velocity *= 0.95; // Slightly higher friction for more control
        
        // Check bounds with smooth bounce-back effect
        const maxScroll = quickFiltersButtons.scrollWidth - quickFiltersButtons.clientWidth;
        if (quickFiltersButtons.scrollLeft < 0) {
            quickFiltersButtons.scrollLeft = 0;
            velocity *= 0.5; // Bounce back with reduced velocity
        } else if (quickFiltersButtons.scrollLeft > maxScroll) {
            quickFiltersButtons.scrollLeft = maxScroll;
            velocity *= 0.5; // Bounce back with reduced velocity
        }
        
        // Continue momentum if velocity is significant
        if (Math.abs(velocity) > 0.05) {
            animationFrame = requestAnimationFrame(applyMomentum);
        } else {
            velocity = 0;
            if (animationFrame) {
                cancelAnimationFrame(animationFrame);
            }
        }
    }
    
    // Prevent link clicks if we dragged (React-like click prevention)
    quickFiltersButtons.addEventListener('click', (e) => {
        const button = e.target.closest('.forum-quick-filter-btn');
        
        // Always prevent clicks during or after drag
        if (hasDragged || touchHasDragged || Math.abs(velocity) > 0.1 || isDown) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            quickFiltersButtons.classList.remove('dragging');
            
            // Clear any pending clicks
            quickFiltersButtons.querySelectorAll('a[data-pending-click], a[data-pending-touch]').forEach(link => {
                delete link.dataset.pendingClick;
                delete link.dataset.pendingTouch;
            });
            
            return false;
        }
    }, true);
    
    // Also add global mouseup handler to ensure drag state is cleared
    document.addEventListener('mouseup', () => {
        if (isDown) {
            isDown = false;
            quickFiltersButtons.classList.remove('dragging');
            if (!hasDragged) {
                velocity = 0;
            }
        }
    });
    
    // Global touch end handler for same reason
    document.addEventListener('touchend', () => {
        if (touchStartX !== undefined) {
            touchStartX = undefined;
            if (!touchHasDragged) {
                velocity = 0;
            }
        }
    });
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initQuickFiltersDragScroll);
} else {
    // DOM already loaded
    initQuickFiltersDragScroll();
}

/**
 * Toggle post footer more menu
 */
function togglePostFooterMore(button) {
    const moreContainer = button.closest('.forum-post-footer-more');
    const menu = moreContainer.querySelector('.forum-post-footer-more-menu');
    const isActive = menu.classList.contains('active');
    
    // Close all other menus
    document.querySelectorAll('.forum-post-footer-more-menu.active').forEach(m => {
        m.classList.remove('active');
    });
    
    if (!isActive) {
        menu.classList.add('active');
    }
}

// Close menu when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.forum-post-footer-more')) {
        document.querySelectorAll('.forum-post-footer-more-menu.active').forEach(menu => {
            menu.classList.remove('active');
        });
    }
});

/**
 * Initialize mobile footer dropdown - move extra buttons to dropdown
 */
function initMobileFooterDropdown() {
    if (window.innerWidth > 768) {
        // On desktop, show all buttons and hide more menu
        document.querySelectorAll('.forum-post-footer-more').forEach(more => {
            more.style.display = 'none';
        });
        document.querySelectorAll('.forum-post-footer-actions .forum-post-action').forEach(btn => {
            btn.style.display = 'flex';
        });
        return;
    }
    
    // Only on mobile
    const footers = document.querySelectorAll('.forum-post-footer');
    
    footers.forEach(footer => {
        const actions = footer.querySelector('.forum-post-footer-actions');
        const moreMenu = footer.querySelector('.forum-post-footer-more-menu');
        const moreBtn = footer.querySelector('.forum-post-footer-more');
        
        if (!actions || !moreMenu || !moreBtn) return;
        
        // Clear existing dropdown items
        moreMenu.innerHTML = '';
        
        const buttons = Array.from(actions.querySelectorAll('.forum-post-action'));
        const footerVote = footer.querySelector('.forum-post-footer-vote');
        const hasVoteButton = footerVote && window.getComputedStyle(footerVote).display !== 'none';
        
        // Count total visible buttons (vote button + action buttons)
        // On mobile, we want to show: vote button + 3 action buttons = 4 total visible
        // If there are more than 3 action buttons, move extras to dropdown
        
        if (buttons.length > 3) {
            // Show first 3 action buttons
            buttons.forEach((btn, index) => {
                if (index < 3) {
                    btn.style.display = 'flex';
                } else {
                    btn.style.display = 'none';
                    // Clone button for dropdown
                    const clonedBtn = btn.cloneNode(true);
                    clonedBtn.style.display = 'flex';
                    clonedBtn.style.width = '100%';
                    clonedBtn.style.justifyContent = 'flex-start';
                    // Re-attach event listeners
                    const onclickStr = clonedBtn.getAttribute('onclick');
                    if (onclickStr) {
                        clonedBtn.setAttribute('onclick', onclickStr);
                    }
                    // Also handle href for links
                    if (clonedBtn.href) {
                        clonedBtn.addEventListener('click', function(e) {
                            e.preventDefault();
                            window.location.href = this.href;
                        });
                    }
                    moreMenu.appendChild(clonedBtn);
                }
            });
            
            // Show more button
            moreBtn.style.display = 'block';
        } else {
            // Show all buttons and hide more button
            buttons.forEach(btn => {
                btn.style.display = 'flex';
            });
            moreBtn.style.display = 'none';
        }
    });
}

// Initialize on load and resize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        initMobileFooterDropdown();
        window.addEventListener('resize', initMobileFooterDropdown);
    });
} else {
    initMobileFooterDropdown();
    window.addEventListener('resize', initMobileFooterDropdown);
}

