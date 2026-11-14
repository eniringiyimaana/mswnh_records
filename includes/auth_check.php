<?php
// includes/auth_check.php
// Simple authentication check

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Include database connection
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Check if user account is still active
$stmt = $pdo->prepare("SELECT is_active FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['is_active'] == 0) {
    session_unset();
    session_destroy();
    header('Location: ../login.php?error=account_deactivated');
    exit;
}

// Update last activity
$_SESSION['last_activity'] = time();

/**
 * Check permission
 */
function checkPermission($allowed_roles = []) {
    global $pdo;
    
    if (empty($allowed_roles)) {
        return true;
    }
    
    $stmt = $pdo->prepare("
        SELECT r.role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || !in_array($user['role_name'], $allowed_roles)) {
        header('Location: ../index.php?error=access_denied');
        exit;
    }
}
?>