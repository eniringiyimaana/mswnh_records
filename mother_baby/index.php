<?php
// mother_baby/index.php - Complete Version
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Doctor']);

$page_title = 'Mother-Baby Linkage';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';

// Get statistics
$total_mothers = $GLOBALS['pdo']->query("SELECT COUNT(*) FROM mothers")->fetchColumn();
$total_babies = $GLOBALS['pdo']->query("SELECT COUNT(*) FROM babies")->fetchColumn();
$unlinked = $GLOBALS['pdo']->query("SELECT COUNT(*) FROM babies WHERE mother_id IS NULL")->fetchColumn();
$linked = $total_babies - $unlinked;

// Get recent mothers with full details
$recent = $GLOBALS['pdo']->query("
    SELECT m.*, 
           p.first_name, 
           p.last_name, 
           p.hospital_number,
           p.phone,
           (SELECT COUNT(*) FROM babies WHERE mother_id = m.id) as baby_count
    FROM mothers m 
    JOIN patients p ON m.patient_id = p.id 
    ORDER BY m.created_at DESC 
    LIMIT 10
")->fetchAll();

// Get recent babies
$recent_babies = $GLOBALS['pdo']->query("
    SELECT b.*, 
           p.first_name as mother_first_name, 
           p.last_name as mother_last_name,
           p.hospital_number as mother_hospital_number,
           CASE WHEN b.mother_id IS NULL THEN 'Unlinked' ELSE 'Linked' END as linkage_status
    FROM babies b
    LEFT JOIN mothers m ON b.mother_id = m.id
    LEFT JOIN patients p ON m.patient_id = p.id
    ORDER BY b.created_at DESC 
    LIMIT 10
")->fetchAll();

// Get mothers with most babies
$top_mothers = $GLOBALS['pdo']->query("
    SELECT m.id, 
           p.first_name, 
           p.last_name, 
           p.hospital_number,
           COUNT(b.id) as baby_count
    FROM mothers m
    JOIN patients p ON m.patient_id = p.id
    LEFT JOIN babies b ON m.id = b.mother_id
    GROUP BY m.id
    ORDER BY baby_count DESC
    LIMIT 5
")->fetchAll();

// Get delivery statistics
$delivery_stats = $GLOBALS['pdo']->query("
    SELECT 
        delivery_type,
        COUNT(*) as count,
        ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM mothers WHERE delivery_type IS NOT NULL), 1) as percentage
    FROM mothers
    WHERE delivery_type IS NOT NULL
    GROUP BY delivery_type
    ORDER BY count DESC
")->fetchAll();
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1><i class="bi bi-heart me-2"></i> Mother-Baby Linkage</h1>
        <p class="text-muted">Manage mother-baby relationships and delivery records</p>
    </div>
    <div>
        <a href="register_mother.php" class="btn btn-success">
            <i class="bi bi-person-female me-1"></i> Register Mother
        </a>
        <a href="link.php" class="btn btn-primary">
            <i class="bi bi-link-45deg me-1"></i> Link Baby
        </a>
        <a href="add_baby.php" class="btn btn-info">
            <i class="bi bi-plus-circle me-1"></i> Add Baby
        </a>
    </div>
</div>

        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card bg-primary-gradient text-white">
                    <div class="card-body">
                        <h6>Total Mothers</h6>
                        <h2><?= number_format($total_mothers) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success-gradient text-white">
                    <div class="card-body">
                        <h6>Total Babies</h6>
                        <h2><?= number_format($total_babies) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info-gradient text-white">
                    <div class="card-body">
                        <h6>Linked Babies</h6>
                        <h2><?= number_format($linked) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning-gradient text-white">
                    <div class="card-body">
                        <h6>Unlinked Babies</h6>
                        <h2><?= number_format($unlinked) ?></h2>
                        <?php if ($unlinked > 0): ?>
                            <small><a href="link.php" class="text-white text-decoration-underline">Link now</a></small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delivery Statistics -->
        <?php if (!empty($delivery_stats)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="bi bi-bar-chart me-2"></i> Delivery Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($delivery_stats as $stat): ?>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h6><?= sanitize($stat['delivery_type']) ?></h6>
                                <h3><?= number_format($stat['count']) ?></h3>
                                <small class="text-muted"><?= $stat['percentage'] ?>%</small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Top Mothers -->
        <?php if (!empty($top_mothers)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="bi bi-trophy me-2"></i> Mothers with Most Babies</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Mother</th>
                                <th>Hospital #</th>
                                <th>Baby Count</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_mothers as $mother): ?>
                                <tr>
                                    <td><?= sanitize($mother['first_name'] . ' ' . $mother['last_name']) ?></td>
                                    <td><?= sanitize($mother['hospital_number']) ?></td>
                                    <td>
                                        <span class="badge bg-primary"><?= $mother['baby_count'] ?></span>
                                    </td>
                                    <td>
                                        <a href="view_mother.php?id=<?= $mother['id'] ?>" class="btn btn-sm btn-info">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent Mothers -->
        <div class="card mb-4">
            <div class="card-header">
                <h5><i class="bi bi-person-female me-2"></i> Recent Mothers</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Hospital #</th>
                                <th>Phone</th>
                                <th>Babies</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No mothers found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent as $r): ?>
                                    <tr>
                                        <td><?= sanitize($r['first_name'] . ' ' . $r['last_name']) ?></td>
                                        <td><?= sanitize($r['hospital_number']) ?></td>
                                        <td><?= sanitize($r['phone'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="badge bg-info"><?= $r['baby_count'] ?? 0 ?></span>
                                        </td>
                                        <td>
                                            <a href="view_mother.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-info">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="add_baby.php?mother_id=<?= $r['id'] ?>" class="btn btn-sm btn-success">
                                                <i class="bi bi-plus-circle"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Babies -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-person me-2"></i> Recent Babies</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Baby Name</th>
                                <th>Mother</th>
                                <th>DOB</th>
                                <th>Gender</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_babies)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No babies found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_babies as $baby): ?>
                                    <tr>
                                        <td>
                                            <?= sanitize($baby['first_name'] . ' ' . $baby['last_name']) ?>
                                        </td>
                                        <td>
                                            <?php if ($baby['mother_first_name']): ?>
                                                <?= sanitize($baby['mother_first_name'] . ' ' . $baby['mother_last_name']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">Unlinked</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= formatDate($baby['date_of_birth']) ?></td>
                                        <td><?= $baby['gender'] ?></td>
                                        <td>
                                            <?php if ($baby['linkage_status'] == 'Linked'): ?>
                                                <span class="badge bg-success">Linked</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Unlinked</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="view_baby.php?id=<?= $baby['id'] ?>" class="btn btn-sm btn-info">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if ($baby['linkage_status'] == 'Unlinked'): ?>
                                                <a href="link.php?baby_id=<?= $baby['id'] ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-link-45deg"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="bi bi-lightning me-2"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <a href="link.php" class="btn btn-primary">
                        <i class="bi bi-link-45deg me-1"></i> Link Baby to Mother
                    </a>
                    <a href="add_baby.php" class="btn btn-success">
                        <i class="bi bi-plus-circle me-1"></i> Add New Baby
                    </a>
                    <a href="../patients/add.php" class="btn btn-info">
                        <i class="bi bi-person-plus me-1"></i> Register Mother
                    </a>
                    <?php if ($unlinked > 0): ?>
                        <a href="link.php" class="btn btn-warning">
                            <i class="bi bi-exclamation-triangle me-1"></i> Link <?= number_format($unlinked) ?> Unlinked Babies
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.bg-primary-gradient { background: linear-gradient(135deg, #1a5276 0%, #2e86c1 100%); }
.bg-success-gradient { background: linear-gradient(135deg, #1a7a3a 0%, #2ecc71 100%); }
.bg-warning-gradient { background: linear-gradient(135deg, #b7950b 0%, #f39c12 100%); }
.bg-info-gradient { background: linear-gradient(135deg, #0e6655 0%, #1abc9c 100%); }
</style>

<?php include '../includes/footer.php'; ?>