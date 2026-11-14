<?php
// admin/storage/shelves_delete.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$shelf_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$shelf_id) {
    redirect('shelves.php');
}

// Get shelf details
$stmt = $pdo->prepare("SELECT * FROM shelves WHERE id = ?");
$stmt->execute([$shelf_id]);
$shelf = $stmt->fetch();

if (!$shelf) {
    redirect('shelves.php');
}

// Check if shelf has drawers
$stmt = $pdo->prepare("SELECT COUNT(*) FROM drawers WHERE shelf_id = ?");
$stmt->execute([$shelf_id]);
$drawer_count = $stmt->fetchColumn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        if ($drawer_count > 0) {
            $error = 'Cannot delete shelf with assigned drawers.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM shelves WHERE id = ?");
            $stmt->execute([$shelf_id]);
            
            logAudit($_SESSION['user_id'], 'Delete Shelf', "Deleted shelf #$shelf_id");
            
            $_SESSION['success'] = 'Shelf deleted successfully!';
            redirect('shelves.php');
        }
    }
}

$page_title = 'Delete Shelf';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-layers"></i> Delete Shelf</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Confirm Deletion</h5>
                    <p>Are you sure you want to delete the following shelf?</p>
                    
                    <table class="table">
                        <tr>
                            <th>Name</th>
                            <td><?= sanitize($shelf['shelf_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Code</th>
                            <td><?= sanitize($shelf['shelf_code']) ?></td>
                        </tr>
                        <tr>
                            <th>Drawers</th>
                            <td><?= $drawer_count ?></td>
                        </tr>
                    </table>
                    
                    <?php if ($drawer_count > 0): ?>
                        <p class="text-danger"><strong>Cannot delete:</strong> This shelf has <?= $drawer_count ?> drawers.</p>
                    <?php else: ?>
                        <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                    <?php endif; ?>
                </div>
                
                <?php if ($drawer_count == 0): ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Confirm Delete
                        </button>
                        <a href="shelves.php" class="btn btn-secondary">Cancel</a>
                    </form>
                <?php else: ?>
                    <a href="shelves.php" class="btn btn-secondary">Back to Shelves</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>