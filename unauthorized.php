<?php
require_once 'config/session.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unauthorized - MMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="login-container">
        <div class="login-box" style="text-align: center;">
            <ion-icon name="lock-closed-outline" style="font-size: 64px; color: #dc3545;"></ion-icon>
            <h1 style="color: #dc3545; margin: 20px 0;">Access Denied</h1>
            <p style="color: #666; margin-bottom: 30px;">You don't have permission to access this page.</p>
            <a href="index.php" class="btn btn-primary">Go to Dashboard</a>
        </div>
    </div>
</body>
</html>
