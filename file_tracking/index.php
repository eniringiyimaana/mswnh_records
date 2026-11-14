<?php
// file_tracking/index.php - Modern UI
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor', 'Nurse']);
$page_title = 'File Tracking';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
$movements = $GLOBALS['pdo']->query("SELECT fm.*, pf.file_number, p.first_name, p.last_name FROM file_movements fm JOIN patient_files pf ON fm.file_id = pf.id JOIN patients p ON pf.patient_id = p.id ORDER BY fm.movement_date DESC LIMIT 20")->fetchAll();
$pending = $GLOBALS['pdo']->query("SELECT COUNT(*) FROM file_requests WHERE status = 'Pending'")->fetchColumn();
$overdue = $GLOBALS['pdo']->query("SELECT COUNT(*) FROM file_requests WHERE expected_return_date < CURDATE() AND status NOT IN ('Returned', 'Rejected')")->fetchColumn();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-arrow-left-right me-2"></i> File Tracking</h1></div>
            <a href="movements_add.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Record Movement</a>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="card bg-primary text-white"><div class="card-body"><h6>Total Movements</h6><h2><?= count($movements) ?></h2></div></div></div>
            <div class="col-md-4"><div class="card bg-warning text-white"><div class="card-body"><h6>Pending Requests</h6><h2><?= $pending ?></h2></div></div></div>
            <div class="col-md-4"><div class="card bg-danger text-white"><div class="card-body"><h6>Overdue Files</h6><h2><?= $overdue ?></h2></div></div></div>
        </div>
        <div class="card">
            <div class="card-header"><h5><i class="bi bi-clock-history me-2"></i> Recent Movements</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>File</th><th>Patient</th><th>Date</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($movements as $m): ?>
                            <tr>
                                <td><strong><?= sanitize($m['file_number']) ?></strong></td>
                                <td><?= sanitize($m['first_name'] . ' ' . $m['last_name']) ?></td>
                                <td><?= formatDate($m['movement_date']) ?></td>
                                <td><?= getStatusBadge($m['status']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>