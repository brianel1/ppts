<?php
$currentPage = basename($_SERVER['PHP_SELF']);

// Get site name from settings
$siteName = getSiteName($conn);
$siteNameShort = 'PPST MMS'; // Default short name
if (strpos($siteName, 'PPST') !== false) {
    $siteNameShort = 'PPST MMS';
} else {
    $words = explode(' ', $siteName);
    $siteNameShort = count($words) > 2 ? implode(' ', array_slice($words, 0, 2)) : $siteName;
}

// Check if notifications are enabled
$notificationsEnabled = isNotificationsEnabled($conn);

// Get unread notification count for admin
$unreadCount = 0;
$recentNotifications = null;
if ($notificationsEnabled) {
    $unreadCount = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT COUNT(*) as count FROM notifications 
        WHERE user_id = {$_SESSION['user_id']} AND user_type = 'admin' AND is_read = 0
    "))['count'] ?? 0;
    
    // Get recent notifications for dropdown (limit 5)
    $recentNotifications = mysqli_query($conn, "
        SELECT * FROM notifications 
        WHERE user_id = {$_SESSION['user_id']} AND user_type = 'admin'
        ORDER BY created_at DESC
        LIMIT 5
    ");
}

// Get pending registration count
$pendingRegCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM student_registrations WHERE status = 'pending'"))['c'] ?? 0;

function getCategoryLinkAdmin($category) {
    $links = [
        'users' => 'users.php',
        'bookings' => 'bookings.php',
        'feedback' => 'feedback.php',
        'system' => 'notifications.php'
    ];
    return $links[$category] ?? 'notifications.php';
}

function timeAgoShortAdmin($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d > 0) return $diff->d . 'd';
    if ($diff->h > 0) return $diff->h . 'h';
    if ($diff->i > 0) return $diff->i . 'm';
    return 'now';
}
?>
<!-- Sidebar -->
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="../assets/css/images/mms_branding.jpg" alt="MMS Logo" class="sidebar-logo-img">
            <div class="sidebar-logo-text">
                <h2><?php echo htmlspecialchars($siteNameShort); ?></h2>
                <span>Admin Portal</span>
            </div>
        </div>
    </div>
    
    <nav class="sidebar-menu">
        <a href="dashboard.php" class="menu-item <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
            <ion-icon name="grid-outline"></ion-icon>
            <span>Dashboard</span>
        </a>
        <a href="registrations.php" class="menu-item <?php echo $currentPage === 'registrations.php' ? 'active' : ''; ?>">
            <ion-icon name="document-text-outline"></ion-icon>
            <span>Registrations</span>
            <?php if ($pendingRegCount > 0): ?>
            <span style="background:#ef4444;color:white;font-size:11px;padding:2px 6px;border-radius:10px;margin-left:auto;"><?php echo $pendingRegCount; ?></span>
            <?php endif; ?>
        </a>
        <a href="users.php" class="menu-item <?php echo $currentPage === 'users.php' ? 'active' : ''; ?>">
            <ion-icon name="people-outline"></ion-icon>
            <span>User Management</span>
        </a>
        <a href="mentorships.php" class="menu-item <?php echo $currentPage === 'mentorships.php' ? 'active' : ''; ?>">
            <ion-icon name="git-network-outline"></ion-icon>
            <span>Mentorship Pairs</span>
        </a>
        <a href="bookings.php" class="menu-item <?php echo $currentPage === 'bookings.php' ? 'active' : ''; ?>">
            <ion-icon name="calendar-outline"></ion-icon>
            <span>All Bookings</span>
        </a>
        <a href="reports.php" class="menu-item <?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>">
            <ion-icon name="bar-chart-outline"></ion-icon>
            <span>Reports & Analytics</span>
        </a>
        <a href="feedback.php" class="menu-item <?php echo $currentPage === 'feedback.php' ? 'active' : ''; ?>">
            <ion-icon name="chatbubbles-outline"></ion-icon>
            <span>Feedback Trends</span>
        </a>
        <?php if ($notificationsEnabled): ?>
        <a href="notifications.php" class="menu-item <?php echo $currentPage === 'notifications.php' ? 'active' : ''; ?>">
            <ion-icon name="notifications-outline"></ion-icon>
            <span>System Notifications</span>
        </a>
        <?php endif; ?>
        <a href="settings.php" class="menu-item <?php echo $currentPage === 'settings.php' ? 'active' : ''; ?>">
            <ion-icon name="settings-outline"></ion-icon>
            <span>System Settings</span>
        </a>
    </nav>
    
    <div class="sidebar-footer">
        <a href="../logout.php" class="menu-item logout-btn">
            <ion-icon name="log-out-outline"></ion-icon>
            <span>Logout</span>
        </a>
    </div>
</aside>

<!-- Topbar -->
<header class="topbar">
    <div class="topbar-right">
        <?php if ($notificationsEnabled): ?>
        <div class="notification-wrapper">
            <button class="notification-btn" id="notificationBtn" onclick="toggleNotificationDropdown(event)">
                <ion-icon name="notifications-outline"></ion-icon>
                <?php if ($unreadCount > 0): ?>
                <span class="notification-badge" id="notifBadge"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </button>
            
            <div class="notification-dropdown" id="notificationDropdown">
                <div class="notif-dropdown-header">
                    <h4>Notifications</h4>
                    <?php if ($unreadCount > 0): ?>
                    <a href="#" onclick="markAllAsRead(event)" class="mark-all-read">Mark all read</a>
                    <?php endif; ?>
                </div>
                <div class="notif-dropdown-body">
                    <?php if ($recentNotifications && mysqli_num_rows($recentNotifications) > 0): ?>
                        <?php while ($notif = mysqli_fetch_assoc($recentNotifications)): 
                            $category = $notif['category'] ?? 'system';
                            $link = getCategoryLinkAdmin($category);
                        ?>
                        <a href="<?php echo $link; ?>?notif_id=<?php echo $notif['id']; ?>" 
                           class="notif-dropdown-item <?php echo !$notif['is_read'] ? 'unread' : ''; ?>"
                           onclick="markAsRead(<?php echo $notif['id']; ?>)">
                            <div class="notif-dropdown-icon <?php echo $category; ?>">
                                <ion-icon name="<?php 
                                    echo $category === 'users' ? 'people-outline' : 
                                        ($category === 'bookings' ? 'calendar-outline' : 
                                        ($category === 'feedback' ? 'chatbubble-outline' : 'notifications-outline')); 
                                ?>"></ion-icon>
                            </div>
                            <div class="notif-dropdown-content">
                                <p class="notif-title"><?php echo htmlspecialchars($notif['title']); ?></p>
                                <p class="notif-text"><?php echo htmlspecialchars(substr($notif['message'], 0, 50)) . (strlen($notif['message']) > 50 ? '...' : ''); ?></p>
                                <span class="notif-time"><?php echo timeAgoShortAdmin($notif['created_at']); ?></span>
                            </div>
                            <?php if (!$notif['is_read']): ?>
                            <span class="notif-unread-dot"></span>
                            <?php endif; ?>
                        </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="notif-empty">
                            <ion-icon name="notifications-off-outline"></ion-icon>
                            <p>No notifications</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="notif-dropdown-footer">
                    <a href="notifications.php">View all notifications</a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="user-menu" onclick="toggleUserDropdown(event)">
            <div class="user-avatar" style="background: #f59e0b;">
                <span style="color: white; font-weight: 600;"><?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?></span>
            </div>
            <div class="user-info">
                <div class="name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
                <div class="role">Admin</div>
            </div>
            <ion-icon name="chevron-down-outline" class="dropdown-arrow"></ion-icon>
            
            <div class="user-dropdown" id="userDropdown">
                <a href="settings.php" class="dropdown-item">
                    <ion-icon name="settings-outline"></ion-icon>
                    <span>Settings</span>
                </a>
                <a href="../logout.php" class="dropdown-item logout">
                    <ion-icon name="log-out-outline"></ion-icon>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
</header>

<script>
function toggleNotificationDropdown(e) {
    e.stopPropagation();
    document.getElementById('notificationDropdown').classList.toggle('show');
    document.getElementById('userDropdown').classList.remove('show');
}

function toggleUserDropdown(e) {
    e.stopPropagation();
    document.getElementById('userDropdown').classList.toggle('show');
    document.getElementById('notificationDropdown').classList.remove('show');
}

function markAsRead(notifId) {
    fetch('../api/notifications.php?action=mark_read&id=' + notifId, { method: 'POST' });
}

function markAllAsRead(e) {
    e.preventDefault();
    e.stopPropagation();
    fetch('../api/notifications.php?action=mark_all_read&type=admin', { method: 'POST' })
        .then(() => {
            document.querySelectorAll('.notif-dropdown-item.unread').forEach(el => el.classList.remove('unread'));
            document.querySelectorAll('.notif-unread-dot').forEach(el => el.remove());
            const badge = document.getElementById('notifBadge');
            if (badge) badge.remove();
            const markAllLink = document.querySelector('.mark-all-read');
            if (markAllLink) markAllLink.style.display = 'none';
        });
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.notification-wrapper')) {
        document.getElementById('notificationDropdown').classList.remove('show');
    }
    if (!e.target.closest('.user-menu')) {
        document.getElementById('userDropdown').classList.remove('show');
    }
});
</script>