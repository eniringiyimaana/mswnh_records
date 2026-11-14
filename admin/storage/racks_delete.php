<?php
// admin/storage/racks_delete.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$rack_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$rack_id) {
    redirect('racks.php');
}

// Get rack details
$stmt = $pdo->prepare("SELECT * FROM racks WHERE id = ?");
$stmt->execute([$rack_id]);
$rack = $stmt->fetch();

if (!$rack) {
    redirect('racks.php');
}

// Check if rack has shelves
$stmt = $pdo->prepare("SELECT COUNT(*) FROM shelves WHERE rack_id = ?");
$stmt->execute([$rack_id]);
$shelf_count = $stmt->fetchColumn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        if ($shelf_count > 0) {
            $error = 'Cannot delete rack with assigned shelves.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM racks WHERE id = ?");
            $stmt->execute([$rack_id]);
            
            logAudit($_SESSION['user_id'], 'Delete Rack', "Deleted rack #$rack_id");
            
            $_SESSION['success'] = 'Rack deleted successfully!';
            redirect('racks.php');
        }
    }
}

$page_title = 'Delete Rack';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-grid"></i> Delete Rack</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Confirm Deletion</h5>
                    <p>Are you sure you want to delete the following rack?</p>
                    
                    <table class="table">
                        <tr>
                            <th>Name</th>
                            <td><?= sanitize($rack['rack_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Code</th>
                            <td><?= sanitize($rack['rack_code']) ?></td>
                        </tr>
                        <tr>
                            <th>Shelves</th>
                            <td><?= $shelf_count ?></td>
                        </tr>
                    </table>
                    
                    <?php if ($shelf_count > 0): ?>
                        <p class="text-danger"><strong>Cannot delete:</strong> This rack has <?= $shelf_count ?> shelves.</p>
                    <?php else: ?>
                        <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                    <?php endif; ?>
                </div>
                
                <?php if ($shelf_count == 0): ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Confirm Delete
                        </button>
                        <a href="racks.php" class="btn btn-secondary">Cancel</a>
                    </form>
                <?php else: ?>
                    <a href="racks.php" class="btn btn-secondary">Back to Racks</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>