<?php
// audit/index.php - Modern UI
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Auditor']);
$page_title = 'Audit Trail';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
$logs = $GLOBALS['pdo']->query("SELECT al.*, u.full_name as user_name FROM audit_logs al JOIN users u ON al.user_id = u.id ORDER BY al.timestamp DESC LIMIT 50")->fetchAll();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-list-check me-2"></i> Audit Trail</h1></div>
            <a href="export.php" class="btn btn-success"><i class="bi bi-download me-1"></i> Export</a>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="auditTable">
                        <thead><tr>
                            <th>#</th><th>User</th><th>Action</th><th>Description</th><th>IP</th><th>Timestamp</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($logs as $l): ?>
                            <tr>
                                <td>#<?= $l['id'] ?></td>
                                <td><?= sanitize($l['user_name']) ?></td>
                                <td><span class="badge bg-secondary"><?= sanitize($l['action']) ?></span></td>
                                <td><?= sanitize(substr($l['description'] ?? '', 0, 50)) ?></td>
                                <td><code><?= sanitize($l['ip_address'] ?? 'N/A') ?></code></td>
                                <td><?= formatDate($l['timestamp']) ?></td>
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
<script>$(document).ready(function(){$('#auditTable').DataTable({responsive:true,pageLength:25,order:[[5,'desc']]});});</script>
<?php include '../includes/footer.php'; ?>