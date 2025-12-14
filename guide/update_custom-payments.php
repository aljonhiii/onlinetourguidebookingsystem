<?php
session_start();
require_once "../classes/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['user_type']!=='guide'){
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$db = new Database();
$conn = $db->connect();

$custom_request_id = $_POST['custom_request_id'] ?? null;
$amount = $_POST['amount'] ?? null;
$payment_method = $_POST['payment_method'] ?? null;

if(!$custom_request_id || $amount === null || !$payment_method){
    echo json_encode(['success'=>false,'message'=>'Missing fields']);
    exit;
}

// Fetch existing payment info
$stmt = $conn->prepare("SELECT total_payment, amount_paid FROM custom_requests WHERE id=?");
$stmt->execute([$custom_request_id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$request){
    echo json_encode(['success'=>false,'message'=>'Request not found']);
    exit;
}

$total_payment = $request['total_payment'];
$amount_paid = $request['amount_paid'] ?? 0;

// Update total paid
$new_total_paid = $amount_paid + $amount;
$remaining = $total_payment - $new_total_paid;

// Update table
$update = $conn->prepare("UPDATE custom_requests SET amount_paid=?, payment_mode=? WHERE id=?");
$success = $update->execute([$new_total_paid, $payment_method, $custom_request_id]);

if($success){
    echo json_encode([
        'success'=>true,
        'message'=>"Payment updated successfully!",
        'newTotalPaid'=>$new_total_paid,
        'remaining'=>$remaining
    ]);
}else{
    echo json_encode(['success'=>false,'message'=>'Failed to update payment']);
}
?>
