<?php
// patients/edit.php
// Edit patient details
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Receptionist']);

$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$patient_id) {
    redirect('index.php');
}

// Get patient details
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();

if (!$patient) {
    redirect('index.php');
}

$page_title = 'Edit Patient';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $data = [
            'first_name' => sanitize($_POST['first_name']),
            'last_name' => sanitize($_POST['last_name']),
            'gender' => sanitize($_POST['gender']),
            'date_of_birth' => sanitize($_POST['date_of_birth']),
            'national_id' => sanitize($_POST['national_id'] ?? ''),
            'passport_number' => sanitize($_POST['passport_number'] ?? ''),
            'address' => sanitize($_POST['address'] ?? ''),
            'phone' => sanitize($_POST['phone'] ?? ''),
            'email' => sanitize($_POST['email'] ?? ''),
            'next_of_kin' => sanitize($_POST['next_of_kin'] ?? ''),
            'next_of_kin_phone' => sanitize($_POST['next_of_kin_phone'] ?? ''),
            'blood_group' => sanitize($_POST['blood_group'] ?? 'Unknown'),
            'allergies' => sanitize($_POST['allergies'] ?? ''),
            'insurance_provider' => sanitize($_POST['insurance_provider'] ?? ''),
            'insurance_number' => sanitize($_POST['insurance_number'] ?? '')
        ];
        
        // Validate
        $errors = [];
        if (empty($data['first_name'])) $errors[] = 'First name is required.';
        if (empty($data['last_name'])) $errors[] = 'Last name is required.';
        if (empty($data['gender'])) $errors[] = 'Gender is required.';
        if (empty($data['date_of_birth'])) $errors[] = 'Date of birth is required.';
        
        // Check if national ID exists (excluding current)
        if (empty($errors) && !empty($data['national_id'])) {
            $check = $pdo->prepare("SELECT id FROM patients WHERE national_id = ? AND id != ?");
            $check->execute([$data['national_id'], $patient_id]);
            if ($check->rowCount() > 0) {
                $errors[] = 'National ID already exists.';
            }
        }
        
        if (empty($errors)) {
            try {
                // Calculate age
                $age = calculateAge($data['date_of_birth']);
                
                $stmt = $pdo->prepare("
                    UPDATE patients SET
                        first_name = ?, last_name = ?, gender = ?, date_of_birth = ?,
                        age = ?, national_id = ?, passport_number = ?,
                        address = ?, phone = ?, email = ?,
                        next_of_kin = ?, next_of_kin_phone = ?, blood_group = ?,
                        allergies = ?, insurance_provider = ?, insurance_number = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $data['first_name'], $data['last_name'], $data['gender'], $data['date_of_birth'],
                    $age, $data['national_id'], $data['passport_number'],
                    $data['address'], $data['phone'], $data['email'],
                    $data['next_of_kin'], $data['next_of_kin_phone'], $data['blood_group'],
                    $data['allergies'], $data['insurance_provider'], $data['insurance_number'],
                    $patient_id
                ]);
                
                logAudit($_SESSION['user_id'], 'Edit Patient', 
                    "Updated patient #$patient_id: {$data['first_name']} {$data['last_name']}");
                
                $success = "Patient updated successfully!";
                
                // Refresh patient data
                $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
                $stmt->execute([$patient_id]);
                $patient = $stmt->fetch();
                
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
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-pencil"></i> Edit Patient</h1>
                <p class="text-muted">Update patient information</p>
            </div>
            <a href="view.php?id=<?= $patient_id ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Patient
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-person"></i> Patient Information</h5>
            </div>
            <div class="card-body">
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2">Personal Information</h6>
                            
                            <div class="mb-3">
                                <label class="form-label required">First Name</label>
                                <input type="text" name="first_name" class="form-control" 
                                       value="<?= sanitize($patient['first_name']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Last Name</label>
                                <input type="text" name="last_name" class="form-control" 
                                       value="<?= sanitize($patient['last_name']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="Male" <?= $patient['gender'] == 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= $patient['gender'] == 'Female' ? 'selected' : '' ?>>Female</option>
                                    <option value="Other" <?= $patient['gender'] == 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" 
                                       value="<?= $patient['date_of_birth'] ?>" required>
                                <div class="form-text">Age: <?= formatAge($patient['date_of_birth']) ?></div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">National ID</label>
                                <input type="text" name="national_id" class="form-control" 
                                       value="<?= sanitize($patient['national_id']) ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Passport Number</label>
                                <input type="text" name="passport_number" class="form-control" 
                                       value="<?= sanitize($patient['passport_number']) ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2">Contact & Medical Information</h6>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" 
                                       value="<?= sanitize($patient['phone']) ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= sanitize($patient['email']) ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?= sanitize($patient['address']) ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Next of Kin</label>
                                <input type="text" name="next_of_kin" class="form-control" 
                                       value="<?= sanitize($patient['next_of_kin']) ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Next of Kin Phone</label>
                                <input type="text" name="next_of_kin_phone" class="form-control" 
                                       value="<?= sanitize($patient['next_of_kin_phone']) ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Blood Group</label>
                                <select name="blood_group" class="form-select">
                                    <option value="Unknown" <?= ($patient['blood_group'] ?? '') == 'Unknown' ? 'selected' : '' ?>>Unknown</option>
                                    <option value="A+" <?= ($patient['blood_group'] ?? '') == 'A+' ? 'selected' : '' ?>>A+</option>
                                    <option value="A-" <?= ($patient['blood_group'] ?? '') == 'A-' ? 'selected' : '' ?>>A-</option>
                                    <option value="B+" <?= ($patient['blood_group'] ?? '') == 'B+' ? 'selected' : '' ?>>B+</option>
                                    <option value="B-" <?= ($patient['blood_group'] ?? '') == 'B-' ? 'selected' : '' ?>>B-</option>
                                    <option value="AB+" <?= ($patient['blood_group'] ?? '') == 'AB+' ? 'selected' : '' ?>>AB+</option>
                                    <option value="AB-" <?= ($patient['blood_group'] ?? '') == 'AB-' ? 'selected' : '' ?>>AB-</option>
                                    <option value="O+" <?= ($patient['blood_group'] ?? '') == 'O+' ? 'selected' : '' ?>>O+</option>
                                    <option value="O-" <?= ($patient['blood_group'] ?? '') == 'O-' ? 'selected' : '' ?>>O-</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Allergies</label>
                                <input type="text" name="allergies" class="form-control" 
                                       value="<?= sanitize($patient['allergies']) ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Insurance Provider</label>
                                <input type="text" name="insurance_provider" class="form-control" 
                                       value="<?= sanitize($patient['insurance_provider']) ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Insurance Number</label>
                                <input type="text" name="insurance_number" class="form-control" 
                                       value="<?= sanitize($patient['insurance_number']) ?>">
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Update Patient
                        </button>
                        <a href="view.php?id=<?= $patient_id ?>" class="btn btn-secondary">Cancel</a>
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