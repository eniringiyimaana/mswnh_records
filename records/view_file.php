<?php
// records/view_file.php
// View file details with movements and requests history
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor', 'Nurse', 'Auditor']);

$file_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$file_id) {
    redirect('index.php');
}

// Get file details
$stmt = $pdo->prepare("
    SELECT pf.*, 
           p.id as patient_id, p.first_name, p.last_name, p.hospital_number,
           p.phone, p.date_of_birth, p.gender, p.blood_group,
           p.national_id, p.address,
           u.full_name as created_by
    FROM patient_files pf
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u ON pf.created_by_user_id = u.id
    WHERE pf.id = ?
");
$stmt->execute([$file_id]);
$file = $stmt->fetch();

if (!$file) {
    redirect('index.php');
}

// Get movements
$stmt = $pdo->prepare("
    SELECT fm.*, 
           d1.dept_name as from_dept, 
           d2.dept_name as to_dept,
           u.full_name as moved_by
    FROM file_movements fm
    LEFT JOIN departments d1 ON fm.from_department_id = d1.id
    LEFT JOIN departments d2 ON fm.to_department_id = d2.id
    JOIN users u ON fm.moved_by_user_id = u.id
    WHERE fm.file_id = ?
    ORDER BY fm.movement_date DESC
");
$stmt->execute([$file_id]);
$movements = $stmt->fetchAll();

// Get requests
$stmt = $pdo->prepare("
    SELECT fr.*, 
           u.full_name as requester, 
           d.dept_name as department,
           u2.full_name as approver
    FROM file_requests fr
    JOIN users u ON fr.requester_user_id = u.id
    JOIN departments d ON fr.department_id = d.id
    LEFT JOIN users u2 ON fr.approver_user_id = u2.id
    WHERE fr.file_id = ?
    ORDER BY fr.request_date DESC
");
$stmt->execute([$file_id]);
$requests = $stmt->fetchAll();

// Check if file is archived
$is_archived = $pdo->prepare("SELECT id FROM archives WHERE file_id = ? AND destroyed = 0");
$is_archived->execute([$file_id]);
$archived = $is_archived->fetch();

// ============================================
// UPDATED: Use displayBarcode() function (HTML/CSS - No GD required)
// ============================================
$barcode_html = '';
if ($file['file_number']) {
    $barcode_html = displayBarcode($file['file_number'], 250, 60);
}

// Get QR code display
$qr_data = "Patient: {$file['first_name']} {$file['last_name']}\n";
$qr_data .= "Hospital: {$file['hospital_number']}\n";
$qr_data .= "File: {$file['file_number']}";
$qr_html = displayQRCode($qr_data, 180);

$page_title = 'File Details';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-folder me-2"></i> File Details</h1>
                <p class="text-muted"><?= sanitize($file['file_number']) ?> - <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?></p>
            </div>
            <div>
                <a href="edit_file.php?id=<?= $file_id ?>" class="btn btn-warning">
                    <i class="bi bi-pencil me-1"></i> Edit
                </a>
                <a href="print_label.php?file_id=<?= $file_id ?>" class="btn btn-success" target="_blank">
                    <i class="bi bi-printer me-1"></i> Print Label
                </a>
                <a href="generate_barcode.php?file_id=<?= $file_id ?>" class="btn btn-primary">
                    <i class="bi bi-upc-scan me-1"></i> Barcode/QR
                </a>
                <a href="../file_tracking/movements_add.php?file_id=<?= $file_id ?>" class="btn btn-info">
                    <i class="bi bi-arrow-left-right me-1"></i> Track Movement
                </a>
                <?php if ($file['status'] != 'Archived' && $file['status'] != 'Destroyed'): ?>
                    <a href="../archive/archive_file.php?file_id=<?= $file_id ?>" class="btn btn-secondary">
                        <i class="bi bi-archive me-1"></i> Archive
                    </a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <div class="row">
            <!-- File Information -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-folder me-2"></i> File Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>File Number</th>
                                <td><strong><?= sanitize($file['file_number']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>File Type</th>
                                <td><?= $file['file_type'] ?></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><?= getStatusBadge($file['status']) ?></td>
                            </tr>
                            <tr>
                                <th>Barcode</th>
                                <td>
                                    <?php if ($barcode_html): ?>
                                        <?= $barcode_html ?>
                                    <?php else: ?>
                                        <span class="text-muted"><?= sanitize($file['barcode']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>QR Code</th>
                                <td>
                                    <?php if ($qr_html): ?>
                                        <?= $qr_html ?>
                                    <?php else: ?>
                                        <span class="text-muted">No QR Code</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Location</th>
                                <td><?= getFileLocation($file) ?></td>
                            </tr>
                            <tr>
                                <th>Created By</th>
                                <td><?= sanitize($file['created_by']) ?></td>
                            </tr>
                            <tr>
                                <th>Created Date</th>
                                <td><?= formatDate($file['created_at']) ?></td>
                            </tr>
                            <tr>
                                <th>Last Updated</th>
                                <td><?= formatDate($file['updated_at']) ?></td>
                            </tr>
                            <?php if ($archived): ?>
                                <tr>
                                    <th>Archived</th>
                                    <td><span class="badge bg-secondary">Yes</span></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Patient Information -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-person me-2"></i> Patient Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>Name</th>
                                <td>
                                    <a href="../patients/view.php?id=<?= $file['patient_id'] ?>">
                                        <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <th>Hospital #</th>
                                <td><?= sanitize($file['hospital_number']) ?></td>
                            </tr>
                            <tr>
                                <th>Gender</th>
                                <td><?= $file['gender'] ?></td>
                            </tr>
                            <tr>
                                <th>Date of Birth</th>
                                <td><?= formatDate($file['date_of_birth']) ?> (<?= formatAge($file['date_of_birth']) ?>)</td>
                            </tr>
                            <tr>
                                <th>Blood Group</th>
                                <td><?= $file['blood_group'] ?? 'Unknown' ?></td>
                            </tr>
                            <tr>
                                <th>Phone</th>
                                <td><?= sanitize($file['phone'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>National ID</th>
                                <td><?= sanitize($file['national_id'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td><?= sanitize($file['address'] ?? 'N/A') ?></td>
                            </tr>
                        </table>
                        <a href="../patients/view.php?id=<?= $file['patient_id'] ?>" class="btn btn-sm btn-info">
                            <i class="bi bi-person me-1"></i> View Patient
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-lightning me-2"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="../patients/view.php?id=<?= $file['patient_id'] ?>" class="btn btn-outline-info">
                                <i class="bi bi-person me-1"></i> View Patient
                            </a>
                            <a href="../file_tracking/request_file.php?file_id=<?= $file_id ?>" class="btn btn-outline-primary">
                                <i class="bi bi-clipboard-plus me-1"></i> Request File
                            </a>
                            <a href="../file_tracking/movements_add.php?file_id=<?= $file_id ?>" class="btn btn-outline-success">
                                <i class="bi bi-arrow-left-right me-1"></i> Record Movement
                            </a>
                            <a href="print_label.php?file_id=<?= $file_id ?>" class="btn btn-outline-secondary" target="_blank">
                                <i class="bi bi-printer me-1"></i> Print Label
                            </a>
                            <a href="generate_barcode.php?file_id=<?= $file_id ?>" class="btn btn-outline-primary">
                                <i class="bi bi-upc-scan me-1"></i> Generate Barcode/QR
                            </a>
                            <?php if ($file['status'] != 'Archived' && $file['status'] != 'Destroyed'): ?>
                                <a href="../archive/archive_file.php?file_id=<?= $file_id ?>" class="btn btn-outline-secondary">
                                    <i class="bi bi-archive me-1"></i> Archive File
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Movements -->
        <?php if (!empty($movements)): ?>
            <div class="card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="bi bi-arrow-left-right me-2"></i> Movement History</h5>
                    <a href="../file_tracking/movements.php?file_id=<?= $file_id ?>" class="btn btn-sm btn-primary">
                        View All
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Moved By</th>
                                    <th>Date</th>
                                    <th>Expected Return</th>
                                    <th>Actual Return</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($movements as $move): ?>
                                    <tr>
                                        <td><?= sanitize($move['from_dept'] ?? 'N/A') ?></td>
                                        <td><?= sanitize($move['to_dept']) ?></td>
                                        <td><?= sanitize($move['moved_by']) ?></td>
                                        <td><?= formatDate($move['movement_date']) ?></td>
                                        <td><?= formatDate($move['expected_return_date']) ?></td>
                                        <td><?= formatDate($move['actual_return_date']) ?></td>
                                        <td><?= getStatusBadge($move['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Requests -->
        <?php if (!empty($requests)): ?>
            <div class="card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="bi bi-clipboard-check me-2"></i> Request History</h5>
                    <a href="../file_tracking/requests.php?file_id=<?= $file_id ?>" class="btn btn-sm btn-primary">
                        View All
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Requester</th>
                                    <th>Department</th>
                                    <th>Request Date</th>
                                    <th>Expected Return</th>
                                    <th>Status</th>
                                    <th>Approved By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $req): ?>
                                    <tr>
                                        <td><?= sanitize($req['requester']) ?></td>
                                        <td><?= sanitize($req['department']) ?></td>
                                        <td><?= formatDate($req['request_date']) ?></td>
                                        <td><?= formatDate($req['expected_return_date']) ?></td>
                                        <td><?= getStatusBadge($req['status']) ?></td>
                                        <td><?= sanitize($req['approver'] ?? 'N/A') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>