// Live Reload Script V2 - Lebih Reliable
// Menggunakan polling ke endpoint khusus

(function() {
    'use strict';
    
    // Cek apakah dalam development mode
    const isDevelopment = window.location.hostname === 'localhost' || 
                         window.location.hostname === '127.0.0.1' ||
                         window.location.port === '8000' ||
                         window.location.hostname === '';
    
    if (!isDevelopment) {
        return;
    }
    
    let lastTimestamp = null;
    let checkInterval = 2000; // Check setiap 2 detik
    let isReloading = false;
    let intervalId = null;
    let checkUrl = '../controllers/live-reload-check.php';
    
    // Adjust URL based on current path
    const currentPath = window.location.pathname;
    if (currentPath.includes('/views/')) {
        checkUrl = '../../controllers/live-reload-check.php';
    } else if (currentPath.includes('/admin/') || currentPath.includes('/kasir/') || currentPath.includes('/reports/')) {
        checkUrl = '../../../controllers/live-reload-check.php';
    }
    
    function checkForChanges() {
        if (isReloading) return;
        
        fetch(checkUrl + '?t=' + Date.now(), {
            method: 'GET',
            cache: 'no-store',
            headers: {
                'Cache-Control': 'no-cache',
                'Pragma': 'no-cache'
            }
        })
        .then(response => response.json())
        .then(data => {
            const currentTimestamp = data.timestamp;
            
            if (lastTimestamp === null) {
                // First check, just store timestamp
                lastTimestamp = currentTimestamp;
            } else if (currentTimestamp !== lastTimestamp) {
                // Timestamp changed = file changed
                console.log('[Live Reload] 🔄 File changed detected, reloading...');
                reloadPage();
            }
        })
        .catch(error => {
            // Ignore errors, might be CORS or network issue
            // console.log('[Live Reload] Check failed:', error);
        });
    }
    
    function reloadPage() {
        if (isReloading) return;
        isReloading = true;
        
        console.log('[Live Reload] 🔄 Reloading page in 0.5s...');
        
        setTimeout(() => {
            window.location.reload(true);
        }, 500);
    }
    
    // Start checking
    function startChecking() {
        if (intervalId) clearInterval(intervalId);
        intervalId = setInterval(checkForChanges, checkInterval);
    }
    
    // Stop when page hidden
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            if (intervalId) {
                clearInterval(intervalId);
                intervalId = null;
            }
        } else {
            startChecking();
        }
    });
    
    // Start
    startChecking();
    
    // Check on focus
    window.addEventListener('focus', checkForChanges);
    
    console.log('%c[Live Reload] ✅ Active', 'color: #4CAF50; font-weight: bold');
    console.log('[Live Reload] Checking every ' + (checkInterval/1000) + 's');
})();

