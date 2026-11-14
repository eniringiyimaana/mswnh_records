<?php
// file_tracking/history.php
// Full movement history with advanced filters
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

$page_title = 'Movement History';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

// Get filter parameters
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (pf.file_number LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ?)";
    $search_term = '%' . $search . '%';
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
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
    LIMIT ?
");
$params[] = $limit;
$stmt->execute($params);
$movements = $stmt->fetchAll();

// Get total count
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements fm $where");
$count_stmt->execute(array_slice($params, 0, -1));
$total_count = $count_stmt->fetchColumn();

// Export option
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="movement_history_' . date('Ymd_His') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'File #', 'Patient', 'From', 'To', 'Moved By', 'Date', 'Status']);
    
    foreach ($movements as $move) {
        fputcsv($output, [
            $move['id'],
            $move['file_number'],
            $move['first_name'] . ' ' . $move['last_name'],
            $move['from_dept'] ?? 'N/A',
            $move['to_dept'],
            $move['moved_by'],
            $move['movement_date'],
            $move['status']
        ]);
    }
    fclose($output);
    exit;
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-clock-history"></i> Movement History</h1>
                <p class="text-muted">Complete history of all file movements</p>
            </div>
            <div>
                <a href="?export=1" class="btn btn-success">
                    <i class="bi bi-download"></i> Export CSV
                </a>
                <a href="movements.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>

        <!-- Search & Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by file or patient..." 
                               value="<?= sanitize($search) ?>">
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
                        <select name="limit" class="form-select">
                            <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                            <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
                            <option value="500" <?= $limit == 500 ? 'selected' : '' ?>>500</option>
                            <option value="1000" <?= $limit == 1000 ? 'selected' : '' ?>>1000</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Filter
                        </button>
                    </div>
                </form>
                <div class="mt-2 text-muted">
                    <small>Showing <?= count($movements) ?> of <?= number_format($total_count) ?> records</small>
                </div>
            </div>
        </div>

        <!-- History Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="historyTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>File</th>
                                <th>Patient</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Moved By</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($movements)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <i class="bi bi-inbox fs-2 d-block text-muted"></i>
                                        <p class="text-muted">No movements found</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($movements as $move): ?>
                                    <tr>
                                        <td>#<?= $move['id'] ?></td>
                                        <td><strong><?= sanitize($move['file_number']) ?></strong></td>
                                        <td><?= sanitize($move['first_name'] . ' ' . $move['last_name']) ?></td>
                                        <td><?= sanitize($move['from_dept'] ?? 'N/A') ?></td>
                                        <td><?= sanitize($move['to_dept']) ?></td>
                                        <td><?= sanitize($move['moved_by']) ?></td>
                                        <td><?= formatDate($move['movement_date']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $move['status'] == 'Returned' ? 'success' :
                                                ($move['status'] == 'In Transit' ? 'warning' :
                                                ($move['status'] == 'Overdue' ? 'danger' : 'secondary'))
                                            ?>">
                                                <?= $move['status'] ?>
                                            </span>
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
    $('#historyTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[6, 'desc']],
        language: {
            search: "Search history:",
            lengthMenu: "Show _MENU_ records per page",
            info: "Showing _START_ to _END_ of _TOTAL_ records",
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>