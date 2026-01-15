<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$student_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get student's mentor
$student = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT s.*, m.id as mentor_id, m.name as mentor_name, m.email as mentor_email 
    FROM students s 
    LEFT JOIN mentors m ON s.assigned_mentor_id = m.id 
    WHERE s.id = $student_id
"));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'book') {
        $mentor_id = intval($_POST['mentor_id']);
        $date = mysqli_real_escape_string($conn, trim($_POST['appointment_date']));
        $time = mysqli_real_escape_string($conn, trim($_POST['appointment_time']));
        $purpose = mysqli_real_escape_string($conn, trim($_POST['purpose']));
        $location = mysqli_real_escape_string($conn, trim($_POST['location'] ?? 'Online'));
        
        // Validation
        if ($mentor_id <= 0) {
            $error = 'Please select a mentor.';
        } elseif (empty($date)) {
            $error = 'Please select a date.';
        } elseif (strtotime($date) < strtotime(date('Y-m-d'))) {
            $error = 'Date cannot be in the past.';
        } elseif (empty($time)) {
            $error = 'Please select a time.';
        } elseif (empty($purpose)) {
            $error = 'Please enter the purpose of the session.';
        } else {
            // Check for duplicate booking
            $check = mysqli_query($conn, "SELECT id FROM appointments WHERE student_id = $student_id AND mentor_id = $mentor_id AND appointment_date = '$date' AND appointment_time = '$time'");
            if (mysqli_num_rows($check) > 0) {
                $error = 'You already have a booking at this time.';
            } else {
                $query = "INSERT INTO appointments (student_id, mentor_id, requested_by, appointment_date, appointment_time, purpose, location) 
                          VALUES ($student_id, $mentor_id, 'student', '$date', '$time', '$purpose', '$location')";
                
                if (mysqli_query($conn, $query)) {
                    // Notify mentor
                    $studentName = mysqli_real_escape_string($conn, $_SESSION['name']);
                    mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
                        VALUES ($mentor_id, 'mentor', 'New Session Request', '$studentName has requested a session on " . date('M d, Y', strtotime($date)) . " at " . date('g:i A', strtotime($time)) . ".', 'sessions', 'high')");
                    $message = 'Session request submitted! Waiting for mentor approval.';
                } else {
                    $error = 'Error booking session: ' . mysqli_error($conn);
                }
            }
        }
    } elseif ($action === 'cancel') {
        $id = intval($_POST['id']);
        $appt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT mentor_id, appointment_date FROM appointments WHERE id = $id AND student_id = $student_id"));
        if ($appt) {
            mysqli_query($conn, "DELETE FROM appointments WHERE id = $id AND student_id = $student_id AND status = 'pending'");
            // Notify mentor
            $studentName = mysqli_real_escape_string($conn, $_SESSION['name']);
            mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
                VALUES ({$appt['mentor_id']}, 'mentor', 'Session Cancelled', '$studentName has cancelled their session request for " . date('M d, Y', strtotime($appt['appointment_date'])) . ".', 'sessions', 'medium')");
            $message = 'Session cancelled.';
        }
    }
}

// Get upcoming sessions
$upcomingSessions = mysqli_query($conn, "
    SELECT a.*, m.name as mentor_name, m.department 
    FROM appointments a 
    JOIN mentors m ON a.mentor_id = m.id 
    WHERE a.student_id = $student_id AND a.appointment_date >= CURDATE() AND a.status IN ('pending', 'approved')
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
");

// Get all mentors for browsing
$allMentors = mysqli_query($conn, "
    SELECT m.*, 
           (SELECT AVG(rating) FROM feedback WHERE mentor_id = m.id) as avg_rating,
           (SELECT COUNT(*) FROM students WHERE assigned_mentor_id = m.id) as mentee_count
    FROM mentors m 
    ORDER BY m.name
");

$currentYear = date('Y');
$currentMonthNum = date('n');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Sessions - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; text-align: center; font-size: 13px; }
        .calendar-day-header { padding: 8px; font-weight: 600; color: #64748b; }
        .calendar-day { padding: 8px; border-radius: 6px; cursor: pointer; }
        .calendar-day:hover { background: #f1f5f9; }
        .calendar-day.today { background: #3b82f6; color: white; }
        .calendar-day.has-session { background: #dbeafe; color: #1d4ed8; font-weight: 600; }
        .session-card { display: flex; align-items: flex-start; gap: 16px; padding: 16px; border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 12px; }
        .session-avatar { width: 48px; height: 48px; border-radius: 50%; background: #e5e7eb; display: flex; align-items: center; justify-content: center; }
        .session-info { flex: 1; }
        .session-info h4 { font-size: 15px; margin-bottom: 4px; }
        .session-info p { font-size: 13px; color: #64748b; }
        .session-meta { display: flex; gap: 16px; margin-top: 8px; font-size: 13px; color: #64748b; flex-wrap: wrap; }
        .session-meta span { display: flex; align-items: center; gap: 4px; }
        .session-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }
        .mentors-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; }
        .mentor-card { background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; text-align: center; }
        .mentor-avatar { width: 64px; height: 64px; border-radius: 50%; background: #e5e7eb; margin: 0 auto 12px; display: flex; align-items: center; justify-content: center; }
        .mentor-card h4 { font-size: 15px; margin-bottom: 4px; }
        .mentor-card .department { font-size: 13px; color: #64748b; margin-bottom: 12px; }
        .mentor-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb; }
        .mentor-rating { display: flex; align-items: center; gap: 4px; font-size: 14px; }
        .mentor-rating ion-icon { color: #f59e0b; }
        .validation-error { color: #ef4444; font-size: 12px; margin-top: 4px; display: none; }
        .form-group.error input, .form-group.error select, .form-group.error textarea { border-color: #ef4444 !important; }
        .form-group.error .validation-error { display: block; }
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
                    <h1>Book Sessions</h1>
                    <p>Schedule mentorship sessions with your mentors</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('bookModal')">
                    <ion-icon name="add-outline"></ion-icon> Book New Session
                </button>
            </div>
            
            <div class="content-grid">
                <div class="card">
                    <div class="card-header">
                        <h3><ion-icon name="calendar-outline"></ion-icon> <?php echo date('F Y'); ?></h3>
                    </div>
                    <div class="card-body">
                        <div class="calendar-grid">
                            <div class="calendar-day-header">Su</div>
                            <div class="calendar-day-header">Mo</div>
                            <div class="calendar-day-header">Tu</div>
                            <div class="calendar-day-header">We</div>
                            <div class="calendar-day-header">Th</div>
                            <div class="calendar-day-header">Fr</div>
                            <div class="calendar-day-header">Sa</div>
                            <?php
                            $firstDay = date('w', strtotime("$currentYear-$currentMonthNum-01"));
                            $daysInMonth = date('t', strtotime("$currentYear-$currentMonthNum-01"));
                            $today = date('j');
                            $sessionDates = [];
                            mysqli_data_seek($upcomingSessions, 0);
                            while ($s = mysqli_fetch_assoc($upcomingSessions)) {
                                $sessionDates[] = date('j', strtotime($s['appointment_date']));
                            }
                            mysqli_data_seek($upcomingSessions, 0);
                            for ($i = 0; $i < $firstDay; $i++) echo '<div class="calendar-day"></div>';
                            for ($day = 1; $day <= $daysInMonth; $day++) {
                                $classes = 'calendar-day';
                                if ($day == $today) $classes .= ' today';
                                if (in_array($day, $sessionDates)) $classes .= ' has-session';
                                echo "<div class=\"$classes\">$day</div>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><ion-icon name="time-outline"></ion-icon> Upcoming Sessions</h3>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($upcomingSessions) > 0): ?>
                            <?php while ($session = mysqli_fetch_assoc($upcomingSessions)): ?>
                            <div class="session-card">
                                <div class="session-avatar">
                                    <ion-icon name="person" style="font-size: 24px; color: #9ca3af;"></ion-icon>
                                </div>
                                <div class="session-info">
                                    <h4><?php echo htmlspecialchars($session['mentor_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($session['purpose'] ?: $session['department']); ?></p>
                                    <div class="session-meta">
                                        <span><ion-icon name="calendar-outline"></ion-icon> <?php echo date('M d, Y', strtotime($session['appointment_date'])); ?></span>
                                        <span><ion-icon name="time-outline"></ion-icon> <?php echo date('g:i A', strtotime($session['appointment_time'])); ?></span>
                                        <span><ion-icon name="location-outline"></ion-icon> <?php echo htmlspecialchars($session['location'] ?? 'Online'); ?></span>
                                    </div>
                                </div>
                                <div class="session-actions">
                                    <span class="badge badge-<?php echo $session['status']==='approved'?'verified':'pending'; ?>"><?php echo ucfirst($session['status']); ?></span>
                                    <?php if ($session['status'] === 'pending'): ?>
                                    <button class="action-btn delete" onclick="confirmCancelSession(<?php echo $session['id']; ?>, '<?php echo addslashes($session['mentor_name']); ?>', '<?php echo date('M d, Y', strtotime($session['appointment_date'])); ?>')">
                                        <ion-icon name="close-outline"></ion-icon>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <ion-icon name="calendar-outline"></ion-icon>
                                <p>No upcoming sessions</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><ion-icon name="people-outline"></ion-icon> Available Mentors</h3>
                </div>
                <div class="card-body">
                    <div class="mentors-grid">
                        <?php mysqli_data_seek($allMentors, 0); while ($mentor = mysqli_fetch_assoc($allMentors)): ?>
                        <div class="mentor-card">
                            <div class="mentor-avatar">
                                <ion-icon name="person" style="font-size: 32px; color: #9ca3af;"></ion-icon>
                            </div>
                            <h4><?php echo htmlspecialchars($mentor['name']); ?></h4>
                            <p class="department"><?php echo htmlspecialchars($mentor['department']); ?></p>
                            <div class="mentor-footer">
                                <div class="mentor-rating">
                                    <ion-icon name="star"></ion-icon>
                                    <span><?php echo $mentor['avg_rating'] ? number_format($mentor['avg_rating'], 1) : '4.5'; ?></span>
                                </div>
                                <button class="btn btn-sm btn-primary" onclick="bookWithMentor(<?php echo $mentor['id']; ?>, '<?php echo addslashes($mentor['name']); ?>')">Book</button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Book Session Modal -->
    <div class="modal-overlay" id="bookModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Book New Session</h3>
                <button class="modal-close" onclick="closeModal('bookModal')">&times;</button>
            </div>
            <form method="POST" id="bookForm" onsubmit="return validateBookForm()">
                <input type="hidden" name="action" value="book">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Select Mentor *</label>
                        <select name="mentor_id" id="book_mentor" required>
                            <option value="">-- Choose a mentor --</option>
                            <?php mysqli_data_seek($allMentors, 0); while ($m = mysqli_fetch_assoc($allMentors)): ?>
                            <option value="<?php echo $m['id']; ?>" <?php echo ($student['mentor_id'] == $m['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($m['name']); ?> - <?php echo htmlspecialchars($m['department']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                        <span class="validation-error">Please select a mentor</span>
                    </div>
                    <div class="form-group">
                        <label>Preferred Date *</label>
                        <input type="date" name="appointment_date" id="book_date" required min="<?php echo date('Y-m-d'); ?>">
                        <span class="validation-error">Please select a valid date</span>
                    </div>
                    <div class="form-group">
                        <label>Preferred Time *</label>
                        <input type="time" name="appointment_time" id="book_time" required>
                        <span class="validation-error">Please select a time</span>
                    </div>
                    <div class="form-group">
                        <label>Location</label>
                        <select name="location">
                            <option value="Online">Online</option>
                            <option value="Room 301">Room 301</option>
                            <option value="Room 302">Room 302</option>
                            <option value="Meeting Room A">Meeting Room A</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Purpose / Topic *</label>
                        <textarea name="purpose" id="book_purpose" rows="3" placeholder="What would you like to discuss?" required></textarea>
                        <span class="validation-error">Please enter the purpose</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('bookModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Cancel Confirmation Modal -->
    <div class="modal-overlay" id="cancelModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3>Cancel Session</h3>
                <button class="modal-close" onclick="closeModal('cancelModal')">&times;</button>
            </div>
            <div class="modal-body" style="text-align:center;">
                <div style="width:60px;height:60px;border-radius:50%;background:#fef3c7;color:#f59e0b;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <ion-icon name="alert-circle-outline" style="font-size:28px;"></ion-icon>
                </div>
                <p style="color:#64748b;">Cancel your session with <strong id="cancelMentorName"></strong> on <strong id="cancelDate"></strong>?</p>
            </div>
            <div class="modal-footer" style="justify-content:center;">
                <form method="POST" id="cancelForm">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="id" id="cancel_id">
                    <button type="button" class="btn btn-outline" onclick="closeModal('cancelModal')">Keep Session</button>
                    <button type="submit" class="btn" style="background:#f59e0b;color:white;">Cancel Session</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function bookWithMentor(mentorId, mentorName) {
            document.getElementById('book_mentor').value = mentorId;
            openModal('bookModal');
        }
        
        function confirmCancelSession(id, mentorName, date) {
            document.getElementById('cancel_id').value = id;
            document.getElementById('cancelMentorName').textContent = mentorName;
            document.getElementById('cancelDate').textContent = date;
            openModal('cancelModal');
        }
        
        function validateBookForm() {
            let valid = true;
            const fields = ['book_mentor', 'book_date', 'book_time', 'book_purpose'];
            
            fields.forEach(id => {
                const el = document.getElementById(id);
                const group = el.closest('.form-group');
                group.classList.remove('error');
                
                if (!el.value.trim()) {
                    group.classList.add('error');
                    valid = false;
                }
            });
            
            // Check date is not in past
            const dateEl = document.getElementById('book_date');
            if (dateEl.value && new Date(dateEl.value) < new Date(new Date().toDateString())) {
                dateEl.closest('.form-group').classList.add('error');
                valid = false;
            }
            
            return valid;
        }
    </script>
</body>
</html>
