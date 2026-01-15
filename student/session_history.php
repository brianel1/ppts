<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$student_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_notes') {
        $appointment_id = intval($_POST['appointment_id']);
        $discussion_points = mysqli_real_escape_string($conn, trim($_POST['discussion_points']));
        $remarks = mysqli_real_escape_string($conn, trim($_POST['remarks']));
        $key_learnings = mysqli_real_escape_string($conn, trim($_POST['key_learnings']));
        
        // Verify appointment belongs to this student
        $appt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id, mentor_id FROM appointments WHERE id = $appointment_id AND student_id = $student_id"));
        
        if ($appt) {
            // Check if notes already exist
            $existing = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM meeting_notes WHERE appointment_id = $appointment_id AND user_type = 'student'"));
            
            if ($existing) {
                mysqli_query($conn, "UPDATE meeting_notes SET discussion_points = '$discussion_points', remarks = '$remarks', next_steps = '$key_learnings' WHERE id = {$existing['id']}");
                $message = 'Your notes have been updated!';
            } else {
                mysqli_query($conn, "INSERT INTO meeting_notes (appointment_id, user_id, user_type, discussion_points, remarks, next_steps) VALUES ($appointment_id, $student_id, 'student', '$discussion_points', '$remarks', '$key_learnings')");
                $message = 'Your notes have been saved!';
            }
        } else {
            $error = 'Invalid session.';
        }
    }
}

// Get statistics
$totalSessions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE student_id = $student_id AND status = 'completed'"))['c'];
$notesAdded = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT mn.appointment_id) as c FROM meeting_notes mn JOIN appointments a ON mn.appointment_id = a.id WHERE a.student_id = $student_id AND mn.user_type = 'student'"))['c'];
$thisMonth = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM appointments WHERE student_id = $student_id AND status = 'completed' AND MONTH(appointment_date) = MONTH(CURDATE())"))['c'];
$avgRating = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg FROM feedback WHERE student_id = $student_id"))['avg'] ?? 0;

// Get completed sessions
$sessions = mysqli_query($conn, "
    SELECT a.*, m.name as mentor_name, m.department,
           mn.id as mentor_notes_id, mn.discussion_points as mentor_discussion, mn.action_items, mn.remarks as mentor_remarks, mn.next_steps as mentor_next,
           sn.id as student_notes_id, sn.discussion_points as student_discussion, sn.remarks as student_remarks, sn.next_steps as key_learnings, sn.created_at as notes_date
    FROM appointments a
    JOIN mentors m ON a.mentor_id = m.id
    LEFT JOIN meeting_notes mn ON a.id = mn.appointment_id AND mn.user_type = 'mentor'
    LEFT JOIN meeting_notes sn ON a.id = sn.appointment_id AND sn.user_type = 'student'
    WHERE a.student_id = $student_id AND a.status = 'completed'
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session History - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .history-card { background: white; border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 16px; overflow: hidden; }
        .history-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; }
        .history-mentor { display: flex; align-items: center; gap: 12px; }
        .history-avatar { width: 44px; height: 44px; border-radius: 50%; background: #3b82f6; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 14px; }
        .history-mentor h4 { font-size: 15px; margin-bottom: 2px; }
        .history-mentor span { font-size: 13px; color: #64748b; }
        .history-meta { display: flex; gap: 16px; font-size: 13px; color: #64748b; }
        .history-meta span { display: flex; align-items: center; gap: 4px; }
        .history-body { padding: 20px; }
        
        .notes-tabs { display: flex; gap: 8px; margin-bottom: 16px; border-bottom: 1px solid #e5e7eb; padding-bottom: 12px; }
        .notes-tab { padding: 8px 16px; border-radius: 8px; font-size: 14px; cursor: pointer; border: none; background: #f1f5f9; color: #64748b; }
        .notes-tab.active { background: #3b82f6; color: white; }
        .notes-content { display: none; }
        .notes-content.active { display: block; }
        
        .notes-section { margin-bottom: 16px; }
        .notes-section:last-child { margin-bottom: 0; }
        .notes-section h5 { font-size: 13px; color: #64748b; margin-bottom: 6px; display: flex; align-items: center; gap: 6px; }
        .notes-section p { font-size: 14px; color: #1e293b; line-height: 1.6; white-space: pre-wrap; }
        .notes-empty { color: #9ca3af; font-style: italic; }
        
        .history-footer { padding: 16px 20px; background: #f8fafc; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/student_sidebar.php'; ?>
        
        <main class="main-content">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="page-header">
                <div class="page-title">
                    <h1>Session History</h1>
                    <p>Review your completed mentoring sessions and add your notes</p>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><ion-icon name="checkmark-done-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Completed Sessions</p><h3><?php echo $totalSessions; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><ion-icon name="document-text-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">My Notes Added</p><h3><?php echo $notesAdded; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><ion-icon name="calendar-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">This Month</p><h3><?php echo $thisMonth; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><ion-icon name="star-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Avg Rating Given</p><h3><?php echo $avgRating ? number_format($avgRating, 1) : '-'; ?></h3></div>
                </div>
            </div>
            
            <?php if (mysqli_num_rows($sessions) > 0): ?>
                <?php while ($session = mysqli_fetch_assoc($sessions)): 
                    $initials = '';
                    foreach (explode(' ', $session['mentor_name']) as $part) $initials .= strtoupper(substr($part, 0, 1));
                    $initials = substr($initials, 0, 2);
                ?>
                <div class="history-card">
                    <div class="history-header">
                        <div class="history-mentor">
                            <div class="history-avatar"><?php echo $initials; ?></div>
                            <div>
                                <h4><?php echo htmlspecialchars($session['mentor_name']); ?></h4>
                                <span><?php echo htmlspecialchars($session['department']); ?></span>
                            </div>
                        </div>
                        <div class="history-meta">
                            <span><ion-icon name="calendar-outline"></ion-icon> <?php echo date('M d, Y', strtotime($session['appointment_date'])); ?></span>
                            <span><ion-icon name="time-outline"></ion-icon> <?php echo date('g:i A', strtotime($session['appointment_time'])); ?></span>
                            <span class="badge badge-completed">Completed</span>
                        </div>
                    </div>
                    
                    <div class="history-body">
                        <div style="margin-bottom: 16px;"><strong>Session Purpose:</strong> <?php echo htmlspecialchars($session['purpose'] ?? 'General Discussion'); ?></div>
                        
                        <div class="notes-tabs">
                            <button class="notes-tab active" onclick="switchTab(this, 'mentor-<?php echo $session['id']; ?>')">Mentor's Notes</button>
                            <button class="notes-tab" onclick="switchTab(this, 'student-<?php echo $session['id']; ?>')">My Notes</button>
                        </div>
                        
                        <!-- Mentor's Notes -->
                        <div class="notes-content active" id="mentor-<?php echo $session['id']; ?>">
                            <?php if ($session['mentor_notes_id']): ?>
                                <div class="notes-section">
                                    <h5><ion-icon name="chatbubbles-outline"></ion-icon> Discussion Points</h5>
                                    <p><?php echo $session['mentor_discussion'] ? nl2br(htmlspecialchars($session['mentor_discussion'])) : '<span class="notes-empty">Not recorded</span>'; ?></p>
                                </div>
                                <div class="notes-section">
                                    <h5><ion-icon name="checkbox-outline"></ion-icon> Action Items for You</h5>
                                    <p><?php echo $session['action_items'] ? nl2br(htmlspecialchars($session['action_items'])) : '<span class="notes-empty">No action items</span>'; ?></p>
                                </div>
                                <div class="notes-section">
                                    <h5><ion-icon name="arrow-forward-outline"></ion-icon> Next Steps</h5>
                                    <p><?php echo $session['mentor_next'] ? nl2br(htmlspecialchars($session['mentor_next'])) : '<span class="notes-empty">Not defined</span>'; ?></p>
                                </div>
                                <div class="notes-section">
                                    <h5><ion-icon name="create-outline"></ion-icon> Mentor's Remarks</h5>
                                    <p><?php echo $session['mentor_remarks'] ? nl2br(htmlspecialchars($session['mentor_remarks'])) : '<span class="notes-empty">No remarks</span>'; ?></p>
                                </div>
                            <?php else: ?>
                                <p class="notes-empty">Your mentor hasn't added notes for this session yet.</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Student's Notes -->
                        <div class="notes-content" id="student-<?php echo $session['id']; ?>">
                            <?php if ($session['student_notes_id']): ?>
                                <div class="notes-section">
                                    <h5><ion-icon name="chatbubbles-outline"></ion-icon> What We Discussed</h5>
                                    <p><?php echo $session['student_discussion'] ? nl2br(htmlspecialchars($session['student_discussion'])) : '<span class="notes-empty">Not recorded</span>'; ?></p>
                                </div>
                                <div class="notes-section">
                                    <h5><ion-icon name="bulb-outline"></ion-icon> Key Learnings</h5>
                                    <p><?php echo $session['key_learnings'] ? nl2br(htmlspecialchars($session['key_learnings'])) : '<span class="notes-empty">Not recorded</span>'; ?></p>
                                </div>
                                <div class="notes-section">
                                    <h5><ion-icon name="create-outline"></ion-icon> My Remarks</h5>
                                    <p><?php echo $session['student_remarks'] ? nl2br(htmlspecialchars($session['student_remarks'])) : '<span class="notes-empty">No remarks</span>'; ?></p>
                                </div>
                            <?php else: ?>
                                <p class="notes-empty">You haven't added your notes yet. Click "Add My Notes" to record your thoughts.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="history-footer">
                        <span style="font-size: 13px; color: #64748b;">
                            <?php if ($session['notes_date']): ?>
                                Your notes added: <?php echo date('M d, Y', strtotime($session['notes_date'])); ?>
                            <?php endif; ?>
                        </span>
                        <div style="display: flex; gap: 8px;">
                            <a href="feedback.php?appointment_id=<?php echo $session['id']; ?>" class="btn btn-sm btn-outline">
                                <ion-icon name="star-outline"></ion-icon> Give Feedback
                            </a>
                            <button class="btn btn-sm <?php echo $session['student_notes_id'] ? 'btn-outline' : 'btn-primary'; ?>" 
                                    onclick="openNotesModal(<?php echo $session['id']; ?>, '<?php echo addslashes($session['mentor_name']); ?>', '<?php echo date('M d, Y', strtotime($session['appointment_date'])); ?>', '<?php echo addslashes($session['student_discussion'] ?? ''); ?>', '<?php echo addslashes($session['key_learnings'] ?? ''); ?>', '<?php echo addslashes($session['student_remarks'] ?? ''); ?>')">
                                <ion-icon name="<?php echo $session['student_notes_id'] ? 'create-outline' : 'add-outline'; ?>"></ion-icon>
                                <?php echo $session['student_notes_id'] ? 'Edit My Notes' : 'Add My Notes'; ?>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card"><div class="card-body"><div class="empty-state"><ion-icon name="calendar-outline"></ion-icon><p>No completed sessions yet</p></div></div></div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Add/Edit Notes Modal -->
    <div class="modal-overlay" id="notesModal">
        <div class="modal" style="max-width: 550px;">
            <div class="modal-header">
                <h3 id="notesModalTitle">Add My Notes</h3>
                <button class="modal-close" onclick="closeModal('notesModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_notes">
                <input type="hidden" name="appointment_id" id="notes_appointment_id">
                <div class="modal-body">
                    <p style="color: #64748b; margin-bottom: 16px;">Session with <strong id="notes_mentor_name"></strong> on <strong id="notes_date"></strong></p>
                    
                    <div class="form-group">
                        <label>What We Discussed</label>
                        <textarea name="discussion_points" id="notes_discussion" rows="3" placeholder="Summarize the main topics discussed..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Key Learnings / Takeaways</label>
                        <textarea name="key_learnings" id="notes_learnings" rows="3" placeholder="What did you learn from this session?"></textarea>
                    </div>
                    <div class="form-group">
                        <label>My Remarks / Reflections</label>
                        <textarea name="remarks" id="notes_remarks" rows="2" placeholder="Any personal thoughts or reflections..."></textarea>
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
        
        function switchTab(btn, contentId) {
            const card = btn.closest('.history-card');
            card.querySelectorAll('.notes-tab').forEach(t => t.classList.remove('active'));
            card.querySelectorAll('.notes-content').forEach(c => c.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById(contentId).classList.add('active');
        }
        
        function openNotesModal(appointmentId, mentorName, date, discussion, learnings, remarks) {
            document.getElementById('notes_appointment_id').value = appointmentId;
            document.getElementById('notes_mentor_name').textContent = mentorName;
            document.getElementById('notes_date').textContent = date;
            document.getElementById('notes_discussion').value = discussion.replace(/\\n/g, '\n');
            document.getElementById('notes_learnings').value = learnings.replace(/\\n/g, '\n');
            document.getElementById('notes_remarks').value = remarks.replace(/\\n/g, '\n');
            document.getElementById('notesModalTitle').textContent = discussion ? 'Edit My Notes' : 'Add My Notes';
            openModal('notesModal');
        }
    </script>
</body>
</html>
