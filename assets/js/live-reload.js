// Live Reload Script - Auto refresh browser saat file berubah
// Hanya aktif di development mode

(function() {
    'use strict';
    
    // Cek apakah dalam development mode
    const isDevelopment = window.location.hostname === 'localhost' || 
                         window.location.hostname === '127.0.0.1' ||
                         window.location.port === '8000' ||
                         window.location.hostname === '';
    
    if (!isDevelopment) {
        return; // Jangan aktif di production
    }
    
    let lastCheck = Date.now();
    let checkInterval = 2000; // Check setiap 2 detik
    let reloadDelay = 500; // Delay sebelum reload (ms)
    let isReloading = false;
    let intervalId = null;
    let pageLoadTime = Date.now();
    
    function checkForChanges() {
        if (isReloading) return;
        
        // Method 1: Simple timestamp check via fetch
        const url = window.location.href.split('?')[0] + '?__lr=' + Date.now();
        
        fetch(url, {
            method: 'GET',
            cache: 'no-store',
            headers: {
                'Cache-Control': 'no-cache, no-store, must-revalidate',
                'Pragma': 'no-cache',
                'Expires': '0'
            }
        })
        .then(response => {
            // Check if response is different (file changed)
            const contentType = response.headers.get('Content-Type');
            const lastModified = response.headers.get('Last-Modified');
            
            // Simple method: check if page load time is different
            const now = Date.now();
            const timeSinceLoad = now - pageLoadTime;
            
            // If page has been loaded for more than 3 seconds, check for changes
            if (timeSinceLoad > 3000) {
                // Try to detect changes by checking response
                return response.text();
            }
            
            return null;
        })
        .then(html => {
            if (html && html.length > 0) {
                // Simple check: if response is significantly different, reload
                // This is a basic check - for better detection, use server-side timestamp
                lastCheck = Date.now();
            }
        })
        .catch(error => {
            // Ignore errors
            lastCheck = Date.now();
        });
        
        // Method 2: Check document.lastModified (more reliable)
        const docModified = new Date(document.lastModified).getTime();
        const currentTime = Date.now();
        const timeSinceMod = currentTime - docModified;
        
        // If document was modified recently (within last 5 seconds), it might be a change
        if (timeSinceMod < 5000 && timeSinceMod > 1000) {
            // Don't reload immediately, wait a bit
            setTimeout(() => {
                if (!isReloading) {
                    reloadPage();
                }
            }, 1000);
        }
    }
    
    function reloadPage() {
        if (isReloading) return;
        isReloading = true;
        
        console.log('[Live Reload] 🔄 Reloading page...');
        
        setTimeout(() => {
            // Force reload without cache
            window.location.reload(true);
        }, reloadDelay);
    }
    
    // Start checking
    function startChecking() {
        if (intervalId) clearInterval(intervalId);
        intervalId = setInterval(checkForChanges, checkInterval);
        lastCheck = Date.now();
    }
    
    // Stop checking when page is hidden (save resources)
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            if (intervalId) {
                clearInterval(intervalId);
                intervalId = null;
            }
        } else {
            startChecking();
            pageLoadTime = Date.now(); // Reset on visibility
        }
    });
    
    // Start on page load
    startChecking();
    
    // Also check on focus
    window.addEventListener('focus', function() {
        lastCheck = Date.now();
        pageLoadTime = Date.now();
        checkForChanges();
    });
    
    // Method 3: Listen for storage events (if using localStorage for sync)
    window.addEventListener('storage', function(e) {
        if (e.key === 'live-reload' && e.newValue) {
            reloadPage();
        }
    });
    
    // Method 4: Simple polling with timestamp file
    // This will be handled by a simple PHP endpoint if needed
    
    console.log('[Live Reload] ✅ Active');
    console.log('[Live Reload] Checking every ' + (checkInterval/1000) + 's');
    console.log('[Live Reload] Hostname: ' + window.location.hostname);
    
    // Show indicator in console
    console.log('%c[Live Reload]', 'color: #4CAF50; font-weight: bold', 'Development mode - Auto-reload enabled');
})();
