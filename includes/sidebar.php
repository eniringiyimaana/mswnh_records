<?php
// includes/sidebar.php
// Dynamic sidebar navigation - FIXED

// Prevent direct access
if (!defined('SIDEBAR_LOADED')) {
    define('SIDEBAR_LOADED', true);
}

// Variables should already be set in header.php
$user_id = $user_id ?? 0;
$user_role = $user_role ?? 'Guest';
$notification_count = $notification_count ?? 0;

// Get current page for active highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Get pending requests count
global $pdo;
$pending = 0;
if (in_array($user_role, ['System Administrator', 'Records Officer'])) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM file_requests WHERE status = 'Pending'");
        $pending = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $pending = 0;
    }
}

// Use base_path from global or calculate it
$base_path = $GLOBALS['base_path'] ?? '';
if (empty($base_path)) {
    $script_path = $_SERVER['PHP_SELF'];
    if (strpos($script_path, '/admin/') !== false) {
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
        $base_path = str_repeat('../', $depth + 1);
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
        $base_path = '../';
    } else {
        $base_path = '';
    }
}
?>

<div class="sidebar" id="sidebar" style="position:fixed;top:0;left:0;width:260px;height:100vh;background:linear-gradient(180deg,#1a2332 0%,#2c3e50 100%);color:white;padding:20px 0;overflow-y:auto;z-index:1000;transition:transform 0.3s ease;box-shadow:2px 0 20px rgba(0,0,0,0.15);">
    <div class="brand text-center" style="padding:0 20px 20px;border-bottom:1px solid rgba(255,255,255,0.08);margin-bottom:20px;">
        <span style="font-size:2.2rem;display:block;">🏥</span>
        <h3 style="font-size:1.2rem;font-weight:700;margin:5px 0 0;color:#fff;">MSWNH</h3>
        <small style="font-size:0.7rem;opacity:0.7;display:block;">Records Management</small>
        <span class="badge bg-primary mt-2" style="font-size:0.65rem;"><?= $user_role ?></span>
    </div>
    
    <nav class="nav flex-column">
        <!-- Dashboard -->
        <a href="<?= $base_path ?>admin/index.php" 
           class="nav-link <?= ($current_dir == 'admin' && $current_page == 'index.php') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
        
        <!-- Patients -->
        <?php if (in_array($user_role, ['System Administrator', 'Records Officer', 'Receptionist', 'Doctor', 'Nurse'])): ?>
        <a href="<?= $base_path ?>patients/index.php" 
           class="nav-link <?= ($current_dir == 'patients') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-people me-2"></i> Patients
        </a>
        <?php endif; ?>
        
        <?php if (in_array($user_role, ['System Administrator', 'Records Officer', 'Receptionist'])): ?>
        <a href="<?= $base_path ?>patients/add.php" 
           class="nav-link" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-person-plus me-2"></i> Register Patient
        </a>
        <?php endif; ?>
        
        <!-- Files -->
        <?php if (in_array($user_role, ['System Administrator', 'Records Officer'])): ?>
        <a href="<?= $base_path ?>records/index.php" 
           class="nav-link <?= ($current_dir == 'records') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-folder me-2"></i> Files
        </a>
        <?php endif; ?>
        
        <!-- Tracking -->
        <?php if (in_array($user_role, ['System Administrator', 'Records Officer', 'Doctor', 'Nurse'])): ?>
        <a href="<?= $base_path ?>file_tracking/index.php" 
           class="nav-link <?= ($current_dir == 'file_tracking' && $current_page == 'index.php') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-arrow-left-right me-2"></i> Tracking
        </a>
        <?php endif; ?>
        
        <!-- Requests -->
        <?php if (in_array($user_role, ['System Administrator', 'Records Officer', 'Doctor', 'Nurse'])): ?>
        <a href="<?= $base_path ?>file_tracking/requests.php" 
           class="nav-link <?= ($current_dir == 'file_tracking' && $current_page == 'requests.php') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-clipboard-check me-2"></i> Requests
            <?php if ($pending > 0 && in_array($user_role, ['System Administrator', 'Records Officer'])): ?>
                <span class="badge bg-danger ms-auto"><?= $pending ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
        
        <!-- Mother-Baby -->
        <?php if (in_array($user_role, ['System Administrator', 'Records Officer', 'Doctor'])): ?>
        <a href="<?= $base_path ?>mother_baby/index.php" 
           class="nav-link <?= ($current_dir == 'mother_baby') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-heart me-2"></i> Mother-Baby
        </a>
        <?php endif; ?>
        
        <!-- Reports -->
        <?php if (in_array($user_role, ['System Administrator', 'Records Officer', 'Auditor'])): ?>
        <a href="<?= $base_path ?>reports/index.php" 
           class="nav-link <?= ($current_dir == 'reports') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-file-earmark-text me-2"></i> Reports
        </a>
        <?php endif; ?>
        
        <!-- Audit -->
        <?php if (in_array($user_role, ['System Administrator', 'Auditor'])): ?>
        <a href="<?= $base_path ?>audit/index.php" 
           class="nav-link <?= ($current_dir == 'audit') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-list-check me-2"></i> Audit
        </a>
        <?php endif; ?>
        
        <!-- Archive -->
        <?php if (in_array($user_role, ['System Administrator', 'Records Officer'])): ?>
        <a href="<?= $base_path ?>archive/index.php" 
           class="nav-link <?= ($current_dir == 'archive') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-archive me-2"></i> Archive
        </a>
        <?php endif; ?>
        
        <!-- Barcode -->
        <?php if (in_array($user_role, ['System Administrator', 'Records Officer'])): ?>
        <a href="<?= $base_path ?>barcode/index.php" 
           class="nav-link <?= ($current_dir == 'barcode') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-upc-scan me-2"></i> Barcode
        </a>
        <?php endif; ?>
        
        <!-- Admin Section -->
        <?php if ($user_role == 'System Administrator'): ?>
        <hr style="border-color:rgba(255,255,255,0.08);margin:10px 20px;">
        <div style="padding:0 20px 8px;font-size:0.65rem;text-transform:uppercase;color:rgba(255,255,255,0.4);font-weight:600;letter-spacing:0.5px;">Admin</div>
        
        <a href="<?= $base_path ?>admin/users/index.php" 
           class="nav-link <?= ($current_dir == 'users') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-person-gear me-2"></i> Users
        </a>
        <a href="<?= $base_path ?>admin/departments/index.php" 
           class="nav-link <?= ($current_dir == 'departments') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-building me-2"></i> Departments
        </a>
        <a href="<?= $base_path ?>admin/storage/rooms.php" 
           class="nav-link <?= (strpos($current_dir, 'storage') !== false) ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-boxes me-2"></i> Storage
        </a>
        <a href="<?= $base_path ?>admin/backups/index.php" 
           class="nav-link <?= ($current_dir == 'backups') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-database-backup me-2"></i> Backups
        </a>
        <a href="<?= $base_path ?>admin/settings/index.php" 
           class="nav-link <?= ($current_dir == 'settings') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-gear me-2"></i> Settings
        </a>
        <?php endif; ?>
        
        <hr style="border-color:rgba(255,255,255,0.08);margin:10px 20px;">
        
        <a href="<?= $base_path ?>notifications/index.php" 
           class="nav-link <?= ($current_dir == 'notifications') ? 'active' : '' ?>" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-bell me-2"></i> Notifications
            <?php if ($notification_count > 0): ?>
                <span class="badge bg-danger ms-auto"><?= $notification_count ?></span>
            <?php endif; ?>
        </a>
        
        <a href="<?= $base_path ?>authentication/change_password.php" 
           class="nav-link" 
           style="color:rgba(255,255,255,0.8);padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-key me-2"></i> Change Password
        </a>
        
        <a href="<?= $base_path ?>logout.php" 
           class="nav-link text-danger" 
           style="color:#e74c3c !important;padding:12px 20px;border-radius:8px;margin:2px 10px;transition:all 0.3s;display:flex;align-items:center;font-size:0.9rem;">
            <i class="bi bi-box-arrow-right me-2"></i> Logout
        </a>
    </nav>
</div>

<!-- Mobile toggle -->
<button class="toggle-btn" onclick="toggleSidebar()" 
        style="position:fixed;top:10px;left:10px;z-index:1001;display:none;background:white;border:none;border-radius:8px;padding:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
    <i class="bi bi-list" style="font-size:1.5rem;"></i>
</button>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.querySelector('.sidebar-overlay').classList.toggle('active');
}

document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.querySelector('.sidebar-overlay');
    if (overlay) {
        overlay.addEventListener('click', function() {
            document.getElementById('sidebar').classList.remove('open');
            this.classList.remove('active');
        });
    }
    
    if (window.innerWidth <= 992) {
        document.querySelector('.toggle-btn').style.display = 'block';
    }
    
    window.addEventListener('resize', function() {
        const btn = document.querySelector('.toggle-btn');
        if (btn) {
            btn.style.display = window.innerWidth <= 992 ? 'block' : 'none';
        }
        if (window.innerWidth > 992) {
            document.getElementById('sidebar').classList.remove('open');
            document.querySelector('.sidebar-overlay')?.classList.remove('active');
        }
    });
});
</script>

<style>
.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 999;
    display: none;
}
.sidebar-overlay.active {
    display: block;
}
.sidebar .nav-link:hover {
    background: rgba(255,255,255,0.1);
    color: white;
    transform: translateX(5px);
}
.sidebar .nav-link.active {
    background: #2e86c1;
    color: white;
    box-shadow: 0 2px 10px rgba(46,134,193,0.3);
}
</style>