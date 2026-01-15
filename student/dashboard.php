<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$student_id = $_SESSION['user_id'];

// Get student info with mentor
$student = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT s.*, m.name as mentor_name, m.email as mentor_email, m.department 
    FROM students s 
    LEFT JOIN mentors m ON s.assigned_mentor_id = m.id 
    WHERE s.id = $student_id
"));

// Get statistics
$totalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id"))['count'];
$completedGoals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM goals WHERE student_id = $student_id AND status = 'completed'"))['count'];
$totalGoals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM goals WHERE student_id = $student_id"))['count'];
$portfolioItems = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM portfolio WHERE student_id = $student_id"))['count'];

// Get goals with progress
$goals = mysqli_query($conn, "SELECT * FROM goals WHERE student_id = $student_id AND status != 'completed' ORDER BY created_at DESC LIMIT 3");

// Get upcoming sessions
$upcomingSessions = mysqli_query($conn, "
    SELECT a.*, m.name as mentor_name 
    FROM appointments a 
    JOIN mentors m ON a.mentor_id = m.id 
    WHERE a.student_id = $student_id AND a.status = 'approved' AND a.appointment_date >= CURDATE()
    ORDER BY a.appointment_date ASC, a.appointment_time ASC 
    LIMIT 3
");

// Get recent activities
$recentActivities = mysqli_query($conn, "
    (SELECT 'appointment' as type, purpose as title, appointment_date as date, status FROM appointments WHERE student_id = $student_id ORDER BY created_at DESC LIMIT 3)
    UNION ALL
    (SELECT 'goal' as type, title, created_at as date, status FROM goals WHERE student_id = $student_id ORDER BY created_at DESC LIMIT 3)
    ORDER BY date DESC LIMIT 5
");

// Calculate average progress
$avgProgress = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(progress) as avg FROM goals WHERE student_id = $student_id"))['avg'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/student_sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <h2>Welcome back, <?php echo htmlspecialchars(explode(' ', $_SESSION['name'])[0]); ?>!</h2>
                <p>Track your mentorship journey and achieve your academic goals</p>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <ion-icon name="calendar-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Total Sessions</p>
                        <h3><?php echo $totalSessions; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon green">
                        <ion-icon name="checkmark-circle-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Goals Progress</p>
                        <h3><?php echo $completedGoals; ?>/<?php echo $totalGoals; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <ion-icon name="briefcase-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Portfolio Items</p>
                        <h3><?php echo $portfolioItems; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <ion-icon name="star-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Avg Rating</p>
                        <h3>4.8/5.0</h3>
                    </div>
                </div>
            </div>
            
            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Current Goals Progress -->
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3><ion-icon name="checkmark-circle-outline" style="color: #22c55e;"></ion-icon> Current Goals Progress</h3>
                            <p>Track your academic and career objectives</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($goals) > 0): ?>
                            <?php while ($goal = mysqli_fetch_assoc($goals)): ?>
                            <div class="progress-item">
                                <div class="progress-label">
                                    <span><?php echo htmlspecialchars($goal['title']); ?></span>
                                    <span><?php echo $goal['progress']; ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill blue" style="width: <?php echo $goal['progress']; ?>%"></div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>No active goals. Start by adding a new goal!</p>
                            </div>
                        <?php endif; ?>
                        
                        <a href="goals.php" class="btn btn-outline btn-block" style="margin-top: 20px;">View All Goals</a>
                    </div>
                </div>
                
                <!-- Upcoming Sessions -->
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3><ion-icon name="time-outline" style="color: #3b82f6;"></ion-icon> Upcoming Sessions</h3>
                            <p>Your scheduled mentorship meetings</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($upcomingSessions) > 0): ?>
                            <?php while ($session = mysqli_fetch_assoc($upcomingSessions)): ?>
                            <div class="session-item">
                                <span class="status confirmed">Confirmed</span>
                                <h4><?php echo htmlspecialchars($session['purpose'] ?: 'Mentorship Session'); ?></h4>
                                <p><?php echo htmlspecialchars($session['mentor_name']); ?></p>
                                <p><?php echo date('Y-m-d', strtotime($session['appointment_date'])); ?> at <?php echo date('h:i A', strtotime($session['appointment_time'])); ?></p>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>No upcoming sessions scheduled</p>
                            </div>
                        <?php endif; ?>
                        
                        <a href="appointments.php" class="btn btn-dark btn-block" style="margin-top: 20px;">Book New Session</a>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activities -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3><ion-icon name="trending-up-outline" style="color: #a855f7;"></ion-icon> Recent Activities</h3>
                        <p>Your latest mentorship activities and achievements</p>
                    </div>
                </div>
                <div class="card-body activity-list" style="padding: 0;">
                    <?php if (mysqli_num_rows($recentActivities) > 0): ?>
                        <?php while ($activity = mysqli_fetch_assoc($recentActivities)): ?>
                        <div class="activity-item">
                            <div class="activity-info">
                                <ion-icon name="<?php echo $activity['type'] === 'appointment' ? 'calendar-outline' : 'flag-outline'; ?>"></ion-icon>
                                <div>
                                    <h4><?php echo htmlspecialchars($activity['title']); ?></h4>
                                    <span><?php echo date('Y-m-d', strtotime($activity['date'])); ?></span>
                                </div>
                            </div>
                            <span class="status <?php echo str_replace('_', '-', $activity['status']); ?>"><?php echo ucfirst(str_replace('_', ' ', $activity['status'])); ?></span>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No recent activities</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
