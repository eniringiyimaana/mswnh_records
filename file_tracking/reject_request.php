<?php
// file_tracking/reject_request.php
// Reject a pending file request
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$request_id) {
    redirect('requests.php');
}

// Get request details
$stmt = $pdo->prepare("SELECT * FROM file_requests WHERE id = ?");
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request || $request['status'] != 'Pending') {
    $_SESSION['error'] = 'Invalid request or request already processed.';
    redirect('requests.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $reason = sanitize($_POST['rejection_reason'] ?? 'No reason provided');
        
        try {
            $pdo->beginTransaction();
            
            // Update request
            $stmt = $pdo->prepare("
                UPDATE file_requests 
                SET status = 'Rejected', 
                    approver_user_id = ?, 
                    approval_date = NOW(),
                    rejection_reason = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $reason, $request_id]);
            
            // Update file status back to available
            $pdo->prepare("UPDATE patient_files SET status = 'Available' WHERE id = ?")
                ->execute([$request['file_id']]);
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Reject Request', 
                "Rejected request #$request_id - Reason: $reason");
            
            // Notify requester
            createNotification(
                $request['requester_user_id'],
                "Your file request was rejected. Reason: $reason",
                "file_tracking/requests.php",
                'danger'
            );
            
            $_SESSION['success'] = "Request rejected successfully!";
            redirect('requests.php');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to reject request: ' . $e->getMessage();
        }
    }
}

$page_title = 'Reject Request';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-x-circle"></i> Reject Request</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="alert alert-warning">
                    <p><strong>Request Details:</strong></p>
                    <p>File: <?= getFileNumber($request['file_id']) ?></p>
                    <p>Requester: <?= getUserName($request['requester_user_id']) ?></p>
                    <p>Department: <?= getDepartmentName($request['department_id']) ?></p>
                    <p>Reason: <?= sanitize($request['reason'] ?? 'N/A') ?></p>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="mb-3">
                        <label class="form-label required">Rejection Reason</label>
                        <textarea name="rejection_reason" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger btn-lg">
                            <i class="bi bi-x-circle"></i> Reject Request
                        </button>
                        <a href="requests.php" class="btn btn-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.required::after {
    content: " *";
    color: #dc3545;
    font-weight: bold;
}
</style>

<?php include '../includes/footer.php'; ?>