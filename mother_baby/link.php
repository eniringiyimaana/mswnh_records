<?php
// mother_baby/link.php
// Link a baby to a mother - FIXED
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor']);

$page_title = 'Link Baby to Mother';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';

$error = '';
$success = '';

// Get parameters
$baby_id = isset($_GET['baby_id']) ? (int)$_GET['baby_id'] : 0;
$mother_id = isset($_GET['mother_id']) ? (int)$_GET['mother_id'] : 0;

// Search results
$baby_results = [];
$mother_results = [];
$selected_baby = null;
$selected_mother = null;

// Search for babies
if (isset($_GET['search_baby']) && !empty($_GET['search_baby'])) {
    $search = '%' . $_GET['search_baby'] . '%';
    $stmt = $pdo->prepare("
        SELECT b.*, p.first_name, p.last_name, p.hospital_number
        FROM babies b
        LEFT JOIN patients p ON b.patient_file_id = p.id
        WHERE (b.first_name LIKE ? OR b.last_name LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR p.hospital_number LIKE ?)
        AND b.mother_id IS NULL
        LIMIT 20
    ");
    $stmt->execute([$search, $search, $search, $search, $search]);
    $baby_results = $stmt->fetchAll();
}

// Search for mothers
if (isset($_GET['search_mother']) && !empty($_GET['search_mother'])) {
    $search = '%' . $_GET['search_mother'] . '%';
    $stmt = $pdo->prepare("
        SELECT m.*, p.first_name, p.last_name, p.hospital_number
        FROM mothers m
        JOIN patients p ON m.patient_id = p.id
        WHERE p.first_name LIKE ? OR p.last_name LIKE ? OR p.hospital_number LIKE ?
        LIMIT 20
    ");
    $stmt->execute([$search, $search, $search]);
    $mother_results = $stmt->fetchAll();
}

// If baby_id is provided, get baby details
if ($baby_id) {
    $stmt = $pdo->prepare("
        SELECT b.*, p.first_name, p.last_name, p.hospital_number
        FROM babies b
        LEFT JOIN patients p ON b.patient_file_id = p.id
        WHERE b.id = ?
    ");
    $stmt->execute([$baby_id]);
    $selected_baby = $stmt->fetch();
    
    if (!$selected_baby) {
        $error = 'Baby not found.';
    } elseif ($selected_baby['mother_id']) {
        $error = 'This baby is already linked to a mother.';
    }
}

// If mother_id is provided, get mother details
if ($mother_id) {
    $stmt = $pdo->prepare("
        SELECT m.*, p.first_name, p.last_name, p.hospital_number
        FROM mothers m
        JOIN patients p ON m.patient_id = p.id
        WHERE m.id = ?
    ");
    $stmt->execute([$mother_id]);
    $selected_mother = $stmt->fetch();
    
    if (!$selected_mother) {
        $error = 'Mother not found.';
    }
}

// Handle linking
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $baby_id = (int)$_POST['baby_id'];
        $mother_id = (int)$_POST['mother_id'];
        
        if (!$baby_id || !$mother_id) {
            $error = 'Please select both a baby and a mother.';
        } else {
            try {
                // Check if baby exists and is unlinked
                $check = $pdo->prepare("SELECT mother_id FROM babies WHERE id = ?");
                $check->execute([$baby_id]);
                $baby = $check->fetch();
                
                if (!$baby) {
                    $error = 'Baby not found.';
                } elseif ($baby['mother_id']) {
                    $error = 'This baby is already linked to a mother.';
                } else {
                    // Check if mother exists
                    $check = $pdo->prepare("SELECT id FROM mothers WHERE id = ?");
                    $check->execute([$mother_id]);
                    if (!$check->fetch()) {
                        $error = 'Mother not found.';
                    } else {
                        $pdo->beginTransaction();
                        
                        // Update baby with mother
                        $stmt = $pdo->prepare("UPDATE babies SET mother_id = ? WHERE id = ?");
                        $stmt->execute([$mother_id, $baby_id]);
                        
                        $pdo->commit();
                        
                        logAudit($_SESSION['user_id'], 'Link Mother-Baby', 
                            "Linked baby #$baby_id to mother #$mother_id");
                        
                        // Create notification
                        createNotification(
                            $_SESSION['user_id'],
                            "Baby successfully linked to mother.",
                            "mother_baby/view_mother.php?id=$mother_id",
                            'success'
                        );
                        
                        $success = "Baby linked to mother successfully!";
                        
                        // Redirect to view mother
                        header("Location: view_mother.php?id=$mother_id&success=1");
                        exit;
                    }
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to link: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1><i class="bi bi-link-45deg me-2"></i> Link Baby to Mother</h1>
            <p class="text-muted">Associate a baby with their mother</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i> <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($selected_baby && $selected_mother): ?>
            <!-- Quick Link Form -->
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5><i class="bi bi-link-45deg me-2"></i> Confirm Link</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="bi bi-baby me-2"></i> Baby</h6>
                            <div class="alert alert-info">
                                <strong><?= sanitize($selected_baby['first_name'] . ' ' . $selected_baby['last_name']) ?></strong>
                                <br>
                                DOB: <?= formatDate($selected_baby['date_of_birth']) ?>
                                <br>
                                Gender: <?= $selected_baby['gender'] ?>
                                <?php if ($selected_baby['hospital_number']): ?>
                                    <br>Hospital #: <?= sanitize($selected_baby['hospital_number']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="bi bi-person-female me-2"></i> Mother</h6>
                            <div class="alert alert-success">
                                <strong><?= sanitize($selected_mother['first_name'] . ' ' . $selected_mother['last_name']) ?></strong>
                                <br>
                                Hospital #: <?= sanitize($selected_mother['hospital_number']) ?>
                                <br>
                                EDD: <?= formatDate($selected_mother['expected_delivery_date']) ?>
                            </div>
                        </div>
                    </div>
                    
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                        <input type="hidden" name="baby_id" value="<?= $baby_id ?>">
                        <input type="hidden" name="mother_id" value="<?= $mother_id ?>">
                        
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-link-45deg me-1"></i> Confirm Link
                        </button>
                        <a href="link.php" class="btn btn-secondary btn-lg">Cancel</a>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Step 1: Find Baby -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="bi bi-search me-2"></i> Step 1: Find Baby (Unlinked)</h5>
                </div>
                <div class="card-body">
                    <form method="get" class="d-flex mb-3">
                        <input type="hidden" name="search_mother" value="<?= $_GET['search_mother'] ?? '' ?>">
                        <input type="text" name="search_baby" class="form-control me-2" 
                               placeholder="Search by baby name or hospital number..." 
                               value="<?= $_GET['search_baby'] ?? '' ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search me-1"></i> Search Baby
                        </button>
                    </form>
                    
                    <?php if (!empty($baby_results)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Baby Name</th>
                                        <th>DOB</th>
                                        <th>Gender</th>
                                        <th>Hospital #</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($baby_results as $baby): ?>
                                        <tr>
                                            <td><?= sanitize($baby['first_name'] . ' ' . $baby['last_name']) ?></td>
                                            <td><?= formatDate($baby['date_of_birth']) ?></td>
                                            <td><?= $baby['gender'] ?></td>
                                            <td><?= sanitize($baby['hospital_number'] ?? 'N/A') ?></td>
                                            <td>
                                                <a href="?baby_id=<?= $baby['id'] ?>&search_mother=<?= urlencode($_GET['search_mother'] ?? '') ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="bi bi-check me-1"></i> Select
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif (isset($_GET['search_baby']) && !empty($_GET['search_baby'])): ?>
                        <p class="text-muted text-center">No unlinked babies found.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Step 2: Find Mother -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="bi bi-search me-2"></i> Step 2: Find Mother</h5>
                </div>
                <div class="card-body">
                    <form method="get" class="d-flex mb-3">
                        <input type="hidden" name="search_baby" value="<?= $_GET['search_baby'] ?? '' ?>">
                        <input type="hidden" name="baby_id" value="<?= $baby_id ?? '' ?>">
                        <input type="text" name="search_mother" class="form-control me-2" 
                               placeholder="Search by mother name or hospital number..." 
                               value="<?= $_GET['search_mother'] ?? '' ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search me-1"></i> Search Mother
                        </button>
                    </form>
                    
                    <?php if (!empty($mother_results)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Mother Name</th>
                                        <th>Hospital #</th>
                                        <th>EDD</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mother_results as $mother): ?>
                                        <tr>
                                            <td><?= sanitize($mother['first_name'] . ' ' . $mother['last_name']) ?></td>
                                            <td><?= sanitize($mother['hospital_number']) ?></td>
                                            <td><?= formatDate($mother['expected_delivery_date']) ?></td>
                                            <td>
                                                <a href="?baby_id=<?= $baby_id ?? '' ?>&mother_id=<?= $mother['id'] ?>&search_baby=<?= urlencode($_GET['search_baby'] ?? '') ?>&search_mother=<?= urlencode($_GET['search_mother'] ?? '') ?>" 
                                                   class="btn btn-sm btn-success">
                                                    <i class="bi bi-check me-1"></i> Select
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif (isset($_GET['search_mother']) && !empty($_GET['search_mother'])): ?>
                        <p class="text-muted text-center">No mothers found.</p>
                    <?php endif; ?>
                    
                    <!-- FIXED: Check if $selected_baby is set before using it -->
                    <?php if ($baby_id && !isset($_GET['mother_id']) && $selected_baby): ?>
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle me-2"></i>
                            Selected baby: <strong><?= sanitize($selected_baby['first_name'] . ' ' . $selected_baby['last_name']) ?></strong>
                            <a href="?reset=1" class="btn btn-sm btn-secondary ms-2">Clear Selection</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>