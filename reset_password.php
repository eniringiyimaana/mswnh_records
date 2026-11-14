<?php
// reset_password.php
// Run this once to reset admin password
require_once 'config/database.php';
require_once 'includes/functions.php';

// New password: Admin@123
$new_password = 'Admin@123';
$hashed = hashPassword($new_password);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
$result = $stmt->execute([$hashed]);

if ($result && $stmt->rowCount() > 0) {
    echo "✅ Admin password reset successfully!<br>";
    echo "Username: admin<br>";
    echo "Password: Admin@123<br>";
} else {
    echo "❌ Admin user not found. Please create one.<br>";
    
    // Insert admin user if not exists
    $stmt = $pdo->prepare("
        INSERT INTO users (username, password, full_name, email, role_id, is_active)
        VALUES (?, ?, 'System Administrator', 'admin@mswnh.ug', 1, 1)
    ");
    $result = $stmt->execute(['admin', $hashed]);
    
    if ($result) {
        echo "✅ Admin user created successfully!<br>";
        echo "Username: admin<br>";
        echo "Password: Admin@123<br>";
    } else {
        echo "❌ Failed to create admin user: " . implode(', ', $stmt->errorInfo());
    }
}

echo "<br><a href='login.php'>Go to Login</a>";
?>