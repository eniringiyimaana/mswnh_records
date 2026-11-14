<?php
// file_tracking/overdue.php
// View and manage overdue files
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$page_title = 'Overdue Files';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

// Get overdue requests
$overdue = $pdo->query("
    SELECT fr.*, 
           pf.file_number,
           p.id as patient_id, p.first_name, p.last_name, p.hospital_number,
           u.full_name as requester,
           d.dept_name as department,
           DATEDIFF(CURDATE(), fr.expected_return_date) as days_overdue
    FROM file_requests fr
    JOIN patient_files pf ON fr.file_id = pf.id
    JOIN patients p ON pf.patient_id = p.id
    JOIN users u ON fr.requester_user_id = u.id
    JOIN departments d ON fr.department_id = d.id
    WHERE fr.expected_return_date < CURDATE() 
    AND fr.status NOT IN ('Returned', 'Rejected')
    ORDER BY fr.expected_return_date ASC
")->fetchAll();

// Send notifications for overdue (if not already sent)
foreach ($overdue as $req) {
    if ($req['overdue_notification_sent'] == 0) {
        createNotification(
            $req['requester_user_id'],
            "⚠️ File {$req['file_number']} is overdue by {$req['days_overdue']} days. Expected return was " . formatDate($req['expected_return_date']),
            "file_tracking/request_view.php?id={$req['id']}",
            'danger'
        );
        
        $pdo->prepare("UPDATE file_requests SET overdue_notification_sent = 1 WHERE id = ?")
            ->execute([$req['id']]);
    }
}

$overdue_count = count($overdue);
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-exclamation-triangle"></i> Overdue Files</h1>
                <p class="text-muted">Files that are past their expected return date</p>
            </div>
            <div>
                <a href="requests.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>

        <?php if ($overdue_count == 0): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> No overdue files found. All files are on time!
            </div>
        <?php else: ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i>
                <strong><?= number_format($overdue_count) ?></strong> file(s) are currently overdue.
                Please contact the requesters to return the files.
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="overdueTable">
                            <thead>
                                <tr>
                                    <th>File #</th>
                                    <th>Patient</th>
                                    <th>Requester</th>
                                    <th>Department</th>
                                    <th>Expected Return</th>
                                    <th>Days Overdue</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($overdue as $req): ?>
                                    <tr class="table-danger">
                                        <td><strong><?= sanitize($req['file_number']) ?></strong></td>
                                        <td>
                                            <?= sanitize($req['first_name'] . ' ' . $req['last_name']) ?>
                                            <br>
                                            <small class="text-muted"><?= sanitize($req['hospital_number']) ?></small>
                                        </td>
                                        <td><?= sanitize($req['requester']) ?></td>
                                        <td><?= sanitize($req['department']) ?></td>
                                        <td><?= formatDate($req['expected_return_date']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $req['days_overdue'] > 30 ? 'danger' : 
                                                ($req['days_overdue'] > 14 ? 'warning' : 'info')
                                            ?>">
                                                <?= number_format($req['days_overdue']) ?> days
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="request_view.php?id=<?= $req['id'] ?>" class="btn btn-info">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="return_file.php?id=<?= $req['id'] ?>" class="btn btn-warning">
                                                    <i class="bi bi-arrow-return-left"></i> Return
                                                </a>
                                                <button class="btn btn-danger" onclick="sendReminder(<?= $req['id'] ?>)">
                                                    <i class="bi bi-bell"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Bulk Action -->
            <div class="card mt-3">
                <div class="card-body">
                    <form method="post" action="return_file.php" onsubmit="return confirm('Return all overdue files?')">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="bulk_return" value="1">
                        
                        <?php foreach ($overdue as $req): ?>
                            <input type="hidden" name="request_ids[]" value="<?= $req['id'] ?>">
                        <?php endforeach; ?>
                        
                        <button type="submit" class="btn btn-warning btn-lg">
                            <i class="bi bi-arrow-return-left"></i> Return All Overdue Files
                        </button>
                        <span class="text-muted ms-3">
                            <small>This will mark all overdue files as returned</small>
                        </span>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/datatables.min.js"></script>
<script>
$(document).ready(function() {
    $('#overdueTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[5, 'desc']],
        language: {
            search: "Search overdue files:",
            lengthMenu: "Show _MENU_ files per page",
            info: "Showing _START_ to _END_ of _TOTAL_ overdue files",
        }
    });
});

function sendReminder(requestId) {
    if (confirm('Send reminder notification to requester?')) {
        // AJAX call to send reminder
        fetch('send_reminder.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'request_id=' + requestId + '&csrf_token=<?= generateCsrfToken() ?>'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Reminder sent successfully!');
            } else {
                alert('Failed to send reminder: ' + data.error);
            }
        })
        .catch(error => {
            alert('Error sending reminder: ' + error);
        });
    }
}
</script>

<?php include '../includes/footer.php'; ?>