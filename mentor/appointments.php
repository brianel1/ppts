<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['mentor']);

$mentor_id = $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $appointment_id = intval($_POST['appointment_id'] ?? 0);
    
    if ($appointment_id > 0) {
        $appt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT student_id, appointment_date, appointment_time FROM appointments WHERE id = $appointment_id AND mentor_id = $mentor_id"));
        
        if ($appt) {
            $mentorName = mysqli_real_escape_string($conn, $_SESSION['name']);
            $dateStr = date('M d, Y', strtotime($appt['appointment_date']));
            $timeStr = date('g:i A', strtotime($appt['appointment_time']));
            
            if ($action === 'confirm') {
                mysqli_query($conn, "UPDATE appointments SET status = 'approved' WHERE id = $appointment_id AND mentor_id = $mentor_id");
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
                    VALUES ({$appt['student_id']}, 'student', 'Session Confirmed', 'Your session with $mentorName on $dateStr at $timeStr has been confirmed.', 'sessions', 'high')");
                $message = 'Session confirmed successfully!';
            } elseif ($action === 'cancel') {
                mysqli_query($conn, "UPDATE appointments SET status = 'rejected' WHERE id = $appointment_id AND mentor_id = $mentor_id");
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
                    VALUES ({$appt['student_id']}, 'student', 'Session Cancelled', 'Your session with $mentorName on $dateStr has been cancelled.', 'sessions', 'medium')");
                $message = 'Session cancelled.';
            } elseif ($action === 'complete') {
                mysqli_query($conn, "UPDATE appointments SET status = 'completed' WHERE id = $appointment_id AND mentor_id = $mentor_id");
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
                    VALUES ({$appt['student_id']}, 'student', 'Session Completed', 'Your session with $mentorName has been marked as completed. Please add your notes and provide feedback.', 'feedback', 'medium')");
                $message = 'Session marked as completed! <a href="meeting_logs.php">Add meeting notes</a>';
            } elseif ($action === 'complete_with_notes') {
                $discussion = mysqli_real_escape_string($conn, trim($_POST['discussion_points'] ?? ''));
                $actions = mysqli_real_escape_string($conn, trim($_POST['action_items'] ?? ''));
                $remarks = mysqli_real_escape_string($conn, trim($_POST['remarks'] ?? ''));
                $next_steps = mysqli_real_escape_string($conn, trim($_POST['next_steps'] ?? ''));
                
                mysqli_query($conn, "UPDATE appointments SET status = 'completed' WHERE id = $appointment_id AND mentor_id = $mentor_id");
                mysqli_query($conn, "INSERT INTO meeting_notes (appointment_id, user_id, user_type, discussion_points, action_items, remarks, next_steps) VALUES ($appointment_id, $mentor_id, 'mentor', '$discussion', '$actions', '$remarks', '$next_steps')");
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
                    VALUES ({$appt['student_id']}, 'student', 'Session Completed', 'Your session with $mentorName has been completed. Meeting notes have been added.', 'feedback', 'medium')");
                $message = 'Session completed and notes saved!';
            }
        }
    }
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$whereClause = "WHERE a.mentor_id = $mentor_id";
if ($filter === 'scheduled') $whereClause .= " AND a.status = 'approved'";
elseif ($filter === 'pending') $whereClause .= " AND a.status = 'pending'";
elseif ($filter === 'completed') $whereClause .= " AND a.status = 'completed'";
elseif ($filter === 'cancelled') $whereClause .= " AND a.status = 'rejected'";

$sessions = mysqli_query($conn, "
    SELECT a.*, s.name as student_name, s.program, s.matric_no, s.email as student_email
    FROM appointments a
    JOIN students s ON a.student_id = s.id
    $whereClause
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");

$scheduledCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND status = 'approved'"))['c'];
$pendingCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND status = 'pending'"))['c'];
$completedCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND status = 'completed'"))['c'];
$cancelledCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND status = 'rejected'"))['c'];

function getInitials($name) {
    $parts = explode(' ', $name);
    $initials = '';
    foreach ($parts as $part) $initials .= strtoupper(substr($part, 0, 1));
    return substr($initials, 0, 2);
}
$colors = ['#3b82f6', '#22c55e', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sessions - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .filter-tabs { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
        .filter-tab { padding: 8px 16px; border-radius: 20px; font-size: 14px; cursor: pointer; border: 1px solid #e5e7eb; background: white; color: #64748b; text-decoration: none; display: flex; align-items: center; gap: 6px; }
        .filter-tab:hover { background: #f8fafc; }
        .filter-tab.active { background: #a855f7; color: white; border-color: #a855f7; }
        .filter-tab .count { background: rgba(0,0,0,0.1); padding: 2px 8px; border-radius: 10px; font-size: 12px; }
        .filter-tab.active .count { background: rgba(255,255,255,0.2); }
        .sessions-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
        .session-card { background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; }
        .session-card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; }
        .session-student { display: flex; align-items: center; gap: 12px; }
        .session-avatar { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 14px; }
        .session-student h4 { font-size: 15px; margin-bottom: 2px; }
        .session-student span { font-size: 13px; color: #64748b; }
        .session-details { display: flex; flex-direction: column; gap: 10px; margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9; }
        .session-detail { display: flex; align-items: center; gap: 10px; font-size: 14px; color: #64748b; }
        .session-detail ion-icon { color: #a855f7; font-size: 18px; }
        .session-purpose { font-size: 14px; color: #1e293b; margin-bottom: 16px; }
        .session-purpose strong { color: #64748b; font-weight: 500; }
        .session-actions { display: flex; gap: 8px; }
        .session-btn { flex: 1; padding: 10px 12px; border-radius: 8px; font-size: 13px; cursor: pointer; border: none; display: flex; align-items: center; justify-content: center; gap: 6px; font-weight: 500; }
        .btn-confirm { background: #22c55e; color: white; }
        .btn-cancel { background: #fee2e2; color: #dc2626; }
        .btn-complete { background: #a855f7; color: white; }
        .btn-view { background: #f1f5f9; color: #64748b; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/mentor_sidebar.php'; ?>
        
        <main class="main-content">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <div class="page-header">
                <div class="page-title">
                    <h1>Sessions</h1>
                    <p>Manage your mentoring sessions</p>
                </div>
            </div>
            
            <div class="filter-tabs">
                <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">All <span class="count"><?php echo $scheduledCount + $pendingCount + $completedCount + $cancelledCount; ?></span></a>
                <a href="?filter=pending" class="filter-tab <?php echo $filter === 'pending' ? 'active' : ''; ?>">Pending <span class="count"><?php echo $pendingCount; ?></span></a>
                <a href="?filter=scheduled" class="filter-tab <?php echo $filter === 'scheduled' ? 'active' : ''; ?>">Scheduled <span class="count"><?php echo $scheduledCount; ?></span></a>
                <a href="?filter=completed" class="filter-tab <?php echo $filter === 'completed' ? 'active' : ''; ?>">Completed <span class="count"><?php echo $completedCount; ?></span></a>
                <a href="?filter=cancelled" class="filter-tab <?php echo $filter === 'cancelled' ? 'active' : ''; ?>">Cancelled <span class="count"><?php echo $cancelledCount; ?></span></a>
            </div>
            
            <?php if (mysqli_num_rows($sessions) > 0): ?>
            <div class="sessions-grid">
                <?php $i = 0; while ($session = mysqli_fetch_assoc($sessions)): 
                    $color = $colors[$i % count($colors)];
                    $statusClass = $session['status']==='approved'?'badge-approved':($session['status']==='pending'?'badge-pending':($session['status']==='completed'?'badge-completed':'badge-rejected'));
                    $statusText = $session['status']==='approved'?'Scheduled':($session['status']==='rejected'?'Cancelled':ucfirst($session['status']));
                    $i++;
                ?>
                <div class="session-card">
                    <div class="session-card-header">
                        <div class="session-student">
                            <div class="session-avatar" style="background: <?php echo $color; ?>;"><?php echo getInitials($session['student_name']); ?></div>
                            <div>
                                <h4><?php echo htmlspecialchars($session['student_name']); ?></h4>
                                <span><?php echo htmlspecialchars($session['program']); ?></span>
                            </div>
                        </div>
                        <span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                    </div>
                    
                    <div class="session-details">
                        <div class="session-detail"><ion-icon name="calendar-outline"></ion-icon><span><?php echo date('l, M j, Y', strtotime($session['appointment_date'])); ?></span></div>
                        <div class="session-detail"><ion-icon name="time-outline"></ion-icon><span><?php echo date('g:i A', strtotime($session['appointment_time'])); ?></span></div>
                        <div class="session-detail"><ion-icon name="location-outline"></ion-icon><span><?php echo htmlspecialchars($session['location'] ?? 'Online'); ?></span></div>
                    </div>
                    
                    <div class="session-purpose"><strong>Purpose:</strong> <?php echo htmlspecialchars($session['purpose'] ?? 'General Discussion'); ?></div>
                    
                    <div class="session-actions">
                        <?php if ($session['status'] === 'pending'): ?>
                            <button class="session-btn btn-confirm" onclick="confirmSession(<?php echo $session['id']; ?>, 'confirm', '<?php echo addslashes($session['student_name']); ?>')"><ion-icon name="checkmark-outline"></ion-icon> Confirm</button>
                            <button class="session-btn btn-cancel" onclick="confirmSession(<?php echo $session['id']; ?>, 'cancel', '<?php echo addslashes($session['student_name']); ?>')"><ion-icon name="close-outline"></ion-icon> Decline</button>
                        <?php elseif ($session['status'] === 'approved'): ?>
                            <button class="session-btn btn-complete" onclick="openCompleteModal(<?php echo $session['id']; ?>, '<?php echo addslashes($session['student_name']); ?>')"><ion-icon name="checkmark-done-outline"></ion-icon> Complete</button>
                            <button class="session-btn btn-cancel" onclick="confirmSession(<?php echo $session['id']; ?>, 'cancel', '<?php echo addslashes($session['student_name']); ?>')"><ion-icon name="close-outline"></ion-icon> Cancel</button>
                        <?php else: ?>
                            <a href="meeting_logs.php" class="session-btn btn-view"><ion-icon name="document-text-outline"></ion-icon> View Notes</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="card"><div class="card-body"><div class="empty-state"><ion-icon name="calendar-outline"></ion-icon><p>No sessions found</p></div></div></div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Confirmation Modal -->
    <div class="modal-overlay" id="sessionModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3 id="modalTitle">Confirm Action</h3>
                <button class="modal-close" onclick="closeModal('sessionModal')">&times;</button>
            </div>
            <div class="modal-body" style="text-align:center;">
                <div id="modalIconWrapper" style="width:60px;height:60px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <ion-icon id="modalIcon" style="font-size:28px;"></ion-icon>
                </div>
                <p id="modalMessage" style="color:#64748b;"></p>
            </div>
            <div class="modal-footer" style="justify-content:center;">
                <form method="POST" id="sessionForm">
                    <input type="hidden" name="action" id="session_action">
                    <input type="hidden" name="appointment_id" id="session_id">
                    <button type="button" class="btn btn-outline" onclick="closeModal('sessionModal')">Cancel</button>
                    <button type="submit" class="btn" id="modalBtn">Confirm</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Complete Session with Notes Modal -->
    <div class="modal-overlay" id="completeModal">
        <div class="modal" style="max-width:550px;">
            <div class="modal-header">
                <h3>Complete Session</h3>
                <button class="modal-close" onclick="closeModal('completeModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="complete_with_notes">
                <input type="hidden" name="appointment_id" id="complete_session_id">
                <div class="modal-body">
                    <p style="color:#64748b;margin-bottom:16px;">Complete session with <strong id="complete_student_name"></strong> and add meeting notes.</p>
                    
                    <div class="form-group">
                        <label>Discussion Points</label>
                        <textarea name="discussion_points" rows="2" placeholder="What topics were discussed?"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Action Items for Student</label>
                        <textarea name="action_items" rows="2" placeholder="Tasks assigned to the student..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Next Steps</label>
                        <textarea name="next_steps" rows="2" placeholder="What should be done before next session?"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Remarks</label>
                        <textarea name="remarks" rows="2" placeholder="Additional observations..."></textarea>
                    </div>
                    
                    <p style="font-size:13px;color:#64748b;margin-top:12px;">
                        <ion-icon name="information-circle-outline"></ion-icon> 
                        You can also add notes later from the <a href="meeting_logs.php">Meeting Logs</a> page.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="completeWithoutNotes()">Complete Without Notes</button>
                    <button type="submit" class="btn btn-primary">Complete & Save Notes</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function openCompleteModal(id, studentName) {
            document.getElementById('complete_session_id').value = id;
            document.getElementById('complete_student_name').textContent = studentName;
            openModal('completeModal');
        }
        
        function completeWithoutNotes() {
            const id = document.getElementById('complete_session_id').value;
            document.getElementById('session_id').value = id;
            document.getElementById('session_action').value = 'complete';
            document.getElementById('sessionForm').submit();
        }
        
        function confirmSession(id, action, studentName) {
            document.getElementById('session_id').value = id;
            document.getElementById('session_action').value = action;
            
            const iconWrapper = document.getElementById('modalIconWrapper');
            const icon = document.getElementById('modalIcon');
            const btn = document.getElementById('modalBtn');
            const title = document.getElementById('modalTitle');
            const msg = document.getElementById('modalMessage');
            
            if (action === 'confirm') {
                title.textContent = 'Confirm Session';
                msg.textContent = 'Confirm the session request from ' + studentName + '?';
                iconWrapper.style.background = '#dcfce7';
                iconWrapper.style.color = '#22c55e';
                icon.setAttribute('name', 'checkmark-circle-outline');
                btn.style.background = '#22c55e';
                btn.style.color = 'white';
                btn.textContent = 'Confirm';
            } else if (action === 'cancel') {
                title.textContent = 'Cancel Session';
                msg.textContent = 'Cancel the session with ' + studentName + '? They will be notified.';
                iconWrapper.style.background = '#fee2e2';
                iconWrapper.style.color = '#ef4444';
                icon.setAttribute('name', 'close-circle-outline');
                btn.style.background = '#ef4444';
                btn.style.color = 'white';
                btn.textContent = 'Cancel Session';
            }
            openModal('sessionModal');
        }
    </script>
</body>
</html>
