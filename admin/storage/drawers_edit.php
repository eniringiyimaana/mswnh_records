<?php
// admin/storage/drawers_edit.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$drawer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$drawer_id) redirect('drawers.php');

$stmt = $pdo->prepare("SELECT * FROM drawers WHERE id = ?");
$stmt->execute([$drawer_id]);
$drawer = $stmt->fetch();
if (!$drawer) redirect('drawers.php');

$page_title = 'Edit Drawer';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$shelves = $pdo->query("SELECT id, shelf_name FROM shelves ORDER BY shelf_name")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $shelf_id = (int)$_POST['shelf_id'];
        $drawer_name = sanitize($_POST['drawer_name']);
        $drawer_code = sanitize($_POST['drawer_code']);
        
        if (empty($shelf_id) || empty($drawer_name) || empty($drawer_code)) {
            $error = 'All required fields must be filled.';
        } else {
            $stmt = $pdo->prepare("UPDATE drawers SET shelf_id = ?, drawer_name = ?, drawer_code = ? WHERE id = ?");
            $stmt->execute([$shelf_id, $drawer_name, $drawer_code, $drawer_id]);
            logAudit($_SESSION['user_id'], 'Edit Drawer', "Edited drawer #$drawer_id");
            $success = "Drawer updated successfully!";
        }
    }
}
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-box-seam me-2"></i> Edit Drawer</h1></div>
            <a href="drawers.php" class="btn btn-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
        </div>
        
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Shelf</label>
                                <select name="shelf_id" class="form-select" required>
                                    <?php foreach ($shelves as $shelf): ?>
                                        <option value="<?= $shelf['id'] ?>" <?= $drawer['shelf_id'] == $shelf['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($shelf['shelf_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Drawer Name</label>
                                <input type="text" name="drawer_name" class="form-control" value="<?= sanitize($drawer['drawer_name']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label required">Drawer Code</label>
                        <input type="text" name="drawer_code" class="form-control" value="<?= sanitize($drawer['drawer_code']) ?>" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Update Drawer</button>
                    <a href="drawers.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>