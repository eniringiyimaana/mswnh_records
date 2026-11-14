<?php
// reports/export_csv.php
// Export reports to CSV
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

// Get parameters
$type = isset($_GET['type']) ? $_GET['type'] : 'daily';
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$week_start = isset($_GET['week_start']) ? $_GET['week_start'] : date('Y-m-d', strtotime('last monday'));
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$quarter = isset($_GET['quarter']) ? (int)$_GET['quarter'] : ceil(date('n') / 3);

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="report_' . $type . '_' . date('Ymd') . '.csv"');

// Add BOM for UTF-8
echo "\xEF\xBB\xBF";

// Get data
switch ($type) {
    case 'daily':
        $title = 'Daily Report - ' . formatDate($date);
        $data = getDailyDataCSV($date);
        break;
    case 'weekly':
        $week_end = date('Y-m-d', strtotime($week_start . ' +6 days'));
        $title = 'Weekly Report - ' . formatDate($week_start) . ' to ' . formatDate($week_end);
        $data = getWeeklyDataCSV($week_start);
        break;
    case 'monthly':
        $month_name = date('F Y', strtotime($month . '-01'));
        $title = 'Monthly Report - ' . $month_name;
        $data = getMonthlyDataCSV($month);
        break;
    case 'quarterly':
        $quarter_names = ['Q1 (Jan-Mar)', 'Q2 (Apr-Jun)', 'Q3 (Jul-Sep)', 'Q4 (Oct-Dec)'];
        $title = 'Quarterly Report - ' . $quarter_names[$quarter - 1] . ' ' . $year;
        $data = getQuarterlyDataCSV($year, $quarter);
        break;
    case 'annual':
        $title = 'Annual Report - ' . $year;
        $data = getAnnualDataCSV($year);
        break;
    default:
        die('Invalid report type');
}

// Output CSV
$output = fopen('php://output', 'w');

// Add title row
fputcsv($output, [$title]);
fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
fputcsv($output, []); // Empty row

// Headers
if (!empty($data)) {
    fputcsv($output, array_keys($data[0]));
    
    // Data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
}

fclose($output);
exit;

// Data fetching functions (same as export_excel.php but with different return format)
function getDailyDataCSV($date) {
    global $pdo;
    $data = [];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) = ?");
    $stmt->execute([$date]);
    $data[] = ['Metric' => 'New Patients', 'Count' => $stmt->fetchColumn()];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) = ?");
    $stmt->execute([$date]);
    $data[] = ['Metric' => 'New Files', 'Count' => $stmt->fetchColumn()];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) = ?");
    $stmt->execute([$date]);
    $data[] = ['Metric' => 'File Requests', 'Count' => $stmt->fetchColumn()];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) = ?");
    $stmt->execute([$date]);
    $data[] = ['Metric' => 'File Movements', 'Count' => $stmt->fetchColumn()];
    
    return $data;
}

function getWeeklyDataCSV($week_start) {
    global $pdo;
    $week_end = date('Y-m-d', strtotime($week_start . ' +6 days'));
    $data = [];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
    $stmt->execute([$week_start, $week_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'New Patients', 'Count' => $count, 'Daily Average' => round($count / 7, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$week_start, $week_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'New Files', 'Count' => $count, 'Daily Average' => round($count / 7, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
    $stmt->execute([$week_start, $week_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'File Requests', 'Count' => $count, 'Daily Average' => round($count / 7, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
    $stmt->execute([$week_start, $week_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'File Movements', 'Count' => $count, 'Daily Average' => round($count / 7, 1)];
    
    return $data;
}

function getMonthlyDataCSV($month) {
    global $pdo;
    $month_start = $month . '-01';
    $month_end = date('Y-m-t', strtotime($month_start));
    $days = date('t', strtotime($month_start));
    $data = [];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
    $stmt->execute([$month_start, $month_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'New Patients', 'Count' => $count, 'Daily Average' => round($count / $days, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$month_start, $month_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'New Files', 'Count' => $count, 'Daily Average' => round($count / $days, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
    $stmt->execute([$month_start, $month_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'File Requests', 'Count' => $count, 'Daily Average' => round($count / $days, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
    $stmt->execute([$month_start, $month_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'File Movements', 'Count' => $count, 'Daily Average' => round($count / $days, 1)];
    
    return $data;
}

function getQuarterlyDataCSV($year, $quarter) {
    global $pdo;
    $q_start = $year . ['-01-01', '-04-01', '-07-01', '-10-01'][$quarter - 1];
    $q_end = $year . ['-03-31', '-06-30', '-09-30', '-12-31'][$quarter - 1];
    $data = [];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
    $stmt->execute([$q_start, $q_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'New Patients', 'Count' => $count, 'Monthly Average' => round($count / 3, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$q_start, $q_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'New Files', 'Count' => $count, 'Monthly Average' => round($count / 3, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
    $stmt->execute([$q_start, $q_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'File Requests', 'Count' => $count, 'Monthly Average' => round($count / 3, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
    $stmt->execute([$q_start, $q_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'File Movements', 'Count' => $count, 'Monthly Average' => round($count / 3, 1)];
    
    return $data;
}

function getAnnualDataCSV($year) {
    global $pdo;
    $year_start = $year . '-01-01';
    $year_end = $year . '-12-31';
    $data = [];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
    $stmt->execute([$year_start, $year_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'New Patients', 'Count' => $count, 'Monthly Average' => round($count / 12, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$year_start, $year_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'New Files', 'Count' => $count, 'Monthly Average' => round($count / 12, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
    $stmt->execute([$year_start, $year_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'File Requests', 'Count' => $count, 'Monthly Average' => round($count / 12, 1)];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
    $stmt->execute([$year_start, $year_end]);
    $count = $stmt->fetchColumn();
    $data[] = ['Metric' => 'File Movements', 'Count' => $count, 'Monthly Average' => round($count / 12, 1)];
    
    return $data;
}
?>