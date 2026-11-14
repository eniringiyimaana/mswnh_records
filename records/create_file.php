<?php
// records/create_file.php
// Create a new patient file
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$page_title = 'Create File';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
$error = '';
$patient = null;

// If patient_id is provided, get patient details
if ($patient_id) {
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch();
    
    if (!$patient) {
        $_SESSION['error'] = 'Patient not found.';
        redirect('index.php');
    }
    
    // Check if patient already has a file
    $stmt = $pdo->prepare("SELECT id FROM patient_files WHERE patient_id = ?");
    $stmt->execute([$patient_id]);
    if ($stmt->rowCount() > 0) {
        $_SESSION['error'] = 'This patient already has a file.';
        redirect('view_file.php?patient_id=' . $patient_id);
    }
}

// Get storage locations
$rooms = $pdo->query("SELECT id, room_name FROM storage_rooms WHERE is_active = 1 ORDER BY room_name")->fetchAll();
$cabinets = $pdo->query("SELECT id, cabinet_name FROM cabinets ORDER BY cabinet_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $patient_id = (int)$_POST['patient_id'];
        $file_type = sanitize($_POST['file_type'] ?? 'Medical');
        $location_room = !empty($_POST['location_room']) ? (int)$_POST['location_room'] : null;
        $location_cabinet = !empty($_POST['location_cabinet']) ? (int)$_POST['location_cabinet'] : null;
        
        if (!$patient_id) {
            $error = 'Patient ID required.';
        } else {
            try {
                // Generate file details
                $file_number = generateFileNumber();
                $barcode = 'BAR' . str_pad($patient_id, 8, '0', STR_PAD_LEFT);
                $qr_data = "Patient: File #$file_number, Patient ID: $patient_id";
                
                // Insert file
                $stmt = $pdo->prepare("
                    INSERT INTO patient_files (
                        patient_id, file_number, barcode, qr_code, file_type, status,
                        location_room_id, location_cabinet_id,
                        created_by_user_id
                    ) VALUES (?, ?, ?, ?, ?, 'Available', ?, ?, ?)
                ");
                $stmt->execute([
                    $patient_id,
                    $file_number,
                    $barcode,
                    $qr_data,
                    $file_type,
                    $location_room,
                    $location_cabinet,
                    $_SESSION['user_id']
                ]);
                
                $file_id = $pdo->lastInsertId();
                
                // Generate actual barcode image
                generateBarcode($file_number);
                generateQRCode($qr_data);
                
                logAudit($_SESSION['user_id'], 'Create File', 
                    "Created file #$file_number for patient #$patient_id");
                
                createNotification(
                    $_SESSION['user_id'],
                    "File $file_number created successfully for patient.",
                    "records/view_file.php?id=$file_id",
                    'success'
                );
                
                $_SESSION['success'] = "File created successfully! File number: $file_number";
                redirect('view_file.php?id=' . $file_id);
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-folder-plus"></i> Create File</h1>
                <p class="text-muted">Create a new patient file</p>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Files
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <?php if (!$patient): ?>
            <!-- Search for patient -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-search"></i> Select Patient</h5>
                </div>
                <div class="card-body">
                    <form method="get" class="row g-3">
                        <div class="col-md-10">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Search by patient name or hospital number..." 
                                   value="<?= $_GET['search'] ?? '' ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i> Search
                            </button>
                        </div>
                    </form>
                    
                    <?php if (isset($_GET['search']) && !empty($_GET['search'])): ?>
                        <?php
                        $search = '%' . $_GET['search'] . '%';
                        $stmt = $pdo->prepare("
                            SELECT p.*, pf.id as file_id 
                            FROM patients p
                            LEFT JOIN patient_files pf ON p.id = pf.patient_id
                            WHERE (p.first_name LIKE ? OR p.last_name LIKE ? OR p.hospital_number LIKE ?)
                            AND pf.id IS NULL
                            LIMIT 20
                        ");
                        $stmt->execute([$search, $search, $search]);
                        $patients = $stmt->fetchAll();
                        ?>
                        
                        <?php if (empty($patients)): ?>
                            <p class="text-muted mt-3">No patients without files found.</p>
                        <?php else: ?>
                            <div class="table-responsive mt-3">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Hospital #</th>
                                            <th>Name</th>
                                            <th>Gender</th>
                                            <th>Phone</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($patients as $p): ?>
                                            <tr>
                                                <td><?= sanitize($p['hospital_number']) ?></td>
                                                <td><?= sanitize($p['first_name'] . ' ' . $p['last_name']) ?></td>
                                                <td><?= $p['gender'] ?></td>
                                                <td><?= sanitize($p['phone'] ?? 'N/A') ?></td>
                                                <td>
                                                    <a href="?patient_id=<?= $p['id'] ?>" class="btn btn-sm btn-primary">
                                                        <i class="bi bi-check"></i> Select
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- Create file form -->
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5>Patient Selected</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Patient:</strong> <?= sanitize($patient['first_name'] . ' ' . $patient['last_name']) ?>
                        <br>
                        <strong>Hospital #:</strong> <?= sanitize($patient['hospital_number']) ?>
                        <br>
                        <strong>Gender:</strong> <?= $patient['gender'] ?>
                        <br>
                        <strong>DOB:</strong> <?= formatDate($patient['date_of_birth']) ?>
                    </div>
                    
                    <form method="post" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label required">File Type</label>
                                    <select name="file_type" class="form-select" required>
                                        <option value="Medical">Medical</option>
                                        <option value="Maternity">Maternity</option>
                                        <option value="Baby">Baby</option>
                                        <option value="General">General</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">File Number</label>
                                    <input type="text" class="form-control" value="<?= generateFileNumber() ?>" disabled>
                                    <div class="form-text">Will be generated automatically</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Storage Room</label>
                                    <select name="location_room" class="form-select">
                                        <option value="">Not Assigned</option>
                                        <?php foreach ($rooms as $room): ?>
                                            <option value="<?= $room['id'] ?>"><?= sanitize($room['room_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Cabinet</label>
                                    <select name="location_cabinet" class="form-select">
                                        <option value="">Not Assigned</option>
                                        <?php foreach ($cabinets as $cabinet): ?>
                                            <option value="<?= $cabinet['id'] ?>"><?= sanitize($cabinet['cabinet_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            <strong>File will be created with status "Available"</strong>
                            <br>
                            <small>Barcode and QR code will be generated automatically.</small>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Create File
                            </button>
                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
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