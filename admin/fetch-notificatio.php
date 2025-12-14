<?php
session_start();
require_once "../classes/database.php";

header('Content-Type: application/json');

// Ensure only admins can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode([]);
    exit;
}

$db = new Database();
$conn = $db->connect();

// Fetch unread notifications first, then recent read ones (Limit 10)
$stmt = $conn->prepare("SELECT * FROM admin_notifications ORDER BY is_read ASC, created_at DESC LIMIT 10");
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($notifications);
?>