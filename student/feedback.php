<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$student_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'submit') {
        $appointment_id = intval($_POST['appointment_id']);
        $rating = intval($_POST['rating']);
        $comment = mysqli_real_escape_string($conn, trim($_POST['comment']));
        
        // Validation
        if ($appointment_id <= 0) {
            $error = 'Invalid session selected.';
        } elseif ($rating < 1 || $rating > 5) {
            $error = 'Please select a rating between 1 and 5.';
        } elseif (empty($comment)) {
            $error = 'Please provide your feedback comment.';
        } else {
            // Get mentor_id from appointment
            $apt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT mentor_id FROM appointments WHERE id = $appointment_id AND student_id = $student_id"));
            
            if (!$apt) {
                $error = 'Session not found.';
            } else {
                $mentor_id = $apt['mentor_id'];
                
                // Check if feedback already exists
                $existing = mysqli_query($conn, "SELECT id FROM feedback WHERE appointment_id = $appointment_id");
                if (mysqli_num_rows($existing) > 0) {
                    $error = 'Feedback already submitted for this session.';
                } else {
                    $query = "INSERT INTO feedback (student_id, mentor_id, appointment_id, rating, comment) 
                              VALUES ($student_id, $mentor_id, $appointment_id, $rating, '$comment')";
                    
                    if (mysqli_query($conn, $query)) {
                        // Notify mentor
                        $studentName = mysqli_real_escape_string($conn, $_SESSION['name']);
                        mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
                            VALUES ($mentor_id, 'mentor', 'New Feedback Received', '$studentName has submitted feedback for your session.', 'feedback', 'medium')");
                        $message = 'Feedback submitted successfully!';
                    } else {
                        $error = 'Error submitting feedback: ' . mysqli_error($conn);
                    }
                }
            }
        }
    }
}

// Get completed sessions without feedback (pending feedback)
$pendingFeedback = mysqli_query($conn, "
    SELECT a.*, m.name as mentor_name, m.department 
    FROM appointments a 
    JOIN mentors m ON a.mentor_id = m.id 
    LEFT JOIN feedback f ON a.id = f.appointment_id 
    WHERE a.student_id = $student_id AND a.status = 'completed' AND f.id IS NULL
    ORDER BY a.appointment_date DESC
");

// Get submitted feedback with mentor responses
$feedbackHistory = mysqli_query($conn, "
    SELECT f.*, m.name as mentor_name, a.purpose, a.appointment_date 
    FROM feedback f 
    JOIN mentors m ON f.mentor_id = m.id 
    LEFT JOIN appointments a ON f.appointment_id = a.id 
    WHERE f.student_id = $student_id 
    ORDER BY f.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback & Evaluation - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .pending-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            margin-bottom: 12px;
        }
        .pending-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .pending-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pending-details h4 {
            font-size: 15px;
            margin-bottom: 4px;
        }
        .pending-details p {
            font-size: 13px;
            color: #64748b;
        }
        .pending-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .feedback-card {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            margin-bottom: 16px;
            overflow: hidden;
        }
        .feedback-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 16px 20px;
            border-bottom: 1px solid #e5e7eb;
        }
        .feedback-mentor h4 {
            font-size: 15px;
            margin-bottom: 4px;
        }
        .feedback-mentor p {
            font-size: 13px;
            color: #64748b;
        }
        .feedback-rating {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .feedback-rating ion-icon {
            color: #f59e0b;
            font-size: 18px;
        }
        .feedback-rating ion-icon.empty {
            color: #e5e7eb;
        }
        .feedback-content {
            padding: 16px 20px;
        }
        .feedback-section {
            margin-bottom: 16px;
        }
        .feedback-section:last-child {
            margin-bottom: 0;
        }
        .feedback-label {
            font-size: 12px;
            font-weight: 600;
            color: #f59e0b;
            margin-bottom: 6px;
        }
        .feedback-label.response {
            color: #3b82f6;
        }
        .feedback-text {
            background: #fef3c7;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            color: #92400e;
        }
        .feedback-text.response {
            background: #dbeafe;
            color: #1e40af;
        }
        .star-rating {
            display: flex;
            gap: 4px;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            cursor: pointer;
            font-size: 28px;
            color: #e5e7eb;
            transition: color 0.2s;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #f59e0b;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/student_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="page-title">
                    <h1>Feedback & Evaluation</h1>
                    <p>Provide feedback on your mentorship sessions</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('feedbackModal')">
                    <ion-icon name="add-outline"></ion-icon> Submit Feedback
                </button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Pending Feedback -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3><ion-icon name="time-outline" style="color: #f97316;"></ion-icon> Pending Feedback</h3>
                        <p>Sessions waiting for your feedback</p>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($pendingFeedback) > 0): ?>
                        <?php while ($pending = mysqli_fetch_assoc($pendingFeedback)): ?>
                        <div class="pending-card">
                            <div class="pending-info">
                                <div class="pending-avatar">
                                    <ion-icon name="person" style="font-size: 24px; color: #9ca3af;"></ion-icon>
                                </div>
                                <div class="pending-details">
                                    <h4><?php echo htmlspecialchars($pending['mentor_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($pending['purpose'] ?: $pending['department']); ?></p>
                                    <p><ion-icon name="calendar-outline"></ion-icon> <?php echo date('Y-m-d', strtotime($pending['appointment_date'])); ?> at <?php echo date('h:i A', strtotime($pending['appointment_time'])); ?></p>
                                </div>
                            </div>
                            <div class="pending-actions">
                                <span class="badge badge-pending">Feedback Pending</span>
                                <button class="btn btn-sm btn-dark" onclick="rateSesssion(<?php echo $pending['id']; ?>, '<?php echo htmlspecialchars($pending['mentor_name']); ?>', '<?php echo htmlspecialchars($pending['purpose']); ?>')">Rate Session</button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <ion-icon name="checkmark-circle-outline"></ion-icon>
                            <p>No pending feedback. You're all caught up!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Feedback History -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3><ion-icon name="chatbubbles-outline" style="color: #3b82f6;"></ion-icon> Feedback History</h3>
                        <p>Your previous session feedback and mentor responses</p>
                    </div>
                </div>
                <div class="card-body" style="padding: 20px;">
                    <?php if (mysqli_num_rows($feedbackHistory) > 0): ?>
                        <?php while ($fb = mysqli_fetch_assoc($feedbackHistory)): ?>
                        <div class="feedback-card">
                            <div class="feedback-header">
                                <div class="feedback-mentor">
                                    <h4><?php echo htmlspecialchars($fb['mentor_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($fb['purpose'] ?: 'General Session'); ?> - <?php echo date('Y-m-d', strtotime($fb['appointment_date'] ?? $fb['created_at'])); ?></p>
                                </div>
                                <div class="feedback-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <ion-icon name="star" class="<?php echo $i <= $fb['rating'] ? '' : 'empty'; ?>"></ion-icon>
                                    <?php endfor; ?>
                                    <ion-icon name="checkmark-circle" style="color: #22c55e; margin-left: 8px;"></ion-icon>
                                </div>
                            </div>
                            <div class="feedback-content">
                                <div class="feedback-section">
                                    <div class="feedback-label">Your Feedback:</div>
                                    <div class="feedback-text"><?php echo htmlspecialchars($fb['comment']); ?></div>
                                </div>
                                <?php if (!empty($fb['mentor_response'])): ?>
                                <div class="feedback-section">
                                    <div class="feedback-label response">Mentor Response:</div>
                                    <div class="feedback-text response"><?php echo htmlspecialchars($fb['mentor_response']); ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <ion-icon name="chatbubble-outline"></ion-icon>
                            <p>No feedback submitted yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Feedback Modal -->
    <div class="modal-overlay" id="feedbackModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Rate Session</h3>
                <button class="modal-close" onclick="closeModal('feedbackModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="submit">
                <input type="hidden" name="appointment_id" id="feedback_appointment_id">
                <div class="modal-body">
                    <div id="session_info" style="margin-bottom: 20px; padding: 12px; background: #f8fafc; border-radius: 8px;">
                        <strong id="feedback_mentor_name"></strong>
                        <p id="feedback_purpose" style="font-size: 13px; color: #64748b;"></p>
                    </div>
                    
                    <div class="form-group">
                        <label>Your Rating</label>
                        <div class="star-rating">
                            <input type="radio" name="rating" value="5" id="star5" required><label for="star5">★</label>
                            <input type="radio" name="rating" value="4" id="star4"><label for="star4">★</label>
                            <input type="radio" name="rating" value="3" id="star3"><label for="star3">★</label>
                            <input type="radio" name="rating" value="2" id="star2"><label for="star2">★</label>
                            <input type="radio" name="rating" value="1" id="star1"><label for="star1">★</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Your Feedback</label>
                        <textarea name="comment" rows="4" placeholder="Share your experience with this session..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('feedbackModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Feedback</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function rateSesssion(appointmentId, mentorName, purpose) {
            document.getElementById('feedback_appointment_id').value = appointmentId;
            document.getElementById('feedback_mentor_name').textContent = mentorName;
            document.getElementById('feedback_purpose').textContent = purpose || 'Mentorship Session';
            openModal('feedbackModal');
        }
    </script>
</body>
</html>
