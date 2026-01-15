<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$student_id = $_SESSION['user_id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $title = mysqli_real_escape_string($conn, trim($_POST['title']));
        $description = mysqli_real_escape_string($conn, trim($_POST['description']));
        $category = mysqli_real_escape_string($conn, trim($_POST['category']));
        $priority = mysqli_real_escape_string($conn, $_POST['priority']);
        $target_date = !empty($_POST['target_date']) ? "'" . mysqli_real_escape_string($conn, $_POST['target_date']) . "'" : 'NULL';
        
        if (empty($title)) {
            $error = 'Goal title is required.';
        } else {
            $query = "INSERT INTO goals (student_id, title, description, category, priority, target_date) 
                      VALUES ($student_id, '$title', '$description', '$category', '$priority', $target_date)";
            
            if (mysqli_query($conn, $query)) {
                $goal_id = mysqli_insert_id($conn);
                
                if (!empty($_POST['milestones'])) {
                    $milestones = array_filter(explode("\n", $_POST['milestones']));
                    foreach ($milestones as $milestone) {
                        $milestone = mysqli_real_escape_string($conn, trim($milestone));
                        if (!empty($milestone)) {
                            mysqli_query($conn, "INSERT INTO goal_milestones (goal_id, title) VALUES ($goal_id, '$milestone')");
                        }
                    }
                }
                $message = 'Goal added successfully!';
            } else {
                $error = 'Error adding goal: ' . mysqli_error($conn);
            }
        }
    } elseif ($action === 'update_progress') {
        $id = intval($_POST['id']);
        $progress = min(100, max(0, intval($_POST['progress'])));
        $status = $progress >= 100 ? 'completed' : ($progress > 0 ? 'in_progress' : 'pending');
        
        mysqli_query($conn, "UPDATE goals SET progress = $progress, status = '$status' WHERE id = $id AND student_id = $student_id");
        $message = 'Progress updated!';
    } elseif ($action === 'toggle_milestone') {
        $milestone_id = intval($_POST['milestone_id']);
        $is_completed = intval($_POST['is_completed']);
        $goal_id = intval($_POST['goal_id']);
        
        mysqli_query($conn, "UPDATE goal_milestones SET is_completed = $is_completed, completed_at = " . ($is_completed ? 'NOW()' : 'NULL') . " WHERE id = $milestone_id");
        
        $total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM goal_milestones WHERE goal_id = $goal_id"))['count'];
        $completed = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM goal_milestones WHERE goal_id = $goal_id AND is_completed = 1"))['count'];
        
        if ($total > 0) {
            $progress = round(($completed / $total) * 100);
            $status = $progress >= 100 ? 'completed' : ($progress > 0 ? 'in_progress' : 'pending');
            mysqli_query($conn, "UPDATE goals SET progress = $progress, status = '$status' WHERE id = $goal_id");
        }
        $message = 'Milestone updated!';
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        mysqli_query($conn, "DELETE FROM goal_milestones WHERE goal_id = $id");
        mysqli_query($conn, "DELETE FROM goals WHERE id = $id AND student_id = $student_id");
        $message = 'Goal deleted.';
    }
}

$totalGoals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM goals WHERE student_id = $student_id"))['count'];
$completedGoals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM goals WHERE student_id = $student_id AND status = 'completed'"))['count'];
$inProgressGoals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM goals WHERE student_id = $student_id AND status = 'in_progress'"))['count'];
$avgProgress = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(progress) as avg FROM goals WHERE student_id = $student_id"))['avg'] ?? 0;

$goals = mysqli_query($conn, "SELECT * FROM goals WHERE student_id = $student_id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Goals - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .validation-error { color: #ef4444; font-size: 12px; margin-top: 4px; display: none; }
        .form-group.error input, .form-group.error textarea { border-color: #ef4444 !important; }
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
                    <h1>My Goals</h1>
                    <p>Track your academic and personal development objectives</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('addModal')">
                    <ion-icon name="add-outline"></ion-icon> Add New Goal
                </button>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><ion-icon name="flag-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Total Goals</p><h3><?php echo $totalGoals; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><ion-icon name="checkmark-circle-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Completed</p><h3><?php echo $completedGoals; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><ion-icon name="time-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">In Progress</p><h3><?php echo $inProgressGoals; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><ion-icon name="trending-up-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Avg Progress</p><h3><?php echo round($avgProgress); ?>%</h3></div>
                </div>
            </div>
            
            <?php if (mysqli_num_rows($goals) > 0): ?>
                <?php while ($goal = mysqli_fetch_assoc($goals)): 
                    $milestones = mysqli_query($conn, "SELECT * FROM goal_milestones WHERE goal_id = {$goal['id']} ORDER BY id");
                ?>
                <div class="goal-card">
                    <div class="goal-header">
                        <div class="goal-title">
                            <ion-icon name="<?php echo $goal['status'] === 'completed' ? 'checkmark-circle' : 'flag'; ?>" style="color: <?php echo $goal['status'] === 'completed' ? '#22c55e' : '#3b82f6'; ?>;"></ion-icon>
                            <div>
                                <h4><?php echo htmlspecialchars($goal['title']); ?></h4>
                                <p><?php echo htmlspecialchars($goal['description']); ?></p>
                            </div>
                        </div>
                        <div class="action-btns">
                            <button class="action-btn edit" onclick="editGoal(<?php echo $goal['id']; ?>, <?php echo $goal['progress']; ?>)"><ion-icon name="create-outline"></ion-icon></button>
                            <button class="action-btn delete" onclick="confirmDeleteGoal(<?php echo $goal['id']; ?>, '<?php echo addslashes($goal['title']); ?>')"><ion-icon name="trash-outline"></ion-icon></button>
                        </div>
                    </div>
                    
                    <div class="goal-meta">
                        <span><strong><?php echo htmlspecialchars($goal['category'] ?: 'General'); ?></strong></span>
                        <span class="badge badge-<?php echo $goal['priority']; ?>"><?php echo ucfirst($goal['priority']); ?></span>
                        <?php if ($goal['target_date']): ?>
                        <span><ion-icon name="calendar-outline"></ion-icon> Due: <?php echo date('M d, Y', strtotime($goal['target_date'])); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="goal-progress">
                        <div class="goal-progress-header">
                            <span>Progress</span>
                            <span><?php echo $goal['progress']; ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill <?php echo $goal['progress'] >= 100 ? 'green' : 'blue'; ?>" style="width: <?php echo $goal['progress']; ?>%"></div>
                        </div>
                    </div>
                    
                    <?php if (mysqli_num_rows($milestones) > 0): ?>
                    <div class="milestones">
                        <h5>Milestones:</h5>
                        <?php while ($milestone = mysqli_fetch_assoc($milestones)): ?>
                        <div class="milestone-item <?php echo $milestone['is_completed'] ? 'completed' : 'pending'; ?>">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="toggle_milestone">
                                <input type="hidden" name="milestone_id" value="<?php echo $milestone['id']; ?>">
                                <input type="hidden" name="goal_id" value="<?php echo $goal['id']; ?>">
                                <input type="hidden" name="is_completed" value="<?php echo $milestone['is_completed'] ? '0' : '1'; ?>">
                                <button type="submit" style="background: none; border: none; cursor: pointer; padding: 0;">
                                    <ion-icon name="<?php echo $milestone['is_completed'] ? 'checkmark-circle' : 'ellipse-outline'; ?>"></ion-icon>
                                </button>
                            </form>
                            <span><?php echo htmlspecialchars($milestone['title']); ?></span>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <ion-icon name="flag-outline"></ion-icon>
                            <p>No goals set yet. Start by adding your first goal!</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Add Goal Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Add New Goal</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST" id="addGoalForm" onsubmit="return validateGoalForm()">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Goal Title *</label>
                        <input type="text" name="title" id="goal_title" required placeholder="e.g., Complete React Portfolio Project">
                        <span class="validation-error">Goal title is required</span>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="2" placeholder="Describe your goal..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" placeholder="e.g., Technical, Academic, Personal">
                    </div>
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Target Date</label>
                        <input type="date" name="target_date" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Milestones (one per line)</label>
                        <textarea name="milestones" rows="4" placeholder="Setup project structure&#10;Implement main components&#10;Add routing and navigation&#10;Deploy to production"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Goal</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Progress Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3>Update Progress</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_progress">
                <input type="hidden" name="id" id="edit_goal_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Progress: <span id="progress_value">0</span>%</label>
                        <input type="range" name="progress" id="progress_slider" min="0" max="100" step="5" 
                               oninput="document.getElementById('progress_value').textContent = this.value" style="width: 100%;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3>Delete Goal</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body" style="text-align:center;">
                <div style="width:60px;height:60px;border-radius:50%;background:#fee2e2;color:#ef4444;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <ion-icon name="trash-outline" style="font-size:28px;"></ion-icon>
                </div>
                <p style="color:#64748b;">Are you sure you want to delete "<strong id="deleteGoalTitle"></strong>"?</p>
                <p style="color:#ef4444;font-size:13px;margin-top:8px;">This will also delete all milestones.</p>
            </div>
            <div class="modal-footer" style="justify-content:center;">
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_id">
                    <button type="button" class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn" style="background:#ef4444;color:white;">Delete</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function editGoal(goalId, currentProgress) {
            document.getElementById('edit_goal_id').value = goalId;
            document.getElementById('progress_slider').value = currentProgress;
            document.getElementById('progress_value').textContent = currentProgress;
            openModal('editModal');
        }
        
        function confirmDeleteGoal(id, title) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteGoalTitle').textContent = title;
            openModal('deleteModal');
        }
        
        function validateGoalForm() {
            const title = document.getElementById('goal_title');
            const group = title.closest('.form-group');
            group.classList.remove('error');
            
            if (!title.value.trim()) {
                group.classList.add('error');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
