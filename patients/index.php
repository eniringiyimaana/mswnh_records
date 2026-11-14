<?php
// patients/index.php - Modern UI
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Receptionist', 'Doctor', 'Nurse']);

$page_title = 'Patient Management';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';

// Fixed query - include pf.id as file_id
$patients = $GLOBALS['pdo']->query("
    SELECT p.*, 
           pf.id as file_id, 
           pf.file_number, 
           pf.status as file_status 
    FROM patients p 
    LEFT JOIN patient_files pf ON p.id = pf.patient_id 
    ORDER BY p.id DESC 
    LIMIT 50
")->fetchAll();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-people me-2"></i> Patient Management</h1></div>
            <a href="add.php" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Register Patient</a>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="patientTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Hospital #</th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Age</th>
                                <th>Phone</th>
                                <th>File</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patients as $p): ?>
                            <tr>
                                <td>#<?= $p['id'] ?></td>
                                <td><strong><?= sanitize($p['hospital_number']) ?></strong></td>
                                <td><?= sanitize($p['first_name'] . ' ' . $p['last_name']) ?></td>
                                <td><?= $p['gender'] ?></td>
                                <td><?= $p['age'] ?? 'N/A' ?></td>
                                <td><?= sanitize($p['phone'] ?? 'N/A') ?></td>
                                <td><?= sanitize($p['file_number'] ?? '<span class="text-muted">No File</span>') ?></td>
                                <td><?= $p['file_status'] ? getStatusBadge($p['file_status']) : '<span class="badge bg-secondary">No File</span>' ?></td>
                                <td>
                                    <a href="view.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-info" title="View"><i class="bi bi-eye"></i></a>
                                    <a href="edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <?php if (empty($p['file_id'])): ?>
                                        <a href="../records/create_file.php?patient_id=<?= $p['id'] ?>" class="btn btn-sm btn-success" title="Create File"><i class="bi bi-folder-plus"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/datatables.min.js"></script>
<script>
$(document).ready(function() {
    $('#patientTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[0, 'desc']]
    });
});
</script>
<?php include '../includes/footer.php'; ?>