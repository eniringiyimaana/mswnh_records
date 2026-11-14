<?php
// admin/storage/rooms.php - Modern UI
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);
$page_title = 'Storage Rooms';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';
$rooms = $GLOBALS['pdo']->query("SELECT * FROM storage_rooms ORDER BY room_name")->fetchAll();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-door-open me-2"></i> Storage Rooms</h1></div>
            <a href="rooms_add.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Add Room</a>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>#</th><th>Name</th><th>Code</th><th>Capacity</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($rooms as $r): ?>
                            <tr>
                                <td>#<?= $r['id'] ?></td>
                                <td><strong><?= sanitize($r['room_name']) ?></strong></td>
                                <td><span class="badge bg-secondary"><?= sanitize($r['room_code']) ?></span></td>
                                <td><?= $r['capacity'] ?></td>
                                <td>
                                    <a href="rooms_edit.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                    <a href="rooms_delete.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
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
<?php include '../../includes/footer.php'; ?>