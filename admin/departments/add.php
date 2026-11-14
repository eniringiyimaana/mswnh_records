<?php
// admin/departments/add.php
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'Add Department';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token';
    } else {
        $dept_name = sanitize($_POST['dept_name']);
        $dept_code = sanitize($_POST['dept_code']);
        $description = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validate
        if (empty($dept_name) || empty($dept_code)) {
            $error = 'Department name and code are required.';
        } else {
            // Check if code exists
            $check = $pdo->prepare("SELECT id FROM departments WHERE dept_code = ?");
            $check->execute([$dept_code]);
            if ($check->rowCount() > 0) {
                $error = 'Department code already exists.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO departments (dept_name, dept_code, description, is_active)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$dept_name, $dept_code, $description, $is_active]);
                
                logAudit($_SESSION['user_id'], 'Add Department', "Added department: $dept_name");
                $success = 'Department added successfully!';
            }
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-building"></i> Add Department</h1>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Departments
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
                                <label>Department Name *</label>
                                <input type="text" name="dept_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Department Code *</label>
                                <input type="text" name="dept_code" class="form-control" 
                                       placeholder="e.g., ANC, LW" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="is_active" class="form-check-input" checked>
                            <label class="form-check-label">Active</label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Add Department
                    </button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>