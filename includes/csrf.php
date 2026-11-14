<?php
// includes/csrf.php
// CSRF (Cross-Site Request Forgery) protection functions

/**
 * Generate a CSRF token
 * Usage: <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * Usage: if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) { die('Invalid CSRF token'); }
 */
function verifyCsrfToken($token) {
    if (empty($token)) {
        return false;
    }
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token as hidden input field
 * Usage: <?= csrf_field() ?>
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrfToken() . '">';
}

/**
 * Get CSRF token as meta tag (for AJAX requests)
 * Usage: <?= csrf_meta() ?>
 */
function csrf_meta() {
    return '<meta name="csrf-token" content="' . generateCsrfToken() . '">';
}

/**
 * Validate CSRF token in AJAX requests
 * Usage: if (!validate_csrf_ajax()) { die('Invalid CSRF token'); }
 */
function validate_csrf_ajax() {
    $headers = getallheaders();
    $token = $headers['X-CSRF-TOKEN'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return verifyCsrfToken($token);
}

// If this is an AJAX request, we can validate the token automatically
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    // Skip CSRF validation for GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        $headers = getallheaders();
        $token = $headers['X-CSRF-TOKEN'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!verifyCsrfToken($token)) {
            header('HTTP/1.1 403 Forbidden');
            die(json_encode(['error' => 'Invalid CSRF token']));
        }
    }
}
?>