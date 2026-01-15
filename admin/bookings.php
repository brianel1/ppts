<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = intval($_POST['id'] ?? 0);
    
    if ($action === 'approve' && $id > 0) {
        mysqli_query($conn, "UPDATE appointments SET status = 'approved' WHERE id = $id");
        $appt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT student_id, mentor_id, appointment_date, appointment_time FROM appointments WHERE id = $id"));
        mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
            VALUES ({$appt['student_id']}, 'student', 'Session Approved', 'Your session on " . date('M d, Y', strtotime($appt['appointment_date'])) . " has been approved.', 'sessions', 'high')");
        $message = 'Booking approved successfully!';
    } elseif ($action === 'reject' && $id > 0) {
        mysqli_query($conn, "UPDATE appointments SET status = 'rejected' WHERE id = $id");
        $appt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT student_id FROM appointments WHERE id = $id"));
        mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
            VALUES ({$appt['student_id']}, 'student', 'Session Rejected', 'Your session request has been rejected.', 'sessions', 'medium')");
        $message = 'Booking rejected.';
    } elseif ($action === 'complete' && $id > 0) {
        mysqli_query($conn, "UPDATE appointments SET status = 'completed' WHERE id = $id");
        $message = 'Booking marked as completed.';
    } elseif ($action === 'delete' && $id > 0) {
        mysqli_query($conn, "DELETE FROM appointments WHERE id = $id");
        $message = 'Booking deleted.';
    }
}

// Get filter
$statusFilter = $_GET['status'] ?? '';

// Get statistics
$totalBookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments"))['c'];
$pendingBookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status = 'pending'"))['c'];
$approvedBookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status = 'approved'"))['c'];
$completedBookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE status = 'completed'"))['c'];

// Get all bookings
$where = $statusFilter ? "WHERE a.status = '" . mysqli_real_escape_string($conn, $statusFilter) . "'" : "";
$bookings = mysqli_query($conn, "
    SELECT a.*, s.name as student_name, s.email as student_email, m.name as mentor_name, m.email as mentor_email
    FROM appointments a
    JOIN students s ON a.student_id = s.id
    JOIN mentors m ON a.mentor_id = m.id
    $where
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Bookings - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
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
                    <h1>Booking Management</h1>
                    <p>Monitor all mentorship session bookings</p>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><ion-icon name="calendar-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Total Bookings</p><h3><?php echo $totalBookings; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><ion-icon name="time-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Pending</p><h3><?php echo $pendingBookings; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><ion-icon name="checkmark-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Approved</p><h3><?php echo $approvedBookings; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><ion-icon name="checkmark-done-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Completed</p><h3><?php echo $completedBookings; ?></h3></div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>All Bookings</h3>
                        <p>Complete overview of session bookings</p>
                    </div>
                    <select onchange="window.location.href='?status='+this.value" style="padding:8px 12px;border:1px solid #e5e7eb;border-radius:6px;">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $statusFilter==='pending'?'selected':''; ?>>Pending</option>
                        <option value="approved" <?php echo $statusFilter==='approved'?'selected':''; ?>>Approved</option>
                        <option value="completed" <?php echo $statusFilter==='completed'?'selected':''; ?>>Completed</option>
                        <option value="rejected" <?php echo $statusFilter==='rejected'?'selected':''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($bookings) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Session</th>
                                    <th>Student</th>
                                    <th>Mentor</th>
                                    <th>Date & Time</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($booking = mysqli_fetch_assoc($bookings)): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:500;"><?php echo htmlspecialchars($booking['purpose'] ?? 'Mentoring Session'); ?></div>
                                        <div style="font-size:12px;color:#64748b;">ID: #<?php echo $booking['id']; ?></div>
                                    </td>
                                    <td>
                                        <div><?php echo htmlspecialchars($booking['student_name']); ?></div>
                                        <div style="font-size:12px;color:#64748b;"><?php echo htmlspecialchars($booking['student_email']); ?></div>
                                    </td>
                                    <td>
                                        <div><?php echo htmlspecialchars($booking['mentor_name']); ?></div>
                                        <div style="font-size:12px;color:#64748b;"><?php echo htmlspecialchars($booking['mentor_email']); ?></div>
                                    </td>
                                    <td>
                                        <div><?php echo date('M d, Y', strtotime($booking['appointment_date'])); ?></div>
                                        <div style="font-size:12px;color:#64748b;"><?php echo date('g:i A', strtotime($booking['appointment_time'])); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $booking['status']==='approved'?'verified':($booking['status']==='pending'?'pending':($booking['status']==='completed'?'completed':'rejected')); ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <?php if ($booking['status'] === 'pending'): ?>
                                            <button class="action-btn" style="color:#22c55e;" onclick="confirmBookingAction(<?php echo $booking['id']; ?>, 'approve', 'Approve this booking?')" title="Approve"><ion-icon name="checkmark-outline"></ion-icon></button>
                                            <button class="action-btn" style="color:#ef4444;" onclick="confirmBookingAction(<?php echo $booking['id']; ?>, 'reject', 'Reject this booking?')" title="Reject"><ion-icon name="close-outline"></ion-icon></button>
                                            <?php elseif ($booking['status'] === 'approved'): ?>
                                            <button class="action-btn" style="color:#3b82f6;" onclick="confirmBookingAction(<?php echo $booking['id']; ?>, 'complete', 'Mark as completed?')" title="Complete"><ion-icon name="checkmark-done-outline"></ion-icon></button>
                                            <?php endif; ?>
                                            <button class="action-btn delete" onclick="confirmDeleteBooking(<?php echo $booking['id']; ?>)" title="Delete"><ion-icon name="trash-outline"></ion-icon></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <ion-icon name="calendar-outline"></ion-icon>
                            <p>No bookings found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Action Confirmation Modal -->
    <div class="modal-overlay" id="actionModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3 id="actionTitle">Confirm Action</h3>
                <button class="modal-close" onclick="closeModal('actionModal')">&times;</button>
            </div>
            <div class="modal-body" style="text-align:center;">
                <div id="actionIconWrapper" style="width:60px;height:60px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <ion-icon id="actionIcon" style="font-size:28px;"></ion-icon>
                </div>
                <p id="actionMessage" style="color:#64748b;"></p>
            </div>
            <div class="modal-footer" style="justify-content:center;">
                <form method="POST" id="actionForm">
                    <input type="hidden" name="action" id="action_type">
                    <input type="hidden" name="id" id="action_id">
                    <button type="button" class="btn btn-outline" onclick="closeModal('actionModal')">Cancel</button>
                    <button type="submit" class="btn" id="actionBtn">Confirm</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function confirmBookingAction(id, action, message) {
            document.getElementById('action_id').value = id;
            document.getElementById('action_type').value = action;
            document.getElementById('actionMessage').textContent = message;
            
            const iconWrapper = document.getElementById('actionIconWrapper');
            const icon = document.getElementById('actionIcon');
            const btn = document.getElementById('actionBtn');
            const title = document.getElementById('actionTitle');
            
            if (action === 'approve') {
                iconWrapper.style.background = '#dcfce7';
                iconWrapper.style.color = '#22c55e';
                icon.setAttribute('name', 'checkmark-circle-outline');
                btn.style.background = '#22c55e';
                btn.style.color = 'white';
                btn.textContent = 'Approve';
                title.textContent = 'Approve Booking';
            } else if (action === 'reject') {
                iconWrapper.style.background = '#fee2e2';
                iconWrapper.style.color = '#ef4444';
                icon.setAttribute('name', 'close-circle-outline');
                btn.style.background = '#ef4444';
                btn.style.color = 'white';
                btn.textContent = 'Reject';
                title.textContent = 'Reject Booking';
            } else if (action === 'complete') {
                iconWrapper.style.background = '#dbeafe';
                iconWrapper.style.color = '#3b82f6';
                icon.setAttribute('name', 'checkmark-done-outline');
                btn.style.background = '#3b82f6';
                btn.style.color = 'white';
                btn.textContent = 'Complete';
                title.textContent = 'Complete Booking';
            }
            openModal('actionModal');
        }
        
        function confirmDeleteBooking(id) {
            document.getElementById('action_id').value = id;
            document.getElementById('action_type').value = 'delete';
            document.getElementById('actionMessage').textContent = 'Are you sure you want to delete this booking? This action cannot be undone.';
            document.getElementById('actionTitle').textContent = 'Delete Booking';
            
            const iconWrapper = document.getElementById('actionIconWrapper');
            const icon = document.getElementById('actionIcon');
            const btn = document.getElementById('actionBtn');
            
            iconWrapper.style.background = '#fee2e2';
            iconWrapper.style.color = '#ef4444';
            icon.setAttribute('name', 'trash-outline');
            btn.style.background = '#ef4444';
            btn.style.color = 'white';
            btn.textContent = 'Delete';
            
            openModal('actionModal');
        }
    </script>
</body>
</html>
