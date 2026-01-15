<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

$message = '';
$error = '';

// Handle pairing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_pair') {
        $student_id = intval($_POST['student_id']);
        $mentor_id = intval($_POST['mentor_id']);
        
        if ($student_id <= 0 || $mentor_id <= 0) {
            $error = 'Please select both a student and a mentor.';
        } else {
            if (mysqli_query($conn, "UPDATE students SET assigned_mentor_id = $mentor_id WHERE id = $student_id")) {
                // Create notification for student
                $mentor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM mentors WHERE id = $mentor_id"));
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
                    VALUES ($student_id, 'student', 'Mentor Assigned', 'You have been assigned to {$mentor['name']} as your mentor.', 'mentors', 'high')");
                // Create notification for mentor
                $student = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM students WHERE id = $student_id"));
                mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) 
                    VALUES ($mentor_id, 'mentor', 'New Mentee Assigned', '{$student['name']} has been assigned to you as a mentee.', 'mentees', 'high')");
                $message = 'Mentorship pair created successfully!';
            } else {
                $error = 'Error creating pair: ' . mysqli_error($conn);
            }
        }
    } elseif ($action === 'remove_pair') {
        $student_id = intval($_POST['student_id']);
        mysqli_query($conn, "UPDATE students SET assigned_mentor_id = NULL WHERE id = $student_id");
        $message = 'Mentorship pair removed.';
    }
}

// Get statistics
$totalPairs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students WHERE assigned_mentor_id IS NOT NULL"))['c'];
$activePairs = $totalPairs;
$completedPairs = 0;
$avgProgress = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(g.progress) as avg FROM goals g JOIN students s ON g.student_id = s.id WHERE s.assigned_mentor_id IS NOT NULL"))['avg'] ?? 0;

// Get mentorship pairs
$pairs = mysqli_query($conn, "
    SELECT s.id as student_id, s.name as student_name, s.email as student_email, s.created_at as pair_date,
           m.id as mentor_id, m.name as mentor_name, m.email as mentor_email,
           (SELECT COUNT(*) FROM appointments WHERE student_id = s.id AND status = 'completed') as session_count,
           (SELECT AVG(progress) FROM goals WHERE student_id = s.id) as avg_progress,
           (SELECT MAX(appointment_date) FROM appointments WHERE student_id = s.id) as last_session
    FROM students s
    JOIN mentors m ON s.assigned_mentor_id = m.id
    ORDER BY s.created_at DESC
");

// Get unassigned students and mentors for pairing
$unassignedStudents = mysqli_query($conn, "SELECT id, name, email FROM students WHERE assigned_mentor_id IS NULL ORDER BY name");
$mentors = mysqli_query($conn, "SELECT id, name, department FROM mentors ORDER BY name");
$mentorsList = [];
while ($m = mysqli_fetch_assoc($mentors)) $mentorsList[] = $m;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mentorship Pairs - PPST MMS</title>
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
                    <h1>Mentorship Management</h1>
                    <p>Monitor and manage mentorship pairings</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('createPairModal')">
                    <ion-icon name="add-outline"></ion-icon> Create Pairing
                </button>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><ion-icon name="git-network-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Total Pairings</p><h3><?php echo $totalPairs; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><ion-icon name="people-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Active</p><h3><?php echo $activePairs; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><ion-icon name="checkmark-circle-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Completed</p><h3><?php echo $completedPairs; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><ion-icon name="trending-up-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Avg Progress</p><h3><?php echo round($avgProgress); ?>%</h3></div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Active Mentorship Pairs</h3>
                        <p>Current mentor-mentee relationships</p>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($pairs) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Mentor</th>
                                    <th>Student</th>
                                    <th>Sessions</th>
                                    <th>Progress</th>
                                    <th>Last Session</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php mysqli_data_seek($pairs, 0); while ($pair = mysqli_fetch_assoc($pairs)): 
                                    $progress = round($pair['avg_progress'] ?? 0);
                                ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:500;"><?php echo htmlspecialchars($pair['mentor_name']); ?></div>
                                        <div style="font-size:12px;color:#64748b;"><?php echo htmlspecialchars($pair['mentor_email']); ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight:500;"><?php echo htmlspecialchars($pair['student_name']); ?></div>
                                        <div style="font-size:12px;color:#64748b;"><?php echo htmlspecialchars($pair['student_email']); ?></div>
                                    </td>
                                    <td><?php echo $pair['session_count']; ?></td>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <div style="flex:1;height:6px;background:#e5e7eb;border-radius:3px;min-width:60px;">
                                                <div style="height:100%;width:<?php echo $progress; ?>%;background:#3b82f6;border-radius:3px;"></div>
                                            </div>
                                            <span style="font-size:13px;"><?php echo $progress; ?>%</span>
                                        </div>
                                    </td>
                                    <td><?php echo $pair['last_session'] ? date('M d, Y', strtotime($pair['last_session'])) : '-'; ?></td>
                                    <td><span class="badge badge-verified">Active</span></td>
                                    <td>
                                        <div class="action-btns">
                                            <button class="action-btn view" onclick="viewPairDetails(<?php echo htmlspecialchars(json_encode([
                                                'student_id' => $pair['student_id'],
                                                'student_name' => $pair['student_name'],
                                                'student_email' => $pair['student_email'],
                                                'mentor_id' => $pair['mentor_id'],
                                                'mentor_name' => $pair['mentor_name'],
                                                'mentor_email' => $pair['mentor_email'],
                                                'session_count' => $pair['session_count'],
                                                'progress' => $progress,
                                                'last_session' => $pair['last_session'],
                                                'pair_date' => $pair['pair_date']
                                            ])); ?>)" title="View Details"><ion-icon name="eye-outline"></ion-icon></button>
                                            <button class="action-btn delete" onclick="confirmRemovePair(<?php echo $pair['student_id']; ?>, '<?php echo addslashes($pair['student_name']); ?>', '<?php echo addslashes($pair['mentor_name']); ?>')" title="Remove Pair"><ion-icon name="close-outline"></ion-icon></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <ion-icon name="git-network-outline"></ion-icon>
                            <p>No mentorship pairs found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Create Pair Modal -->
    <div class="modal-overlay" id="createPairModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Create Mentorship Pair</h3>
                <button class="modal-close" onclick="closeModal('createPairModal')">&times;</button>
            </div>
            <form method="POST" id="createPairForm" onsubmit="return validatePairForm()">
                <input type="hidden" name="action" value="create_pair">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Select Student *</label>
                        <select name="student_id" id="pair_student" required>
                            <option value="">-- Select Student --</option>
                            <?php mysqli_data_seek($unassignedStudents, 0); while ($s = mysqli_fetch_assoc($unassignedStudents)): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?> (<?php echo htmlspecialchars($s['email']); ?>)</option>
                            <?php endwhile; ?>
                        </select>
                        <span class="validation-error">Please select a student</span>
                    </div>
                    <div class="form-group">
                        <label>Select Mentor *</label>
                        <select name="mentor_id" id="pair_mentor" required>
                            <option value="">-- Select Mentor --</option>
                            <?php foreach ($mentorsList as $m): ?>
                            <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']); ?> - <?php echo htmlspecialchars($m['department']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="validation-error">Please select a mentor</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('createPairModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Pair</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Remove Pair Confirmation Modal -->
    <div class="modal-overlay" id="removePairModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3>Remove Mentorship Pair</h3>
                <button class="modal-close" onclick="closeModal('removePairModal')">&times;</button>
            </div>
            <div class="modal-body" style="text-align:center;">
                <div style="width:60px;height:60px;border-radius:50%;background:#fef3c7;color:#f59e0b;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <ion-icon name="alert-circle-outline" style="font-size:28px;"></ion-icon>
                </div>
                <p style="color:#64748b;">Are you sure you want to remove the mentorship pair between:</p>
                <p style="font-weight:600;margin-top:12px;"><span id="removeMentorName"></span> → <span id="removeStudentName"></span></p>
            </div>
            <div class="modal-footer" style="justify-content:center;">
                <form method="POST" id="removePairForm">
                    <input type="hidden" name="action" value="remove_pair">
                    <input type="hidden" name="student_id" id="remove_student_id">
                    <button type="button" class="btn btn-outline" onclick="closeModal('removePairModal')">Cancel</button>
                    <button type="submit" class="btn" style="background:#f59e0b;color:white;">Remove Pair</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- View Pair Details Modal -->
    <div class="modal-overlay" id="viewPairModal">
        <div class="modal" style="max-width:600px;">
            <div class="modal-header">
                <h3>Mentorship Pair Details</h3>
                <button class="modal-close" onclick="closeModal('viewPairModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">
                    <div style="padding:16px;background:#f8fafc;border-radius:8px;">
                        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
                            <div style="width:40px;height:40px;border-radius:50%;background:#a855f7;color:white;display:flex;align-items:center;justify-content:center;font-weight:600;">
                                <ion-icon name="person-outline" style="font-size:20px;"></ion-icon>
                            </div>
                            <div>
                                <div style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;">Mentor</div>
                                <div style="font-weight:600;font-size:15px;" id="view_mentor_name"></div>
                            </div>
                        </div>
                        <div style="font-size:13px;color:#64748b;" id="view_mentor_email"></div>
                    </div>
                    <div style="padding:16px;background:#f8fafc;border-radius:8px;">
                        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
                            <div style="width:40px;height:40px;border-radius:50%;background:#3b82f6;color:white;display:flex;align-items:center;justify-content:center;font-weight:600;">
                                <ion-icon name="school-outline" style="font-size:20px;"></ion-icon>
                            </div>
                            <div>
                                <div style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;">Student</div>
                                <div style="font-weight:600;font-size:15px;" id="view_student_name"></div>
                            </div>
                        </div>
                        <div style="font-size:13px;color:#64748b;" id="view_student_email"></div>
                    </div>
                </div>
                
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
                    <div style="text-align:center;padding:16px;background:#f8fafc;border-radius:8px;">
                        <div style="font-size:24px;font-weight:600;color:#3b82f6;" id="view_sessions">0</div>
                        <div style="font-size:12px;color:#64748b;margin-top:4px;">Total Sessions</div>
                    </div>
                    <div style="text-align:center;padding:16px;background:#f8fafc;border-radius:8px;">
                        <div style="font-size:24px;font-weight:600;color:#22c55e;" id="view_progress">0%</div>
                        <div style="font-size:12px;color:#64748b;margin-top:4px;">Avg Progress</div>
                    </div>
                    <div style="text-align:center;padding:16px;background:#f8fafc;border-radius:8px;">
                        <div style="font-size:24px;font-weight:600;color:#f59e0b;" id="view_duration">0</div>
                        <div style="font-size:12px;color:#64748b;margin-top:4px;">Days Active</div>
                    </div>
                </div>
                
                <div style="padding:16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                        <ion-icon name="information-circle-outline" style="color:#22c55e;font-size:20px;"></ion-icon>
                        <span style="font-weight:600;font-size:14px;color:#166534;">Pairing Information</span>
                    </div>
                    <div style="font-size:13px;color:#166534;">
                        <div style="margin-bottom:4px;"><strong>Paired Since:</strong> <span id="view_pair_date"></span></div>
                        <div><strong>Last Session:</strong> <span id="view_last_session"></span></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('viewPairModal')">Close</button>
            </div>
        </div>
    </div>

    <style>
        .validation-error { color: #ef4444; font-size: 12px; margin-top: 4px; display: none; }
        .form-group.error select { border-color: #ef4444 !important; }
        .form-group.error .validation-error { display: block; }
    </style>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function validatePairForm() {
            let valid = true;
            ['pair_student', 'pair_mentor'].forEach(id => {
                const el = document.getElementById(id);
                const group = el.closest('.form-group');
                group.classList.remove('error');
                if (!el.value) {
                    group.classList.add('error');
                    valid = false;
                }
            });
            return valid;
        }
        
        function confirmRemovePair(studentId, studentName, mentorName) {
            document.getElementById('remove_student_id').value = studentId;
            document.getElementById('removeStudentName').textContent = studentName;
            document.getElementById('removeMentorName').textContent = mentorName;
            openModal('removePairModal');
        }
        
        function viewPairDetails(pair) {
            document.getElementById('view_mentor_name').textContent = pair.mentor_name;
            document.getElementById('view_mentor_email').textContent = pair.mentor_email;
            document.getElementById('view_student_name').textContent = pair.student_name;
            document.getElementById('view_student_email').textContent = pair.student_email;
            document.getElementById('view_sessions').textContent = pair.session_count;
            document.getElementById('view_progress').textContent = pair.progress + '%';
            
            // Calculate days active
            const pairDate = new Date(pair.pair_date);
            const today = new Date();
            const daysActive = Math.floor((today - pairDate) / (1000 * 60 * 60 * 24));
            document.getElementById('view_duration').textContent = daysActive;
            
            // Format dates
            document.getElementById('view_pair_date').textContent = new Date(pair.pair_date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
            document.getElementById('view_last_session').textContent = pair.last_session ? new Date(pair.last_session).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }) : 'No sessions yet';
            
            openModal('viewPairModal');
        }
    </script>
</body>
</html>
