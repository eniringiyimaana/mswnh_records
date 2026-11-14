<?php
// reports/monthly.php
// Monthly report with month selection
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$export = isset($_GET['export']) ? $_GET['export'] : '';

// Validate month
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$month_start = $month . '-01';
$month_end = date('Y-m-t', strtotime($month_start));

// Get monthly statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
$stmt->execute([$month_start, $month_end]);
$new_patients = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$month_start, $month_end]);
$new_files = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
$stmt->execute([$month_start, $month_end]);
$requests = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
$stmt->execute([$month_start, $month_end]);
$movements = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(return_date) BETWEEN ? AND ? AND status = 'Returned'");
$stmt->execute([$month_start, $month_end]);
$returns = $stmt->fetchColumn();

// Get daily breakdown for the month
$daily_breakdown = [];
$days_in_month = date('t', strtotime($month_start));
for ($i = 1; $i <= $days_in_month; $i++) {
    $date = date('Y-m-d', strtotime($month_start . " +" . ($i - 1) . " days"));
    $day_num = $i;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) = ?");
    $stmt->execute([$date]);
    $daily_breakdown[] = [
        'date' => $date,
        'day' => $day_num,
        'requests' => (int)$stmt->fetchColumn()
    ];
}

// Handle export
if ($export == 'pdf') {
    header("Location: export_pdf.php?type=monthly&month=$month");
    exit;
} elseif ($export == 'excel') {
    header("Location: export_excel.php?type=monthly&month=$month");
    exit;
} elseif ($export == 'csv') {
    header("Location: export_csv.php?type=monthly&month=$month");
    exit;
}

$page_title = 'Monthly Report';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

$month_name = date('F Y', strtotime($month_start));
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-calendar-month"></i> Monthly Report</h1>
                <p class="text-muted"><?= $month_name ?></p>
            </div>
            <div>
                <a href="?month=<?= date('Y-m') ?>" class="btn btn-outline-primary <?= $month == date('Y-m') ? 'active' : '' ?>">
                    This Month
                </a>
                <a href="?month=<?= date('Y-m', strtotime('-1 month')) ?>" class="btn btn-outline-secondary">
                    Last Month
                </a>
                <div class="btn-group">
                    <a href="?export=pdf&month=<?= $month ?>" class="btn btn-danger">
                        <i class="bi bi-file-pdf"></i> PDF
                    </a>
                    <a href="?export=excel&month=<?= $month ?>" class="btn btn-success">
                        <i class="bi bi-file-excel"></i> Excel
                    </a>
                    <a href="?export=csv&month=<?= $month ?>" class="btn btn-info">
                        <i class="bi bi-file-csv"></i> CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- Month Selector -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Select Month</label>
                        <input type="month" name="month" class="form-control" value="<?= $month ?>">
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

        <!-- Daily Breakdown Chart -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="bi bi-graph-up"></i> Daily Breakdown</h5>
            </div>
            <div class="card-body">
                <canvas id="monthlyChart" height="200"></canvas>
            </div>
        </div>

        <!-- Monthly Summary -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-table"></i> Monthly Summary</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Metric</th>
                                    <th>Count</th>
                                    <th>Daily Average</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>New Patients</td>
                                    <td><?= number_format($new_patients) ?></td>
                                    <td><?= number_format(round($new_patients / $days_in_month, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>New Files</td>
                                    <td><?= number_format($new_files) ?></td>
                                    <td><?= number_format(round($new_files / $days_in_month, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>File Requests</td>
                                    <td><?= number_format($requests) ?></td>
                                    <td><?= number_format(round($requests / $days_in_month, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>File Movements</td>
                                    <td><?= number_format($movements) ?></td>
                                    <td><?= number_format(round($movements / $days_in_month, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>Files Returned</td>
                                    <td><?= number_format($returns) ?></td>
                                    <td><?= number_format(round($returns / $days_in_month, 1)) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-info">
                            <h6>Key Insights</h6>
                            <ul class="mb-0">
                                <li>Busiest day: <?= getBusiestDay($daily_breakdown) ?></li>
                                <li>Total requests per patient: <?= $new_patients > 0 ? round($requests / $new_patients, 1) : 'N/A' ?></li>
                                <li>Return rate: <?= $requests > 0 ? round(($returns / $requests) * 100, 1) : 'N/A' ?>%</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
function getBusiestDay($data) {
    $max = 0;
    $max_day = 'N/A';
    foreach ($data as $d) {
        if ($d['requests'] > $max) {
            $max = $d['requests'];
            $max_day = $d['day'];
        }
    }
    return $max_day . ' (' . $max . ' requests)';
}
?>

<!-- Chart.js -->
<script src="../assets/js/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('monthlyChart').getContext('2d');
    const labels = <?= json_encode(array_column($daily_breakdown, 'day')) ?>;
    const data = <?= json_encode(array_column($daily_breakdown, 'requests')) ?>;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'File Requests',
                data: data,
                backgroundColor: 'rgba(52, 152, 219, 0.6)',
                borderColor: 'rgba(52, 152, 219, 1)',
                borderWidth: 1,
                borderRadius: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>