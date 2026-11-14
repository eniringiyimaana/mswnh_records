<?php
// archive/destroy_file.php
// Permanently destroy an expired file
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
    $_SESSION['error'] = 'This file has already been destroyed.';
    redirect('index.php');
}

// Check if expired
if ($archive['expiry_date'] >= date('Y-m-d')) {
    $_SESSION['error'] = 'This file has not expired yet. It can only be destroyed after expiry.';
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $destruction_reason = sanitize($_POST['destruction_reason'] ?? '');
        $certificate_number = 'DEST-' . date('Y') . '-' . str_pad($archive_id, 4, '0', STR_PAD_LEFT);
        
        try {
            $pdo->beginTransaction();
            
            // Update archive record
            $stmt = $pdo->prepare("
                UPDATE archives SET
                    destroyed = 1,
                    destruction_date = CURDATE(),
                    destruction_reason = ?,
                    destruction_certificate = ?,
                    destroyed_by_user_id = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $destruction_reason,
                $certificate_number,
                $_SESSION['user_id'],
                $archive_id
            ]);
            
            // Update file status
            $pdo->prepare("UPDATE patient_files SET status = 'Destroyed' WHERE id = ?")
                ->execute([$archive['file_id']]);
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Destroy File', 
                "Destroyed file #{$archive['file_id']} - Certificate: $certificate_number");
            
            $_SESSION['success'] = "File '{$archive['file_number']}' destroyed successfully!";
            redirect('index.php');
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

$page_title = 'Destroy File';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-trash"></i> Permanently Destroy File</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="alert alert-danger">
                    <h5><i class="bi bi-exclamation-triangle"></i> Permanent Destruction</h5>
                    <p><strong>This action cannot be undone!</strong></p>
                    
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
                            <th>Expiry Date</th>
                            <td class="text-danger"><strong><?= formatDate($archive['expiry_date']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Days Expired</th>
                            <td class="text-danger">
                                <?php 
                                $days_expired = (new DateTime())->diff(new DateTime($archive['expiry_date']))->days;
                                echo "<strong>$days_expired days</strong>";
                                ?>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="text-danger">
                        <i class="bi bi-exclamation-circle"></i>
                        Once destroyed, the file cannot be recovered. A destruction certificate will be generated.
                    </p>
                </div>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="mb-3">
                        <label class="form-label required">Destruction Reason *</label>
                        <textarea name="destruction_reason" class="form-control" rows="3" required></textarea>
                        <div class="form-text">Provide a detailed reason for destroying this file.</div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Certificate Number:</strong> DEST-<?= date('Y') ?>-<?= str_pad($archive_id, 4, '0', STR_PAD_LEFT) ?>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger btn-lg" 
                                onclick="return confirm('PERMANENTLY destroy this file? This cannot be undone!')">
                            <i class="bi bi-trash"></i> Permanently Destroy File
                        </button>
                        <a href="index.php" class="btn btn-secondary btn-lg">Cancel</a>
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