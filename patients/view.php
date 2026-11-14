<?php
// patients/view.php - Complete Fixed Version
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Receptionist', 'Doctor', 'Nurse', 'Auditor']);

$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$patient_id) {
    redirect('index.php');
}

// Get patient details with file info
$stmt = $pdo->prepare("
    SELECT p.*, 
           pf.id as file_id,
           pf.file_number, 
           pf.status as file_status,
           pf.barcode, pf.qr_code,
           pf.location_room_id, pf.location_cabinet_id,
           pf.location_rack_id, pf.location_shelf_id,
           pf.location_drawer_id, pf.location_box_id
    FROM patients p
    LEFT JOIN patient_files pf ON p.id = pf.patient_id
    WHERE p.id = ?
");
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();

if (!$patient) {
    redirect('index.php');
}

// Check if patient is a mother - FIXED: Select all mother fields
$is_mother = $pdo->prepare("
    SELECT m.* 
    FROM mothers m 
    WHERE m.patient_id = ?
");
$is_mother->execute([$patient_id]);
$mother = $is_mother->fetch();

// Get babies if mother
$babies = [];
if ($mother) {
    $stmt = $pdo->prepare("
        SELECT b.*, pf.file_number as baby_file_number
        FROM babies b
        LEFT JOIN patient_files pf ON b.patient_file_id = pf.id
        WHERE b.mother_id = ?
        ORDER BY b.date_of_birth DESC
    ");
    $stmt->execute([$mother['id']]);
    $babies = $stmt->fetchAll();
}

// Get file movements
$movements = [];
if ($patient['file_id']) {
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
        LIMIT 10
    ");
    $stmt->execute([$patient['file_id']]);
    $movements = $stmt->fetchAll();
}

// Get file requests
$requests = [];
if ($patient['file_id']) {
    $stmt = $pdo->prepare("
        SELECT fr.*, 
               u.full_name as requester,
               d.dept_name as department
        FROM file_requests fr
        JOIN users u ON fr.requester_user_id = u.id
        JOIN departments d ON fr.department_id = d.id
        WHERE fr.file_id = ?
        ORDER BY fr.request_date DESC
        LIMIT 10
    ");
    $stmt->execute([$patient['file_id']]);
    $requests = $stmt->fetchAll();
}

// Generate barcode display
$barcode_html = '';
if ($patient['file_number']) {
    $barcode_html = displayBarcode($patient['file_number'], 200, 50);
}

$page_title = 'Patient Details';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-person me-2"></i> Patient Details</h1>
                <p class="text-muted"><?= sanitize($patient['first_name'] . ' ' . $patient['last_name']) ?></p>
            </div>
            <div>
                <?php if ($patient['file_id']): ?>
                    <a href="../records/view_file.php?id=<?= $patient['file_id'] ?>" class="btn btn-info">
                        <i class="bi bi-folder me-1"></i> View File
                    </a>
                    <a href="../records/print_label.php?file_id=<?= $patient['file_id'] ?>" class="btn btn-success">
                        <i class="bi bi-printer me-1"></i> Print Label
                    </a>
                <?php else: ?>
                    <a href="../records/create_file.php?patient_id=<?= $patient['id'] ?>" class="btn btn-primary">
                        <i class="bi bi-folder-plus me-1"></i> Create File
                    </a>
                <?php endif; ?>
                <a href="edit.php?id=<?= $patient['id'] ?>" class="btn btn-warning">
                    <i class="bi bi-pencil me-1"></i> Edit
                </a>
                <a href="print_card.php?id=<?= $patient['id'] ?>" class="btn btn-secondary" target="_blank">
                    <i class="bi bi-printer me-1"></i> Print Card
                </a>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <div class="row">
            <!-- Personal Information -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-person me-2"></i> Personal Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>Hospital #</th>
                                <td><strong><?= sanitize($patient['hospital_number']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>Name</th>
                                <td><?= sanitize($patient['first_name'] . ' ' . $patient['last_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Gender</th>
                                <td><?= $patient['gender'] ?></td>
                            </tr>
                            <tr>
                                <th>Date of Birth</th>
                                <td><?= formatDate($patient['date_of_birth']) ?> (<?= formatAge($patient['date_of_birth']) ?>)</td>
                            </tr>
                            <tr>
                                <th>Blood Group</th>
                                <td><?= $patient['blood_group'] ?? 'Unknown' ?></td>
                            </tr>
                            <tr>
                                <th>Phone</th>
                                <td><?= sanitize($patient['phone'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td><?= sanitize($patient['email'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td><?= sanitize($patient['address'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Registration Date</th>
                                <td><?= formatDate($patient['registration_date']) ?></td>
                            </tr>
                            <?php if ($patient['national_id']): ?>
                                <tr>
                                    <th>National ID</th>
                                    <td><?= sanitize($patient['national_id']) ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php if ($patient['passport_number']): ?>
                                <tr>
                                    <th>Passport</th>
                                    <td><?= sanitize($patient['passport_number']) ?></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Next of Kin & Insurance -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-people me-2"></i> Next of Kin</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>Name</th>
                                <td><?= sanitize($patient['next_of_kin'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Phone</th>
                                <td><?= sanitize($patient['next_of_kin_phone'] ?? 'N/A') ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="bi bi-file-medical me-2"></i> Insurance</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>Provider</th>
                                <td><?= sanitize($patient['insurance_provider'] ?? 'None') ?></td>
                            </tr>
                            <tr>
                                <th>Number</th>
                                <td><?= sanitize($patient['insurance_number'] ?? 'N/A') ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <?php if ($patient['allergies']): ?>
                    <div class="card mt-3">
                        <div class="card-header bg-danger text-white">
                            <h5><i class="bi bi-exclamation-triangle me-2"></i> Allergies</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-danger"><strong><?= sanitize($patient['allergies']) ?></strong></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- File & Status -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-folder me-2"></i> File Information</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($patient['file_id']): ?>
                            <table class="table table-sm">
                                <tr>
                                    <th>File Number</th>
                                    <td><strong><?= sanitize($patient['file_number']) ?></strong></td>
                                </tr>
                                <tr>
                                    <th>Status</th>
                                    <td><?= getStatusBadge($patient['file_status']) ?></td>
                                </tr>
                                <tr>
                                    <th>Location</th>
                                    <td><?= getFileLocation($patient) ?></td>
                                </tr>
                                <?php if ($patient['barcode']): ?>
                                    <tr>
                                        <th>Barcode</th>
                                        <td>
                                            <?php if ($barcode_html): ?>
                                                <?= $barcode_html ?>
                                            <?php else: ?>
                                                <span class="text-muted"><?= sanitize($patient['barcode']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <tr>
                                    <th>Created</th>
                                    <td><?= formatDate($patient['created_at']) ?></td>
                                </tr>
                            </table>
                            <div class="d-flex gap-2">
                                <a href="../records/view_file.php?id=<?= $patient['file_id'] ?>" class="btn btn-sm btn-info">
                                    <i class="bi bi-eye me-1"></i> View File
                                </a>
                                <a href="../records/print_label.php?file_id=<?= $patient['file_id'] ?>" class="btn btn-sm btn-success">
                                    <i class="bi bi-printer me-1"></i> Print Label
                                </a>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No file created for this patient</p>
                            <a href="../records/create_file.php?patient_id=<?= $patient['id'] ?>" class="btn btn-primary btn-sm">
                                <i class="bi bi-folder-plus me-1"></i> Create File
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($mother): ?>
                    <div class="card mt-3">
                        <div class="card-header bg-pink" style="background-color: #ff69b4; color: white;">
                            <h5><i class="bi bi-heart me-2"></i> Mother Information</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm">
                                <tr>
                                    <th>EDD</th>
                                    <td><?= formatDate($mother['expected_delivery_date'] ?? null) ?></td>
                                </tr>
                                <tr>
                                    <th>Actual Delivery</th>
                                    <td><?= formatDate($mother['actual_delivery_date'] ?? null) ?></td>
                                </tr>
                                <tr>
                                    <th>Delivery Type</th>
                                    <td><?= $mother['delivery_type'] ?? 'Unknown' ?></td>
                                </tr>
                                <tr>
                                    <th>Gravida/Para</th>
                                    <td><?= $mother['gravida'] ?? 0 ?>/<?= $mother['para'] ?? 0 ?></td>
                                </tr>
                                <tr>
                                    <th>Living Children</th>
                                    <td><?= $mother['living_children'] ?? 0 ?></td>
                                </tr>
                            </table>
                            
                            <?php if (!empty($babies)): ?>
                                <h6 class="mt-3">Babies (<?= count($babies) ?>)</h6>
                                <div class="list-group">
                                    <?php foreach ($babies as $baby): ?>
                                        <a href="../mother_baby/view_baby.php?id=<?= $baby['id'] ?>" 
                                           class="list-group-item list-group-item-action">
                                            <div class="d-flex justify-content-between">
                                                <span><?= sanitize($baby['first_name'] . ' ' . $baby['last_name']) ?></span>
                                                <span class="badge bg-primary"><?= $baby['gender'] ?></span>
                                            </div>
                                            <small>DOB: <?= formatDate($baby['date_of_birth']) ?></small>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Movements -->
        <?php if (!empty($movements)): ?>
            <div class="card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="bi bi-arrow-left-right me-2"></i> Recent File Movements</h5>
                    <?php if ($patient['file_id']): ?>
                        <a href="../file_tracking/movements.php?file_id=<?= $patient['file_id'] ?>" class="btn btn-sm btn-primary">
                            View All
                        </a>
                    <?php endif; ?>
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
                                        <td><?= getStatusBadge($move['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Recent Requests -->
        <?php if (!empty($requests)): ?>
            <div class="card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="bi bi-clipboard-check me-2"></i> Recent File Requests</h5>
                    <?php if ($patient['file_id']): ?>
                        <a href="../file_tracking/requests.php?file_id=<?= $patient['file_id'] ?>" class="btn btn-sm btn-primary">
                            View All
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Requester</th>
                                    <th>Department</th>
                                    <th>Request Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $req): ?>
                                    <tr>
                                        <td><?= sanitize($req['requester']) ?></td>
                                        <td><?= sanitize($req['department']) ?></td>
                                        <td><?= formatDate($req['request_date']) ?></td>
                                        <td><?= getStatusBadge($req['status']) ?></td>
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