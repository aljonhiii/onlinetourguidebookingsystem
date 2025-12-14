<?php
session_start();
require_once "../classes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') exit;

$db = new Database();
$conn = $db->connect();

// Get guide ID
$stmt = $conn->prepare("SELECT id FROM guides WHERE user_id=?");
$stmt->execute([$_SESSION['user_id']]);
$guide = $stmt->fetch(PDO::FETCH_ASSOC);
$guide_id = $guide['id'] ?? 0;

// Fetch accepted hire requests (single day)
$stmt = $conn->prepare("
    SELECT tour_date AS start, tour_date AS end
    FROM hire_requests
    WHERE guide_id=? AND status IN ('accepted', 'ongoing')
");
$stmt->execute([$guide_id]);
$hire_dates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch accepted custom requests (date range)
$stmt = $conn->prepare("
    SELECT tour_start_date AS start, tour_end_date AS end
    FROM custom_requests
    WHERE guide_id=? AND status IN ('accepted', 'ongoing')
");
$stmt->execute([$guide_id]);
$custom_dates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Merge arrays
$all_booked = array_merge($hire_dates, $custom_dates);

echo json_encode($all_booked);
