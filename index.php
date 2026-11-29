<?php
session_start();

// If user is logged in → redirect to dashboard
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// If user is NOT logged in → redirect to proc/
header("Location: dashboard.php");
exit();
?>
