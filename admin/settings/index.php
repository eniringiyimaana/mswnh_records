<?php
// admin/settings/index.php - Modern UI
require_once '../../includes/auth_check.php';
checkPermission(['System Administrator']);

$page_title = 'System Settings';
include '../../includes/header.php';
include '../../includes/topbar.php';
include '../../includes/sidebar.php';

$error = '';
$success = '';

// Get all settings
$settings = $pdo->query("SELECT * FROM settings ORDER BY setting_group, setting_key")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        try {
            $pdo->beginTransaction();
            
            foreach ($_POST as $key => $value) {
                if (strpos($key, 'setting_') === 0) {
                    $setting_key = substr($key, 8);
                    $setting_value = sanitize($value);
                    
                    // Handle checkbox values
                    if ($value === 'on') {
                        $setting_value = '1';
                    } elseif ($value === 'off') {
                        $setting_value = '0';
                    }
                    
                    $stmt = $pdo->prepare("
                        UPDATE settings 
                        SET setting_value = ?, updated_at = NOW()
                        WHERE setting_key = ?
                    ");
                    $stmt->execute([$setting_value, $setting_key]);
                }
            }
            
            $pdo->commit();
            
            logAudit($_SESSION['user_id'], 'Update Settings', 'System settings updated');
            $success = 'Settings updated successfully!';
            
            // Refresh settings
            $settings = $pdo->query("SELECT * FROM settings ORDER BY setting_group, setting_key")->fetchAll();
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Group settings by category
$grouped_settings = [];
foreach ($settings as $setting) {
    $group = $setting['setting_group'] ?? 'general';
    if (!isset($grouped_settings[$group])) {
        $grouped_settings[$group] = [];
    }
    $grouped_settings[$group][] = $setting;
}
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-gear me-2"></i> System Settings</h1>
                <p class="text-muted">Configure system-wide settings and preferences</p>
            </div>
            <a href="?action=restore_defaults&csrf_token=<?= generateCsrfToken() ?>" 
               class="btn btn-warning" 
               onclick="return confirm('Restore all settings to default values? This cannot be undone.')">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Restore Defaults
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <strong>Error!</strong> <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>
                <strong>Success!</strong> <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
            
            <?php foreach ($grouped_settings as $group => $settings_group): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-<?= 
                                $group == 'general' ? 'house' :
                                ($group == 'files' ? 'folder' :
                                ($group == 'archiving' ? 'archive' :
                                ($group == 'backup' ? 'database' :
                                ($group == 'security' ? 'shield-lock' :
                                ($group == 'notifications' ? 'bell' : 'gear'))))) 
                            ?> me-2"></i>
                            <?= ucfirst(str_replace('_', ' ', $group)) ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($settings_group as $setting): ?>
                                <?php if (!$setting['is_editable']) continue; ?>
                                
                                <?php 
                                $field_type = 'text';
                                $field_options = [];
                                
                                // Determine field type
                                if (strpos($setting['setting_key'], 'enabled') !== false || 
                                    strpos($setting['setting_key'], 'notification') !== false) {
                                    $field_type = 'checkbox';
                                } elseif (strpos($setting['setting_key'], 'frequency') !== false) {
                                    $field_type = 'select';
                                    $field_options = [
                                        'daily' => 'Daily',
                                        'weekly' => 'Weekly',
                                        'monthly' => 'Monthly'
                                    ];
                                } elseif (strpos($setting['setting_key'], 'format') !== false) {
                                    $field_type = 'select';
                                    $field_options = [
                                        'Y-m-d' => 'YYYY-MM-DD',
                                        'd-m-Y' => 'DD-MM-YYYY',
                                        'm-d-Y' => 'MM-DD-YYYY',
                                        'Y/m/d' => 'YYYY/MM/DD',
                                        'd/m/Y' => 'DD/MM/YYYY'
                                    ];
                                } elseif (strpos($setting['setting_key'], 'timezone') !== false) {
                                    $field_type = 'select';
                                    $field_options = [
                                        'Africa/Kampala' => 'Africa/Kampala (UTC+3)',
                                        'Africa/Nairobi' => 'Africa/Nairobi (UTC+3)',
                                        'Africa/Dar_es_Salaam' => 'Africa/Dar es Salaam (UTC+3)',
                                        'UTC' => 'UTC',
                                        'America/New_York' => 'America/New York (UTC-5)',
                                        'Europe/London' => 'Europe/London (UTC+0)'
                                    ];
                                } elseif (strpos($setting['setting_key'], 'period') !== false || 
                                          strpos($setting['setting_key'], 'attempts') !== false || 
                                          strpos($setting['setting_key'], 'timeout') !== false) {
                                    $field_type = 'number';
                                }
                                ?>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_<?= $setting['setting_key'] ?>" class="form-label">
                                            <?= ucfirst(str_replace('_', ' ', $setting['setting_key'])) ?>
                                            <?php if ($setting['description']): ?>
                                                <i class="bi bi-info-circle text-muted" 
                                                   data-bs-toggle="tooltip" 
                                                   title="<?= sanitize($setting['description']) ?>"></i>
                                            <?php endif; ?>
                                        </label>
                                        
                                        <?php if ($field_type == 'checkbox'): ?>
                                            <div class="form-check form-switch">
                                                <input type="checkbox" 
                                                       class="form-check-input" 
                                                       id="setting_<?= $setting['setting_key'] ?>"
                                                       name="setting_<?= $setting['setting_key'] ?>"
                                                       <?= $setting['setting_value'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="setting_<?= $setting['setting_key'] ?>">
                                                    <?= $setting['setting_value'] ? 'Enabled' : 'Disabled' ?>
                                                </label>
                                            </div>
                                            
                                        <?php elseif ($field_type == 'select'): ?>
                                            <select class="form-select" 
                                                    id="setting_<?= $setting['setting_key'] ?>"
                                                    name="setting_<?= $setting['setting_key'] ?>">
                                                <?php foreach ($field_options as $value => $label): ?>
                                                    <option value="<?= $value ?>" 
                                                            <?= $setting['setting_value'] == $value ? 'selected' : '' ?>>
                                                        <?= $label ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            
                                        <?php elseif ($field_type == 'number'): ?>
                                            <input type="number" 
                                                   class="form-control" 
                                                   id="setting_<?= $setting['setting_key'] ?>"
                                                   name="setting_<?= $setting['setting_key'] ?>"
                                                   value="<?= sanitize($setting['setting_value']) ?>"
                                                   min="1" max="999">
                                                   
                                        <?php else: ?>
                                            <input type="text" 
                                                   class="form-control" 
                                                   id="setting_<?= $setting['setting_key'] ?>"
                                                   name="setting_<?= $setting['setting_key'] ?>"
                                                   value="<?= sanitize($setting['setting_value']) ?>">
                                        <?php endif; ?>
                                        
                                        <?php if ($setting['description']): ?>
                                            <div class="form-text"><?= sanitize($setting['description']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- System Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i> System Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-sm">
                                <tr>
                                    <th>PHP Version</th>
                                    <td><?= phpversion() ?></td>
                                </tr>
                                <tr>
                                    <th>MySQL Version</th>
                                    <td><?= $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) ?></td>
                                </tr>
                                <tr>
                                    <th>Server Software</th>
                                    <td><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm">
                                <tr>
                                    <th>System Time</th>
                                    <td><?= date('Y-m-d H:i:s') ?></td>
                                </tr>
                                <tr>
                                    <th>Time Zone</th>
                                    <td><?= date_default_timezone_get() ?></td>
                                </tr>
                                <tr>
                                    <th>Database Size</th>
                                    <td>
                                        <?php 
                                        $stmt = $pdo->query("
                                            SELECT SUM(data_length + index_length) / 1024 / 1024 AS size_mb
                                            FROM information_schema.tables
                                            WHERE table_schema = DATABASE()
                                        ");
                                        $result = $stmt->fetch();
                                        echo isset($result['size_mb']) ? number_format($result['size_mb'], 2) . ' MB' : 'N/A';
                                        ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Submit Buttons -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-save me-1"></i> Save Settings
                </button>
                <a href="index.php" class="btn btn-secondary btn-lg">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Refresh
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Checkbox toggle text
    document.querySelectorAll('.form-check-input[type="checkbox"]').forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            var label = this.closest('.form-check').querySelector('.form-check-label');
            if (label) {
                label.textContent = this.checked ? 'Enabled' : 'Disabled';
            }
        });
    });
});
</script>

<style>
.card {
    border-radius: 12px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    border: none;
}
.card-header {
    background: transparent;
    border-bottom: 1px solid rgba(0,0,0,0.05);
    padding: 15px 20px;
}
.card-header h5 {
    margin: 0;
    font-weight: 600;
    color: #2c3e50;
}
.table-sm th {
    width: 40%;
    color: #6c757d;
    font-weight: 500;
}
.form-text {
    font-size: 0.8rem;
    color: #6c757d;
}
</style>

<?php include '../../includes/footer.php'; ?>