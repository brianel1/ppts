<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['mentor']);

$mentor_id = $_SESSION['user_id'];

// Get mentor info
$mentor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mentors WHERE id = $mentor_id"));

// Get statistics
$totalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND status = 'completed'"))['c'];
$activeMentees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students WHERE assigned_mentor_id = $mentor_id"))['c'];
$avgRating = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg FROM feedback WHERE mentor_id = $mentor_id"))['avg'] ?? 4.8;
$completedCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND status = 'completed'"))['c'];
$totalCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id"))['c'];
$successRate = $totalCount > 0 ? round(($completedCount / $totalCount) * 100) : 0;

// Get monthly performance data (last 6 months)
$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M', strtotime("-$i months"));
    
    $sessions = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT COUNT(*) as count FROM appointments 
        WHERE mentor_id = $mentor_id AND status = 'completed' 
        AND DATE_FORMAT(appointment_date, '%Y-%m') = '$month'
    "))['count'];
    
    $monthlyData[] = ['month' => $monthName, 'sessions' => $sessions];
}

// Get rating trend data
$ratingData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $monthName = date('M', strtotime("-$i months"));
    
    $rating = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT AVG(rating) as avg FROM feedback 
        WHERE mentor_id = $mentor_id 
        AND DATE_FORMAT(created_at, '%Y-%m') = '$month'
    "))['avg'] ?? 4.5;
    
    $ratingData[] = ['month' => $monthName, 'rating' => round($rating, 2)];
}

// Get session types distribution
$careerSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND purpose LIKE '%Career%'"))['c'];
$technicalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND purpose LIKE '%Technical%'"))['c'];
$projectSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND purpose LIKE '%Project%'"))['c'];
$otherSessions = $totalSessions - $careerSessions - $technicalSessions - $projectSessions;
if ($otherSessions < 0) $otherSessions = 0;

// Get mentee progress
$mentees = mysqli_query($conn, "
    SELECT s.name, 
           (SELECT AVG(progress) FROM goals WHERE student_id = s.id) as avg_progress
    FROM students s 
    WHERE s.assigned_mentor_id = $mentor_id
    ORDER BY avg_progress DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .performance-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .colored-stats .stat-card {
            border: none;
            background: white;
            position: relative;
        }
        .colored-stats .stat-info h3 {
            font-size: 28px;
        }
        .colored-stats .stat-card:nth-child(1) h3 { color: #3b82f6; }
        .colored-stats .stat-card:nth-child(2) h3 { color: #22c55e; }
        .colored-stats .stat-card:nth-child(3) h3 { color: #f59e0b; }
        .colored-stats .stat-card:nth-child(4) h3 { color: #8b5cf6; }
        .colored-stats .stat-icon {
            width: 44px;
            height: 44px;
        }
        .colored-stats .stat-card:nth-child(1) .stat-icon { background: #dbeafe; color: #3b82f6; }
        .colored-stats .stat-card:nth-child(2) .stat-icon { background: #dcfce7; color: #22c55e; }
        .colored-stats .stat-card:nth-child(3) .stat-icon { background: #fef3c7; color: #f59e0b; }
        .colored-stats .stat-card:nth-child(4) .stat-icon { background: #ede9fe; color: #8b5cf6; }
        .stat-trend {
            font-size: 12px;
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .stat-trend.positive { color: #22c55e; }
        .stat-trend.negative { color: #ef4444; }
        
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
            width: 100%;
        }
        @media (max-width: 1200px) {
            .charts-grid { grid-template-columns: 1fr; }
        }
        .chart-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
            width: 100%;
            overflow: hidden;
        }
        .chart-card h3 {
            font-size: 16px;
            margin-bottom: 20px;
        }
        .chart-container {
            position: relative;
            height: 280px;
            width: 100%;
        }
        .pie-chart-container {
            position: relative;
            height: 220px;
            width: 100%;
        }
        
        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
            width: 100%;
        }
        @media (max-width: 1200px) {
            .bottom-grid { grid-template-columns: 1fr; }
        }
        .progress-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .progress-card h3 {
            font-size: 16px;
            margin-bottom: 20px;
        }
        .mentee-progress-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .mentee-progress-item:last-child { border-bottom: none; }
        .mentee-name {
            width: 120px;
            font-size: 14px;
            color: #1e293b;
        }
        .progress-bar-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .progress-bar-bg {
            flex: 1;
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }
        .progress-bar-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s;
        }
        .progress-percent {
            width: 40px;
            font-size: 13px;
            color: #64748b;
            text-align: right;
        }
        
        .achievements-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .achievements-card h3 {
            font-size: 16px;
            margin-bottom: 20px;
        }
        .achievement-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .achievement-item:last-child { border-bottom: none; }
        .achievement-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        .achievement-icon.gold { background: #fef3c7; color: #f59e0b; }
        .achievement-icon.blue { background: #dbeafe; color: #3b82f6; }
        .achievement-icon.green { background: #dcfce7; color: #22c55e; }
        .achievement-icon.purple { background: #ede9fe; color: #8b5cf6; }
        .achievement-info h4 { font-size: 14px; margin-bottom: 2px; }
        .achievement-info span { font-size: 12px; color: #64748b; }
        
        .insights-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
            width: 100%;
        }
        @media (max-width: 1200px) {
            .insights-grid { grid-template-columns: 1fr; }
        }
        .insight-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .insight-card h3 {
            font-size: 16px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .insight-card h3 ion-icon { font-size: 20px; }
        .insight-card.strengths h3 { color: #22c55e; }
        .insight-card.growth h3 { color: #f59e0b; }
        .insight-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .insight-list li {
            padding: 10px 0;
            font-size: 14px;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .insight-list li:last-child { border-bottom: none; }
        .insight-list li ion-icon { font-size: 18px; }
        .insight-card.strengths .insight-list li ion-icon { color: #22c55e; }
        .insight-card.growth .insight-list li ion-icon { color: #f59e0b; }
        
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
        <?php include '../includes/mentor_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="performance-header">
                <div class="page-title">
                    <h1>Performance Analytics</h1>
                    <p>Track your mentoring performance and impact</p>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid colored-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="calendar-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Total Sessions</p>
                        <h3><?php echo $totalSessions; ?></h3>
                        <p class="stat-trend positive"><ion-icon name="trending-up-outline"></ion-icon> +12%</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="people-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Active Mentees</p>
                        <h3><?php echo $activeMentees; ?></h3>
                        <p class="stat-trend positive"><ion-icon name="trending-up-outline"></ion-icon> +2</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="star-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Average Rating</p>
                        <h3><?php echo number_format($avgRating, 1); ?></h3>
                        <p class="stat-trend positive"><ion-icon name="trending-up-outline"></ion-icon> +0.3</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="checkmark-circle-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Success Rate</p>
                        <h3><?php echo $successRate; ?>%</h3>
                        <p class="stat-trend positive"><ion-icon name="trending-up-outline"></ion-icon> +5%</p>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>Monthly Performance</h3>
                    <div class="chart-container">
                        <canvas id="performanceChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h3>Session Types Distribution</h3>
                    <div class="pie-chart-container">
                        <canvas id="sessionTypesChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Rating Trend -->
            <div class="chart-card" style="margin-bottom: 24px;">
                <h3>Rating Trend</h3>
                <div class="chart-container">
                    <canvas id="ratingChart"></canvas>
                </div>
            </div>
            
            <!-- Bottom Grid -->
            <div class="bottom-grid">
                <!-- Mentee Progress -->
                <div class="progress-card">
                    <h3>Mentee Progress Overview</h3>
                    <?php if (mysqli_num_rows($mentees) > 0): ?>
                        <?php while ($mentee = mysqli_fetch_assoc($mentees)): 
                            $progress = round($mentee['avg_progress'] ?? 0);
                            $color = $progress >= 70 ? '#22c55e' : ($progress >= 40 ? '#f59e0b' : '#ef4444');
                        ?>
                        <div class="mentee-progress-item">
                            <span class="mentee-name"><?php echo htmlspecialchars($mentee['name']); ?></span>
                            <div class="progress-bar-wrapper">
                                <div class="progress-bar-bg">
                                    <div class="progress-bar-fill" style="width: <?php echo $progress; ?>%; background: <?php echo $color; ?>;"></div>
                                </div>
                                <span class="progress-percent"><?php echo $progress; ?>%</span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="color: #64748b; text-align: center; padding: 20px;">No mentees assigned yet</p>
                    <?php endif; ?>
                </div>
                
                <!-- Achievements -->
                <div class="achievements-card">
                    <h3>Achievements & Recognition</h3>
                    <div class="achievement-item">
                        <div class="achievement-icon gold">
                            <ion-icon name="trophy-outline"></ion-icon>
                        </div>
                        <div class="achievement-info">
                            <h4>Top Mentor Award</h4>
                            <span>Highest rated mentor this semester</span>
                        </div>
                    </div>
                    <div class="achievement-item">
                        <div class="achievement-icon blue">
                            <ion-icon name="ribbon-outline"></ion-icon>
                        </div>
                        <div class="achievement-info">
                            <h4>100 Sessions Milestone</h4>
                            <span>Completed 100+ mentoring sessions</span>
                        </div>
                    </div>
                    <div class="achievement-item">
                        <div class="achievement-icon green">
                            <ion-icon name="star-outline"></ion-icon>
                        </div>
                        <div class="achievement-info">
                            <h4>5-Star Excellence</h4>
                            <span>Maintained 5-star rating for 3 months</span>
                        </div>
                    </div>
                    <div class="achievement-item">
                        <div class="achievement-icon purple">
                            <ion-icon name="heart-outline"></ion-icon>
                        </div>
                        <div class="achievement-info">
                            <h4>Student Favorite</h4>
                            <span>Most requested mentor</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Performance Insights -->
            <div class="insights-grid">
                <div class="insight-card strengths">
                    <h3><ion-icon name="checkmark-circle-outline"></ion-icon> Strengths</h3>
                    <ul class="insight-list">
                        <li><ion-icon name="checkmark-outline"></ion-icon> Excellent communication skills</li>
                        <li><ion-icon name="checkmark-outline"></ion-icon> Consistent session attendance</li>
                        <li><ion-icon name="checkmark-outline"></ion-icon> High student satisfaction rate</li>
                        <li><ion-icon name="checkmark-outline"></ion-icon> Effective goal-setting guidance</li>
                    </ul>
                </div>
                
                <div class="insight-card growth">
                    <h3><ion-icon name="trending-up-outline"></ion-icon> Areas for Growth</h3>
                    <ul class="insight-list">
                        <li><ion-icon name="arrow-forward-outline"></ion-icon> Increase session frequency</li>
                        <li><ion-icon name="arrow-forward-outline"></ion-icon> Expand technical mentoring topics</li>
                        <li><ion-icon name="arrow-forward-outline"></ion-icon> More follow-up on student goals</li>
                        <li><ion-icon name="arrow-forward-outline"></ion-icon> Diversify mentoring approaches</li>
                    </ul>
                </div>
            </div>
            
            <div class="sdg-footer">
                Supporting SDG Goal 4<br>
                <a href="#">Quality Education</a>
            </div>
        </main>
    </div>
    
    <script>
        // Monthly Performance Chart
        const perfCtx = document.getElementById('performanceChart').getContext('2d');
        new Chart(perfCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($monthlyData, 'month')); ?>,
                datasets: [{
                    label: 'Sessions Completed',
                    data: <?php echo json_encode(array_column($monthlyData, 'sessions')); ?>,
                    backgroundColor: '#3b82f6',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
        
        // Session Types Pie Chart
        const pieCtx = document.getElementById('sessionTypesChart').getContext('2d');
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: ['Career Guidance', 'Technical', 'Project Review', 'Other'],
                datasets: [{
                    data: [<?php echo $careerSessions; ?>, <?php echo $technicalSessions; ?>, <?php echo $projectSessions; ?>, <?php echo $otherSessions; ?>],
                    backgroundColor: ['#3b82f6', '#22c55e', '#f59e0b', '#8b5cf6'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true } }
                },
                cutout: '60%'
            }
        });
        
        // Rating Trend Chart
        const ratingCtx = document.getElementById('ratingChart').getContext('2d');
        new Chart(ratingCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($ratingData, 'month')); ?>,
                datasets: [{
                    label: 'Rating',
                    data: <?php echo json_encode(array_column($ratingData, 'rating')); ?>,
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245, 158, 11, 0.1)',
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#f59e0b',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { min: 3, max: 5, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    </script>
</body>
</html>
