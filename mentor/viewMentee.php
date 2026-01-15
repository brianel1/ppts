<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['mentor']);

$mentor_id = $_SESSION['user_id'];
$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Verify this student is assigned to this mentor
$student = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM students WHERE id = $student_id AND assigned_mentor_id = $mentor_id"));

if (!$student) {
    header("Location: mentees.php");
    exit();
}

// Get student's goals
$goals = mysqli_query($conn, "SELECT * FROM goals WHERE student_id = $student_id ORDER BY created_at DESC");

// Get appointments with this student
$appointments = mysqli_query($conn, "
    SELECT a.*, mn.notes, mn.remarks 
    FROM appointments a 
    LEFT JOIN meeting_notes mn ON a.id = mn.appointment_id 
    WHERE a.student_id = $student_id AND a.mentor_id = $mentor_id 
    ORDER BY a.appointment_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Mentee - MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/mentor_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Mentee Profile</h1>
                <a href="mentees.php" class="btn btn-info">
                    <ion-icon name="arrow-back-outline"></ion-icon> Back
                </a>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
                <div class="card">
                    <div class="card-header">
                        <h2>Student Info</h2>
                    </div>
                    <div class="card-body">
                        <div style="text-align: center; margin-bottom: 20px;">
                            <ion-icon name="person-circle-outline" style="font-size: 80px; color: #667eea;"></ion-icon>
                            <h3><?php echo htmlspecialchars($student['name']); ?></h3>
                            <p style="color: #666;"><?php echo $student['matric_no']; ?></p>
                        </div>
                        <table style="width: 100%;">
                            <tr>
                                <td style="padding: 10px 0; color: #666;">Program</td>
                                <td style="padding: 10px 0; text-align: right;"><?php echo htmlspecialchars($student['program']); ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 10px 0; color: #666;">CGPA</td>
                                <td style="padding: 10px 0; text-align: right;">
                                    <span class="badge <?php echo $student['cgpa'] >= 3.5 ? 'badge-approved' : ($student['cgpa'] >= 2.5 ? 'badge-pending' : 'badge-rejected'); ?>">
                                        <?php echo number_format($student['cgpa'], 2); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 10px 0; color: #666;">Email</td>
                                <td style="padding: 10px 0; text-align: right;"><?php echo htmlspecialchars($student['email']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div>
                    <div class="card">
                        <div class="card-header">
                            <h2>Goals</h2>
                        </div>
                        <div class="card-body">
                            <?php if (mysqli_num_rows($goals) > 0): ?>
                                <?php while ($goal = mysqli_fetch_assoc($goals)): ?>
                                <div style="padding: 15px; border: 1px solid #eee; border-radius: 8px; margin-bottom: 10px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <strong><?php echo htmlspecialchars($goal['title']); ?></strong>
                                        <span class="badge badge-<?php echo $goal['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $goal['status'])); ?></span>
                                    </div>
                                    <p style="color: #666; font-size: 14px; margin: 10px 0;"><?php echo htmlspecialchars($goal['description']); ?></p>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $goal['progress']; ?>%"></div>
                                    </div>
                                    <small><?php echo $goal['progress']; ?>% complete</small>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="empty-state">No goals set yet</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2>Meeting History</h2>
                        </div>
                        <div class="card-body">
                            <?php if (mysqli_num_rows($appointments) > 0): ?>
                                <?php while ($apt = mysqli_fetch_assoc($appointments)): ?>
                                <div style="padding: 15px; border-left: 3px solid <?php echo $apt['status'] === 'completed' ? '#28a745' : '#ffc107'; ?>; margin-bottom: 15px; background: #f8f9fa;">
                                    <div style="display: flex; justify-content: space-between;">
                                        <strong><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?> at <?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></strong>
                                        <span class="badge badge-<?php echo $apt['status']; ?>"><?php echo ucfirst($apt['status']); ?></span>
                                    </div>
                                    <p style="color: #666; margin: 5px 0;"><?php echo htmlspecialchars($apt['purpose']); ?></p>
                                    <?php if ($apt['notes']): ?>
                                    <div style="margin-top: 10px; padding: 10px; background: white; border-radius: 5px;">
                                        <small style="color: #667eea;">Notes:</small>
                                        <p style="font-size: 14px;"><?php echo nl2br(htmlspecialchars($apt['notes'])); ?></p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="empty-state">No meetings yet</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
