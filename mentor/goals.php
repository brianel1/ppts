<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['mentor']);

$mentor_id = $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'feedback') {
        $goal_id = intval($_POST['goal_id']);
        $feedback = mysqli_real_escape_string($conn, $_POST['feedback']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        
        $query = "UPDATE goals SET mentor_feedback = '$feedback', status = '$status' WHERE id = $goal_id";
        
        if (mysqli_query($conn, $query)) {
            $message = 'Feedback saved successfully!';
        } else {
            $error = 'Error saving feedback: ' . mysqli_error($conn);
        }
    }
}

$goals = mysqli_query($conn, "
    SELECT g.*, s.name as student_name, s.matric_no 
    FROM goals g 
    JOIN students s ON g.student_id = s.id 
    WHERE s.assigned_mentor_id = $mentor_id 
    ORDER BY g.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mentee Goals - MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/mentor_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Mentee Goals</h1>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2>All Goals</h2>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Goal</th>
                                <th>Target Date</th>
                                <th>Progress</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($goals) > 0): ?>
                                <?php while ($goal = mysqli_fetch_assoc($goals)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($goal['student_name']); ?><br><small><?php echo $goal['matric_no']; ?></small></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($goal['title']); ?></strong><br>
                                        <small><?php echo htmlspecialchars(substr($goal['description'], 0, 50)); ?>...</small>
                                    </td>
                                    <td><?php echo $goal['target_date'] ? date('M d, Y', strtotime($goal['target_date'])) : '-'; ?></td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $goal['progress']; ?>%"></div>
                                        </div>
                                        <small><?php echo $goal['progress']; ?>%</small>
                                    </td>
                                    <td><span class="badge badge-<?php echo $goal['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $goal['status'])); ?></span></td>
                                    <td>
                                        <button class="action-btn edit" onclick="openFeedbackModal(<?php echo htmlspecialchars(json_encode($goal)); ?>)">
                                            <ion-icon name="chatbubble-outline"></ion-icon>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="empty-state">No goals from mentees yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Feedback Modal -->
    <div class="modal-overlay" id="feedbackModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Provide Feedback</h3>
                <button class="modal-close" onclick="closeModal('feedbackModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="feedback">
                <input type="hidden" name="goal_id" id="feedback_goal_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Goal: <span id="feedback_goal_title"></span></label>
                        <p id="feedback_goal_desc" style="color: #666; font-size: 14px;"></p>
                    </div>
                    <div class="form-group">
                        <label>Update Status</label>
                        <select name="status" id="feedback_status">
                            <option value="pending">Pending</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Your Feedback</label>
                        <textarea name="feedback" id="feedback_text" rows="4" placeholder="Provide feedback or suggestions..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('feedbackModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Feedback</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function openFeedbackModal(goal) {
            document.getElementById('feedback_goal_id').value = goal.id;
            document.getElementById('feedback_goal_title').textContent = goal.title;
            document.getElementById('feedback_goal_desc').textContent = goal.description;
            document.getElementById('feedback_status').value = goal.status;
            document.getElementById('feedback_text').value = goal.mentor_feedback || '';
            openModal('feedbackModal');
        }
    </script>
</body>
</html>
