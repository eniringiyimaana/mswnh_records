<?php
// archive/certificate.php
// Generate destruction certificate for destroyed files
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$archive_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$archive_id) {
    redirect('index.php');
}

// Get archive details
$stmt = $pdo->prepare("
    SELECT a.*, pf.file_number, pf.id as file_id,
           p.first_name, p.last_name, p.hospital_number,
           u1.full_name as archived_by_name,
           u2.full_name as destroyed_by_name
    FROM archives a
    JOIN patient_files pf ON a.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u1 ON a.archived_by_user_id = u1.id
    LEFT JOIN users u2 ON a.destroyed_by_user_id = u2.id
    WHERE a.id = ?
");
$stmt->execute([$archive_id]);
$archive = $stmt->fetch();

if (!$archive) {
    redirect('index.php');
}

// Check if destroyed
if (!$archive['destroyed']) {
    $_SESSION['error'] = 'This file has not been destroyed yet.';
    redirect('index.php');
}

$page_title = 'Destruction Certificate';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-file-pdf"></i> Destruction Certificate</h1>
            <div>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer"></i> Print Certificate
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>

        <div class="card" id="certificate">
            <div class="card-body">
                <div class="text-center mb-4">
                    <h2>MULAGO SPECIALIZED WOMEN AND NEONATAL HOSPITAL</h2>
                    <h3>RECORDS DESTRUCTION CERTIFICATE</h3>
                    <hr>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <p><strong>Certificate Number:</strong> <?= sanitize($archive['destruction_certificate']) ?></p>
                        <p><strong>Date of Destruction:</strong> <?= formatDate($archive['destruction_date']) ?></p>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-6">
                        <h5>File Information</h5>
                        <table class="table table-sm table-bordered">
                            <tr>
                                <th width="40%">File Number</th>
                                <td><?= sanitize($archive['file_number']) ?></td>
                            </tr>
                            <tr>
                                <th>Patient Name</th>
                                <td><?= sanitize($archive['first_name'] . ' ' . $archive['last_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Hospital Number</th>
                                <td><?= sanitize($archive['hospital_number']) ?></td>
                            </tr>
                            <tr>
                                <th>Archived Date</th>
                                <td><?= formatDate($archive['archived_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Retention Period</th>
                                <td><?= $archive['retention_period_months'] ?> months</td>
                            </tr>
                            <tr>
                                <th>Expiry Date</th>
                                <td><?= formatDate($archive['expiry_date']) ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h5>Destruction Information</h5>
                        <table class="table table-sm table-bordered">
                            <tr>
                                <th width="40%">Reason for Destruction</th>
                                <td><?= sanitize($archive['destruction_reason'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>Destroyed By</th>
                                <td><?= sanitize($archive['destroyed_by_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Archived By</th>
                                <td><?= sanitize($archive['archived_by_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Authorized By</th>
                                <td>System Administrator</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            <strong>Declaration:</strong> This certifies that the above patient file has been permanently destroyed 
                            in accordance with the records retention and destruction policy of Mulago Specialized Women and 
                            Neonatal Hospital (MSWNH). All data has been securely disposed of.
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-4 text-center">
                        <p><strong>Archived By</strong></p>
                        <p><?= sanitize($archive['archived_by_name']) ?></p>
                        <p><small><?= formatDate($archive['archived_date']) ?></small></p>
                    </div>
                    <div class="col-md-4 text-center">
                        <p><strong>Destroyed By</strong></p>
                        <p><?= sanitize($archive['destroyed_by_name']) ?></p>
                        <p><small><?= formatDate($archive['destruction_date']) ?></small></p>
                    </div>
                    <div class="col-md-4 text-center">
                        <p><strong>Authorized By</strong></p>
                        <p>System Administrator</p>
                        <p><small><?= date('Y-m-d') ?></small></p>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <hr>
                    <p class="text-muted">Generated on <?= date('Y-m-d H:i:s') ?></p>
                    <p class="text-muted">This is a system-generated certificate. No signature required.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .sidebar, .topbar, .page-header, .btn, .alert {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 20px !important;
    }
    #certificate {
        border: none !important;
        box-shadow: none !important;
    }
    .table-bordered {
        border: 1px solid #dee2e6 !important;
    }
    .card {
        border: none !important;
    }
}
</style>

<?php include '../includes/footer.php'; ?>