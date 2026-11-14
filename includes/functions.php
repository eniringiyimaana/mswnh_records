<?php
// includes/functions.php
// Complete utility functions for MSWNH Records System
// NO GD Library required - All barcode/QR generation uses HTML/CSS

// ============================================================
// CONSTANTS
// ============================================================
if (!defined('DATE_FORMAT')) {
    define('DATE_FORMAT', 'Y-m-d H:i:s');
}
if (!defined('FILE_PREFIX')) {
    define('FILE_PREFIX', 'MSWNH-');
}

// ============================================================
// SECURITY FUNCTIONS
// ============================================================

/**
 * Sanitize input to prevent XSS
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a URL
 */
function redirect($url) {
    if (!headers_sent()) {
        header("Location: $url");
        exit;
    } else {
        echo "<script>window.location.href='$url';</script>";
        exit;
    }
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate random password
 */
function generateRandomPassword($length = 10) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';
    return substr(str_shuffle($chars), 0, $length);
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate phone number (Ugandan format)
 */
function validatePhone($phone) {
    return preg_match('/^(0[0-9]{9}|[0-9]{10})$/', $phone);
}

// ============================================================
// AUDIT & LOGGING FUNCTIONS
// ============================================================

/**
 * Log audit trail
 */
function logAudit($user_id, $action, $description = '') {
    global $pdo;
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $action, $description, $ip, $user_agent]);
    } catch (PDOException $e) {
        error_log("Audit log failed: " . $e->getMessage());
    }
}

/**
 * Create notification for a user
 */
function createNotification($user_id, $message, $link = null, $type = 'info') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, message, link, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $type, $message, $link]);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Notification failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notification count
 */
function getUnreadNotifications($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

// ============================================================
// USER & DEPARTMENT FUNCTIONS
// ============================================================

/**
 * Get user full name by ID
 */
function getUserName($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    return $row ? $row['full_name'] : 'Unknown User';
}

/**
 * Get user role by ID
 */
function getUserRole($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT r.role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    return $row ? $row['role_name'] : 'Unknown';
}

/**
 * Check if user has specific role
 */
function hasRole($role_name) {
    global $pdo;
    if (!isset($_SESSION['user_id'])) return false;
    $stmt = $pdo->prepare("
        SELECT r.role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user && $user['role_name'] === $role_name;
}

/**
 * Get department name by ID
 */
function getDepartmentName($dept_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT dept_name FROM departments WHERE id = ?");
    $stmt->execute([$dept_id]);
    $row = $stmt->fetch();
    return $row ? $row['dept_name'] : 'N/A';
}

// ============================================================
// FILE & RECORD FUNCTIONS
// ============================================================

/**
 * Get file number by file ID
 */
function getFileNumber($file_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT file_number FROM patient_files WHERE id = ?");
    $stmt->execute([$file_id]);
    $row = $stmt->fetch();
    return $row ? $row['file_number'] : 'Unknown';
}

/**
 * Generate a unique file number
 */
function generateFileNumber() {
    global $pdo;
    $prefix = FILE_PREFIX;
    $year = date('Y');
    $stmt = $pdo->query("
        SELECT MAX(CAST(SUBSTRING(file_number, " . (strlen($prefix) + strlen($year) + 1) . ") AS UNSIGNED)) AS last_num 
        FROM patient_files 
        WHERE file_number LIKE '$prefix$year%'
    ");
    $row = $stmt->fetch();
    $next = ($row['last_num'] ?? 0) + 1;
    return $prefix . $year . str_pad($next, 5, '0', STR_PAD_LEFT);
}

// ============================================================
// DATE & FORMATTING FUNCTIONS
// ============================================================

/**
 * Format date
 */
function formatDate($date, $format = null) {
    if (!$date || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
        return 'N/A';
    }
    if ($format === null) {
        $format = DATE_FORMAT;
    }
    return date($format, strtotime($date));
}

/**
 * Calculate age from date of birth
 */
function calculateAge($dob) {
    if (!$dob || $dob == '0000-00-00') {
        return null;
    }
    $dob_date = new DateTime($dob);
    $now = new DateTime();
    $diff = $now->diff($dob_date);
    return $diff->y;
}

/**
 * Format age for display
 */
function formatAge($dob) {
    $age = calculateAge($dob);
    return $age !== null ? $age . ' years' : 'N/A';
}

// ============================================================
// UI HELPER FUNCTIONS
// ============================================================

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $colors = [
        'Available' => 'success',
        'Requested' => 'warning',
        'In Transit' => 'info',
        'Checked Out' => 'primary',
        'Missing' => 'danger',
        'Archived' => 'secondary',
        'Destroyed' => 'dark'
    ];
    $color = $colors[$status] ?? 'secondary';
    return "<span class='badge bg-$color'>$status</span>";
}

/**
 * Get file location as string
 */
function getFileLocation($file) {
    if (empty($file)) {
        return 'N/A';
    }
    
    $parts = [];
    if (!empty($file['location_room_id'])) {
        $parts[] = "Room: " . getStorageName('storage_rooms', $file['location_room_id']);
    }
    if (!empty($file['location_cabinet_id'])) {
        $parts[] = "Cabinet: " . getStorageName('cabinets', $file['location_cabinet_id']);
    }
    if (!empty($file['location_rack_id'])) {
        $parts[] = "Rack: " . getStorageName('racks', $file['location_rack_id']);
    }
    if (!empty($file['location_shelf_id'])) {
        $parts[] = "Shelf: " . getStorageName('shelves', $file['location_shelf_id']);
    }
    if (!empty($file['location_drawer_id'])) {
        $parts[] = "Drawer: " . getStorageName('drawers', $file['location_drawer_id']);
    }
    if (!empty($file['location_box_id'])) {
        $parts[] = "Box: " . getStorageName('boxes', $file['location_box_id']);
    }
    return implode(' → ', $parts) ?: 'Not assigned';
}

/**
 * Get storage name helper
 */
function getStorageName($table, $id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) return 'N/A';
    
    $name_columns = [
        'storage_rooms' => 'room_name',
        'cabinets' => 'cabinet_name',
        'racks' => 'rack_name',
        'shelves' => 'shelf_name',
        'drawers' => 'drawer_name',
        'boxes' => 'box_name'
    ];
    
    $col = $name_columns[$table] ?? 'name';
    return $row[$col] ?? $row['name'] ?? 'N/A';
}

// ============================================================
// BARCODE & QR CODE FUNCTIONS (HTML/CSS - NO GD REQUIRED)
// ============================================================

/**
 * Generate barcode (HTML/CSS version - No GD required)
 */
function generateBarcode($data) {
    $barcode_dir = '../barcode/generated/';
    if (!is_dir($barcode_dir)) {
        mkdir($barcode_dir, 0777, true);
    }
    
    $filename = 'barcode_' . md5($data) . '.html';
    $filepath = $barcode_dir . $filename;
    
    // Create HTML barcode
    $html = '<!DOCTYPE html>
<html>
<head>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { 
        background: white; 
        display: flex; 
        justify-content: center; 
        align-items: center; 
        height: 100vh;
        font-family: monospace;
    }
    .barcode-container {
        text-align: center;
        padding: 5px;
        background: white;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    .barcode {
        display: flex;
        align-items: flex-end;
        height: 50px;
        padding: 5px 10px;
        background: white;
    }
    .bar {
        display: inline-block;
        background: #000;
        margin: 0 0.5px;
        height: 50px;
    }
    .bar-text {
        font-size: 12px;
        letter-spacing: 1px;
        margin-top: 2px;
        color: #333;
        font-weight: bold;
    }
</style>
</head>
<body>
<div class="barcode-container">
    <div class="barcode">';
    
    // Generate bars based on data
    $chars = str_split($data);
    foreach ($chars as $char) {
        $code = ord($char);
        $height = 30 + ($code % 20);
        $width = 1 + ($code % 3);
        $html .= '<div class="bar" style="height:' . $height . 'px;width:' . $width . 'px;"></div>';
    }
    
    $html .= '</div>
    <div class="bar-text">' . htmlspecialchars($data) . '</div>
</div>
</body>
</html>';
    
    file_put_contents($filepath, $html);
    return $filename;
}

/**
 * Display barcode helper
 */
function displayBarcode($data, $width = 200, $height = 60) {
    if (empty($data)) {
        return '<span class="text-muted">No barcode</span>';
    }
    
    $barcode_file = generateBarcode($data);
    $barcode_path = '../barcode/generated/' . $barcode_file;
    
    if (!file_exists($barcode_path)) {
        return '<span class="text-muted">' . sanitize($data) . '</span>';
    }
    
    return '<iframe src="' . $barcode_path . '" style="width:' . $width . 'px;height:' . $height . 'px;border:none;background:white;" title="Barcode"></iframe>';
}

/**
 * Generate QR code (HTML/CSS version - No GD required)
 */
function generateQRCode($data) {
    $qr_dir = '../qrcode/generated/';
    if (!is_dir($qr_dir)) {
        mkdir($qr_dir, 0777, true);
    }
    
    $filename = 'qr_' . md5($data) . '.html';
    $filepath = $qr_dir . $filename;
    
    // Create a simple QR-like pattern
    $chars = str_split($data);
    $size = 21;
    $html = '<!DOCTYPE html>
<html>
<head>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { 
        background: white; 
        display: flex; 
        justify-content: center; 
        align-items: center; 
        height: 100vh;
    }
    .qr-container {
        background: white;
        padding: 10px;
        border: 2px solid #333;
        display: inline-block;
    }
    .qr-grid {
        display: grid;
        grid-template-columns: repeat(' . $size . ', 10px);
        grid-template-rows: repeat(' . $size . ', 10px);
        gap: 1px;
        background: white;
    }
    .cell {
        width: 10px;
        height: 10px;
        background: white;
    }
    .cell.black {
        background: black;
    }
    .cell.white {
        background: white;
    }
    .qr-text {
        text-align: center;
        font-size: 8px;
        margin-top: 5px;
        color: #666;
        max-width: 220px;
        word-break: break-all;
    }
</style>
</head>
<body>
<div class="qr-container">
    <div class="qr-grid">';
    
    // Generate pattern
    $index = 0;
    for ($i = 0; $i < $size; $i++) {
        for ($j = 0; $j < $size; $j++) {
            // Position markers
            $isMarker = ($i < 7 && $j < 7) || ($i < 7 && $j > $size - 8) || ($i > $size - 8 && $j < 7);
            if ($isMarker) {
                $isBlack = ($i == 0 || $i == 6 || $j == 0 || $j == 6 || 
                           ($i >= 2 && $i <= 4 && $j >= 2 && $j <= 4));
                $class = $isBlack ? 'cell black' : 'cell white';
            } else {
                $charCode = ord($chars[$index % count($chars)]) + $i + $j;
                $class = ($charCode % 2 == 0) ? 'cell black' : 'cell white';
                $index++;
            }
            $html .= '<div class="' . $class . '"></div>';
        }
    }
    
    $html .= '</div>
    <div class="qr-text">' . htmlspecialchars(substr($data, 0, 50)) . '...</div>
</div>
</body>
</html>';
    
    file_put_contents($filepath, $html);
    return $filename;
}

/**
 * Display QR code helper
 */
function displayQRCode($data, $size = 200) {
    if (empty($data)) {
        return '<span class="text-muted">No QR code</span>';
    }
    
    $qr_file = generateQRCode($data);
    $qr_path = '../qrcode/generated/' . $qr_file;
    
    if (!file_exists($qr_path)) {
        return '<span class="text-muted">Error generating QR code</span>';
    }
    
    return '<iframe src="' . $qr_path . '" style="width:' . $size . 'px;height:' . ($size + 40) . 'px;border:none;background:white;" title="QR Code"></iframe>';
}

// ============================================================
// SYSTEM SETTINGS FUNCTIONS
// ============================================================

/**
 * Get system setting
 */
function getSetting($key, $default = null) {
    global $pdo;
    static $settings = null;
    
    if ($settings === null) {
        try {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (PDOException $e) {
            $settings = [];
        }
    }
    
    return $settings[$key] ?? $default;
}

// ============================================================
// EXPORT FUNCTIONS
// ============================================================

/**
 * Export array to CSV
 */

function exportCSV($data, $filename) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    
    if (!empty($data)) {
        // Fix: Add empty string as escape parameter (PHP 8.2+ compatibility)
        fputcsv($output, array_keys($data[0]), ',', '"', '');
        foreach ($data as $row) {
            fputcsv($output, $row, ',', '"', '');
        }
    }
    fclose($output);
    exit;
}
// ============================================================
// IMPORTANT NOTES
// ============================================================
// - checkPermission() is defined in auth_check.php
// - generateCsrfToken() and verifyCsrfToken() are defined above
// - All barcode/QR functions use HTML/CSS, NO GD extension required
// - To enable GD for better images, uncomment extension=gd in php.ini
// ============================================================

?>