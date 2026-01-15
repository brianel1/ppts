<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['mentor']);

$mentor_id = $_SESSION['user_id'];

// Mark as read if requested via URL param (from dropdown click)
if (isset($_GET['notif_id'])) {
    $id = intval($_GET['notif_id']);
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE id = $id AND user_id = $mentor_id AND user_type = 'mentor'");
}

// Mark as read if requested
if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE id = $id AND user_id = $mentor_id AND user_type = 'mentor'");
    header("Location: notifications.php");
    exit();
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = $mentor_id AND user_type = 'mentor'");
    header("Location: notifications.php");
    exit();
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query based on filter
$whereClause = "WHERE user_id = $mentor_id AND user_type = 'mentor'";
if ($filter !== 'all') {
    $whereClause .= " AND category = '" . mysqli_real_escape_string($conn, $filter) . "'";
}

// Get notifications
$notifications = mysqli_query($conn, "
    SELECT * FROM notifications 
    $whereClause
    ORDER BY created_at DESC
");

$unreadCount = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as count FROM notifications 
    WHERE user_id = $mentor_id AND user_type = 'mentor' AND is_read = 0
"))['count'];

// Function to get time ago
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .notification-tabs {
            display: flex;
            gap: 0;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        .notification-tab {
            flex: 1;
            padding: 12px 16px;
            text-align: center;
            font-size: 14px;
            color: #64748b;
            background: white;
            border: none;
            cursor: pointer;
            border-right: 1px solid #e5e7eb;
            transition: all 0.2s;
            text-decoration: none;
        }
        .notification-tab:last-child {
            border-right: none;
        }
        .notification-tab:hover {
            background: #f8fafc;
        }
        .notification-tab.active {
            background: #a855f7;
            color: white;
        }
        
        .notification-item {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 16px 20px;
            border-bottom: 1px solid #e5e7eb;
            transition: background 0.2s;
        }
        .notification-item:hover {
            background: #f8fafc;
        }
        .notification-item.unread {
            background: #faf5ff;
            border-left: 3px solid #a855f7;
        }
        .notification-item.unread.high {
            background: #fef2f2;
            border-left-color: #ef4444;
        }
        
        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .notification-icon.session { background: #dbeafe; color: #3b82f6; }
        .notification-icon.mentee { background: #dcfce7; color: #22c55e; }
        .notification-icon.feedback { background: #fef3c7; color: #f59e0b; }
        .notification-icon.system { background: #f1f5f9; color: #64748b; }
        
        .notification-content {
            flex: 1;
        }
        .notification-content h4 {
            font-size: 14px;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .notification-content p {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .notification-content .time {
            font-size: 12px;
            color: #9ca3af;
        }
        
        .priority-badge {
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 10px;
        }
        .priority-badge.high { background: #fee2e2; color: #dc2626; }
        .priority-badge.medium { background: #dbeafe; color: #2563eb; }
        .priority-badge.low { background: #dcfce7; color: #16a34a; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/mentor_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="page-title">
                    <h1>Notifications</h1>
                    <p>Stay updated with your mentoring activities</p>
                </div>
                <button class="btn btn-outline">
                    <ion-icon name="settings-outline"></ion-icon> Preferences
                </button>
            </div>
            
            <!-- Filter Tabs -->
            <div class="notification-tabs">
                <a href="?filter=all" class="notification-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
                <a href="?filter=sessions" class="notification-tab <?php echo $filter === 'sessions' ? 'active' : ''; ?>">Sessions</a>
                <a href="?filter=mentees" class="notification-tab <?php echo $filter === 'mentees' ? 'active' : ''; ?>">Mentees</a>
                <a href="?filter=feedback" class="notification-tab <?php echo $filter === 'feedback' ? 'active' : ''; ?>">Feedback</a>
                <a href="?filter=system" class="notification-tab <?php echo $filter === 'system' ? 'active' : ''; ?>">System</a>
            </div>
            
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <?php if (mysqli_num_rows($notifications) > 0): ?>
                        <?php while ($notif = mysqli_fetch_assoc($notifications)): 
                            $priority = $notif['priority'] ?? 'medium';
                            $category = $notif['category'] ?? 'system';
                        ?>
                        <div class="notification-item">
                            <div class="notification-icon <?php echo $category; ?>">
                                <ion-icon name="<?php 
                                    echo $category === 'sessions' ? 'calendar-outline' : 
                                        ($category === 'mentees' ? 'people-outline' : 
                                        ($category === 'feedback' ? 'chatbubble-outline' : 'notifications-outline')); 
                                ?>"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    <?php echo htmlspecialchars($notif['title']); ?>
                                    <span class="priority-badge <?php echo $priority; ?>"><?php echo $priority; ?></span>
                                </h4>
                                <p><?php echo htmlspecialchars($notif['message']); ?></p>
                                <span class="time"><?php echo timeAgo($notif['created_at']); ?></span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <!-- Sample notifications if none exist -->
                        <div class="notification-item">
                            <div class="notification-icon session">
                                <ion-icon name="calendar-outline"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    New Session Request
                                    <span class="priority-badge high">high</span>
                                </h4>
                                <p>Ahmad Rahman has requested a mentoring session for tomorrow at 3:00 PM</p>
                                <span class="time">1 hour ago</span>
                            </div>
                        </div>
                        
                        <div class="notification-item">
                            <div class="notification-icon mentee">
                                <ion-icon name="people-outline"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    New Mentee Assigned
                                    <span class="priority-badge medium">medium</span>
                                </h4>
                                <p>Siti Nurhaliza has been assigned to you as a new mentee</p>
                                <span class="time">2 days ago</span>
                            </div>
                        </div>
                        
                        <div class="notification-item">
                            <div class="notification-icon feedback">
                                <ion-icon name="chatbubble-outline"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    Feedback Reminder
                                    <span class="priority-badge medium">medium</span>
                                </h4>
                                <p>Please provide feedback for your session with Muhammad Ali</p>
                                <span class="time">3 days ago</span>
                            </div>
                        </div>
                        
                        <div class="notification-item">
                            <div class="notification-icon system">
                                <ion-icon name="notifications-outline"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    System Update
                                    <span class="priority-badge low">low</span>
                                </h4>
                                <p>New features have been added to the mentoring platform</p>
                                <span class="time">1 week ago</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
