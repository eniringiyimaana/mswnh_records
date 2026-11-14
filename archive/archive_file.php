<?php
// archive/archive_file.php
// Archive a patient file
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$page_title = 'Archive File';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

$error = '';
$success = '';

// Get available files for archiving
$available_files = $pdo->query("
    SELECT pf.id, pf.file_number, pf.status,
           p.first_name, p.last_name, p.hospital_number,
           pf.created_at
    FROM patient_files pf
    JOIN patients p ON pf.patient_id = p.id
    WHERE pf.status IN ('Available', 'Checked Out')
    AND pf.id NOT IN (SELECT file_id FROM archives WHERE destroyed = 0)
    ORDER BY pf.file_number
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $file_id = (int)$_POST['file_id'];
        $retention_period = (int)($_POST['retention_period'] ?? 60);
        $reason = sanitize($_POST['reason'] ?? '');
        
        if (!$file_id) {
            $error = 'Please select a file to archive.';
        } elseif ($retention_period < 12) {
            $error = 'Retention period must be at least 12 months.';
        } else {
            try {
                // Check if file is already archived
                $check = $pdo->prepare("SELECT id FROM archives WHERE file_id = ? AND destroyed = 0");
                $check->execute([$file_id]);
                if ($check->rowCount() > 0) {
                    $error = 'This file is already archived.';
                } else {
                    $pdo->beginTransaction();
                    
                    // Insert into archives
                    $stmt = $pdo->prepare("
                        INSERT INTO archives (
                            file_id, archived_date, retention_period_months,
                            archival_reason, archived_by_user_id
                        ) VALUES (?, CURDATE(), ?, ?, ?)
                    ");
                    $stmt->execute([$file_id, $retention_period, $reason, $_SESSION['user_id']]);
                    
                    // Update file status
                    $pdo->prepare("UPDATE patient_files SET status = 'Archived' WHERE id = ?")
                        ->execute([$file_id]);
                    
                    $pdo->commit();
                    
                    logAudit($_SESSION['user_id'], 'Archive File', 
                        "Archived file #$file_id with retention period of $retention_period months");
                    
                    $_SESSION['success'] = "File archived successfully!";
                    redirect('index.php');
                }
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-archive"></i> Archive File</h1>
                <p class="text-muted">Move a patient file to archive storage</p>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Archives
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i>
                <strong>Error!</strong> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-file-earmark-arrow-up"></i> Archive File</h5>
            </div>
            <div class="card-body">
                <?php if (empty($available_files)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        No files are available for archiving. All files are either already archived or in use.
                    </div>
                    <a href="index.php" class="btn btn-secondary">Back to Archives</a>
                <?php else: ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label required">Select File *</label>
                                    <select name="file_id" class="form-select" required>
                                        <option value="">Select a file...</option>
                                        <?php foreach ($available_files as $file): ?>
                                            <option value="<?= $file['id'] ?>">
                                                <?= sanitize($file['file_number']) ?> - 
                                                <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?>
                                                (<?= sanitize($file['hospital_number']) ?>)
                                                - <?= $file['status'] ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">Only available or checked out files can be archived.</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Retention Period (months) *</label>
                                    <input type="number" name="retention_period" class="form-control" 
                                           value="60" min="12" max="240" required>
                                    <div class="form-text">Minimum 12 months, maximum 240 months (20 years).</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Reason for Archiving</label>
                            <textarea name="reason" class="form-control" rows="3" 
                                      placeholder="Enter reason for archiving this file..."></textarea>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Note:</strong> Once archived, the file will be moved to archive storage and cannot be requested until restored.
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-archive"></i> Archive File
                            </button>
                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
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