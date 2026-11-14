<?php
// patients/delete.php
// Delete patient (with safety checks)
require_once '../includes/auth_check.php';
checkPermission(['System Administrator']);

$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$patient_id) {
    redirect('index.php');
}

// Get patient details
$stmt = $pdo->prepare("SELECT id, first_name, last_name, hospital_number FROM patients WHERE id = ?");
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();

if (!$patient) {
    redirect('index.php');
}

// Check for related records
$file_exists = $pdo->prepare("SELECT id FROM patient_files WHERE patient_id = ?");
$file_exists->execute([$patient_id]);
$has_file = $file_exists->fetch();

$mother_exists = $pdo->prepare("SELECT id FROM mothers WHERE patient_id = ?");
$mother_exists->execute([$patient_id]);
$is_mother = $mother_exists->fetch();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Delete related records (cascade will handle most)
            if ($is_mother) {
                $pdo->prepare("DELETE FROM mothers WHERE patient_id = ?")->execute([$patient_id]);
            }
            
            if ($has_file) {
                $pdo->prepare("DELETE FROM patient_files WHERE patient_id = ?")->execute([$patient_id]);
            }
            
            // Delete patient
            $stmt = $pdo->prepare("DELETE FROM patients WHERE id = ?");
            $stmt->execute([$patient_id]);
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Delete Patient', 
                "Deleted patient: {$patient['first_name']} {$patient['last_name']} ({$patient['hospital_number']})");
            
            $_SESSION['success'] = "Patient deleted successfully!";
            redirect('index.php');
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Cannot delete patient: ' . $e->getMessage();
        }
    }
}

$page_title = 'Delete Patient';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-trash"></i> Delete Patient</h1>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-danger text-white">
                <h5><i class="bi bi-exclamation-triangle"></i> Confirm Deletion</h5>
            </div>
            <div class="card-body">
                <p>Are you sure you want to delete the following patient?</p>
                
                <div class="alert alert-warning">
                    <table class="table table-bordered">
                        <tr>
                            <th width="30%">Patient Name</th>
                            <td><strong><?= sanitize($patient['first_name'] . ' ' . $patient['last_name']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Hospital Number</th>
                            <td><?= sanitize($patient['hospital_number']) ?></td>
                        </tr>
                        <tr>
                            <th>Has File</th>
                            <td><?= $has_file ? 'Yes' : 'No' ?></td>
                        </tr>
                        <tr>
                            <th>Is Mother</th>
                            <td><?= $is_mother ? 'Yes' : 'No' ?></td>
                        </tr>
                    </table>
                    
                    <p class="text-danger"><strong>This will also delete:</strong></p>
                    <ul>
                        <?php if ($has_file): ?>
                            <li>Patient file and all related records</li>
                            <li>File movements history</li>
                            <li>File requests history</li>
                        <?php endif; ?>
                        <?php if ($is_mother): ?>
                            <li>Mother records</li>
                            <li>Baby records (if linked)</li>
                        <?php endif; ?>
                        <li>All audit trail entries</li>
                    </ul>
                    <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                </div>
                
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Confirm Delete
                        </button>
                        <a href="view.php?id=<?= $patient_id ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>