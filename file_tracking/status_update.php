<?php
// file_tracking/status_update.php
// Update file status manually
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$file_id = isset($_GET['file_id']) ? (int)$_GET['file_id'] : 0;

if (!$file_id) {
    $_SESSION['error'] = 'File ID required.';
    redirect('movements.php');
}

// Get file details
$stmt = $pdo->prepare("
    SELECT pf.*, p.first_name, p.last_name, p.hospital_number
    FROM patient_files pf
    JOIN patients p ON pf.patient_id = p.id
    WHERE pf.id = ?
");
$stmt->execute([$file_id]);
$file = $stmt->fetch();

if (!$file) {
    $_SESSION['error'] = 'File not found.';
    redirect('movements.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $status = sanitize($_POST['status']);
        $notes = sanitize($_POST['notes'] ?? '');
        
        try {
            $pdo->beginTransaction();
            
            // Update file status
            $stmt = $pdo->prepare("UPDATE patient_files SET status = ? WHERE id = ?");
            $stmt->execute([$status, $file_id]);
            
            // Add movement record for status change
            $stmt = $pdo->prepare("
                INSERT INTO file_movements (
                    file_id, to_department_id, moved_by_user_id, 
                    movement_date, status, notes
                ) VALUES (?, 12, ?, NOW(), ?, ?)
            ");
            $stmt->execute([$file_id, $_SESSION['user_id'], $status, $notes]);
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Update Status', 
                "Updated file #$file_id status to $status");
            
            $_SESSION['success'] = "Status updated successfully!";
            redirect('movements.php');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to update status: ' . $e->getMessage();
        }
    }
}

$page_title = 'Update Status';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-pencil-square"></i> Update File Status</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="alert alert-info">
                    <p><strong>File:</strong> <?= sanitize($file['file_number']) ?></p>
                    <p><strong>Patient:</strong> <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?></p>
                    <p><strong>Current Status:</strong> 
                        <span class="badge bg-<?= 
                            $file['status'] == 'Available' ? 'success' :
                            ($file['status'] == 'Requested' ? 'warning' :
                            ($file['status'] == 'In Transit' ? 'info' :
                            ($file['status'] == 'Checked Out' ? 'primary' :
                            ($file['status'] == 'Missing' ? 'danger' :
                            ($file['status'] == 'Archived' ? 'secondary' : 'dark')))))
                        ?>">
                            <?= $file['status'] ?>
                        </span>
                    </p>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="mb-3">
                        <label class="form-label required">New Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Available" <?= $file['status'] == 'Available' ? 'selected' : '' ?>>Available</option>
                            <option value="Requested" <?= $file['status'] == 'Requested' ? 'selected' : '' ?>>Requested</option>
                            <option value="In Transit" <?= $file['status'] == 'In Transit' ? 'selected' : '' ?>>In Transit</option>
                            <option value="Checked Out" <?= $file['status'] == 'Checked Out' ? 'selected' : '' ?>>Checked Out</option>
                            <option value="Missing" <?= $file['status'] == 'Missing' ? 'selected' : '' ?>>Missing</option>
                            <option value="Archived" <?= $file['status'] == 'Archived' ? 'selected' : '' ?>>Archived</option>
                            <option value="Destroyed" <?= $file['status'] == 'Destroyed' ? 'selected' : '' ?>>Destroyed</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Update Status
                        </button>
                        <a href="movements.php" class="btn btn-secondary">Cancel</a>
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