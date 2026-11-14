<?php
// admin/index.php
// Dashboard - Main administration panel with analytics and charts
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor', 'Nurse', 'Receptionist', 'Auditor']);

$page_title = 'Dashboard';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';

// Get user role for personalized dashboard
$user_role = getUserRole($_SESSION['user_id']);
$user_id = $_SESSION['user_id'];

// ---- STATISTICS ----

// Core Statistics
$totalPatients = $pdo->query("SELECT COUNT(*) FROM patients WHERE is_active = 1")->fetchColumn();
$totalFiles = $pdo->query("SELECT COUNT(*) FROM patient_files")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$totalDepartments = $pdo->query("SELECT COUNT(*) FROM departments WHERE is_active = 1")->fetchColumn();

// File Status Statistics
$availableFiles = $pdo->query("SELECT COUNT(*) FROM patient_files WHERE status = 'Available'")->fetchColumn();
$requestedFiles = $pdo->query("SELECT COUNT(*) FROM patient_files WHERE status = 'Requested'")->fetchColumn();
$inTransitFiles = $pdo->query("SELECT COUNT(*) FROM patient_files WHERE status = 'In Transit'")->fetchColumn();
$checkedOutFiles = $pdo->query("SELECT COUNT(*) FROM patient_files WHERE status = 'Checked Out'")->fetchColumn();
$missingFiles = $pdo->query("SELECT COUNT(*) FROM patient_files WHERE status = 'Missing'")->fetchColumn();
$archivedFiles = $pdo->query("SELECT COUNT(*) FROM patient_files WHERE status = 'Archived'")->fetchColumn();

// Today's Activity
$today = date('Y-m-d');
$requestsToday = $pdo->query("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) = '$today'")->fetchColumn();
$returnedToday = $pdo->query("SELECT COUNT(*) FROM file_movements WHERE DATE(actual_return_date) = '$today' AND status = 'Returned'")->fetchColumn();
$registeredToday = $pdo->query("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) = '$today'")->fetchColumn();

// Overdue Files
$overdueFiles = $pdo->query("
    SELECT COUNT(*) FROM file_requests 
    WHERE expected_return_date < CURDATE() 
    AND status NOT IN ('Returned', 'Rejected')
")->fetchColumn();

// Pending Requests (for Records Officer/Admin)
$pendingRequests = $pdo->query("SELECT COUNT(*) FROM file_requests WHERE status = 'Pending'")->fetchColumn();

// My Pending Requests (for Doctors/Nurses)
$myPendingRequests = 0;
if (in_array($user_role, ['Doctor', 'Nurse'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE requester_user_id = ? AND status = 'Pending'");
    $stmt->execute([$user_id]);
    $myPendingRequests = $stmt->fetchColumn();
}

// My Active Requests (for Doctors/Nurses)
$myActiveRequests = 0;
if (in_array($user_role, ['Doctor', 'Nurse'])) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM file_requests 
        WHERE requester_user_id = ? 
        AND status IN ('Approved', 'Collected', 'Delivered')
    ");
    $stmt->execute([$user_id]);
    $myActiveRequests = $stmt->fetchColumn();
}

// ---- CHARTS DATA ----

// Monthly File Requests (Last 12 months)
// Monthly File Requests (Last 12 months) - FIXED
$monthlyLabels = [];
$monthlyData = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('M Y', strtotime("-$i months"));
    $year = date('Y', strtotime("-$i months"));
    $monthVal = date('m', strtotime("-$i months"));
    $monthlyLabels[] = $month;
    
    // Use YEAR and MONTH instead of DATE_FORMAT to avoid collation issues
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM file_requests 
        WHERE YEAR(request_date) = ? AND MONTH(request_date) = ?
    ");
    $stmt->execute([$year, $monthVal]);
    $monthlyData[] = (int)$stmt->fetchColumn();
}

// Department Activity (Top 10)
$deptActivity = $pdo->query("
    SELECT d.dept_name, 
           COUNT(fr.id) as request_count,
           COUNT(fm.id) as movement_count
    FROM departments d
    LEFT JOIN file_requests fr ON d.id = fr.department_id
    LEFT JOIN file_movements fm ON d.id = fm.to_department_id
    WHERE d.is_active = 1
    GROUP BY d.id
    ORDER BY request_count DESC
    LIMIT 10
")->fetchAll();

// File Status Distribution - Only include statuses that exist
$statusData = [];
foreach (['Available', 'Requested', 'In Transit', 'Checked Out', 'Missing', 'Archived'] as $status) {
    $count = ${str_replace(' ', '', $status) . 'Files'} ?? 0;
    if ($count > 0) {
        $statusData[$status] = $count;
    }
}
// If no data, add placeholder
if (empty($statusData)) {
    $statusData = ['No Data' => 1];
}

// User Activity (Last 7 days)
$userActivity = [];
$activityDays = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dayLabel = date('D', strtotime("-$i days"));
    $activityDays[] = $dayLabel;
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM audit_logs 
        WHERE DATE(timestamp) = ? 
        AND action IN ('Login', 'File Request', 'File Movement', 'Create File', 'Edit File')
    ");
    $stmt->execute([$date]);
    $userActivity[] = (int)$stmt->fetchColumn();
}

// Storage Utilization
$totalStorageCapacity = $pdo->query("SELECT SUM(capacity) FROM storage_rooms")->fetchColumn();
$usedStorage = $totalFiles;
$storagePercentage = ($totalStorageCapacity > 0) ? round(($usedStorage / $totalStorageCapacity) * 100) : 0;

// Recent Activity (Last 10 actions)
$recentActivity = $pdo->query("
    SELECT al.*, u.full_name as user_name
    FROM audit_logs al
    JOIN users u ON al.user_id = u.id
    ORDER BY al.timestamp DESC
    LIMIT 10
")->fetchAll();

// Recent File Requests
$recentRequests = $pdo->query("
    SELECT fr.*, 
           pf.file_number,
           p.first_name, p.last_name,
           u.full_name as requester_name
    FROM file_requests fr
    JOIN patient_files pf ON fr.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u ON fr.requester_user_id = u.id
    ORDER BY fr.request_date DESC
    LIMIT 10
")->fetchAll();

// Recent Patient Registrations
$recentPatients = $pdo->query("
    SELECT * FROM patients 
    ORDER BY registration_date DESC 
    LIMIT 10
")->fetchAll();

// Upcoming Overdue Reminders
$upcomingOverdue = $pdo->query("
    SELECT fr.*, 
           pf.file_number,
           p.first_name, p.last_name,
           u.full_name as requester_name
    FROM file_requests fr
    JOIN patient_files pf ON fr.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u ON fr.requester_user_id = u.id
    WHERE fr.expected_return_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
    AND fr.status NOT IN ('Returned', 'Rejected')
    ORDER BY fr.expected_return_date ASC
    LIMIT 5
")->fetchAll();
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-speedometer2"></i> Dashboard</h1>
                <p class="text-muted">Welcome back, <?= sanitize(getUserName($user_id)) ?>! 
                <span class="badge bg-primary"><?= $user_role ?></span></p>
            </div>
            <div>
                <span class="text-muted"><?= date('l, F j, Y') ?></span>
            </div>
        </div>

        <!-- Stats Cards Row 1 -->
        <div class="row">
            <div class="col-md-3">
                <div class="stats-card bg-gradient-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Total Patients</div>
                            <div class="count"><?= number_format($totalPatients) ?></div>
                            <small><i class="bi bi-arrow-up"></i> +<?= $registeredToday ?> today</small>
                        </div>
                        <div class="icon">
                            <i class="bi bi-people"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card bg-gradient-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Total Files</div>
                            <div class="count"><?= number_format($totalFiles) ?></div>
                            <small><?= $availableFiles ?> available</small>
                        </div>
                        <div class="icon">
                            <i class="bi bi-folder2-open"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card bg-gradient-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Requests Today</div>
                            <div class="count"><?= number_format($requestsToday) ?></div>
                            <small><?= $pendingRequests ?> pending</small>
                        </div>
                        <div class="icon">
                            <i class="bi bi-clipboard-check"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card bg-gradient-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Overdue Files</div>
                            <div class="count"><?= number_format($overdueFiles) ?></div>
                            <small><?= $returnedToday ?> returned today</small>
                        </div>
                        <div class="icon">
                            <i class="bi bi-clock-history"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards Row 2 - Role Specific -->
        <div class="row">
            <?php if (in_array($user_role, ['System Administrator', 'Records Officer'])): ?>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 10px; padding: 20px;">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="label">Pending Requests</div>
                            <div class="count"><?= number_format($pendingRequests) ?></div>
                        </div>
                        <div class="icon"><i class="bi bi-clock"></i></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (in_array($user_role, ['Doctor', 'Nurse'])): ?>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border-radius: 10px; padding: 20px;">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="label">My Pending Requests</div>
                            <div class="count"><?= number_format($myPendingRequests) ?></div>
                        </div>
                        <div class="icon"><i class="bi bi-hourglass-split"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border-radius: 10px; padding: 20px;">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="label">My Active Files</div>
                            <div class="count"><?= number_format($myActiveRequests) ?></div>
                        </div>
                        <div class="icon"><i class="bi bi-files"></i></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; border-radius: 10px; padding: 20px;">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="label">Storage Used</div>
                            <div class="count"><?= number_format($usedStorage) ?></div>
                            <small><?= $storagePercentage ?>% of capacity</small>
                        </div>
                        <div class="icon"><i class="bi bi-boxes"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; border-radius: 10px; padding: 20px;">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="label">Departments</div>
                            <div class="count"><?= number_format($totalDepartments) ?></div>
                            <small><?= $totalUsers ?> users</small>
                        </div>
                        <div class="icon"><i class="bi bi-building"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mt-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-graph-up"></i> Monthly File Requests</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="monthlyChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-pie-chart"></i> File Status Distribution</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="statusChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row 2 -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-bar-chart"></i> Department Activity</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="deptChart" height="200"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-activity"></i> User Activity (Last 7 Days)</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="activityChart" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity Row -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-clock-history"></i> Recent Activity</h5>
                        <a href="../audit/index.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <?php if (empty($recentActivity)): ?>
                            <p class="text-muted text-center">No recent activity</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentActivity as $log): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?= sanitize($log['user_name']) ?></strong>
                                                <span class="text-muted"><?= sanitize($log['action']) ?></span>
                                                <br>
                                                <small class="text-muted"><?= sanitize(substr($log['description'] ?? '', 0, 50)) ?></small>
                                            </div>
                                            <small class="text-muted"><?= formatDate($log['timestamp'], 'H:i') ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-clipboard-data"></i> Recent File Requests</h5>
                        <a href="../file_tracking/requests.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <?php if (empty($recentRequests)): ?>
                            <p class="text-muted text-center">No recent requests</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentRequests as $req): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?= sanitize($req['file_number']) ?></strong>
                                                <span class="text-muted">- <?= sanitize($req['first_name'] . ' ' . $req['last_name']) ?></span>
                                                <br>
                                                <small>By: <?= sanitize($req['requester_name']) ?></small>
                                                <span class="badge bg-<?= 
                                                    $req['status'] == 'Pending' ? 'warning' : 
                                                    ($req['status'] == 'Approved' ? 'info' : 
                                                    ($req['status'] == 'Delivered' ? 'success' : 
                                                    ($req['status'] == 'Returned' ? 'secondary' : 'danger'))) 
                                                ?>">
                                                    <?= $req['status'] ?>
                                                </span>
                                            </div>
                                            <small class="text-muted"><?= formatDate($req['request_date'], 'H:i') ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Patients & Overdue Reminders -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-person-plus"></i> Recent Patients</h5>
                        <a href="../patients/index.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                        <?php if (empty($recentPatients)): ?>
                            <p class="text-muted text-center">No recent patients</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentPatients as $patient): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?= sanitize($patient['first_name'] . ' ' . $patient['last_name']) ?></strong>
                                                <br>
                                                <small class="text-muted"><?= sanitize($patient['hospital_number']) ?></small>
                                            </div>
                                            <div>
                                                <span class="badge bg-primary"><?= $patient['gender'] ?></span>
                                                <small class="text-muted ms-2"><?= formatDate($patient['registration_date']) ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-exclamation-triangle"></i> Upcoming Overdue Reminders</h5>
                        <a href="../file_tracking/overdue.php" class="btn btn-sm btn-danger">View All</a>
                    </div>
                    <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                        <?php if (empty($upcomingOverdue)): ?>
                            <p class="text-muted text-center">No upcoming overdue files</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($upcomingOverdue as $item): ?>
                                    <div class="list-group-item list-group-item-warning">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?= sanitize($item['file_number']) ?></strong>
                                                <br>
                                                <small><?= sanitize($item['first_name'] . ' ' . $item['last_name']) ?></small>
                                                <br>
                                                <small>Due: <?= formatDate($item['expected_return_date']) ?></small>
                                            </div>
                                            <div>
                                                <span class="badge bg-danger"><?= 
                                                    (new DateTime())->diff(new DateTime($item['expected_return_date']))->days 
                                                ?> days</span>
                                                <br>
                                                <a href="../file_tracking/request_view.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-info mt-1">
                                                    <i class="bi bi-eye"></i>
                                                </a>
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

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-lightning"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2">
                            <a href="../patients/add.php" class="btn btn-primary">
                                <i class="bi bi-person-plus"></i> Register Patient
                            </a>
                            <a href="../records/create_file.php" class="btn btn-success">
                                <i class="bi bi-folder-plus"></i> Create File
                            </a>
                            <a href="../file_tracking/request_file.php" class="btn btn-info">
                                <i class="bi bi-clipboard-plus"></i> Request File
                            </a>
                            <a href="../file_tracking/movements_add.php" class="btn btn-warning">
                                <i class="bi bi-arrow-left-right"></i> Record Movement
                            </a>
                            <a href="../reports/index.php" class="btn btn-secondary">
                                <i class="bi bi-file-earmark-text"></i> Generate Report
                            </a>
                            <?php if ($user_role == 'System Administrator'): ?>
                                <a href="../admin/backups/index.php" class="btn btn-danger">
                                    <i class="bi bi-database-backup"></i> Backup Database
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Chart.js Script -->
<script src="../assets/js/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ---- Monthly Chart ----
    const ctx1 = document.getElementById('monthlyChart').getContext('2d');
    new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: <?= json_encode($monthlyLabels) ?>,
            datasets: [{
                label: 'File Requests',
                data: <?= json_encode($monthlyData) ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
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

    // ---- Status Chart ----
    const ctx2 = document.getElementById('statusChart').getContext('2d');
    const statusLabels = <?= json_encode(array_keys($statusData)) ?>;
    const statusValues = <?= json_encode(array_values($statusData)) ?>;
    const statusColors = {
        'Available': '#27ae60',
        'Requested': '#f39c12',
        'In Transit': '#17a2b8',
        'Checked Out': '#3498db',
        'Missing': '#e74c3c',
        'Archived': '#6c757d'
    };
    
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusValues,
                backgroundColor: statusLabels.map(label => statusColors[label] || '#6c757d'),
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        usePointStyle: true,
                        pointStyle: 'circle'
                    }
                }
            }
        }
    });

    // ---- Department Chart ----
    const ctx3 = document.getElementById('deptChart').getContext('2d');
    new Chart(ctx3, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($deptActivity, 'dept_name')) ?>,
            datasets: [
                {
                    label: 'Requests',
                    data: <?= json_encode(array_column($deptActivity, 'request_count')) ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Movements',
                    data: <?= json_encode(array_column($deptActivity, 'movement_count')) ?>,
                    backgroundColor: 'rgba(255, 99, 132, 0.6)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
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

    // ---- Activity Chart ----
    const ctx4 = document.getElementById('activityChart').getContext('2d');
    new Chart(ctx4, {
        type: 'line',
        data: {
            labels: <?= json_encode($activityDays) ?>,
            datasets: [{
                label: 'User Actions',
                data: <?= json_encode($userActivity) ?>,
                backgroundColor: 'rgba(153, 102, 255, 0.2)',
                borderColor: 'rgba(153, 102, 255, 1)',
                borderWidth: 2,
                tension: 0.3,
                fill: true,
                pointBackgroundColor: 'rgba(153, 102, 255, 1)',
                pointRadius: 4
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

// Auto-refresh dashboard every 60 seconds (optional)
// setTimeout(function() { location.reload(); }, 60000);
</script>

<!-- Custom CSS for dashboard -->
<style>
.stats-card {
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 0;
    transition: transform 0.3s, box-shadow 0.3s;
    cursor: default;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}

.stats-card .icon {
    font-size: 2.5rem;
    opacity: 0.8;
}

.stats-card .count {
    font-size: 2rem;
    font-weight: 700;
}

.stats-card .label {
    font-size: 0.85rem;
    opacity: 0.9;
}

.bg-gradient-1 {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.bg-gradient-2 {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.bg-gradient-3 {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

.bg-gradient-4 {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.card {
    border-radius: 12px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    border: none;
    transition: box-shadow 0.3s;
}

.card:hover {
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
}

.card-header {
    background: transparent;
    border-bottom: 1px solid rgba(0,0,0,0.05);
    padding: 15px 20px;
}

.card-header h5 {
    margin: 0;
    font-weight: 600;
    color: #2c3e50;
}

.list-group-item {
    border-left: none;
    border-right: none;
    border-color: rgba(0,0,0,0.05);
}

.list-group-item:first-child {
    border-top: none;
}

.list-group-item:last-child {
    border-bottom: none;
}

.quick-actions .btn {
    border-radius: 8px;
    padding: 10px 20px;
}

.badge {
    font-weight: 500;
    padding: 5px 12px;
    border-radius: 20px;
}

@media (max-width: 768px) {
    .stats-card .count {
        font-size: 1.5rem;
    }
    .stats-card .icon {
        font-size: 2rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?>