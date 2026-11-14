<?php
// mother_baby/view_mother.php - FIXED
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor']);

$mother_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$mother_id) {
    redirect('index.php');
}

// Get mother details - FIXED: include hospital_number
$stmt = $pdo->prepare("
    SELECT m.*, 
           p.id as patient_id, 
           p.first_name, 
           p.last_name, 
           p.hospital_number,
           p.phone, 
           p.address, 
           p.date_of_birth, 
           p.blood_group,
           p.national_id, 
           p.email, 
           p.next_of_kin
    FROM mothers m
    JOIN patients p ON m.patient_id = p.id
    WHERE m.id = ?
");
$stmt->execute([$mother_id]);
$mother = $stmt->fetch();

if (!$mother) {
    redirect('index.php');
}

// Get all babies for this mother
$stmt = $pdo->prepare("
    SELECT b.*, pf.file_number as file_number
    FROM babies b
    LEFT JOIN patient_files pf ON b.patient_file_id = pf.id
    WHERE b.mother_id = ?
    ORDER BY b.date_of_birth ASC
");
$stmt->execute([$mother_id]);
$babies = $stmt->fetchAll();

// Get mother's files
$stmt = $pdo->prepare("
    SELECT pf.* FROM patient_files pf
    WHERE pf.patient_id = ?
");
$stmt->execute([$mother['patient_id']]);
$files = $stmt->fetchAll();

$page_title = 'Mother Details';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-person-female me-2"></i> Mother Details</h1>
                <p class="text-muted"><?= sanitize($mother['first_name'] . ' ' . $mother['last_name']) ?></p>
            </div>
            <div>
                <a href="add_baby.php?mother_id=<?= $mother_id ?>" class="btn btn-success">
                    <i class="bi bi-plus-circle me-1"></i> Add Baby
                </a>
                <a href="link.php?mother_id=<?= $mother_id ?>" class="btn btn-primary">
                    <i class="bi bi-link-45deg me-1"></i> Link Baby
                </a>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Baby linked successfully!</div>
        <?php endif; ?>

        <div class="row">
            <!-- Mother Information -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-person me-2"></i> Personal Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>Name</th>
                                <td><strong><?= sanitize($mother['first_name'] . ' ' . $mother['last_name']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>Hospital #</th>
                                <td><?= sanitize($mother['hospital_number']) ?></td>
                            </tr>
                            <tr>
                                <th>Date of Birth</th>
                                <td><?= formatDate($mother['date_of_birth']) ?></td>
                            </tr>
                            <tr>
                                <th>Blood Group</th>
                                <td><?= $mother['blood_group'] ?? 'Unknown' ?></td>
                            </tr>
                            <tr>
                                <th>Phone</th>
                                <td><?= sanitize($mother['phone'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td><?= sanitize($mother['email'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Address</th>
                                <td><?= sanitize($mother['address'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Next of Kin</th>
                                <td><?= sanitize($mother['next_of_kin'] ?? 'N/A') ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Delivery Information -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-heart me-2"></i> Delivery Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>EDD</th>
                                <td><?= formatDate($mother['expected_delivery_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Actual Delivery</th>
                                <td><?= formatDate($mother['actual_delivery_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Delivery Type</th>
                                <td><?= $mother['delivery_type'] ?? 'Unknown' ?></td>
                            </tr>
                            <tr>
                                <th>Gravida</th>
                                <td><?= $mother['gravida'] ?? 0 ?></td>
                            </tr>
                            <tr>
                                <th>Para</th>
                                <td><?= $mother['para'] ?? 0 ?></td>
                            </tr>
                            <tr>
                                <th>Abortions</th>
                                <td><?= $mother['abortions'] ?? 0 ?></td>
                            </tr>
                            <tr>
                                <th>Living Children</th>
                                <td><?= $mother['living_children'] ?? 0 ?></td>
                            </tr>
                            <tr>
                                <th>Gestational Age</th>
                                <td><?= $mother['gestational_age'] ?? 'N/A' ?> weeks</td>
                            </tr>
                            <tr>
                                <th>Admission Date</th>
                                <td><?= formatDate($mother['admission_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Discharge Date</th>
                                <td><?= formatDate($mother['discharge_date']) ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Files & Summary -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-folder me-2"></i> Files & Summary</h5>
                    </div>
                    <div class="card-body">
                        <h6>Files</h6>
                        <?php if (empty($files)): ?>
                            <p class="text-muted">No files found</p>
                        <?php else: ?>
                            <ul class="list-unstyled">
                                <?php foreach ($files as $file): ?>
                                    <li>
                                        <i class="bi bi-file-earmark me-1"></i>
                                        <a href="../records/view_file.php?id=<?= $file['id'] ?>">
                                            <?= sanitize($file['file_number']) ?>
                                        </a>
                                        <span class="badge bg-secondary"><?= $file['status'] ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        
                        <hr>
                        <h6>Summary</h6>
                        <table class="table table-sm">
                            <tr>
                                <th>Total Babies</th>
                                <td><span class="badge bg-primary"><?= count($babies) ?></span></td>
                            </tr>
                            <tr>
                                <th>Male Babies</th>
                                <td>
                                    <?php 
                                    $male = array_filter($babies, function($b) { return $b['gender'] == 'Male'; });
                                    echo count($male);
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Female Babies</th>
                                <td>
                                    <?php 
                                    $female = array_filter($babies, function($b) { return $b['gender'] == 'Female'; });
                                    echo count($female);
                                    ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Babies List -->
        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-people me-2"></i> Babies (<?= count($babies) ?>)</h5>
                <a href="add_baby.php?mother_id=<?= $mother_id ?>" class="btn btn-sm btn-success">
                    <i class="bi bi-plus-circle me-1"></i> Add Baby
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($babies)): ?>
                    <p class="text-muted text-center py-3">No babies linked to this mother.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>DOB</th>
                                    <th>Gender</th>
                                    <th>Weight</th>
                                    <th>Apgar Scores</th>
                                    <th>File</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($babies as $baby): ?>
                                    <tr>
                                        <td>
                                            <strong><?= sanitize($baby['first_name'] . ' ' . $baby['last_name']) ?></strong>
                                        </td>
                                        <td><?= formatDate($baby['date_of_birth']) ?></td>
                                        <td><?= $baby['gender'] ?></td>
                                        <td><?= $baby['birth_weight'] ?? 'N/A' ?> kg</td>
                                        <td>
                                            <?php if ($baby['apgar_score_1min'] !== null): ?>
                                                1min: <?= $baby['apgar_score_1min'] ?>
                                                <?php if ($baby['apgar_score_5min'] !== null): ?>
                                                    , 5min: <?= $baby['apgar_score_5min'] ?>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($baby['file_number']): ?>
                                                <a href="../records/view_file.php?id=<?= $baby['patient_file_id'] ?>">
                                                    <?= sanitize($baby['file_number']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">No file</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="view_baby.php?id=<?= $baby['id'] ?>" class="btn btn-info">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="edit_baby.php?id=<?= $baby['id'] ?>" class="btn btn-warning">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Delivery Complications -->
        <?php if ($mother['delivery_complications']): ?>
            <div class="card mt-3">
                <div class="card-header bg-warning">
                    <h5><i class="bi bi-exclamation-triangle me-2"></i> Delivery Complications</h5>
                </div>
                <div class="card-body">
                    <?= nl2br(sanitize($mother['delivery_complications'])) ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>