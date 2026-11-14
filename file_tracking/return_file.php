<?php
// file_tracking/return_file.php
// Return a delivered file - COMPLETE
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor', 'Nurse']);

// Get the movement ID (works with both 'id' and 'movement_id' parameters)
$movement_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$movement_id && isset($_GET['movement_id'])) {
    $movement_id = (int)$_GET['movement_id'];
}

if (!$movement_id) {
    $_SESSION['error'] = 'Movement ID required.';
    redirect('movements.php');
}

// Get movement details
$stmt = $pdo->prepare("
    SELECT fm.*, 
           pf.id as file_id, 
           pf.file_number,
           p.first_name, p.last_name, p.hospital_number,
           u.full_name as moved_by,
           d.dept_name as department
    FROM file_movements fm
    JOIN patient_files pf ON fm.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u ON fm.moved_by_user_id = u.id
    JOIN departments d ON fm.to_department_id = d.id
    WHERE fm.id = ?
");
$stmt->execute([$movement_id]);
$movement = $stmt->fetch();

if (!$movement) {
    $_SESSION['error'] = 'Movement not found.';
    redirect('movements.php');
}

// Check if already returned
if ($movement['status'] == 'Returned') {
    $_SESSION['error'] = 'This file has already been returned.';
    redirect('movements.php');
}

$error = '';

// Handle return confirmation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Update movement status
            $stmt = $pdo->prepare("
                UPDATE file_movements 
                SET status = 'Returned', 
                    actual_return_date = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$movement_id]);
            
            // Update file status back to available
            $pdo->prepare("UPDATE patient_files SET status = 'Available' WHERE id = ?")
                ->execute([$movement['file_id']]);
            
            // Check if there's a related request and update it
            $stmt = $pdo->prepare("
                UPDATE file_requests 
                SET status = 'Returned', 
                    return_date = NOW(),
                    returned_by_user_id = ?
                WHERE file_id = ? AND status = 'Delivered'
            ");
            $stmt->execute([$_SESSION['user_id'], $movement['file_id']]);
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Return File', 
                "Returned file #{$movement['file_id']} from movement #$movement_id");
            
            // Create notification
            createNotification(
                $_SESSION['user_id'],
                "File {$movement['file_number']} has been returned successfully.",
                "file_tracking/movements_view.php?id=$movement_id",
                'success'
            );
            
            $_SESSION['success'] = "File returned successfully!";
            redirect('movements.php');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to return file: ' . $e->getMessage();
        }
    }
}

$page_title = 'Return File';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-arrow-return-left me-2"></i> Return File</h1>
            <p class="text-muted">Confirm file return</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-warning">
                <h5><i class="bi bi-exclamation-triangle me-2"></i> Confirm File Return</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <p><strong>File Details:</strong></p>
                    <table class="table table-bordered">
                        <tr>
                            <th width="30%">File Number</th>
                            <td><strong><?= sanitize($movement['file_number']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Patient</th>
                            <td><?= sanitize($movement['first_name'] . ' ' . $movement['last_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Hospital #</th>
                            <td><?= sanitize($movement['hospital_number']) ?></td>
                        </tr>
                        <tr>
                            <th>Current Location</th>
                            <td><?= sanitize($movement['department']) ?></td>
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
                            <th>Expected Return</th>
                            <td><?= formatDate($movement['expected_return_date']) ?></td>
                        </tr>
                    </table>
                </div>

                <div class="alert alert-warning">
                    <i class="bi bi-info-circle me-2"></i>
                    <strong>Note:</strong> Returning this file will:
                    <ul class="mb-0 mt-2">
                        <li>✅ Mark the file as <strong>Available</strong></li>
                        <li>✅ Update the movement status to <strong>Returned</strong></li>
                        <li>✅ Record the return date</li>
                        <li>✅ Notify the requester</li>
                    </ul>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-arrow-return-left me-1"></i> Confirm Return
                        </button>
                        <a href="movements.php" class="btn btn-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>