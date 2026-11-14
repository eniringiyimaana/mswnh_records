<?php
// reports/annual.php
// Annual report with year selection
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$export = isset($_GET['export']) ? $_GET['export'] : '';

// Validate
if ($year < 2000 || $year > 2100) $year = date('Y');

$year_start = $year . '-01-01';
$year_end = $year . '-12-31';

// Get annual statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
$stmt->execute([$year_start, $year_end]);
$new_patients = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$year_start, $year_end]);
$new_files = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
$stmt->execute([$year_start, $year_end]);
$requests = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
$stmt->execute([$year_start, $year_end]);
$movements = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(return_date) BETWEEN ? AND ? AND status = 'Returned'");
$stmt->execute([$year_start, $year_end]);
$returns = $stmt->fetchColumn();

// Get monthly breakdown for the year
$monthly_breakdown = [];
for ($i = 1; $i <= 12; $i++) {
    $month = date('Y-m', strtotime($year . '-' . str_pad($i, 2, '0', STR_PAD_LEFT) . '-01'));
    $month_name = date('M', strtotime($year . '-' . str_pad($i, 2, '0', STR_PAD_LEFT) . '-01'));
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE_FORMAT(request_date, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $monthly_breakdown[] = [
        'month' => $month_name,
        'requests' => (int)$stmt->fetchColumn()
    ];
}

// Handle export
if ($export == 'pdf') {
    header("Location: export_pdf.php?type=annual&year=$year");
    exit;
} elseif ($export == 'excel') {
    header("Location: export_excel.php?type=annual&year=$year");
    exit;
} elseif ($export == 'csv') {
    header("Location: export_csv.php?type=annual&year=$year");
    exit;
}

$page_title = 'Annual Report';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-calendar2"></i> Annual Report</h1>
                <p class="text-muted">Year: <?= $year ?></p>
            </div>
            <div>
                <a href="?year=<?= date('Y') ?>" class="btn btn-outline-primary <?= $year == date('Y') ? 'active' : '' ?>">
                    This Year
                </a>
                <a href="?year=<?= date('Y') - 1 ?>" class="btn btn-outline-secondary">
                    Last Year
                </a>
                <div class="btn-group">
                    <a href="?export=pdf&year=<?= $year ?>" class="btn btn-danger">
                        <i class="bi bi-file-pdf"></i> PDF
                    </a>
                    <a href="?export=excel&year=<?= $year ?>" class="btn btn-success">
                        <i class="bi bi-file-excel"></i> Excel
                    </a>
                    <a href="?export=csv&year=<?= $year ?>" class="btn btn-info">
                        <i class="bi bi-file-csv"></i> CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- Year Selector -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Select Year</label>
                        <select name="year" class="form-select">
                            <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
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

        <!-- Monthly Breakdown Chart -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="bi bi-graph-up"></i> Monthly Breakdown</h5>
            </div>
            <div class="card-body">
                <canvas id="annualChart" height="200"></canvas>
            </div>
        </div>

        <!-- Annual Summary -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-table"></i> Annual Summary</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Metric</th>
                                    <th>Count</th>
                                    <th>Monthly Average</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>New Patients</td>
                                    <td><?= number_format($new_patients) ?></td>
                                    <td><?= number_format(round($new_patients / 12, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>New Files</td>
                                    <td><?= number_format($new_files) ?></td>
                                    <td><?= number_format(round($new_files / 12, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>File Requests</td>
                                    <td><?= number_format($requests) ?></td>
                                    <td><?= number_format(round($requests / 12, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>File Movements</td>
                                    <td><?= number_format($movements) ?></td>
                                    <td><?= number_format(round($movements / 12, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>Files Returned</td>
                                    <td><?= number_format($returns) ?></td>
                                    <td><?= number_format(round($returns / 12, 1)) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-info">
                            <h6>Annual Insights</h6>
                            <ul class="mb-0">
                                <li>Busiest month: <?= getBusiestMonth($monthly_breakdown) ?></li>
                                <li>Return rate: <?= $requests > 0 ? round(($returns / $requests) * 100, 1) : 'N/A' ?>%</li>
                                <li>Patient-to-file ratio: <?= $new_patients > 0 ? round($new_files / $new_patients, 2) : 'N/A' ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
function getBusiestMonth($data) {
    $max = 0;
    $max_month = 'N/A';
    foreach ($data as $d) {
        if ($d['requests'] > $max) {
            $max = $d['requests'];
            $max_month = $d['month'];
        }
    }
    return $max_month . ' (' . $max . ' requests)';
}
?>

<!-- Chart.js -->
<script src="../assets/js/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('annualChart').getContext('2d');
    const labels = <?= json_encode(array_column($monthly_breakdown, 'month')) ?>;
    const data = <?= json_encode(array_column($monthly_breakdown, 'requests')) ?>;
    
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