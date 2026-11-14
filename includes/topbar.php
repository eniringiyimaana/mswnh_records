<?php
// includes/topbar.php
// Top navigation bar with user info and notifications

// No whitespace before this opening PHP tag!
$user_id = $_SESSION['user_id'] ?? 0;
$user_name = getUserName($user_id);
$user_role = getUserRole($user_id);
$notification_count = getUnreadNotifications($user_id);

// Get current page title
$page_title = $page_title ?? 'Dashboard';
?>
<div class="topbar" style="position:fixed;top:0;right:0;left:260px;height:60px;background:white;box-shadow:0 2px 12px rgba(0,0,0,0.06);z-index:999;padding:0 24px;display:flex;align-items:center;justify-content:space-between;transition:left 0.3s ease;">
    <div class="d-flex align-items-center">
        <button class="toggle-btn me-3" onclick="toggleSidebar()" style="display:none;background:none;border:none;font-size:1.5rem;color:#2c3e50;cursor:pointer;">
            <i class="bi bi-list"></i>
        </button>
        <h6 class="mb-0" style="font-weight:600;color:#2c3e50;">
            <i class="bi bi-<?= 
                $page_title == 'Dashboard' ? 'speedometer2' :
                ($page_title == 'Patients' ? 'people' :
                ($page_title == 'File Management' ? 'folder' :
                ($page_title == 'File Tracking' ? 'arrow-left-right' :
                ($page_title == 'Reports' ? 'file-earmark-text' :
                ($page_title == 'Settings' ? 'gear' : 'house'))))) 
            ?> me-2"></i>
            <?= $page_title ?>
        </h6>
    </div>
    
    <div class="d-flex align-items-center gap-3">
        <a href="../notifications/index.php" class="text-decoration-none position-relative" style="color:#6c757d;">
            <i class="bi bi-bell fs-5"></i>
            <?php if ($notification_count > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.6rem;">
                    <?= $notification_count ?>
                </span>
            <?php endif; ?>
        </a>
        
        <div class="dropdown">
            <div class="avatar" data-bs-toggle="dropdown" aria-expanded="false" 
                 style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#2e86c1,#1a5276);color:white;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:0.9rem;cursor:pointer;transition:transform 0.2s;">
                <?= strtoupper(substr($user_name, 0, 2)) ?>
            </div>
            <ul class="dropdown-menu dropdown-menu-end" style="border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,0.12);border:none;padding:8px;">
                <li><span class="dropdown-header fw-bold" style="font-size:0.9rem;"><?= sanitize($user_name) ?></span></li>
                <li><span class="dropdown-item-text text-muted small"><i class="bi bi-person-badge me-2"></i><?= $user_role ?></span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="../admin/index.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                <li><a class="dropdown-item" href="../authentication/change_password.php"><i class="bi bi-key me-2"></i> Change Password</a></li>
                <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<script>
// Show toggle button on mobile
function updateToggleButton() {
    const btn = document.querySelector('.toggle-btn');
    if (btn) {
        btn.style.display = window.innerWidth <= 992 ? 'block' : 'none';
    }
}

document.addEventListener('DOMContentLoaded', updateToggleButton);
window.addEventListener('resize', updateToggleButton);
</script>