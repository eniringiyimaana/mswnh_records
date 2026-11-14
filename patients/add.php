<?php
// patients/add.php
// Register a new patient
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Receptionist']);

$page_title = 'Register Patient';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

$error = '';
$success = '';
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        // Collect and sanitize data
        $form_data = [
            'hospital_number' => sanitize($_POST['hospital_number']),
            'national_id' => sanitize($_POST['national_id'] ?? ''),
            'passport_number' => sanitize($_POST['passport_number'] ?? ''),
            'first_name' => sanitize($_POST['first_name']),
            'last_name' => sanitize($_POST['last_name']),
            'gender' => sanitize($_POST['gender']),
            'date_of_birth' => sanitize($_POST['date_of_birth']),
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
        if (empty($form_data['hospital_number'])) $errors[] = 'Hospital number is required.';
        if (empty($form_data['first_name'])) $errors[] = 'First name is required.';
        if (empty($form_data['last_name'])) $errors[] = 'Last name is required.';
        if (empty($form_data['gender'])) $errors[] = 'Gender is required.';
        if (empty($form_data['date_of_birth'])) $errors[] = 'Date of birth is required.';
        
        // Check if hospital number exists
        if (empty($errors)) {
            $check = $pdo->prepare("SELECT id FROM patients WHERE hospital_number = ?");
            $check->execute([$form_data['hospital_number']]);
            if ($check->rowCount() > 0) {
                $errors[] = 'Hospital number already exists.';
            }
        }
        
        // Check if national ID exists
        if (empty($errors) && !empty($form_data['national_id'])) {
            $check = $pdo->prepare("SELECT id FROM patients WHERE national_id = ?");
            $check->execute([$form_data['national_id']]);
            if ($check->rowCount() > 0) {
                $errors[] = 'National ID already exists.';
            }
        }
        
        // Check if passport exists
        if (empty($errors) && !empty($form_data['passport_number'])) {
            $check = $pdo->prepare("SELECT id FROM patients WHERE passport_number = ?");
            $check->execute([$form_data['passport_number']]);
            if ($check->rowCount() > 0) {
                $errors[] = 'Passport number already exists.';
            }
        }
        
        if (empty($errors)) {
            try {
                // Calculate age
                $age = calculateAge($form_data['date_of_birth']);
                
                // Insert patient
                $stmt = $pdo->prepare("
                    INSERT INTO patients (
                        hospital_number, national_id, passport_number,
                        first_name, last_name, gender, date_of_birth, age,
                        address, phone, email, next_of_kin, next_of_kin_phone,
                        blood_group, allergies, insurance_provider, insurance_number,
                        registration_date
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())
                ");
                $stmt->execute([
                    $form_data['hospital_number'],
                    $form_data['national_id'],
                    $form_data['passport_number'],
                    $form_data['first_name'],
                    $form_data['last_name'],
                    $form_data['gender'],
                    $form_data['date_of_birth'],
                    $age,
                    $form_data['address'],
                    $form_data['phone'],
                    $form_data['email'],
                    $form_data['next_of_kin'],
                    $form_data['next_of_kin_phone'],
                    $form_data['blood_group'],
                    $form_data['allergies'],
                    $form_data['insurance_provider'],
                    $form_data['insurance_number']
                ]);
                
                $patient_id = $pdo->lastInsertId();
                
                logAudit($_SESSION['user_id'], 'Add Patient', 
                    "Added patient: {$form_data['first_name']} {$form_data['last_name']} ({$form_data['hospital_number']})");
                
                // Create notification
                createNotification(
                    $_SESSION['user_id'],
                    "Patient {$form_data['first_name']} {$form_data['last_name']} registered successfully.",
                    "patients/view.php?id=$patient_id",
                    'success'
                );
                
                // If file should be created automatically
                if (isset($_POST['create_file']) && $_POST['create_file'] == '1') {
                    $file_number = generateFileNumber();
                    $barcode = 'BAR' . str_pad($patient_id, 8, '0', STR_PAD_LEFT);
                    $qr_data = "Patient: {$form_data['first_name']} {$form_data['last_name']}";
                    
                    $stmt2 = $pdo->prepare("
                        INSERT INTO patient_files (patient_id, file_number, barcode, qr_code, status, created_by_user_id)
                        VALUES (?, ?, ?, ?, 'Available', ?)
                    ");
                    $stmt2->execute([$patient_id, $file_number, $barcode, $qr_data, $_SESSION['user_id']]);
                    
                    $_SESSION['success'] = "Patient registered and file created successfully! File number: $file_number";
                } else {
                    $_SESSION['success'] = "Patient registered successfully!";
                }
                
                redirect('view.php?id=' . $patient_id);
                
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

// Generate hospital number if not provided
if (empty($form_data['hospital_number'])) {
    $form_data['hospital_number'] = generateHospitalNumber();
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-person-plus"></i> Register Patient</h1>
                <p class="text-muted">Add a new patient to the system</p>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Patients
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
                <h5><i class="bi bi-person"></i> Patient Information</h5>
            </div>
            <div class="card-body">
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2">Identification</h6>
                            
                            <div class="mb-3">
                                <label class="form-label required">Hospital Number</label>
                                <input type="text" name="hospital_number" class="form-control" 
                                       value="<?= sanitize($form_data['hospital_number']) ?>" required>
                                <div class="form-text">Unique hospital identifier</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">National ID</label>
                                <input type="text" name="national_id" class="form-control" 
                                       value="<?= sanitize($form_data['national_id'] ?? '') ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Passport Number</label>
                                <input type="text" name="passport_number" class="form-control" 
                                       value="<?= sanitize($form_data['passport_number'] ?? '') ?>">
                            </div>
                            
                            <h6 class="border-bottom pb-2 mt-3">Personal Information</h6>
                            
                            <div class="mb-3">
                                <label class="form-label required">First Name</label>
                                <input type="text" name="first_name" class="form-control" 
                                       value="<?= sanitize($form_data['first_name'] ?? '') ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Last Name</label>
                                <input type="text" name="last_name" class="form-control" 
                                       value="<?= sanitize($form_data['last_name'] ?? '') ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select...</option>
                                    <option value="Male" <?= ($form_data['gender'] ?? '') == 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= ($form_data['gender'] ?? '') == 'Female' ? 'selected' : '' ?>>Female</option>
                                    <option value="Other" <?= ($form_data['gender'] ?? '') == 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label required">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" 
                                       value="<?= sanitize($form_data['date_of_birth'] ?? '') ?>" required>
                                <div class="form-text">Age will be calculated automatically.</div>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="col-md-6">
                            <h6 class="border-bottom pb-2">Contact Information</h6>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" 
                                       value="<?= sanitize($form_data['phone'] ?? '') ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= sanitize($form_data['email'] ?? '') ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?= sanitize($form_data['address'] ?? '') ?></textarea>
                            </div>
                            
                            <h6 class="border-bottom pb-2 mt-3">Next of Kin</h6>
                            
                            <div class="mb-3">
                                <label class="form-label">Name</label>
                                <input type="text" name="next_of_kin" class="form-control" 
                                       value="<?= sanitize($form_data['next_of_kin'] ?? '') ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" name="next_of_kin_phone" class="form-control" 
                                       value="<?= sanitize($form_data['next_of_kin_phone'] ?? '') ?>">
                            </div>
                            
                            <h6 class="border-bottom pb-2 mt-3">Medical Information</h6>
                            
                            <div class="mb-3">
                                <label class="form-label">Blood Group</label>
                                <select name="blood_group" class="form-select">
                                    <option value="Unknown" <?= ($form_data['blood_group'] ?? '') == 'Unknown' ? 'selected' : '' ?>>Unknown</option>
                                    <option value="A+" <?= ($form_data['blood_group'] ?? '') == 'A+' ? 'selected' : '' ?>>A+</option>
                                    <option value="A-" <?= ($form_data['blood_group'] ?? '') == 'A-' ? 'selected' : '' ?>>A-</option>
                                    <option value="B+" <?= ($form_data['blood_group'] ?? '') == 'B+' ? 'selected' : '' ?>>B+</option>
                                    <option value="B-" <?= ($form_data['blood_group'] ?? '') == 'B-' ? 'selected' : '' ?>>B-</option>
                                    <option value="AB+" <?= ($form_data['blood_group'] ?? '') == 'AB+' ? 'selected' : '' ?>>AB+</option>
                                    <option value="AB-" <?= ($form_data['blood_group'] ?? '') == 'AB-' ? 'selected' : '' ?>>AB-</option>
                                    <option value="O+" <?= ($form_data['blood_group'] ?? '') == 'O+' ? 'selected' : '' ?>>O+</option>
                                    <option value="O-" <?= ($form_data['blood_group'] ?? '') == 'O-' ? 'selected' : '' ?>>O-</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Allergies</label>
                                <input type="text" name="allergies" class="form-control" 
                                       value="<?= sanitize($form_data['allergies'] ?? '') ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Insurance Provider</label>
                                <input type="text" name="insurance_provider" class="form-control" 
                                       value="<?= sanitize($form_data['insurance_provider'] ?? '') ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Insurance Number</label>
                                <input type="text" name="insurance_number" class="form-control" 
                                       value="<?= sanitize($form_data['insurance_number'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="create_file" class="form-check-input" 
                                           id="createFile" value="1" checked>
                                    <label class="form-check-label" for="createFile">
                                        <i class="bi bi-folder-plus"></i> Create file automatically
                                    </label>
                                    <div class="form-text">A patient file will be created with a unique file number.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Register Patient
                        </button>
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Helper function -->
<?php
function generateHospitalNumber() {
    $prefix = 'MSW';
    $year = date('Y');
    $month = date('m');
    $day = date('d');
    $random = str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    return $prefix . $year . $month . $day . $random;
}
?>

<style>
.required::after {
    content: " *";
    color: #dc3545;
    font-weight: bold;
}
</style>

<?php include '../includes/footer.php'; ?>