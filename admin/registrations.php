<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $reg_id = intval($_POST['registration_id'] ?? 0);
    
    if ($reg_id > 0) {
        $reg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM student_registrations WHERE id = $reg_id"));
        
        if ($reg) {
            if ($action === 'approve') {
                // Generate matric number
                $year = date('Y');
                $lastMatric = mysqli_fetch_assoc(mysqli_query($conn, "SELECT matric_no FROM students WHERE matric_no LIKE 'PPST{$year}%' ORDER BY matric_no DESC LIMIT 1"));
                if ($lastMatric) {
                    $lastNum = intval(substr($lastMatric['matric_no'], -3));
                    $newNum = str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);
                } else {
                    $newNum = '001';
                }
                $matric_no = "PPST{$year}{$newNum}";
                
                // Insert into students table
                $query = "INSERT INTO students (matric_no, name, email, phone, dob, address, program, year_of_study, password, created_at) 
                          VALUES ('$matric_no', '{$reg['name']}', '{$reg['email']}', '{$reg['phone']}', '{$reg['dob']}', '{$reg['home_address']}', '{$reg['program']}', 1, '{$reg['password']}', NOW())";
                
                if (mysqli_query($conn, $query)) {
                    $student_id = mysqli_insert_id($conn);
                    
                    // Update registration status
                    mysqli_query($conn, "UPDATE student_registrations SET status = 'approved', reviewed_by = {$_SESSION['user_id']}, reviewed_at = NOW(), matric_no = '$matric_no' WHERE id = $reg_id");
                    
                    // Move documents to student portfolio (optional)
                    $docs = mysqli_query($conn, "SELECT * FROM registration_documents WHERE registration_id = $reg_id");
                    while ($doc = mysqli_fetch_assoc($docs)) {
                        // Copy to portfolio if needed
                    }
                    
                    // Send welcome notification (in real app, send email)
                    mysqli_query($conn, "INSERT INTO notifications (user_id, user_type, title, message, category, priority) VALUES ($student_id, 'student', 'Welcome to PPST MMS!', 'Your registration has been approved. Your matric number is $matric_no. You can now login to the system.', 'system', 'high')");
                    
                    $message = "Registration approved! Student matric number: $matric_no";
                } else {
                    $error = 'Error creating student account: ' . mysqli_error($conn);
                }
            } elseif ($action === 'reject') {
                $reason = mysqli_real_escape_string($conn, trim($_POST['rejection_reason'] ?? 'Application did not meet requirements.'));
                mysqli_query($conn, "UPDATE student_registrations SET status = 'rejected', reviewed_by = {$_SESSION['user_id']}, reviewed_at = NOW(), rejection_reason = '$reason' WHERE id = $reg_id");
                
                // In real app, send rejection email
                $message = 'Registration rejected.';
            }
        }
    }
}

// Get statistics
$totalPending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM student_registrations WHERE status = 'pending'"))['c'];
$totalApproved = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM student_registrations WHERE status = 'approved'"))['c'];
$totalRejected = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM student_registrations WHERE status = 'rejected'"))['c'];
$totalRegistrations = $totalPending + $totalApproved + $totalRejected;

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'pending';
$whereClause = $filter !== 'all' ? "WHERE status = '$filter'" : '';

$registrations = mysqli_query($conn, "SELECT * FROM student_registrations $whereClause ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Review - PPST MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <style>
        .filter-tabs { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
        .filter-tab { padding: 8px 16px; border-radius: 20px; font-size: 14px; cursor: pointer; border: 1px solid #e5e7eb; background: white; color: #64748b; text-decoration: none; display: flex; align-items: center; gap: 6px; }
        .filter-tab:hover { background: #f8fafc; }
        .filter-tab.active { background: #667eea; color: white; border-color: #667eea; }
        .filter-tab .count { background: rgba(0,0,0,0.1); padding: 2px 8px; border-radius: 10px; font-size: 12px; }
        .filter-tab.active .count { background: rgba(255,255,255,0.2); }
        
        .reg-card { background: white; border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 16px; overflow: hidden; }
        .reg-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; }
        .reg-applicant { display: flex; align-items: center; gap: 12px; }
        .reg-avatar { width: 48px; height: 48px; border-radius: 50%; background: #667eea; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 16px; }
        .reg-applicant h4 { font-size: 16px; margin-bottom: 2px; }
        .reg-applicant span { font-size: 13px; color: #64748b; }
        .reg-meta { display: flex; gap: 12px; align-items: center; }
        .reg-date { font-size: 13px; color: #64748b; display: flex; align-items: center; gap: 4px; }
        
        .reg-body { padding: 20px; }
        .reg-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; }
        .reg-field { }
        .reg-field label { font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 4px; }
        .reg-field p { font-size: 14px; color: #1e293b; }
        
        .reg-docs { margin-top: 20px; padding-top: 16px; border-top: 1px solid #f1f5f9; }
        .reg-docs h5 { font-size: 14px; margin-bottom: 12px; display: flex; align-items: center; gap: 6px; }
        .doc-list { display: flex; flex-wrap: wrap; gap: 8px; }
        .doc-item { display: flex; align-items: center; gap: 8px; padding: 8px 12px; background: #f8fafc; border-radius: 8px; font-size: 13px; }
        .doc-item ion-icon { color: #667eea; }
        .doc-item a { color: #667eea; text-decoration: none; }
        .doc-item a:hover { text-decoration: underline; }
        
        .reg-footer { padding: 16px 20px; background: #f8fafc; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 8px; }
        
        .btn-approve { background: #22c55e; color: white; }
        .btn-approve:hover { background: #16a34a; }
        .btn-reject { background: #fee2e2; color: #dc2626; }
        .btn-reject:hover { background: #fecaca; }
    </style>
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
                    <h1>Registration Review</h1>
                    <p>Review and approve student registration applications</p>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><ion-icon name="documents-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Total Applications</p><h3><?php echo $totalRegistrations; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><ion-icon name="time-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Pending Review</p><h3><?php echo $totalPending; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><ion-icon name="checkmark-circle-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Approved</p><h3><?php echo $totalApproved; ?></h3></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red"><ion-icon name="close-circle-outline"></ion-icon></div>
                    <div class="stat-info"><p class="label">Rejected</p><h3><?php echo $totalRejected; ?></h3></div>
                </div>
            </div>
            
            <div class="filter-tabs">
                <a href="?filter=pending" class="filter-tab <?php echo $filter === 'pending' ? 'active' : ''; ?>">Pending <span class="count"><?php echo $totalPending; ?></span></a>
                <a href="?filter=approved" class="filter-tab <?php echo $filter === 'approved' ? 'active' : ''; ?>">Approved <span class="count"><?php echo $totalApproved; ?></span></a>
                <a href="?filter=rejected" class="filter-tab <?php echo $filter === 'rejected' ? 'active' : ''; ?>">Rejected <span class="count"><?php echo $totalRejected; ?></span></a>
                <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">All <span class="count"><?php echo $totalRegistrations; ?></span></a>
            </div>
            
            <?php if (mysqli_num_rows($registrations) > 0): ?>
                <?php while ($reg = mysqli_fetch_assoc($registrations)): 
                    $initials = '';
                    foreach (explode(' ', $reg['name']) as $part) $initials .= strtoupper(substr($part, 0, 1));
                    $initials = substr($initials, 0, 2);
                    
                    $docs = mysqli_query($conn, "SELECT * FROM registration_documents WHERE registration_id = {$reg['id']}");
                ?>
                <div class="reg-card">
                    <div class="reg-header">
                        <div class="reg-applicant">
                            <div class="reg-avatar"><?php echo $initials; ?></div>
                            <div>
                                <h4><?php echo htmlspecialchars($reg['name']); ?></h4>
                                <span><?php echo htmlspecialchars($reg['program']); ?> • Cohort <?php echo htmlspecialchars($reg['cohort']); ?></span>
                            </div>
                        </div>
                        <div class="reg-meta">
                            <span class="reg-date"><ion-icon name="calendar-outline"></ion-icon> <?php echo date('M d, Y', strtotime($reg['created_at'])); ?></span>
                            <?php if ($reg['status'] === 'pending'): ?>
                                <span class="badge badge-pending">Pending</span>
                            <?php elseif ($reg['status'] === 'approved'): ?>
                                <span class="badge badge-approved">Approved</span>
                            <?php else: ?>
                                <span class="badge badge-rejected">Rejected</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="reg-body">
                        <div class="reg-grid">
                            <div class="reg-field">
                                <label>IC Number</label>
                                <p><?php echo htmlspecialchars($reg['ic_number']); ?></p>
                            </div>
                            <div class="reg-field">
                                <label>Email</label>
                                <p><?php echo htmlspecialchars($reg['email']); ?></p>
                            </div>
                            <div class="reg-field">
                                <label>Phone</label>
                                <p><?php echo $reg['phone'] ? htmlspecialchars($reg['phone']) : '-'; ?></p>
                            </div>
                            <div class="reg-field">
                                <label>Date of Birth</label>
                                <p><?php echo date('M d, Y', strtotime($reg['dob'])); ?></p>
                            </div>
                            <div class="reg-field">
                                <label>Gender</label>
                                <p><?php echo htmlspecialchars($reg['gender']); ?></p>
                            </div>
                            <div class="reg-field">
                                <label>Ethnicity</label>
                                <p><?php echo htmlspecialchars($reg['ethnicity']); ?></p>
                            </div>
                            <div class="reg-field">
                                <label>Religion</label>
                                <p><?php echo htmlspecialchars($reg['religion']); ?></p>
                            </div>
                            <div class="reg-field">
                                <label>State of Birth</label>
                                <p><?php echo htmlspecialchars($reg['state_of_birth']); ?></p>
                            </div>
                            <div class="reg-field">
                                <label>Residence State</label>
                                <p><?php echo htmlspecialchars($reg['residence_state']); ?></p>
                            </div>
                            <div class="reg-field" style="grid-column: span 2;">
                                <label>Home Address</label>
                                <p><?php echo htmlspecialchars($reg['home_address']); ?></p>
                            </div>
                        </div>
                        
                        <?php if (mysqli_num_rows($docs) > 0): ?>
                        <div class="reg-docs">
                            <h5><ion-icon name="attach-outline"></ion-icon> Uploaded Documents</h5>
                            <div class="doc-list">
                                <?php while ($doc = mysqli_fetch_assoc($docs)): ?>
                                <div class="doc-item">
                                    <ion-icon name="document-outline"></ion-icon>
                                    <span><?php echo htmlspecialchars($doc['document_type']); ?>:</span>
                                    <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank"><?php echo htmlspecialchars($doc['file_name']); ?></a>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($reg['status'] === 'approved' && $reg['matric_no']): ?>
                        <div style="margin-top: 16px; padding: 12px; background: #dcfce7; border-radius: 8px;">
                            <strong>Assigned Matric Number:</strong> <?php echo htmlspecialchars($reg['matric_no']); ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($reg['status'] === 'rejected' && $reg['rejection_reason']): ?>
                        <div style="margin-top: 16px; padding: 12px; background: #fee2e2; border-radius: 8px;">
                            <strong>Rejection Reason:</strong> <?php echo htmlspecialchars($reg['rejection_reason']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($reg['status'] === 'pending'): ?>
                    <div class="reg-footer">
                        <button class="btn btn-reject" onclick="openRejectModal(<?php echo $reg['id']; ?>, '<?php echo addslashes($reg['name']); ?>')">
                            <ion-icon name="close-outline"></ion-icon> Reject
                        </button>
                        <button class="btn btn-approve" onclick="confirmApprove(<?php echo $reg['id']; ?>, '<?php echo addslashes($reg['name']); ?>')">
                            <ion-icon name="checkmark-outline"></ion-icon> Approve
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card"><div class="card-body"><div class="empty-state"><ion-icon name="documents-outline"></ion-icon><p>No registrations found</p></div></div></div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Approve Confirmation Modal -->
    <div class="modal-overlay" id="approveModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3>Approve Registration</h3>
                <button class="modal-close" onclick="closeModal('approveModal')">&times;</button>
            </div>
            <div class="modal-body" style="text-align:center;">
                <div style="width:60px;height:60px;border-radius:50%;background:#dcfce7;color:#22c55e;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <ion-icon name="checkmark-circle-outline" style="font-size:28px;"></ion-icon>
                </div>
                <p style="color:#64748b;">Approve registration for <strong id="approveStudentName"></strong>?</p>
                <p style="color:#64748b;font-size:13px;margin-top:8px;">A matric number will be automatically generated.</p>
            </div>
            <div class="modal-footer" style="justify-content:center;">
                <form method="POST" id="approveForm">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="registration_id" id="approve_reg_id">
                    <button type="button" class="btn btn-outline" onclick="closeModal('approveModal')">Cancel</button>
                    <button type="submit" class="btn btn-approve">Approve</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Reject Modal -->
    <div class="modal-overlay" id="rejectModal">
        <div class="modal" style="max-width:450px;">
            <div class="modal-header">
                <h3>Reject Registration</h3>
                <button class="modal-close" onclick="closeModal('rejectModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="registration_id" id="reject_reg_id">
                <div class="modal-body">
                    <div style="width:60px;height:60px;border-radius:50%;background:#fee2e2;color:#ef4444;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                        <ion-icon name="close-circle-outline" style="font-size:28px;"></ion-icon>
                    </div>
                    <p style="color:#64748b;text-align:center;margin-bottom:16px;">Reject registration for <strong id="rejectStudentName"></strong>?</p>
                    <div class="form-group">
                        <label>Rejection Reason</label>
                        <textarea name="rejection_reason" rows="3" placeholder="Provide a reason for rejection..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('rejectModal')">Cancel</button>
                    <button type="submit" class="btn" style="background:#ef4444;color:white;">Reject</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function confirmApprove(regId, name) {
            document.getElementById('approve_reg_id').value = regId;
            document.getElementById('approveStudentName').textContent = name;
            openModal('approveModal');
        }
        
        function openRejectModal(regId, name) {
            document.getElementById('reject_reg_id').value = regId;
            document.getElementById('rejectStudentName').textContent = name;
            openModal('rejectModal');
        }
    </script>
</body>
</html>
