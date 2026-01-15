<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $title = mysqli_real_escape_string($conn, $_POST['title']);
                $msg = mysqli_real_escape_string($conn, $_POST['message']);
                $target = mysqli_real_escape_string($conn, $_POST['target_audience']);
                $admin_id = $_SESSION['user_id'];
                
                $query = "INSERT INTO announcements (title, message, target_audience, admin_id) 
                          VALUES ('$title', '$msg', '$target', $admin_id)";
                
                if (mysqli_query($conn, $query)) {
                    $message = 'Announcement posted successfully!';
                } else {
                    $error = 'Error posting announcement: ' . mysqli_error($conn);
                }
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $title = mysqli_real_escape_string($conn, $_POST['title']);
                $msg = mysqli_real_escape_string($conn, $_POST['message']);
                $target = mysqli_real_escape_string($conn, $_POST['target_audience']);
                
                $query = "UPDATE announcements SET title='$title', message='$msg', target_audience='$target' WHERE id=$id";
                
                if (mysqli_query($conn, $query)) {
                    $message = 'Announcement updated successfully!';
                } else {
                    $error = 'Error updating announcement: ' . mysqli_error($conn);
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                if (mysqli_query($conn, "DELETE FROM announcements WHERE id=$id")) {
                    $message = 'Announcement deleted successfully!';
                } else {
                    $error = 'Error deleting announcement: ' . mysqli_error($conn);
                }
                break;
        }
    }
}

$announcements = mysqli_query($conn, "
    SELECT a.*, ad.name as admin_name 
    FROM announcements a 
    LEFT JOIN admins ad ON a.admin_id = ad.id 
    ORDER BY a.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/adminDashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Announcements</h1>
                <button class="btn btn-primary" onclick="openModal('addModal')">
                    <ion-icon name="add-outline"></ion-icon> New Announcement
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
                    <h2>All Announcements</h2>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Target</th>
                                <th>Posted By</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($ann = mysqli_fetch_assoc($announcements)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ann['title']); ?></td>
                                <td><span class="badge badge-<?php echo strtolower($ann['target_audience']); ?>"><?php echo $ann['target_audience']; ?></span></td>
                                <td><?php echo htmlspecialchars($ann['admin_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($ann['created_at'])); ?></td>
                                <td>
                                    <div class="action-btns">
                                        <button class="action-btn view" onclick="viewAnnouncement(<?php echo htmlspecialchars(json_encode($ann)); ?>)">
                                            <ion-icon name="eye-outline"></ion-icon>
                                        </button>
                                        <button class="action-btn edit" onclick="editAnnouncement(<?php echo htmlspecialchars(json_encode($ann)); ?>)">
                                            <ion-icon name="create-outline"></ion-icon>
                                        </button>
                                        <button class="action-btn delete" onclick="deleteAnnouncement(<?php echo $ann['id']; ?>)">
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
    
    <!-- Add Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3>New Announcement</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea name="message" rows="5" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Target Audience</label>
                        <select name="target_audience" required>
                            <option value="All">All</option>
                            <option value="Students">Students Only</option>
                            <option value="Mentors">Mentors Only</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Post Announcement</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Modal -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="view_title"></h3>
                <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p id="view_message" style="white-space: pre-wrap;"></p>
                <hr style="margin: 15px 0;">
                <small id="view_meta" style="color: #666;"></small>
            </div>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Announcement</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" id="edit_title" required>
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea name="message" id="edit_message" rows="5" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Target Audience</label>
                        <select name="target_audience" id="edit_target" required>
                            <option value="All">All</option>
                            <option value="Students">Students Only</option>
                            <option value="Mentors">Mentors Only</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 400px;">
            <div class="modal-header">
                <h3>Delete Announcement</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-body">
                    <div style="text-align: center; padding: 20px 0;">
                        <ion-icon name="warning-outline" style="font-size: 48px; color: #ef4444; margin-bottom: 16px;"></ion-icon>
                        <p style="color: #64748b;">Are you sure you want to delete this announcement?</p>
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
        
        function viewAnnouncement(ann) {
            document.getElementById('view_title').textContent = ann.title;
            document.getElementById('view_message').textContent = ann.message;
            document.getElementById('view_meta').textContent = 'Posted by ' + ann.admin_name + ' | Target: ' + ann.target_audience;
            openModal('viewModal');
        }
        
        function editAnnouncement(ann) {
            document.getElementById('edit_id').value = ann.id;
            document.getElementById('edit_title').value = ann.title;
            document.getElementById('edit_message').value = ann.message;
            document.getElementById('edit_target').value = ann.target_audience;
            openModal('editModal');
        }
        
        function deleteAnnouncement(id) {
            document.getElementById('delete_id').value = id;
            openModal('deleteModal');
        }
    </script>
</body>
</html>
