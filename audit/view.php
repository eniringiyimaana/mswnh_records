<?php
// audit/view.php
// View detailed audit log entry
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Auditor']);

$log_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$log_id) {
    redirect('index.php');
}

// Get log details
$stmt = $pdo->prepare("
    SELECT al.*, u.full_name as user_name, u.username, u.email, u.phone,
           r.role_name
    FROM audit_logs al
    JOIN users u ON al.user_id = u.id
    JOIN roles r ON u.role_id = r.id
    WHERE al.id = ?
");
$stmt->execute([$log_id]);
$log = $stmt->fetch();

if (!$log) {
    redirect('index.php');
}

// Get previous and next log
$prev = $pdo->prepare("SELECT id FROM audit_logs WHERE id < ? ORDER BY id DESC LIMIT 1");
$prev->execute([$log_id]);
$prev_id = $prev->fetchColumn();

$next = $pdo->prepare("SELECT id FROM audit_logs WHERE id > ? ORDER BY id ASC LIMIT 1");
$next->execute([$log_id]);
$next_id = $next->fetchColumn();

$page_title = 'Audit Log Details';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-eye"></i> Audit Log Details</h1>
                <p class="text-muted">Detailed view of audit log entry #<?= $log_id ?></p>
            </div>
            <div>
                <?php if ($prev_id): ?>
                    <a href="view.php?id=<?= $prev_id ?>" class="btn btn-secondary">
                        <i class="bi bi-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>
                <?php if ($next_id): ?>
                    <a href="view.php?id=<?= $next_id ?>" class="btn btn-secondary">
                        Next <i class="bi bi-chevron-right"></i>
                    </a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Log Information</h5>
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Log ID</th>
                                <td>#<?= $log['id'] ?></td>
                            </tr>
                            <tr>
                                <th>Action</th>
                                <td>
                                    <span class="badge bg-<?= 
                                        strpos($log['action'], 'Delete') !== false ? 'danger' :
                                        (strpos($log['action'], 'Create') !== false ? 'success' :
                                        (strpos($log['action'], 'Update') !== false ? 'warning' :
                                        (strpos($log['action'], 'Login') !== false ? 'info' :
                                        (strpos($log['action'], 'Logout') !== false ? 'secondary' : 'primary'))) 
                                    ?>">
                                        <?= sanitize($log['action']) ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Description</th>
                                <td><?= nl2br(sanitize($log['description'] ?? 'N/A')) ?></td>
                            </tr>
                            <tr>
                                <th>IP Address</th>
                                <td><code><?= sanitize($log['ip_address'] ?? 'N/A') ?></code></td>
                            </tr>
                            <tr>
                                <th>User Agent</th>
                                <td><?= sanitize($log['user_agent'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Timestamp</th>
                                <td>
                                    <?= formatDate($log['timestamp']) ?>
                                    <br>
                                    <small class="text-muted"><?= timeAgo($log['timestamp']) ?></small>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h5>User Information</h5>
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">User ID</th>
                                <td>#<?= $log['user_id'] ?></td>
                            </tr>
                            <tr>
                                <th>Username</th>
                                <td><strong><?= sanitize($log['username']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>Full Name</th>
                                <td><?= sanitize($log['user_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td><?= sanitize($log['email'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Phone</th>
                                <td><?= sanitize($log['phone'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Role</th>
                                <td><?= sanitize($log['role_name']) ?></td>
                            </tr>
                        </table>
                        
                        <div class="mt-3">
                            <a href="../admin/users/edit.php?id=<?= $log['user_id'] ?>" class="btn btn-sm btn-info">
                                <i class="bi bi-person"></i> View User
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Logs -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="bi bi-link-45deg"></i> Related Logs</h5>
            </div>
            <div class="card-body">
                <?php
                // Get logs from same user and similar action
                $stmt = $pdo->prepare("
                    SELECT id, action, description, timestamp
                    FROM audit_logs
                    WHERE user_id = ? AND id != ?
                    ORDER BY timestamp DESC
                    LIMIT 10
                ");
                $stmt->execute([$log['user_id'], $log_id]);
                $related = $stmt->fetchAll();
                ?>
                
                <?php if (empty($related)): ?>
                    <p class="text-muted">No related logs found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>Timestamp</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($related as $rel): ?>
                                    <tr>
                                        <td>#<?= $rel['id'] ?></td>
                                        <td>
                                            <span class="badge bg-secondary"><?= sanitize($rel['action']) ?></span>
                                        </td>
                                        <td><?= sanitize(substr($rel['description'] ?? '', 0, 50)) ?></td>
                                        <td><?= formatDate($rel['timestamp']) ?></td>
                                        <td>
                                            <a href="view.php?id=<?= $rel['id'] ?>" class="btn btn-sm btn-info">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>