<?php
// admin/users/delete.php
// Delete user account
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$user_id) {
    redirect('index.php');
}

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect('index.php');
}

// Prevent self-deletion
if ($user_id == $_SESSION['user_id']) {
    $_SESSION['error'] = "You cannot delete your own account.";
    redirect('index.php');
}

// Check if user has important records
$file_count = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE created_by_user_id = ?");
$file_count->execute([$user_id]);
$files_created = $file_count->fetchColumn();

$movement_count = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE moved_by_user_id = ?");
$movement_count->execute([$user_id]);
$movements_made = $movement_count->fetchColumn();

$request_count = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE requester_user_id = ?");
$request_count->execute([$user_id]);
$requests_made = $request_count->fetchColumn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        try {
            // Check if user has too many records before deletion
            $total_records = $files_created + $movements_made + $requests_made;
            
            if ($total_records > 0) {
                // Instead of deleting, deactivate the user
                $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
                $stmt->execute([$user_id]);
                
                logAudit($_SESSION['user_id'], 'Deactivate User', 
                    "Deactivated user: {$user['username']} (ID: $user_id) - Has $total_records records");
                
                $_SESSION['success'] = "User '{$user['username']}' has been deactivated (has existing records).";
            } else {
                // Delete user completely
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                
                logAudit($_SESSION['user_id'], 'Delete User', 
                    "Deleted user: {$user['username']} (ID: $user_id)");
                
                $_SESSION['success'] = "User '{$user['username']}' deleted successfully!";
            }
            
            redirect('index.php');
            
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$page_title = 'Delete User';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
include '../../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-trash"></i> Delete User</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Confirm Deletion</h5>
                    <p>Are you sure you want to delete the following user?</p>
                    
                    <table class="table table-bordered">
                        <tr>
                            <th width="200">User ID</th>
                            <td>#<?= $user['id'] ?></td>
                        </tr>
                        <tr>
                            <th>Username</th>
                            <td><strong><?= sanitize($user['username']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Full Name</th>
                            <td><?= sanitize($user['full_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td><?= sanitize($user['email'] ?? 'N/A') ?></td>
                        </tr>
                        <tr>
                            <th>Role</th>
                            <td><?= getUserRole($user['id']) ?></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td><?= $user['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>' ?></td>
                        </tr>
                        <tr>
                            <th>Files Created</th>
                            <td><?= number_format($files_created) ?></td>
                        </tr>
                        <tr>
                            <th>Movements Made</th>
                            <td><?= number_format($movements_made) ?></td>
                        </tr>
                        <tr>
                            <th>Requests Made</th>
                            <td><?= number_format($requests_made) ?></td>
                        </tr>
                        <tr>
                            <th>Last Login</th>
                            <td><?= $user['last_login'] ? formatDate($user['last_login']) : 'Never' ?></td>
                        </tr>
                        <tr>
                            <th>Created</th>
                            <td><?= formatDate($user['created_at']) ?></td>
                        </tr>
                    </table>
                    
                    <?php $total_records = $files_created + $movements_made + $requests_made; ?>
                    
                    <?php if ($total_records > 0): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            <strong>Note:</strong> This user has <?= number_format($total_records) ?> records in the system.
                            Instead of deleting, the account will be <strong>deactivated</strong> to preserve data integrity.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-circle"></i>
                            <strong>Warning:</strong> This action cannot be undone. The user will be permanently deleted.
                        </div>
                    <?php endif; ?>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> 
                            <?= $total_records > 0 ? 'Deactivate User' : 'Confirm Delete' ?>
                        </button>
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>