<?php
// audit/export.php
// Export audit logs to CSV, Excel, or PDF
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Auditor']);

// Get filter parameters
$action_filter = isset($_GET['action']) ? $_GET['action'] : '';
$user_filter = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$format = isset($_GET['format']) ? $_GET['format'] : 'csv';

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($action_filter)) {
    $where .= " AND al.action = ?";
    $params[] = $action_filter;
}

if (!empty($user_filter)) {
    $where .= " AND al.user_id = ?";
    $params[] = $user_filter;
}

if (!empty($date_from)) {
    $where .= " AND DATE(al.timestamp) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where .= " AND DATE(al.timestamp) <= ?";
    $params[] = $date_to;
}

// Get data
$stmt = $pdo->prepare("
    SELECT al.id, al.action, al.description, al.ip_address, al.timestamp,
           u.full_name as user_name, u.username, u.email
    FROM audit_logs al
    JOIN users u ON al.user_id = u.id
    $where
    ORDER BY al.timestamp DESC
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

if (empty($logs)) {
    $_SESSION['error'] = 'No logs found to export.';
    redirect('index.php');
}

// Prepare data for export
$export_data = [];
foreach ($logs as $log) {
    $export_data[] = [
        'ID' => $log['id'],
        'User' => $log['user_name'] . ' (' . $log['username'] . ')',
        'Action' => $log['action'],
        'Description' => $log['description'] ?? '',
        'IP Address' => $log['ip_address'] ?? '',
        'Timestamp' => $log['timestamp']
    ];
}

// ============================================
// EXPORT FUNCTIONS (No duplicates - using functions.php)
// ============================================

// Export based on format
if ($format == 'csv') {
    // Use the function from functions.php
    exportCSV($export_data, 'audit_logs_' . date('Ymd_His'));
} elseif ($format == 'excel') {
    exportExcel($export_data, 'audit_logs_' . date('Ymd_His'));
} elseif ($format == 'pdf') {
    exportPDF($export_data, 'audit_logs_' . date('Ymd_His'));
} else {
    redirect('index.php');
}

// ============================================
// EXCEL EXPORT (Not in functions.php)
// ============================================
function exportExcel($data, $filename) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head><meta charset="UTF-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Audit Logs</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head>';
    echo '<body>';
    echo '<table border="1">';
    
    // Headers
    echo '<tr>';
    foreach (array_keys($data[0]) as $header) {
        echo '<th>' . $header . '</th>';
    }
    echo '</tr>';
    
    // Data
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . $cell . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</body></html>';
    exit;
}

// ============================================
// PDF EXPORT (Not in functions.php)
// ============================================
function exportPDF($data, $filename) {
    // Check if FPDF is available
    $fpdf_path = '../libs/fpdf/fpdf.php';
    if (!file_exists($fpdf_path)) {
        // Create a simple HTML fallback
        header('Content-Type: text/html');
        echo "<h1>Audit Log Report</h1>";
        echo "<p>Generated: " . date('Y-m-d H:i:s') . "</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr>";
        foreach (array_keys($data[0]) as $header) {
            echo "<th>" . $header . "</th>";
        }
        echo "</tr>";
        foreach ($data as $row) {
            echo "<tr>";
            foreach ($row as $cell) {
                echo "<td>" . $cell . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
        exit;
    }
    
    require_once $fpdf_path;
    
    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 14);
    
    // Title
    $pdf->Cell(0, 10, 'Audit Log Report', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 5, 'Generated: ' . date('Y-m-d H:i:s'), 0, 1, 'C');
    $pdf->Ln(5);
    
    // Headers
    $headers = array_keys($data[0]);
    $col_widths = array_fill(0, count($headers), 40);
    $col_widths[0] = 20; // ID
    $col_widths[1] = 45; // User
    $col_widths[2] = 35; // Action
    $col_widths[3] = 60; // Description
    $col_widths[4] = 30; // IP
    $col_widths[5] = 40; // Timestamp
    
    $pdf->SetFont('Arial', 'B', 8);
    foreach ($headers as $i => $header) {
        $pdf->Cell($col_widths[$i], 7, $header, 1);
    }
    $pdf->Ln();
    
    // Data
    $pdf->SetFont('Arial', '', 7);
    foreach ($data as $row) {
        $i = 0;
        foreach ($row as $cell) {
            $cell = is_string($cell) ? $cell : (string)$cell;
            $pdf->Cell($col_widths[$i], 6, substr($cell, 0, 30), 1);
            $i++;
        }
        $pdf->Ln();
    }
    
    $pdf->Output('D', $filename . '.pdf');
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Export Audit Logs</title>
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/icons/bootstrap-icons.css">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-download me-2"></i> Export Audit Logs</h5>
            </div>
            <div class="card-body">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <form method="get" class="row g-3">
                    <div class="col-md-3">
                        <label>Action</label>
                        <select name="action" class="form-select">
                            <option value="">All Actions</option>
                            <?php
                            $actions = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
                            foreach ($actions as $action):
                            ?>
                                <option value="<?= sanitize($action) ?>" <?= $action_filter == $action ? 'selected' : '' ?>>
                                    <?= sanitize($action) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>User</label>
                        <select name="user" class="form-select">
                            <option value="0">All Users</option>
                            <?php
                            $users = $pdo->query("SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name")->fetchAll();
                            foreach ($users as $user):
                            ?>
                                <option value="<?= $user['id'] ?>" <?= $user_filter == $user['id'] ? 'selected' : '' ?>>
                                    <?= sanitize($user['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Date From</label>
                        <input type="date" name="date_from" class="form-control" value="<?= sanitize($date_from) ?>">
                    </div>
                    <div class="col-md-2">
                        <label>Date To</label>
                        <input type="date" name="date_to" class="form-control" value="<?= sanitize($date_to) ?>">
                    </div>
                    <div class="col-md-2">
                        <label>Format</label>
                        <select name="format" class="form-select">
                            <option value="csv" <?= $format == 'csv' ? 'selected' : '' ?>>CSV</option>
                            <option value="excel" <?= $format == 'excel' ? 'selected' : '' ?>>Excel</option>
                            <option value="pdf" <?= $format == 'pdf' ? 'selected' : '' ?>>PDF</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-download me-1"></i> Export
                        </button>
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
                
                <div class="mt-4">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Note:</strong> Exporting large datasets may take some time.
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>