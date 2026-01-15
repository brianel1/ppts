<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        $msg = mysqli_real_escape_string($conn, $_POST['message']);
        $priority = mysqli_real_escape_string($conn, $_POST['priority']);
        $target = $_POST['target'];
        
        // Insert for all users of target type
        if ($target === 'all' || $target === 'students') {
            $students = mysqli_query($conn, "SELECT id FROM students");
            while ($s = mysqli_fetch_assoc($students)) {
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, priority, category) VALUES ({$s['id']}, 'student', '$title', '$msg', '$priority', 'system')");
            }
        }
        if ($target === 'all' || $target === 'mentors') {
            $mentors = mysqli_query($conn, "SELECT id FROM mentors");
            while ($m = mysqli_fetch_assoc($mentors)) {
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, priority, category) VALUES ({$m['id']}, 'mentor', '$title', '$msg', '$priority', 'system')");
            }
        }
        $message = 'Notification sent successfully!';
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        mysqli_query($conn, "DELETE FROM notifications WHERE id = $id");
        $message = 'Notification deleted.';
    }
}

// Get statistics
$totalNotifications = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT title) as c FROM notifications WHERE category = 'system'"))['c'];
$activeNotifications = $totalNotifications;
$highPriority = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT title) as c FROM notifications WHERE priority = 'high' AND category = 'system'"))['c'];
$thisWeek = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT title) as c FROM notifications WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND category = 'system'"))['c'];

// Get unique system notifications (grouped by title)
$notifications = mysqli_query($conn, "
    SELECT title, message, priority, 
           (SELECT user_type FROM notifications n2 WHERE n2.title = n.title LIMIT 1) as target,
           MIN(created_at) as created_at
    FROM notifications n
    WHERE category = 'system'
    GROUP BY title, message, priority
    ORDER BY created_at DESC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Notifications - PPST MMS</title>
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
        .admin-stats .stat-card:nth-child(3) h3 { color: #ef4444; }
        .admin-stats .stat-card:nth-child(4) h3 { color: #3b82f6; }
        .admin-stats .stat-icon { width: 40px; height: 40px; }
        .admin-stats .stat-card:nth-child(1) .stat-icon { background: #f1f5f9; color: #64748b; }
        .admin-stats .stat-card:nth-child(2) .stat-icon { background: #dcfce7; color: #22c55e; }
        .admin-stats .stat-card:nth-child(3) .stat-icon { background: #fee2e2; color: #ef4444; }
        .admin-stats .stat-card:nth-child(4) .stat-icon { background: #dbeafe; color: #3b82f6; }
        
        .notif-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }
        .notif-section h3 { font-size: 16px; margin-bottom: 4px; }
        .notif-section .subtitle { font-size: 13px; color: #64748b; margin-bottom: 24px; }
        
        .notif-item {
            display: grid;
            grid-template-columns: 50px 1fr 200px 100px;
            align-items: center;
            gap: 16px;
            padding: 20px;
            border: 1px solid #f1f5f9;
            border-radius: 10px;
            margin-bottom: 12px;
        }
        .notif-item:hover { background: #f8fafc; }
        .notif-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .notif-icon.high { background: #fee2e2; color: #ef4444; }
        .notif-icon.medium { background: #fef3c7; color: #f59e0b; }
        .notif-icon.low { background: #dcfce7; color: #22c55e; }
        .notif-content h4 { font-size: 14px; margin-bottom: 6px; }
        .notif-content p { font-size: 13px; color: #64748b; margin-bottom: 0; }
        .notif-meta {
            font-size: 12px;
            color: #9ca3af;
        }
        .notif-badges { 
            display: flex; 
            flex-direction: column; 
            gap: 6px; 
            align-items: flex-end;
        }
        @media (max-width: 900px) {
            .notif-item {
                grid-template-columns: 50px 1fr auto;
            }
            .notif-meta { display: none; }
        }
        @media (max-width: 600px) {
            .notif-item {
                grid-template-columns: 50px 1fr;
            }
            .notif-badges {
                grid-column: 2;
                flex-direction: row;
                flex-wrap: wrap;
                align-items: flex-start;
            }
        }
        .notif-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            white-space: nowrap;
        }
        .badge-high { background: #fee2e2; color: #dc2626; }
        .badge-medium { background: #fef3c7; color: #b45309; }
        .badge-low { background: #dcfce7; color: #15803d; }
        .badge-target { background: #f1f5f9; color: #64748b; }
        .badge-active { background: #dbeafe; color: #1d4ed8; }
        
        .sdg-footer { text-align: center; padding: 20px; color: #64748b; font-size: 13px; }
        .sdg-footer a { color: #3b82f6; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="page-header">
                <div class="page-title">
                    <h1>System Notifications</h1>
                    <p>Manage system-wide announcements and alerts</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('createNotifModal')">
                    <ion-icon name="add-outline"></ion-icon> Create Notification
                </button>
            </div>
            
            <!-- Stats -->
            <div class="stats-grid admin-stats">
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="notifications-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Total Notifications</p>
                        <h3><?php echo $totalNotifications; ?></h3>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="checkmark-circle-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">Active</p>
                        <h3><?php echo $activeNotifications; ?></h3>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="alert-circle-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">High Priority</p>
                        <h3><?php echo $highPriority; ?></h3>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="calendar-outline"></ion-icon></div>
                    <div class="stat-info">
                        <p class="label">This Week</p>
                        <h3><?php echo $thisWeek; ?></h3>
                    </div>
                </div>
            </div>
            
            <!-- Notifications List -->
            <div class="notif-section">
                <h3>Active Notifications</h3>
                <p class="subtitle">Current system announcements and alerts</p>
                
                <?php if (mysqli_num_rows($notifications) > 0): ?>
                    <?php while ($notif = mysqli_fetch_assoc($notifications)): ?>
                    <div class="notif-item">
                        <div class="notif-icon <?php echo $notif['priority']; ?>">
                            <ion-icon name="<?php echo $notif['priority'] === 'high' ? 'alert-circle-outline' : 'information-circle-outline'; ?>"></ion-icon>
                        </div>
                        <div class="notif-content">
                            <h4><?php echo htmlspecialchars($notif['title']); ?></h4>
                            <p><?php echo htmlspecialchars($notif['message']); ?></p>
                        </div>
                        <div class="notif-meta">
                            Created: <?php echo date('M d, Y', strtotime($notif['created_at'])); ?><br>
                            Target: <?php echo ucfirst($notif['target'] ?? 'all'); ?>
                        </div>
                        <div class="notif-badges">
                            <span class="notif-badge badge-<?php echo $notif['priority']; ?>"><?php echo $notif['priority']; ?></span>
                            <span class="notif-badge badge-active">active</span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #64748b; padding: 40px;">No system notifications</p>
                <?php endif; ?>
            </div>
            
            <div class="sdg-footer">Supporting SDG Goal 4<br><a href="#">Quality Education</a></div>
        </main>
    </div>
    
    <!-- Create Notification Modal -->
    <div class="modal-overlay" id="createNotifModal">
        <div class="modal" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Create Notification</h3>
                <button class="modal-close" onclick="closeModal('createNotifModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" required placeholder="Notification title">
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea name="message" rows="3" required placeholder="Notification message"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority" required>
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Target Audience</label>
                        <select name="target" required>
                            <option value="all">All Users</option>
                            <option value="students">Students Only</option>
                            <option value="mentors">Mentors Only</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('createNotifModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send Notification</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
    </script>
</body>
</html>
