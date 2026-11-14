<?php
// admin/users/edit.php
// Edit existing user details
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$user_id) {
    redirect('index.php');
}

// Get user details
$stmt = $pdo->prepare("
    SELECT u.*, r.role_name 
    FROM users u 
    LEFT JOIN roles r ON u.role_id = r.id 
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect('index.php');
}

// Prevent editing yourself through this interface (use change password instead)
if ($user_id == $_SESSION['user_id']) {
    $_SESSION['error'] = "You cannot edit your own account here. Use 'Change Password' instead.";
    redirect('index.php');
}

$page_title = 'Edit User';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
include '../../includes/breadcrumb.php';

// Get roles and departments
$roles = $pdo->query("SELECT id, role_name FROM roles ORDER BY role_name")->fetchAll();
$departments = $pdo->query("SELECT id, dept_name FROM departments WHERE is_active = 1 ORDER BY dept_name")->fetchAll();

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token. Please try again.';
    } else {
        // Collect data
        $username = sanitize($_POST['username']);
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $role_id = (int)$_POST['role_id'];
        $department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate
        $errors = [];
        
        if (empty($username)) {
            $errors[] = 'Username is required.';
        } elseif (strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters.';
        }
        
        if (empty($full_name)) {
            $errors[] = 'Full name is required.';
        }
        
        if (empty($role_id)) {
            $errors[] = 'Please select a role.';
        }
        
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        }
        
        // Check if username exists (excluding current)
        if (empty($errors)) {
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $check->execute([$username, $user_id]);
            if ($check->rowCount() > 0) {
                $errors[] = 'Username already exists. Please choose another.';
            }
        }
        
        // Check if email exists (excluding current)
        if (empty($errors) && !empty($email)) {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check->execute([$email, $user_id]);
            if ($check->rowCount() > 0) {
                $errors[] = 'Email already exists. Please use another.';
            }
        }
        
        // Validate password if provided
        if (!empty($new_password)) {
            if (strlen($new_password) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
            } elseif (!preg_match('/[A-Z]/', $new_password)) {
                $errors[] = 'Password must contain at least one uppercase letter.';
            } elseif (!preg_match('/[a-z]/', $new_password)) {
                $errors[] = 'Password must contain at least one lowercase letter.';
            } elseif (!preg_match('/[0-9]/', $new_password)) {
                $errors[] = 'Password must contain at least one number.';
            }
            
            if ($new_password !== $confirm_password) {
                $errors[] = 'Passwords do not match.';
            }
        }
        
        // If no errors, update user
        if (empty($errors)) {
            try {
                if (!empty($new_password)) {
                    // Update with password
                    $hashed_password = hashPassword($new_password);
                    $stmt = $pdo->prepare("
                        UPDATE users SET
                            username = ?, password = ?, full_name = ?, email = ?,
                            phone = ?, role_id = ?, department_id = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $username, $hashed_password, $full_name, $email,
                        $phone, $role_id, $department_id, $is_active, $user_id
                    ]);
                    
                    logAudit($_SESSION['user_id'], 'Edit User', 
                        "Updated user: $username (ID: $user_id) - Password changed");
                } else {
                    // Update without password
                    $stmt = $pdo->prepare("
                        UPDATE users SET
                            username = ?, full_name = ?, email = ?,
                            phone = ?, role_id = ?, department_id = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $username, $full_name, $email,
                        $phone, $role_id, $department_id, $is_active, $user_id
                    ]);
                    
                    logAudit($_SESSION['user_id'], 'Edit User', 
                        "Updated user: $username (ID: $user_id)");
                }
                
                $_SESSION['success'] = "User '$username' updated successfully!";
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
                <h1><i class="bi bi-pencil"></i> Edit User</h1>
                <p class="text-muted">Update user account details</p>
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
                <h5><i class="bi bi-person"></i> Edit User: <?= sanitize($user['full_name']) ?></h5>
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
                                       value="<?= sanitize($user['username']) ?>" 
                                       pattern="[a-zA-Z0-9_]{3,30}" required>
                                <div class="form-text">3-30 characters, alphanumeric and underscore only.</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" 
                                       value="<?= sanitize($user['full_name']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= sanitize($user['email']) ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" 
                                       value="<?= sanitize($user['phone']) ?>">
                            </div>
                            
                            <hr>
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" 
                                       minlength="8">
                                <div class="form-text">
                                    Leave blank to keep current password.
                                    Minimum 8 characters with at least one uppercase, lowercase, and number.
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" 
                                       minlength="8">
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
                                            <?= $user['role_id'] == $role['id'] ? 'selected' : '' ?>>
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
                                            <?= $user['department_id'] == $dept['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($dept['dept_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="is_active" class="form-check-input" 
                                           <?= $user['is_active'] ? 'checked' : '' ?>>
                                    <label class="form-check-label">Account Active</label>
                                    <div class="form-text">Inactive users cannot login.</div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                <strong>Last Login:</strong> <?= $user['last_login'] ? formatDate($user['last_login']) : 'Never' ?>
                                <br>
                                <strong>Created:</strong> <?= formatDate($user['created_at']) ?>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Update User
                        </button>
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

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