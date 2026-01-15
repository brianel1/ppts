<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

// Get statistics
$totalFeedback = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM feedback"))['c'];
$avgRating = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg FROM feedback"))['avg'] ?? 4.6;
$respondedFeedback = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM feedback WHERE mentor_response IS NOT NULL"))['c'];
$responseRate = $totalFeedback > 0 ? round(($respondedFeedback / $totalFeedback) * 100) : 0;
$positiveFeedback = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM feedback WHERE rating >= 4"))['c'];
$positiveRate = $totalFeedback > 0 ? round(($positiveFeedback / $totalFeedback) * 100) : 0;

// Get rating distribution
$ratingDist = [];
for ($i = 5; $i >= 1; $i--) {
    $count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM feedback WHERE rating = $i"))['c'];
    $ratingDist[$i] = $count;
}
$maxRating = max($ratingDist) ?: 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Trends - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .page-header { margin-bottom: 24px; }
        .page-header h1 { margin-bottom: 4px; }
        .page-header p { color: #64748b; font-size: 14px; }
        
        .admin-stats .stat-card { background: white; border: 1px solid #e5e7eb; }
        .admin-stats .stat-info h3 { font-size: 28px; }
        .admin-stats .stat-card:nth-child(1) h3 { color: #1e293b; }
        .admin-stats .stat-card:nth-child(2) h3 { color: #f59e0b; }
        .admin-stats .stat-card:nth-child(3) h3 { color: #22c55e; }
        .admin-stats .stat-card:nth-child(4) h3 { color: #22c55e; }
        .admin-stats .stat-icon { width: 40px; height: 40px; }
        .admin-stats .stat-card:nth-child(1) .stat-icon { background: #f1f5f9; color: #64748b; }
        .admin-stats .stat-card:nth-child(2) .stat-icon { background: #fef3c7; color: #f59e0b; }
        .admin-stats .stat-card:nth-child(3) .stat-icon { background: #dcfce7; color: #22c55e; }
        .admin-stats .stat-card:nth-child(4) .stat-icon { background: #dcfce7; color: #22c55e; }
        .star-rating { color: #f59e0b; font-size: 12px; margin-top: 4px; }
        
        .feedback-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }
        .feedback-section h3 { font-size: 16px; margin-bottom: 4px; }
        .feedback-section .subtitle { font-size: 13px; color: #64748b; margin-bottom: 24px; }
        
        .rating-dist-item {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        .rating-dist-item:last-child { margin-bottom: 0; }
        .rating-label {
            width: 30px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .rating-label ion-icon { color: #f59e0b; font-size: 14px; }
        .rating-bar {
            flex: 1;
            height: 12px;
            background: #e5e7eb;
            border-radius: 6px;
            overflow: hidden;
        }
        .rating-bar-fill {
            height: 100%;
            background: #1e293b;
            border-radius: 6px;
        }
        .rating-count {
            width: 80px;
            text-align: right;
            font-size: 13px;
            color: #64748b;
        }
        
        .qualities-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            width: 100%;
        }
        @media (max-width: 1200px) {
            .qualities-grid { grid-template-columns: 1fr; }
        }
        .qualities-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .qualities-card h3 { font-size: 16px; margin-bottom: 4px; }
        .qualities-card.positive h3 { color: #22c55e; }
        .qualities-card.improvement h3 { color: #f59e0b; }
        .qualities-card .subtitle { font-size: 13px; color: #64748b; margin-bottom: 20px; }
        
        .quality-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .quality-item:last-child { border-bottom: none; }
        .quality-tag {
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 13px;
        }
        .positive .quality-tag { background: #dcfce7; color: #15803d; }
        .improvement .quality-tag { background: #fef3c7; color: #b45309; }
        .quality-count { font-size: 13px; color: #64748b; }
        
        .sdg-footer { text-align: center; padding: 20px; color: #64748b; font-size: 13px; }
        .sdg-footer a { color: #3b82f6; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Feedback Trends</h1>
                <p>Analyze student feedback and satisfaction trends</p>
            </div>
            
            <!-- Stats -->
            <div class="stats-grid admin-stats">
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="chatbubbles-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Total Feedback</p>
                        <h3><?php echo $totalFeedback; ?></h3>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="star-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Average Rating</p>
                        <h3><?php echo number_format($avgRating, 1); ?></h3>
                        <div class="star-rating">★★★★★</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="chatbubble-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Response Rate</p>
                        <h3><?php echo $responseRate; ?>%</h3>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="thumbs-up-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Positive Feedback</p>
                        <h3><?php echo $positiveRate; ?>%</h3>
                    </div>
                </div>
            </div>
            
            <!-- Rating Distribution -->
            <div class="feedback-section">
                <h3>Rating Distribution</h3>
                <p class="subtitle">Breakdown of student ratings</p>
                
                <?php foreach ($ratingDist as $rating => $count): 
                    $width = ($count / $maxRating) * 100;
                    $percent = $totalFeedback > 0 ? round(($count / $totalFeedback) * 100) : 0;
                ?>
                <div class="rating-dist-item">
                    <div class="rating-label"><?php echo $rating; ?> <ion-icon name="star"></ion-icon></div>
                    <div class="rating-bar">
                        <div class="rating-bar-fill" style="width: <?php echo $width; ?>%;"></div>
                    </div>
                    <div class="rating-count"><?php echo $count; ?> (<?php echo $percent; ?>%)</div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Qualities Grid -->
            <div class="qualities-grid">
                <div class="qualities-card positive">
                    <h3>Most Appreciated Qualities</h3>
                    <p class="subtitle">Common positive feedback themes</p>
                    
                    <div class="quality-item">
                        <span class="quality-tag">Clear explanations</span>
                        <span class="quality-count">80 mentions</span>
                    </div>
                    <div class="quality-item">
                        <span class="quality-tag">Helpful resources</span>
                        <span class="quality-count">67 mentions</span>
                    </div>
                    <div class="quality-item">
                        <span class="quality-tag">Patient guidance</span>
                        <span class="quality-count">54 mentions</span>
                    </div>
                    <div class="quality-item">
                        <span class="quality-tag">Practical examples</span>
                        <span class="quality-count">43 mentions</span>
                    </div>
                </div>
                
                <div class="qualities-card improvement">
                    <h3>Areas for Improvement</h3>
                    <p class="subtitle">Suggestions from student feedback</p>
                    
                    <div class="quality-item">
                        <span class="quality-tag">More coding practice</span>
                        <span class="quality-count">23 mentions</span>
                    </div>
                    <div class="quality-item">
                        <span class="quality-tag">Additional resources</span>
                        <span class="quality-count">18 mentions</span>
                    </div>
                    <div class="quality-item">
                        <span class="quality-tag">Longer sessions</span>
                        <span class="quality-count">12 mentions</span>
                    </div>
                </div>
            </div>
            
            <div class="sdg-footer">Supporting SDG Goal 4<br><a href="#">Quality Education</a></div>
        </main>
    </div>
</body>
</html>
