<?php
// file_tracking/movements_view.php
// View detailed movement information
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

$movement_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$movement_id) {
    redirect('movements.php');
}

// Get movement details
$stmt = $pdo->prepare("
    SELECT fm.*, 
           pf.file_number,
           p.id as patient_id, p.first_name, p.last_name, p.hospital_number,
           d1.dept_name as from_dept, 
           d2.dept_name as to_dept,
           u.full_name as moved_by
    FROM file_movements fm
    JOIN patient_files pf ON fm.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    LEFT JOIN departments d1 ON fm.from_department_id = d1.id
    LEFT JOIN departments d2 ON fm.to_department_id = d2.id
    JOIN users u ON fm.moved_by_user_id = u.id
    WHERE fm.id = ?
");
$stmt->execute([$movement_id]);
$movement = $stmt->fetch();

if (!$movement) {
    redirect('movements.php');
}

// Get previous and next movement for navigation
$prev = $pdo->prepare("
    SELECT id FROM file_movements WHERE id < ? ORDER BY id DESC LIMIT 1
");
$prev->execute([$movement_id]);
$prev_id = $prev->fetchColumn();

$next = $pdo->prepare("
    SELECT id FROM file_movements WHERE id > ? ORDER BY id ASC LIMIT 1
");
$next->execute([$movement_id]);
$next_id = $next->fetchColumn();

// Get all movements for this file
$file_movements = $pdo->prepare("
    SELECT fm.id, fm.status, fm.movement_date, d2.dept_name as to_dept
    FROM file_movements fm
    LEFT JOIN departments d2 ON fm.to_department_id = d2.id
    WHERE fm.file_id = ?
    ORDER BY fm.movement_date DESC
    LIMIT 10
");
$file_movements->execute([$movement['file_id']]);
$related_movements = $file_movements->fetchAll();

$page_title = 'Movement Details';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-arrow-left-right me-2"></i> Movement Details</h1>
                <p class="text-muted">Movement #<?= $movement['id'] ?> - <?= sanitize($movement['file_number']) ?></p>
            </div>
            <div>
                <?php if ($prev_id): ?>
                    <a href="movements_view.php?id=<?= $prev_id ?>" class="btn btn-secondary">
                        <i class="bi bi-chevron-left me-1"></i> Previous
                    </a>
                <?php endif; ?>
                <?php if ($next_id): ?>
                    <a href="movements_view.php?id=<?= $next_id ?>" class="btn btn-secondary">
                        Next <i class="bi bi-chevron-right me-1"></i>
                    </a>
                <?php endif; ?>
                <a href="movements.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
                <a href="../records/view_file.php?id=<?= $movement['file_id'] ?>" class="btn btn-info">
                    <i class="bi bi-folder me-1"></i> View File
                </a>
            </div>
        </div>

        <div class="row">
            <!-- Movement Information -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle me-2"></i> Movement Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <tr>
                                <th width="35%">Movement ID</th>
                                <td>#<?= $movement['id'] ?></td>
                            </tr>
                            <tr>
                                <th>File Number</th>
                                <td>
                                    <a href="../records/view_file.php?id=<?= $movement['file_id'] ?>">
                                        <strong><?= sanitize($movement['file_number']) ?></strong>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <th>Patient</th>
                                <td>
                                    <a href="../patients/view.php?id=<?= $movement['patient_id'] ?>">
                                        <?= sanitize($movement['first_name'] . ' ' . $movement['last_name']) ?>
                                    </a>
                                    <br>
                                    <small class="text-muted"><?= sanitize($movement['hospital_number']) ?></small>
                                </td>
                            </tr>
                            <tr>
                                <th>From Department</th>
                                <td><?= sanitize($movement['from_dept'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th>To Department</th>
                                <td><strong><?= sanitize($movement['to_dept']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>Moved By</th>
                                <td><?= sanitize($movement['moved_by']) ?></td>
                            </tr>
                            <tr>
                                <th>Movement Date</th>
                                <td><?= formatDate($movement['movement_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Expected Return Date</th>
                                <td><?= formatDate($movement['expected_return_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Actual Return Date</th>
                                <td><?= formatDate($movement['actual_return_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><?= getStatusBadge($movement['status']) ?></td>
                            </tr>
                            <?php if ($movement['reason']): ?>
                                <tr>
                                    <th>Reason</th>
                                    <td><?= nl2br(sanitize($movement['reason'])) ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php if ($movement['notes']): ?>
                                <tr>
                                    <th>Notes</th>
                                    <td><?= nl2br(sanitize($movement['notes'])) ?></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Timeline & Related -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-clock-history me-2"></i> Movement Timeline</h5>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <div class="timeline-item">
                                <div class="timeline-icon bg-primary">
                                    <i class="bi bi-arrow-right"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6>File Moved</h6>
                                    <p>
                                        <?= sanitize($movement['from_dept'] ?? 'N/A') ?>
                                        <i class="bi bi-arrow-right"></i>
                                        <?= sanitize($movement['to_dept']) ?>
                                    </p>
                                    <small class="text-muted">
                                        By: <?= sanitize($movement['moved_by']) ?>
                                        <br>
                                        <?= formatDate($movement['movement_date']) ?>
                                    </small>
                                </div>
                            </div>

                            <?php if ($movement['expected_return_date']): ?>
                                <div class="timeline-item">
                                    <div class="timeline-icon bg-warning">
                                        <i class="bi bi-calendar"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <h6>Expected Return</h6>
                                        <p><?= formatDate($movement['expected_return_date']) ?></p>
                                        <?php if ($movement['status'] == 'Overdue'): ?>
                                            <span class="badge bg-danger">Overdue</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($movement['actual_return_date']): ?>
                                <div class="timeline-item">
                                    <div class="timeline-icon bg-success">
                                        <i class="bi bi-check-circle"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <h6>Returned</h6>
                                        <p><?= formatDate($movement['actual_return_date']) ?></p>
                                        <?php if ($movement['expected_return_date'] && strtotime($movement['actual_return_date']) > strtotime($movement['expected_return_date'])): ?>
                                            <span class="badge bg-warning">Late Return</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Related Movements -->
                <?php if (!empty($related_movements)): ?>
                    <div class="card mt-3">
                        <div class="card-header">
                            <h5><i class="bi bi-list-ul me-2"></i> Recent Movements for this File</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>To</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($related_movements as $rel): ?>
                                            <tr>
                                                <td>#<?= $rel['id'] ?></td>
                                                <td><?= sanitize($rel['to_dept'] ?? 'N/A') ?></td>
                                                <td><?= formatDate($rel['movement_date']) ?></td>
                                                <td><?= getStatusBadge($rel['status']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}
.timeline-item {
    position: relative;
    margin-bottom: 20px;
}
.timeline-item:last-child {
    margin-bottom: 0;
}
.timeline-icon {
    position: absolute;
    left: -30px;
    top: 0;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}
.timeline-icon i {
    font-size: 14px;
}
.timeline-content {
    padding-left: 15px;
    border-left: 2px solid #e9ecef;
}
.timeline-item:last-child .timeline-content {
    border-left: none;
}
.timeline-content h6 {
    margin: 0 0 2px 0;
    font-weight: 600;
}
.timeline-content p {
    margin: 0 0 2px 0;
    font-size: 14px;
}
.bg-primary { background: #3498db; }
.bg-success { background: #27ae60; }
.bg-warning { background: #f39c12; }
.bg-danger { background: #e74c3c; }
.bg-secondary { background: #6c757d; }
</style>

<?php include '../includes/footer.php'; ?>