<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkRole(['admin']);

$message = '';
$error = '';
$imported = 0;
$failed = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $handle = fopen($file['tmp_name'], 'r');
        
        // Skip header row
        fgetcsv($handle);
        
        while (($data = fgetcsv($handle)) !== FALSE) {
            if (count($data) >= 4) {
                $matric_no = mysqli_real_escape_string($conn, trim($data[0]));
                $name = mysqli_real_escape_string($conn, trim($data[1]));
                $program = mysqli_real_escape_string($conn, trim($data[2]));
                $cgpa = floatval($data[3]);
                $email = isset($data[4]) ? mysqli_real_escape_string($conn, trim($data[4])) : $matric_no . '@student.edu';
                $password = password_hash($matric_no, PASSWORD_DEFAULT); // Default password = matric number
                
                // Check if student already exists
                $check = mysqli_query($conn, "SELECT id FROM students WHERE matric_no = '$matric_no'");
                
                if (mysqli_num_rows($check) > 0) {
                    // Update existing student
                    $query = "UPDATE students SET name='$name', program='$program', cgpa=$cgpa, email='$email' WHERE matric_no='$matric_no'";
                } else {
                    // Insert new student
                    $query = "INSERT INTO students (matric_no, name, email, program, cgpa, password) 
                              VALUES ('$matric_no', '$name', '$email', '$program', $cgpa, '$password')";
                }
                
                if (mysqli_query($conn, $query)) {
                    $imported++;
                } else {
                    $failed++;
                }
            }
        }
        
        fclose($handle);
        $message = "Import completed! $imported records processed, $failed failed.";
    } else {
        $error = 'Error uploading file.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Students - MMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/adminDashboard.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Import Students</h1>
                <a href="students.php" class="btn btn-info">
                    <ion-icon name="arrow-back-outline"></ion-icon> Back to Students
                </a>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2>Upload CSV File</h2>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <strong>CSV Format Required:</strong><br>
                        Column order: Matric Number, Name, Program, CGPA, Email (optional)<br>
                        First row should be headers (will be skipped)<br>
                        Default password will be set to the matric number<br><br>
                        <strong>Valid Programs:</strong><br>
                        • Foundation of Science<br>
                        • Foundation of Information Technology<br>
                        • Foundation of Agriscience<br>
                        • Foundation of Social Science
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Select CSV File</label>
                            <input type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <ion-icon name="cloud-upload-outline"></ion-icon> Import Students
                        </button>
                    </form>
                    
                    <hr style="margin: 30px 0;">
                    
                    <h3>Sample CSV Format</h3>
                    <table class="table" style="margin-top: 15px;">
                        <thead>
                            <tr>
                                <th>Matric Number</th>
                                <th>Name</th>
                                <th>Program</th>
                                <th>CGPA</th>
                                <th>Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>PPST2024001</td>
                                <td>Ahmad Bin Ali</td>
                                <td>Foundation of Science</td>
                                <td>3.50</td>
                                <td>ahmad@ppst.edu</td>
                            </tr>
                            <tr>
                                <td>PPST2024002</td>
                                <td>Siti Nurhaliza</td>
                                <td>Foundation of Information Technology</td>
                                <td>3.75</td>
                                <td>siti@ppst.edu</td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <a href="sample_students.csv" download class="btn btn-success" style="margin-top: 15px;">
                        <ion-icon name="download-outline"></ion-icon> Download Sample CSV
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
