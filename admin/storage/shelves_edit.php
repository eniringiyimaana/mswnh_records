<?php
// admin/storage/shelves_edit.php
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

// Get racks
$racks = $pdo->query("SELECT id, rack_name FROM racks ORDER BY rack_name")->fetchAll();

$page_title = 'Edit Shelf';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $rack_id = (int)$_POST['rack_id'];
        $shelf_name = sanitize($_POST['shelf_name']);
        $shelf_code = sanitize($_POST['shelf_code']);
        
        if (empty($rack_id) || empty($shelf_name) || empty($shelf_code)) {
            $error = 'All required fields must be filled.';
        } else {
            $stmt = $pdo->prepare("
                UPDATE shelves 
                SET rack_id = ?, shelf_name = ?, shelf_code = ?
                WHERE id = ?
            ");
            $stmt->execute([$rack_id, $shelf_name, $shelf_code, $shelf_id]);
            
            logAudit($_SESSION['user_id'], 'Edit Shelf', "Edited shelf #$shelf_id");
            $success = 'Shelf updated successfully!';
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-layers"></i> Edit Shelf</h1>
            <a href="shelves.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Shelves
            </a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Rack *</label>
                                <select name="rack_id" class="form-select" required>
                                    <option value="">Select Rack...</option>
                                    <?php foreach ($racks as $rack): ?>
                                        <option value="<?= $rack['id'] ?>" <?= $shelf['rack_id'] == $rack['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($rack['rack_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Shelf Name *</label>
                                <input type="text" name="shelf_name" class="form-control" 
                                       value="<?= sanitize($shelf['shelf_name']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Shelf Code *</label>
                                <input type="text" name="shelf_code" class="form-control" 
                                       value="<?= sanitize($shelf['shelf_code']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Shelf
                    </button>
                    <a href="shelves.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>