<?php
// file_tracking/request_file.php
// Request a patient file - COMPLETE FIX
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor', 'Nurse']);

$page_title = 'Request File';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

// Get departments for dropdown
$departments = $pdo->query("SELECT id, dept_name FROM departments WHERE is_active = 1 ORDER BY dept_name")->fetchAll();

$error = '';
$success = '';
$search_results = [];
$selected_file = null;
$file_id = isset($_GET['file_id']) ? (int)$_GET['file_id'] : 0;
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

// Handle search - FIXED
if (!empty($search_term)) {
    $search = '%' . $search_term . '%';
    
    // Get available files only
    $stmt = $pdo->prepare("
        SELECT pf.id, pf.file_number, pf.status,
               p.id as patient_id, p.first_name, p.last_name, p.hospital_number
        FROM patient_files pf
        JOIN patients p ON pf.patient_id = p.id
        WHERE (pf.file_number LIKE ? 
               OR p.first_name LIKE ? 
               OR p.last_name LIKE ? 
               OR p.hospital_number LIKE ?)
        AND pf.status = 'Available'
        AND pf.id NOT IN (SELECT COALESCE(file_id, 0) FROM archives WHERE destroyed = 1)
        ORDER BY pf.file_number
        LIMIT 50
    ");
    $stmt->execute([$search, $search, $search, $search]);
    $search_results = $stmt->fetchAll();
    
    // If no results, show helpful message
    if (empty($search_results)) {
        // Check if any files exist at all
        $check = $pdo->prepare("
            SELECT COUNT(*) FROM patient_files pf
            JOIN patients p ON pf.patient_id = p.id
            WHERE pf.file_number LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR p.hospital_number LIKE ?
        ");
        $check->execute([$search, $search, $search, $search]);
        $total_found = $check->fetchColumn();
        
        if ($total_found > 0) {
            // Check if any are available
            $avail = $pdo->prepare("
                SELECT COUNT(*) FROM patient_files pf
                JOIN patients p ON pf.patient_id = p.id
                WHERE (pf.file_number LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR p.hospital_number LIKE ?)
                AND pf.status = 'Available'
            ");
            $avail->execute([$search, $search, $search, $search]);
            $avail_count = $avail->fetchColumn();
            
            if ($avail_count == 0) {
                $error = 'Found ' . $total_found . ' file(s), but none are available. Only "Available" files can be requested.';
            } else {
                $error = 'No available files found. Try a different search.';
            }
        } else {
            $error = 'No files found matching "' . sanitize($search_term) . '". Try a different search.';
        }
    }
}

// Handle file selection via GET
if ($file_id) {
    $stmt = $pdo->prepare("
        SELECT pf.*, p.first_name, p.last_name, p.hospital_number
        FROM patient_files pf
        JOIN patients p ON pf.patient_id = p.id
        WHERE pf.id = ?
    ");
    $stmt->execute([$file_id]);
    $selected_file = $stmt->fetch();
    
    if (!$selected_file) {
        $error = 'File not found.';
    } elseif ($selected_file['status'] != 'Available') {
        $error = 'File is not available for request. Status: ' . $selected_file['status'];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $file_id = (int)$_POST['file_id'];
        $department_id = (int)$_POST['department_id'];
        $reason = sanitize($_POST['reason'] ?? '');
        $expected_return = !empty($_POST['expected_return_date']) ? $_POST['expected_return_date'] : null;
        
        if (!$file_id) {
            $error = 'Please select a file.';
        } elseif (!$department_id) {
            $error = 'Please select a department.';
        } else {
            try {
                // Check if file is available
                $check = $pdo->prepare("SELECT status FROM patient_files WHERE id = ?");
                $check->execute([$file_id]);
                $file = $check->fetch();
                
                if (!$file || $file['status'] != 'Available') {
                    $error = 'File is not available for request.';
                } else {
                    $pdo->beginTransaction();
                    
                    // Create request
                    $stmt = $pdo->prepare("
                        INSERT INTO file_requests (
                            file_id, requester_user_id, request_date,
                            department_id, reason, expected_return_date, status
                        ) VALUES (?, ?, NOW(), ?, ?, ?, 'Pending')
                    ");
                    $stmt->execute([$file_id, $_SESSION['user_id'], $department_id, $reason, $expected_return]);
                    $request_id = $pdo->lastInsertId();
                    
                    // Update file status
                    $pdo->prepare("UPDATE patient_files SET status = 'Requested' WHERE id = ?")
                        ->execute([$file_id]);
                    
                    $pdo->commit();
                    
                    logAudit($_SESSION['user_id'], 'File Request', 
                        "Requested file #$file_id for department #$department_id");
                    
                    // Notify Records Officers
                    $stmt2 = $pdo->prepare("
                        SELECT id FROM users WHERE role_id = (SELECT id FROM roles WHERE role_name = 'Records Officer')
                    ");
                    $stmt2->execute();
                    $officers = $stmt2->fetchAll();
                    foreach ($officers as $officer) {
                        createNotification(
                            $officer['id'],
                            "New file request from " . getUserName($_SESSION['user_id']),
                            "file_tracking/request_view.php?id=$request_id",
                            'info'
                        );
                    }
                    
                    $_SESSION['success'] = "File request submitted successfully!";
                    redirect('requests.php');
                    
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to submit request: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-clipboard-plus me-2"></i> Request File</h1>
                <p class="text-muted">Submit a request for a patient file</p>
            </div>
            <a href="requests.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Requests
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <!-- Search for file -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="bi bi-search me-2"></i> Step 1: Search for File</h5>
            </div>
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-10">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by file number, patient name, or hospital number..." 
                               value="<?= sanitize($search_term) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1"></i> Search
                        </button>
                    </div>
                </form>
                
                <?php if (!empty($search_results)): ?>
                    <div class="table-responsive mt-3">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>File #</th>
                                    <th>Patient</th>
                                    <th>Hospital #</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($search_results as $result): ?>
                                    <tr>
                                        <td><strong><?= sanitize($result['file_number']) ?></strong></td>
                                        <td><?= sanitize($result['first_name'] . ' ' . $result['last_name']) ?></td>
                                        <td><?= sanitize($result['hospital_number']) ?></td>
                                        <td>
                                            <span class="badge bg-success">Available</span>
                                        </td>
                                        <td>
                                            <a href="?file_id=<?= $result['id'] ?>&search=<?= urlencode($search_term) ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="bi bi-check me-1"></i> Select
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif (!empty($search_term) && empty($search_results)): ?>
                    <div class="alert alert-info mt-3">
                        <i class="bi bi-info-circle me-2"></i>
                        <?php if (strpos($error ?? '', 'Found') !== false): ?>
                            <?= $error ?>
                        <?php else: ?>
                            No available files found for "<strong><?= sanitize($search_term) ?></strong>". 
                            Try a different search term or check the file status.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($search_term)): ?>
                    <div class="text-muted text-center mt-3">
                        <small>Enter a search term above to find available files.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Request Form -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-clipboard me-2"></i> Step 2: Submit Request</h5>
            </div>
            <div class="card-body">
                <?php if ($selected_file): ?>
                    <form method="post" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="file_id" value="<?= $selected_file['id'] ?>">
                        
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-2"></i>
                            <strong>Selected File:</strong> <?= sanitize($selected_file['file_number']) ?>
                            <br>
                            <strong>Patient:</strong> <?= sanitize($selected_file['first_name'] . ' ' . $selected_file['last_name']) ?>
                            (<?= sanitize($selected_file['hospital_number']) ?>)
                            <br>
                            <strong>Status:</strong> <?= getStatusBadge($selected_file['status']) ?>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label required">Requesting Department</label>
                                    <select name="department_id" class="form-select" required>
                                        <option value="">Select department...</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?= $dept['id'] ?>"><?= sanitize($dept['dept_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Expected Return Date</label>
                                    <input type="date" name="expected_return_date" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')) ?>">
                                    <div class="form-text">When do you expect to return the file? (Default: 7 days)</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Reason for Request</label>
                            <textarea name="reason" class="form-control" rows="3" 
                                      placeholder="Please provide a reason for requesting this file..."></textarea>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-1"></i> Submit Request
                            </button>
                            <a href="requests.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-search fs-1 d-block text-muted"></i>
                        <p class="text-muted mt-2">Search for a file above to request it</p>
                        <p class="text-muted small">Only available files can be requested</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.required::after {
    content: " *";
    color: #dc3545;
    font-weight: bold;
}
</style>

<?php include '../includes/footer.php'; ?>