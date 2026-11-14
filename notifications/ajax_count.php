<?php
// notifications/ajax_count.php
// Get unread notification count for AJAX requests
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['count' => 0, 'error' => 'Not logged in']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $count = (int)$stmt->fetchColumn();
    
    header('Content-Type: application/json');
    echo json_encode(['count' => $count]);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['count' => 0, 'error' => $e->getMessage()]);
}
?>