<?php
// admin/storage/drawers_add.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'Add Drawer';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$shelves = $pdo->query("SELECT id, shelf_name FROM shelves ORDER BY shelf_name")->fetchAll();
$error = '';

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
            $stmt = $pdo->prepare("INSERT INTO drawers (shelf_id, drawer_name, drawer_code) VALUES (?, ?, ?)");
            $stmt->execute([$shelf_id, $drawer_name, $drawer_code]);
            logAudit($_SESSION['user_id'], 'Add Drawer', "Added drawer: $drawer_name");
            $_SESSION['success'] = "Drawer added successfully!";
            redirect('drawers.php');
        }
    }
}
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-box-seam me-2"></i> Add Drawer</h1></div>
            <a href="drawers.php" class="btn btn-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
        </div>
        
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Shelf</label>
                                <select name="shelf_id" class="form-select" required>
                                    <option value="">Select Shelf...</option>
                                    <?php foreach ($shelves as $shelf): ?>
                                        <option value="<?= $shelf['id'] ?>"><?= sanitize($shelf['shelf_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Drawer Name</label>
                                <input type="text" name="drawer_name" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label required">Drawer Code</label>
                        <input type="text" name="drawer_code" class="form-control" placeholder="e.g., DRW-01" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Add Drawer</button>
                    <a href="drawers.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>