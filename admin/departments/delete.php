<?php
// admin/departments/delete.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$dept_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$dept_id) {
    redirect('index.php');
}

// Get department details
$stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
$stmt->execute([$dept_id]);
$department = $stmt->fetch();

if (!$department) {
    redirect('index.php');
}

// Check if department has users
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE department_id = ?");
$stmt->execute([$dept_id]);
$user_count = $stmt->fetchColumn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        if ($user_count > 0) {
            $error = 'Cannot delete department with assigned users.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
            $stmt->execute([$dept_id]);
            
            logAudit($_SESSION['user_id'], 'Delete Department', "Deleted department #$dept_id");
            
            $_SESSION['success'] = 'Department deleted successfully!';
            redirect('index.php');
        }
    }
}

$page_title = 'Delete Department';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-building"></i> Delete Department</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Confirm Deletion</h5>
                    <p>Are you sure you want to delete the following department?</p>
                    
                    <table class="table">
                        <tr>
                            <th>Name</th>
                            <td><?= sanitize($department['dept_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Code</th>
                            <td><?= sanitize($department['dept_code']) ?></td>
                        </tr>
                        <tr>
                            <th>Users Assigned</th>
                            <td><?= $user_count ?></td>
                        </tr>
                    </table>
                    
                    <?php if ($user_count > 0): ?>
                        <p class="text-danger"><strong>Cannot delete:</strong> This department has <?= $user_count ?> assigned users.</p>
                    <?php else: ?>
                        <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                    <?php endif; ?>
                </div>
                
                <?php if ($user_count == 0): ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Confirm Delete
                        </button>
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                    </form>
                <?php else: ?>
                    <a href="index.php" class="btn btn-secondary">Back to Departments</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>