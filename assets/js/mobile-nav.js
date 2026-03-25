// Mobile Bottom Navigation Active State Management
$(document).ready(function() {
    
    // Update active state on mobile nav when clicking
    $('.mobile-footer-nav .spa-link').on('click', function(e) {
        e.preventDefault();
        
        // Remove active class from all mobile nav items
        $('.mobile-footer-nav .nav-item').removeClass('active');
        
        // Add active class to clicked item
        $(this).addClass('active');
        
        // Also sync with sidebar if needed
        const page = $(this).data('page');
        $('.sidenav .spa-link').removeClass('active');
        $(`.sidenav .spa-link[data-page="${page}"]`).addClass('active');
    });
    
    // Sync mobile nav with sidebar when sidebar links are clicked
    $('.sidenav .spa-link').on('click', function() {
        const page = $(this).data('page');
        
        // Update mobile nav active state
        $('.mobile-footer-nav .nav-item').removeClass('active');
        $(`.mobile-footer-nav .spa-link[data-page="${page}"]`).addClass('active');
    });
    
    // Optional: Add haptic feedback for mobile devices (if supported)
    if ('vibrate' in navigator) {
        $('.mobile-footer-nav .nav-item').on('click', function() {
            navigator.vibrate(10); // Very subtle vibration
        });
    }
    
    // Prevent scroll when tapping navigation on iOS
    $('.mobile-footer-nav .nav-item').on('touchstart', function(e) {
        e.stopPropagation();
    });
    
});

// Function to update active navigation based on current page
function updateMobileNavActive(pageName) {
    $('.mobile-footer-nav .nav-item').removeClass('active');
    $(`.mobile-footer-nav .spa-link[data-page="${pageName}"]`).addClass('active');
}

// Export function for use in other scripts if needed
if (typeof window.mobileNav === 'undefined') {
    window.mobileNav = {
        updateActive: updateMobileNavActive
    };
}