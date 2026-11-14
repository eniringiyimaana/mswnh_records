<?php
// includes/footer.php
// Page footer - closes body and HTML tags

// Get current year for copyright
$current_year = date('Y');

// Get asset path from header
$asset_path = $GLOBALS['asset_path'] ?? '';
?>
    <!-- Bootstrap JS -->
    <script src="<?= $asset_path ?>assets/bootstrap/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (required for DataTables) -->
    <script src="<?= $asset_path ?>assets/js/jquery.min.js"></script>
    
    <!-- DataTables -->
    <script src="<?= $asset_path ?>assets/js/datatables.min.js"></script>
    
    <!-- Chart.js -->
    <script src="<?= $asset_path ?>assets/js/chart.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="<?= $asset_path ?>assets/js/custom.js"></script>
    
    <!-- Page-specific JavaScript (if any) -->
    <?php if (isset($page_script)): ?>
        <script><?= $page_script ?></script>
    <?php endif; ?>
    
    <!-- Toast Container for notifications -->
    <div class="toast-container"></div>
    
    <!-- Footer -->
    <footer class="mt-5 py-3 text-center text-muted border-top no-print">
        <div class="container">
            <div class="row">
                <div class="col-md-6 text-start">
                    <small>
                        <i class="bi bi-hospital"></i> 
                        MSWNH Records Management System v1.0
                    </small>
                </div>
                <div class="col-md-6 text-end">
                    <small>
                        &copy; <?= $current_year ?> Mulago Specialized Women & Neonatal Hospital
                    </small>
                </div>
            </div>
            <div class="row mt-1">
                <div class="col-12">
                    <small class="text-muted">
                        <i class="bi bi-clock"></i> 
                        Server Time: <?= date('Y-m-d H:i:s') ?> | 
                        <i class="bi bi-person"></i> 
                        Logged in as: <?= sanitize($_SESSION['username'] ?? 'Guest') ?>
                    </small>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Page load time -->
    <?php if (isset($start_time)): ?>
        <div class="text-center text-muted mt-2" style="font-size: 10px;">
            Page loaded in <?= round((microtime(true) - $start_time) * 1000, 2) ?> ms
        </div>
    <?php endif; ?>
    
    <!-- Logout timer (optional) -->
    <?php if (isset($_SESSION['user_id'])): ?>
        <script>
            // Session timeout warning (5 minutes before expiry)
            let sessionTimeout = <?= defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT * 60 : 1800 ?>;
            let warningTime = sessionTimeout - 300; // 5 minutes before timeout
            
            setTimeout(function() {
                // Show warning
                showToast('Your session will expire in 5 minutes. Please save your work.', 'warning');
            }, warningTime * 1000);
            
            setTimeout(function() {
                // Auto-logout
                window.location.href = '<?= $asset_path ?>logout.php';
            }, sessionTimeout * 1000);
        </script>
    <?php endif; ?>
    
    <!-- Scroll to top button -->
    <button onclick="window.scrollTo({top: 0, behavior: 'smooth'})" 
            class="btn btn-primary rounded-circle position-fixed" 
            style="bottom: 20px; right: 20px; width: 45px; height: 45px; display: none; z-index: 999;" 
            id="scrollTopBtn">
        <i class="bi bi-arrow-up"></i>
    </button>
    
    <script>
        // Show/hide scroll to top button
        window.addEventListener('scroll', function() {
            const btn = document.getElementById('scrollTopBtn');
            if (window.scrollY > 300) {
                btn.style.display = 'block';
            } else {
                btn.style.display = 'none';
            }
        });
    </script>
    
</body>
</html>