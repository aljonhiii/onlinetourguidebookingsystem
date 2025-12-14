<?php
session_start();
require_once "../classes/database.php";

if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'guide') {
    $db = new Database();
    $conn = $db->connect();
    $user_id = $_SESSION['user_id'];

    // Mark all notifications for this guide as read
    $stmt = $conn->prepare("UPDATE guide_notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user_id]);
}
?>