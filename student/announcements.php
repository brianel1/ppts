<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$announcements = mysqli_query($conn, "
    SELECT a.*, ad.name as admin_name 
    FROM announcements a 
    LEFT JOIN admins ad ON a.admin_id = ad.id 
    WHERE a.target_audience IN ('All', 'Students') 
    ORDER BY a.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/student_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="page-title">
                    <h1>Announcements</h1>
                    <p>Important updates and news from the administration</p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <?php if (mysqli_num_rows($announcements) > 0): ?>
                        <?php while ($ann = mysqli_fetch_assoc($announcements)): ?>
                        <div style="padding: 20px; border-bottom: 1px solid #e5e7eb;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                <h3 style="font-size: 16px; color: #1e293b;"><?php echo htmlspecialchars($ann['title']); ?></h3>
                                <span class="badge badge-<?php echo strtolower($ann['target_audience']); ?>"><?php echo $ann['target_audience']; ?></span>
                            </div>
                            <p style="color: #64748b; font-size: 14px; white-space: pre-wrap; margin-bottom: 12px;"><?php echo htmlspecialchars($ann['message']); ?></p>
                            <div style="display: flex; gap: 16px; font-size: 13px; color: #9ca3af;">
                                <span><ion-icon name="person-outline"></ion-icon> <?php echo htmlspecialchars($ann['admin_name']); ?></span>
                                <span><ion-icon name="calendar-outline"></ion-icon> <?php echo date('M d, Y h:i A', strtotime($ann['created_at'])); ?></span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <ion-icon name="megaphone-outline"></ion-icon>
                            <p>No announcements yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
