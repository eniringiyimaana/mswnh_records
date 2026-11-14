<?php
// admin/storage/boxes.php - Modern UI
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'Boxes';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$boxes = $pdo->query("
    SELECT b.*, 
           d.drawer_name
    FROM boxes b
    LEFT JOIN drawers d ON b.drawer_id = d.id
    ORDER BY b.box_name
")->fetchAll();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-archive me-2"></i> Boxes</h1></div>
            <a href="boxes_add.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Add Box</a>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="boxesTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Box Name</th>
                                <th>Code</th>
                                <th>Drawer</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($boxes as $box): ?>
                            <tr>
                                <td>#<?= $box['id'] ?></td>
                                <td><strong><?= sanitize($box['box_name']) ?></strong></td>
                                <td><span class="badge bg-secondary"><?= sanitize($box['box_code']) ?></span></td>
                                <td><?= sanitize($box['drawer_name'] ?? 'N/A') ?></td>
                                <td>
                                    <a href="boxes_edit.php?id=<?= $box['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                    <a href="boxes_delete.php?id=<?= $box['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this box?')"><i class="bi bi-trash"></i></a>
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
<script>
$(document).ready(function() {
    $('#boxesTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[1, 'asc']]
    });
});
</script>
<?php include '../../includes/footer.php'; ?>