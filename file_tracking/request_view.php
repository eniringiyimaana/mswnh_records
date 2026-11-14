<?php
// file_tracking/request_view.php
// View detailed request information
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor', 'Nurse']);

$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$request_id) {
    redirect('requests.php');
}

// Get request details
$stmt = $pdo->prepare("
    SELECT fr.*, 
           pf.file_number, pf.status as file_status,
           p.id as patient_id, p.first_name, p.last_name, p.hospital_number,
           u1.full_name as requester_name,
           u2.full_name as approver_name,
           u3.full_name as collected_by_name,
           u4.full_name as delivered_by_name,
           u5.full_name as returned_by_name,
           d.dept_name as department_name
    FROM file_requests fr
    JOIN patient_files pf ON fr.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u1 ON fr.requester_user_id = u1.id
    LEFT JOIN users u2 ON fr.approver_user_id = u2.id
    LEFT JOIN users u3 ON fr.collected_by_user_id = u3.id
    LEFT JOIN users u4 ON fr.delivered_by_user_id = u4.id
    LEFT JOIN users u5 ON fr.returned_by_user_id = u5.id
    JOIN departments d ON fr.department_id = d.id
    WHERE fr.id = ?
");
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request) {
    redirect('requests.php');
}

$user_role = getUserRole($_SESSION['user_id']);
$page_title = 'Request Details';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-clipboard-check me-2"></i> Request Details</h1>
                <p class="text-muted">Request #<?= $request['id'] ?> - <?= $request['status'] ?></p>
            </div>
            <div>
                <?php if ($request['status'] == 'Pending' && in_array($user_role, ['System Administrator', 'Records Officer'])): ?>
                    <a href="approve_request.php?id=<?= $request['id'] ?>" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i> Approve
                    </a>
                    <a href="reject_request.php?id=<?= $request['id'] ?>" class="btn btn-danger">
                        <i class="bi bi-x-circle me-1"></i> Reject
                    </a>
                <?php endif; ?>
                
                <?php if ($request['status'] == 'Approved' && in_array($user_role, ['Records Officer'])): ?>
                    <a href="collect_request.php?id=<?= $request['id'] ?>" class="btn btn-primary">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Collect File
                    </a>
                <?php endif; ?>
                
                <?php if ($request['status'] == 'Collected' && in_array($user_role, ['Records Officer'])): ?>
                    <a href="deliver_request.php?id=<?= $request['id'] ?>" class="btn btn-success">
                        <i class="bi bi-box-arrow-right me-1"></i> Deliver File
                    </a>
                <?php endif; ?>
                
                <?php if ($request['status'] == 'Delivered' && in_array($user_role, ['Doctor', 'Nurse'])): ?>
                    <a href="return_file.php?id=<?= $request['id'] ?>" class="btn btn-warning">
                        <i class="bi bi-arrow-return-left me-1"></i> Return File
                    </a>
                <?php endif; ?>
                
                <a href="requests.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle me-2"></i> Request Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <tr>
                                <th width="35%">Request ID</th>
                                <td>#<?= $request['id'] ?></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><?= getStatusBadge($request['status']) ?></td>
                            </tr>
                            <tr>
                                <th>File Number</th>
                                <td><strong><?= sanitize($request['file_number']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>Patient</th>
                                <td>
                                    <?= sanitize($request['first_name'] . ' ' . $request['last_name']) ?>
                                    <br>
                                    <small class="text-muted"><?= sanitize($request['hospital_number']) ?></small>
                                </td>
                            </tr>
                            <tr>
                                <th>Requester</th>
                                <td><?= sanitize($request['requester_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Department</th>
                                <td><?= sanitize($request['department_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Request Date</th>
                                <td><?= formatDate($request['request_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Expected Return</th>
                                <td><?= formatDate($request['expected_return_date']) ?></td>
                            </tr>
                            <tr>
                                <th>Reason</th>
                                <td><?= nl2br(sanitize($request['reason'] ?? 'N/A')) ?></td>
                            </tr>
                            <?php if ($request['rejection_reason']): ?>
                                <tr>
                                    <th class="text-danger">Rejection Reason</th>
                                    <td class="text-danger"><?= nl2br(sanitize($request['rejection_reason'])) ?></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-clock-history me-2"></i> Workflow Timeline</h5>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <!-- Request Submitted -->
                            <div class="timeline-item">
                                <div class="timeline-icon bg-primary">
                                    <i class="bi bi-send"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6>Request Submitted</h6>
                                    <p><?= sanitize($request['requester_name']) ?></p>
                                    <small class="text-muted"><?= formatDate($request['request_date']) ?></small>
                                </div>
                            </div>
                            
                            <?php if ($request['approver_name']): ?>
                            <!-- Approved -->
                            <div class="timeline-item">
                                <div class="timeline-icon bg-success">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6>Approved</h6>
                                    <p>By: <?= sanitize($request['approver_name']) ?></p>
                                    <small class="text-muted"><?= formatDate($request['approval_date']) ?></small>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($request['collected_by_name']): ?>
                            <!-- Collected -->
                            <div class="timeline-item">
                                <div class="timeline-icon bg-info">
                                    <i class="bi bi-box-arrow-in-right"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6>Collected</h6>
                                    <p>By: <?= sanitize($request['collected_by_name']) ?></p>
                                    <small class="text-muted"><?= formatDate($request['collection_date']) ?></small>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($request['delivered_by_name']): ?>
                            <!-- Delivered -->
                            <div class="timeline-item">
                                <div class="timeline-icon bg-success">
                                    <i class="bi bi-box-arrow-right"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6>Delivered</h6>
                                    <p>By: <?= sanitize($request['delivered_by_name']) ?></p>
                                    <small class="text-muted"><?= formatDate($request['delivery_date']) ?></small>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($request['returned_by_name']): ?>
                            <!-- Returned -->
                            <div class="timeline-item">
                                <div class="timeline-icon bg-secondary">
                                    <i class="bi bi-arrow-return-left"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6>Returned</h6>
                                    <p>By: <?= sanitize($request['returned_by_name']) ?></p>
                                    <small class="text-muted"><?= formatDate($request['return_date']) ?></small>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($request['status'] == 'Rejected'): ?>
                            <!-- Rejected -->
                            <div class="timeline-item">
                                <div class="timeline-icon bg-danger">
                                    <i class="bi bi-x-circle"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6>Rejected</h6>
                                    <p>By: <?= sanitize($request['approver_name']) ?></p>
                                    <small class="text-muted"><?= formatDate($request['approval_date']) ?></small>
                                    <?php if ($request['rejection_reason']): ?>
                                        <p class="text-danger small">Reason: <?= sanitize($request['rejection_reason']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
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
.bg-info { background: #17a2b8; }
.bg-secondary { background: #6c757d; }
.bg-danger { background: #e74c3c; }
</style>

<?php include '../includes/footer.php'; ?>