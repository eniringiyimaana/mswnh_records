<?php
// patients/ajax_search.php
// AJAX endpoint for live patient search
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$term = $_GET['term'] ?? '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

if (strlen($term) < 2) {
    echo json_encode([]);
    exit;
}

$search = '%' . $term . '%';

$stmt = $pdo->prepare("
    SELECT p.id, p.hospital_number, p.first_name, p.last_name, 
           p.phone, p.date_of_birth, p.gender,
           pf.id as file_id, pf.file_number, pf.status as file_status
    FROM patients p
    LEFT JOIN patient_files pf ON p.id = pf.patient_id
    WHERE p.first_name LIKE ? 
       OR p.last_name LIKE ? 
       OR p.hospital_number LIKE ?
       OR p.phone LIKE ?
    ORDER BY p.last_name, p.first_name
    LIMIT ?
");
$stmt->execute([$search, $search, $search, $search, $limit]);
$results = $stmt->fetchAll();

// Format for autocomplete
$formatted = [];
foreach ($results as $row) {
    $formatted[] = [
        'id' => $row['id'],
        'label' => $row['first_name'] . ' ' . $row['last_name'] . ' (' . $row['hospital_number'] . ')',
        'value' => $row['first_name'] . ' ' . $row['last_name'],
        'hospital_number' => $row['hospital_number'],
        'first_name' => $row['first_name'],
        'last_name' => $row['last_name'],
        'phone' => $row['phone'],
        'gender' => $row['gender'],
        'file_id' => $row['file_id'],
        'file_number' => $row['file_number'],
        'file_status' => $row['file_status'],
        'url' => 'view.php?id=' . $row['id']
    ];
}

header('Content-Type: application/json');
echo json_encode($formatted);
?>