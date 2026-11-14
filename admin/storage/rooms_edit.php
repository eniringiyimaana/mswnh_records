<?php
// admin/storage/rooms_edit.php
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

$page_title = 'Edit Storage Room';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $room_name = sanitize($_POST['room_name']);
        $room_code = sanitize($_POST['room_code']);
        $description = sanitize($_POST['description'] ?? '');
        $capacity = (int)($_POST['capacity'] ?? 0);
        
        if (empty($room_name) || empty($room_code)) {
            $error = 'Room name and code are required.';
        } else {
            $check = $pdo->prepare("SELECT id FROM storage_rooms WHERE room_code = ? AND id != ?");
            $check->execute([$room_code, $room_id]);
            if ($check->rowCount() > 0) {
                $error = 'Room code already exists.';
            } else {
                $stmt = $pdo->prepare("
                    UPDATE storage_rooms 
                    SET room_name = ?, room_code = ?, description = ?, capacity = ?
                    WHERE id = ?
                ");
                $stmt->execute([$room_name, $room_code, $description, $capacity, $room_id]);
                
                logAudit($_SESSION['user_id'], 'Edit Room', "Edited storage room #$room_id");
                $success = 'Room updated successfully!';
            }
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-door-open"></i> Edit Storage Room</h1>
            <a href="rooms.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Rooms
            </a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Room Name *</label>
                                <input type="text" name="room_name" class="form-control" 
                                       value="<?= sanitize($room['room_name']) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Room Code *</label>
                                <input type="text" name="room_code" class="form-control" 
                                       value="<?= sanitize($room['room_code']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"><?= sanitize($room['description']) ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label>Capacity</label>
                        <input type="number" name="capacity" class="form-control" 
                               value="<?= $room['capacity'] ?>" min="0">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Room
                    </button>
                    <a href="rooms.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>