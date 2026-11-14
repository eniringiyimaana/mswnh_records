<?php
// file_tracking/movements_add.php
// Record a new file movement
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$page_title = 'Record Movement';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

// Get departments for dropdown
$departments = $pdo->query("SELECT id, dept_name FROM departments WHERE is_active = 1 ORDER BY dept_name")->fetchAll();

// Get available files
$files = $pdo->query("
    SELECT pf.id, pf.file_number, pf.status,
           p.first_name, p.last_name, p.hospital_number
    FROM patient_files pf
    JOIN patients p ON pf.patient_id = p.id
    WHERE pf.status IN ('Available', 'Checked Out', 'Requested')
    ORDER BY pf.file_number
")->fetchAll();

$error = '';
$success = '';
$selected_file = null;

// Check if file_id is provided
if (isset($_GET['file_id'])) {
    $file_id = (int)$_GET['file_id'];
    $stmt = $pdo->prepare("
        SELECT pf.*, p.first_name, p.last_name, p.hospital_number
        FROM patient_files pf
        JOIN patients p ON pf.patient_id = p.id
        WHERE pf.id = ?
    ");
    $stmt->execute([$file_id]);
    $selected_file = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $file_id = (int)$_POST['file_id'];
        $from_dept = !empty($_POST['from_department']) ? (int)$_POST['from_department'] : null;
        $to_dept = (int)$_POST['to_department'];
        $reason = sanitize($_POST['reason'] ?? '');
        $expected_return = !empty($_POST['expected_return_date']) ? $_POST['expected_return_date'] : null;
        $notes = sanitize($_POST['notes'] ?? '');
        
        if (!$file_id) {
            $error = 'Please select a file.';
        } elseif (!$to_dept) {
            $error = 'Please select a destination department.';
        } else {
            try {
                $pdo->beginTransaction();
                
                // Insert movement
                $stmt = $pdo->prepare("
                    INSERT INTO file_movements (
                        file_id, from_department_id, to_department_id,
                        moved_by_user_id, movement_date, reason,
                        expected_return_date, status, notes
                    ) VALUES (?, ?, ?, ?, NOW(), ?, ?, 'In Transit', ?)
                ");
                $stmt->execute([
                    $file_id, $from_dept, $to_dept,
                    $_SESSION['user_id'], $reason, $expected_return, $notes
                ]);
                
                // Update file status
                $pdo->prepare("UPDATE patient_files SET status = 'In Transit' WHERE id = ?")
                    ->execute([$file_id]);
                
                $pdo->commit();
                
                logAudit($_SESSION['user_id'], 'File Movement', 
                    "Moved file #$file_id to department #$to_dept");
                
                $_SESSION['success'] = "File movement recorded successfully!";
                redirect('movements.php');
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to record movement: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-arrow-left-right"></i> Record File Movement</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Select File</label>
                                <?php if ($selected_file): ?>
                                    <input type="hidden" name="file_id" value="<?= $selected_file['id'] ?>">
                                    <div class="alert alert-info">
                                        <strong><?= sanitize($selected_file['file_number']) ?></strong>
                                        - <?= sanitize($selected_file['first_name'] . ' ' . $selected_file['last_name']) ?>
                                        (<?= sanitize($selected_file['hospital_number']) ?>)
                                    </div>
                                <?php else: ?>
                                    <select name="file_id" class="form-select" required>
                                        <option value="">Select a file...</option>
                                        <?php foreach ($files as $file): ?>
                                            <option value="<?= $file['id'] ?>">
                                                <?= sanitize($file['file_number']) ?> - 
                                                <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?>
                                                (<?= $file['status'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Destination Department</label>
                                <select name="to_department" class="form-select" required>
                                    <option value="">Select department...</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?= $dept['id'] ?>"><?= sanitize($dept['dept_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">From Department</label>
                                <select name="from_department" class="form-select">
                                    <option value="">N/A</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?= $dept['id'] ?>"><?= sanitize($dept['dept_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Expected Return Date</label>
                                <input type="date" name="expected_return_date" class="form-control">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Reason for Movement</label>
                        <textarea name="reason" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control">
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Record Movement
                        </button>
                        <a href="movements.php" class="btn btn-secondary">Cancel</a>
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