<?php
// config/session.php
// Secure session management with timeout and security features

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Set secure session parameters
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.gc_maxlifetime', 3600); // 1 hour
    ini_set('session.cookie_lifetime', 0); // Session cookie
    
    // Set session name
    session_name('MSWNH_SESSION');
    
    // Start session
    session_start();
}

// Regenerate session ID periodically for security
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
} elseif (time() - $_SESSION['created'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// Session timeout (30 minutes)
$session_timeout = 1800;

if (isset($_SESSION['last_activity'])) {
    $inactive_time = time() - $_SESSION['last_activity'];
    if ($inactive_time > $session_timeout) {
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }
        
        session_destroy();
        
        if (php_sapi_name() !== 'cli') {
            header('Location: ../login.php?timeout=1');
            exit;
        }
    }
}

$_SESSION['last_activity'] = time();

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function get_current_user_id() {
    return $_SESSION['user_id'] ?? 0;
}

/**
 * Get current username
 */
function get_current_username() {
    return $_SESSION['username'] ?? '';
}

/**
 * Get current user role
 */
function get_current_role() {
    return $_SESSION['role_id'] ?? 0;
}

// ============================================================
// IMPORTANT: generateCsrfToken() and verifyCsrfToken() 
// are defined in includes/functions.php
// Do NOT define them here!
// ============================================================

// Return session status
return [
    'id' => session_id(),
    'name' => session_name(),
    'status' => session_status(),
    'user_id' => get_current_user_id(),
    'username' => get_current_username(),
    'is_logged_in' => is_logged_in()
];
?>