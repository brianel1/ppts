<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

// Handle export request
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=system_report_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel UTF-8 support
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Summary Statistics
    fputcsv($output, ['SYSTEM REPORT - ' . date('F d, Y')]);
    fputcsv($output, []);
    fputcsv($output, ['SUMMARY STATISTICS']);
    
    $totalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments"))['c'];
    $totalStudents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students"))['c'];
    $totalMentors = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM mentors"))['c'];
    $activeUsers = $totalStudents + $totalMentors;
    $completedSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status = 'completed'"))['c'];
    $completionRate = $totalSessions > 0 ? round(($completedSessions / $totalSessions) * 100) : 0;
    $avgRating = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg FROM feedback"))['avg'] ?? 4.7;
    
    fputcsv($output, ['Metric', 'Value']);
    fputcsv($output, ['Total Sessions', $totalSessions]);
    fputcsv($output, ['Active Users', $activeUsers]);
    fputcsv($output, ['Total Students', $totalStudents]);
    fputcsv($output, ['Total Mentors', $totalMentors]);
    fputcsv($output, ['Completed Sessions', $completedSessions]);
    fputcsv($output, ['Completion Rate', $completionRate . '%']);
    fputcsv($output, ['Average Rating', number_format($avgRating, 2)]);
    fputcsv($output, []);
    
    // Monthly Performance
    fputcsv($output, ['MONTHLY PERFORMANCE']);
    fputcsv($output, ['Month', 'Sessions', 'Active Users', 'Avg Rating']);
    
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $monthName = date('M Y', strtotime("-$i months"));
        
        $sessions = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT COUNT(*) as c FROM appointments 
            WHERE DATE_FORMAT(appointment_date, '%Y-%m') = '$month'
        "))['c'];
        
        $users = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT COUNT(*) as c FROM students 
            WHERE DATE_FORMAT(created_at, '%Y-%m') <= '$month'
        "))['c'];
        
        $rating = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT AVG(rating) as avg FROM feedback 
            WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'
        "))['avg'] ?? 0;
        
        fputcsv($output, [$monthName, $sessions, $users, round($rating, 2)]);
    }
    fputcsv($output, []);
    
    // Department Performance
    fputcsv($output, ['DEPARTMENT PERFORMANCE']);
    fputcsv($output, ['Department', 'Users', 'Sessions']);
    
    $departments = mysqli_query($conn, "
        SELECT m.department, 
               COUNT(DISTINCT s.id) as user_count,
               COUNT(a.id) as session_count
        FROM mentors m
        LEFT JOIN students s ON s.assigned_mentor_id = m.id
        LEFT JOIN appointments a ON a.mentor_id = m.id
        GROUP BY m.department
        ORDER BY session_count DESC
    ");
    
    while ($dept = mysqli_fetch_assoc($departments)) {
        fputcsv($output, [$dept['department'], $dept['user_count'], $dept['session_count']]);
    }
    
    fclose($output);
    exit();
}

// Get statistics
$totalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments"))['c'];
$totalStudents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students"))['c'];
$totalMentors = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM mentors"))['c'];
$activeUsers = $totalStudents + $totalMentors;
$completedSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status = 'completed'"))['c'];
$completionRate = $totalSessions > 0 ? round(($completedSessions / $totalSessions) * 100) : 0;
$avgRating = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg FROM feedback"))['avg'] ?? 4.7;

// Get monthly performance data
$monthlyData = [];
for ($i = 2; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M Y', strtotime("-$i months"));
    
    $sessions = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT COUNT(*) as c FROM appointments 
        WHERE DATE_FORMAT(appointment_date, '%Y-%m') = '$month'
    "))['c'];
    
    $users = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT COUNT(*) as c FROM students 
        WHERE DATE_FORMAT(created_at, '%Y-%m') <= '$month'
    "))['c'];
    
    $rating = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT AVG(rating) as avg FROM feedback 
        WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'
    "))['avg'] ?? 4.5;
    
    $monthlyData[] = [
        'month' => $monthName,
        'sessions' => $sessions,
        'users' => $users,
        'rating' => round($rating, 1)
    ];
}

// Get department performance
$departments = mysqli_query($conn, "
    SELECT m.department, 
           COUNT(DISTINCT s.id) as user_count,
           COUNT(a.id) as session_count
    FROM mentors m
    LEFT JOIN students s ON s.assigned_mentor_id = m.id
    LEFT JOIN appointments a ON a.mentor_id = m.id
    GROUP BY m.department
    ORDER BY session_count DESC
    LIMIT 3
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
        .page-header .page-title h1 { margin-bottom: 4px; }
        .page-header .page-title p { color: #64748b; font-size: 14px; }
        
        .admin-stats .stat-card { background: white; border: 1px solid #e5e7eb; }
        .admin-stats .stat-info h3 { font-size: 28px; }
        .admin-stats .stat-card:nth-child(1) h3 { color: #1e293b; }
        .admin-stats .stat-card:nth-child(2) h3 { color: #22c55e; }
        .admin-stats .stat-card:nth-child(3) h3 { color: #22c55e; }
        .admin-stats .stat-card:nth-child(4) h3 { color: #f59e0b; }
        .admin-stats .stat-icon { width: 40px; height: 40px; }
        .admin-stats .stat-card:nth-child(1) .stat-icon { background: #f1f5f9; color: #64748b; }
        .admin-stats .stat-card:nth-child(2) .stat-icon { background: #dcfce7; color: #22c55e; }
        .admin-stats .stat-card:nth-child(3) .stat-icon { background: #dcfce7; color: #22c55e; }
        .admin-stats .stat-card:nth-child(4) .stat-icon { background: #fef3c7; color: #f59e0b; }
        
        .report-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }
        .report-section h3 { font-size: 16px; margin-bottom: 4px; display: flex; align-items: center; gap: 8px; }
        .report-section .subtitle { font-size: 13px; color: #64748b; margin-bottom: 24px; }
        
        .monthly-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .monthly-item:last-child { border-bottom: none; }
        .monthly-info h4 { font-size: 14px; margin-bottom: 4px; }
        .monthly-info span { font-size: 13px; color: #64748b; }
        .monthly-rating { font-size: 18px; font-weight: 600; color: #f59e0b; }
        .monthly-rating small { font-size: 12px; color: #9ca3af; font-weight: 400; display: block; }
        
        .dept-item {
            margin-bottom: 20px;
        }
        .dept-item:last-child { margin-bottom: 0; }
        .dept-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .dept-header h4 { font-size: 14px; }
        .dept-header span { font-size: 13px; color: #64748b; }
        .dept-bar {
            height: 10px;
            background: #e5e7eb;
            border-radius: 5px;
            overflow: hidden;
        }
        .dept-bar-fill {
            height: 100%;
            background: #1e293b;
            border-radius: 5px;
        }
        
        .sdg-footer { text-align: center; padding: 20px; color: #64748b; font-size: 13px; }
        .sdg-footer a { color: #3b82f6; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="page-title">
                    <h1>Reports & Analytics</h1>
                    <p>System performance insights and metrics</p>
                </div>
                <a href="?export=csv" class="btn btn-primary">
                    <ion-icon name="download-outline"></ion-icon> Export Report
                </a>
            </div>
            
            <!-- Stats -->
            <div class="stats-grid admin-stats">
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="calendar-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Total Sessions</p>
                        <h3><?php echo $totalSessions; ?></h3>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="people-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Active Users</p>
                        <h3><?php echo $activeUsers; ?></h3>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="trending-up-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Completion Rate</p>
                        <h3><?php echo $completionRate; ?>%</h3>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="star-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Avg Rating</p>
                        <h3><?php echo number_format($avgRating, 1); ?></h3>
                    </div>
                </div>
            </div>
            
            <!-- Monthly Performance -->
            <div class="report-section">
                <h3><ion-icon name="bar-chart-outline"></ion-icon> Monthly Performance</h3>
                <p class="subtitle">Session and user activity trends</p>
                
                <?php foreach ($monthlyData as $data): ?>
                <div class="monthly-item">
                    <div class="monthly-info">
                        <h4><?php echo $data['month']; ?></h4>
                        <span><?php echo $data['sessions']; ?> sessions · <?php echo $data['users']; ?> active users</span>
                    </div>
                    <div class="monthly-rating">
                        <?php echo $data['rating']; ?>
                        <small>avg rating</small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Department Performance -->
            <div class="report-section">
                <h3>Department Performance</h3>
                <p class="subtitle">Activity breakdown by department</p>
                
                <?php 
                $maxSessions = 1;
                $deptData = [];
                while ($dept = mysqli_fetch_assoc($departments)) {
                    $deptData[] = $dept;
                    if ($dept['session_count'] > $maxSessions) $maxSessions = $dept['session_count'];
                }
                foreach ($deptData as $dept): 
                    $width = ($dept['session_count'] / $maxSessions) * 100;
                ?>
                <div class="dept-item">
                    <div class="dept-header">
                        <h4><?php echo htmlspecialchars($dept['department']); ?></h4>
                        <span><?php echo $dept['user_count']; ?> users · <?php echo $dept['session_count']; ?> sessions</span>
                    </div>
                    <div class="dept-bar">
                        <div class="dept-bar-fill" style="width: <?php echo $width; ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($deptData)): ?>
                <p style="text-align: center; color: #64748b; padding: 20px;">No department data available</p>
                <?php endif; ?>
            </div>
            
            <div class="sdg-footer">Supporting SDG Goal 4<br><a href="#">Quality Education</a></div>
        </main>
    </div>
</body>
</html>
