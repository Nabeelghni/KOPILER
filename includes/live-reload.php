<?php
// Live Reload Script - Hanya aktif di development
// Tambahkan ini di header.php untuk auto-refresh browser

// Cek apakah dalam mode development (bisa diset via constant atau env)
$isDevelopment = true; // Set ke false untuk production

if ($isDevelopment):
?>
<script>
// Auto-refresh browser setiap 2 detik jika ada perubahan file
(function() {
    let lastCheck = Date.now();
    let checkInterval = 2000; // Check setiap 2 detik
    
    function checkForChanges() {
        fetch('?live-reload-check=' + lastCheck, {
            method: 'HEAD',
            cache: 'no-cache'
        })
        .then(response => {
            const lastModified = response.headers.get('Last-Modified');
            if (lastModified) {
                const serverTime = new Date(lastModified).getTime();
                if (serverTime > lastCheck) {
                    console.log('File changed, reloading...');
                    location.reload();
                }
            }
            lastCheck = Date.now();
        })
        .catch(() => {
            // Ignore errors
        });
    }
    
    // Start checking
    setInterval(checkForChanges, checkInterval);
    
    // Also listen for focus (when user comes back to tab)
    window.addEventListener('focus', checkForChanges);
})();
</script>
<?php endif; ?>

