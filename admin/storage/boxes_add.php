<?php
// admin/storage/boxes_add.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'Add Box';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$drawers = $pdo->query("SELECT id, drawer_name FROM drawers ORDER BY drawer_name")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $drawer_id = (int)$_POST['drawer_id'];
        $box_name = sanitize($_POST['box_name']);
        $box_code = sanitize($_POST['box_code']);
        
        if (empty($drawer_id) || empty($box_name) || empty($box_code)) {
            $error = 'All required fields must be filled.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO boxes (drawer_id, box_name, box_code) VALUES (?, ?, ?)");
            $stmt->execute([$drawer_id, $box_name, $box_code]);
            logAudit($_SESSION['user_id'], 'Add Box', "Added box: $box_name");
            $_SESSION['success'] = "Box added successfully!";
            redirect('boxes.php');
        }
    }
}
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-archive me-2"></i> Add Box</h1></div>
            <a href="boxes.php" class="btn btn-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
        </div>
        
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Drawer</label>
                                <select name="drawer_id" class="form-select" required>
                                    <option value="">Select Drawer...</option>
                                    <?php foreach ($drawers as $drawer): ?>
                                        <option value="<?= $drawer['id'] ?>"><?= sanitize($drawer['drawer_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Box Name</label>
                                <input type="text" name="box_name" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label required">Box Code</label>
                        <input type="text" name="box_code" class="form-control" placeholder="e.g., BOX-01" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Add Box</button>
                    <a href="boxes.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>