<?php
// file_tracking/movements.php
// List all file movements with filters - UPDATED
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

$page_title = 'File Movements';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

// Get filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (pf.file_number LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ?)";
    $search_term = '%' . $search . '%';
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if (!empty($status_filter)) {
    $where .= " AND fm.status = ?";
    $params[] = $status_filter;
}

if (!empty($date_from)) {
    $where .= " AND DATE(fm.movement_date) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where .= " AND DATE(fm.movement_date) <= ?";
    $params[] = $date_to;
}

// Get movements
$stmt = $pdo->prepare("
    SELECT fm.*, 
           pf.file_number,
           p.first_name, p.last_name, p.hospital_number,
           d1.dept_name as from_dept, 
           d2.dept_name as to_dept,
           u.full_name as moved_by
    FROM file_movements fm
    JOIN patient_files pf ON fm.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    LEFT JOIN departments d1 ON fm.from_department_id = d1.id
    LEFT JOIN departments d2 ON fm.to_department_id = d2.id
    JOIN users u ON fm.moved_by_user_id = u.id
    $where
    ORDER BY fm.movement_date DESC
");
$stmt->execute($params);
$movements = $stmt->fetchAll();

// Get status counts
$status_counts = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM file_movements 
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

// Get total movements
$total_movements = array_sum($status_counts);
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-arrow-left-right me-2"></i> File Movements</h1>
                <p class="text-muted">Track all file movements across departments</p>
            </div>
            <div>
                <a href="movements_add.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Record Movement
                </a>
            </div>
        </div>

        <!-- Status Filter Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-2 col-6">
                <div class="card text-center">
                    <div class="card-body">
                        <h5><?= number_format($total_movements) ?></h5>
                        <small class="text-muted">Total</small>
                    </div>
                </div>
            </div>
            <?php foreach ($status_counts as $status => $count): ?>
                <div class="col-md-2 col-6">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5><?= number_format($count) ?></h5>
                            <small class="text-muted"><?= $status ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Search & Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-3">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by file or patient..." 
                               value="<?= sanitize($search) ?>">
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="Pending" <?= $status_filter == 'Pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="In Transit" <?= $status_filter == 'In Transit' ? 'selected' : '' ?>>In Transit</option>
                            <option value="Returned" <?= $status_filter == 'Returned' ? 'selected' : '' ?>>Returned</option>
                            <option value="Overdue" <?= $status_filter == 'Overdue' ? 'selected' : '' ?>>Overdue</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="date" name="date_from" class="form-control" 
                               value="<?= sanitize($date_from) ?>" placeholder="Date From">
                    </div>
                    <div class="col-md-2">
                        <input type="date" name="date_to" class="form-control" 
                               value="<?= sanitize($date_to) ?>" placeholder="Date To">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-1">
                        <a href="movements.php" class="btn btn-secondary w-100" title="Reset Filters">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Movements Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="movementsTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>File</th>
                                <th>Patient</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Moved By</th>
                                <th>Date</th>
                                <th>Expected Return</th>
                                <th>Actual Return</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($movements)): ?>
                                <tr>
                                    <td colspan="11" class="text-center py-4">
                                        <i class="bi bi-inbox fs-2 d-block text-muted"></i>
                                        <p class="text-muted">No movements found</p>
                                        <a href="movements_add.php" class="btn btn-primary btn-sm mt-2">
                                            <i class="bi bi-plus-circle me-1"></i> Record First Movement
                                        </a>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($movements as $move): ?>
                                    <tr>
                                        <td>#<?= $move['id'] ?></td>
                                        <td><strong><?= sanitize($move['file_number']) ?></strong></td>
                                        <td>
                                            <?= sanitize($move['first_name'] . ' ' . $move['last_name']) ?>
                                            <br>
                                            <small class="text-muted"><?= sanitize($move['hospital_number']) ?></small>
                                        </td>
                                        <td><?= sanitize($move['from_dept'] ?? 'N/A') ?></td>
                                        <td><?= sanitize($move['to_dept']) ?></td>
                                        <td><?= sanitize($move['moved_by']) ?></td>
                                        <td><?= formatDate($move['movement_date']) ?></td>
                                        <td><?= formatDate($move['expected_return_date']) ?></td>
                                        <td><?= formatDate($move['actual_return_date']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $move['status'] == 'Returned' ? 'success' :
                                                ($move['status'] == 'In Transit' ? 'warning' :
                                                ($move['status'] == 'Overdue' ? 'danger' : 'secondary'))
                                            ?>">
                                                <?= $move['status'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="movements_view.php?id=<?= $move['id'] ?>" class="btn btn-info" title="View">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <?php if ($move['status'] == 'In Transit'): ?>
                                                    <a href="return_file.php?id=<?= $move['id'] ?>" class="btn btn-success" title="Return">
                                                        <i class="bi bi-arrow-return-left"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/datatables.min.js"></script>
<script>
$(document).ready(function() {
    $('#movementsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[6, 'desc']],
        language: {
            search: "Search movements:",
            lengthMenu: "Show _MENU_ movements per page",
            info: "Showing _START_ to _END_ of _TOTAL_ movements",
        },
        columnDefs: [
            { orderable: false, targets: [10] } // Disable ordering on Actions column
        ]
    });
});
</script>

<style>
.badge {
    font-weight: 500;
    padding: 5px 12px;
    border-radius: 20px;
}
.card {
    border-radius: 12px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    border: none;
}
.card-body {
    padding: 20px;
}
.card.text-center .card-body {
    padding: 12px 8px;
}
.card.text-center h5 {
    margin-bottom: 2px;
    font-weight: 700;
}
.card.text-center small {
    font-size: 0.7rem;
}
</style>

<?php include '../includes/footer.php'; ?>