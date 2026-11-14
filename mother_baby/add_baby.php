<?php
// mother_baby/add_baby.php
// Add a new baby to a mother
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor']);

$mother_id = isset($_GET['mother_id']) ? (int)$_GET['mother_id'] : 0;

if (!$mother_id) {
    $_SESSION['error'] = 'Mother ID required.';
    redirect('index.php');
}

// Get mother details
$stmt = $pdo->prepare("
    SELECT m.*, p.first_name, p.last_name, p.hospital_number
    FROM mothers m
    JOIN patients p ON m.patient_id = p.id
    WHERE m.id = ?
");
$stmt->execute([$mother_id]);
$mother = $stmt->fetch();

if (!$mother) {
    $_SESSION['error'] = 'Mother not found.';
    redirect('index.php');
}

$page_title = 'Add Baby';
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
        $form_data = [
            'first_name' => sanitize($_POST['first_name']),
            'last_name' => sanitize($_POST['last_name']),
            'gender' => sanitize($_POST['gender']),
            'date_of_birth' => sanitize($_POST['date_of_birth']),
            'birth_weight' => (float)($_POST['birth_weight'] ?? 0),
            'birth_length' => (float)($_POST['birth_length'] ?? 0),
            'head_circumference' => (float)($_POST['head_circumference'] ?? 0),
            'apgar_score_1min' => $_POST['apgar_score_1min'] !== '' ? (int)$_POST['apgar_score_1min'] : null,
            'apgar_score_5min' => $_POST['apgar_score_5min'] !== '' ? (int)$_POST['apgar_score_5min'] : null,
            'apgar_score_10min' => $_POST['apgar_score_10min'] !== '' ? (int)$_POST['apgar_score_10min'] : null,
            'condition_at_birth' => sanitize($_POST['condition_at_birth'] ?? ''),
            'baby_number' => sanitize($_POST['baby_number'] ?? ''),
            'birth_order' => (int)($_POST['birth_order'] ?? 0),
            'delivery_method' => sanitize($_POST['delivery_method'] ?? 'Normal')
        ];
        
        // Validate
        $errors = [];
        if (empty($form_data['first_name'])) $errors[] = 'First name is required.';
        if (empty($form_data['last_name'])) $errors[] = 'Last name is required.';
        if (empty($form_data['gender'])) $errors[] = 'Gender is required.';
        if (empty($form_data['date_of_birth'])) $errors[] = 'Date of birth is required.';
        
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                
                // Insert baby
                $stmt = $pdo->prepare("
                    INSERT INTO babies (
                        mother_id, first_name, last_name, gender, date_of_birth,
                        birth_weight, birth_length, head_circumference,
                        apgar_score_1min, apgar_score_5min, apgar_score_10min,
                        condition_at_birth, baby_number, birth_order, delivery_method
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $mother_id,
                    $form_data['first_name'],
                    $form_data['last_name'],
                    $form_data['gender'],
                    $form_data['date_of_birth'],
                    $form_data['birth_weight'],
                    $form_data['birth_length'],
                    $form_data['head_circumference'],
                    $form_data['apgar_score_1min'],
                    $form_data['apgar_score_5min'],
                    $form_data['apgar_score_10min'],
                    $form_data['condition_at_birth'],
                    $form_data['baby_number'],
                    $form_data['birth_order'],
                    $form_data['delivery_method']
                ]);
                
                $baby_id = $pdo->lastInsertId();
                
                $pdo->commit();
                
                logAudit($_SESSION['user_id'], 'Add Baby', 
                    "Added baby {$form_data['first_name']} {$form_data['last_name']} to mother #$mother_id");
                
                createNotification(
                    $_SESSION['user_id'],
                    "Baby {$form_data['first_name']} {$form_data['last_name']} added successfully.",
                    "mother_baby/view_mother.php?id=$mother_id",
                    'success'
                );
                
                $_SESSION['success'] = "Baby added successfully!";
                redirect("view_mother.php?id=$mother_id");
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to add baby: ' . $e->getMessage();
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
                <h1><i class="bi bi-person-plus"></i> Add Baby</h1>
                <p class="text-muted">Add a new baby for <?= sanitize($mother['first_name'] . ' ' . $mother['last_name']) ?></p>
            </div>
            <a href="view_mother.php?id=<?= $mother_id ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5>Baby Information</h5>
            </div>
            <div class="card-body">
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">First Name</label>
                                <input type="text" name="first_name" class="form-control" 
                                       value="<?= sanitize($form_data['first_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Last Name</label>
                                <input type="text" name="last_name" class="form-control" 
                                       value="<?= sanitize($form_data['last_name'] ?? '') ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label required">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select...</option>
                                    <option value="Male" <?= ($form_data['gender'] ?? '') == 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= ($form_data['gender'] ?? '') == 'Female' ? 'selected' : '' ?>>Female</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label required">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" 
                                       value="<?= sanitize($form_data['date_of_birth'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Baby Number</label>
                                <input type="text" name="baby_number" class="form-control" 
                                       value="<?= sanitize($form_data['baby_number'] ?? '') ?>" 
                                       placeholder="e.g., Baby 1">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Birth Weight (kg)</label>
                                <input type="number" name="birth_weight" class="form-control" 
                                       value="<?= $form_data['birth_weight'] ?? '' ?>" step="0.01" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Birth Length (cm)</label>
                                <input type="number" name="birth_length" class="form-control" 
                                       value="<?= $form_data['birth_length'] ?? '' ?>" step="0.1" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Head Circumference (cm)</label>
                                <input type="number" name="head_circumference" class="form-control" 
                                       value="<?= $form_data['head_circumference'] ?? '' ?>" step="0.1" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Apgar Score (1 min)</label>
                                <input type="number" name="apgar_score_1min" class="form-control" 
                                       value="<?= $form_data['apgar_score_1min'] ?? '' ?>" min="0" max="10">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Apgar Score (5 min)</label>
                                <input type="number" name="apgar_score_5min" class="form-control" 
                                       value="<?= $form_data['apgar_score_5min'] ?? '' ?>" min="0" max="10">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Apgar Score (10 min)</label>
                                <input type="number" name="apgar_score_10min" class="form-control" 
                                       value="<?= $form_data['apgar_score_10min'] ?? '' ?>" min="0" max="10">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Birth Order</label>
                                <input type="number" name="birth_order" class="form-control" 
                                       value="<?= $form_data['birth_order'] ?? '' ?>" min="1">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Delivery Method</label>
                                <select name="delivery_method" class="form-select">
                                    <option value="Normal" <?= ($form_data['delivery_method'] ?? '') == 'Normal' ? 'selected' : '' ?>>Normal</option>
                                    <option value="Caesarean" <?= ($form_data['delivery_method'] ?? '') == 'Caesarean' ? 'selected' : '' ?>>Caesarean</option>
                                    <option value="Assisted" <?= ($form_data['delivery_method'] ?? '') == 'Assisted' ? 'selected' : '' ?>>Assisted</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Condition at Birth</label>
                        <textarea name="condition_at_birth" class="form-control" rows="2"><?= sanitize($form_data['condition_at_birth'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        This baby will be linked to <?= sanitize($mother['first_name'] . ' ' . $mother['last_name']) ?>.
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Add Baby
                    </button>
                    <a href="view_mother.php?id=<?= $mother_id ?>" class="btn btn-secondary">Cancel</a>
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