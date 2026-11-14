<?php
// reports/weekly.php
// Weekly report with week selection
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

// Get week start and end
$week_start = isset($_GET['week_start']) ? $_GET['week_start'] : date('Y-m-d', strtotime('last monday'));
$week_end = date('Y-m-d', strtotime($week_start . ' +6 days'));
$export = isset($_GET['export']) ? $_GET['export'] : '';

// Validate date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $week_start)) {
    $week_start = date('Y-m-d', strtotime('last monday'));
    $week_end = date('Y-m-d', strtotime($week_start . ' +6 days'));
}

// Get weekly statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
$stmt->execute([$week_start, $week_end]);
$new_patients = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$week_start, $week_end]);
$new_files = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
$stmt->execute([$week_start, $week_end]);
$requests = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
$stmt->execute([$week_start, $week_end]);
$movements = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(return_date) BETWEEN ? AND ? AND status = 'Returned'");
$stmt->execute([$week_start, $week_end]);
$returns = $stmt->fetchColumn();

// Get daily breakdown for the week
$daily_breakdown = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime($week_start . " +$i days"));
    $day_name = date('D', strtotime($date));
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) = ?");
    $stmt->execute([$date]);
    $daily_breakdown[] = [
        'date' => $date,
        'day' => $day_name,
        'requests' => (int)$stmt->fetchColumn()
    ];
}

// Handle export
if ($export == 'pdf') {
    header("Location: export_pdf.php?type=weekly&week_start=$week_start");
    exit;
} elseif ($export == 'excel') {
    header("Location: export_excel.php?type=weekly&week_start=$week_start");
    exit;
} elseif ($export == 'csv') {
    header("Location: export_csv.php?type=weekly&week_start=$week_start");
    exit;
}

$page_title = 'Weekly Report';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-calendar-week"></i> Weekly Report</h1>
                <p class="text-muted">Week of <?= formatDate($week_start) ?> to <?= formatDate($week_end) ?></p>
            </div>
            <div>
                <a href="?week_start=<?= date('Y-m-d', strtotime('last monday')) ?>" class="btn btn-outline-primary">
                    This Week
                </a>
                <a href="?week_start=<?= date('Y-m-d', strtotime('last monday -1 week')) ?>" class="btn btn-outline-secondary">
                    Last Week
                </a>
                <div class="btn-group">
                    <a href="?export=pdf&week_start=<?= $week_start ?>" class="btn btn-danger">
                        <i class="bi bi-file-pdf"></i> PDF
                    </a>
                    <a href="?export=excel&week_start=<?= $week_start ?>" class="btn btn-success">
                        <i class="bi bi-file-excel"></i> Excel
                    </a>
                    <a href="?export=csv&week_start=<?= $week_start ?>" class="btn btn-info">
                        <i class="bi bi-file-csv"></i> CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- Week Selector -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Week Starting</label>
                        <input type="date" name="week_start" class="form-control" value="<?= $week_start ?>">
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
                <canvas id="weeklyChart" height="200"></canvas>
            </div>
        </div>

        <!-- Summary Table -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-table"></i> Weekly Summary</h5>
            </div>
            <div class="card-body">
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
                            <td><?= number_format(round($new_patients / 7, 1)) ?></td>
                        </tr>
                        <tr>
                            <td>New Files</td>
                            <td><?= number_format($new_files) ?></td>
                            <td><?= number_format(round($new_files / 7, 1)) ?></td>
                        </tr>
                        <tr>
                            <td>File Requests</td>
                            <td><?= number_format($requests) ?></td>
                            <td><?= number_format(round($requests / 7, 1)) ?></td>
                        </tr>
                        <tr>
                            <td>File Movements</td>
                            <td><?= number_format($movements) ?></td>
                            <td><?= number_format(round($movements / 7, 1)) ?></td>
                        </tr>
                        <tr>
                            <td>Files Returned</td>
                            <td><?= number_format($returns) ?></td>
                            <td><?= number_format(round($returns / 7, 1)) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="../assets/js/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('weeklyChart').getContext('2d');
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