<?php
// admin/storage/shelves_add.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

// Get racks for dropdown
$racks = $pdo->query("SELECT id, rack_name FROM racks ORDER BY rack_name")->fetchAll();

$page_title = 'Add Shelf';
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
                INSERT INTO shelves (rack_id, shelf_name, shelf_code)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$rack_id, $shelf_name, $shelf_code]);
            
            logAudit($_SESSION['user_id'], 'Add Shelf', "Added shelf: $shelf_name");
            $success = 'Shelf added successfully!';
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-layers"></i> Add Shelf</h1>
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
                                        <option value="<?= $rack['id'] ?>"><?= sanitize($rack['rack_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Shelf Name *</label>
                                <input type="text" name="shelf_name" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Shelf Code *</label>
                                <input type="text" name="shelf_code" class="form-control" 
                                       placeholder="e.g., SH-01" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Add Shelf
                    </button>
                    <a href="shelves.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>