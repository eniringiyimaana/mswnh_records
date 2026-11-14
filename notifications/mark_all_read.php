<?php
// notifications/mark_all_read.php
// Mark all notifications as read for the current user
require_once '../includes/auth_check.php';

try {
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1, read_at = NOW() 
        WHERE user_id = ? AND is_read = 0
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $count = $stmt->rowCount();
    
    $_SESSION['success'] = "$count notification(s) marked as read.";
} catch (PDOException $e) {
    $_SESSION['error'] = 'Failed to mark notifications as read: ' . $e->getMessage();
}

// Redirect back
$redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
header('Location: ' . $redirect);
exit;
?>