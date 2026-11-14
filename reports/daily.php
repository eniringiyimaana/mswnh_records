<?php
// reports/daily.php
// Daily report with date selection
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$export = isset($_GET['export']) ? $_GET['export'] : '';

// Validate date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}

// Get daily statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) = ?");
$stmt->execute([$date]);
$new_patients = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) = ?");
$stmt->execute([$date]);
$new_files = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) = ?");
$stmt->execute([$date]);
$requests = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) = ?");
$stmt->execute([$date]);
$movements = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(return_date) = ? AND status = 'Returned'");
$stmt->execute([$date]);
$returns = $stmt->fetchColumn();

// Get today's registrations
$patients = $pdo->prepare("SELECT * FROM patients WHERE DATE(registration_date) = ? ORDER BY id DESC LIMIT 20");
$patients->execute([$date]);
$today_patients = $patients->fetchAll();

// Get today's requests
$reqs = $pdo->prepare("
    SELECT fr.*, pf.file_number, p.first_name, p.last_name, u.full_name as requester
    FROM file_requests fr
    JOIN patient_files pf ON fr.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u ON fr.requester_user_id = u.id
    WHERE DATE(fr.request_date) = ?
    ORDER BY fr.request_date DESC
    LIMIT 20
");
$reqs->execute([$date]);
$today_requests = $reqs->fetchAll();

// Get today's movements
$moves = $pdo->prepare("
    SELECT fm.*, pf.file_number, p.first_name, p.last_name, u.full_name as moved_by
    FROM file_movements fm
    JOIN patient_files pf ON fm.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u ON fm.moved_by_user_id = u.id
    WHERE DATE(fm.movement_date) = ?
    ORDER BY fm.movement_date DESC
    LIMIT 20
");
$moves->execute([$date]);
$today_movements = $moves->fetchAll();

// Handle export
if ($export == 'pdf') {
    // Redirect to PDF export with parameters
    header("Location: export_pdf.php?type=daily&date=$date");
    exit;
} elseif ($export == 'excel') {
    header("Location: export_excel.php?type=daily&date=$date");
    exit;
} elseif ($export == 'csv') {
    header("Location: export_csv.php?type=daily&date=$date");
    exit;
}

$page_title = 'Daily Report';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-calendar-day"></i> Daily Report</h1>
                <p class="text-muted">Daily activity summary for <?= formatDate($date) ?></p>
            </div>
            <div>
                <a href="?date=<?= date('Y-m-d') ?>" class="btn btn-outline-primary <?= $date == date('Y-m-d') ? 'active' : '' ?>">
                    Today
                </a>
                <a href="?date=<?= date('Y-m-d', strtotime('-1 day')) ?>" class="btn btn-outline-secondary">
                    Yesterday
                </a>
                <div class="btn-group">
                    <a href="?export=pdf&date=<?= $date ?>" class="btn btn-danger">
                        <i class="bi bi-file-pdf"></i> PDF
                    </a>
                    <a href="?export=excel&date=<?= $date ?>" class="btn btn-success">
                        <i class="bi bi-file-excel"></i> Excel
                    </a>
                    <a href="?export=csv&date=<?= $date ?>" class="btn btn-info">
                        <i class="bi bi-file-csv"></i> CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- Date Selector -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Select Date</label>
                        <input type="date" name="date" class="form-control" value="<?= $date ?>">
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Generate Report
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6>New Patients</h6>
                        <h2><?= number_format($new_patients) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6>New Files</h6>
                        <h2><?= number_format($new_files) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h6>File Requests</h6>
                        <h2><?= number_format($requests) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6>File Movements</h6>
                        <h2><?= number_format($movements) ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- New Patients -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-person-plus"></i> New Patients</h5>
                    </div>
                    <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                        <?php if (empty($today_patients)): ?>
                            <p class="text-muted text-center">No new patients today</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($today_patients as $patient): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <strong><?= sanitize($patient['first_name'] . ' ' . $patient['last_name']) ?></strong>
                                                <br>
                                                <small class="text-muted"><?= sanitize($patient['hospital_number']) ?></small>
                                            </div>
                                            <div>
                                                <span class="badge bg-primary"><?= $patient['gender'] ?></span>
                                                <small class="text-muted"><?= formatDate($patient['registration_date'], 'H:i') ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- File Requests -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-clipboard-check"></i> File Requests</h5>
                    </div>
                    <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                        <?php if (empty($today_requests)): ?>
                            <p class="text-muted text-center">No file requests today</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($today_requests as $req): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <strong><?= sanitize($req['file_number']) ?></strong>
                                                <br>
                                                <small><?= sanitize($req['first_name'] . ' ' . $req['last_name']) ?></small>
                                            </div>
                                            <div>
                                                <span class="badge bg-<?= 
                                                    $req['status'] == 'Pending' ? 'warning' :
                                                    ($req['status'] == 'Approved' ? 'info' :
                                                    ($req['status'] == 'Delivered' ? 'success' : 'secondary'))
                                                ?>">
                                                    <?= $req['status'] ?>
                                                </span>
                                                <br>
                                                <small class="text-muted">By: <?= sanitize($req['requester']) ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- File Movements -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="bi bi-arrow-left-right"></i> File Movements</h5>
            </div>
            <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                <?php if (empty($today_movements)): ?>
                    <p class="text-muted text-center">No file movements today</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($today_movements as $move): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong><?= sanitize($move['file_number']) ?></strong>
                                        <br>
                                        <small><?= sanitize($move['first_name'] . ' ' . $move['last_name']) ?></small>
                                    </div>
                                    <div>
                                        <span class="badge bg-<?= 
                                            $move['status'] == 'Returned' ? 'success' :
                                            ($move['status'] == 'In Transit' ? 'warning' : 'secondary')
                                        ?>">
                                            <?= $move['status'] ?>
                                        </span>
                                        <br>
                                        <small class="text-muted">By: <?= sanitize($move['moved_by']) ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>