<?php
require_once '../config/database.php';
require_once '../config/session.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'mark_read' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $user_id = $_SESSION['user_id'];
    
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE id = $id AND user_id = $user_id");
    echo json_encode(['success' => true]);
    
} elseif ($action === 'mark_all_read' && isset($_GET['type'])) {
    $type = mysqli_real_escape_string($conn, $_GET['type']);
    $user_id = $_SESSION['user_id'];
    
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = $user_id AND user_type = '$type'");
    echo json_encode(['success' => true]);
    
} else {
    echo json_encode(['error' => 'Invalid action']);
}
?>