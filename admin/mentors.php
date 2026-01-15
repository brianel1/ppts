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
                $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $department = mysqli_real_escape_string($conn, $_POST['department']);
                $expertise = mysqli_real_escape_string($conn, $_POST['expertise']);
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                $query = "INSERT INTO mentors (staff_id, name, email, department, expertise, password) 
                          VALUES ('$staff_id', '$name', '$email', '$department', '$expertise', '$password')";
                
                if (mysqli_query($conn, $query)) {
                    $message = 'Mentor added successfully!';
                } else {
                    $error = 'Error adding mentor: ' . mysqli_error($conn);
                }
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $department = mysqli_real_escape_string($conn, $_POST['department']);
                $expertise = mysqli_real_escape_string($conn, $_POST['expertise']);
                
                $query = "UPDATE mentors SET staff_id='$staff_id', name='$name', email='$email', 
                          department='$department', expertise='$expertise' WHERE id=$id";
                
                if (mysqli_query($conn, $query)) {
                    $message = 'Mentor updated successfully!';
                } else {
                    $error = 'Error updating mentor: ' . mysqli_error($conn);
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                if (mysqli_query($conn, "DELETE FROM mentors WHERE id=$id")) {
                    $message = 'Mentor deleted successfully!';
                } else {
                    $error = 'Error deleting mentor: ' . mysqli_error($conn);
                }
                break;
        }
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$whereClause = $search ? "WHERE name LIKE '%$search%' OR staff_id LIKE '%$search%' OR department LIKE '%$search%'" : '';

$mentors = mysqli_query($conn, "SELECT * FROM mentors $whereClause ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Mentors - MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/adminDashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Manage Mentors</h1>
                <button class="btn btn-primary" onclick="openModal('addModal')">
                    <ion-icon name="add-outline"></ion-icon> Add Mentor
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
                    <h2>Mentors List</h2>
                    <form method="GET" class="search-box">
                        <ion-icon name="search-outline"></ion-icon>
                        <input type="text" name="search" placeholder="Search mentors..." value="<?php echo htmlspecialchars($search); ?>">
                    </form>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Staff ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Expertise</th>
                                <th>Mentees</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($mentor = mysqli_fetch_assoc($mentors)): 
                                $menteeCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM students WHERE assigned_mentor_id = {$mentor['id']}"))['count'];
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mentor['staff_id']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['name']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['email']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['department']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['expertise']); ?></td>
                                <td><?php echo $menteeCount; ?></td>
                                <td>
                                    <div class="action-btns">
                                        <button class="action-btn edit" onclick="editMentor(<?php echo htmlspecialchars(json_encode($mentor)); ?>)">
                                            <ion-icon name="create-outline"></ion-icon>
                                        </button>
                                        <button class="action-btn delete" onclick="deleteMentor(<?php echo $mentor['id']; ?>, '<?php echo htmlspecialchars($mentor['name']); ?>')">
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
    
    <!-- Add Mentor Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Add New Mentor</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Staff ID</label>
                        <input type="text" name="staff_id" required>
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
                        <label>Department</label>
                        <input type="text" name="department" required>
                    </div>
                    <div class="form-group">
                        <label>Expertise</label>
                        <input type="text" name="expertise">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Mentor</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Mentor Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Mentor</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Staff ID</label>
                        <input type="text" name="staff_id" id="edit_staff_id" required>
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
                        <label>Department</label>
                        <input type="text" name="department" id="edit_department" required>
                    </div>
                    <div class="form-group">
                        <label>Expertise</label>
                        <input type="text" name="expertise" id="edit_expertise">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Mentor</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 400px;">
            <div class="modal-header">
                <h3>Delete Mentor</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-body">
                    <div style="text-align: center; padding: 20px 0;">
                        <ion-icon name="warning-outline" style="font-size: 48px; color: #ef4444; margin-bottom: 16px;"></ion-icon>
                        <p style="color: #64748b;">Are you sure you want to delete mentor: <strong id="delete_name"></strong>?</p>
                        <p style="color: #94a3b8; font-size: 13px; margin-top: 8px;">This action cannot be undone. All associated data will be removed.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        function editMentor(mentor) {
            document.getElementById('edit_id').value = mentor.id;
            document.getElementById('edit_staff_id').value = mentor.staff_id;
            document.getElementById('edit_name').value = mentor.name;
            document.getElementById('edit_email').value = mentor.email;
            document.getElementById('edit_department').value = mentor.department;
            document.getElementById('edit_expertise').value = mentor.expertise;
            openModal('editModal');
        }
        
        function deleteMentor(id, name) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_name').textContent = name;
            openModal('deleteModal');
        }
    </script>
</body>
</html>
