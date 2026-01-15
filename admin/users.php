<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_student') {
        $matric_no = mysqli_real_escape_string($conn, trim($_POST['matric_no']));
        $name = mysqli_real_escape_string($conn, trim($_POST['name']));
        $email = mysqli_real_escape_string($conn, trim($_POST['email']));
        $program = mysqli_real_escape_string($conn, trim($_POST['program']));
        $password = $_POST['password'];
        
        // Validation
        if (empty($matric_no) || empty($name) || empty($email) || empty($program) || empty($password)) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            // Check if email exists
            $check = mysqli_query($conn, "SELECT id FROM students WHERE email = '$email'");
            if (mysqli_num_rows($check) > 0) {
                $error = 'Email already exists.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                if (mysqli_query($conn, "INSERT INTO students (matric_no, name, email, program, password) VALUES ('$matric_no', '$name', '$email', '$program', '$hashedPassword')")) {
                    $message = 'Student added successfully!';
                } else {
                    $error = 'Error adding student: ' . mysqli_error($conn);
                }
            }
        }
    } elseif ($action === 'add_mentor') {
        $staff_id = mysqli_real_escape_string($conn, trim($_POST['staff_id']));
        $name = mysqli_real_escape_string($conn, trim($_POST['name']));
        $email = mysqli_real_escape_string($conn, trim($_POST['email']));
        $department = mysqli_real_escape_string($conn, trim($_POST['department']));
        $password = $_POST['password'];
        
        if (empty($staff_id) || empty($name) || empty($email) || empty($department) || empty($password)) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $check = mysqli_query($conn, "SELECT id FROM mentors WHERE email = '$email'");
            if (mysqli_num_rows($check) > 0) {
                $error = 'Email already exists.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                if (mysqli_query($conn, "INSERT INTO mentors (staff_id, name, email, department, password) VALUES ('$staff_id', '$name', '$email', '$department', '$hashedPassword')")) {
                    $message = 'Mentor added successfully!';
                } else {
                    $error = 'Error adding mentor: ' . mysqli_error($conn);
                }
            }
        }
    } elseif ($action === 'delete_student') {
        $id = intval($_POST['id']);
        mysqli_query($conn, "DELETE FROM mentorships WHERE student_id = $id");
        mysqli_query($conn, "DELETE FROM appointments WHERE student_id = $id");
        mysqli_query($conn, "DELETE FROM notifications WHERE user_id = $id AND user_type = 'student'");
        mysqli_query($conn, "DELETE FROM students WHERE id = $id");
        $message = 'Student deleted successfully!';
    } elseif ($action === 'delete_mentor') {
        $id = intval($_POST['id']);
        mysqli_query($conn, "DELETE FROM mentorships WHERE mentor_id = $id");
        mysqli_query($conn, "DELETE FROM appointments WHERE mentor_id = $id");
        mysqli_query($conn, "DELETE FROM notifications WHERE user_id = $id AND user_type = 'mentor'");
        mysqli_query($conn, "DELETE FROM mentors WHERE id = $id");
        $message = 'Mentor deleted successfully!';
    } elseif ($action === 'edit_student') {
        $id = intval($_POST['id']);
        $name = mysqli_real_escape_string($conn, trim($_POST['name']));
        $email = mysqli_real_escape_string($conn, trim($_POST['email']));
        $program = mysqli_real_escape_string($conn, trim($_POST['program']));
        
        if (empty($name) || empty($email) || empty($program)) {
            $error = 'All fields are required.';
        } else {
            mysqli_query($conn, "UPDATE students SET name='$name', email='$email', program='$program' WHERE id=$id");
            $message = 'Student updated successfully!';
        }
    } elseif ($action === 'edit_mentor') {
        $id = intval($_POST['id']);
        $name = mysqli_real_escape_string($conn, trim($_POST['name']));
        $email = mysqli_real_escape_string($conn, trim($_POST['email']));
        $department = mysqli_real_escape_string($conn, trim($_POST['department']));
        
        if (empty($name) || empty($email) || empty($department)) {
            $error = 'All fields are required.';
        } else {
            mysqli_query($conn, "UPDATE mentors SET name='$name', email='$email', department='$department' WHERE id=$id");
            $message = 'Mentor updated successfully!';
        }
    }
}

// Get counts
$totalStudents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students"))['c'];
$totalMentors = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM mentors"))['c'];
$totalAdmins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM admins"))['c'];
$totalUsers = $totalStudents + $totalMentors + $totalAdmins;

// Get filter
$roleFilter = isset($_GET['role']) ? $_GET['role'] : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Get users
$users = [];
if (!$roleFilter || $roleFilter === 'student') {
    $where = $search ? "WHERE name LIKE '%$search%' OR email LIKE '%$search%'" : '';
    $result = mysqli_query($conn, "SELECT id, matric_no as uid, name, email, program as department, 'student' as role FROM students $where");
    while ($row = mysqli_fetch_assoc($result)) $users[] = $row;
}
if (!$roleFilter || $roleFilter === 'mentor') {
    $where = $search ? "WHERE name LIKE '%$search%' OR email LIKE '%$search%'" : '';
    $result = mysqli_query($conn, "SELECT id, staff_id as uid, name, email, department, 'mentor' as role FROM mentors $where");
    while ($row = mysqli_fetch_assoc($result)) $users[] = $row;
}
if (!$roleFilter || $roleFilter === 'admin') {
    $where = $search ? "WHERE name LIKE '%$search%' OR email LIKE '%$search%'" : '';
    $result = mysqli_query($conn, "SELECT id, '' as uid, name, email, 'Administration' as department, 'admin' as role FROM admins $where");
    while ($row = mysqli_fetch_assoc($result)) $users[] = $row;
}
usort($users, function($a, $b) { return strcmp($a['name'], $b['name']); });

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
    <title>User Management - PPST MMS</title>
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
                    <h1>User Management</h1>
                    <p>Manage system users and their roles</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('addUserModal')">
                    <ion-icon name="add-outline"></ion-icon> Add User
                </button>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><ion-icon name="people-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Total Users</p><h3><?php echo $totalUsers; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><ion-icon name="school-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Students</p><h3><?php echo $totalStudents; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><ion-icon name="person-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Mentors</p><h3><?php echo $totalMentors; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><ion-icon name="shield-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Admins</p><h3><?php echo $totalAdmins; ?></h3></div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>User Directory</h3>
                        <p>Search and manage all system users</p>
                    </div>
                </div>
                <div class="card-body">
                    <div style="display:flex;gap:16px;margin-bottom:20px;flex-wrap:wrap;">
                        <form method="GET" style="flex:1;min-width:200px;position:relative;">
                            <ion-icon name="search-outline" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#9ca3af;"></ion-icon>
                            <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>" style="width:100%;padding:10px 16px 10px 40px;border:1px solid #e5e7eb;border-radius:8px;">
                            <input type="hidden" name="role" value="<?php echo htmlspecialchars($roleFilter); ?>">
                        </form>
                        <select onchange="window.location.href='?role='+this.value" style="padding:10px 16px;border:1px solid #e5e7eb;border-radius:8px;min-width:150px;">
                            <option value="">All Roles</option>
                            <option value="student" <?php echo $roleFilter==='student'?'selected':''; ?>>Students</option>
                            <option value="mentor" <?php echo $roleFilter==='mentor'?'selected':''; ?>>Mentors</option>
                            <option value="admin" <?php echo $roleFilter==='admin'?'selected':''; ?>>Admins</option>
                        </select>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Department/Program</th>
                                    <th>Role</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i=0; foreach ($users as $user): $color=$colors[$i%count($colors)]; $i++; ?>
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:12px;">
                                            <div style="width:40px;height:40px;border-radius:50%;background:<?php echo $color; ?>;display:flex;align-items:center;justify-content:center;color:white;font-weight:600;font-size:14px;">
                                                <?php echo getInitials($user['name']); ?>
                                            </div>
                                            <div>
                                                <div style="font-weight:500;"><?php echo htmlspecialchars($user['name']); ?></div>
                                                <div style="font-size:13px;color:#64748b;"><?php echo htmlspecialchars($user['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['department']); ?></td>
                                    <td><span class="badge badge-<?php echo $user['role']==='student'?'approved':($user['role']==='mentor'?'verified':'pending'); ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                    <td>
                                        <div class="action-btns">
                                            <?php if ($user['role'] !== 'admin'): ?>
                                            <button class="action-btn edit" onclick="openEditModal('<?php echo $user['role']; ?>', <?php echo $user['id']; ?>, '<?php echo addslashes($user['name']); ?>', '<?php echo addslashes($user['email']); ?>', '<?php echo addslashes($user['department']); ?>')"><ion-icon name="create-outline"></ion-icon></button>
                                            <button class="action-btn delete" onclick="confirmDeleteUser('<?php echo $user['role']; ?>', <?php echo $user['id']; ?>, '<?php echo addslashes($user['name']); ?>')"><ion-icon name="trash-outline"></ion-icon></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add User Modal -->
    <div class="modal-overlay" id="addUserModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Add New User</h3>
                <button class="modal-close" onclick="closeModal('addUserModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>User Type</label>
                    <select id="userType" onchange="toggleUserForm()">
                        <option value="student">Student</option>
                        <option value="mentor">Mentor</option>
                    </select>
                </div>
                
                <form method="POST" id="addStudentForm" onsubmit="return validateAddForm('student')">
                    <input type="hidden" name="action" value="add_student">
                    <div class="form-group">
                        <label>Matric Number *</label>
                        <input type="text" name="matric_no" id="s_matric" required>
                        <span class="validation-error">Matric number is required</span>
                    </div>
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="name" id="s_name" required>
                        <span class="validation-error">Name is required</span>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="s_email" required>
                        <span class="validation-error">Valid email is required</span>
                    </div>
                    <div class="form-group">
                        <label>Program *</label>
                        <select name="program" id="s_program" required>
                            <option value="">-- Select Program --</option>
                            <option value="Foundation of Science">Foundation of Science</option>
                            <option value="Foundation of Information Technology">Foundation of Information Technology</option>
                            <option value="Foundation of Agriscience">Foundation of Agriscience</option>
                            <option value="Foundation of Social Science">Foundation of Social Science</option>
                        </select>
                        <span class="validation-error">Program is required</span>
                    </div>
                    <div class="form-group">
                        <label>Password * (min 6 characters)</label>
                        <input type="password" name="password" id="s_password" required minlength="6">
                        <span class="validation-error">Password must be at least 6 characters</span>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Student</button>
                    </div>
                </form>
                
                <form method="POST" id="addMentorForm" style="display:none;" onsubmit="return validateAddForm('mentor')">
                    <input type="hidden" name="action" value="add_mentor">
                    <div class="form-group">
                        <label>Staff ID *</label>
                        <input type="text" name="staff_id" id="m_staff" required>
                        <span class="validation-error">Staff ID is required</span>
                    </div>
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="name" id="m_name" required>
                        <span class="validation-error">Name is required</span>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="m_email" required>
                        <span class="validation-error">Valid email is required</span>
                    </div>
                    <div class="form-group">
                        <label>Department *</label>
                        <input type="text" name="department" id="m_dept" required>
                        <span class="validation-error">Department is required</span>
                    </div>
                    <div class="form-group">
                        <label>Password * (min 6 characters)</label>
                        <input type="password" name="password" id="m_password" required minlength="6">
                        <span class="validation-error">Password must be at least 6 characters</span>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Mentor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div class="modal-overlay" id="editUserModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit User</h3>
                <button class="modal-close" onclick="closeModal('editUserModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST" id="editUserForm" onsubmit="return validateEditForm()">
                    <input type="hidden" name="action" id="edit_action">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="name" id="edit_name" required>
                        <span class="validation-error">Name is required</span>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="edit_email" required>
                        <span class="validation-error">Valid email is required</span>
                    </div>
                    <div class="form-group" id="edit_dept_group">
                        <label id="edit_dept_label">Department/Program *</label>
                        <select name="program" id="edit_program">
                            <option value="">-- Select Program --</option>
                            <option value="Foundation of Science">Foundation of Science</option>
                            <option value="Foundation of Information Technology">Foundation of Information Technology</option>
                            <option value="Foundation of Agriscience">Foundation of Agriscience</option>
                            <option value="Foundation of Social Science">Foundation of Social Science</option>
                        </select>
                        <input type="text" name="department" id="edit_department" style="display:none;">
                        <span class="validation-error">This field is required</span>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" onclick="closeModal('editUserModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3>Delete User</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body" style="text-align:center;">
                <div style="width:60px;height:60px;border-radius:50%;background:#fee2e2;color:#ef4444;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <ion-icon name="trash-outline" style="font-size:28px;"></ion-icon>
                </div>
                <p style="color:#64748b;">Are you sure you want to delete <strong id="deleteUserName"></strong>?</p>
                <p style="color:#ef4444;font-size:13px;margin-top:8px;">This action cannot be undone.</p>
            </div>
            <div class="modal-footer" style="justify-content:center;">
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="action" id="delete_action">
                    <input type="hidden" name="id" id="delete_id">
                    <button type="button" class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger" style="background:#ef4444;color:white;">Delete</button>
                </form>
            </div>
        </div>
    </div>

    <style>
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .validation-error { color: #ef4444; font-size: 12px; margin-top: 4px; display: none; }
        .form-group.error input { border-color: #ef4444 !important; }
        .form-group.error .validation-error { display: block; }
    </style>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function toggleUserForm() {
            const type = document.getElementById('userType').value;
            document.getElementById('addStudentForm').style.display = type === 'student' ? 'block' : 'none';
            document.getElementById('addMentorForm').style.display = type === 'mentor' ? 'block' : 'none';
        }
        
        function openEditModal(role, id, name, email, dept) {
            document.getElementById('edit_action').value = 'edit_' + role;
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_email').value = email;
            
            if (role === 'student') {
                document.getElementById('edit_dept_label').textContent = 'Program *';
                document.getElementById('edit_program').style.display = 'block';
                document.getElementById('edit_program').value = dept;
                document.getElementById('edit_department').style.display = 'none';
            } else {
                document.getElementById('edit_dept_label').textContent = 'Department *';
                document.getElementById('edit_department').style.display = 'block';
                document.getElementById('edit_department').value = dept;
                document.getElementById('edit_program').style.display = 'none';
            }
            openModal('editUserModal');
        }
        
        function confirmDeleteUser(role, id, name) {
            document.getElementById('delete_action').value = 'delete_' + role;
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteUserName').textContent = name;
            openModal('deleteModal');
        }
        
        function validateAddForm(type) {
            let valid = true;
            const prefix = type === 'student' ? 's_' : 'm_';
            const fields = type === 'student' ? ['matric', 'name', 'email', 'program', 'password'] : ['staff', 'name', 'email', 'dept', 'password'];
            
            fields.forEach(f => {
                const el = document.getElementById(prefix + f);
                const group = el.closest('.form-group');
                group.classList.remove('error');
                
                if (!el.value.trim()) {
                    group.classList.add('error');
                    valid = false;
                }
                if (f === 'email' && el.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value)) {
                    group.classList.add('error');
                    valid = false;
                }
                if (f === 'password' && el.value.length < 6) {
                    group.classList.add('error');
                    valid = false;
                }
            });
            return valid;
        }
        
        function validateEditForm() {
            let valid = true;
            ['edit_name', 'edit_email'].forEach(id => {
                const el = document.getElementById(id);
                const group = el.closest('.form-group');
                group.classList.remove('error');
                if (!el.value.trim()) {
                    group.classList.add('error');
                    valid = false;
                }
            });
            
            const email = document.getElementById('edit_email');
            if (email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
                email.closest('.form-group').classList.add('error');
                valid = false;
            }
            return valid;
        }
    </script>
</body>
</html>
