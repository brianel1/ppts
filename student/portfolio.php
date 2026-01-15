<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['student']);

$student_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'upload' && isset($_FILES['file'])) {
        $file = $_FILES['file'];
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        $file_type = mysqli_real_escape_string($conn, $_POST['file_type']);
        $category = mysqli_real_escape_string($conn, $_POST['category']);
        
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 10 * 1024 * 1024; // 10MB
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
                $upload_dir = '../uploads/portfolio/' . $student_id . '/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_filename = uniqid() . '_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    $file_size = $file['size'];
                    $original_name = mysqli_real_escape_string($conn, $file['name']);
                    
                    $query = "INSERT INTO portfolio (student_id, title, file_name, file_path, file_type, category, file_size) 
                              VALUES ($student_id, '$title', '$original_name', '$file_path', '$file_type', '$category', $file_size)";
                    
                    if (mysqli_query($conn, $query)) {
                        // Update storage used
                        mysqli_query($conn, "UPDATE students SET storage_used = storage_used + $file_size WHERE id = $student_id");
                        $message = 'File uploaded successfully!';
                    } else {
                        $error = 'Database error: ' . mysqli_error($conn);
                    }
                } else {
                    $error = 'Failed to upload file.';
                }
            } else {
                $error = 'Invalid file type or size too large (max 10MB).';
            }
        } else {
            $error = 'Error uploading file.';
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id']);
        
        // Get file info
        $file_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT file_path, file_size FROM portfolio WHERE id = $id AND student_id = $student_id"));
        
        if ($file_info) {
            // Delete file
            if (file_exists($file_info['file_path'])) {
                unlink($file_info['file_path']);
            }
            
            // Delete from database
            mysqli_query($conn, "DELETE FROM portfolio WHERE id = $id AND student_id = $student_id");
            
            // Update storage
            mysqli_query($conn, "UPDATE students SET storage_used = storage_used - {$file_info['file_size']} WHERE id = $student_id");
            
            $message = 'Item deleted successfully!';
        }
    }
}

// Get student storage info
$student = mysqli_fetch_assoc(mysqli_query($conn, "SELECT storage_used, storage_limit FROM students WHERE id = $student_id"));
$storage_used = $student['storage_used'] ?? 0;
$storage_limit = $student['storage_limit'] ?? 104857600; // 100MB default
$storage_percent = ($storage_limit > 0) ? round(($storage_used / $storage_limit) * 100) : 0;

// Get portfolio stats
$totalItems = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM portfolio WHERE student_id = $student_id"))['count'];
$certificates = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM portfolio WHERE student_id = $student_id AND file_type = 'Certificate'"))['count'];
$projects = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM portfolio WHERE student_id = $student_id AND file_type = 'Project'"))['count'];
$verified = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM portfolio WHERE student_id = $student_id AND status = 'Verified'"))['count'];

// Get portfolio items
$portfolioItems = mysqli_query($conn, "SELECT * FROM portfolio WHERE student_id = $student_id ORDER BY upload_date DESC");

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' bytes';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include '../includes/student_sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title">
                    <h1>My Portfolio</h1>
                    <p>Upload and manage your certificates, projects, and achievements</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('uploadModal')">
                    <ion-icon name="add-outline"></ion-icon> Upload Item
                </button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <ion-icon name="folder-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Total Items</p>
                        <h3><?php echo $totalItems; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <ion-icon name="ribbon-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Certificates</p>
                        <h3><?php echo $certificates; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon green">
                        <ion-icon name="document-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Projects</p>
                        <h3><?php echo $projects; ?></h3>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <ion-icon name="checkmark-circle-outline"></ion-icon>
                    </div>
                    <div class="stat-info">
                        <p class="label">Verified</p>
                        <h3><?php echo $verified; ?></h3>
                    </div>
                </div>
            </div>
            
            <!-- Storage Usage -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Storage Usage</h3>
                        <p>You're using <?php echo $storage_percent; ?>% of your allocated storage space</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="storage-section">
                        <div class="storage-bar">
                            <div class="storage-fill" style="width: <?php echo $storage_percent; ?>%"></div>
                        </div>
                        <div class="storage-info" style="margin-top: 8px;">
                            <span><?php echo $storage_percent; ?>% used (<?php echo formatFileSize($storage_used); ?> of <?php echo formatFileSize($storage_limit); ?>)</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Portfolio Items -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Portfolio Items</h3>
                        <p>Manage your uploaded certificates, projects, and documents</p>
                    </div>
                </div>
                <div class="card-body" style="padding: 0;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Upload Date</th>
                                <th>Size</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($portfolioItems) > 0): ?>
                                <?php while ($item = mysqli_fetch_assoc($portfolioItems)): ?>
                                <tr>
                                    <td>
                                        <div class="table-item">
                                            <div class="table-item-icon <?php echo strtolower($item['file_type']); ?>">
                                                <ion-icon name="<?php 
                                                    echo $item['file_type'] === 'Certificate' ? 'ribbon-outline' : 
                                                        ($item['file_type'] === 'Project' ? 'document-outline' : 
                                                        ($item['file_type'] === 'Image' ? 'image-outline' : 'document-outline')); 
                                                ?>"></ion-icon>
                                            </div>
                                            <div class="table-item-info">
                                                <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                                <span><?php echo htmlspecialchars($item['file_name']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-<?php echo strtolower($item['file_type']); ?>"><?php echo $item['file_type']; ?></span></td>
                                    <td><?php echo htmlspecialchars($item['category']); ?></td>
                                    <td><ion-icon name="calendar-outline"></ion-icon> <?php echo date('n/j/Y', strtotime($item['upload_date'])); ?></td>
                                    <td><?php echo formatFileSize($item['file_size']); ?></td>
                                    <td><span class="badge badge-<?php echo strtolower($item['status']); ?>"><?php echo $item['status']; ?></span></td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="<?php echo $item['file_path']; ?>" target="_blank" class="action-btn view" title="View">
                                                <ion-icon name="eye-outline"></ion-icon>
                                            </a>
                                            <a href="<?php echo $item['file_path']; ?>" download class="action-btn download" title="Download">
                                                <ion-icon name="download-outline"></ion-icon>
                                            </a>
                                            <button class="action-btn delete" onclick="deleteItem(<?php echo $item['id']; ?>)" title="Delete">
                                                <ion-icon name="trash-outline"></ion-icon>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <ion-icon name="folder-open-outline"></ion-icon>
                                            <p>No portfolio items yet. Start by uploading your first item!</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Upload Modal -->
    <div class="modal-overlay" id="uploadModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Upload Portfolio Item</h3>
                <button class="modal-close" onclick="closeModal('uploadModal')">&times;</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" required placeholder="e.g., React Developer Certificate">
                    </div>
                    <div class="form-group">
                        <label>Type</label>
                        <select name="file_type" required>
                            <option value="Certificate">Certificate</option>
                            <option value="Project">Project</option>
                            <option value="Image">Image</option>
                            <option value="Document">Document</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" placeholder="e.g., Web Development, Academic Projects">
                    </div>
                    <div class="form-group">
                        <label>File (PDF, JPG, PNG - Max 10MB)</label>
                        <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('uploadModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 400px;">
            <div class="modal-header">
                <h3>Delete Portfolio Item</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-body">
                    <div style="text-align: center; padding: 20px 0;">
                        <ion-icon name="warning-outline" style="font-size: 48px; color: #ef4444; margin-bottom: 16px;"></ion-icon>
                        <p style="color: #64748b;">Are you sure you want to delete this item?</p>
                        <p style="color: #94a3b8; font-size: 13px; margin-top: 8px;">This action cannot be undone and the file will be permanently removed.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function deleteItem(id) {
            document.getElementById('delete_id').value = id;
            openModal('deleteModal');
        }
    </script>
</body>
</html>
