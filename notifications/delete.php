<?php
// notifications/delete.php
// Delete a single notification
require_once '../includes/auth_check.php';

$notification_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$notification_id) {
    $_SESSION['error'] = 'Notification ID required.';
    redirect('index.php');
}

// Verify notification belongs to user
$stmt = $pdo->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
$stmt->execute([$notification_id, $_SESSION['user_id']]);
if (!$stmt->fetch()) {
    $_SESSION['error'] = 'Notification not found.';
    redirect('index.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $_SESSION['user_id']]);
    $_SESSION['success'] = 'Notification deleted successfully.';
} catch (PDOException $e) {
    $_SESSION['error'] = 'Failed to delete notification: ' . $e->getMessage();
}

// Redirect back
$redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
header('Location: ' . $redirect);
exit;
?>