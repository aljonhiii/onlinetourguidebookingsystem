<?php
session_start();
require_once "../classes/database.php";

// Set header to return JSON
header('Content-Type: application/json');

// Ensure only logged-in guides access this
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
    echo json_encode([]);
    exit;
}

$db = new Database();
$conn = $db->connect();

// We need the Guide's USER_ID (since guide_notifications links to user_id)
$user_id = $_SESSION['user_id'];

// Fetch unread notifications first, then read ones, limit to 10
$stmt = $conn->prepare("
    SELECT * FROM guide_notifications 
    WHERE user_id = ? 
    ORDER BY is_read ASC, created_at DESC 
    LIMIT 10
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($notifications);
?>