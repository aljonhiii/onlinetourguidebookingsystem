<?php
session_start();
require_once "../classes/database.php";

if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'admin') {
    $db = new Database();
    $conn = $db->connect();

    // Mark all admin notifications as read
    $stmt = $conn->prepare("UPDATE admin_notifications SET is_read = 1 WHERE is_read = 0");
    $stmt->execute();
}
?>