<?php
header('Content-Type: application/json');
error_reporting(0);

require_once "../classes/database.php";
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$db = new Database();
$conn = $db->connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hire_request_id = isset($_POST['hire_request_id']) ? intval($_POST['hire_request_id']) : 0;
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cash';

    if ($hire_request_id <= 0 || $amount < 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid input.']);
        exit;
    }

    // Fetch hire request
    $stmt = $conn->prepare("SELECT total_payment, status FROM hire_requests WHERE id = ?");
    $stmt->execute([$hire_request_id]);
    $hire = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$hire) {
        echo json_encode(['success' => false, 'message' => 'Hire request not found.']);
        exit;
    }

    if ($hire['status'] === 'completed') {
        echo json_encode(['success' => false, 'message' => 'Cannot edit payment: tour already completed.']);
        exit;
    }

    // Insert new payment record
    $insert = $conn->prepare("INSERT INTO hire_payments (hire_request_id, amount, payment_method) VALUES (?, ?, ?)");
    $insert->execute([$hire_request_id, $amount, $payment_method]);

    // Calculate total paid
    $stmt = $conn->prepare("SELECT IFNULL(SUM(amount),0) as total_paid FROM hire_payments WHERE hire_request_id = ?");
    $stmt->execute([$hire_request_id]);
    $totalPaid = floatval($stmt->fetchColumn());
    $remaining = floatval($hire['total_payment']) - $totalPaid;

    echo json_encode([
        'success' => true,
        'message' => 'Payment added successfully.',
        'newTotalPaid' => number_format($totalPaid, 2),
        'remaining' => number_format($remaining, 2)
    ]);
    exit;
}
