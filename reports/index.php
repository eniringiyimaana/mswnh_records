<?php
// reports/index.php - Modern UI
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);
$page_title = 'Reports';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header"><h1><i class="bi bi-file-earmark-text me-2"></i> Reports</h1></div>
        <div class="row g-3">
            <div class="col-md-3"><div class="card text-center"><div class="card-body"><i class="bi bi-calendar-day fs-1 text-primary"></i><h5 class="mt-2">Daily</h5><a href="daily.php" class="btn btn-primary btn-sm">Generate</a></div></div></div>
            <div class="col-md-3"><div class="card text-center"><div class="card-body"><i class="bi bi-calendar-week fs-1 text-success"></i><h5 class="mt-2">Weekly</h5><a href="weekly.php" class="btn btn-success btn-sm">Generate</a></div></div></div>
            <div class="col-md-3"><div class="card text-center"><div class="card-body"><i class="bi bi-calendar-month fs-1 text-info"></i><h5 class="mt-2">Monthly</h5><a href="monthly.php" class="btn btn-info btn-sm">Generate</a></div></div></div>
            <div class="col-md-3"><div class="card text-center"><div class="card-body"><i class="bi bi-calendar3 fs-1 text-warning"></i><h5 class="mt-2">Quarterly</h5><a href="quarterly.php" class="btn btn-warning btn-sm">Generate</a></div></div></div>
            <div class="col-md-3"><div class="card text-center"><div class="card-body"><i class="bi bi-calendar2 fs-1 text-danger"></i><h5 class="mt-2">Annual</h5><a href="annual.php" class="btn btn-danger btn-sm">Generate</a></div></div></div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>