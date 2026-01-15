<?php
require_once 'config/session.php';

// Redirect to appropriate dashboard if logged in
if (isLoggedIn()) {
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'mentor':
            header("Location: mentor/dashboard.php");
            break;
        case 'student':
            header("Location: student/dashboard.php");
            break;
    }
    exit();
}

// Redirect to login if not logged in
header("Location: login.php");
exit();
?>
