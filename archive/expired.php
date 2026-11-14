<?php
// archive/expired.php
// View all expired files ready for destruction
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$page_title = 'Expired Files';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

// Get expired files
$expired_files = $pdo->query("
    SELECT a.*, 
           pf.file_number,
           p.first_name, p.last_name, p.hospital_number,
           u.full_name as archived_by_name,
           DATEDIFF(CURDATE(), a.expiry_date) as days_expired
    FROM archives a
    JOIN patient_files pf ON a.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u ON a.archived_by_user_id = u.id
    WHERE a.expiry_date < CURDATE() 
    AND a.destroyed = 0
    ORDER BY a.expiry_date ASC
")->fetchAll();

$expired_count = count($expired_files);
$total_size = 0; // Not applicable for digital files

// Bulk destroy
if (isset($_POST['bulk_destroy']) && !empty($_POST['archive_ids'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $ids = array_map('intval', $_POST['archive_ids']);
    $ids_placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    $reason = sanitize($_POST['bulk_reason'] ?? 'Bulk destruction of expired files');
    
    try {
        $pdo->beginTransaction();
        
        foreach ($ids as $id) {
            $archive = $pdo->prepare("SELECT file_id FROM archives WHERE id = ?");
            $archive->execute([$id]);
            $file_id = $archive->fetchColumn();
            
            if ($file_id) {
                $certificate_number = 'DEST-' . date('Y') . '-' . str_pad($id, 4, '0', STR_PAD_LEFT);
                
                $stmt = $pdo->prepare("
                    UPDATE archives SET
                        destroyed = 1,
                        destruction_date = CURDATE(),
                        destruction_reason = ?,
                        destruction_certificate = ?,
                        destroyed_by_user_id = ?
                    WHERE id = ?
                ");
                $stmt->execute([$reason, $certificate_number, $_SESSION['user_id'], $id]);
                
                $pdo->prepare("UPDATE patient_files SET status = 'Destroyed' WHERE id = ?")
                    ->execute([$file_id]);
            }
        }
        
        $pdo->commit();
        
        logAudit($_SESSION['user_id'], 'Bulk Destroy Files', 
            "Bulk destroyed " . count($ids) . " expired files");
        
        $_SESSION['success'] = count($ids) . " expired files destroyed successfully!";
        redirect('expired.php');
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Database error: ' . $e->getMessage();
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-clock-history"></i> Expired Files</h1>
                <p class="text-muted">Files that have passed their retention period and are ready for destruction</p>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Archives
            </a>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">Expired Files</h6>
                                <h2 class="mb-0"><?= number_format($expired_count) ?></h2>
                                <small>Ready for destruction</small>
                            </div>
                            <div><i class="bi bi-exclamation-triangle fs-1 opacity-50"></i></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">Action Required</h6>
                                <h2 class="mb-0"><?= number_format($expired_count > 0 ? 1 : 0) ?></h2>
                                <small><?= $expired_count > 0 ? 'Destroy expired files' : 'No action needed' ?></small>
                            </div>
                            <div><i class="bi bi-exclamation-circle fs-1 opacity-50"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($expired_files)): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-check-circle fs-1 text-success"></i>
                    <h4 class="mt-3">No Expired Files</h4>
                    <p class="text-muted">All archived files are within their retention period.</p>
                    <a href="index.php" class="btn btn-primary">Back to Archives</a>
                </div>
            </div>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-list-ul"></i> Expired Files List</h5>
                        <div>
                            <button type="submit" name="bulk_destroy" class="btn btn-danger" 
                                    onclick="return confirm('Permanently destroy all selected expired files? This cannot be undone!')">
                                <i class="bi bi-trash"></i> Destroy Selected
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped" id="expiredTable">
                                <thead>
                                    <tr>
                                        <th width="30">
                                            <input type="checkbox" id="selectAll" onclick="toggleAll(this)">
                                        </th>
                                        <th>File #</th>
                                        <th>Patient</th>
                                        <th>Archived Date</th>
                                        <th>Expiry Date</th>
                                        <th>Days Expired</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expired_files as $file): ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="archive_ids[]" value="<?= $file['id'] ?>" class="file-checkbox">
                                            </td>
                                            <td>
                                                <strong><?= sanitize($file['file_number']) ?></strong>
                                            </td>
                                            <td>
                                                <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?>
                                                <br>
                                                <small class="text-muted"><?= sanitize($file['hospital_number']) ?></small>
                                            </td>
                                            <td><?= formatDate($file['archived_date']) ?></td>
                                            <td class="text-danger">
                                                <strong><?= formatDate($file['expiry_date']) ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $file['days_expired'] > 365 ? 'danger' : ($file['days_expired'] > 180 ? 'warning' : 'info') ?>">
                                                    <?= number_format($file['days_expired']) ?> days
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="destroy_file.php?id=<?= $file['id'] ?>" 
                                                       class="btn btn-danger" title="Destroy"
                                                       onclick="return confirm('Permanently destroy this file?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                    <a href="certificate.php?id=<?= $file['id'] ?>" 
                                                       class="btn btn-info" title="Certificate">
                                                        <i class="bi bi-file-pdf"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Bulk Destruction Reason</label>
                                    <input type="text" name="bulk_reason" class="form-control" 
                                           value="Bulk destruction of expired files" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-warning mt-3">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <strong>Warning:</strong> Destroying files is permanent and cannot be undone.
                                    A destruction certificate will be generated for each file.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- DataTables -->
<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/datatables.min.js"></script>
<script>
$(document).ready(function() {
    $('#expiredTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[4, 'asc']],
        language: {
            search: "Search expired files:",
            lengthMenu: "Show _MENU_ files per page",
            info: "Showing _START_ to _END_ of _TOTAL_ expired files",
        },
        columnDefs: [
            { orderable: false, targets: [0, 6] }
        ]
    });
});

function toggleAll(source) {
    document.querySelectorAll('.file-checkbox').forEach(function(checkbox) {
        checkbox.checked = source.checked;
    });
}
</script>

<style>
.badge {
    font-weight: 500;
    padding: 5px 12px;
    border-radius: 20px;
}
.table td {
    vertical-align: middle;
}
.btn-group-sm .btn {
    padding: 4px 8px;
    font-size: 12px;
}
</style>

<?php include '../includes/footer.php'; ?>