<?php
require_once 'config/database.php';
require_once 'config/session.php';

$error = '';
$siteName = getSiteName($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    // Try to find user in each table
    $tables = [
        'students' => 'student',
        'mentors' => 'mentor', 
        'admins' => 'admin'
    ];
    
    $found = false;
    
    foreach ($tables as $table => $role) {
        $query = "SELECT * FROM $table WHERE email = '$email'";
        $result = mysqli_query($conn, $query);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $role;
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                
                if ($role === 'mentor') {
                    $_SESSION['staff_id'] = $user['staff_id'];
                } elseif ($role === 'student') {
                    $_SESSION['matric_no'] = $user['matric_no'];
                }
                
                switch ($role) {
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
            $found = true;
            $error = 'Invalid password';
            break;
        }
    }
    
    if (!$found && !$error) {
        // Check if user has a pending registration
        $pendingReg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM student_registrations WHERE email = '$email'"));
        if ($pendingReg) {
            if ($pendingReg['status'] === 'pending') {
                $error = 'Your registration is still pending approval. Please wait for admin review.';
            } elseif ($pendingReg['status'] === 'rejected') {
                $error = 'Your registration was rejected. Please contact admin for more information.';
            }
        } else {
            $error = 'User not found';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($siteName); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body class="login-page">
    <div class="login-wrapper">
        <!-- Header with Logos -->
        <div class="login-header">
            <div class="login-logos">
                <img src="assets/css/images/ums_logo.jpg" alt="UMS Logo" class="partner-logo">
                <img src="assets/css/images/ppst_logo.jpg" alt="PPST Logo" class="partner-logo">
            </div>
            <div class="login-title">
                <h1><?php echo htmlspecialchars($siteName); ?></h1>
                <p class="login-tagline">Supporting SDG Goal 4: Quality Education through structured mentorship and effective student development</p>
            </div>
        </div>
        
        <!-- Login Container -->
        <div class="login-container">
            <!-- Sign In Card -->
            <div class="login-card">
                <div class="login-card-header blue">
                    <h2>Sign In</h2>
                    <p>Access your mentorship dashboard</p>
                </div>
                <div class="login-card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" name="email" id="email" placeholder="Enter your PPST email" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" name="password" id="password" placeholder="Enter your password" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
                    </form>
                    
                    <div class="register-link" style="text-align: center; margin-top: 20px; padding-top: 16px; border-top: 1px solid #e5e7eb;">
                        <p style="color: #64748b; font-size: 14px;">New student? <a href="register.php" style="color: #667eea; font-weight: 500; text-decoration: none;">Register here</a></p>
                    </div>
                </div>
            </div>
            
            <!-- Demo Accounts Card -->
            <div class="login-card">
                <div class="login-card-header green">
                    <h2>Demo Accounts</h2>
                    <p>Try the system with these demo accounts</p>
                </div>
                <div class="login-card-body">
                    <div class="demo-account">
                        <div class="demo-account-info">
                            <ion-icon name="school-outline" class="blue"></ion-icon>
                            <div>
                                <strong>Student</strong>
                                <span>student1@ppst.edu</span>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="useAccount('student1@ppst.edu')">Use Account</button>
                    </div>
                    
                    <div class="demo-account">
                        <div class="demo-account-info">
                            <ion-icon name="person-outline" class="purple"></ion-icon>
                            <div>
                                <strong>Mentor</strong>
                                <span>mentor1@ppst.edu</span>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="useAccount('mentor1@ppst.edu')">Use Account</button>
                    </div>
                    
                    <div class="demo-account">
                        <div class="demo-account-info">
                            <ion-icon name="shield-outline" class="orange"></ion-icon>
                            <div>
                                <strong>Admin</strong>
                                <span>admin1@ppst.edu</span>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="useAccount('admin1@ppst.edu')">Use Account</button>
                    </div>
                    
                    <div class="demo-password">
                        <span>Password for all demo accounts:</span>
                        <code>demo123</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function useAccount(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'demo123';
        }
    </script>
</body>
</html>
