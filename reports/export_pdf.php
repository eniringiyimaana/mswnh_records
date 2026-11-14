<?php
// reports/export_pdf.php
// Export reports to PDF using FPDF
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Auditor']);

// Check if FPDF exists
$fpdf_path = '../libs/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    die('FPDF library not found. Please download FPDF and place it in libs/fpdf/');
}

require_once $fpdf_path;

// Get parameters
$type = isset($_GET['type']) ? $_GET['type'] : 'daily';
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$week_start = isset($_GET['week_start']) ? $_GET['week_start'] : date('Y-m-d', strtotime('last monday'));
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$quarter = isset($_GET['quarter']) ? (int)$_GET['quarter'] : ceil(date('n') / 3);

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, 'MSWNH Records Management System', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, 'Mulago Specialized Women & Neonatal Hospital', 0, 1, 'C');
        $this->Ln(5);
        $this->Line(10, 30, 200, 30);
        $this->Ln(5);
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . ' - Generated: ' . date('Y-m-d H:i:s'), 0, 0, 'C');
    }
    
    function ReportTitle($title, $subtitle) {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, $title, 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, $subtitle, 0, 1, 'C');
        $this->Ln(5);
    }
}

$pdf = new PDF('L', 'mm', 'A4');
$pdf->AddPage();

switch ($type) {
    case 'daily':
        generateDailyReport($pdf, $date);
        break;
    case 'weekly':
        generateWeeklyReport($pdf, $week_start);
        break;
    case 'monthly':
        generateMonthlyReport($pdf, $month);
        break;
    case 'quarterly':
        generateQuarterlyReport($pdf, $year, $quarter);
        break;
    case 'annual':
        generateAnnualReport($pdf, $year);
        break;
    default:
        die('Invalid report type');
}

$pdf->Output('D', "report_$type_" . date('Ymd') . '.pdf');
exit;

function generateDailyReport($pdf, $date) {
    global $pdo;
    
    $pdf->ReportTitle('Daily Report', formatDate($date));
    
    // Get data
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) = ?");
    $stmt->execute([$date]);
    $new_patients = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) = ?");
    $stmt->execute([$date]);
    $new_files = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) = ?");
    $stmt->execute([$date]);
    $requests = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) = ?");
    $stmt->execute([$date]);
    $movements = $stmt->fetchColumn();
    
    // Stats table
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(0, 8, 'Summary Statistics', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 10);
    
    $pdf->Cell(60, 7, 'Metric', 1);
    $pdf->Cell(60, 7, 'Count', 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Patients', 1);
    $pdf->Cell(60, 7, number_format($new_patients), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Files', 1);
    $pdf->Cell(60, 7, number_format($new_files), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Requests', 1);
    $pdf->Cell(60, 7, number_format($requests), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Movements', 1);
    $pdf->Cell(60, 7, number_format($movements), 1);
    $pdf->Ln();
}

function generateWeeklyReport($pdf, $week_start) {
    global $pdo;
    
    $week_end = date('Y-m-d', strtotime($week_start . ' +6 days'));
    $pdf->ReportTitle('Weekly Report', formatDate($week_start) . ' to ' . formatDate($week_end));
    
    // Get data
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
    $stmt->execute([$week_start, $week_end]);
    $new_patients = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$week_start, $week_end]);
    $new_files = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
    $stmt->execute([$week_start, $week_end]);
    $requests = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
    $stmt->execute([$week_start, $week_end]);
    $movements = $stmt->fetchColumn();
    
    // Stats table
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(0, 8, 'Summary Statistics', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 10);
    
    $pdf->Cell(60, 7, 'Metric', 1);
    $pdf->Cell(60, 7, 'Count', 1);
    $pdf->Cell(60, 7, 'Daily Average', 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Patients', 1);
    $pdf->Cell(60, 7, number_format($new_patients), 1);
    $pdf->Cell(60, 7, number_format(round($new_patients / 7, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Files', 1);
    $pdf->Cell(60, 7, number_format($new_files), 1);
    $pdf->Cell(60, 7, number_format(round($new_files / 7, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Requests', 1);
    $pdf->Cell(60, 7, number_format($requests), 1);
    $pdf->Cell(60, 7, number_format(round($requests / 7, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Movements', 1);
    $pdf->Cell(60, 7, number_format($movements), 1);
    $pdf->Cell(60, 7, number_format(round($movements / 7, 1)), 1);
    $pdf->Ln();
}

function generateMonthlyReport($pdf, $month) {
    global $pdo;
    
    $month_start = $month . '-01';
    $month_end = date('Y-m-t', strtotime($month_start));
    $month_name = date('F Y', strtotime($month_start));
    $days_in_month = date('t', strtotime($month_start));
    
    $pdf->ReportTitle('Monthly Report', $month_name);
    
    // Get data
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
    $stmt->execute([$month_start, $month_end]);
    $new_patients = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$month_start, $month_end]);
    $new_files = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
    $stmt->execute([$month_start, $month_end]);
    $requests = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
    $stmt->execute([$month_start, $month_end]);
    $movements = $stmt->fetchColumn();
    
    // Stats table
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(0, 8, 'Summary Statistics', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 10);
    
    $pdf->Cell(60, 7, 'Metric', 1);
    $pdf->Cell(60, 7, 'Count', 1);
    $pdf->Cell(60, 7, 'Daily Average', 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Patients', 1);
    $pdf->Cell(60, 7, number_format($new_patients), 1);
    $pdf->Cell(60, 7, number_format(round($new_patients / $days_in_month, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Files', 1);
    $pdf->Cell(60, 7, number_format($new_files), 1);
    $pdf->Cell(60, 7, number_format(round($new_files / $days_in_month, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Requests', 1);
    $pdf->Cell(60, 7, number_format($requests), 1);
    $pdf->Cell(60, 7, number_format(round($requests / $days_in_month, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Movements', 1);
    $pdf->Cell(60, 7, number_format($movements), 1);
    $pdf->Cell(60, 7, number_format(round($movements / $days_in_month, 1)), 1);
    $pdf->Ln();
}

function generateQuarterlyReport($pdf, $year, $quarter) {
    global $pdo;
    
    $quarter_names = ['Q1 (Jan-Mar)', 'Q2 (Apr-Jun)', 'Q3 (Jul-Sep)', 'Q4 (Oct-Dec)'];
    $q_start = $year . ['-01-01', '-04-01', '-07-01', '-10-01'][$quarter - 1];
    $q_end = $year . ['-03-31', '-06-30', '-09-30', '-12-31'][$quarter - 1];
    
    $pdf->ReportTitle('Quarterly Report', $quarter_names[$quarter - 1] . ' ' . $year);
    
    // Get data
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
    $stmt->execute([$q_start, $q_end]);
    $new_patients = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$q_start, $q_end]);
    $new_files = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
    $stmt->execute([$q_start, $q_end]);
    $requests = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
    $stmt->execute([$q_start, $q_end]);
    $movements = $stmt->fetchColumn();
    
    // Stats table
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(0, 8, 'Summary Statistics', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 10);
    
    $pdf->Cell(60, 7, 'Metric', 1);
    $pdf->Cell(60, 7, 'Count', 1);
    $pdf->Cell(60, 7, 'Monthly Average', 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Patients', 1);
    $pdf->Cell(60, 7, number_format($new_patients), 1);
    $pdf->Cell(60, 7, number_format(round($new_patients / 3, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Files', 1);
    $pdf->Cell(60, 7, number_format($new_files), 1);
    $pdf->Cell(60, 7, number_format(round($new_files / 3, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Requests', 1);
    $pdf->Cell(60, 7, number_format($requests), 1);
    $pdf->Cell(60, 7, number_format(round($requests / 3, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Movements', 1);
    $pdf->Cell(60, 7, number_format($movements), 1);
    $pdf->Cell(60, 7, number_format(round($movements / 3, 1)), 1);
    $pdf->Ln();
}

function generateAnnualReport($pdf, $year) {
    global $pdo;
    
    $pdf->ReportTitle('Annual Report', 'Year ' . $year);
    
    // Get data
    $year_start = $year . '-01-01';
    $year_end = $year . '-12-31';
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE(registration_date) BETWEEN ? AND ?");
    $stmt->execute([$year_start, $year_end]);
    $new_patients = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patient_files WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$year_start, $year_end]);
    $new_files = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_requests WHERE DATE(request_date) BETWEEN ? AND ?");
    $stmt->execute([$year_start, $year_end]);
    $requests = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM file_movements WHERE DATE(movement_date) BETWEEN ? AND ?");
    $stmt->execute([$year_start, $year_end]);
    $movements = $stmt->fetchColumn();
    
    // Stats table
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(0, 8, 'Summary Statistics', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 10);
    
    $pdf->Cell(60, 7, 'Metric', 1);
    $pdf->Cell(60, 7, 'Count', 1);
    $pdf->Cell(60, 7, 'Monthly Average', 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Patients', 1);
    $pdf->Cell(60, 7, number_format($new_patients), 1);
    $pdf->Cell(60, 7, number_format(round($new_patients / 12, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'New Files', 1);
    $pdf->Cell(60, 7, number_format($new_files), 1);
    $pdf->Cell(60, 7, number_format(round($new_files / 12, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Requests', 1);
    $pdf->Cell(60, 7, number_format($requests), 1);
    $pdf->Cell(60, 7, number_format(round($requests / 12, 1)), 1);
    $pdf->Ln();
    
    $pdf->Cell(60, 7, 'File Movements', 1);
    $pdf->Cell(60, 7, number_format($movements), 1);
    $pdf->Cell(60, 7, number_format(round($movements / 12, 1)), 1);
    $pdf->Ln();
}
?>