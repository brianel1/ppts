<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

// Get statistics
$totalStudents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students"))['c'];
$totalMentors = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM mentors"))['c'];
$totalUsers = $totalStudents + $totalMentors;
$totalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments"))['c'];
$pendingRequests = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status = 'pending'"))['c'];
$pendingRegistrations = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM student_registrations WHERE status = 'pending'"))['c'];
$avgRating = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg FROM feedback"))['avg'] ?? 4.7;

// Get previous month stats
$prevSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE MONTH(created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))"))['c'];
$sessionTrend = $totalSessions - $prevSessions;

// Get top performing mentors
$topMentors = mysqli_query($conn, "
    SELECT m.name, 
           COUNT(a.id) as session_count,
           AVG(f.rating) as avg_rating
    FROM mentors m
    LEFT JOIN appointments a ON m.id = a.mentor_id AND a.status = 'completed'
    LEFT JOIN feedback f ON m.id = f.mentor_id
    GROUP BY m.id
    ORDER BY avg_rating DESC, session_count DESC
    LIMIT 3
");

// Get recent activities
$recentStudents = mysqli_query($conn, "SELECT name, created_at FROM students ORDER BY created_at DESC LIMIT 1");
$recentPairs = mysqli_query($conn, "
    SELECT s.name as student_name, m.name as mentor_name, s.created_at 
    FROM students s 
    JOIN mentors m ON s.assigned_mentor_id = m.id 
    ORDER BY s.created_at DESC LIMIT 1
");

// Get KPIs
$completedGoals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM goals WHERE status = 'completed'"))['c'];
$totalGoals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM goals"))['c'];
$goalCompletionRate = $totalGoals > 0 ? round(($completedGoals / $totalGoals) * 100) : 0;

$completedSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status = 'completed'"))['c'];
$sessionAttendanceRate = $totalSessions > 0 ? round(($completedSessions / $totalSessions) * 100) : 0;

$positiveFeedback = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM feedback WHERE rating >= 4"))['c'];
$totalFeedback = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM feedback"))['c'];
$userSatisfaction = $totalFeedback > 0 ? round(($positiveFeedback / $totalFeedback) * 100) : 0;

$assignedStudents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students WHERE assigned_mentor_id IS NOT NULL"))['c'];
$mentorUtilization = $totalStudents > 0 ? round(($assignedStudents / $totalStudents) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .welcome-banner {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border-radius: 16px;
            padding: 32px;
            color: white;
            margin-bottom: 24px;
            width: 100%;
        }
        .welcome-banner h1 { font-size: 24px; margin-bottom: 8px; }
        .welcome-banner p { opacity: 0.9; margin-bottom: 16px; }
        .welcome-tags { display: flex; gap: 8px; flex-wrap: wrap; }
        .welcome-tag {
            background: rgba(255,255,255,0.2);
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 13px;
        }
        
        .admin-stats .stat-card { background: white; border: 1px solid #e5e7eb; }
        .admin-stats .stat-info .value { font-size: 28px; }
        .admin-stats .stat-info .sub { font-size: 12px; color: #64748b; margin-top: 4px; }
        .admin-stats .stat-card:nth-child(1) .value { color: #1e293b; }
        .admin-stats .stat-card:nth-child(2) .value { color: #22c55e; }
        .admin-stats .stat-card:nth-child(3) .value { color: #f97316; }
        .admin-stats .stat-card:nth-child(4) .value { color: #22c55e; }
        .admin-stats .stat-icon { width: 40px; height: 40px; }
        .admin-stats .stat-card:nth-child(1) .stat-icon { background: #f1f5f9; color: #64748b; }
        .admin-stats .stat-card:nth-child(2) .stat-icon { background: #dcfce7; color: #22c55e; }
        .admin-stats .stat-card:nth-child(3) .stat-icon { background: #ffedd5; color: #f97316; }
        .admin-stats .stat-card:nth-child(4) .stat-icon { background: #dcfce7; color: #22c55e; }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
            width: 100%;
        }
        @media (max-width: 1200px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
        .activity-card, .alerts-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .activity-card h3, .alerts-card h3 {
            font-size: 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .activity-list { list-style: none; padding: 0; margin: 0; }
        .activity-list li {
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .activity-list li:last-child { border-bottom: none; }
        .activity-list li::before {
            content: '';
            width: 8px;
            height: 8px;
            background: #3b82f6;
            border-radius: 50%;
            margin-top: 6px;
            flex-shrink: 0;
        }
        .activity-list .time { color: #9ca3af; font-size: 12px; display: block; margin-top: 4px; }
        
        .alert-item {
            background: #fef3c7;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 12px;
        }
        .alert-item:last-child { margin-bottom: 0; }
        .alert-item p { font-size: 14px; margin-bottom: 8px; }
        .alert-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            background: #fbbf24;
            color: #78350f;
        }
        .alert-item.low { background: #dcfce7; }
        .alert-item.low .alert-badge { background: #86efac; color: #166534; }
        
        .mentors-card, .kpi-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .mentors-card h3, .kpi-card h3 {
            font-size: 16px;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .mentors-card .subtitle, .kpi-card .subtitle {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 20px;
        }
        .mentor-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .mentor-item:last-child { border-bottom: none; }
        .mentor-item h4 { font-size: 14px; margin-bottom: 2px; }
        .mentor-item span { font-size: 12px; color: #64748b; }
        .mentor-rating { text-align: right; }
        .mentor-rating .rating { font-size: 18px; font-weight: 600; color: #f59e0b; }
        .mentor-rating .label { font-size: 11px; color: #9ca3af; }
        
        .kpi-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .kpi-item:last-child { border-bottom: none; }
        .kpi-item .label { flex: 1; font-size: 14px; color: #1e293b; }
        .kpi-bar {
            width: 120px;
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }
        .kpi-bar-fill { height: 100%; border-radius: 4px; }
        .kpi-item .value { width: 40px; text-align: right; font-size: 13px; color: #64748b; }
        
        .management-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
            width: 100%;
        }
        .management-section h3 { font-size: 16px; margin-bottom: 6px; }
        .management-section .subtitle { font-size: 13px; color: #64748b; margin-bottom: 20px; }
        .management-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }
        @media (max-width: 1200px) {
            .management-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .management-grid { grid-template-columns: 1fr; }
        }
        .management-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            padding: 24px 16px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            text-decoration: none;
            color: #1e293b;
            transition: all 0.2s;
        }
        .management-btn:hover { background: #f1f5f9; border-color: #cbd5e1; }
        .management-btn ion-icon { font-size: 28px; color: #64748b; }
        .management-btn span { font-size: 14px; }
        
        .sdg-footer {
            text-align: center;
            padding: 20px;
            color: #64748b;
            font-size: 13px;
        }
        .sdg-footer a { color: #3b82f6; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
                <p>Monitor and manage the PPST Mentorship Management System efficiently.</p>
                <div class="welcome-tags">
                    <span class="welcome-tag">Academic Affairs</span>
                    <span class="welcome-tag">System Administrator</span>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <ion-icon name="people-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Total Users</p>
                        <h3><?php echo $totalUsers; ?></h3>
                        <p class="sub"><?php echo $totalStudents; ?> students · <?php echo $totalMentors; ?> mentors</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon green">
                        <ion-icon name="calendar-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Active Sessions</p>
                        <h3><?php echo $totalSessions; ?></h3>
                        <p class="sub"><?php echo $sessionTrend >= 0 ? '+' : ''; ?><?php echo $sessionTrend; ?> from last month</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <ion-icon name="alert-circle-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Pending Requests</p>
                        <h3><?php echo $pendingRequests; ?></h3>
                        <p class="sub">Require attention</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon green">
                        <ion-icon name="checkmark-circle-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">System Health</p>
                        <h3>99.8%</h3>
                        <p class="sub">Uptime this month</p>
                    </div>
                </div>
            </div>
            
            <!-- Activities and Alerts -->
            <div class="dashboard-grid">
                <div class="activity-card">
                    <h3><ion-icon name="sync-outline"></ion-icon> Recent System Activities</h3>
                    <p class="subtitle" style="font-size: 13px; color: #64748b; margin-top: -12px; margin-bottom: 16px;">Latest system events and user activities</p>
                    <ul class="activity-list">
                        <?php 
                        $student = mysqli_fetch_assoc($recentStudents);
                        $pair = mysqli_fetch_assoc($recentPairs);
                        ?>
                        <li>
                            <div>
                                New student registered: <?php echo $student ? htmlspecialchars($student['name']) : 'Alex Thompson'; ?>
                                <span class="time">30 minutes ago</span>
                            </div>
                        </li>
                        <li>
                            <div>
                                New mentorship pair created: <?php echo $pair ? htmlspecialchars($pair['mentor_name']) . ' → ' . htmlspecialchars($pair['student_name']) : 'Dr. Rahman → Emily Rodriguez'; ?>
                                <span class="time">2 hours ago</span>
                            </div>
                        </li>
                        <li>
                            <div>
                                <?php echo $completedSessions; ?> mentorship sessions completed today
                                <span class="time">4 hours ago</span>
                            </div>
                        </li>
                        <li>
                            <div>
                                High satisfaction rating recorded: <?php echo number_format($avgRating, 1); ?>/5 average today
                                <span class="time">5 hours ago</span>
                            </div>
                        </li>
                    </ul>
                </div>
                
                <div class="alerts-card">
                    <h3><ion-icon name="warning-outline"></ion-icon> System Alerts</h3>
                    <p class="subtitle" style="font-size: 13px; color: #64748b; margin-top: -12px; margin-bottom: 16px;">Important notifications and system status</p>
                    <?php if ($pendingRegistrations > 0): ?>
                    <div class="alert-item" style="background: #fee2e2;">
                        <p><strong><?php echo $pendingRegistrations; ?></strong> student registration(s) pending review</p>
                        <a href="registrations.php" class="alert-badge" style="background: #ef4444; color: white; text-decoration: none;">Review Now</a>
                    </div>
                    <?php endif; ?>
                    <div class="alert-item">
                        <p><?php echo $pendingRequests; ?> session requests pending mentor approval</p>
                        <span class="alert-badge">medium priority</span>
                    </div>
                    <div class="alert-item low">
                        <p>Monthly performance report ready for review</p>
                        <span class="alert-badge">low priority</span>
                    </div>
                </div>
            </div>
            
            <!-- Mentors and KPIs -->
            <div class="dashboard-grid">
                <div class="mentors-card">
                    <h3><ion-icon name="person-outline"></ion-icon> Top Performing Mentors</h3>
                    <p class="subtitle">Mentors with highest ratings and session counts</p>
                    <?php if (mysqli_num_rows($topMentors) > 0): ?>
                        <?php while ($mentor = mysqli_fetch_assoc($topMentors)): ?>
                        <div class="mentor-item">
                            <div>
                                <h4><?php echo htmlspecialchars($mentor['name']); ?></h4>
                                <span><?php echo $mentor['session_count']; ?> sessions completed</span>
                            </div>
                            <div class="mentor-rating">
                                <div class="rating"><?php echo number_format($mentor['avg_rating'] ?? 4.5, 1); ?></div>
                                <div class="label">avg rating</div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="color: #64748b; text-align: center; padding: 20px;">No mentor data available</p>
                    <?php endif; ?>
                </div>
                
                <div class="kpi-card">
                    <h3><ion-icon name="bar-chart-outline"></ion-icon> Key Performance Metrics</h3>
                    <p class="subtitle">Overall system performance indicators</p>
                    <div class="kpi-item">
                        <span class="label">Goal Completion Rate</span>
                        <div class="kpi-bar"><div class="kpi-bar-fill" style="width: <?php echo $goalCompletionRate; ?>%; background: #3b82f6;"></div></div>
                        <span class="value"><?php echo $goalCompletionRate; ?>%</span>
                    </div>
                    <div class="kpi-item">
                        <span class="label">Session Attendance Rate</span>
                        <div class="kpi-bar"><div class="kpi-bar-fill" style="width: <?php echo $sessionAttendanceRate; ?>%; background: #22c55e;"></div></div>
                        <span class="value"><?php echo $sessionAttendanceRate; ?>%</span>
                    </div>
                    <div class="kpi-item">
                        <span class="label">User Satisfaction</span>
                        <div class="kpi-bar"><div class="kpi-bar-fill" style="width: <?php echo $userSatisfaction; ?>%; background: #f59e0b;"></div></div>
                        <span class="value"><?php echo $userSatisfaction; ?>%</span>
                    </div>
                    <div class="kpi-item">
                        <span class="label">Mentor Utilization</span>
                        <div class="kpi-bar"><div class="kpi-bar-fill" style="width: <?php echo $mentorUtilization; ?>%; background: #8b5cf6;"></div></div>
                        <span class="value"><?php echo $mentorUtilization; ?>%</span>
                    </div>
                </div>
            </div>
            
            <!-- System Management -->
            <div class="management-section">
                <h3>System Management</h3>
                <p class="subtitle">Quick access to common administrative tasks</p>
                <div class="management-grid">
                    <a href="registrations.php" class="management-btn" style="<?php echo $pendingRegistrations > 0 ? 'border-color: #ef4444; background: #fef2f2;' : ''; ?>">
                        <ion-icon name="document-text-outline" style="<?php echo $pendingRegistrations > 0 ? 'color: #ef4444;' : ''; ?>"></ion-icon>
                        <span>Registrations <?php if ($pendingRegistrations > 0): ?><span style="background:#ef4444;color:white;padding:2px 6px;border-radius:10px;font-size:11px;margin-left:4px;"><?php echo $pendingRegistrations; ?></span><?php endif; ?></span>
                    </a>
                    <a href="users.php" class="management-btn">
                        <ion-icon name="people-outline"></ion-icon>
                        <span>Manage Users</span>
                    </a>
                    <a href="mentorships.php" class="management-btn">
                        <ion-icon name="git-network-outline"></ion-icon>
                        <span>View Mentorships</span>
                    </a>
                    <a href="reports.php" class="management-btn">
                        <ion-icon name="bar-chart-outline"></ion-icon>
                        <span>Generate Reports</span>
                    </a>
                </div>
            </div>
            
            <div class="sdg-footer">
                Supporting SDG Goal 4<br>
                <a href="#">Quality Education</a>
            </div>
        </main>
    </div>
</body>
</html>
