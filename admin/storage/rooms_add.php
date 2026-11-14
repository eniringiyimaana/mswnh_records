<?php
// admin/storage/rooms_add.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'Add Storage Room';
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
            $check = $pdo->prepare("SELECT id FROM storage_rooms WHERE room_code = ?");
            $check->execute([$room_code]);
            if ($check->rowCount() > 0) {
                $error = 'Room code already exists.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO storage_rooms (room_name, room_code, description, capacity)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$room_name, $room_code, $description, $capacity]);
                
                logAudit($_SESSION['user_id'], 'Add Room', "Added storage room: $room_name");
                $success = 'Room added successfully!';
            }
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-door-open"></i> Add Storage Room</h1>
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
                                <input type="text" name="room_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Room Code *</label>
                                <input type="text" name="room_code" class="form-control" 
                                       placeholder="e.g., MR-01" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label>Capacity</label>
                        <input type="number" name="capacity" class="form-control" min="0">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Add Room
                    </button>
                    <a href="rooms.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>