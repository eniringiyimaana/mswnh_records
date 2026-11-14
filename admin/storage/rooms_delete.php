<?php
// admin/storage/rooms_delete.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$room_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$room_id) {
    redirect('rooms.php');
}

// Get room details
$stmt = $pdo->prepare("SELECT * FROM storage_rooms WHERE id = ?");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    redirect('rooms.php');
}

// Check if room has cabinets
$stmt = $pdo->prepare("SELECT COUNT(*) FROM cabinets WHERE room_id = ?");
$stmt->execute([$room_id]);
$cabinet_count = $stmt->fetchColumn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        if ($cabinet_count > 0) {
            $error = 'Cannot delete room with assigned cabinets.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM storage_rooms WHERE id = ?");
            $stmt->execute([$room_id]);
            
            logAudit($_SESSION['user_id'], 'Delete Room', "Deleted storage room #$room_id");
            
            $_SESSION['success'] = 'Room deleted successfully!';
            redirect('rooms.php');
        }
    }
}

$page_title = 'Delete Room';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-door-open"></i> Delete Room</h1>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="alert alert-warning">
                    <h5><i class="bi bi-exclamation-triangle"></i> Confirm Deletion</h5>
                    <p>Are you sure you want to delete the following room?</p>
                    
                    <table class="table">
                        <tr>
                            <th>Name</th>
                            <td><?= sanitize($room['room_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Code</th>
                            <td><?= sanitize($room['room_code']) ?></td>
                        </tr>
                        <tr>
                            <th>Cabinets</th>
                            <td><?= $cabinet_count ?></td>
                        </tr>
                    </table>
                    
                    <?php if ($cabinet_count > 0): ?>
                        <p class="text-danger"><strong>Cannot delete:</strong> This room has <?= $cabinet_count ?> cabinets.</p>
                    <?php else: ?>
                        <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                    <?php endif; ?>
                </div>
                
                <?php if ($cabinet_count == 0): ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Confirm Delete
                        </button>
                        <a href="rooms.php" class="btn btn-secondary">Cancel</a>
                    </form>
                <?php else: ?>
                    <a href="rooms.php" class="btn btn-secondary">Back to Rooms</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>