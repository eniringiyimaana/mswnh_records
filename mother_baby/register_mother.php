<?php
// mother_baby/register_mother.php
// Register a patient as a mother
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor']);

$page_title = 'Register Mother';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

$error = '';
$success = '';
$patient = null;
$search_results = [];

// Handle patient search
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $stmt = $pdo->prepare("
        SELECT p.*, 
               m.id as mother_id 
        FROM patients p
        LEFT JOIN mothers m ON p.id = m.patient_id
        WHERE (p.first_name LIKE ? OR p.last_name LIKE ? OR p.hospital_number LIKE ?)
        AND p.gender = 'Female'
        AND m.id IS NULL
        LIMIT 20
    ");
    $stmt->execute([$search, $search, $search]);
    $search_results = $stmt->fetchAll();
}

// Handle patient selection
if (isset($_GET['patient_id'])) {
    $patient_id = (int)$_GET['patient_id'];
    $stmt = $pdo->prepare("
        SELECT p.*, m.id as mother_id 
        FROM patients p
        LEFT JOIN mothers m ON p.id = m.patient_id
        WHERE p.id = ? AND p.gender = 'Female'
    ");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch();
    
    if (!$patient) {
        $error = 'Patient not found or already a mother.';
    } elseif ($patient['mother_id']) {
        $error = 'This patient is already registered as a mother.';
        redirect('view_mother.php?id=' . $patient['mother_id']);
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $patient_id = (int)$_POST['patient_id'];
        $edd = !empty($_POST['edd']) ? $_POST['edd'] : null;
        $actual_delivery = !empty($_POST['actual_delivery']) ? $_POST['actual_delivery'] : null;
        $delivery_type = sanitize($_POST['delivery_type'] ?? 'Unknown');
        $gravida = (int)($_POST['gravida'] ?? 0);
        $para = (int)($_POST['para'] ?? 0);
        $abortions = (int)($_POST['abortions'] ?? 0);
        $living_children = (int)($_POST['living_children'] ?? 0);
        $gestational_age = (int)($_POST['gestational_age'] ?? 0);
        $complications = sanitize($_POST['complications'] ?? '');
        $admission_date = !empty($_POST['admission_date']) ? $_POST['admission_date'] : null;
        $discharge_date = !empty($_POST['discharge_date']) ? $_POST['discharge_date'] : null;
        
        if (!$patient_id) {
            $error = 'Please select a patient.';
        } else {
            try {
                // Check if already a mother
                $check = $pdo->prepare("SELECT id FROM mothers WHERE patient_id = ?");
                $check->execute([$patient_id]);
                if ($check->fetch()) {
                    $error = 'This patient is already a mother.';
                } else {
                    // Insert into mothers table
                    $stmt = $pdo->prepare("
                        INSERT INTO mothers (
                            patient_id, expected_delivery_date, actual_delivery_date,
                            delivery_type, gravida, para, abortions, living_children,
                            gestational_age, delivery_complications,
                            admission_date, discharge_date
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $patient_id, $edd, $actual_delivery,
                        $delivery_type, $gravida, $para, $abortions, $living_children,
                        $gestational_age, $complications,
                        $admission_date, $discharge_date
                    ]);
                    
                    $mother_id = $pdo->lastInsertId();
                    
                    logAudit($_SESSION['user_id'], 'Register Mother', 
                        "Registered patient #$patient_id as mother #$mother_id");
                    
                    // Create notification
                    createNotification(
                        $_SESSION['user_id'],
                        "Patient successfully registered as a mother.",
                        "mother_baby/view_mother.php?id=$mother_id",
                        'success'
                    );
                    
                    $_SESSION['success'] = "Patient registered as a mother successfully!";
                    redirect('view_mother.php?id=' . $mother_id);
                }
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
                <h1><i class="bi bi-person-female me-2"></i> Register Mother</h1>
                <p class="text-muted">Register a female patient as a mother</p>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i> <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if ($patient): ?>
            <!-- Mother Registration Form -->
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5><i class="bi bi-person-check me-2"></i> Register Mother</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Patient:</strong> <?= sanitize($patient['first_name'] . ' ' . $patient['last_name']) ?>
                        <br>
                        <strong>Hospital #:</strong> <?= sanitize($patient['hospital_number']) ?>
                        <br>
                        <strong>DOB:</strong> <?= formatDate($patient['date_of_birth']) ?>
                        <br>
                        <strong>Phone:</strong> <?= sanitize($patient['phone'] ?? 'N/A') ?>
                    </div>
                    
                    <form method="post" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2">Pregnancy Information</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Expected Delivery Date (EDD)</label>
                                    <input type="date" name="edd" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Actual Delivery Date</label>
                                    <input type="date" name="actual_delivery" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Delivery Type</label>
                                    <select name="delivery_type" class="form-select">
                                        <option value="Unknown">Unknown</option>
                                        <option value="Normal">Normal</option>
                                        <option value="Caesarean">Caesarean</option>
                                        <option value="Assisted">Assisted</option>
                                        <option value="Vacuum">Vacuum</option>
                                        <option value="Forceps">Forceps</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Gestational Age (weeks)</label>
                                    <input type="number" name="gestational_age" class="form-control" min="0" max="42">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2">Obstetric History</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Gravida (Total pregnancies)</label>
                                    <input type="number" name="gravida" class="form-control" min="0" value="0">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Para (Live births)</label>
                                    <input type="number" name="para" class="form-control" min="0" value="0">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Abortions (Miscarriages)</label>
                                    <input type="number" name="abortions" class="form-control" min="0" value="0">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Living Children</label>
                                    <input type="number" name="living_children" class="form-control" min="0" value="0">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Admission Date</label>
                                    <input type="date" name="admission_date" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Discharge Date</label>
                                    <input type="date" name="discharge_date" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Delivery Complications</label>
                                    <input type="text" name="complications" class="form-control">
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Register as Mother
                            </button>
                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Search for Patient -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-search me-2"></i> Find Female Patient</h5>
                </div>
                <div class="card-body">
                    <form method="get" class="row g-3">
                        <div class="col-md-10">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Search by name or hospital number..." 
                                   value="<?= isset($_GET['search']) ? sanitize($_GET['search']) : '' ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search me-1"></i> Search
                            </button>
                        </div>
                    </form>
                    
                    <?php if (!empty($search_results)): ?>
                        <div class="table-responsive mt-3">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Hospital #</th>
                                        <th>Name</th>
                                        <th>DOB</th>
                                        <th>Phone</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($search_results as $result): ?>
                                        <tr>
                                            <td><?= sanitize($result['hospital_number']) ?></td>
                                            <td><?= sanitize($result['first_name'] . ' ' . $result['last_name']) ?></td>
                                            <td><?= formatDate($result['date_of_birth']) ?></td>
                                            <td><?= sanitize($result['phone'] ?? 'N/A') ?></td>
                                            <td>
                                                <a href="?patient_id=<?= $result['id'] ?>" class="btn btn-sm btn-success">
                                                    <i class="bi bi-check me-1"></i> Select
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif (isset($_GET['search']) && !empty($_GET['search'])): ?>
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle me-2"></i>
                            No female patients found. Either no patients match, or they are already registered as mothers.
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!isset($_GET['search'])): ?>
                        <div class="text-muted text-center mt-3">
                            <small>Search for a female patient to register as a mother.</small>
                        </div>
                    <?php endif; ?>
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