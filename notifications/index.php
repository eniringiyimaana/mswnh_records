<?php
// notifications/index.php - Modern UI
require_once '../includes/auth_check.php';
$page_title = 'Notifications';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
$notifications = $GLOBALS['pdo']->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$notifications->execute([$_SESSION['user_id']]);
$notifs = $notifications->fetchAll();
$unread = $GLOBALS['pdo']->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$unread->execute([$_SESSION['user_id']]);
$unread_count = $unread->fetchColumn();
?>
<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div><h1><i class="bi bi-bell me-2"></i> Notifications</h1></div>
            <?php if ($unread_count > 0): ?>
                <a href="mark_all_read.php" class="btn btn-success"><i class="bi bi-check-all me-1"></i> Mark All Read</a>
            <?php endif; ?>
        </div>
        <?php if (empty($notifs)): ?>
            <div class="card"><div class="card-body text-center py-5"><i class="bi bi-bell-slash fs-1 text-muted"></i><p class="mt-3">No notifications</p></div></div>
        <?php else: ?>
            <div class="card">
                <div class="list-group list-group-flush">
                    <?php foreach ($notifs as $n): ?>
                        <div class="list-group-item <?= $n['is_read'] ? '' : 'bg-light' ?>">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <?php if (!$n['is_read']): ?><span class="badge bg-primary me-2">New</span><?php endif; ?>
                                    <span class="badge bg-<?= $n['type'] == 'success' ? 'success' : ($n['type'] == 'danger' ? 'danger' : 'info') ?>"><?= ucfirst($n['type']) ?></span>
                                    <?= nl2br(sanitize($n['message'])) ?>
                                    <br><small class="text-muted"><?= formatDate($n['created_at']) ?></small>
                                </div>
                                <div>
                                    <?php if (!$n['is_read']): ?>
                                        <a href="mark_read.php?id=<?= $n['id'] ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-check"></i></a>
                                    <?php endif; ?>
                                    <a href="delete.php?id=<?= $n['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>