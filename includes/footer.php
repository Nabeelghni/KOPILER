            </div>
            <!-- End Content Area -->
        </div>
        <!-- End Main Content -->
    </div>
    <!-- End App Container -->
    
    <!-- Dark Mode Toggle -->
    <button class="dark-mode-toggle" id="darkModeToggle" aria-label="Toggle Dark Mode">
        <span id="darkModeIcon">🌙</span>
    </button>
    
    <script src="/assets/js/common.js"></script>
    <?php if (isset($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?php echo str_replace('../', '/', $js); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    <!-- Live Reload - Hanya aktif di development (localhost) -->
    <script>
    // Simple Auto-Reload - Paling Reliable
    (function() {
        if (window.location.hostname !== 'localhost' && 
            window.location.hostname !== '127.0.0.1' && 
            window.location.port !== '8000') {
            return; // Hanya di localhost
        }
        
        let lastCheck = Date.now();
        let checkInterval = 2000; // 2 detik
        
        function checkForChanges() {
            // Simple: fetch current page dengan timestamp
            fetch(window.location.href.split('?')[0] + '?__lr=' + Date.now(), {
                method: 'HEAD',
                cache: 'no-store'
            })
            .then(() => {
                // Check document lastModified
                const docModified = new Date(document.lastModified).getTime();
                const now = Date.now();
                
                // Jika document modified dalam 5 detik terakhir, reload
                if (now - docModified < 5000 && now - docModified > 1000) {
                    console.log('[Live Reload] 🔄 Reloading...');
                    setTimeout(() => location.reload(true), 300);
                }
            })
            .catch(() => {});
        }
        
        setInterval(checkForChanges, checkInterval);
        console.log('[Live Reload] ✅ Active - Checking every 2s');
    })();
    </script>
</body>
</html>

