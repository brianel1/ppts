<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$student_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $dob = mysqli_real_escape_string($conn, trim($_POST['dob']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    $bio = mysqli_real_escape_string($conn, trim($_POST['bio']));
    $specialization = mysqli_real_escape_string($conn, trim($_POST['specialization']));
    $year_of_study = intval($_POST['year_of_study']);
    
    // Validate phone if provided
    if (!empty($phone) && !preg_match('/^[\d\s\-\+\(\)]{8,}$/', $phone)) {
        $error = 'Invalid phone number format.';
    } else {
        $dob_sql = !empty($dob) ? "'$dob'" : 'NULL';
        $query = "UPDATE students SET phone='$phone', dob=$dob_sql, address='$address', bio='$bio', specialization='$specialization', year_of_study=$year_of_study WHERE id=$student_id";
        
        if (mysqli_query($conn, $query)) {
            $message = 'Profile updated successfully!';
        } else {
            $error = 'Error updating profile: ' . mysqli_error($conn);
        }
    }
}

// Get student info
$student = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM students WHERE id = $student_id"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/student_sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title">
                    <h1>Profile Management</h1>
                    <p>Manage your personal information and settings</p>
                </div>
                <button class="btn btn-dark" onclick="openModal('editModal')">
                    <ion-icon name="create-outline"></ion-icon> Edit Profile
                </button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Profile Grid -->
            <div class="profile-grid">
                <!-- Profile Card -->
                <div class="profile-card">
                    <div class="profile-avatar">
                        <ion-icon name="person"></ion-icon>
                    </div>
                    <h3><?php echo htmlspecialchars($student['name']); ?></h3>
                    <p class="role">Student</p>
                    
                    <div class="profile-contact">
                        <div class="profile-contact-item">
                            <ion-icon name="mail-outline"></ion-icon>
                            <span><?php echo htmlspecialchars($student['email']); ?></span>
                        </div>
                        <div class="profile-contact-item">
                            <ion-icon name="school-outline"></ion-icon>
                            <span><?php echo htmlspecialchars($student['program']); ?></span>
                        </div>
                        <?php if (!empty($student['phone'])): ?>
                        <div class="profile-contact-item">
                            <ion-icon name="call-outline"></ion-icon>
                            <span><?php echo htmlspecialchars($student['phone']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($student['address'])): ?>
                        <div class="profile-contact-item">
                            <ion-icon name="location-outline"></ion-icon>
                            <span><?php echo htmlspecialchars($student['address']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Personal Information -->
                <div class="info-section">
                    <h3>Personal Information</h3>
                    <p>Your current profile information</p>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Full Name</label>
                            <p><?php echo htmlspecialchars($student['name']); ?></p>
                        </div>
                        <div class="info-item">
                            <label>Email</label>
                            <p><?php echo htmlspecialchars($student['email']); ?></p>
                        </div>
                        <div class="info-item">
                            <label>Phone</label>
                            <p><?php echo !empty($student['phone']) ? htmlspecialchars($student['phone']) : '-'; ?></p>
                        </div>
                        <div class="info-item">
                            <label>Date of Birth</label>
                            <p><?php echo !empty($student['dob']) ? date('m/d/Y', strtotime($student['dob'])) : '-'; ?></p>
                        </div>
                        <div class="info-item full">
                            <label>Address</label>
                            <p><?php echo !empty($student['address']) ? htmlspecialchars($student['address']) : '-'; ?></p>
                        </div>
                        <div class="info-item">
                            <label>Student ID</label>
                            <p><?php echo htmlspecialchars($student['matric_no']); ?></p>
                        </div>
                        <div class="info-item">
                            <label>Year of Study</label>
                            <p>Year <?php echo !empty($student['year_of_study']) ? $student['year_of_study'] : '-'; ?></p>
                        </div>
                        <div class="info-item">
                            <label>GPA</label>
                            <p><?php echo number_format($student['cgpa'], 2); ?></p>
                        </div>
                        <div class="info-item full">
                            <label>Specialization</label>
                            <p><?php echo !empty($student['specialization']) ? htmlspecialchars($student['specialization']) : '-'; ?></p>
                        </div>
                        <div class="info-item full">
                            <label>Bio</label>
                            <p><?php echo !empty($student['bio']) ? htmlspecialchars($student['bio']) : '-'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Edit Profile Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Profile</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>" placeholder="+60123456789">
                    </div>
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="dob" value="<?php echo $student['dob'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="address" value="<?php echo htmlspecialchars($student['address'] ?? ''); ?>" placeholder="City, Country">
                    </div>
                    <div class="form-group">
                        <label>Year of Study</label>
                        <select name="year_of_study">
                            <option value="1" <?php echo ($student['year_of_study'] ?? 0) == 1 ? 'selected' : ''; ?>>Year 1</option>
                            <option value="2" <?php echo ($student['year_of_study'] ?? 0) == 2 ? 'selected' : ''; ?>>Year 2</option>
                            <option value="3" <?php echo ($student['year_of_study'] ?? 0) == 3 ? 'selected' : ''; ?>>Year 3</option>
                            <option value="4" <?php echo ($student['year_of_study'] ?? 0) == 4 ? 'selected' : ''; ?>>Year 4</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Specialization</label>
                        <input type="text" name="specialization" value="<?php echo htmlspecialchars($student['specialization'] ?? ''); ?>" placeholder="e.g., Software Engineering">
                    </div>
                    <div class="form-group">
                        <label>Bio</label>
                        <textarea name="bio" rows="3" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($student['bio'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
    </script>
</body>
</html>
