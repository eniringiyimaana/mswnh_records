<?php
// admin/storage/shelves.php - Modern UI
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'Shelves';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$shelves = $pdo->query("
    SELECT s.*, 
           r.rack_name,
           (SELECT COUNT(*) FROM drawers WHERE shelf_id = s.id) as drawer_count
    FROM shelves s
    LEFT JOIN racks r ON s.rack_id = r.id
    ORDER BY s.shelf_name
")->fetchAll();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-layers me-2"></i> Shelves</h1></div>
            <a href="shelves_add.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Add Shelf</a>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="shelvesTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Shelf Name</th>
                                <th>Code</th>
                                <th>Rack</th>
                                <th>Drawers</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($shelves as $shelf): ?>
                            <tr>
                                <td>#<?= $shelf['id'] ?></td>
                                <td><strong><?= sanitize($shelf['shelf_name']) ?></strong></td>
                                <td><span class="badge bg-secondary"><?= sanitize($shelf['shelf_code']) ?></span></td>
                                <td><?= sanitize($shelf['rack_name'] ?? 'N/A') ?></td>
                                <td><span class="badge bg-info"><?= $shelf['drawer_count'] ?></span></td>
                                <td>
                                    <a href="shelves_edit.php?id=<?= $shelf['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                    <a href="shelves_delete.php?id=<?= $shelf['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this shelf?')"><i class="bi bi-trash"></i></a>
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
    $('#shelvesTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[1, 'asc']]
    });
});
</script>
<?php include '../../includes/footer.php'; ?>