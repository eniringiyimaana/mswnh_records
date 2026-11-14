<?php
// mother_baby/edit_baby.php
// Edit baby details
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor']);

$baby_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$baby_id) {
    redirect('index.php');
}

// Get baby details
$stmt = $pdo->prepare("
    SELECT b.*, m.id as mother_id, m.patient_id as mother_patient_id,
           p.first_name as mother_first_name, p.last_name as mother_last_name
    FROM babies b
    LEFT JOIN mothers m ON b.mother_id = m.id
    LEFT JOIN patients p ON m.patient_id = p.id
    WHERE b.id = ?
");
$stmt->execute([$baby_id]);
$baby = $stmt->fetch();

if (!$baby) {
    redirect('index.php');
}

$page_title = 'Edit Baby';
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
                $stmt = $pdo->prepare("
                    UPDATE babies SET
                        first_name = ?, last_name = ?, gender = ?, date_of_birth = ?,
                        birth_weight = ?, birth_length = ?, head_circumference = ?,
                        apgar_score_1min = ?, apgar_score_5min = ?, apgar_score_10min = ?,
                        condition_at_birth = ?, baby_number = ?, birth_order = ?,
                        delivery_method = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([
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
                    $form_data['delivery_method'],
                    $baby_id
                ]);
                
                logAudit($_SESSION['user_id'], 'Edit Baby', 
                    "Edited baby #$baby_id: {$form_data['first_name']} {$form_data['last_name']}");
                
                $success = "Baby updated successfully!";
                
                // Refresh baby data
                $stmt = $pdo->prepare("SELECT * FROM babies WHERE id = ?");
                $stmt->execute([$baby_id]);
                $baby = $stmt->fetch();
                
            } catch (Exception $e) {
                $error = 'Failed to update baby: ' . $e->getMessage();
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
                <h1><i class="bi bi-pencil"></i> Edit Baby</h1>
                <p class="text-muted">Update baby information</p>
            </div>
            <a href="view_baby.php?id=<?= $baby_id ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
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
                <h5>Baby Information</h5>
                <?php if ($baby['mother_id']): ?>
                    <small class="text-muted">Mother: <?= sanitize($baby['mother_first_name'] . ' ' . $baby['mother_last_name']) ?></small>
                <?php else: ?>
                    <small class="text-muted text-warning">Unlinked</small>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">First Name</label>
                                <input type="text" name="first_name" class="form-control" 
                                       value="<?= sanitize($baby['first_name']) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label required">Last Name</label>
                                <input type="text" name="last_name" class="form-control" 
                                       value="<?= sanitize($baby['last_name']) ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label required">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select...</option>
                                    <option value="Male" <?= $baby['gender'] == 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= $baby['gender'] == 'Female' ? 'selected' : '' ?>>Female</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label required">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" 
                                       value="<?= $baby['date_of_birth'] ?>" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Baby Number</label>
                                <input type="text" name="baby_number" class="form-control" 
                                       value="<?= sanitize($baby['baby_number']) ?>" 
                                       placeholder="e.g., Baby 1">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Birth Weight (kg)</label>
                                <input type="number" name="birth_weight" class="form-control" 
                                       value="<?= $baby['birth_weight'] ?>" step="0.01" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Birth Length (cm)</label>
                                <input type="number" name="birth_length" class="form-control" 
                                       value="<?= $baby['birth_length'] ?>" step="0.1" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Head Circumference (cm)</label>
                                <input type="number" name="head_circumference" class="form-control" 
                                       value="<?= $baby['head_circumference'] ?>" step="0.1" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Apgar Score (1 min)</label>
                                <input type="number" name="apgar_score_1min" class="form-control" 
                                       value="<?= $baby['apgar_score_1min'] ?? '' ?>" min="0" max="10">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Apgar Score (5 min)</label>
                                <input type="number" name="apgar_score_5min" class="form-control" 
                                       value="<?= $baby['apgar_score_5min'] ?? '' ?>" min="0" max="10">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Apgar Score (10 min)</label>
                                <input type="number" name="apgar_score_10min" class="form-control" 
                                       value="<?= $baby['apgar_score_10min'] ?? '' ?>" min="0" max="10">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Birth Order</label>
                                <input type="number" name="birth_order" class="form-control" 
                                       value="<?= $baby['birth_order'] ?? '' ?>" min="1">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Delivery Method</label>
                                <select name="delivery_method" class="form-select">
                                    <option value="Normal" <?= ($baby['delivery_method'] ?? '') == 'Normal' ? 'selected' : '' ?>>Normal</option>
                                    <option value="Caesarean" <?= ($baby['delivery_method'] ?? '') == 'Caesarean' ? 'selected' : '' ?>>Caesarean</option>
                                    <option value="Assisted" <?= ($baby['delivery_method'] ?? '') == 'Assisted' ? 'selected' : '' ?>>Assisted</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Condition at Birth</label>
                        <textarea name="condition_at_birth" class="form-control" rows="2"><?= sanitize($baby['condition_at_birth']) ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Baby
                    </button>
                    <a href="view_baby.php?id=<?= $baby_id ?>" class="btn btn-secondary">Cancel</a>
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