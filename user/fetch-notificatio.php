<?php
session_start();
require_once "../classes/database.php";

// Only logged-in users
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'user') {
    http_response_code(401);
    exit(json_encode([]));
}

$db = new Database();
$conn = $db->connect();
$user_id = $_SESSION['user_id'];

// Fetch notifications for this user, newest first
$stmt = $conn->prepare("
    SELECT id, message, is_read, created_at
    FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_At DESC
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($notifications);
exit;
?>
