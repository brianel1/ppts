<?php
// API endpoint for student data with sorting
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';
require_once '../config/session.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get parameters
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$order = isset($_GET['order']) ? strtoupper($_GET['order']) : 'ASC';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
$offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

// Validate sort column
$validSorts = ['name', 'matric_no', 'cgpa', 'program', 'created_at'];
if (!in_array($sort, $validSorts)) {
    $sort = 'name';
}

// Validate order
if (!in_array($order, ['ASC', 'DESC'])) {
    $order = 'ASC';
}

// Build query
$whereClause = '';
if ($search) {
    $whereClause = "WHERE s.name LIKE '%$search%' OR s.matric_no LIKE '%$search%' OR s.program LIKE '%$search%'";
}

// For mentors, only show their mentees
if ($_SESSION['role'] === 'mentor') {
    $mentor_id = $_SESSION['user_id'];
    $whereClause = $whereClause ? "$whereClause AND s.assigned_mentor_id = $mentor_id" : "WHERE s.assigned_mentor_id = $mentor_id";
}

$query = "
    SELECT s.id, s.matric_no, s.name, s.email, s.program, s.cgpa, s.created_at,
           m.name as mentor_name, m.id as mentor_id
    FROM students s 
    LEFT JOIN mentors m ON s.assigned_mentor_id = m.id 
    $whereClause
    ORDER BY s.$sort $order
    LIMIT $limit OFFSET $offset
";

$result = mysqli_query($conn, $query);

if (!$result) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
    exit();
}

$students = [];
while ($row = mysqli_fetch_assoc($result)) {
    $students[] = $row;
}

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM students s $whereClause";
$countResult = mysqli_query($conn, $countQuery);
$total = mysqli_fetch_assoc($countResult)['total'];

echo json_encode([
    'success' => true,
    'data' => $students,
    'total' => intval($total),
    'sort' => $sort,
    'order' => $order
]);
?>
