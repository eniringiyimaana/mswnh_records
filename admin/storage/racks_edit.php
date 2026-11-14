<?php
// admin/storage/racks_edit.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$rack_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$rack_id) {
    redirect('racks.php');
}

// Get rack details
$stmt = $pdo->prepare("SELECT * FROM racks WHERE id = ?");
$stmt->execute([$rack_id]);
$rack = $stmt->fetch();

if (!$rack) {
    redirect('racks.php');
}

// Get cabinets
$cabinets = $pdo->query("SELECT id, cabinet_name FROM cabinets ORDER BY cabinet_name")->fetchAll();

$page_title = 'Edit Rack';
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
                UPDATE racks 
                SET cabinet_id = ?, rack_name = ?, rack_code = ?
                WHERE id = ?
            ");
            $stmt->execute([$cabinet_id, $rack_name, $rack_code, $rack_id]);
            
            logAudit($_SESSION['user_id'], 'Edit Rack', "Edited rack #$rack_id");
            $success = 'Rack updated successfully!';
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-grid"></i> Edit Rack</h1>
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
                                        <option value="<?= $cabinet['id'] ?>" <?= $rack['cabinet_id'] == $cabinet['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($cabinet['cabinet_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Rack Name *</label>
                                <input type="text" name="rack_name" class="form-control" 
                                       value="<?= sanitize($rack['rack_name']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Rack Code *</label>
                                <input type="text" name="rack_code" class="form-control" 
                                       value="<?= sanitize($rack['rack_code']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Rack
                    </button>
                    <a href="racks.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>