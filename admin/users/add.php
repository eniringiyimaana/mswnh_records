<?php
// admin/users/add.php
// Add new user with role and department assignment
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'Add User';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
include '../../includes/breadcrumb.php';

// Get roles and departments for dropdowns
$roles = $pdo->query("SELECT id, role_name FROM roles ORDER BY role_name")->fetchAll();
$departments = $pdo->query("SELECT id, dept_name FROM departments WHERE is_active = 1 ORDER BY dept_name")->fetchAll();

$error = '';
$success = '';
$form_data = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token. Please try again.';
    } else {
        // Sanitize and collect data
        $form_data = [
            'username' => sanitize($_POST['username']),
            'full_name' => sanitize($_POST['full_name']),
            'email' => sanitize($_POST['email'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'role_id' => (int)$_POST['role_id'],
            'department_id' => !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null,
            'password' => $_POST['password'],
            'confirm_password' => $_POST['confirm_password'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Validate
        $errors = [];
        
        if (empty($form_data['username'])) {
            $errors[] = 'Username is required.';
        } elseif (strlen($form_data['username']) < 3) {
            $errors[] = 'Username must be at least 3 characters.';
        }
        
        if (empty($form_data['full_name'])) {
            $errors[] = 'Full name is required.';
        }
        
        if (empty($form_data['role_id'])) {
            $errors[] = 'Please select a role.';
        }
        
        if (empty($form_data['password'])) {
            $errors[] = 'Password is required.';
        } elseif (strlen($form_data['password']) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } elseif (!preg_match('/[A-Z]/', $form_data['password'])) {
            $errors[] = 'Password must contain at least one uppercase letter.';
        } elseif (!preg_match('/[a-z]/', $form_data['password'])) {
            $errors[] = 'Password must contain at least one lowercase letter.';
        } elseif (!preg_match('/[0-9]/', $form_data['password'])) {
            $errors[] = 'Password must contain at least one number.';
        }
        
        if ($form_data['password'] !== $form_data['confirm_password']) {
            $errors[] = 'Passwords do not match.';
        }
        
        if (!empty($form_data['email']) && !filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        }
        
        // Check if username exists
        if (empty($errors)) {
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $check->execute([$form_data['username']]);
            if ($check->rowCount() > 0) {
                $errors[] = 'Username already exists. Please choose another.';
            }
        }
        
        // Check if email exists (if provided)
        if (empty($errors) && !empty($form_data['email'])) {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$form_data['email']]);
            if ($check->rowCount() > 0) {
                $errors[] = 'Email already exists. Please use another.';
            }
        }
        
        // If no errors, insert user
        if (empty($errors)) {
            try {
                $hashed_password = hashPassword($form_data['password']);
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (
                        username, password, full_name, email, phone,
                        role_id, department_id, is_active
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $form_data['username'],
                    $hashed_password,
                    $form_data['full_name'],
                    $form_data['email'],
                    $form_data['phone'],
                    $form_data['role_id'],
                    $form_data['department_id'],
                    $form_data['is_active']
                ]);
                
                $user_id = $pdo->lastInsertId();
                
                // Log activity
                logAudit($_SESSION['user_id'], 'Create User', 
                    "Created user: {$form_data['username']} (ID: $user_id)");
                
                // Create welcome notification
                createNotification(
                    $user_id,
                    "Welcome to the MSWNH Records System! Your account has been created.",
                    null,
                    'success'
                );
                
                $_SESSION['success'] = "User '{$form_data['username']}' created successfully!";
                redirect('index.php');
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-person-plus"></i> Add New User</h1>
                <p class="text-muted">Create a new system user account</p>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Users
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i>
                <strong>Error!</strong> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-person"></i> User Information</h5>
            </div>
            <div class="card-body">
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Username *</label>
                                <input type="text" name="username" class="form-control" 
                                       value="<?= sanitize($form_data['username'] ?? '') ?>" 
                                       pattern="[a-zA-Z0-9_]{3,30}" 
                                       title="3-30 characters, alphanumeric and underscore only"
                                       required>
                                <div class="form-text">3-30 characters, letters, numbers, and underscore only.</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" 
                                       value="<?= sanitize($form_data['full_name'] ?? '') ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= sanitize($form_data['email'] ?? '') ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" 
                                       value="<?= sanitize($form_data['phone'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Role *</label>
                                <select name="role_id" class="form-select" required>
                                    <option value="">Select Role...</option>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= $role['id'] ?>" 
                                            <?= (isset($form_data['role_id']) && $form_data['role_id'] == $role['id']) ? 'selected' : '' ?>>
                                            <?= sanitize($role['role_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">None</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?= $dept['id'] ?>"
                                            <?= (isset($form_data['department_id']) && $form_data['department_id'] == $dept['id']) ? 'selected' : '' ?>>
                                            <?= sanitize($dept['dept_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Password *</label>
                                <input type="password" name="password" class="form-control" 
                                       minlength="8" required>
                                <div class="form-text">
                                    Minimum 8 characters with at least one uppercase, lowercase, and number.
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Confirm Password *</label>
                                <input type="password" name="confirm_password" class="form-control" 
                                       minlength="8" required>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="is_active" class="form-check-input" 
                                           <?= (isset($form_data['is_active']) && $form_data['is_active']) ? 'checked' : 'checked' ?>>
                                    <label class="form-check-label">Account Active</label>
                                    <div class="form-text">Inactive users cannot login.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Create User
                        </button>
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Form Validation Script -->
<script>
(function() {
    'use strict';
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<style>
.required::after {
    content: " *";
    color: #dc3545;
    font-weight: bold;
}
</style>

<?php include '../../includes/footer.php'; ?>