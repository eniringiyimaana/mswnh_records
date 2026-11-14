<?php
// admin/storage/cabinets_edit.php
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

// Get rooms
$rooms = $pdo->query("SELECT id, room_name FROM storage_rooms ORDER BY room_name")->fetchAll();

$page_title = 'Edit Cabinet';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $room_id = (int)$_POST['room_id'];
        $cabinet_name = sanitize($_POST['cabinet_name']);
        $cabinet_code = sanitize($_POST['cabinet_code']);
        $description = sanitize($_POST['description'] ?? '');
        
        if (empty($room_id) || empty($cabinet_name) || empty($cabinet_code)) {
            $error = 'All required fields must be filled.';
        } else {
            $stmt = $pdo->prepare("
                UPDATE cabinets 
                SET room_id = ?, cabinet_name = ?, cabinet_code = ?, description = ?
                WHERE id = ?
            ");
            $stmt->execute([$room_id, $cabinet_name, $cabinet_code, $description, $cabinet_id]);
            
            logAudit($_SESSION['user_id'], 'Edit Cabinet', "Edited cabinet #$cabinet_id");
            $success = 'Cabinet updated successfully!';
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-box"></i> Edit Cabinet</h1>
            <a href="cabinets.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Cabinets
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
                                <label>Room *</label>
                                <select name="room_id" class="form-select" required>
                                    <option value="">Select Room...</option>
                                    <?php foreach ($rooms as $room): ?>
                                        <option value="<?= $room['id'] ?>" <?= $cabinet['room_id'] == $room['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($room['room_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Cabinet Name *</label>
                                <input type="text" name="cabinet_name" class="form-control" 
                                       value="<?= sanitize($cabinet['cabinet_name']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Cabinet Code *</label>
                                <input type="text" name="cabinet_code" class="form-control" 
                                       value="<?= sanitize($cabinet['cabinet_code']) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Description</label>
                                <input type="text" name="description" class="form-control" 
                                       value="<?= sanitize($cabinet['description']) ?>">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Cabinet
                    </button>
                    <a href="cabinets.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>