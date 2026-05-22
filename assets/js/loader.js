/**
 * Page Loader Script
 * Handles the loading screen animation
 */

(function() {
    'use strict';
    
    // Check if loader should be disabled for this page
    const disableLoader = document.body.getAttribute('data-no-loader') === 'true';
    
    if (disableLoader) {
        // Remove loader immediately if disabled
        const loader = document.getElementById('pageLoader');
        if (loader) {
            loader.remove();
        }
        document.documentElement.style.overflow = '';
        return;
    }
    
    // Show loader immediately
    document.documentElement.style.overflow = 'hidden';
    
    // Hide loader when page is fully loaded
    window.addEventListener('load', function() {
        const loader = document.getElementById('pageLoader');
        
        if (loader) {
            // Add a minimum display time (optional)
            setTimeout(function() {
                loader.classList.add('loaded');
                document.documentElement.style.overflow = '';
                
                // Remove from DOM after transition
                setTimeout(function() {
                    loader.remove();
                }, 500);
            }, 300); // Minimum 300ms display time
        }
    });
    
    // Fallback: Hide loader after maximum time
    setTimeout(function() {
        const loader = document.getElementById('pageLoader');
        if (loader && !loader.classList.contains('loaded')) {
            loader.classList.add('loaded');
            document.documentElement.style.overflow = '';
            setTimeout(function() {
                loader.remove();
            }, 500);
        }
    }, 10000); // Maximum 10 seconds
})();

