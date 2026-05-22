/**
 * Forum Page Loader Script
 * Handles the loading screen animation for forum pages
 */

(function() {
    'use strict';
    
    // Show loader immediately
    document.documentElement.style.overflow = 'hidden';
    
    // Hide loader when page is fully loaded
    window.addEventListener('load', function() {
        const loader = document.getElementById('forumPageLoader');
        
        if (loader) {
            // Add a minimum display time
            setTimeout(function() {
                loader.classList.add('loaded');
                document.documentElement.style.overflow = '';
                
                // Remove from DOM after transition
                setTimeout(function() {
                    loader.remove();
                }, 500);
            }, 400); // Minimum 400ms display time
        }
    });
    
    // Fallback: Hide loader after maximum time
    setTimeout(function() {
        const loader = document.getElementById('forumPageLoader');
        if (loader && !loader.classList.contains('loaded')) {
            loader.classList.add('loaded');
            document.documentElement.style.overflow = '';
            setTimeout(function() {
                loader.remove();
            }, 500);
        }
    }, 10000); // Maximum 10 seconds
})();

