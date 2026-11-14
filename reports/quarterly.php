<?php
// reports/quarterly.php
// Quarterly report with quarter selection
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$quarter = isset($_GET['quarter']) ? (int)$_GET['quarter'] : ceil(date('n') / 3);
$export = isset($_GET['export']) ? $_GET['export'] : '';

// Validate
if ($year < 2000 || $year > 2100) $year = date('Y');
if ($quarter < 1 || $quarter > 4) $quarter = ceil(date('n') / 3);

// Calculate quarter dates
$quarter_months = [
    1 => ['start' => '-01-01', 'end' => '-03-31'],
    2 => ['start' => '-04-01', 'end' => '-06-30'],
    3 => ['start' => '-07-01', 'end' => '-09-30'],
    4 => ['start' => '-10-01', 'end' => '-12-31']
];

$q_start = $year . $quarter_months[$quarter]['start'];
$q_end = $year . $quarter_months[$quarter]['end'];

// Get quarterly statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
$stmt->execute([$q_start, $q_end]);
$new_patients = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$q_start, $q_end]);
$new_files = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
$stmt->execute([$q_start, $q_end]);
$requests = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
$stmt->execute([$q_start, $q_end]);
$movements = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(return_date) BETWEEN ? AND ? AND status = 'Returned'");
$stmt->execute([$q_start, $q_end]);
$returns = $stmt->fetchColumn();

// Get monthly breakdown for the quarter
$monthly_breakdown = [];
for ($i = 0; $i < 3; $i++) {
    $month = date('Y-m', strtotime($q_start . " +$i months"));
    $month_name = date('M', strtotime($q_start . " +$i months"));
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE_FORMAT(request_date, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $monthly_breakdown[] = [
        'month' => $month_name,
        'requests' => (int)$stmt->fetchColumn()
    ];
}

// Handle export
if ($export == 'pdf') {
    header("Location: export_pdf.php?type=quarterly&year=$year&quarter=$quarter");
    exit;
} elseif ($export == 'excel') {
    header("Location: export_excel.php?type=quarterly&year=$year&quarter=$quarter");
    exit;
} elseif ($export == 'csv') {
    header("Location: export_csv.php?type=quarterly&year=$year&quarter=$quarter");
    exit;
}

$page_title = 'Quarterly Report';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

$quarter_names = ['Q1 (Jan-Mar)', 'Q2 (Apr-Jun)', 'Q3 (Jul-Sep)', 'Q4 (Oct-Dec)'];
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-calendar3"></i> Quarterly Report</h1>
                <p class="text-muted"><?= $quarter_names[$quarter - 1] ?> <?= $year ?></p>
            </div>
            <div>
                <div class="btn-group">
                    <a href="?export=pdf&year=<?= $year ?>&quarter=<?= $quarter ?>" class="btn btn-danger">
                        <i class="bi bi-file-pdf"></i> PDF
                    </a>
                    <a href="?export=excel&year=<?= $year ?>&quarter=<?= $quarter ?>" class="btn btn-success">
                        <i class="bi bi-file-excel"></i> Excel
                    </a>
                    <a href="?export=csv&year=<?= $year ?>&quarter=<?= $quarter ?>" class="btn btn-info">
                        <i class="bi bi-file-csv"></i> CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- Quarter Selector -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Year</label>
                        <select name="year" class="form-select">
                            <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Quarter</label>
                        <select name="quarter" class="form-select">
                            <?php for ($q = 1; $q <= 4; $q++): ?>
                                <option value="<?= $q ?>" <?= $q == $quarter ? 'selected' : '' ?>>
                                    Q<?= $q ?> (<?= $quarter_names[$q - 1] ?>)
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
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
                <canvas id="quarterlyChart" height="200"></canvas>
            </div>
        </div>

        <!-- Quarterly Summary -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-table"></i> Quarterly Summary</h5>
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
                                    <td><?= number_format(round($new_patients / 3, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>New Files</td>
                                    <td><?= number_format($new_files) ?></td>
                                    <td><?= number_format(round($new_files / 3, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>File Requests</td>
                                    <td><?= number_format($requests) ?></td>
                                    <td><?= number_format(round($requests / 3, 1)) ?></td>
                                </tr>
                                <tr>
                                    <td>File Movements</td>
                                    <td><?= number_format($movements) ?></td>
                                    <td><?= number_format(round($movements / 3, 1)) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-info">
                            <h6>Quarterly Insights</h6>
                            <ul class="mb-0">
                                <li>Total days: <?= (new DateTime($q_end))->diff(new DateTime($q_start))->days + 1 ?></li>
                                <li>Requests per day: <?= $requests > 0 ? round($requests / ((new DateTime($q_end))->diff(new DateTime($q_start))->days + 1), 1) : 'N/A' ?></li>
                                <li>Return rate: <?= $requests > 0 ? round(($returns / $requests) * 100, 1) : 'N/A' ?>%</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="../assets/js/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('quarterlyChart').getContext('2d');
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
                borderWidth: 2,
                borderRadius: 4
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