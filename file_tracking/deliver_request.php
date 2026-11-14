<?php
// file_tracking/deliver_request.php
// Deliver file to requester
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

if (!$request || $request['status'] != 'Collected') {
    $_SESSION['error'] = 'Invalid request or file not collected.';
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
                SET status = 'Delivered', 
                    delivery_date = NOW(),
                    delivered_by_user_id = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $request_id]);
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Deliver Request', 
                "Delivered file for request #$request_id");
            
            // Notify requester
            createNotification(
                $request['requester_user_id'],
                "Your file has been delivered. Please return it by " . formatDate($request['expected_return_date']),
                "file_tracking/request_view.php?id=$request_id",
                'success'
            );
            
            $_SESSION['success'] = "File delivered successfully!";
            redirect('requests.php');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to deliver file: ' . $e->getMessage();
        }
    }
}

$page_title = 'Deliver File';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-box-arrow-right"></i> Deliver File</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="alert alert-success">
                    <p><strong>File:</strong> <?= getFileNumber($request['file_id']) ?></p>
                    <p><strong>Requester:</strong> <?= getUserName($request['requester_user_id']) ?></p>
                    <p><strong>Department:</strong> <?= getDepartmentName($request['department_id']) ?></p>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-check-circle"></i> Confirm Delivery
                        </button>
                        <a href="requests.php" class="btn btn-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>