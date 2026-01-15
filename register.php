<?php
require_once 'config/database.php';
require_once 'config/session.php';

$message = '';
$error = '';
$step = isset($_GET['step']) ? intval($_GET['step']) : 1;
$siteName = getSiteName($conn);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'register') {
        // Get all form data
        $name = mysqli_real_escape_string($conn, trim($_POST['name']));
        $ic_number = mysqli_real_escape_string($conn, trim($_POST['ic_number']));
        $email = mysqli_real_escape_string($conn, trim($_POST['email']));
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $program = mysqli_real_escape_string($conn, trim($_POST['program']));
        $cohort = mysqli_real_escape_string($conn, trim($_POST['cohort']));
        $gender = mysqli_real_escape_string($conn, trim($_POST['gender']));
        $ethnicity = mysqli_real_escape_string($conn, trim($_POST['ethnicity']));
        $religion = mysqli_real_escape_string($conn, trim($_POST['religion']));
        $state_of_birth = mysqli_real_escape_string($conn, trim($_POST['state_of_birth']));
        $residence_state = mysqli_real_escape_string($conn, trim($_POST['residence_state']));
        $dob = mysqli_real_escape_string($conn, trim($_POST['dob']));
        $home_address = mysqli_real_escape_string($conn, trim($_POST['home_address']));
        $phone = mysqli_real_escape_string($conn, trim($_POST['phone'] ?? ''));
        
        // Validation
        $errors = [];
        if (empty($name)) $errors[] = 'Full name is required';
        if (empty($ic_number)) $errors[] = 'IC number is required';
        if (!preg_match('/^\d{6}-\d{2}-\d{4}$/', $ic_number)) $errors[] = 'IC number format should be XXXXXX-XX-XXXX';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
        if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
        if (empty($program)) $errors[] = 'Program is required';
        if (empty($cohort)) $errors[] = 'Cohort is required';
        if (empty($gender)) $errors[] = 'Gender is required';
        if (empty($dob)) $errors[] = 'Date of birth is required';
        
        // Check if email or IC already exists
        $check = mysqli_query($conn, "SELECT id FROM student_registrations WHERE email = '$email' OR ic_number = '$ic_number'");
        if (mysqli_num_rows($check) > 0) $errors[] = 'Email or IC number already registered';
        $check2 = mysqli_query($conn, "SELECT id FROM students WHERE email = '$email'");
        if (mysqli_num_rows($check2) > 0) $errors[] = 'Email already exists as a registered student';
        
        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $query = "INSERT INTO student_registrations (name, ic_number, email, password, program, cohort, gender, ethnicity, religion, state_of_birth, residence_state, dob, home_address, phone) 
                      VALUES ('$name', '$ic_number', '$email', '$hashedPassword', '$program', '$cohort', '$gender', '$ethnicity', '$religion', '$state_of_birth', '$residence_state', '$dob', '$home_address', '$phone')";
            
            if (mysqli_query($conn, $query)) {
                $registration_id = mysqli_insert_id($conn);
                $uploadDir = 'uploads/registrations/' . $registration_id . '/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

                if (!empty($_FILES['documents']['name'][0])) {
                    foreach ($_FILES['documents']['name'] as $key => $filename) {
                        if ($_FILES['documents']['error'][$key] === UPLOAD_ERR_OK) {
                            $tmpName = $_FILES['documents']['tmp_name'][$key];
                            $fileSize = $_FILES['documents']['size'][$key];
                            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                            $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png'];
                            if (in_array($ext, $allowedTypes) && $fileSize <= 5242880) {
                                $newFilename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
                                $filePath = $uploadDir . $newFilename;
                                if (move_uploaded_file($tmpName, $filePath)) {
                                    $docType = mysqli_real_escape_string($conn, $_POST['doc_types'][$key] ?? 'Other');
                                    mysqli_query($conn, "INSERT INTO registration_documents (registration_id, document_type, file_name, file_path, file_size) VALUES ($registration_id, '$docType', '$newFilename', '$filePath', $fileSize)");
                                }
                            }
                        }
                    }
                }
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) SELECT id, 'admin', 'New Registration', 'A new student registration from $name requires review.', 'system', 'high' FROM admins");
                $message = 'Registration submitted successfully!';
                $step = 'success';
            } else {
                $error = 'Error submitting registration: ' . mysqli_error($conn);
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

$states = ['Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis', 'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu', 'Kuala Lumpur', 'Labuan', 'Putrajaya'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - PPST MMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif; 
            background: #f0f2f5;
            min-height: 100vh;
        }
        
        /* Header */
        .reg-header {
            background: linear-gradient(135deg, #1e3a5f 0%, #2d5a87 100%);
            padding: 20px 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .reg-header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .reg-header-logos {
            display: flex;
            gap: 12px;
        }
        .reg-header-logos img {
            height: 50px;
            width: auto;
            border-radius: 6px;
            background: white;
            padding: 4px;
        }
        .reg-header-title h1 {
            color: white;
            font-size: 20px;
            font-weight: 600;
        }
        .reg-header-title p {
            color: rgba(255,255,255,0.8);
            font-size: 13px;
        }
        .reg-header-right a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            padding: 10px 20px;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 8px;
            transition: all 0.2s;
        }
        .reg-header-right a:hover {
            background: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.5);
        }
        
        /* Main Container */
        .reg-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        /* Progress Steps */
        .progress-container {
            background: white;
            border-radius: 16px;
            padding: 30px 40px;
            margin-bottom: 24px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .progress-title {
            text-align: center;
            margin-bottom: 30px;
        }
        .progress-title h2 {
            font-size: 24px;
            color: #1e293b;
            margin-bottom: 8px;
        }
        .progress-title p {
            color: #64748b;
            font-size: 14px;
        }
        .progress-steps {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0;
            position: relative;
        }
        .progress-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 1;
        }
        .step-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 18px;
            color: #9ca3af;
            border: 3px solid #e5e7eb;
            transition: all 0.3s ease;
        }
        .step-circle ion-icon {
            font-size: 24px;
        }
        .progress-step.active .step-circle {
            background: #3b82f6;
            border-color: #3b82f6;
            color: white;
            box-shadow: 0 4px 14px rgba(59,130,246,0.4);
        }
        .progress-step.completed .step-circle {
            background: #22c55e;
            border-color: #22c55e;
            color: white;
        }
        .step-label {
            margin-top: 12px;
            font-size: 13px;
            color: #9ca3af;
            font-weight: 500;
            text-align: center;
            max-width: 100px;
        }
        .progress-step.active .step-label,
        .progress-step.completed .step-label {
            color: #1e293b;
        }
        .step-connector {
            width: 120px;
            height: 4px;
            background: #e5e7eb;
            margin: 0 -10px;
            margin-bottom: 30px;
            border-radius: 2px;
            transition: all 0.3s ease;
        }
        .step-connector.completed {
            background: #22c55e;
        }
        
        /* Form Card */
        .form-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            overflow: hidden;
        }
        .form-card-header {
            padding: 24px 32px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .form-card-header .header-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .form-card-header .header-icon.blue { background: #dbeafe; color: #3b82f6; }
        .form-card-header .header-icon.purple { background: #f3e8ff; color: #a855f7; }
        .form-card-header .header-icon.green { background: #dcfce7; color: #22c55e; }
        .form-card-header h3 {
            font-size: 18px;
            color: #1e293b;
            margin-bottom: 4px;
        }
        .form-card-header p {
            font-size: 13px;
            color: #64748b;
        }
        .form-card-body {
            padding: 32px;
        }
        
        /* Form Sections */
        .form-section {
            display: none;
        }
        .form-section.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .form-section-title {
            font-size: 14px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f1f5f9;
        }
        
        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .form-grid.three-col {
            grid-template-columns: repeat(3, 1fr);
        }
        .form-group {
            margin-bottom: 0;
        }
        .form-group.full-width {
            grid-column: span 2;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #374151;
            margin-bottom: 8px;
        }
        .form-group label .required {
            color: #ef4444;
            margin-left: 2px;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            color: #1e293b;
            background: #fafafa;
            transition: all 0.2s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3b82f6;
            background: white;
            box-shadow: 0 0 0 4px rgba(59,130,246,0.1);
        }
        .form-group input::placeholder {
            color: #9ca3af;
        }
        .form-group .input-hint {
            font-size: 12px;
            color: #9ca3af;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .form-group.error input,
        .form-group.error select {
            border-color: #ef4444;
            background: #fef2f2;
        }
        .form-group .error-text {
            color: #ef4444;
            font-size: 12px;
            margin-top: 6px;
            display: none;
        }
        .form-group.error .error-text {
            display: block;
        }
        
        /* Input with Icon */
        .input-icon-wrapper {
            position: relative;
        }
        .input-icon-wrapper ion-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 18px;
        }
        .input-icon-wrapper input {
            padding-left: 44px;
        }
        
        /* Password Strength */
        .password-strength {
            margin-top: 8px;
        }
        .strength-bar {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            overflow: hidden;
            margin-bottom: 6px;
        }
        .strength-fill {
            height: 100%;
            width: 0%;
            transition: all 0.3s;
            border-radius: 2px;
        }
        .strength-fill.weak { width: 33%; background: #ef4444; }
        .strength-fill.medium { width: 66%; background: #f59e0b; }
        .strength-fill.strong { width: 100%; background: #22c55e; }
        .strength-text {
            font-size: 12px;
            color: #9ca3af;
        }
        
        /* File Upload */
        .file-upload-area {
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            background: #fafafa;
        }
        .file-upload-area:hover {
            border-color: #3b82f6;
            background: #f0f7ff;
        }
        .file-upload-area.dragover {
            border-color: #3b82f6;
            background: #dbeafe;
        }
        .file-upload-area input {
            display: none;
        }
        .file-upload-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #e0e7ff;
            color: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 28px;
        }
        .file-upload-area h4 {
            font-size: 16px;
            color: #1e293b;
            margin-bottom: 8px;
        }
        .file-upload-area h4 span {
            color: #3b82f6;
            cursor: pointer;
        }
        .file-upload-area p {
            font-size: 13px;
            color: #9ca3af;
        }
        
        .uploaded-files {
            margin-top: 20px;
        }
        .uploaded-file {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        .uploaded-file .file-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: #dbeafe;
            color: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        .uploaded-file .file-info {
            flex: 1;
        }
        .uploaded-file .file-name {
            font-size: 14px;
            font-weight: 500;
            color: #1e293b;
            margin-bottom: 2px;
        }
        .uploaded-file .file-size {
            font-size: 12px;
            color: #9ca3af;
        }
        .uploaded-file select {
            padding: 8px 12px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 13px;
            background: white;
        }
        .uploaded-file .remove-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            background: #fee2e2;
            color: #ef4444;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        .uploaded-file .remove-btn:hover {
            background: #fecaca;
        }
        
        /* Form Actions */
        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #f1f5f9;
        }
        .btn {
            padding: 14px 28px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            box-shadow: 0 4px 14px rgba(59,130,246,0.3);
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(59,130,246,0.4);
        }
        .btn-secondary {
            background: #f1f5f9;
            color: #64748b;
        }
        .btn-secondary:hover {
            background: #e2e8f0;
        }
        .btn-success {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: white;
            box-shadow: 0 4px 14px rgba(34,197,94,0.3);
        }
        
        /* Alert */
        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 24px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        .alert ion-icon {
            font-size: 20px;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        
        /* Success State */
        .success-container {
            text-align: center;
            padding: 60px 40px;
        }
        .success-icon {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            font-size: 50px;
            box-shadow: 0 10px 40px rgba(34,197,94,0.3);
            animation: successPop 0.5s ease;
        }
        @keyframes successPop {
            0% { transform: scale(0); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        .success-container h2 {
            font-size: 28px;
            color: #1e293b;
            margin-bottom: 12px;
        }
        .success-container p {
            color: #64748b;
            font-size: 15px;
            max-width: 400px;
            margin: 0 auto 32px;
            line-height: 1.6;
        }
        .success-info {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 32px;
            text-align: left;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
        .success-info h4 {
            font-size: 14px;
            color: #166534;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .success-info ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .success-info li {
            font-size: 13px;
            color: #166534;
            padding: 6px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .success-info li ion-icon {
            color: #22c55e;
        }
        
        /* Footer */
        .reg-footer {
            text-align: center;
            padding: 24px;
            color: #9ca3af;
            font-size: 13px;
        }
        .reg-footer a {
            color: #3b82f6;
            text-decoration: none;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .reg-header {
                padding: 16px 20px;
                flex-direction: column;
                gap: 16px;
            }
            .reg-header-left {
                flex-direction: column;
                text-align: center;
            }
            .progress-container {
                padding: 20px;
            }
            .step-connector {
                width: 40px;
            }
            .step-label {
                font-size: 11px;
                max-width: 70px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .form-group.full-width {
                grid-column: span 1;
            }
            .form-card-body {
                padding: 20px;
            }
            .form-actions {
                flex-direction: column;
                gap: 12px;
            }
            .form-actions .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="reg-header">
        <div class="reg-header-left">
            <div class="reg-header-logos">
                <img src="assets/css/images/ums_logo.jpg" alt="UMS Logo">
                <img src="assets/css/images/ppst_logo.jpg" alt="PPST Logo">
            </div>
            <div class="reg-header-title">
                <h1><?php echo htmlspecialchars($siteName); ?></h1>
                <p>Student Registration Portal</p>
            </div>
        </div>
        <div class="reg-header-right">
            <a href="login.php"><ion-icon name="log-in-outline"></ion-icon> Back to Login</a>
        </div>
    </header>

    <div class="reg-container">
        <?php if ($step === 'success'): ?>
        <!-- Success State -->
        <div class="form-card">
            <div class="success-container">
                <div class="success-icon">
                    <ion-icon name="checkmark"></ion-icon>
                </div>
                <h2>Registration Submitted!</h2>
                <p>Your registration has been successfully submitted and is now pending review by the administration team.</p>
                
                <div class="success-info">
                    <h4><ion-icon name="information-circle"></ion-icon> What happens next?</h4>
                    <ul>
                        <li><ion-icon name="checkmark-circle"></ion-icon> Admin will review your application</li>
                        <li><ion-icon name="checkmark-circle"></ion-icon> You'll receive an email notification</li>
                        <li><ion-icon name="checkmark-circle"></ion-icon> Once approved, you can login to the system</li>
                    </ul>
                </div>
                
                <a href="login.php" class="btn btn-primary">
                    <ion-icon name="log-in-outline"></ion-icon> Go to Login Page
                </a>
            </div>
        </div>
        <?php else: ?>
        
        <!-- Progress Steps -->
        <div class="progress-container">
            <div class="progress-title">
                <h2>Student Registration</h2>
                <p>Complete all steps to submit your registration application</p>
            </div>
            <div class="progress-steps">
                <div class="progress-step active" id="progress-step-1">
                    <div class="step-circle">1</div>
                    <span class="step-label">Personal Information</span>
                </div>
                <div class="step-connector" id="connector-1"></div>
                <div class="progress-step" id="progress-step-2">
                    <div class="step-circle">2</div>
                    <span class="step-label">Academic Details</span>
                </div>
                <div class="step-connector" id="connector-2"></div>
                <div class="progress-step" id="progress-step-3">
                    <div class="step-circle">3</div>
                    <span class="step-label">Documents</span>
                </div>
            </div>
        </div>
        
        <?php if ($error): ?>
        <div class="alert alert-error">
            <ion-icon name="alert-circle"></ion-icon>
            <div><?php echo $error; ?></div>
        </div>
        <?php endif; ?>
        
        <!-- Registration Form -->
        <div class="form-card">
            <form method="POST" enctype="multipart/form-data" id="registerForm">
                <input type="hidden" name="action" value="register">
                
                <!-- Step 1: Personal Information -->
                <div class="form-section active" id="step-1">
                    <div class="form-card-header">
                        <div class="header-icon blue"><ion-icon name="person"></ion-icon></div>
                        <div>
                            <h3>Personal Information</h3>
                            <p>Please provide your personal details as per your IC</p>
                        </div>
                    </div>
                    <div class="form-card-body">
                        <div class="form-section-title">Basic Information</div>
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label>Full Name (as per IC) <span class="required">*</span></label>
                                <div class="input-icon-wrapper">
                                    <ion-icon name="person-outline"></ion-icon>
                                    <input type="text" name="name" id="name" placeholder="Enter your full name" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>IC Number <span class="required">*</span></label>
                                <div class="input-icon-wrapper">
                                    <ion-icon name="card-outline"></ion-icon>
                                    <input type="text" name="ic_number" id="ic_number" placeholder="XXXXXX-XX-XXXX" required>
                                </div>
                                <span class="input-hint"><ion-icon name="information-circle-outline"></ion-icon> Format: XXXXXX-XX-XXXX</span>
                            </div>
                            <div class="form-group">
                                <label>Date of Birth <span class="required">*</span></label>
                                <input type="date" name="dob" id="dob" required>
                            </div>
                            <div class="form-group">
                                <label>Gender <span class="required">*</span></label>
                                <select name="gender" id="gender" required>
                                    <option value="">-- Select Gender --</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Ethnicity <span class="required">*</span></label>
                                <input type="text" name="ethnicity" id="ethnicity" placeholder="e.g., Malay, Chinese, Indian" required>
                            </div>
                            <div class="form-group">
                                <label>Religion <span class="required">*</span></label>
                                <select name="religion" id="religion" required>
                                    <option value="">-- Select Religion --</option>
                                    <option value="Islam">Islam</option>
                                    <option value="Christian">Christian</option>
                                    <option value="Buddhist">Buddhist</option>
                                    <option value="Hindu">Hindu</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-section-title" style="margin-top: 32px;">Address Information</div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>State of Birth <span class="required">*</span></label>
                                <select name="state_of_birth" id="state_of_birth" required>
                                    <option value="">-- Select State --</option>
                                    <?php foreach ($states as $state): ?>
                                    <option value="<?php echo $state; ?>"><?php echo $state; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Current Residence State <span class="required">*</span></label>
                                <select name="residence_state" id="residence_state" required>
                                    <option value="">-- Select State --</option>
                                    <?php foreach ($states as $state): ?>
                                    <option value="<?php echo $state; ?>"><?php echo $state; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group full-width">
                                <label>Home Address <span class="required">*</span></label>
                                <textarea name="home_address" id="home_address" rows="3" placeholder="Enter your complete home address" required></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <div></div>
                            <button type="button" class="btn btn-primary" onclick="nextStep(2)">
                                Continue <ion-icon name="arrow-forward"></ion-icon>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Step 2: Academic & Contact -->
                <div class="form-section" id="step-2">
                    <div class="form-card-header">
                        <div class="header-icon purple"><ion-icon name="school"></ion-icon></div>
                        <div>
                            <h3>Academic & Contact Details</h3>
                            <p>Provide your program information and contact details</p>
                        </div>
                    </div>
                    <div class="form-card-body">
                        <div class="form-section-title">Academic Information</div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Program <span class="required">*</span></label>
                                <select name="program" id="program" required>
                                    <option value="">-- Select Program --</option>
                                    <option value="Foundation of Science">Foundation of Science</option>
                                    <option value="Foundation of Information Technology">Foundation of Information Technology</option>
                                    <option value="Foundation of Agriscience">Foundation of Agriscience</option>
                                    <option value="Foundation of Social Science">Foundation of Social Science</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Cohort / Batch <span class="required">*</span></label>
                                <input type="text" name="cohort" id="cohort" placeholder="e.g., 2025/2026" required>
                                <span class="input-hint"><ion-icon name="information-circle-outline"></ion-icon> Format: YYYY/YYYY</span>
                            </div>
                        </div>
                        
                        <div class="form-section-title" style="margin-top: 32px;">Contact Information</div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Personal Email <span class="required">*</span></label>
                                <div class="input-icon-wrapper">
                                    <ion-icon name="mail-outline"></ion-icon>
                                    <input type="email" name="email" id="email" placeholder="your.email@example.com" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <div class="input-icon-wrapper">
                                    <ion-icon name="call-outline"></ion-icon>
                                    <input type="text" name="phone" id="phone" placeholder="+60123456789">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section-title" style="margin-top: 32px;">Account Security</div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Password <span class="required">*</span></label>
                                <div class="input-icon-wrapper">
                                    <ion-icon name="lock-closed-outline"></ion-icon>
                                    <input type="password" name="password" id="password" placeholder="Create a password" required minlength="6" oninput="checkPasswordStrength(this.value)">
                                </div>
                                <div class="password-strength">
                                    <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                                    <span class="strength-text" id="strengthText">Minimum 6 characters</span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Confirm Password <span class="required">*</span></label>
                                <div class="input-icon-wrapper">
                                    <ion-icon name="lock-closed-outline"></ion-icon>
                                    <input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter password" required>
                                </div>
                                <span class="error-text" id="passwordMatchError">Passwords do not match</span>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="prevStep(1)">
                                <ion-icon name="arrow-back"></ion-icon> Back
                            </button>
                            <button type="button" class="btn btn-primary" onclick="nextStep(3)">
                                Continue <ion-icon name="arrow-forward"></ion-icon>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Step 3: Documents -->
                <div class="form-section" id="step-3">
                    <div class="form-card-header">
                        <div class="header-icon green"><ion-icon name="document-text"></ion-icon></div>
                        <div>
                            <h3>Document Upload</h3>
                            <p>Upload supporting documents for your application</p>
                        </div>
                    </div>
                    <div class="form-card-body">
                        <div class="form-section-title">Supporting Documents (Optional)</div>
                        <p style="color: #64748b; font-size: 14px; margin-bottom: 20px;">
                            Upload important documents such as birth certificate, IC copy, or academic transcripts. 
                            This helps speed up the verification process.
                        </p>
                        
                        <div class="file-upload-area" id="dropZone" onclick="document.getElementById('documents').click()">
                            <div class="file-upload-icon">
                                <ion-icon name="cloud-upload-outline"></ion-icon>
                            </div>
                            <h4>Drag & drop files here or <span>browse</span></h4>
                            <p>Supported formats: PDF, JPG, PNG (Max 5MB each)</p>
                            <input type="file" name="documents[]" id="documents" multiple accept=".pdf,.jpg,.jpeg,.png" onchange="handleFiles(this.files)">
                        </div>
                        
                        <div class="uploaded-files" id="uploadedFiles"></div>
                        
                        <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; padding: 16px; margin-top: 24px;">
                            <p style="font-size: 13px; color: #0369a1; display: flex; align-items: flex-start; gap: 8px;">
                                <ion-icon name="information-circle" style="font-size: 18px; flex-shrink: 0; margin-top: 2px;"></ion-icon>
                                <span>Document upload is optional but recommended. You can also submit documents later after your registration is approved.</span>
                            </p>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="prevStep(2)">
                                <ion-icon name="arrow-back"></ion-icon> Back
                            </button>
                            <button type="submit" class="btn btn-success">
                                <ion-icon name="checkmark-circle"></ion-icon> Submit Registration
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>
        
        <div class="reg-footer">
            <p>Supporting SDG Goal 4: Quality Education</p>
            <p style="margin-top: 8px;">© <?php echo date('Y'); ?> <?php echo htmlspecialchars($siteName); ?>. All rights reserved.</p>
        </div>
    </div>

    <script>
        let currentStep = 1;
        
        function updateProgress(step) {
            // Update step indicators
            for (let i = 1; i <= 3; i++) {
                const stepEl = document.getElementById('progress-step-' + i);
                const circleEl = stepEl.querySelector('.step-circle');
                
                stepEl.classList.remove('active', 'completed');
                
                if (i < step) {
                    stepEl.classList.add('completed');
                    circleEl.innerHTML = '<ion-icon name="checkmark"></ion-icon>';
                } else if (i === step) {
                    stepEl.classList.add('active');
                    circleEl.innerHTML = i;
                } else {
                    circleEl.innerHTML = i;
                }
                
                // Update connectors
                if (i < 3) {
                    const connector = document.getElementById('connector-' + i);
                    if (i < step) {
                        connector.classList.add('completed');
                    } else {
                        connector.classList.remove('completed');
                    }
                }
            }
        }
        
        function nextStep(step) {
            if (!validateStep(currentStep)) return;
            
            document.getElementById('step-' + currentStep).classList.remove('active');
            document.getElementById('step-' + step).classList.add('active');
            currentStep = step;
            updateProgress(step);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        function prevStep(step) {
            document.getElementById('step-' + currentStep).classList.remove('active');
            document.getElementById('step-' + step).classList.add('active');
            currentStep = step;
            updateProgress(step);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        
        function validateStep(step) {
            let valid = true;
            const section = document.getElementById('step-' + step);
            const required = section.querySelectorAll('[required]');
            
            required.forEach(field => {
                const group = field.closest('.form-group');
                group.classList.remove('error');
                
                if (!field.value.trim()) {
                    group.classList.add('error');
                    valid = false;
                }
            });
            
            if (step === 1) {
                const ic = document.getElementById('ic_number').value;
                if (ic && !/^\d{6}-\d{2}-\d{4}$/.test(ic)) {
                    document.getElementById('ic_number').closest('.form-group').classList.add('error');
                    alert('IC number format should be XXXXXX-XX-XXXX');
                    valid = false;
                }
            }
            
            if (step === 2) {
                const email = document.getElementById('email').value;
                const password = document.getElementById('password').value;
                const confirm = document.getElementById('confirm_password').value;
                
                if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    document.getElementById('email').closest('.form-group').classList.add('error');
                    alert('Please enter a valid email address');
                    valid = false;
                }
                
                if (password.length < 6) {
                    document.getElementById('password').closest('.form-group').classList.add('error');
                    alert('Password must be at least 6 characters');
                    valid = false;
                }
                
                if (password !== confirm) {
                    document.getElementById('confirm_password').closest('.form-group').classList.add('error');
                    document.getElementById('passwordMatchError').style.display = 'block';
                    valid = false;
                }
            }
            
            if (!valid) {
                const firstError = section.querySelector('.form-group.error input, .form-group.error select, .form-group.error textarea');
                if (firstError) firstError.focus();
            }
            
            return valid;
        }
        
        function checkPasswordStrength(password) {
            const fill = document.getElementById('strengthFill');
            const text = document.getElementById('strengthText');
            
            fill.className = 'strength-fill';
            
            if (password.length === 0) {
                text.textContent = 'Minimum 6 characters';
            } else if (password.length < 6) {
                fill.classList.add('weak');
                text.textContent = 'Too short';
            } else if (password.length < 8 || !/[A-Z]/.test(password) || !/[0-9]/.test(password)) {
                fill.classList.add('medium');
                text.textContent = 'Medium strength';
            } else {
                fill.classList.add('strong');
                text.textContent = 'Strong password';
            }
        }
        
        // IC Number auto-format
        document.getElementById('ic_number').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 6) value = value.slice(0, 6) + '-' + value.slice(6);
            if (value.length > 9) value = value.slice(0, 9) + '-' + value.slice(9);
            if (value.length > 14) value = value.slice(0, 14);
            e.target.value = value;
        });
        
        // Password match check
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirm = this.value;
            const errorEl = document.getElementById('passwordMatchError');
            
            if (confirm && password !== confirm) {
                errorEl.style.display = 'block';
            } else {
                errorEl.style.display = 'none';
            }
        });
        
        // File upload handling
        let uploadedFiles = [];
        const dropZone = document.getElementById('dropZone');
        
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });
        
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });
        
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            handleFiles(e.dataTransfer.files);
        });
        
        function handleFiles(files) {
            const container = document.getElementById('uploadedFiles');
            
            for (let file of files) {
                if (file.size > 5242880) {
                    alert(file.name + ' is too large. Maximum size is 5MB.');
                    continue;
                }
                
                const ext = file.name.split('.').pop().toLowerCase();
                if (!['pdf', 'jpg', 'jpeg', 'png'].includes(ext)) {
                    alert(file.name + ' is not a supported format.');
                    continue;
                }
                
                uploadedFiles.push(file);
                const index = uploadedFiles.length - 1;
                
                const item = document.createElement('div');
                item.className = 'uploaded-file';
                item.id = 'file-' + index;
                item.innerHTML = `
                    <div class="file-icon"><ion-icon name="${ext === 'pdf' ? 'document' : 'image'}-outline"></ion-icon></div>
                    <div class="file-info">
                        <div class="file-name">${file.name}</div>
                        <div class="file-size">${(file.size / 1024).toFixed(1)} KB</div>
                    </div>
                    <select name="doc_types[]">
                        <option value="Birth Certificate">Birth Certificate</option>
                        <option value="IC Copy">IC Copy</option>
                        <option value="SPM Result">SPM Result</option>
                        <option value="Other">Other Document</option>
                    </select>
                    <button type="button" class="remove-btn" onclick="removeFile(${index})">
                        <ion-icon name="close"></ion-icon>
                    </button>
                `;
                container.appendChild(item);
            }
        }
        
        function removeFile(index) {
            uploadedFiles.splice(index, 1);
            document.getElementById('file-' + index).remove();
        }
    </script>
</body>
</html>
