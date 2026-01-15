<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

$message = '';
$error = '';

// Helper function to get setting value
function getSetting($conn, $key, $default = '') {
    $key = mysqli_real_escape_string($conn, $key);
    $result = mysqli_query($conn, "SELECT setting_value, setting_type FROM system_settings WHERE setting_key = '$key'");
    if ($row = mysqli_fetch_assoc($result)) {
        if ($row['setting_type'] === 'boolean') {
            return $row['setting_value'] === 'true' || $row['setting_value'] === '1';
        }
        return $row['setting_value'];
    }
    return $default;
}

// Helper function to save setting
function saveSetting($conn, $key, $value, $type = 'string') {
    $key = mysqli_real_escape_string($conn, $key);
    $value = mysqli_real_escape_string($conn, $value);
    $type = mysqli_real_escape_string($conn, $type);
    
    // Check if setting exists
    $check = mysqli_query($conn, "SELECT id FROM system_settings WHERE setting_key = '$key'");
    if (mysqli_num_rows($check) > 0) {
        return mysqli_query($conn, "UPDATE system_settings SET setting_value = '$value', setting_type = '$type' WHERE setting_key = '$key'");
    } else {
        return mysqli_query($conn, "INSERT INTO system_settings (setting_key, setting_value, setting_type) VALUES ('$key', '$value', '$type')");
    }
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = true;
    
    // Save general settings
    $success = $success && saveSetting($conn, 'site_name', $_POST['site_name'] ?? '', 'string');
    $success = $success && saveSetting($conn, 'max_session_duration', $_POST['max_session_duration'] ?? '120', 'number');
    $success = $success && saveSetting($conn, 'session_buffer_time', $_POST['session_buffer_time'] ?? '15', 'number');
    $success = $success && saveSetting($conn, 'max_mentees_per_mentor', $_POST['max_mentees_per_mentor'] ?? '10', 'number');
    
    // Save feature toggles (checkboxes)
    $success = $success && saveSetting($conn, 'enable_notifications', isset($_POST['enable_notifications']) ? 'true' : 'false', 'boolean');
    $success = $success && saveSetting($conn, 'enable_feedback', isset($_POST['enable_feedback']) ? 'true' : 'false', 'boolean');
    $success = $success && saveSetting($conn, 'enable_portfolio', isset($_POST['enable_portfolio']) ? 'true' : 'false', 'boolean');
    $success = $success && saveSetting($conn, 'enable_goals', isset($_POST['enable_goals']) ? 'true' : 'false', 'boolean');
    
    // Save security settings
    $success = $success && saveSetting($conn, 'enable_2fa', isset($_POST['enable_2fa']) ? 'true' : 'false', 'boolean');
    $success = $success && saveSetting($conn, 'session_timeout', isset($_POST['session_timeout']) ? 'true' : 'false', 'boolean');
    $success = $success && saveSetting($conn, 'login_limiting', isset($_POST['login_limiting']) ? 'true' : 'false', 'boolean');
    
    if ($success) {
        $message = 'Settings saved successfully!';
    } else {
        $error = 'Error saving settings: ' . mysqli_error($conn);
    }
}

// Load settings from database
$settings = [
    'site_name' => getSetting($conn, 'site_name', 'PPST Mentorship Management System'),
    'max_session_duration' => getSetting($conn, 'max_session_duration', '120'),
    'session_buffer_time' => getSetting($conn, 'session_buffer_time', '15'),
    'max_mentees_per_mentor' => getSetting($conn, 'max_mentees_per_mentor', '10'),
    'enable_notifications' => getSetting($conn, 'enable_notifications', true),
    'enable_feedback' => getSetting($conn, 'enable_feedback', true),
    'enable_portfolio' => getSetting($conn, 'enable_portfolio', true),
    'enable_goals' => getSetting($conn, 'enable_goals', true),
    'enable_2fa' => getSetting($conn, 'enable_2fa', false),
    'session_timeout' => getSetting($conn, 'session_timeout', true),
    'login_limiting' => getSetting($conn, 'login_limiting', true)
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .page-header .page-title h1 { margin-bottom: 4px; }
        .page-header .page-title p { color: #64748b; font-size: 14px; }
        
        .settings-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }
        .settings-section h3 {
            font-size: 16px;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .settings-section .subtitle {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 24px;
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            width: 100%;
        }
        @media (max-width: 900px) {
            .settings-grid { grid-template-columns: 1fr; }
        }
        .settings-grid .form-group {
            margin-bottom: 0;
        }
        .settings-grid .form-group.full {
            grid-column: 1 / -1;
        }
        .settings-grid label {
            display: block;
            font-size: 13px;
            color: #64748b;
            margin-bottom: 8px;
        }
        .settings-grid input[type="text"],
        .settings-grid input[type="number"] {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .feature-toggle {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .feature-toggle:last-child { border-bottom: none; }
        .feature-info h4 { font-size: 14px; margin-bottom: 4px; }
        .feature-info p { font-size: 13px; color: #64748b; }
        
        .toggle-switch {
            position: relative;
            width: 48px;
            height: 26px;
        }
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #e5e7eb;
            transition: 0.3s;
            border-radius: 26px;
        }
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.3s;
            border-radius: 50%;
        }
        .toggle-switch input:checked + .toggle-slider {
            background-color: #3b82f6;
        }
        .toggle-switch input:checked + .toggle-slider:before {
            transform: translateX(22px);
        }
        
        .sdg-footer { text-align: center; padding: 20px; color: #64748b; font-size: 13px; }
        .sdg-footer a { color: #3b82f6; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="page-header">
                <div class="page-title">
                    <h1>System Settings</h1>
                    <p>Configure system-wide settings and preferences</p>
                </div>
                <button class="btn btn-primary" onclick="document.getElementById('settingsForm').submit()">
                    <ion-icon name="save-outline"></ion-icon> Save Changes
                </button>
            </div>
            
            <form id="settingsForm" method="POST">
                <!-- General Settings -->
                <div class="settings-section">
                    <h3><ion-icon name="settings-outline"></ion-icon> General Settings</h3>
                    <p class="subtitle">Basic system configuration</p>
                    
                    <div class="settings-grid">
                        <div class="form-group full">
                            <label>Site Name</label>
                            <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Max Session Duration (minutes)</label>
                            <input type="number" name="max_session_duration" value="<?php echo $settings['max_session_duration']; ?>">
                        </div>
                        <div class="form-group">
                            <label>Session Buffer Time (minutes)</label>
                            <input type="number" name="session_buffer_time" value="<?php echo $settings['session_buffer_time']; ?>">
                        </div>
                        <div class="form-group full">
                            <label>Max Mentees per Mentor</label>
                            <input type="number" name="max_mentees_per_mentor" value="<?php echo $settings['max_mentees_per_mentor']; ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Feature Controls -->
                <div class="settings-section">
                    <h3><ion-icon name="toggle-outline"></ion-icon> Feature Controls</h3>
                    <p class="subtitle">Enable or disable system features</p>
                    
                    <div class="feature-toggle">
                        <div class="feature-info">
                            <h4>Email Notifications</h4>
                            <p>Send email notifications for appointments and updates</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enable_notifications" <?php echo $settings['enable_notifications'] ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    
                    <div class="feature-toggle">
                        <div class="feature-info">
                            <h4>Feedback System</h4>
                            <p>Allow students to provide feedback after sessions</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enable_feedback" <?php echo $settings['enable_feedback'] ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    
                    <div class="feature-toggle">
                        <div class="feature-info">
                            <h4>Portfolio Management</h4>
                            <p>Enable student portfolio uploads and management</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enable_portfolio" <?php echo $settings['enable_portfolio'] ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    
                    <div class="feature-toggle">
                        <div class="feature-info">
                            <h4>Goal Tracking</h4>
                            <p>Enable student goal setting and progress tracking</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enable_goals" <?php echo $settings['enable_goals'] ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
                
                <!-- Security Settings -->
                <div class="settings-section">
                    <h3><ion-icon name="shield-outline"></ion-icon> Security Settings</h3>
                    <p class="subtitle">Security and access control options</p>
                    
                    <div class="feature-toggle">
                        <div class="feature-info">
                            <h4>Two-Factor Authentication</h4>
                            <p>Require 2FA for admin accounts</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enable_2fa" <?php echo $settings['enable_2fa'] ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    
                    <div class="feature-toggle">
                        <div class="feature-info">
                            <h4>Session Timeout</h4>
                            <p>Automatically log out inactive users after 30 minutes</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="session_timeout" <?php echo $settings['session_timeout'] ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    
                    <div class="feature-toggle">
                        <div class="feature-info">
                            <h4>Login Attempt Limiting</h4>
                            <p>Lock accounts after 5 failed login attempts</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="login_limiting" <?php echo $settings['login_limiting'] ? 'checked' : ''; ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </form>
            
            <div class="sdg-footer">Supporting SDG Goal 4<br><a href="#">Quality Education</a></div>
        </main>
    </div>
</body>
</html>
