<?php
// file_tracking/requests.php - Complete Version with Fixed Button
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor', 'Nurse']);

$page_title = 'File Requests';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$user_role = getUserRole($_SESSION['user_id']);
$user_id = $_SESSION['user_id'];

// Build query with filters
$where = "WHERE 1=1";
$params = [];

// For doctors/nurses, only show their requests
if (in_array($user_role, ['Doctor', 'Nurse'])) {
    $where .= " AND fr.requester_user_id = ?";
    $params[] = $user_id;
}

if (!empty($status_filter)) {
    $where .= " AND fr.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $where .= " AND (pf.file_number LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ?)";
    $search_term = '%' . $search . '%';
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

// Get requests
$stmt = $GLOBALS['pdo']->prepare("
    SELECT fr.*, 
           pf.file_number,
           p.id as patient_id, p.first_name, p.last_name, p.hospital_number,
           u.full_name as requester,
           d.dept_name as department
    FROM file_requests fr
    JOIN patient_files pf ON fr.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u ON fr.requester_user_id = u.id
    JOIN departments d ON fr.department_id = d.id
    $where
    ORDER BY fr.request_date DESC
");
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Get counts for filters
$counts = [
    'all' => count($requests),
    'pending' => 0,
    'approved' => 0,
    'collected' => 0,
    'delivered' => 0,
    'returned' => 0,
    'rejected' => 0
];

foreach ($requests as $r) {
    if ($r['status'] == 'Pending') $counts['pending']++;
    elseif ($r['status'] == 'Approved') $counts['approved']++;
    elseif ($r['status'] == 'Collected') $counts['collected']++;
    elseif ($r['status'] == 'Delivered') $counts['delivered']++;
    elseif ($r['status'] == 'Returned') $counts['returned']++;
    elseif ($r['status'] == 'Rejected') $counts['rejected']++;
}

// Check if user can create new request (all logged-in users can)
$can_create_request = in_array($user_role, ['System Administrator', 'Records Officer', 'Doctor', 'Nurse']);
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-clipboard-check me-2"></i> File Requests</h1>
                <p class="text-muted">Manage and track file requests</p>
            </div>
            <?php if ($can_create_request): ?>
                <a href="request_file.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> New Request
                </a>
            <?php endif; ?>
        </div>

        <!-- Status Filter Buttons -->
        <div class="row mb-3">
            <div class="col">
                <div class="btn-group" role="group" style="flex-wrap: wrap; gap: 4px;">
                    <a href="?status=" class="btn btn-outline-secondary <?= empty($status_filter) ? 'active' : '' ?>">
                        All (<?= $counts['all'] ?>)
                    </a>
                    <a href="?status=Pending" class="btn btn-outline-warning <?= $status_filter == 'Pending' ? 'active' : '' ?>">
                        Pending (<?= $counts['pending'] ?>)
                        <?php if ($counts['pending'] > 0): ?>
                            <span class="badge bg-danger"><?= $counts['pending'] ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="?status=Approved" class="btn btn-outline-info <?= $status_filter == 'Approved' ? 'active' : '' ?>">
                        Approved (<?= $counts['approved'] ?>)
                    </a>
                    <a href="?status=Collected" class="btn btn-outline-primary <?= $status_filter == 'Collected' ? 'active' : '' ?>">
                        Collected (<?= $counts['collected'] ?>)
                    </a>
                    <a href="?status=Delivered" class="btn btn-outline-success <?= $status_filter == 'Delivered' ? 'active' : '' ?>">
                        Delivered (<?= $counts['delivered'] ?>)
                    </a>
                    <a href="?status=Returned" class="btn btn-outline-secondary <?= $status_filter == 'Returned' ? 'active' : '' ?>">
                        Returned (<?= $counts['returned'] ?>)
                    </a>
                    <a href="?status=Rejected" class="btn btn-outline-danger <?= $status_filter == 'Rejected' ? 'active' : '' ?>">
                        Rejected (<?= $counts['rejected'] ?>)
                    </a>
                </div>
            </div>
        </div>

        <!-- Search -->
        <div class="card mb-3">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-10">
                        <input type="hidden" name="status" value="<?= sanitize($status_filter) ?>">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by file number or patient name..." 
                               value="<?= sanitize($search) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1"></i> Search
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Requests Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="requestTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>File</th>
                                <th>Patient</th>
                                <th>Requester</th>
                                <th>Department</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <i class="bi bi-inbox fs-2 d-block text-muted"></i>
                                        <p class="text-muted">No requests found</p>
                                        <?php if ($can_create_request): ?>
                                            <a href="request_file.php" class="btn btn-primary btn-sm mt-2">
                                                <i class="bi bi-plus-circle me-1"></i> Create New Request
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($requests as $r): ?>
                                    <tr>
                                        <td>#<?= $r['id'] ?></td>
                                        <td><strong><?= sanitize($r['file_number']) ?></strong></td>
                                        <td>
                                            <?= sanitize($r['first_name'] . ' ' . $r['last_name']) ?>
                                            <br>
                                            <small class="text-muted"><?= sanitize($r['hospital_number']) ?></small>
                                        </td>
                                        <td><?= sanitize($r['requester']) ?></td>
                                        <td><?= sanitize($r['department']) ?></td>
                                        <td><?= formatDate($r['request_date']) ?></td>
                                        <td><?= getStatusBadge($r['status']) ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="request_view.php?id=<?= $r['id'] ?>" class="btn btn-info" title="View">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                
                                                <?php if ($r['status'] == 'Pending' && in_array($user_role, ['System Administrator', 'Records Officer'])): ?>
                                                    <a href="approve_request.php?id=<?= $r['id'] ?>" class="btn btn-success" title="Approve">
                                                        <i class="bi bi-check-circle"></i>
                                                    </a>
                                                    <a href="reject_request.php?id=<?= $r['id'] ?>" class="btn btn-danger" title="Reject">
                                                        <i class="bi bi-x-circle"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($r['status'] == 'Approved' && $user_role == 'Records Officer'): ?>
                                                    <a href="collect_request.php?id=<?= $r['id'] ?>" class="btn btn-primary" title="Collect">
                                                        <i class="bi bi-box-arrow-in-right"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($r['status'] == 'Collected' && $user_role == 'Records Officer'): ?>
                                                    <a href="deliver_request.php?id=<?= $r['id'] ?>" class="btn btn-success" title="Deliver">
                                                        <i class="bi bi-box-arrow-right"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($r['status'] == 'Delivered' && in_array($user_role, ['Doctor', 'Nurse'])): ?>
                                                    <a href="return_file.php?id=<?= $r['id'] ?>" class="btn btn-warning" title="Return">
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
    $('#requestTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[5, 'desc']],
        language: {
            search: "Search requests:",
            lengthMenu: "Show _MENU_ requests per page",
            info: "Showing _START_ to _END_ of _TOTAL_ requests",
        },
        columnDefs: [
            { orderable: false, targets: [7] } // Disable ordering on Actions column
        ]
    });
});
</script>

<?php include '../includes/footer.php'; ?>