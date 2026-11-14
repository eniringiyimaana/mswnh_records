<?php
// admin/backups/restore.php
// Restore database from backup file
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$backup_file = isset($_GET['file']) ? $_GET['file'] : '';
$backup_dir = '../../backups/sql/';

if (empty($backup_file)) {
    redirect('index.php');
}

// Security: Prevent directory traversal
$backup_file = basename($backup_file);
$filepath = $backup_dir . $backup_file;

if (!file_exists($filepath)) {
    $_SESSION['error'] = 'Backup file not found.';
    redirect('index.php');
}

$page_title = 'Restore Database';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
include '../../includes/breadcrumb.php';

$error = '';
$success = '';
$file_size = filesize($filepath);
$file_size_formatted = '';
if ($file_size < 1024) {
    $file_size_formatted = $file_size . ' B';
} elseif ($file_size < 1024 * 1024) {
    $file_size_formatted = number_format($file_size / 1024, 2) . ' KB';
} else {
    $file_size_formatted = number_format($file_size / 1024 / 1024, 2) . ' MB';
}

// Get backup details from database
$stmt = $pdo->prepare("
    SELECT b.*, u.full_name as created_by_name
    FROM backups b
    JOIN users u ON b.created_by_user_id = u.id
    WHERE b.backup_file = ?
");
$stmt->execute([$backup_file]);
$backup_info = $stmt->fetch();

// Handle restore
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $confirm = $_POST['confirm'] ?? '';
        if ($confirm !== 'RESTORE') {
            $error = 'Please type "RESTORE" to confirm.';
        } else {
            try {
                // Read SQL file
                $sql = file_get_contents($filepath);
                if ($sql === false) {
                    throw new Exception('Failed to read backup file.');
                }
                
                // Split SQL into individual statements
                $statements = array_filter(
                    array_map('trim', explode(';', $sql)),
                    function($stmt) {
                        return !empty($stmt) && strpos($stmt, '/*') !== 0;
                    }
                );
                
                $pdo->beginTransaction();
                $executed = 0;
                
                foreach ($statements as $statement) {
                    if (!empty($statement)) {
                        try {
                            $pdo->exec($statement . ';');
                            $executed++;
                        } catch (PDOException $e) {
                            // Skip errors for DROP TABLE if table doesn't exist
                            if (strpos($e->getMessage(), 'Unknown table') === false) {
                                throw $e;
                            }
                        }
                    }
                }
                
                $pdo->commit();
                
                logAudit($_SESSION['user_id'], 'Restore Backup', 
                    "Restored database from backup: {$backup_file} ({$executed} statements executed)");
                
                $success = "Database restored successfully! {$executed} SQL statements executed.";
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Restore failed: ' . $e->getMessage();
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
                <h1><i class="bi bi-arrow-counterclockwise"></i> Restore Database</h1>
                <p class="text-muted">Restore database from backup file</p>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Backups
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i>
                <strong>Error!</strong> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i>
                <strong>Success!</strong> <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Backup Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="bi bi-info-circle"></i> Backup Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm">
                            <tr>
                                <th width="150">File Name</th>
                                <td><strong><?= sanitize($backup_file) ?></strong></td>
                            </tr>
                            <tr>
                                <th>File Size</th>
                                <td><?= $file_size_formatted ?></td>
                            </tr>
                            <tr>
                                <th>Created By</th>
                                <td><?= $backup_info ? sanitize($backup_info['created_by_name']) : 'Unknown' ?></td>
                            </tr>
                            <tr>
                                <th>Created Date</th>
                                <td><?= $backup_info ? formatDate($backup_info['created_at']) : 'Unknown' ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Warning!</strong>
                            <ul class="mb-0">
                                <li>Restoring will replace the current database.</li>
                                <li>All current data will be lost if not backed up.</li>
                                <li>This operation cannot be undone.</li>
                                <li>Make sure you have a recent backup before restoring.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Restore Form -->
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h5><i class="bi bi-exclamation-triangle"></i> Confirm Restore</h5>
            </div>
            <div class="card-body">
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">
                            Type <strong>RESTORE</strong> to confirm:
                        </label>
                        <input type="text" name="confirm" class="form-control" 
                               placeholder="Type RESTORE here" required>
                        <div class="form-text">You must type exactly "RESTORE" in uppercase.</div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger btn-lg">
                            <i class="bi bi-arrow-counterclockwise"></i> Restore Database
                        </button>
                        <a href="index.php" class="btn btn-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Additional Tips -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="bi bi-lightbulb"></i> Restore Tips</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-check-circle text-success fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>Always Backup First</h6>
                                <p class="text-muted">Create a backup before restoring to avoid data loss.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-test-tube text-warning fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>Test in Development</h6>
                                <p class="text-muted">Test restore process in a development environment first.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-clock text-primary fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>Be Patient</h6>
                                <p class="text-muted">Large backups may take several minutes to restore.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function() {
    'use strict';
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<style>
.card {
    border-radius: 12px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    border: none;
}
.card-header {
    background: transparent;
    border-bottom: 1px solid rgba(0,0,0,0.05);
    padding: 15px 20px;
}
.card-header h5 {
    margin: 0;
    font-weight: 600;
    color: #2c3e50;
}
.table-sm th {
    color: #6c757d;
    font-weight: 500;
}
.alert ul {
    padding-left: 20px;
}
</style>

<?php include '../../includes/footer.php'; ?>