<?php
// admin/storage/cabinets_delete.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$cabinet_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$cabinet_id) {
    redirect('cabinets.php');
}

// Get cabinet details
$stmt = $pdo->prepare("SELECT * FROM cabinets WHERE id = ?");
$stmt->execute([$cabinet_id]);
$cabinet = $stmt->fetch();

if (!$cabinet) {
    redirect('cabinets.php');
}

// Check if cabinet has racks
$stmt = $pdo->prepare("SELECT COUNT(*) FROM racks WHERE cabinet_id = ?");
$stmt->execute([$cabinet_id]);
$rack_count = $stmt->fetchColumn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        if ($rack_count > 0) {
            $error = 'Cannot delete cabinet with assigned racks.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM cabinets WHERE id = ?");
            $stmt->execute([$cabinet_id]);
            
            logAudit($_SESSION['user_id'], 'Delete Cabinet', "Deleted cabinet #$cabinet_id");
            
            $_SESSION['success'] = 'Cabinet deleted successfully!';
            redirect('cabinets.php');
        }
    }
}

$page_title = 'Delete Cabinet';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-box"></i> Delete Cabinet</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Confirm Deletion</h5>
                    <p>Are you sure you want to delete the following cabinet?</p>
                    
                    <table class="table">
                        <tr>
                            <th>Name</th>
                            <td><?= sanitize($cabinet['cabinet_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Code</th>
                            <td><?= sanitize($cabinet['cabinet_code']) ?></td>
                        </tr>
                        <tr>
                            <th>Racks</th>
                            <td><?= $rack_count ?></td>
                        </tr>
                    </table>
                    
                    <?php if ($rack_count > 0): ?>
                        <p class="text-danger"><strong>Cannot delete:</strong> This cabinet has <?= $rack_count ?> racks.</p>
                    <?php else: ?>
                        <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                    <?php endif; ?>
                </div>
                
                <?php if ($rack_count == 0): ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Confirm Delete
                        </button>
                        <a href="cabinets.php" class="btn btn-secondary">Cancel</a>
                    </form>
                <?php else: ?>
                    <a href="cabinets.php" class="btn btn-secondary">Back to Cabinets</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>