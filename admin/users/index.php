<?php
// admin/users/index.php - COMPLETE FIXED VERSION
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'User Management';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

// Get users with role and department
$users = $pdo->query("
    SELECT u.*, r.role_name, d.dept_name 
    FROM users u 
    LEFT JOIN roles r ON u.role_id = r.id 
    LEFT JOIN departments d ON u.department_id = d.id 
    ORDER BY u.id DESC
")->fetchAll();

// Get statistics
$total_users = count($users);
$active_users = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$inactive_users = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 0")->fetchColumn();
$admin_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 1")->fetchColumn();

// Fix: Include CSS inline to ensure styling works
?>
<style>
/* ============================================
   USER MANAGEMENT PAGE STYLES
   ============================================ */
.stats-card {
    border-radius: 12px;
    padding: 20px 24px;
    color: #ffffff;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: default;
    margin-bottom: 15px;
    position: relative;
    overflow: hidden;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}

.stats-card .icon {
    font-size: 2.2rem;
    opacity: 0.8;
    position: relative;
    z-index: 1;
}

.stats-card .count {
    font-size: 2rem;
    font-weight: 700;
    position: relative;
    z-index: 1;
}

.stats-card .label {
    font-size: 0.85rem;
    opacity: 0.9;
    position: relative;
    z-index: 1;
}

.stats-card::after {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: rgba(255,255,255,0.1);
    z-index: 0;
}

.bg-primary-gradient { background: linear-gradient(135deg, #1a5276 0%, #2e86c1 100%); }
.bg-success-gradient { background: linear-gradient(135deg, #1a7a3a 0%, #2ecc71 100%); }
.bg-danger-gradient { background: linear-gradient(135deg, #922b21 0%, #e74c3c 100%); }
.bg-info-gradient { background: linear-gradient(135deg, #0e6655 0%, #1abc9c 100%); }

/* Table styles */
.table thead th {
    background: #f8f9fa;
    border-bottom: 2px solid #e9ecef;
    font-weight: 600;
    color: #2c3e50;
    padding: 12px 16px;
}

.table tbody td {
    padding: 12px 16px;
    vertical-align: middle;
}

.table-hover tbody tr:hover {
    background-color: rgba(46, 134, 193, 0.04);
}

/* Badge styles */
.badge {
    font-weight: 500;
    padding: 5px 12px;
    border-radius: 20px;
}

/* Button styles */
.btn-group-sm .btn {
    padding: 4px 10px;
    font-size: 12px;
    border-radius: 6px;
}

/* Page Header */
.page-header {
    padding-bottom: 20px;
    border-bottom: 2px solid #e9ecef;
    margin-bottom: 25px;
}

.page-header h1 {
    font-size: 1.6rem;
    font-weight: 700;
    color: #1a5276;
    margin: 0;
}

.page-header .text-muted {
    margin: 4px 0 0;
    color: #6c757d;
}

/* Card styles */
.card {
    border-radius: 12px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    border: none;
    overflow: hidden;
}

.card-body {
    padding: 24px;
}

/* Responsive */
@media (max-width: 768px) {
    .stats-card .count {
        font-size: 1.5rem;
    }
    .stats-card .icon {
        font-size: 1.8rem;
    }
    .page-header h1 {
        font-size: 1.2rem;
    }
}
</style>

<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-people me-2"></i> User Management</h1>
                <p class="text-muted">Manage system users and their roles</p>
            </div>
            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-person-plus me-1"></i> Add User
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stats-card bg-primary-gradient">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Total Users</div>
                            <div class="count"><?= number_format($total_users) ?></div>
                        </div>
                        <div class="icon"><i class="bi bi-people"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stats-card bg-success-gradient">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Active Users</div>
                            <div class="count"><?= number_format($active_users) ?></div>
                        </div>
                        <div class="icon"><i class="bi bi-check-circle"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stats-card bg-danger-gradient">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Inactive Users</div>
                            <div class="count"><?= number_format($inactive_users) ?></div>
                        </div>
                        <div class="icon"><i class="bi bi-x-circle"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stats-card bg-info-gradient">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Administrators</div>
                            <div class="count"><?= number_format($admin_count) ?></div>
                        </div>
                        <div class="icon"><i class="bi bi-shield-lock"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Role</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td>#<?= $user['id'] ?></td>
                                <td>
                                    <strong><?= sanitize($user['username']) ?></strong>
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-primary">You</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= sanitize($user['full_name']) ?></td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $user['role_name'] == 'System Administrator' ? 'danger' :
                                        ($user['role_name'] == 'Records Officer' ? 'primary' :
                                        ($user['role_name'] == 'Doctor' ? 'info' :
                                        ($user['role_name'] == 'Nurse' ? 'success' :
                                        ($user['role_name'] == 'Receptionist' ? 'warning' : 'secondary')))) 
                                    ?>">
                                        <?= sanitize($user['role_name']) ?>
                                    </span>
                                </td>
                                <td><?= sanitize($user['dept_name'] ?? 'N/A') ?></td>
                                <td>
                                    <?php if ($user['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="edit.php?id=<?= $user['id'] ?>" class="btn btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <a href="delete.php?id=<?= $user['id'] ?>" class="btn btn-danger" title="Delete" onclick="return confirm('Delete this user?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary" disabled title="Cannot delete yourself">
                                                <i class="bi bi-lock"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/jquery.min.js"></script>
<script src="../../assets/js/datatables.min.js"></script>
<script>
$(document).ready(function() {
    $('#usersTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[0, 'desc']],
        language: {
            search: "Search users:",
            lengthMenu: "Show _MENU_ users per page",
            info: "Showing _START_ to _END_ of _TOTAL_ users",
        },
        columnDefs: [
            { orderable: false, targets: [6] } // Disable ordering on Actions column
        ]
    });
});
</script>

<?php include '../../includes/footer.php'; ?>