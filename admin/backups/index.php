<?php
// admin/backups/index.php - Complete Backup Management
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'Backup Management';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$backup_dir = '../../backups/sql/';

// ============================================
// HANDLE BACKUP CREATION
// ============================================
if (isset($_GET['action']) && $_GET['action'] === 'create') {
    if (!verifyCsrfToken($_GET['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    // Create backup directory if it doesn't exist
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0777, true);
    }
    
    $filename = 'mswnh_backup_' . date('Ymd_His') . '.sql';
    $filepath = $backup_dir . $filename;
    
    // Try using mysqldump first
    $mysqldump_path = 'mysqldump'; // Default path
    
    // Try to find mysqldump in common XAMPP locations
    $possible_paths = [
        'C:\\xampp\\mysql\\bin\\mysqldump.exe',
        'C:\\xampp_lite_8_5\\mysql\\bin\\mysqldump.exe',
        'C:\\xampp_lite\\mysql\\bin\\mysqldump.exe',
        '/usr/bin/mysqldump',
        '/usr/local/bin/mysqldump'
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            $mysqldump_path = $path;
            break;
        }
    }
    
    // Build the command
    $command = sprintf(
        '"%s" --user=%s --password=%s --host=%s --port=%s --add-drop-table --complete-insert --skip-comments %s 2>&1 > "%s"',
        $mysqldump_path,
        DB_USER,
        DB_PASS,
        DB_HOST,
        '3306',
        DB_NAME,
        $filepath
    );
    
    // Execute the command
    exec($command, $output, $return_var);
    
    // Check if backup was created successfully
    if ($return_var === 0 && file_exists($filepath) && filesize($filepath) > 0) {
        $size = filesize($filepath);
        
        // Insert backup record into database
        $stmt = $pdo->prepare("
            INSERT INTO backups (backup_file, backup_size, backup_type, created_by_user_id) 
            VALUES (?, ?, 'manual', ?)
        ");
        $stmt->execute([$filename, $size, $_SESSION['user_id']]);
        
        logAudit($_SESSION['user_id'], 'Create Backup', "Created backup: $filename");
        $_SESSION['success'] = "Backup created successfully: $filename";
    } else {
        // If mysqldump fails, try PHP-based backup
        $sql = "-- MSWNH Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- Database: " . DB_NAME . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
        
        // Get all tables
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($tables as $table) {
            // Drop table
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            
            // Create table structure
            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
            $sql .= $create['Create Table'] . ";\n\n";
            
            // Get data
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll();
            if (count($rows) > 0) {
                $sql .= "INSERT INTO `$table` VALUES\n";
                $values = [];
                foreach ($rows as $row) {
                    $escaped = array_map(function($val) use ($pdo) {
                        if ($val === null) return 'NULL';
                        return $pdo->quote($val);
                    }, $row);
                    $values[] = "(" . implode(", ", $escaped) . ")";
                }
                $sql .= implode(",\n", $values) . ";\n\n";
            }
        }
        
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        
        if (file_put_contents($filepath, $sql) !== false) {
            $size = filesize($filepath);
            $stmt = $pdo->prepare("
                INSERT INTO backups (backup_file, backup_size, backup_type, created_by_user_id) 
                VALUES (?, ?, 'manual', ?)
            ");
            $stmt->execute([$filename, $size, $_SESSION['user_id']]);
            
            logAudit($_SESSION['user_id'], 'Create Backup', "Created backup: $filename (PHP method)");
            $_SESSION['success'] = "Backup created successfully: $filename";
        } else {
            $_SESSION['error'] = 'Failed to create backup. Please check permissions.';
        }
    }
    
    redirect('index.php');
}

// ============================================
// HANDLE BACKUP DELETION
// ============================================
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['file'])) {
    if (!verifyCsrfToken($_GET['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    
    $filename = basename($_GET['file']);
    $filepath = $backup_dir . $filename;
    
    if (file_exists($filepath) && unlink($filepath)) {
        $stmt = $pdo->prepare("DELETE FROM backups WHERE backup_file = ?");
        $stmt->execute([$filename]);
        
        logAudit($_SESSION['user_id'], 'Delete Backup', "Deleted backup: $filename");
        $_SESSION['success'] = "Backup deleted successfully!";
    } else {
        $_SESSION['error'] = 'Failed to delete backup file.';
    }
    
    redirect('index.php');
}

// ============================================
// GET BACKUPS LIST
// ============================================
$backups = $pdo->query("
    SELECT b.*, u.full_name as created_by 
    FROM backups b 
    JOIN users u ON b.created_by_user_id = u.id 
    ORDER BY b.created_at DESC
")->fetchAll();

// Get statistics
$total_backups = count($backups);
$total_size = 0;
foreach ($backups as $b) {
    $total_size += $b['backup_size'];
}

// Check if any backup files are missing
foreach ($backups as &$b) {
    $filepath = $backup_dir . $b['backup_file'];
    $b['file_exists'] = file_exists($filepath);
}
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-database-backup me-2"></i> Backup Management</h1>
                <p class="text-muted">Manage database backups</p>
            </div>
            <a href="?action=create&csrf_token=<?= generateCsrfToken() ?>" 
               class="btn btn-primary" 
               onclick="return confirm('Create a new database backup? This may take a few moments.')">
                <i class="bi bi-plus-circle me-1"></i> Create Backup
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stats-card bg-primary-gradient">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Total Backups</div>
                            <div class="count"><?= number_format($total_backups) ?></div>
                        </div>
                        <div class="icon"><i class="bi bi-archive"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card bg-success-gradient">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Total Size</div>
                            <div class="count"><?= number_format($total_size / 1024 / 1024, 2) ?> MB</div>
                        </div>
                        <div class="icon"><i class="bi bi-hdd-stack"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card bg-info-gradient">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="label">Backup Directory</div>
                            <div class="count" style="font-size: 1rem;"><?= $backup_dir ?></div>
                            <small><?= is_dir($backup_dir) ? '✅ Writable' : '⚠️ Not found' ?></small>
                        </div>
                        <div class="icon"><i class="bi bi-folder"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Backup Table -->
        <div class="card">
            <div class="card-body">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-2"></i> <?= $_SESSION['success'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle me-2"></i> <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-hover" id="backupTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>File Name</th>
                                <th>Size</th>
                                <th>Created By</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($backups)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="bi bi-inbox fs-2 d-block text-muted"></i>
                                        <p class="text-muted">No backups found</p>
                                        <a href="?action=create&csrf_token=<?= generateCsrfToken() ?>" 
                                           class="btn btn-primary btn-sm">
                                            <i class="bi bi-plus-circle me-1"></i> Create First Backup
                                        </a>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($backups as $b): ?>
                                    <tr>
                                        <td>#<?= $b['id'] ?></td>
                                        <td>
                                            <strong><?= sanitize($b['backup_file']) ?></strong>
                                        </td>
                                        <td>
                                            <?php 
                                            if ($b['backup_size'] < 1024) {
                                                echo $b['backup_size'] . ' B';
                                            } elseif ($b['backup_size'] < 1024 * 1024) {
                                                echo number_format($b['backup_size'] / 1024, 2) . ' KB';
                                            } else {
                                                echo number_format($b['backup_size'] / 1024 / 1024, 2) . ' MB';
                                            }
                                            ?>
                                        </td>
                                        <td><?= sanitize($b['created_by']) ?></td>
                                        <td><?= formatDate($b['created_at']) ?></td>
                                        <td>
                                            <?php if ($b['file_exists']): ?>
                                                <span class="badge bg-success">Available</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Missing</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <?php if ($b['file_exists']): ?>
                                                    <a href="../../backups/sql/<?= urlencode($b['backup_file']) ?>" 
                                                       download class="btn btn-success" title="Download">
                                                        <i class="bi bi-download"></i>
                                                    </a>
                                                    <a href="restore.php?file=<?= urlencode($b['backup_file']) ?>" 
                                                       class="btn btn-warning" title="Restore"
                                                       onclick="return confirm('Restore this backup? This will overwrite the current database.')">
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <button class="btn btn-secondary" disabled title="File missing">
                                                        <i class="bi bi-exclamation-triangle"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <a href="?action=delete&file=<?= urlencode($b['backup_file']) ?>&csrf_token=<?= generateCsrfToken() ?>" 
                                                   class="btn btn-danger" title="Delete"
                                                   onclick="return confirm('Delete this backup file?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Backup Tips -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="bi bi-lightbulb me-2"></i> Backup Tips</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-clock-history text-primary fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>Regular Backups</h6>
                                <p class="text-muted">Create backups regularly, especially after major data changes.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-shield-check text-success fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>Verify Backups</h6>
                                <p class="text-muted">Test your backups by restoring to a test environment.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-cloud-download text-info fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>Offsite Storage</h6>
                                <p class="text-muted">Download backups and store them in a secure offsite location.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/jquery.min.js"></script>
<script src="../../assets/js/datatables.min.js"></script>
<script>
$(document).ready(function() {
    $('#backupTable').DataTable({
        responsive: true,
        pageLength: 15,
        order: [[4, 'desc']],
        language: {
            search: "Search backups:",
            lengthMenu: "Show _MENU_ backups per page",
            info: "Showing _START_ to _END_ of _TOTAL_ backups",
        },
        columnDefs: [
            { orderable: false, targets: [6] } // Disable ordering on Actions column
        ]
    });
});
</script>

<style>
.stats-card {
    border-radius: 12px;
    padding: 20px;
    color: white;
    transition: transform 0.3s, box-shadow 0.3s;
}
.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}
.stats-card .icon {
    font-size: 2.5rem;
    opacity: 0.8;
}
.stats-card .count {
    font-size: 2rem;
    font-weight: 700;
}
.stats-card .label {
    font-size: 0.85rem;
    opacity: 0.9;
}
.bg-primary-gradient { background: linear-gradient(135deg, #1a5276 0%, #2e86c1 100%); }
.bg-success-gradient { background: linear-gradient(135deg, #1a7a3a 0%, #2ecc71 100%); }
.bg-info-gradient { background: linear-gradient(135deg, #0e6655 0%, #1abc9c 100%); }
</style>

<?php include '../../includes/footer.php'; ?>