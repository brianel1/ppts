<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function checkRole($allowedRoles) {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        header("Location: ../unauthorized.php");
        exit();
    }
}

function isSuperAdmin() {
    return isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin' && $_SESSION['user_id'] == 1;
}

function logout() {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}

// Get system setting from database
function getSystemSetting($conn, $key, $default = '') {
    $key = mysqli_real_escape_string($conn, $key);
    $result = mysqli_query($conn, "SELECT setting_value, setting_type FROM system_settings WHERE setting_key = '$key'");
    if ($result && $row = mysqli_fetch_assoc($result)) {
        if ($row['setting_type'] === 'boolean') {
            return $row['setting_value'] === 'true' || $row['setting_value'] === '1';
        }
        return $row['setting_value'];
    }
    return $default;
}

// Get site name
function getSiteName($conn) {
    return getSystemSetting($conn, 'site_name', 'PPST Mentorship Management System');
}

// Check if notifications are enabled
function isNotificationsEnabled($conn) {
    return getSystemSetting($conn, 'enable_notifications', true);
}
?>
