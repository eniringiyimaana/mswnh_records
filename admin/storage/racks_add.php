<?php
// admin/storage/racks_add.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

// Get cabinets for dropdown
$cabinets = $pdo->query("SELECT id, cabinet_name FROM cabinets ORDER BY cabinet_name")->fetchAll();

$page_title = 'Add Rack';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $cabinet_id = (int)$_POST['cabinet_id'];
        $rack_name = sanitize($_POST['rack_name']);
        $rack_code = sanitize($_POST['rack_code']);
        
        if (empty($cabinet_id) || empty($rack_name) || empty($rack_code)) {
            $error = 'All required fields must be filled.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO racks (cabinet_id, rack_name, rack_code)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$cabinet_id, $rack_name, $rack_code]);
            
            logAudit($_SESSION['user_id'], 'Add Rack', "Added rack: $rack_name");
            $success = 'Rack added successfully!';
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-grid"></i> Add Rack</h1>
            <a href="racks.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Racks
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
                                <label>Cabinet *</label>
                                <select name="cabinet_id" class="form-select" required>
                                    <option value="">Select Cabinet...</option>
                                    <?php foreach ($cabinets as $cabinet): ?>
                                        <option value="<?= $cabinet['id'] ?>"><?= sanitize($cabinet['cabinet_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Rack Name *</label>
                                <input type="text" name="rack_name" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Rack Code *</label>
                                <input type="text" name="rack_code" class="form-control" 
                                       placeholder="e.g., RACK-01" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Add Rack
                    </button>
                    <a href="racks.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>