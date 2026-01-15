<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['mentor']);

$mentor_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_notes') {
        $appointment_id = intval($_POST['appointment_id']);
        $discussion_points = mysqli_real_escape_string($conn, trim($_POST['discussion_points']));
        $action_items = mysqli_real_escape_string($conn, trim($_POST['action_items']));
        $remarks = mysqli_real_escape_string($conn, trim($_POST['remarks']));
        $next_steps = mysqli_real_escape_string($conn, trim($_POST['next_steps']));
        
        // Verify appointment belongs to this mentor
        $appt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id, student_id FROM appointments WHERE id = $appointment_id AND mentor_id = $mentor_id"));
        
        if ($appt) {
            // Check if notes already exist
            $existing = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM meeting_notes WHERE appointment_id = $appointment_id AND user_type = 'mentor'"));
            
            if ($existing) {
                mysqli_query($conn, "UPDATE meeting_notes SET discussion_points = '$discussion_points', action_items = '$action_items', remarks = '$remarks', next_steps = '$next_steps' WHERE id = {$existing['id']}");
                $message = 'Meeting notes updated successfully!';
            } else {
                mysqli_query($conn, "INSERT INTO meeting_notes (appointment_id, user_id, user_type, discussion_points, action_items, remarks, next_steps) VALUES ($appointment_id, $mentor_id, 'mentor', '$discussion_points', '$action_items', '$remarks', '$next_steps')");
                
                // Notify student
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) VALUES ({$appt['student_id']}, 'student', 'Meeting Notes Added', 'Your mentor has added notes for your recent session. Please review them.', 'sessions', 'medium')");
                $message = 'Meeting notes added successfully!';
            }
        } else {
            $error = 'Invalid appointment.';
        }
    }
}

// Get statistics
$totalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND status = 'completed'"))['c'];
$notesAdded = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT mn.appointment_id) as c FROM meeting_notes mn JOIN appointments a ON mn.appointment_id = a.id WHERE a.mentor_id = $mentor_id AND mn.user_type = 'mentor'"))['c'];
$pendingNotes = $totalSessions - $notesAdded;
$thisMonth = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE mentor_id = $mentor_id AND status = 'completed' AND MONTH(appointment_date) = MONTH(CURDATE())"))['c'];

// Get completed sessions
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$whereClause = "WHERE a.mentor_id = $mentor_id AND a.status = 'completed'";
if ($filter === 'with_notes') {
    $whereClause .= " AND mn.id IS NOT NULL";
} elseif ($filter === 'without_notes') {
    $whereClause .= " AND mn.id IS NULL";
}

$sessions = mysqli_query($conn, "
    SELECT a.*, s.name as student_name, s.program, s.matric_no,
           mn.id as notes_id, mn.discussion_points, mn.action_items, mn.remarks, mn.next_steps, mn.created_at as notes_date,
           sn.remarks as student_remarks, sn.discussion_points as student_discussion
    FROM appointments a
    JOIN students s ON a.student_id = s.id
    LEFT JOIN meeting_notes mn ON a.id = mn.appointment_id AND mn.user_type = 'mentor'
    LEFT JOIN meeting_notes sn ON a.id = sn.appointment_id AND sn.user_type = 'student'
    $whereClause
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");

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
    <title>Meeting Logs - PPST MMS</title>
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
        
        .log-card { background: white; border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 16px; overflow: hidden; }
        .log-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; }
        .log-student { display: flex; align-items: center; gap: 12px; }
        .log-avatar { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 14px; }
        .log-student h4 { font-size: 15px; margin-bottom: 2px; }
        .log-student span { font-size: 13px; color: #64748b; }
        .log-meta { display: flex; gap: 16px; font-size: 13px; color: #64748b; }
        .log-meta span { display: flex; align-items: center; gap: 4px; }
        .log-body { padding: 20px; }
        .log-section { margin-bottom: 16px; }
        .log-section:last-child { margin-bottom: 0; }
        .log-section h5 { font-size: 13px; color: #64748b; margin-bottom: 6px; display: flex; align-items: center; gap: 6px; }
        .log-section p { font-size: 14px; color: #1e293b; line-height: 1.6; white-space: pre-wrap; }
        .log-empty { color: #9ca3af; font-style: italic; }
        .log-footer { padding: 16px 20px; background: #f8fafc; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .student-notes { background: #eff6ff; border-radius: 8px; padding: 12px 16px; margin-top: 16px; }
        .student-notes h5 { color: #3b82f6; margin-bottom: 8px; }
        
        .mentor-stats .stat-info h3 { font-size: 28px; }
        .mentor-stats .stat-card:nth-child(1) h3 { color: #a855f7; }
        .mentor-stats .stat-card:nth-child(2) h3 { color: #22c55e; }
        .mentor-stats .stat-card:nth-child(3) h3 { color: #f59e0b; }
        .mentor-stats .stat-card:nth-child(4) h3 { color: #3b82f6; }
        .mentor-stats .stat-icon { width: 44px; height: 44px; }
        .mentor-stats .stat-card:nth-child(1) .stat-icon { background: #f3e8ff; color: #a855f7; }
        .mentor-stats .stat-card:nth-child(2) .stat-icon { background: #dcfce7; color: #22c55e; }
        .mentor-stats .stat-card:nth-child(3) .stat-icon { background: #fef3c7; color: #f59e0b; }
        .mentor-stats .stat-card:nth-child(4) .stat-icon { background: #dbeafe; color: #3b82f6; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/mentor_sidebar.php'; ?>
        
        <main class="main-content">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="page-header">
                <div class="page-title">
                    <h1>Meeting Logs</h1>
                    <p>Document and review your mentoring session notes</p>
                </div>
            </div>
            
            <div class="stats-grid mentor-stats">
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="checkmark-done-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Completed Sessions</p><h3><?php echo $totalSessions; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="document-text-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Notes Added</p><h3><?php echo $notesAdded; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="alert-circle-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Pending Notes</p><h3><?php echo $pendingNotes; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><ion-icon name="calendar-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">This Month</p><h3><?php echo $thisMonth; ?></h3></div>
                </div>
            </div>
            
            <div class="filter-tabs">
                <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">All Sessions <span class="count"><?php echo $totalSessions; ?></span></a>
                <a href="?filter=with_notes" class="filter-tab <?php echo $filter === 'with_notes' ? 'active' : ''; ?>">With Notes <span class="count"><?php echo $notesAdded; ?></span></a>
                <a href="?filter=without_notes" class="filter-tab <?php echo $filter === 'without_notes' ? 'active' : ''; ?>">Pending Notes <span class="count"><?php echo $pendingNotes; ?></span></a>
            </div>
            
            <?php if (mysqli_num_rows($sessions) > 0): ?>
                <?php $i = 0; while ($session = mysqli_fetch_assoc($sessions)): $color = $colors[$i % count($colors)]; $i++; ?>
                <div class="log-card">
                    <div class="log-header">
                        <div class="log-student">
                            <div class="log-avatar" style="background: <?php echo $color; ?>;"><?php echo getInitials($session['student_name']); ?></div>
                            <div>
                                <h4><?php echo htmlspecialchars($session['student_name']); ?></h4>
                                <span><?php echo htmlspecialchars($session['program']); ?> • <?php echo htmlspecialchars($session['matric_no']); ?></span>
                            </div>
                        </div>
                        <div class="log-meta">
                            <span><ion-icon name="calendar-outline"></ion-icon> <?php echo date('M d, Y', strtotime($session['appointment_date'])); ?></span>
                            <span><ion-icon name="time-outline"></ion-icon> <?php echo date('g:i A', strtotime($session['appointment_time'])); ?></span>
                            <?php if ($session['notes_id']): ?>
                                <span class="badge badge-verified">Notes Added</span>
                            <?php else: ?>
                                <span class="badge badge-pending">Pending</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="log-body">
                        <div style="margin-bottom: 12px;"><strong>Session Purpose:</strong> <?php echo htmlspecialchars($session['purpose'] ?? 'General Discussion'); ?></div>
                        
                        <?php if ($session['notes_id']): ?>
                            <div class="log-section">
                                <h5><ion-icon name="chatbubbles-outline"></ion-icon> Discussion Points</h5>
                                <p><?php echo $session['discussion_points'] ? nl2br(htmlspecialchars($session['discussion_points'])) : '<span class="log-empty">No discussion points recorded</span>'; ?></p>
                            </div>
                            <div class="log-section">
                                <h5><ion-icon name="checkbox-outline"></ion-icon> Action Items</h5>
                                <p><?php echo $session['action_items'] ? nl2br(htmlspecialchars($session['action_items'])) : '<span class="log-empty">No action items</span>'; ?></p>
                            </div>
                            <div class="log-section">
                                <h5><ion-icon name="arrow-forward-outline"></ion-icon> Next Steps</h5>
                                <p><?php echo $session['next_steps'] ? nl2br(htmlspecialchars($session['next_steps'])) : '<span class="log-empty">No next steps defined</span>'; ?></p>
                            </div>
                            <div class="log-section">
                                <h5><ion-icon name="create-outline"></ion-icon> Remarks</h5>
                                <p><?php echo $session['remarks'] ? nl2br(htmlspecialchars($session['remarks'])) : '<span class="log-empty">No remarks</span>'; ?></p>
                            </div>
                        <?php else: ?>
                            <p class="log-empty">No notes added yet. Click "Add Notes" to document this session.</p>
                        <?php endif; ?>
                        
                        <?php if ($session['student_remarks'] || $session['student_discussion']): ?>
                        <div class="student-notes">
                            <h5><ion-icon name="person-outline"></ion-icon> Student's Notes</h5>
                            <?php if ($session['student_discussion']): ?>
                                <p><strong>Discussion:</strong> <?php echo nl2br(htmlspecialchars($session['student_discussion'])); ?></p>
                            <?php endif; ?>
                            <?php if ($session['student_remarks']): ?>
                                <p><strong>Remarks:</strong> <?php echo nl2br(htmlspecialchars($session['student_remarks'])); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="log-footer">
                        <span style="font-size: 13px; color: #64748b;">
                            <?php if ($session['notes_date']): ?>
                                Notes added: <?php echo date('M d, Y g:i A', strtotime($session['notes_date'])); ?>
                            <?php endif; ?>
                        </span>
                        <button class="btn btn-sm <?php echo $session['notes_id'] ? 'btn-outline' : 'btn-primary'; ?>" 
                                onclick="openNotesModal(<?php echo $session['id']; ?>, '<?php echo addslashes($session['student_name']); ?>', '<?php echo date('M d, Y', strtotime($session['appointment_date'])); ?>', '<?php echo addslashes($session['discussion_points'] ?? ''); ?>', '<?php echo addslashes($session['action_items'] ?? ''); ?>', '<?php echo addslashes($session['remarks'] ?? ''); ?>', '<?php echo addslashes($session['next_steps'] ?? ''); ?>')">
                            <ion-icon name="<?php echo $session['notes_id'] ? 'create-outline' : 'add-outline'; ?>"></ion-icon>
                            <?php echo $session['notes_id'] ? 'Edit Notes' : 'Add Notes'; ?>
                        </button>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card"><div class="card-body"><div class="empty-state"><ion-icon name="document-text-outline"></ion-icon><p>No completed sessions found</p></div></div></div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Add/Edit Notes Modal -->
    <div class="modal-overlay" id="notesModal">
        <div class="modal" style="max-width: 600px;">
            <div class="modal-header">
                <h3 id="notesModalTitle">Add Meeting Notes</h3>
                <button class="modal-close" onclick="closeModal('notesModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_notes">
                <input type="hidden" name="appointment_id" id="notes_appointment_id">
                <div class="modal-body">
                    <p style="color: #64748b; margin-bottom: 16px;">Session with <strong id="notes_student_name"></strong> on <strong id="notes_date"></strong></p>
                    
                    <div class="form-group">
                        <label>Discussion Points</label>
                        <textarea name="discussion_points" id="notes_discussion" rows="3" placeholder="What topics were discussed during the session?"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Action Items</label>
                        <textarea name="action_items" id="notes_actions" rows="3" placeholder="What tasks or actions were assigned to the student?"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Next Steps</label>
                        <textarea name="next_steps" id="notes_next" rows="2" placeholder="What should be done before the next session?"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Remarks / Additional Notes</label>
                        <textarea name="remarks" id="notes_remarks" rows="2" placeholder="Any additional observations or comments..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('notesModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Notes</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function openNotesModal(appointmentId, studentName, date, discussion, actions, remarks, nextSteps) {
            document.getElementById('notes_appointment_id').value = appointmentId;
            document.getElementById('notes_student_name').textContent = studentName;
            document.getElementById('notes_date').textContent = date;
            document.getElementById('notes_discussion').value = discussion.replace(/\\n/g, '\n');
            document.getElementById('notes_actions').value = actions.replace(/\\n/g, '\n');
            document.getElementById('notes_remarks').value = remarks.replace(/\\n/g, '\n');
            document.getElementById('notes_next').value = nextSteps.replace(/\\n/g, '\n');
            document.getElementById('notesModalTitle').textContent = discussion ? 'Edit Meeting Notes' : 'Add Meeting Notes';
            openModal('notesModal');
        }
    </script>
</body>
</html>
