<?php
// admin/departments/index.php - Modern UI
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);
$page_title = 'Department Management';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
$depts = $GLOBALS['pdo']->query("SELECT d.*, (SELECT COUNT(*) FROM users WHERE department_id = d.id) as user_count FROM departments d ORDER BY d.dept_name")->fetchAll();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-building me-2"></i> Department Management</h1></div>
            <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Add Department</a>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="deptTable">
                        <thead><tr>
                            <th>#</th><th>Name</th><th>Code</th><th>Users</th><th>Status</th><th>Actions</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($depts as $d): ?>
                            <tr>
                                <td>#<?= $d['id'] ?></td>
                                <td><strong><?= sanitize($d['dept_name']) ?></strong></td>
                                <td><span class="badge bg-secondary"><?= sanitize($d['dept_code']) ?></span></td>
                                <td><span class="badge bg-info"><?= $d['user_count'] ?></span></td>
                                <td><?= $d['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>' ?></td>
                                <td>
                                    <a href="edit.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                    <a href="delete.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this department?')"><i class="bi bi-trash"></i></a>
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
<script src="../../assets/js/jquery.min.js"></script>
<script src="../../assets/js/datatables.min.js"></script>
<script>$(document).ready(function(){$('#deptTable').DataTable({responsive:true,pageLength:25});});</script>
<?php include '../../includes/footer.php'; ?>