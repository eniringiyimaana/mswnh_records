<?php
// admin/storage/boxes_edit.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$box_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$box_id) redirect('boxes.php');

$stmt = $pdo->prepare("SELECT * FROM boxes WHERE id = ?");
$stmt->execute([$box_id]);
$box = $stmt->fetch();
if (!$box) redirect('boxes.php');

$page_title = 'Edit Box';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$drawers = $pdo->query("SELECT id, drawer_name FROM drawers ORDER BY drawer_name")->fetchAll();

$error = '';
$success = '';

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
            $stmt = $pdo->prepare("UPDATE boxes SET drawer_id = ?, box_name = ?, box_code = ? WHERE id = ?");
            $stmt->execute([$drawer_id, $box_name, $box_code, $box_id]);
            logAudit($_SESSION['user_id'], 'Edit Box', "Edited box #$box_id");
            $success = "Box updated successfully!";
        }
    }
}
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-archive me-2"></i> Edit Box</h1></div>
            <a href="boxes.php" class="btn btn-secondary"><i class="bi bi-arrow-left me-1"></i> Back</a>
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
                                <label class="form-label required">Drawer</label>
                                <select name="drawer_id" class="form-select" required>
                                    <?php foreach ($drawers as $drawer): ?>
                                        <option value="<?= $drawer['id'] ?>" <?= $box['drawer_id'] == $drawer['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($drawer['drawer_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Box Name</label>
                                <input type="text" name="box_name" class="form-control" value="<?= sanitize($box['box_name']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label required">Box Code</label>
                        <input type="text" name="box_code" class="form-control" value="<?= sanitize($box['box_code']) ?>" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Update Box</button>
                    <a href="boxes.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>