<?php
// barcode/index.php - Modern UI
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);
$page_title = 'Barcode Management';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
$files = $GLOBALS['pdo']->query("SELECT pf.id, pf.file_number, p.first_name, p.last_name FROM patient_files pf JOIN patients p ON pf.patient_id = p.id WHERE pf.status NOT IN ('Archived', 'Destroyed') LIMIT 50")->fetchAll();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-upc-scan me-2"></i> Barcode Management</h1></div>
            <a href="generate.php" class="btn btn-primary"><i class="bi bi-upc-scan me-1"></i> Generator</a>
        </div>
        <div class="card">
            <div class="card-header"><h5>Generate Barcode for File</h5></div>
            <div class="card-body">
                <form method="post" action="generate.php" target="_blank" class="row g-3">
                    <div class="col-md-8">
                        <select name="file_id" class="form-select" required>
                            <option value="">Select a file...</option>
                            <?php foreach ($files as $f): ?>
                                <option value="<?= $f['id'] ?>"><?= sanitize($f['file_number']) ?> - <?= sanitize($f['first_name'] . ' ' . $f['last_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="quantity" class="form-control" value="1" min="1" max="10">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success w-100"><i class="bi bi-printer me-1"></i> Print</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>