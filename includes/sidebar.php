<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar">
    <div class="sidebar-header">
        <img src="../assets/css/images/mms_branding.jpg" alt="MMS Logo" class="sidebar-logo">
        <p>Mentor-Mentee System</p>
    </div>
    
    <nav class="sidebar-menu">
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="dashboard.php" class="menu-item <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                <ion-icon name="grid-outline"></ion-icon>
                <span>Dashboard</span>
            </a>
            <a href="students.php" class="menu-item <?php echo $currentPage === 'students.php' ? 'active' : ''; ?>">
                <ion-icon name="people-outline"></ion-icon>
                <span>Students</span>
            </a>
            <a href="importStudents.php" class="menu-item <?php echo $currentPage === 'importStudents.php' ? 'active' : ''; ?>">
                <ion-icon name="cloud-upload-outline"></ion-icon>
                <span>Import Students</span>
            </a>
            <a href="mentors.php" class="menu-item <?php echo $currentPage === 'mentors.php' ? 'active' : ''; ?>">
                <ion-icon name="person-outline"></ion-icon>
                <span>Mentors</span>
            </a>
            <a href="announcements.php" class="menu-item <?php echo $currentPage === 'announcements.php' ? 'active' : ''; ?>">
                <ion-icon name="megaphone-outline"></ion-icon>
                <span>Announcements</span>
            </a>
            <?php if (isSuperAdmin()): ?>
            <div class="menu-divider"></div>
            <a href="manageAdmins.php" class="menu-item <?php echo $currentPage === 'manageAdmins.php' ? 'active' : ''; ?>">
                <ion-icon name="shield-outline"></ion-icon>
                <span>Manage Admins</span>
            </a>
            <?php endif; ?>
        
        <?php elseif ($_SESSION['role'] === 'mentor'): ?>
            <a href="dashboard.php" class="menu-item <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                <ion-icon name="grid-outline"></ion-icon>
                <span>Dashboard</span>
            </a>
            <a href="mentees.php" class="menu-item <?php echo $currentPage === 'mentees.php' ? 'active' : ''; ?>">
                <ion-icon name="people-outline"></ion-icon>
                <span>My Mentees</span>
            </a>
            <a href="appointments.php" class="menu-item <?php echo $currentPage === 'appointments.php' ? 'active' : ''; ?>">
                <ion-icon name="calendar-outline"></ion-icon>
                <span>Appointments</span>
            </a>
            <a href="goals.php" class="menu-item <?php echo $currentPage === 'goals.php' ? 'active' : ''; ?>">
                <ion-icon name="flag-outline"></ion-icon>
                <span>Mentee Goals</span>
            </a>
        
        <?php elseif ($_SESSION['role'] === 'student'): ?>
            <a href="dashboard.php" class="menu-item <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                <ion-icon name="grid-outline"></ion-icon>
                <span>Dashboard</span>
            </a>
            <a href="appointments.php" class="menu-item <?php echo $currentPage === 'appointments.php' ? 'active' : ''; ?>">
                <ion-icon name="calendar-outline"></ion-icon>
                <span>Appointments</span>
            </a>
            <a href="goals.php" class="menu-item <?php echo $currentPage === 'goals.php' ? 'active' : ''; ?>">
                <ion-icon name="flag-outline"></ion-icon>
                <span>My Goals</span>
            </a>
            <a href="announcements.php" class="menu-item <?php echo $currentPage === 'announcements.php' ? 'active' : ''; ?>">
                <ion-icon name="megaphone-outline"></ion-icon>
                <span>Announcements</span>
            </a>
        <?php endif; ?>
        
        <div class="menu-divider"></div>
        <a href="../logout.php" class="menu-item">
            <ion-icon name="log-out-outline"></ion-icon>
            <span>Logout</span>
        </a>
    </nav>
    
    <div class="user-info">
        <div class="user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></div>
        <div class="user-role"><?php echo ucfirst($_SESSION['role']); ?></div>
    </div>
</div>
