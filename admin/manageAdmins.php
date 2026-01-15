<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

// Only Super Admin (ID: 1) can access this page
if (!isSuperAdmin()) {
    header("Location: ../unauthorized.php");
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $username = mysqli_real_escape_string($conn, $_POST['username']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                $query = "INSERT INTO admins (name, username, email, password) VALUES ('$name', '$username', '$email', '$password')";
                
                if (mysqli_query($conn, $query)) {
                    $message = 'Admin added successfully!';
                } else {
                    $error = 'Error adding admin: ' . mysqli_error($conn);
                }
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                if ($id == 1) {
                    $error = 'Cannot modify Super Admin account!';
                    break;
                }
                $name = mysqli_real_escape_string($conn, $_POST['name']);
                $username = mysqli_real_escape_string($conn, $_POST['username']);
                $email = mysqli_real_escape_string($conn, $_POST['email']);
                
                $query = "UPDATE admins SET name='$name', username='$username', email='$email' WHERE id=$id";
                
                if (mysqli_query($conn, $query)) {
                    $message = 'Admin updated successfully!';
                } else {
                    $error = 'Error updating admin: ' . mysqli_error($conn);
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                if ($id == 1) {
                    $error = 'Cannot delete Super Admin account!';
                    break;
                }
                if (mysqli_query($conn, "DELETE FROM admins WHERE id=$id")) {
                    $message = 'Admin deleted successfully!';
                } else {
                    $error = 'Error deleting admin: ' . mysqli_error($conn);
                }
                break;
        }
    }
}

$admins = mysqli_query($conn, "SELECT * FROM admins ORDER BY id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins - MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/adminDashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Manage Admins</h1>
                <button class="btn btn-primary" onclick="openModal('addModal')">
                    <ion-icon name="add-outline"></ion-icon> Add Admin
                </button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="alert alert-warning">
                <ion-icon name="shield-outline"></ion-icon> 
                This page is only accessible to the Super Admin (ID: 1).
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2>Admin Accounts</h2>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($admin = mysqli_fetch_assoc($admins)): ?>
                            <tr>
                                <td><?php echo $admin['id']; ?> <?php echo $admin['id'] == 1 ? '<span class="badge badge-approved">Super</span>' : ''; ?></td>
                                <td><?php echo htmlspecialchars($admin['name']); ?></td>
                                <td><?php echo htmlspecialchars($admin['username']); ?></td>
                                <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($admin['created_at'])); ?></td>
                                <td>
                                    <?php if ($admin['id'] != 1): ?>
                                    <div class="action-btns">
                                        <button class="action-btn edit" onclick="editAdmin(<?php echo htmlspecialchars(json_encode($admin)); ?>)">
                                            <ion-icon name="create-outline"></ion-icon>
                                        </button>
                                        <button class="action-btn delete" onclick="deleteAdmin(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['name']); ?>')">
                                            <ion-icon name="trash-outline"></ion-icon>
                                        </button>
                                    </div>
                                    <?php else: ?>
                                    <em style="color: #666;">Protected</em>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Add New Admin</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Admin</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Admin</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" id="edit_name" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" id="edit_username" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="edit_email" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Admin</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 400px;">
            <div class="modal-header">
                <h3>Delete Admin</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-body">
                    <div style="text-align: center; padding: 20px 0;">
                        <ion-icon name="warning-outline" style="font-size: 48px; color: #ef4444; margin-bottom: 16px;"></ion-icon>
                        <p style="color: #64748b;">Are you sure you want to delete admin: <strong id="delete_name"></strong>?</p>
                        <p style="color: #94a3b8; font-size: 13px; margin-top: 8px;">This action cannot be undone.</p>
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
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function editAdmin(admin) {
            document.getElementById('edit_id').value = admin.id;
            document.getElementById('edit_name').value = admin.name;
            document.getElementById('edit_username').value = admin.username;
            document.getElementById('edit_email').value = admin.email;
            openModal('editModal');
        }
        
        function deleteAdmin(id, name) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_name').textContent = name;
            openModal('deleteModal');
        }
    </script>
</body>
</html>
