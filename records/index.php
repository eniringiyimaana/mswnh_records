<?php
// records/index.php - Modern UI
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);
$page_title = 'File Management';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
$files = $GLOBALS['pdo']->query("SELECT pf.*, p.first_name, p.last_name, p.hospital_number FROM patient_files pf JOIN patients p ON pf.patient_id = p.id ORDER BY pf.created_at DESC LIMIT 50")->fetchAll();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-folder me-2"></i> File Management</h1></div>
            <a href="create_file.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Create File</a>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="fileTable">
                        <thead><tr>
                            <th>#</th><th>File Number</th><th>Patient</th><th>Type</th><th>Status</th><th>Actions</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($files as $f): ?>
                            <tr>
                                <td>#<?= $f['id'] ?></td>
                                <td><strong><?= sanitize($f['file_number']) ?></strong></td>
                                <td><?= sanitize($f['first_name'] . ' ' . $f['last_name']) ?></td>
                                <td><span class="badge bg-secondary"><?= $f['file_type'] ?></span></td>
                                <td><?= getStatusBadge($f['status']) ?></td>
                                <td>
                                    <a href="view_file.php?id=<?= $f['id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                                    <a href="edit_file.php?id=<?= $f['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                    <a href="print_label.php?file_id=<?= $f['id'] ?>" class="btn btn-sm btn-secondary"><i class="bi bi-printer"></i></a>
                                    <a href="generate_barcode.php?file_id=<?= $f['id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-upc-scan"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/datatables.min.js"></script>
<script>$(document).ready(function(){$('#fileTable').DataTable({responsive:true,pageLength:25,order:[[0,'desc']]});});</script>
<?php include '../includes/footer.php'; ?>