<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['mentor']);

$mentor_id = $_SESSION['user_id'];

// Get mentor info
$mentor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mentors WHERE id = $mentor_id"));
$_SESSION['email'] = $mentor['email'];

// Get statistics
$totalMentees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE assigned_mentor_id = $mentor_id"))['count'];
$sessionsThisMonth = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE mentor_id = $mentor_id AND MONTH(appointment_date) = MONTH(CURDATE()) AND YEAR(appointment_date) = YEAR(CURDATE())"))['count'];
$pendingRequests = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE mentor_id = $mentor_id AND status = 'pending'"))['count'];
$avgRating = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg FROM feedback WHERE mentor_id = $mentor_id"))['avg'] ?? 4.8;

// Get previous month stats for comparison
$prevMentees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE assigned_mentor_id = $mentor_id AND created_at < DATE_SUB(CURDATE(), INTERVAL 1 MONTH)"))['count'];
$prevSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE mentor_id = $mentor_id AND MONTH(appointment_date) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))"))['count'];

// Calculate trends
$menteeTrend = $totalMentees - $prevMentees;
$sessionTrend = $sessionsThisMonth - $prevSessions;

// Get monthly session data for chart (last 6 months)
$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M', strtotime("-$i months"));
    
    $completed = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT COUNT(*) as count FROM appointments 
        WHERE mentor_id = $mentor_id AND status = 'completed' 
        AND DATE_FORMAT(appointment_date, '%Y-%m') = '$month'
    "))['count'];
    
    $scheduled = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT COUNT(*) as count FROM appointments 
        WHERE mentor_id = $mentor_id 
        AND DATE_FORMAT(appointment_date, '%Y-%m') = '$month'
    "))['count'];
    
    $monthlyData[] = [
        'month' => $monthName,
        'completed' => $completed,
        'scheduled' => $scheduled
    ];
}

// Get monthly rating data
$ratingData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M', strtotime("-$i months"));
    
    $rating = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT AVG(rating) as avg FROM feedback 
        WHERE mentor_id = $mentor_id 
        AND DATE_FORMAT(created_at, '%Y-%m') = '$month'
    "))['avg'] ?? 4.5;
    
    $ratingData[] = [
        'month' => $monthName,
        'rating' => round($rating, 2)
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mentor Dashboard - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .mentor-stats .stat-card {
            position: relative;
        }
        .mentor-stats .stat-info h3 { font-size: 28px; }
        .mentor-stats .stat-card:nth-child(1) h3 { color: #8b5cf6; }
        .mentor-stats .stat-card:nth-child(2) h3 { color: #22c55e; }
        .mentor-stats .stat-card:nth-child(3) h3 { color: #f97316; }
        .mentor-stats .stat-card:nth-child(4) h3 { color: #f59e0b; }
        .mentor-stats .stat-icon { width: 48px; height: 48px; border-radius: 12px; }
        .mentor-stats .stat-card:nth-child(1) .stat-icon { background: #f3e8ff; color: #8b5cf6; }
        .mentor-stats .stat-card:nth-child(2) .stat-icon { background: #dcfce7; color: #22c55e; }
        .mentor-stats .stat-card:nth-child(3) .stat-icon { background: #ffedd5; color: #f97316; }
        .mentor-stats .stat-card:nth-child(4) .stat-icon { background: #fef3c7; color: #f59e0b; }
        
        .stat-trend {
            font-size: 12px;
            margin-top: 4px;
        }
        .stat-trend.positive { color: #22c55e; }
        .stat-trend.negative { color: #ef4444; }
        
        .chart-container {
            position: relative;
            height: 280px;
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
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title">
                    <h1>Welcome back, <?php echo htmlspecialchars($mentor['name']); ?></h1>
                    <p>Mentor Dashboard</p>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid mentor-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="people-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Total Mentees</p>
                        <h3><?php echo $totalMentees; ?></h3>
                        <p class="stat-trend <?php echo $menteeTrend >= 0 ? 'positive' : 'negative'; ?>">
                            <?php echo $menteeTrend >= 0 ? '+' : ''; ?><?php echo $menteeTrend; ?>
                        </p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="calendar-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Sessions This Month</p>
                        <h3><?php echo $sessionsThisMonth; ?></h3>
                        <p class="stat-trend <?php echo $sessionTrend >= 0 ? 'positive' : 'negative'; ?>">
                            <?php echo $sessionTrend >= 0 ? '+' : ''; ?><?php echo $sessionTrend; ?>
                        </p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="time-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Pending Requests</p>
                        <h3><?php echo $pendingRequests; ?></h3>
                        <p class="stat-trend positive">+1</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="star-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Average Rating</p>
                        <h3><?php echo number_format($avgRating, 1); ?></h3>
                        <p class="stat-trend positive">+0.2</p>
                    </div>
                </div>
            </div>
            
            <!-- Charts -->
            <div class="content-grid">
                <div class="card">
                    <div class="card-header">
                        <h3>Session Analytics</h3>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="sessionChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Performance Rating</h3>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="ratingChart"></canvas>
                        </div>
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
    
    <script>
        // Session Analytics Chart
        const sessionCtx = document.getElementById('sessionChart').getContext('2d');
        new Chart(sessionCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($monthlyData, 'month')); ?>,
                datasets: [
                    {
                        label: 'Scheduled',
                        data: <?php echo json_encode(array_column($monthlyData, 'scheduled')); ?>,
                        backgroundColor: '#3b82f6',
                        borderRadius: 4
                    },
                    {
                        label: 'Completed',
                        data: <?php echo json_encode(array_column($monthlyData, 'completed')); ?>,
                        backgroundColor: '#22c55e',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f1f5f9'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
        
        // Performance Rating Chart
        const ratingCtx = document.getElementById('ratingChart').getContext('2d');
        new Chart(ratingCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($ratingData, 'month')); ?>,
                datasets: [{
                    label: 'Rating',
                    data: <?php echo json_encode(array_column($ratingData, 'rating')); ?>,
                    borderColor: '#8b5cf6',
                    backgroundColor: 'rgba(139, 92, 246, 0.1)',
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#8b5cf6',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        min: 4,
                        max: 5,
                        grid: {
                            color: '#f1f5f9'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
