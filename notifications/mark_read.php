<?php
// notifications/mark_read.php
// Mark a single notification as read or unread
require_once '../includes/auth_check.php';

$notification_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$mark_unread = isset($_GET['unread']) ? true : false;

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
    if ($mark_unread) {
        // Mark as unread
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 0, read_at = NULL 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$notification_id, $_SESSION['user_id']]);
        $_SESSION['success'] = 'Notification marked as unread.';
    } else {
        // Mark as read
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1, read_at = NOW() 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$notification_id, $_SESSION['user_id']]);
        $_SESSION['success'] = 'Notification marked as read.';
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'Failed to update notification: ' . $e->getMessage();
}

// Redirect back
$redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
header('Location: ' . $redirect);
exit;
?>