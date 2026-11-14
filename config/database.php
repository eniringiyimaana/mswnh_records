<?php
// config/database.php
// Database configuration and PDO connection setup

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'mswnh_records');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
define('DB_PORT', 3306);

// Error reporting (turn off in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Try to establish database connection
try {
    // Create PDO connection with options
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_PERSISTENT => false
        ]
    );
    
    // Set timezone
    $pdo->exec("SET time_zone = '+03:00'");
    
} catch (PDOException $e) {
    // Log error and display user-friendly message
    error_log("Database Connection Error: " . $e->getMessage());
    
    // Check if we're in a web context
    if (php_sapi_name() !== 'cli') {
        die("
            <!DOCTYPE html>
            <html>
            <head>
                <title>Database Connection Error</title>
                <style>
                    body { font-family: Arial, sans-serif; background: #f8f9fa; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
                    .error-container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 20px rgba(0,0,0,0.1); max-width: 500px; text-align: center; }
                    .error-container h1 { color: #e74c3c; margin-top: 0; }
                    .error-container .icon { font-size: 48px; margin-bottom: 10px; }
                    .error-container .details { background: #f8f9fa; padding: 15px; border-radius: 5px; text-align: left; font-size: 14px; margin-top: 15px; }
                    .error-container .details strong { color: #e74c3c; }
                </style>
            </head>
            <body>
                <div class='error-container'>
                    <div class='icon'>⚠️</div>
                    <h1>Database Connection Error</h1>
                    <p>Unable to connect to the database. Please check your configuration.</p>
                    <div class='details'>
                        <strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br>
                        <strong>Host:</strong> " . DB_HOST . "<br>
                        <strong>Database:</strong> " . DB_NAME . "<br>
                        <strong>User:</strong> " . DB_USER . "
                    </div>
                    <p style='margin-top: 20px; font-size: 12px; color: #999;'>
                        Please check your database credentials in <strong>config/database.php</strong>
                    </p>
                </div>
            </body>
            </html>
        ");
    } else {
        die("Database Connection Error: " . $e->getMessage() . "\n");
    }
}

// Helper function for prepared statements with error handling
function db_query($sql, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query Error: " . $e->getMessage() . " | SQL: " . $sql);
        throw new Exception("Database query failed: " . $e->getMessage());
    }
}

// Helper function to get a single row
function db_get_row($sql, $params = []) {
    $stmt = db_query($sql, $params);
    return $stmt->fetch();
}

// Helper function to get all rows
function db_get_all($sql, $params = []) {
    $stmt = db_query($sql, $params);
    return $stmt->fetchAll();
}

// Helper function to get a single value
function db_get_value($sql, $params = []) {
    $stmt = db_query($sql, $params);
    return $stmt->fetchColumn();
}

// Helper function to insert and get last insert ID
function db_insert($sql, $params = []) {
    global $pdo;
    $stmt = db_query($sql, $params);
    return $pdo->lastInsertId();
}

// Helper function to check if table exists
function db_table_exists($table_name) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table_name]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

// Helper function to get database size
function db_get_size() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT SUM(data_length + index_length) / 1024 / 1024 AS size_mb
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
    ");
    $result = $stmt->fetch();
    return $result ? round($result['size_mb'], 2) : 0;
}

// Helper function to get table count
function db_get_table_count() {
    global $pdo;
    $stmt = $pdo->query("SHOW TABLES");
    return $stmt->rowCount();
}

// Export PDO object for global use
return $pdo;
?>