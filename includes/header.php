<?php
// includes/header.php
// Page header - includes HTML head and opening body tags

// Start time for page load calculation
$start_time = microtime(true);

// Check if user is logged in for display
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? getUserName($_SESSION['user_id']) : '';
$user_role = $is_logged_in ? getUserRole($_SESSION['user_id']) : '';

// Get notification count
$notification_count = $is_logged_in ? getUnreadNotifications($_SESSION['user_id']) : 0;

// Set these variables for sidebar
$user_id = $_SESSION['user_id'] ?? 0;

// Flag to prevent sidebar from being included twice
$sidebar_included = false;

// ================================================
// FIXED: Determine asset base path - SIMPLIFIED
// ================================================
$script_path = $_SERVER['PHP_SELF'];
$asset_path = '';
$base_path = '';

// Determine the correct path based on current location
if (strpos($script_path, '/admin/') !== false) {
    // Count how deep we are in admin folder
    $parts = explode('/', $script_path);
    $depth = 0;
    $found_admin = false;
    foreach ($parts as $part) {
        if ($part == 'admin') {
            $found_admin = true;
        } elseif ($found_admin && !empty($part) && strpos($part, '.php') === false) {
            $depth++;
        }
    }
    // Go up to root: admin/ + subfolders
    $asset_path = str_repeat('../', $depth + 1);
    $base_path = $asset_path;
} elseif (strpos($script_path, '/patients/') !== false || 
          strpos($script_path, '/records/') !== false ||
          strpos($script_path, '/file_tracking/') !== false ||
          strpos($script_path, '/mother_baby/') !== false ||
          strpos($script_path, '/reports/') !== false ||
          strpos($script_path, '/audit/') !== false ||
          strpos($script_path, '/archive/') !== false ||
          strpos($script_path, '/barcode/') !== false ||
          strpos($script_path, '/notifications/') !== false ||
          strpos($script_path, '/authentication/') !== false) {
    $asset_path = '../';
    $base_path = '../';
} else {
    $asset_path = '';
    $base_path = '';
}

// Make paths available globally
$GLOBALS['asset_path'] = $asset_path;
$GLOBALS['base_path'] = $base_path;

// DEBUG: Uncomment to see paths
// echo "<!-- Asset Path: $asset_path -->";
// echo "<!-- Base Path: $base_path -->";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="<?= generateCsrfToken() ?>">
    <title><?= isset($page_title) ? $page_title . ' - MSWNH' : 'MSWNH Records System' ?></title>
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="<?= $asset_path ?>assets/bootstrap/css/bootstrap.min.css">
    
    <!-- Bootstrap Icons - FIXED PATH -->
    <link rel="stylesheet" href="<?= $asset_path ?>assets/icons/bootstrap-icons.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $asset_path ?>assets/css/custom.css">
    <link rel="stylesheet" href="<?= $asset_path ?>assets/css/responsive.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="<?= $asset_path ?>assets/js/datatables.min.css">
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="<?= $asset_path ?>assets/images/favicon.ico" type="image/x-icon">
    
    <!-- Additional page-specific CSS -->
    <?php if (isset($page_css)): ?>
        <style><?= $page_css ?></style>
    <?php endif; ?>
    
    <style>
        /* Base styles for all pages */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f2f5;
        }
        
        /* Toast notification container */
        .toast-container {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            max-width: 350px;
        }
        
        .toast {
            background: white;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            border-left: 4px solid;
            animation: slideInRight 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .toast-success { border-color: #27ae60; }
        .toast-danger { border-color: #e74c3c; }
        .toast-warning { border-color: #f39c12; }
        .toast-info { border-color: #3498db; }
        
        .toast .toast-icon {
            font-size: 1.5rem;
        }
        
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0%); opacity: 1; }
        }
        
        /* Main content padding */
        .main-content {
            margin-left: 250px;
            padding: 20px;
            min-height: calc(100vh - 60px);
            transition: margin-left 0.3s;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 10px;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay"></div>

<!-- Include sidebar ONLY ONCE -->
<?php if ($is_logged_in && !isset($sidebar_included)): ?>
    <?php $sidebar_included = true; ?>
    <?php include __DIR__ . '/sidebar.php'; ?>
<?php endif; ?>