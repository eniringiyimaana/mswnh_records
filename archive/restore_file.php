<?php
// archive/restore_file.php
// Restore a file from archive
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$archive_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$archive_id) {
    redirect('index.php');
}

// Get archive details
$stmt = $pdo->prepare("
    SELECT a.*, pf.file_number, pf.id as file_id,
           p.first_name, p.last_name, p.hospital_number
    FROM archives a
    JOIN patient_files pf ON a.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    WHERE a.id = ?
");
$stmt->execute([$archive_id]);
$archive = $stmt->fetch();

if (!$archive) {
    redirect('index.php');
}

// Check if already destroyed
if ($archive['destroyed']) {
    $_SESSION['error'] = 'This file has been destroyed and cannot be restored.';
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Delete from archives (or mark as restored)
            $stmt = $pdo->prepare("DELETE FROM archives WHERE id = ?");
            $stmt->execute([$archive_id]);
            
            // Update file status back to available
            $pdo->prepare("UPDATE patient_files SET status = 'Available' WHERE id = ?")
                ->execute([$archive['file_id']]);
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Restore Archive', 
                "Restored file #{$archive['file_id']} from archive");
            
            $_SESSION['success'] = "File '{$archive['file_number']}' restored successfully!";
            redirect('index.php');
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$page_title = 'Restore File';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-arrow-counterclockwise"></i> Restore File</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Confirm Restore</h5>
                    <p>Are you sure you want to restore the following file from archive?</p>
                    
                    <table class="table table-bordered">
                        <tr>
                            <th width="200">File Number</th>
                            <td><strong><?= sanitize($archive['file_number']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Patient</th>
                            <td><?= sanitize($archive['first_name'] . ' ' . $archive['last_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Hospital #</th>
                            <td><?= sanitize($archive['hospital_number']) ?></td>
                        </tr>
                        <tr>
                            <th>Archived Date</th>
                            <td><?= formatDate($archive['archived_date']) ?></td>
                        </tr>
                        <tr>
                            <th>Retention Period</th>
                            <td><?= $archive['retention_period_months'] ?> months</td>
                        </tr>
                        <tr>
                            <th>Expiry Date</th>
                            <td><?= formatDate($archive['expiry_date']) ?></td>
                        </tr>
                        <tr>
                            <th>Archived By</th>
                            <td><?= getUserName($archive['archived_by_user_id']) ?></td>
                        </tr>
                        <tr>
                            <th>Reason</th>
                            <td><?= sanitize($archive['archival_reason'] ?? 'N/A') ?></td>
                        </tr>
                    </table>
                    
                    <p class="text-success">
                        <i class="bi bi-check-circle"></i>
                        Restoring will make the file available again in the system.
                    </p>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-arrow-counterclockwise"></i> Restore File
                        </button>
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>