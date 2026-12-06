<!-- Global Loading Animation -->
<style>
    /* Global Loading overlay */
    #global-loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(255, 255, 255, 0.3);
        display: none;
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }
    
    #global-loading-overlay.show {
        display: flex !important;
    }
    
    #global-loading-overlay.dark-mode {
        background-color: rgba(17, 24, 39, 0.3);
    }
</style>

<div id="global-loading-overlay">
    <div class="flex flex-col items-center justify-center">
        <img src="{{ asset('svg/loading.svg') }}" alt="Loading..." class="w-32 h-32">
        <div class="mt-4 text-purple-700 dark:text-purple-400 font-medium text-lg">
            Loading...
        </div>
    </div>
</div>

<script>
    // Global loading utility
    window.GlobalLoading = {
        show: function() {
            document.getElementById('global-loading-overlay').classList.add('show');
        },
        hide: function() {
            document.getElementById('global-loading-overlay').classList.remove('show');
        }
    };

    // Hide loading when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            GlobalLoading.hide();
        });
    } else {
        // DOM already loaded
        GlobalLoading.hide();
    }

    // Hide loading when page fully loads
    window.addEventListener('load', function() {
        GlobalLoading.hide();
    });

    // Show loading on page navigation (before page unload)
    window.addEventListener('beforeunload', function() {
        GlobalLoading.show();
    });

    // Intercept form submissions to show loading
    document.addEventListener('submit', function(e) {
        // Only show loading for non-AJAX form submissions
        if (!e.target.hasAttribute('data-no-loading')) {
            GlobalLoading.show();
        }
    });

    // Auto-hide after 15 seconds as failsafe
    let globalLoadingTimeout;
    document.addEventListener('DOMContentLoaded', function() {
        const originalShow = GlobalLoading.show;
        GlobalLoading.show = function() {
            originalShow.call(this);
            clearTimeout(globalLoadingTimeout);
            globalLoadingTimeout = setTimeout(() => {
                console.warn('Global loading timeout - auto hiding');
                GlobalLoading.hide();
            }, 15000);
        };

        const originalHide = GlobalLoading.hide;
        GlobalLoading.hide = function() {
            clearTimeout(globalLoadingTimeout);
            originalHide.call(this);
        };
    });
</script>
