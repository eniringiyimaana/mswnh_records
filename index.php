<?php
// index.php
// Landing page - Redirects to login or dashboard based on session
session_start();
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    header('Location: admin/index.php');
    exit;
}
header('Location: login.php');
exit;
?>