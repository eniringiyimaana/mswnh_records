<?php
// mother_baby/view_baby.php
// View baby details
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor']);

$baby_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$baby_id) {
    redirect('index.php');
}

// Get baby details
$stmt = $pdo->prepare("
    SELECT b.*, 
           m.id as mother_id, m.actual_delivery_date as mother_delivery_date,
           m.delivery_type as mother_delivery_type,
           p.id as mother_patient_id, p.first_name as mother_first_name, 
           p.last_name as mother_last_name, p.hospital_number as mother_hospital_number,
           pf.file_number as file_number
    FROM babies b
    LEFT JOIN mothers m ON b.mother_id = m.id
    LEFT JOIN patients p ON m.patient_id = p.id
    LEFT JOIN patient_files pf ON b.patient_file_id = pf.id
    WHERE b.id = ?
");
$stmt->execute([$baby_id]);
$baby = $stmt->fetch();

if (!$baby) {
    redirect('index.php');
}

// Get baby's patient file details if exists
if ($baby['patient_file_id']) {
    $stmt = $pdo->prepare("
        SELECT * FROM patient_files WHERE id = ?
    ");
    $stmt->execute([$baby['patient_file_id']]);
    $baby_file = $stmt->fetch();
}

$page_title = 'Baby Details';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-person"></i> Baby Details</h1>
                <p class="text-muted"><?= sanitize($baby['first_name'] . ' ' . $baby['last_name']) ?></p>
            </div>
            <div>
                <a href="edit_baby.php?id=<?= $baby_id ?>" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <?php if ($baby['mother_id']): ?>
                    <a href="view_mother.php?id=<?= $baby['mother_id'] ?>" class="btn btn-info">
                        <i class="bi bi-person-female"></i> View Mother
                    </a>
                <?php else: ?>
                    <a href="link.php?baby_id=<?= $baby_id ?>" class="btn btn-primary">
                        <i class="bi bi-link-45deg"></i> Link to Mother
                    </a>
                <?php endif; ?>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>

        <div class="row">
            <!-- Baby Information -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-person"></i> Baby Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <tr>
                                <th width="35%">Name</th>
                                <td><strong><?= sanitize($baby['first_name'] . ' ' . $baby['last_name']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>Gender</th>
                                <td><?= $baby['gender'] ?></td>
                            </tr>
                            <tr>
                                <th>Date of Birth</th>
                                <td><?= formatDate($baby['date_of_birth']) ?></td>
                            </tr>
                            <tr>
                                <th>Birth Weight</th>
                                <td><?= $baby['birth_weight'] ?? 'N/A' ?> kg</td>
                            </tr>
                            <tr>
                                <th>Birth Length</th>
                                <td><?= $baby['birth_length'] ?? 'N/A' ?> cm</td>
                            </tr>
                            <tr>
                                <th>Head Circumference</th>
                                <td><?= $baby['head_circumference'] ?? 'N/A' ?> cm</td>
                            </tr>
                            <tr>
                                <th>Delivery Method</th>
                                <td><?= $baby['delivery_method'] ?? 'N/A' ?></td>
                            </tr>
                            <tr>
                                <th>Baby Number</th>
                                <td><?= $baby['baby_number'] ?? 'N/A' ?></td>
                            </tr>
                            <tr>
                                <th>Birth Order</th>
                                <td><?= $baby['birth_order'] ?? 'N/A' ?></td>
                            </tr>
                            <tr>
                                <th>Condition at Birth</th>
                                <td><?= sanitize($baby['condition_at_birth'] ?? 'N/A') ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Apgar Scores & Mother Info -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-clipboard-check"></i> Apgar Scores</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <tr>
                                <th>1 Minute</th>
                                <td>
                                    <?php if ($baby['apgar_score_1min'] !== null): ?>
                                        <span class="badge bg-<?= 
                                            $baby['apgar_score_1min'] >= 7 ? 'success' :
                                            ($baby['apgar_score_1min'] >= 4 ? 'warning' : 'danger')
                                        ?>">
                                            <?= $baby['apgar_score_1min'] ?>
                                        </span>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>5 Minutes</th>
                                <td>
                                    <?php if ($baby['apgar_score_5min'] !== null): ?>
                                        <span class="badge bg-<?= 
                                            $baby['apgar_score_5min'] >= 7 ? 'success' :
                                            ($baby['apgar_score_5min'] >= 4 ? 'warning' : 'danger')
                                        ?>">
                                            <?= $baby['apgar_score_5min'] ?>
                                        </span>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>10 Minutes</th>
                                <td>
                                    <?php if ($baby['apgar_score_10min'] !== null): ?>
                                        <span class="badge bg-<?= 
                                            $baby['apgar_score_10min'] >= 7 ? 'success' :
                                            ($baby['apgar_score_10min'] >= 4 ? 'warning' : 'danger')
                                        ?>">
                                            <?= $baby['apgar_score_10min'] ?>
                                        </span>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <?php if ($baby['mother_id']): ?>
                    <div class="card mt-3">
                        <div class="card-header bg-info text-white">
                            <h5><i class="bi bi-person-female"></i> Mother Information</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm">
                                <tr>
                                    <th>Name</th>
                                    <td>
                                        <a href="view_mother.php?id=<?= $baby['mother_id'] ?>">
                                            <?= sanitize($baby['mother_first_name'] . ' ' . $baby['mother_last_name']) ?>
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Hospital #</th>
                                    <td><?= sanitize($baby['mother_hospital_number']) ?></td>
                                </tr>
                                <tr>
                                    <th>Delivery Date</th>
                                    <td><?= formatDate($baby['mother_delivery_date']) ?></td>
                                </tr>
                                <tr>
                                    <th>Delivery Type</th>
                                    <td><?= $baby['mother_delivery_type'] ?? 'Unknown' ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card mt-3">
                        <div class="card-header bg-warning">
                            <h5><i class="bi bi-exclamation-triangle"></i> Unlinked Baby</h5>
                        </div>
                        <div class="card-body">
                            <p>This baby is not linked to a mother.</p>
                            <a href="link.php?baby_id=<?= $baby_id ?>" class="btn btn-primary">
                                <i class="bi bi-link-45deg"></i> Link to Mother
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- File Information -->
        <?php if ($baby['patient_file_id']): ?>
            <div class="card mt-3">
                <div class="card-header">
                    <h5><i class="bi bi-folder"></i> File Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th>File Number</th>
                            <td><strong><?= sanitize($baby['file_number']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td><?= isset($baby_file) ? getStatusBadge($baby_file['status']) : 'N/A' ?></td>
                        </tr>
                        <tr>
                            <th>Location</th>
                            <td><?= isset($baby_file) ? getFileLocation($baby_file) : 'N/A' ?></td>
                        </tr>
                    </table>
                    <?php if ($baby['patient_file_id']): ?>
                        <a href="../records/view_file.php?id=<?= $baby['patient_file_id'] ?>" class="btn btn-sm btn-info">
                            <i class="bi bi-eye"></i> View File
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>