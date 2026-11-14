<?php
// admin/storage/boxes_delete.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$box_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$box_id) redirect('boxes.php');

$stmt = $pdo->prepare("SELECT * FROM boxes WHERE id = ?");
$stmt->execute([$box_id]);
$box = $stmt->fetch();
if (!$box) redirect('boxes.php');

$page_title = 'Delete Box';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $stmt = $pdo->prepare("DELETE FROM boxes WHERE id = ?");
    $stmt->execute([$box_id]);
    logAudit($_SESSION['user_id'], 'Delete Box', "Deleted box #$box_id");
    $_SESSION['success'] = "Box deleted successfully!";
    redirect('boxes.php');
}
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header"><h1><i class="bi bi-trash me-2"></i> Delete Box</h1></div>
        
        <div class="card">
            <div class="card-header bg-danger text-white"><h5><i class="bi bi-exclamation-triangle me-2"></i> Confirm Deletion</h5></div>
            <div class="card-body">
                <p>Are you sure you want to delete this box?</p>
                <div class="alert alert-warning">
                    <table class="table table-bordered">
                        <tr><th>Name</th><td><strong><?= sanitize($box['box_name']) ?></strong></td></tr>
                        <tr><th>Code</th><td><?= sanitize($box['box_code']) ?></td></tr>
                        <tr><th>Drawer</th><td><?= getStorageName('drawers', $box['drawer_id']) ?></td></tr>
                    </table>
                    <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                </div>
                
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> Confirm Delete</button>
                    <a href="boxes.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>