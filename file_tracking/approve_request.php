<?php
// file_tracking/approve_request.php
// Approve a pending file request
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
        try {
            $pdo->beginTransaction();
            
            // Update request
            $stmt = $pdo->prepare("
                UPDATE file_requests 
                SET status = 'Approved', 
                    approver_user_id = ?, 
                    approval_date = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $request_id]);
            
            // Update file status (if not already)
            $pdo->prepare("UPDATE patient_files SET status = 'Requested' WHERE id = ?")
                ->execute([$request['file_id']]);
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Approve Request', 
                "Approved request #$request_id");
            
            // Notify requester
            createNotification(
                $request['requester_user_id'],
                "Your file request has been approved. Please collect the file.",
                "file_tracking/request_view.php?id=$request_id",
                'success'
            );
            
            $_SESSION['success'] = "Request approved successfully!";
            redirect('requests.php');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to approve request: ' . $e->getMessage();
        }
    }
}

$page_title = 'Approve Request';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-check-circle"></i> Approve Request</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="alert alert-info">
                    <p><strong>Request Details:</strong></p>
                    <p>File: <?= getFileNumber($request['file_id']) ?></p>
                    <p>Requester: <?= getUserName($request['requester_user_id']) ?></p>
                    <p>Department: <?= getDepartmentName($request['department_id']) ?></p>
                    <p>Expected Return: <?= formatDate($request['expected_return_date']) ?></p>
                    <p>Reason: <?= sanitize($request['reason'] ?? 'N/A') ?></p>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-check-circle"></i> Approve Request
                        </button>
                        <a href="requests.php" class="btn btn-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>