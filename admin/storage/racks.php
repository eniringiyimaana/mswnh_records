<?php
// admin/storage/racks.php - Modern UI
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'Racks';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$racks = $pdo->query("
    SELECT r.*, 
           c.cabinet_name,
           (SELECT COUNT(*) FROM shelves WHERE rack_id = r.id) as shelf_count
    FROM racks r
    LEFT JOIN cabinets c ON r.cabinet_id = c.id
    ORDER BY r.rack_name
")->fetchAll();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-grid me-2"></i> Racks</h1></div>
            <a href="racks_add.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Add Rack</a>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="racksTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Rack Name</th>
                                <th>Code</th>
                                <th>Cabinet</th>
                                <th>Shelves</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($racks as $rack): ?>
                            <tr>
                                <td>#<?= $rack['id'] ?></td>
                                <td><strong><?= sanitize($rack['rack_name']) ?></strong></td>
                                <td><span class="badge bg-secondary"><?= sanitize($rack['rack_code']) ?></span></td>
                                <td><?= sanitize($rack['cabinet_name'] ?? 'N/A') ?></td>
                                <td><span class="badge bg-info"><?= $rack['shelf_count'] ?></span></td>
                                <td>
                                    <a href="racks_edit.php?id=<?= $rack['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                    <a href="racks_delete.php?id=<?= $rack['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this rack?')"><i class="bi bi-trash"></i></a>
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
    $('#racksTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[1, 'asc']]
    });
});
</script>
<?php include '../../includes/footer.php'; ?>