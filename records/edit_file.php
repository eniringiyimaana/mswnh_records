<?php
// records/edit_file.php
// Edit file details
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$file_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$file_id) {
    redirect('index.php');
}

// Get file details - FIXED: JOIN with patients to get patient info
$stmt = $pdo->prepare("
    SELECT pf.*, 
           p.id as patient_id, p.first_name, p.last_name, p.hospital_number
    FROM patient_files pf
    JOIN patients p ON pf.patient_id = p.id
    WHERE pf.id = ?
");
$stmt->execute([$file_id]);
$file = $stmt->fetch();

if (!$file) {
    redirect('index.php');
}

$page_title = 'Edit File';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

// Get storage locations
$rooms = $pdo->query("SELECT id, room_name FROM storage_rooms WHERE is_active = 1 ORDER BY room_name")->fetchAll();
$cabinets = $pdo->query("SELECT id, cabinet_name FROM cabinets ORDER BY cabinet_name")->fetchAll();
$racks = $pdo->query("SELECT id, rack_name FROM racks ORDER BY rack_name")->fetchAll();
$shelves = $pdo->query("SELECT id, shelf_name FROM shelves ORDER BY shelf_name")->fetchAll();
$drawers = $pdo->query("SELECT id, drawer_name FROM drawers ORDER BY drawer_name")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $status = sanitize($_POST['status']);
        $file_type = sanitize($_POST['file_type']);
        $location_room = !empty($_POST['location_room']) ? (int)$_POST['location_room'] : null;
        $location_cabinet = !empty($_POST['location_cabinet']) ? (int)$_POST['location_cabinet'] : null;
        $location_rack = !empty($_POST['location_rack']) ? (int)$_POST['location_rack'] : null;
        $location_shelf = !empty($_POST['location_shelf']) ? (int)$_POST['location_shelf'] : null;
        $location_drawer = !empty($_POST['location_drawer']) ? (int)$_POST['location_drawer'] : null;
        
        try {
            $stmt = $pdo->prepare("
                UPDATE patient_files SET
                    status = ?,
                    file_type = ?,
                    location_room_id = ?,
                    location_cabinet_id = ?,
                    location_rack_id = ?,
                    location_shelf_id = ?,
                    location_drawer_id = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $status, $file_type, 
                $location_room, $location_cabinet, 
                $location_rack, $location_shelf,
                $location_drawer,
                $file_id
            ]);
            
            logAudit($_SESSION['user_id'], 'Edit File', 
                "Updated file #$file_id status to $status");
            
            $success = "File updated successfully!";
            
            // Refresh file data
            $stmt = $pdo->prepare("
                SELECT pf.*, 
                       p.id as patient_id, p.first_name, p.last_name, p.hospital_number
                FROM patient_files pf
                JOIN patients p ON pf.patient_id = p.id
                WHERE pf.id = ?
            ");
            $stmt->execute([$file_id]);
            $file = $stmt->fetch();
            
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-pencil me-2"></i> Edit File</h1>
                <p class="text-muted"><?= sanitize($file['file_number']) ?> - <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?></p>
            </div>
            <a href="view_file.php?id=<?= $file_id ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to File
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
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">File Number</label>
                                <input type="text" class="form-control" value="<?= sanitize($file['file_number']) ?>" disabled>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">File Type</label>
                                <select name="file_type" class="form-select" required>
                                    <option value="Medical" <?= $file['file_type'] == 'Medical' ? 'selected' : '' ?>>Medical</option>
                                    <option value="Maternity" <?= $file['file_type'] == 'Maternity' ? 'selected' : '' ?>>Maternity</option>
                                    <option value="Baby" <?= $file['file_type'] == 'Baby' ? 'selected' : '' ?>>Baby</option>
                                    <option value="General" <?= $file['file_type'] == 'General' ? 'selected' : '' ?>>General</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="Available" <?= $file['status'] == 'Available' ? 'selected' : '' ?>>Available</option>
                                    <option value="Requested" <?= $file['status'] == 'Requested' ? 'selected' : '' ?>>Requested</option>
                                    <option value="In Transit" <?= $file['status'] == 'In Transit' ? 'selected' : '' ?>>In Transit</option>
                                    <option value="Checked Out" <?= $file['status'] == 'Checked Out' ? 'selected' : '' ?>>Checked Out</option>
                                    <option value="Missing" <?= $file['status'] == 'Missing' ? 'selected' : '' ?>>Missing</option>
                                    <option value="Archived" <?= $file['status'] == 'Archived' ? 'selected' : '' ?>>Archived</option>
                                    <option value="Destroyed" <?= $file['status'] == 'Destroyed' ? 'selected' : '' ?>>Destroyed</option>
                                </select>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong>Patient:</strong> <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?>
                                <br>
                                <strong>Hospital #:</strong> <?= sanitize($file['hospital_number']) ?>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Storage Room</label>
                                <select name="location_room" class="form-select">
                                    <option value="">Not Assigned</option>
                                    <?php foreach ($rooms as $room): ?>
                                        <option value="<?= $room['id'] ?>" <?= ($file['location_room_id'] ?? '') == $room['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($room['room_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Cabinet</label>
                                <select name="location_cabinet" class="form-select">
                                    <option value="">Not Assigned</option>
                                    <?php foreach ($cabinets as $cabinet): ?>
                                        <option value="<?= $cabinet['id'] ?>" <?= ($file['location_cabinet_id'] ?? '') == $cabinet['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($cabinet['cabinet_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Rack</label>
                                <select name="location_rack" class="form-select">
                                    <option value="">Not Assigned</option>
                                    <?php foreach ($racks as $rack): ?>
                                        <option value="<?= $rack['id'] ?>" <?= ($file['location_rack_id'] ?? '') == $rack['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($rack['rack_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Shelf</label>
                                <select name="location_shelf" class="form-select">
                                    <option value="">Not Assigned</option>
                                    <?php foreach ($shelves as $shelf): ?>
                                        <option value="<?= $shelf['id'] ?>" <?= ($file['location_shelf_id'] ?? '') == $shelf['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($shelf['shelf_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Drawer</label>
                                <select name="location_drawer" class="form-select">
                                    <option value="">Not Assigned</option>
                                    <?php foreach ($drawers as $drawer): ?>
                                        <option value="<?= $drawer['id'] ?>" <?= ($file['location_drawer_id'] ?? '') == $drawer['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($drawer['drawer_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Update File</button>
                        <a href="view_file.php?id=<?= $file_id ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.required::after {
    content: " *";
    color: #dc3545;
    font-weight: bold;
}
</style>

<?php include '../includes/footer.php'; ?>