<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['mentor']);

$mentor_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $office = mysqli_real_escape_string($conn, $_POST['office']);
    $bio = mysqli_real_escape_string($conn, $_POST['bio']);
    $education = mysqli_real_escape_string($conn, $_POST['education']);
    $experience = mysqli_real_escape_string($conn, $_POST['experience']);
    $research_areas = mysqli_real_escape_string($conn, $_POST['research_areas']);
    
    $query = "UPDATE mentors SET phone='$phone', office='$office', bio='$bio', education='$education', experience='$experience', research_areas='$research_areas' WHERE id=$mentor_id";
    
    if (mysqli_query($conn, $query)) {
        $message = 'Profile updated successfully!';
    } else {
        $error = 'Error updating profile: ' . mysqli_error($conn);
    }
}

// Get mentor info
$mentor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mentors WHERE id = $mentor_id"));

// Get statistics
$totalMentees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE assigned_mentor_id = $mentor_id"))['count'];
$sessionsCompleted = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE mentor_id = $mentor_id AND status = 'completed'"))['count'];
$avgRating = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg FROM feedback WHERE mentor_id = $mentor_id"))['avg'] ?? 4.8;

// Get initials for avatar
$nameParts = explode(' ', $mentor['name']);
$initials = '';
foreach ($nameParts as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}
$initials = substr($initials, 0, 3);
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
    <style>
        .profile-section {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 24px;
            margin-bottom: 24px;
            width: 100%;
        }
        @media (max-width: 1200px) {
            .profile-section { grid-template-columns: 1fr; }
        }
        .basic-info-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .basic-info-card h3 {
            font-size: 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .profile-avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #3b82f6;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: 600;
            margin: 0 auto 16px;
        }
        .profile-name {
            text-align: center;
            margin-bottom: 24px;
        }
        .profile-name h4 {
            font-size: 18px;
            margin-bottom: 4px;
        }
        .profile-name span {
            color: #3b82f6;
            font-size: 14px;
        }
        .profile-contact-list {
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
        }
        .profile-contact-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            font-size: 14px;
            color: #64748b;
        }
        .profile-contact-item ion-icon {
            color: #3b82f6;
            font-size: 18px;
        }
        .professional-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .professional-card h3 {
            font-size: 16px;
            margin-bottom: 24px;
        }
        .info-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .info-field label {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .info-field p {
            font-size: 14px;
            color: #1e293b;
        }
        .info-field.full {
            grid-column: 1 / -1;
        }
        .stats-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            width: 100%;
        }
        @media (max-width: 1200px) {
            .stats-section { grid-template-columns: 1fr; }
        }
        .mentorship-stats {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .mentorship-stats h3 {
            font-size: 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .stats-numbers {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            text-align: center;
        }
        .stat-number {
            padding: 16px;
        }
        .stat-number .value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .stat-number .label {
            font-size: 13px;
            color: #64748b;
        }
        .stat-number:nth-child(1) .value { color: #3b82f6; }
        .stat-number:nth-child(2) .value { color: #22c55e; }
        .stat-number:nth-child(3) .value { color: #f59e0b; }
        .stat-number:nth-child(4) .value { color: #8b5cf6; }
        .availability-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .availability-card h3 {
            font-size: 16px;
            margin-bottom: 24px;
        }
        .availability-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
        }
        .availability-item:last-child {
            border-bottom: none;
        }
        .availability-item .day {
            color: #1e293b;
        }
        .availability-item .time {
            color: #64748b;
        }
        .sdg-footer {
            text-align: center;
            padding: 20px;
            color: #64748b;
            font-size: 13px;
        }
        .sdg-footer a {
            color: #3b82f6;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/mentor_sidebar.php'; ?>
        
        <main class="main-content">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Profile Section -->
            <div class="profile-section">
                <!-- Basic Information -->
                <div class="basic-info-card">
                    <h3><ion-icon name="person-outline"></ion-icon> Basic Information</h3>
                    
                    <div class="profile-avatar-large"><?php echo $initials; ?></div>
                    
                    <div class="profile-name">
                        <h4><?php echo htmlspecialchars($mentor['name']); ?></h4>
                        <span>Mentor</span>
                    </div>
                    
                    <div class="profile-contact-list">
                        <div class="profile-contact-item">
                            <ion-icon name="mail-outline"></ion-icon>
                            <span><?php echo htmlspecialchars($mentor['email']); ?></span>
                        </div>
                        <div class="profile-contact-item">
                            <ion-icon name="call-outline"></ion-icon>
                            <span><?php echo htmlspecialchars($mentor['phone'] ?? '+60 12-345 6789'); ?></span>
                        </div>
                        <div class="profile-contact-item">
                            <ion-icon name="location-outline"></ion-icon>
                            <span><?php echo htmlspecialchars($mentor['office'] ?? 'Block A, Level 3, Room 301'); ?></span>
                        </div>
                        <div class="profile-contact-item">
                            <ion-icon name="school-outline"></ion-icon>
                            <span><?php echo htmlspecialchars($mentor['department']); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Professional Details -->
                <div class="professional-card">
                    <h3>Professional Details</h3>
                    
                    <div class="info-row">
                        <div class="info-field">
                            <label>Full Name</label>
                            <p><?php echo htmlspecialchars($mentor['name']); ?></p>
                        </div>
                        <div class="info-field">
                            <label>Department</label>
                            <p><?php echo htmlspecialchars($mentor['department']); ?></p>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-field">
                            <label>Specialization</label>
                            <p><?php echo htmlspecialchars($mentor['expertise'] ?? 'Software Engineering'); ?></p>
                        </div>
                        <div class="info-field">
                            <label>Phone</label>
                            <p><?php echo htmlspecialchars($mentor['phone'] ?? '+60 12-345 6789'); ?></p>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-field full">
                            <label>Bio</label>
                            <p><?php echo htmlspecialchars($mentor['bio'] ?? 'Experienced software engineering lecturer with 10+ years in industry and academia. Passionate about mentoring students in software development, project management, and career guidance.'); ?></p>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-field">
                            <label>Education</label>
                            <p><?php echo htmlspecialchars($mentor['education'] ?? 'PhD in Computer Science, University of Malaya'); ?></p>
                        </div>
                        <div class="info-field">
                            <label>Experience</label>
                            <p><?php echo htmlspecialchars($mentor['experience'] ?? '15 years in Software Engineering'); ?></p>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-field full">
                            <label>Research Areas</label>
                            <p><?php echo htmlspecialchars($mentor['research_areas'] ?? 'Software Engineering, Machine Learning, Web Development'); ?></p>
                        </div>
                    </div>
                    
                    <button class="btn btn-primary" onclick="openModal('editModal')" style="margin-top: 16px;">
                        <ion-icon name="create-outline"></ion-icon> Edit Profile
                    </button>
                </div>
            </div>
            
            <!-- Stats Section -->
            <div class="stats-section">
                <!-- Mentorship Statistics -->
                <div class="mentorship-stats">
                    <h3><ion-icon name="stats-chart-outline"></ion-icon> Mentorship Statistics</h3>
                    
                    <div class="stats-numbers">
                        <div class="stat-number">
                            <div class="value"><?php echo $totalMentees; ?></div>
                            <div class="label">Total Mentees</div>
                        </div>
                        <div class="stat-number">
                            <div class="value"><?php echo $sessionsCompleted; ?></div>
                            <div class="label">Sessions Completed</div>
                        </div>
                        <div class="stat-number">
                            <div class="value"><?php echo number_format($avgRating, 1); ?></div>
                            <div class="label">Avg Rating</div>
                        </div>
                        <div class="stat-number">
                            <div class="value">3</div>
                            <div class="label">Years Experience</div>
                        </div>
                    </div>
                </div>
                
                <!-- Availability -->
                <div class="availability-card">
                    <h3>Availability</h3>
                    
                    <div class="availability-item">
                        <span class="day">Monday</span>
                        <span class="time">9:00 AM - 5:00 PM</span>
                    </div>
                    <div class="availability-item">
                        <span class="day">Tuesday</span>
                        <span class="time">10:00 AM - 4:00 PM</span>
                    </div>
                    <div class="availability-item">
                        <span class="day">Wednesday</span>
                        <span class="time">9:00 AM - 5:00 PM</span>
                    </div>
                    <div class="availability-item">
                        <span class="day">Thursday</span>
                        <span class="time">10:00 AM - 4:00 PM</span>
                    </div>
                    <div class="availability-item">
                        <span class="day">Friday</span>
                        <span class="time">9:00 AM - 12:00 PM</span>
                    </div>
                </div>
            </div>
            
            <!-- SDG Footer -->
            <div class="sdg-footer">
                Supporting SDG Goal 4<br>
                <a href="#">Quality Education</a>
            </div>
        </main>
    </div>
    
    <!-- Edit Profile Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal" style="max-width: 600px;">
            <div class="modal-header">
                <h3>Edit Profile</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($mentor['phone'] ?? ''); ?>" placeholder="+60 12-345 6789">
                    </div>
                    <div class="form-group">
                        <label>Office Location</label>
                        <input type="text" name="office" value="<?php echo htmlspecialchars($mentor['office'] ?? ''); ?>" placeholder="Block A, Level 3, Room 301">
                    </div>
                    <div class="form-group">
                        <label>Bio</label>
                        <textarea name="bio" rows="3"><?php echo htmlspecialchars($mentor['bio'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Education</label>
                        <input type="text" name="education" value="<?php echo htmlspecialchars($mentor['education'] ?? ''); ?>" placeholder="PhD in Computer Science">
                    </div>
                    <div class="form-group">
                        <label>Experience</label>
                        <input type="text" name="experience" value="<?php echo htmlspecialchars($mentor['experience'] ?? ''); ?>" placeholder="15 years in Software Engineering">
                    </div>
                    <div class="form-group">
                        <label>Research Areas</label>
                        <input type="text" name="research_areas" value="<?php echo htmlspecialchars($mentor['research_areas'] ?? ''); ?>" placeholder="Software Engineering, Machine Learning">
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
