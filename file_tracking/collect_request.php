<?php
// file_tracking/collect_request.php
// Collect file for an approved request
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

if (!$request || $request['status'] != 'Approved') {
    $_SESSION['error'] = 'Invalid request or request not approved.';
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
                SET status = 'Collected', 
                    collection_date = NOW(),
                    collected_by_user_id = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $request_id]);
            
            // Update file status
            $pdo->prepare("UPDATE patient_files SET status = 'Checked Out' WHERE id = ?")
                ->execute([$request['file_id']]);
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Collect Request', 
                "Collected file for request #$request_id");
            
            // Notify requester
            createNotification(
                $request['requester_user_id'],
                "Your file has been collected and is ready for delivery.",
                "file_tracking/request_view.php?id=$request_id",
                'info'
            );
            
            $_SESSION['success'] = "File collected successfully!";
            redirect('requests.php');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to collect file: ' . $e->getMessage();
        }
    }
}

$page_title = 'Collect File';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-box-arrow-in-right"></i> Collect File</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="alert alert-info">
                    <p><strong>File:</strong> <?= getFileNumber($request['file_id']) ?></p>
                    <p><strong>Requester:</strong> <?= getUserName($request['requester_user_id']) ?></p>
                    <p><strong>Department:</strong> <?= getDepartmentName($request['department_id']) ?></p>
                    <p><strong>Expected Return:</strong> <?= formatDate($request['expected_return_date']) ?></p>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle"></i> Confirm Collection
                        </button>
                        <a href="requests.php" class="btn btn-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>