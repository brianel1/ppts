<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $matric_no = mysqli_real_escape_string($conn, $_POST['matric_no']);
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $program = mysqli_real_escape_string($conn, $_POST['program']);
                $cgpa = floatval($_POST['cgpa']);
                $mentor_id = !empty($_POST['mentor_id']) ? intval($_POST['mentor_id']) : 'NULL';
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                $query = "INSERT INTO students (matric_no, name, email, program, cgpa, assigned_mentor_id, password) 
                          VALUES ('$matric_no', '$name', '$email', '$program', $cgpa, $mentor_id, '$password')";
                
                if (mysqli_query($conn, $query)) {
                    $message = 'Student added successfully!';
                } else {
                    $error = 'Error adding student: ' . mysqli_error($conn);
                }
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $matric_no = mysqli_real_escape_string($conn, $_POST['matric_no']);
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $program = mysqli_real_escape_string($conn, $_POST['program']);
                $cgpa = floatval($_POST['cgpa']);
                $mentor_id = !empty($_POST['mentor_id']) ? intval($_POST['mentor_id']) : 'NULL';
                
                $query = "UPDATE students SET matric_no='$matric_no', name='$name', email='$email', 
                          program='$program', cgpa=$cgpa, assigned_mentor_id=$mentor_id WHERE id=$id";
                
                if (mysqli_query($conn, $query)) {
                    $message = 'Student updated successfully!';
                } else {
                    $error = 'Error updating student: ' . mysqli_error($conn);
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                if (mysqli_query($conn, "DELETE FROM students WHERE id=$id")) {
                    $message = 'Student deleted successfully!';
                } else {
                    $error = 'Error deleting student: ' . mysqli_error($conn);
                }
                break;
        }
    }
}

// Get sorting parameters
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

$validSorts = ['name', 'matric_no', 'cgpa', 'program'];
if (!in_array($sort, $validSorts)) $sort = 'name';

$whereClause = $search ? "WHERE s.name LIKE '%$search%' OR s.matric_no LIKE '%$search%'" : '';

$students = mysqli_query($conn, "
    SELECT s.*, m.name as mentor_name 
    FROM students s 
    LEFT JOIN mentors m ON s.assigned_mentor_id = m.id 
    $whereClause
    ORDER BY s.$sort $order
");

$mentors = mysqli_query($conn, "SELECT id, name FROM mentors ORDER BY name");
$mentorsList = [];
while ($m = mysqli_fetch_assoc($mentors)) {
    $mentorsList[] = $m;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/adminDashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Manage Students</h1>
                <button class="btn btn-primary" onclick="openModal('addModal')">
                    <ion-icon name="add-outline"></ion-icon> Add Student
                </button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2>Students List</h2>
                    <div class="search-filter">
                        <form method="GET" class="search-box">
                            <ion-icon name="search-outline"></ion-icon>
                            <input type="text" name="search" placeholder="Search students..." value="<?php echo htmlspecialchars($search); ?>">
                        </form>
                        <select class="filter-select" onchange="window.location.href='?sort='+this.value+'&order=<?php echo $order; ?>&search=<?php echo urlencode($search); ?>'">
                            <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Sort by Name</option>
                            <option value="matric_no" <?php echo $sort === 'matric_no' ? 'selected' : ''; ?>>Sort by Matric No</option>
                            <option value="cgpa" <?php echo $sort === 'cgpa' ? 'selected' : ''; ?>>Sort by CGPA</option>
                            <option value="program" <?php echo $sort === 'program' ? 'selected' : ''; ?>>Sort by Program</option>
                        </select>
                        <select class="filter-select" onchange="window.location.href='?sort=<?php echo $sort; ?>&order='+this.value+'&search=<?php echo urlencode($search); ?>'">
                            <option value="ASC" <?php echo $order === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                            <option value="DESC" <?php echo $order === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Matric No</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Program</th>
                                <th>CGPA</th>
                                <th>Mentor</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($student = mysqli_fetch_assoc($students)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['matric_no']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo htmlspecialchars($student['program']); ?></td>
                                <td><?php echo number_format($student['cgpa'], 2); ?></td>
                                <td><?php echo $student['mentor_name'] ? htmlspecialchars($student['mentor_name']) : '<em>Not assigned</em>'; ?></td>
                                <td>
                                    <div class="action-btns">
                                        <button class="action-btn edit" onclick="editStudent(<?php echo htmlspecialchars(json_encode($student)); ?>)">
                                            <ion-icon name="create-outline"></ion-icon>
                                        </button>
                                        <button class="action-btn delete" onclick="deleteStudent(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['name']); ?>')">
                                            <ion-icon name="trash-outline"></ion-icon>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add Student Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Add New Student</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Matric Number</label>
                        <input type="text" name="matric_no" required>
                    </div>
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Program</label>
                        <select name="program" required>
                            <option value="">-- Select Program --</option>
                            <option value="Foundation of Science">Foundation of Science</option>
                            <option value="Foundation of Information Technology">Foundation of Information Technology</option>
                            <option value="Foundation of Agriscience">Foundation of Agriscience</option>
                            <option value="Foundation of Social Science">Foundation of Social Science</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>CGPA</label>
                        <input type="number" name="cgpa" step="0.01" min="0" max="4" value="0">
                    </div>
                    <div class="form-group">
                        <label>Assigned Mentor</label>
                        <select name="mentor_id">
                            <option value="">-- Select Mentor --</option>
                            <?php foreach ($mentorsList as $mentor): ?>
                            <option value="<?php echo $mentor['id']; ?>"><?php echo htmlspecialchars($mentor['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Student Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Student</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Matric Number</label>
                        <input type="text" name="matric_no" id="edit_matric_no" required>
                    </div>
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" id="edit_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="edit_email" required>
                    </div>
                    <div class="form-group">
                        <label>Program</label>
                        <select name="program" id="edit_program" required>
                            <option value="">-- Select Program --</option>
                            <option value="Foundation of Science">Foundation of Science</option>
                            <option value="Foundation of Information Technology">Foundation of Information Technology</option>
                            <option value="Foundation of Agriscience">Foundation of Agriscience</option>
                            <option value="Foundation of Social Science">Foundation of Social Science</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>CGPA</label>
                        <input type="number" name="cgpa" id="edit_cgpa" step="0.01" min="0" max="4">
                    </div>
                    <div class="form-group">
                        <label>Assigned Mentor</label>
                        <select name="mentor_id" id="edit_mentor_id">
                            <option value="">-- Select Mentor --</option>
                            <?php foreach ($mentorsList as $mentor): ?>
                            <option value="<?php echo $mentor['id']; ?>"><?php echo htmlspecialchars($mentor['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Student</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Form -->
    <form id="deleteForm" method="POST" style="display:none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="delete_id">
    </form>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3>Delete Student</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body" style="text-align:center;">
                <div style="width:60px;height:60px;border-radius:50%;background:#fee2e2;color:#ef4444;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <ion-icon name="trash-outline" style="font-size:28px;"></ion-icon>
                </div>
                <p style="color:#64748b;">Are you sure you want to delete <strong id="deleteStudentName"></strong>?</p>
                <p style="color:#ef4444;font-size:13px;margin-top:8px;">This action cannot be undone.</p>
            </div>
            <div class="modal-footer" style="justify-content:center;">
                <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="confirmDelete()" style="background:#ef4444;color:white;">Delete</button>
            </div>
        </div>
    </div>
    
    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        function editStudent(student) {
            document.getElementById('edit_id').value = student.id;
            document.getElementById('edit_matric_no').value = student.matric_no;
            document.getElementById('edit_name').value = student.name;
            document.getElementById('edit_email').value = student.email;
            document.getElementById('edit_program').value = student.program;
            document.getElementById('edit_cgpa').value = student.cgpa;
            document.getElementById('edit_mentor_id').value = student.assigned_mentor_id || '';
            openModal('editModal');
        }
        
        function deleteStudent(id, name) {
            document.getElementById('delete_id').value = id;
            document.getElementById('deleteStudentName').textContent = name;
            openModal('deleteModal');
        }
        
        function confirmDelete() {
            document.getElementById('deleteForm').submit();
        }
    </script>
</body>
</html>
