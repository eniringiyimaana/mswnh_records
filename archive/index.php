<?php
// archive/index.php - Modern UI
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);
$page_title = 'Archive Management';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
$archives = $GLOBALS['pdo']->query("SELECT a.*, pf.file_number, p.first_name, p.last_name FROM archives a JOIN patient_files pf ON a.file_id = pf.id JOIN patients p ON pf.patient_id = p.id ORDER BY a.archived_date DESC LIMIT 50")->fetchAll();
$total = $GLOBALS['pdo']->query("SELECT COUNT(*) FROM archives")->fetchColumn();
$active = $GLOBALS['pdo']->query("SELECT COUNT(*) FROM archives WHERE destroyed = 0")->fetchColumn();
$destroyed = $GLOBALS['pdo']->query("SELECT COUNT(*) FROM archives WHERE destroyed = 1")->fetchColumn();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-archive me-2"></i> Archive Management</h1></div>
            <a href="archive_file.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Archive File</a>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="card bg-primary text-white"><div class="card-body"><h6>Total Archived</h6><h2><?= $total ?></h2></div></div></div>
            <div class="col-md-4"><div class="card bg-success text-white"><div class="card-body"><h6>Active Archives</h6><h2><?= $active ?></h2></div></div></div>
            <div class="col-md-4"><div class="card bg-danger text-white"><div class="card-body"><h6>Destroyed</h6><h2><?= $destroyed ?></h2></div></div></div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="archiveTable">
                        <thead><tr>
                            <th>#</th><th>File</th><th>Patient</th><th>Archived Date</th><th>Expiry</th><th>Status</th><th>Actions</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($archives as $a): ?>
                            <tr>
                                <td>#<?= $a['id'] ?></td>
                                <td><strong><?= sanitize($a['file_number']) ?></strong></td>
                                <td><?= sanitize($a['first_name'] . ' ' . $a['last_name']) ?></td>
                                <td><?= formatDate($a['archived_date']) ?></td>
                                <td><?= formatDate($a['expiry_date']) ?></td>
                                <td><?= $a['destroyed'] ? '<span class="badge bg-danger">Destroyed</span>' : '<span class="badge bg-success">Active</span>' ?></td>
                                <td>
                                    <a href="restore_file.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-success"><i class="bi bi-arrow-counterclockwise"></i></a>
                                    <a href="destroy_file.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Destroy this file?')"><i class="bi bi-trash"></i></a>
                                    <a href="certificate.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-file-pdf"></i></a>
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
<script>$(document).ready(function(){$('#archiveTable').DataTable({responsive:true,pageLength:25,order:[[3,'desc']]});});</script>
<?php include '../includes/footer.php'; ?>