<?php
session_start();

// If user is logged in → redirect to dashboard
if (isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

// If user is NOT logged in → redirect to proc/
header("Location: login.php");
exit();
?>
