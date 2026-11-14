<?php
// admin/storage/drawers_delete.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$drawer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$drawer_id) redirect('drawers.php');

$stmt = $pdo->prepare("SELECT * FROM drawers WHERE id = ?");
$stmt->execute([$drawer_id]);
$drawer = $stmt->fetch();
if (!$drawer) redirect('drawers.php');

$stmt = $pdo->prepare("SELECT COUNT(*) FROM boxes WHERE drawer_id = ?");
$stmt->execute([$drawer_id]);
$box_count = $stmt->fetchColumn();

$page_title = 'Delete Drawer';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    if ($box_count > 0) {
        $error = 'Cannot delete drawer with assigned boxes.';
    } else {
        $stmt = $pdo->prepare("DELETE FROM drawers WHERE id = ?");
        $stmt->execute([$drawer_id]);
        logAudit($_SESSION['user_id'], 'Delete Drawer', "Deleted drawer #$drawer_id");
        $_SESSION['success'] = "Drawer deleted successfully!";
        redirect('drawers.php');
    }
}
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header"><h1><i class="bi bi-trash me-2"></i> Delete Drawer</h1></div>
        
        <div class="card">
            <div class="card-header bg-danger text-white"><h5><i class="bi bi-exclamation-triangle me-2"></i> Confirm Deletion</h5></div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php else: ?>
                    <p>Are you sure you want to delete this drawer?</p>
                    <div class="alert alert-warning">
                        <table class="table table-bordered">
                            <tr><th>Name</th><td><strong><?= sanitize($drawer['drawer_name']) ?></strong></td></tr>
                            <tr><th>Code</th><td><?= sanitize($drawer['drawer_code']) ?></td></tr>
                            <tr><th>Boxes</th><td><?= $box_count ?></td></tr>
                        </table>
                        <?php if ($box_count > 0): ?>
                            <p class="text-danger"><strong>Cannot delete:</strong> This drawer has <?= $box_count ?> boxes.</p>
                        <?php else: ?>
                            <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($box_count == 0): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> Confirm Delete</button>
                            <a href="drawers.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    <?php else: ?>
                        <a href="drawers.php" class="btn btn-secondary">Back</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>