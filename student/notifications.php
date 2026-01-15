<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$student_id = $_SESSION['user_id'];

// Mark as read if requested via URL param (from dropdown click)
if (isset($_GET['notif_id'])) {
    $id = intval($_GET['notif_id']);
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE id = $id AND user_id = $student_id AND user_type = 'student'");
}

// Mark as read if requested
if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE id = $id AND user_id = $student_id AND user_type = 'student'");
    header("Location: notifications.php");
    exit();
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = $student_id AND user_type = 'student'");
    header("Location: notifications.php");
    exit();
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query based on filter
$whereClause = "WHERE user_id = $student_id AND user_type = 'student'";
if ($filter !== 'all') {
    $whereClause .= " AND category = '$filter'";
}

// Get notifications
$notifications = mysqli_query($conn, "
    SELECT * FROM notifications 
    $whereClause
    ORDER BY created_at DESC
");

$unreadCount = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as count FROM notifications 
    WHERE user_id = $student_id AND user_type = 'student' AND is_read = 0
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
        }
        .notification-tab:last-child {
            border-right: none;
        }
        .notification-tab:hover {
            background: #f8fafc;
        }
        .notification-tab.active {
            background: #3b82f6;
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
            background: #fffbeb;
            border-left: 3px solid #f59e0b;
        }
        .notification-item.unread.high {
            background: #fef2f2;
            border-left-color: #ef4444;
        }
        .notification-item.unread.medium {
            background: #eff6ff;
            border-left-color: #3b82f6;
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
        .notification-icon.feedback { background: #dcfce7; color: #22c55e; }
        .notification-icon.goal { background: #fef3c7; color: #f59e0b; }
        .notification-icon.mentor { background: #fce7f3; color: #ec4899; }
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
        
        .notification-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .unread-dot {
            width: 8px;
            height: 8px;
            background: #3b82f6;
            border-radius: 50%;
        }
        
        .priority-badge {
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 10px;
        }
        .priority-badge.high { background: #fee2e2; color: #dc2626; }
        .priority-badge.medium { background: #dbeafe; color: #2563eb; }
        .priority-badge.low { background: #dcfce7; color: #16a34a; }
        
        .unread-badge {
            background: #ef4444;
            color: white;
            font-size: 12px;
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 8px;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/student_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="page-title">
                    <h1>Notifications</h1>
                    <p>Stay updated with your mentorship activities 
                        <?php if ($unreadCount > 0): ?>
                        <span class="unread-badge"><?php echo $unreadCount; ?> unread</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div style="display: flex; gap: 12px;">
                    <?php if ($unreadCount > 0): ?>
                    <a href="?mark_all_read=1" class="btn btn-outline">Mark All as Read</a>
                    <?php endif; ?>
                    <button class="btn btn-outline">
                        <ion-icon name="settings-outline"></ion-icon> Preferences
                    </button>
                </div>
            </div>
            
            <!-- Filter Tabs -->
            <div class="notification-tabs">
                <a href="?filter=all" class="notification-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
                <a href="?filter=sessions" class="notification-tab <?php echo $filter === 'sessions' ? 'active' : ''; ?>">Sessions</a>
                <a href="?filter=feedback" class="notification-tab <?php echo $filter === 'feedback' ? 'active' : ''; ?>">Feedback</a>
                <a href="?filter=goals" class="notification-tab <?php echo $filter === 'goals' ? 'active' : ''; ?>">Goals</a>
                <a href="?filter=mentors" class="notification-tab <?php echo $filter === 'mentors' ? 'active' : ''; ?>">Mentors</a>
                <a href="?filter=system" class="notification-tab <?php echo $filter === 'system' ? 'active' : ''; ?>">System</a>
            </div>
            
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <?php if (mysqli_num_rows($notifications) > 0): ?>
                        <?php while ($notif = mysqli_fetch_assoc($notifications)): 
                            $priority = $notif['priority'] ?? 'medium';
                            $category = $notif['category'] ?? 'system';
                        ?>
                        <div class="notification-item <?php echo !$notif['is_read'] ? 'unread ' . $priority : ''; ?>">
                            <div class="notification-icon <?php echo $category; ?>">
                                <ion-icon name="<?php 
                                    echo $category === 'sessions' ? 'calendar-outline' : 
                                        ($category === 'feedback' ? 'chatbubble-outline' : 
                                        ($category === 'goals' ? 'flag-outline' : 
                                        ($category === 'mentors' ? 'person-outline' : 'notifications-outline'))); 
                                ?>"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    <?php echo htmlspecialchars($notif['title']); ?>
                                    <span class="priority-badge <?php echo $priority; ?>"><?php echo $priority; ?></span>
                                    <?php if (!$notif['is_read']): ?>
                                    <span class="unread-dot"></span>
                                    <?php endif; ?>
                                </h4>
                                <p><?php echo htmlspecialchars($notif['message']); ?></p>
                                <span class="time"><?php echo timeAgo($notif['created_at']); ?></span>
                            </div>
                            <div class="notification-actions">
                                <button class="action-btn" style="color: #64748b;">
                                    <ion-icon name="ellipsis-vertical"></ion-icon>
                                </button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <!-- Sample notifications if none exist -->
                        <div class="notification-item unread high">
                            <div class="notification-icon session">
                                <ion-icon name="calendar-outline"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    Upcoming Session Reminder
                                    <span class="priority-badge high">high</span>
                                    <span class="unread-dot"></span>
                                </h4>
                                <p>You have a mentoring session with Dr. Sarah Abdullah tomorrow at 2:00 PM</p>
                                <span class="time">2 hours ago</span>
                            </div>
                            <div class="notification-actions">
                                <button class="action-btn" style="color: #64748b;">
                                    <ion-icon name="ellipsis-vertical"></ion-icon>
                                </button>
                            </div>
                        </div>
                        
                        <div class="notification-item unread medium">
                            <div class="notification-icon feedback">
                                <ion-icon name="chatbubble-outline"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    New Feedback Available
                                    <span class="priority-badge medium">medium</span>
                                    <span class="unread-dot"></span>
                                </h4>
                                <p>Your mentor has provided feedback on your recent project submission</p>
                                <span class="time">1 day ago</span>
                            </div>
                            <div class="notification-actions">
                                <button class="action-btn" style="color: #64748b;">
                                    <ion-icon name="ellipsis-vertical"></ion-icon>
                                </button>
                            </div>
                        </div>
                        
                        <div class="notification-item">
                            <div class="notification-icon goal">
                                <ion-icon name="flag-outline"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    Goal Deadline Approaching
                                    <span class="priority-badge medium">medium</span>
                                </h4>
                                <p>Your goal "Complete React Project" is due in 3 days</p>
                                <span class="time">2 days ago</span>
                            </div>
                            <div class="notification-actions">
                                <button class="action-btn" style="color: #64748b;">
                                    <ion-icon name="ellipsis-vertical"></ion-icon>
                                </button>
                            </div>
                        </div>
                        
                        <div class="notification-item">
                            <div class="notification-icon mentor">
                                <ion-icon name="person-outline"></ion-icon>
                            </div>
                            <div class="notification-content">
                                <h4>
                                    Mentor Assignment
                                    <span class="priority-badge high">high</span>
                                </h4>
                                <p>You have been assigned a new mentor: Prof. Ahmad Hassan</p>
                                <span class="time">3 days ago</span>
                            </div>
                            <div class="notification-actions">
                                <button class="action-btn" style="color: #64748b;">
                                    <ion-icon name="ellipsis-vertical"></ion-icon>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
