<?php
// patients/search.php
// Advanced patient search with multiple criteria
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Receptionist', 'Doctor', 'Nurse']);

$page_title = 'Search Patients';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

$search_term = $_GET['q'] ?? '';
$search_by = $_GET['by'] ?? 'name';
$results = [];

if (!empty($search_term)) {
    $search = '%' . $search_term . '%';
    
    switch ($search_by) {
        case 'name':
            $stmt = $pdo->prepare("
                SELECT p.*, pf.file_number, pf.status as file_status
                FROM patients p
                LEFT JOIN patient_files pf ON p.id = pf.patient_id
                WHERE p.first_name LIKE ? OR p.last_name LIKE ?
                ORDER BY p.last_name, p.first_name
                LIMIT 50
            ");
            $stmt->execute([$search, $search]);
            break;
            
        case 'hospital':
            $stmt = $pdo->prepare("
                SELECT p.*, pf.file_number, pf.status as file_status
                FROM patients p
                LEFT JOIN patient_files pf ON p.id = pf.patient_id
                WHERE p.hospital_number LIKE ?
                ORDER BY p.hospital_number
                LIMIT 50
            ");
            $stmt->execute([$search]);
            break;
            
        case 'phone':
            $stmt = $pdo->prepare("
                SELECT p.*, pf.file_number, pf.status as file_status
                FROM patients p
                LEFT JOIN patient_files pf ON p.id = pf.patient_id
                WHERE p.phone LIKE ?
                ORDER BY p.last_name
                LIMIT 50
            ");
            $stmt->execute([$search]);
            break;
            
        case 'national_id':
            $stmt = $pdo->prepare("
                SELECT p.*, pf.file_number, pf.status as file_status
                FROM patients p
                LEFT JOIN patient_files pf ON p.id = pf.patient_id
                WHERE p.national_id LIKE ?
                ORDER BY p.last_name
                LIMIT 50
            ");
            $stmt->execute([$search]);
            break;
            
        case 'file':
            $stmt = $pdo->prepare("
                SELECT p.*, pf.file_number, pf.status as file_status
                FROM patients p
                JOIN patient_files pf ON p.id = pf.patient_id
                WHERE pf.file_number LIKE ?
                ORDER BY pf.file_number
                LIMIT 50
            ");
            $stmt->execute([$search]);
            break;
            
        case 'barcode':
            $stmt = $pdo->prepare("
                SELECT p.*, pf.file_number, pf.status as file_status
                FROM patients p
                JOIN patient_files pf ON p.id = pf.patient_id
                WHERE pf.barcode LIKE ?
                ORDER BY pf.file_number
                LIMIT 50
            ");
            $stmt->execute([$search]);
            break;
            
        default:
            $stmt = null;
    }
    
    if ($stmt) {
        $results = $stmt->fetchAll();
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-search"></i> Search Patients</h1>
            <p class="text-muted">Find patients using multiple search criteria</p>
        </div>

        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-search"></i> Search Criteria</h5>
            </div>
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-8">
                        <input type="text" name="q" class="form-control form-control-lg" 
                               placeholder="Enter search term..." 
                               value="<?= sanitize($search_term) ?>" autofocus>
                    </div>
                    <div class="col-md-3">
                        <select name="by" class="form-select">
                            <option value="name" <?= $search_by == 'name' ? 'selected' : '' ?>>Name</option>
                            <option value="hospital" <?= $search_by == 'hospital' ? 'selected' : '' ?>>Hospital #</option>
                            <option value="phone" <?= $search_by == 'phone' ? 'selected' : '' ?>>Phone</option>
                            <option value="national_id" <?= $search_by == 'national_id' ? 'selected' : '' ?>>National ID</option>
                            <option value="file" <?= $search_by == 'file' ? 'selected' : '' ?>>File #</option>
                            <option value="barcode" <?= $search_by == 'barcode' ? 'selected' : '' ?>>Barcode</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!empty($search_term)): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h5>
                        Search Results for "<?= sanitize($search_term) ?>"
                        <span class="badge bg-secondary"><?= count($results) ?> found</span>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($results)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-search fs-1 d-block text-muted"></i>
                            <p class="text-muted">No results found for "<?= sanitize($search_term) ?>"</p>
                            <p><small>Try adjusting your search criteria or use a different search method.</small></p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Hospital #</th>
                                        <th>Name</th>
                                        <th>Gender</th>
                                        <th>Age</th>
                                        <th>Phone</th>
                                        <th>File #</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $patient): ?>
                                        <tr>
                                            <td><strong><?= sanitize($patient['hospital_number']) ?></strong></td>
                                            <td><?= sanitize($patient['first_name'] . ' ' . $patient['last_name']) ?></td>
                                            <td><?= $patient['gender'] ?></td>
                                            <td><?= formatAge($patient['date_of_birth']) ?></td>
                                            <td><?= sanitize($patient['phone'] ?? 'N/A') ?></td>
                                            <td>
                                                <?php if ($patient['file_number']): ?>
                                                    <a href="../records/view_file.php?id=<?= $patient['id'] ?>">
                                                        <?= sanitize($patient['file_number']) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">No File</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($patient['file_status']): ?>
                                                    <?= getStatusBadge($patient['file_status']) ?>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No File</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="view.php?id=<?= $patient['id'] ?>" class="btn btn-info">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="edit.php?id=<?= $patient['id'] ?>" class="btn btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="print_card.php?id=<?= $patient['id'] ?>" 
                                                       class="btn btn-secondary" target="_blank">
                                                        <i class="bi bi-printer"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Quick Search Tips -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="bi bi-lightbulb"></i> Search Tips</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-person text-primary fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>By Name</h6>
                                <p class="text-muted">Search by first or last name. Partial matches work.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-hash text-success fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>By Hospital #</h6>
                                <p class="text-muted">Search by the unique hospital identifier.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-telephone text-warning fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>By Phone</h6>
                                <p class="text-muted">Search by phone number (partial matches work).</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="bi bi-folder text-info fs-3"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6>By File #</h6>
                                <p class="text-muted">Search by the file number assigned to the patient.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>