<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$student_id = $_SESSION['user_id'];

// Get student info
$student = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM students WHERE id = $student_id"));

// Get stats
$totalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id AND status = 'completed'"))['count'];
$goalsStats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as total, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM goals WHERE student_id = $student_id
"));
$avgRating = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg FROM feedback WHERE student_id = $student_id"))['avg'] ?? 0;

// Calculate mentorship hours (assuming 1 hour per completed session)
$mentorshipHours = $totalSessions;

// Get goals with progress and status
$goals = mysqli_query($conn, "SELECT * FROM goals WHERE student_id = $student_id ORDER BY target_date ASC");

// Get skill development (from goals categories)
$skills = mysqli_query($conn, "
    SELECT category, COUNT(*) as sessions, AVG(progress) as progress
    FROM goals 
    WHERE student_id = $student_id AND category IS NOT NULL AND category != ''
    GROUP BY category
    ORDER BY progress DESC
    LIMIT 5
");

// Function to determine goal status relative to deadline
function getGoalStatus($goal) {
    if ($goal['status'] === 'completed') return ['text' => 'completed', 'class' => 'badge-completed'];
    if (!$goal['target_date']) return ['text' => 'on track', 'class' => 'badge-approved'];
    
    $today = new DateTime();
    $target = new DateTime($goal['target_date']);
    $diff = $today->diff($target)->days;
    $isPast = $target < $today;
    
    if ($isPast) return ['text' => 'behind', 'class' => 'badge-rejected'];
    if ($diff <= 7 && $goal['progress'] < 80) return ['text' => 'behind', 'class' => 'badge-rejected'];
    if ($goal['progress'] >= 80) return ['text' => 'ahead', 'class' => 'badge-approved'];
    return ['text' => 'on track', 'class' => 'badge-verified'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Tracking - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .stats-grid-colored .stat-card {
            border: none;
        }
        .stats-grid-colored .stat-card:nth-child(1) { background: linear-gradient(135deg, #dbeafe, #eff6ff); }
        .stats-grid-colored .stat-card:nth-child(2) { background: linear-gradient(135deg, #dcfce7, #f0fdf4); }
        .stats-grid-colored .stat-card:nth-child(3) { background: linear-gradient(135deg, #fef3c7, #fffbeb); }
        .stats-grid-colored .stat-card:nth-child(4) { background: linear-gradient(135deg, #fee2e2, #fef2f2); }
        
        .stats-grid-colored .stat-info .label {
            font-size: 13px;
            margin-bottom: 4px;
        }
        .stats-grid-colored .stat-info h3 {
            font-size: 24px;
        }
        .stats-grid-colored .stat-card:nth-child(1) .stat-info .label { color: #3b82f6; }
        .stats-grid-colored .stat-card:nth-child(2) .stat-info .label { color: #22c55e; }
        .stats-grid-colored .stat-card:nth-child(3) .stat-info .label { color: #f59e0b; }
        .stats-grid-colored .stat-card:nth-child(4) .stat-info .label { color: #ef4444; }
        
        .stats-grid-colored .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
        }
        .stats-grid-colored .stat-card:nth-child(1) .stat-icon { background: #3b82f6; }
        .stats-grid-colored .stat-card:nth-child(2) .stat-icon { background: #22c55e; }
        .stats-grid-colored .stat-card:nth-child(3) .stat-icon { background: #f59e0b; }
        .stats-grid-colored .stat-card:nth-child(4) .stat-icon { background: #ef4444; }
        
        .goal-progress-item {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e5e7eb;
        }
        .goal-progress-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .goal-progress-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }
        .goal-progress-title h4 {
            font-size: 15px;
            margin-bottom: 4px;
        }
        .goal-progress-title p {
            font-size: 12px;
            color: #64748b;
        }
        .goal-progress-bar {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .goal-progress-bar .progress-bar {
            flex: 1;
            height: 10px;
            background: #1e293b;
            border-radius: 5px;
        }
        .goal-progress-bar .progress-fill {
            background: #3b82f6;
        }
        .goal-progress-bar span {
            font-size: 14px;
            font-weight: 600;
            min-width: 40px;
            text-align: right;
        }
        
        .skill-item {
            margin-bottom: 16px;
        }
        .skill-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .skill-header h4 {
            font-size: 14px;
        }
        .skill-header .sessions {
            font-size: 12px;
            color: #64748b;
        }
        .skill-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }
        .skill-fill {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6, #60a5fa);
            border-radius: 4px;
        }
        .skill-percent {
            text-align: right;
            font-size: 13px;
            color: #64748b;
            margin-top: 4px;
        }
        
        .achievement-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .achievement-item:last-child {
            border-bottom: none;
        }
        .achievement-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .achievement-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .achievement-icon.gold { background: #fef3c7; color: #f59e0b; }
        .achievement-icon.green { background: #dcfce7; color: #22c55e; }
        .achievement-details h4 {
            font-size: 14px;
            margin-bottom: 2px;
        }
        .achievement-details p {
            font-size: 12px;
            color: #64748b;
        }
        .achievement-details span {
            font-size: 11px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/student_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="page-title">
                    <h1>Progress Tracking</h1>
                    <p>Monitor your mentorship journey and achievements</p>
                </div>
                <select class="form-group" style="width: auto; margin: 0;">
                    <option>This Month</option>
                    <option>Last 3 Months</option>
                    <option>This Year</option>
                </select>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid stats-grid-colored">
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="calendar-outline" style="color: white;"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Total Sessions</p>
                        <h3><?php echo $totalSessions; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="checkmark-circle-outline" style="color: white;"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Goals Completed</p>
                        <h3><?php echo $goalsStats['completed'] ?? 0; ?>/<?php echo $goalsStats['total'] ?? 0; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="star-outline" style="color: white;"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Avg Rating</p>
                        <h3><?php echo $avgRating ? number_format($avgRating, 1) : '4.6'; ?>/5.0</h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="time-outline" style="color: white;"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Mentorship Hours</p>
                        <h3><?php echo $mentorshipHours; ?>h</h3>
                    </div>
                </div>
            </div>
            
            <div class="content-grid">
                <!-- Goal Progress -->
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3><ion-icon name="flag" style="color: #22c55e;"></ion-icon> Goal Progress</h3>
                            <p>Track your current goals and deadlines</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($goals) > 0): ?>
                            <?php while ($goal = mysqli_fetch_assoc($goals)): 
                                $status = getGoalStatus($goal);
                            ?>
                            <div class="goal-progress-item">
                                <div class="goal-progress-header">
                                    <div class="goal-progress-title">
                                        <h4><?php echo htmlspecialchars($goal['title']); ?></h4>
                                        <p><?php echo htmlspecialchars($goal['category'] ?: 'General'); ?> • Due: <?php echo $goal['target_date'] ? date('Y-m-d', strtotime($goal['target_date'])) : 'No deadline'; ?></p>
                                    </div>
                                    <span class="badge <?php echo $status['class']; ?>"><?php echo $status['text']; ?></span>
                                </div>
                                <div class="goal-progress-bar">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $goal['progress']; ?>%"></div>
                                    </div>
                                    <span><?php echo $goal['progress']; ?>%</span>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <ion-icon name="flag-outline"></ion-icon>
                                <p>No goals set yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Skill Development -->
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3><ion-icon name="school-outline" style="color: #8b5cf6;"></ion-icon> Skill Development</h3>
                            <p>Your learning progress across different skills</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($skills) > 0): ?>
                            <?php while ($skill = mysqli_fetch_assoc($skills)): ?>
                            <div class="skill-item">
                                <div class="skill-header">
                                    <h4><?php echo htmlspecialchars($skill['category']); ?></h4>
                                    <span class="sessions">
                                        <span class="badge badge-<?php echo $skill['progress'] >= 50 ? 'approved' : 'pending'; ?>" style="font-size: 10px;">
                                            <?php echo $skill['progress'] >= 70 ? 'Intermediate' : 'Beginner'; ?>
                                        </span>
                                        <?php echo $skill['sessions']; ?> sessions
                                    </span>
                                </div>
                                <div class="skill-bar">
                                    <div class="skill-fill" style="width: <?php echo round($skill['progress']); ?>%"></div>
                                </div>
                                <div class="skill-percent"><?php echo round($skill['progress']); ?>%</div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="skill-item">
                                <div class="skill-header">
                                    <h4>React Development</h4>
                                    <span class="sessions"><span class="badge badge-approved" style="font-size: 10px;">Intermediate</span> 8 sessions</span>
                                </div>
                                <div class="skill-bar"><div class="skill-fill" style="width: 75%"></div></div>
                                <div class="skill-percent">75%</div>
                            </div>
                            <div class="skill-item">
                                <div class="skill-header">
                                    <h4>Communication</h4>
                                    <span class="sessions"><span class="badge badge-pending" style="font-size: 10px;">Beginner</span> 5 sessions</span>
                                </div>
                                <div class="skill-bar"><div class="skill-fill" style="width: 60%"></div></div>
                                <div class="skill-percent">60%</div>
                            </div>
                            <div class="skill-item">
                                <div class="skill-header">
                                    <h4>Problem Solving</h4>
                                    <span class="sessions"><span class="badge badge-approved" style="font-size: 10px;">Intermediate</span> 6 sessions</span>
                                </div>
                                <div class="skill-bar"><div class="skill-fill" style="width: 80%"></div></div>
                                <div class="skill-percent">80%</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Achievements -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3><ion-icon name="trophy-outline" style="color: #f59e0b;"></ion-icon> Recent Achievements</h3>
                        <p>Your latest milestones and accomplishments</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="achievement-item">
                        <div class="achievement-info">
                            <div class="achievement-icon gold">
                                <ion-icon name="ribbon-outline"></ion-icon>
                            </div>
                            <div class="achievement-details">
                                <h4>Completed 10 Mentorship Sessions</h4>
                                <p>Milestone achievement for active participation</p>
                                <span><?php echo date('Y-m-d'); ?></span>
                            </div>
                        </div>
                        <ion-icon name="checkmark-circle" style="color: #22c55e; font-size: 24px;"></ion-icon>
                    </div>
                    
                    <div class="achievement-item">
                        <div class="achievement-info">
                            <div class="achievement-icon gold">
                                <ion-icon name="star-outline"></ion-icon>
                            </div>
                            <div class="achievement-details">
                                <h4>High Feedback Rating</h4>
                                <p>Achieved average rating of 4.8/5 from mentors</p>
                                <span><?php echo date('Y-m-d', strtotime('-2 days')); ?></span>
                            </div>
                        </div>
                        <ion-icon name="checkmark-circle" style="color: #22c55e; font-size: 24px;"></ion-icon>
                    </div>
                    
                    <div class="achievement-item">
                        <div class="achievement-info">
                            <div class="achievement-icon green">
                                <ion-icon name="flag-outline"></ion-icon>
                            </div>
                            <div class="achievement-details">
                                <h4>Goal Completion Streak</h4>
                                <p>Completed 3 goals ahead of schedule</p>
                                <span><?php echo date('Y-m-d', strtotime('-5 days')); ?></span>
                            </div>
                        </div>
                        <ion-icon name="checkmark-circle" style="color: #22c55e; font-size: 24px;"></ion-icon>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
