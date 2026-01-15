<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['mentor']);

$mentor_id = $_SESSION['user_id'];

// Get statistics
$totalMentees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE assigned_mentor_id = $mentor_id"))['count'];
$activeMentees = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE assigned_mentor_id = $mentor_id"))['count']; // All are active for now
$avgProgress = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT AVG(g.progress) as avg FROM goals g 
    JOIN students s ON g.student_id = s.id 
    WHERE s.assigned_mentor_id = $mentor_id
"))['avg'] ?? 0;
$totalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM appointments WHERE mentor_id = $mentor_id"))['count'];

// Get sorting and search parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$whereClause = "WHERE s.assigned_mentor_id = $mentor_id";
if ($search) {
    $whereClause .= " AND (s.name LIKE '%$search%' OR s.program LIKE '%$search%')";
}

// Get mentees with their progress
$mentees = mysqli_query($conn, "
    SELECT s.*, 
           (SELECT AVG(progress) FROM goals WHERE student_id = s.id) as avg_progress,
           (SELECT COUNT(*) FROM appointments WHERE student_id = s.id AND status = 'completed') as session_count,
           (SELECT MAX(appointment_date) FROM appointments WHERE student_id = s.id) as last_session,
           (SELECT COUNT(*) FROM portfolio WHERE student_id = s.id) as portfolio_count,
           (SELECT COUNT(*) FROM portfolio WHERE student_id = s.id AND status = 'Verified') as verified_count
    FROM students s 
    $whereClause
    ORDER BY s.name
");

// Function to get initials
function getInitials($name) {
    $parts = explode(' ', $name);
    $initials = '';
    foreach ($parts as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    return substr($initials, 0, 2);
}

// Function to get portfolio status
function getPortfolioStatus($total, $verified) {
    if ($total == 0) return ['text' => 'Not Started', 'class' => 'badge-rejected'];
    if ($verified == $total) return ['text' => 'Complete', 'class' => 'badge-approved'];
    return ['text' => 'In Progress', 'class' => 'badge-pending'];
}

// Avatar colors
$colors = ['#3b82f6', '#22c55e', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Mentees - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .mentees-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .mentees-count {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #64748b;
            font-size: 14px;
        }
        .colored-stats .stat-card {
            border: none;
            background: white;
        }
        .colored-stats .stat-info h3 {
            font-size: 28px;
        }
        .colored-stats .stat-card:nth-child(1) h3 { color: #3b82f6; }
        .colored-stats .stat-card:nth-child(2) h3 { color: #22c55e; }
        .colored-stats .stat-card:nth-child(3) h3 { color: #f59e0b; }
        .colored-stats .stat-card:nth-child(4) h3 { color: #ef4444; }
        .colored-stats .stat-icon {
            width: 44px;
            height: 44px;
        }
        .colored-stats .stat-card:nth-child(1) .stat-icon { background: #dbeafe; color: #3b82f6; }
        .colored-stats .stat-card:nth-child(2) .stat-icon { background: #dcfce7; color: #22c55e; }
        .colored-stats .stat-card:nth-child(3) .stat-icon { background: #fef3c7; color: #f59e0b; }
        .colored-stats .stat-card:nth-child(4) .stat-icon { background: #fee2e2; color: #ef4444; }
        
        .search-filter-bar {
            display: flex;
            gap: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .search-input {
            flex: 1;
            position: relative;
            min-width: 200px;
        }
        .search-input input {
            width: 100%;
            padding: 10px 16px 10px 40px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .search-input ion-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }
        .filter-dropdown {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .filter-dropdown select {
            padding: 10px 16px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            min-width: 140px;
        }
        
        .mentee-avatar {
            width: 40px;
            height: 40px;
            min-width: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
            flex-shrink: 0;
        }
        .mentee-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .mentee-info h4 {
            font-size: 14px;
            margin-bottom: 2px;
        }
        .mentee-info span {
            font-size: 12px;
            color: #64748b;
        }
        .progress-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .progress-mini {
            width: 60px;
            height: 6px;
            background: #e5e7eb;
            border-radius: 3px;
            overflow: hidden;
        }
        .progress-mini-fill {
            height: 100%;
            background: #3b82f6;
            border-radius: 3px;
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
            <!-- Header -->
            <div class="mentees-header">
                <div class="page-title">
                    <h1>My Mentees</h1>
                </div>
                <div class="mentees-count">
                    <ion-icon name="people-outline"></ion-icon>
                    <span><?php echo $totalMentees; ?> mentees</span>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid colored-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="people-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Total Mentees</p>
                        <h3><?php echo $totalMentees; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="trending-up-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Active Mentees</p>
                        <h3><?php echo $activeMentees; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="analytics-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Avg Progress</p>
                        <h3><?php echo round($avgProgress); ?>%</h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <ion-icon name="calendar-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Total Sessions</p>
                        <h3><?php echo $totalSessions; ?></h3>
                    </div>
                </div>
            </div>
            
            <!-- Search and Filter -->
            <div class="search-filter-bar">
                <div class="search-input">
                    <ion-icon name="search-outline"></ion-icon>
                    <form method="GET">
                        <input type="text" name="search" placeholder="Search mentees by name or program..." value="<?php echo htmlspecialchars($search); ?>">
                    </form>
                </div>
                <div class="filter-dropdown">
                    <ion-icon name="filter-outline" style="color: #64748b;"></ion-icon>
                    <select onchange="window.location.href='?status='+this.value">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            
            <!-- Mentee List -->
            <div class="card">
                <div class="card-header">
                    <h3>Mentee List</h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Program</th>
                                <th>Year</th>
                                <th>Status</th>
                                <th>Progress</th>
                                <th>Sessions</th>
                                <th>Last Session</th>
                                <th>Portfolio</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($mentees) > 0): ?>
                                <?php $i = 0; while ($mentee = mysqli_fetch_assoc($mentees)): 
                                    $progress = round($mentee['avg_progress'] ?? 0);
                                    $portfolioStatus = getPortfolioStatus($mentee['portfolio_count'], $mentee['verified_count']);
                                    $color = $colors[$i % count($colors)];
                                    $i++;
                                ?>
                                <tr>
                                    <td>
                                        <div class="mentee-info">
                                            <div class="mentee-avatar" style="background: <?php echo $color; ?>;">
                                                <?php echo getInitials($mentee['name']); ?>
                                            </div>
                                            <div>
                                                <h4><?php echo htmlspecialchars($mentee['name']); ?></h4>
                                                <span><?php echo htmlspecialchars($mentee['email']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($mentee['program']); ?></td>
                                    <td>Year <?php echo $mentee['year_of_study'] ?? 1; ?></td>
                                    <td><span class="badge badge-approved">Active</span></td>
                                    <td>
                                        <div class="progress-cell">
                                            <div class="progress-mini">
                                                <div class="progress-mini-fill" style="width: <?php echo $progress; ?>%"></div>
                                            </div>
                                            <span><?php echo $progress; ?>%</span>
                                        </div>
                                    </td>
                                    <td><?php echo $mentee['session_count']; ?></td>
                                    <td><?php echo $mentee['last_session'] ? date('Y-m-d', strtotime($mentee['last_session'])) : '-'; ?></td>
                                    <td><span class="badge <?php echo $portfolioStatus['class']; ?>"><?php echo $portfolioStatus['text']; ?></span></td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="viewMentee.php?id=<?php echo $mentee['id']; ?>" class="action-btn view" title="View">
                                                <ion-icon name="eye-outline"></ion-icon>
                                            </a>
                                            <a href="appointments.php?student_id=<?php echo $mentee['id']; ?>" class="action-btn edit" title="Message">
                                                <ion-icon name="chatbubble-outline"></ion-icon>
                                            </a>
                                            <a href="appointments.php?student_id=<?php echo $mentee['id']; ?>" class="action-btn" title="Schedule" style="color: #22c55e;">
                                                <ion-icon name="calendar-outline"></ion-icon>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <ion-icon name="people-outline"></ion-icon>
                                            <p>No mentees assigned yet</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- SDG Footer -->
            <div class="sdg-footer">
                Supporting SDG Goal 4<br>
                <a href="#">Quality Education</a>
            </div>
        </main>
    </div>
</body>
</html>
