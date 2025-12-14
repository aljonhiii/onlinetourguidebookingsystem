<?php
session_start();
require_once "../classes/database.php";
require_once "../fpdf186/fpdf.php";

// Only guide can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
    header("Location: ../log-in/login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();
$guide_user_id = $_SESSION['user_id'];

// Get guide info
$stmt = $conn->prepare("
    SELECT g.*, u.fname, u.mname, u.lname
    FROM guides g
    JOIN users u ON g.user_id = u.id
    WHERE g.user_id = ?
");
$stmt->execute([$guide_user_id]);
$guide = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$guide) {
    exit("Guide not found.");
}

// Fetch hire requests
$stmt = $conn->prepare("
    SELECT hr.*, u.fname, u.lname
    FROM hire_requests hr
    JOIN users u ON hr.user_id = u.id
    WHERE hr.guide_id = ?
    ORDER BY hr.created_at DESC
");
$stmt->execute([$guide['id']]);
$hire_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch custom requests
$stmt = $conn->prepare("
    SELECT cr.*, CONCAT(u.fname,' ',IFNULL(u.mname,''),' ',u.lname) AS user_name
    FROM custom_requests cr
    JOIN users u ON cr.user_id = u.id
    WHERE cr.guide_id = ?
    ORDER BY cr.created_at DESC
");
$stmt->execute([$guide['id']]);
$custom_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create PDF
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);

// Title
$pdf->Cell(0,10,"Guide Report - {$guide['fname']} {$guide['lname']}",0,1,'C');
$pdf->Ln(5);

// Guide Details
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,"Guide Details",0,1);
$pdf->SetFont('Arial','',11);
$pdf->Cell(50,8,"Full Name:",0,0);
$pdf->Cell(0,8,"{$guide['fname']} {$guide['mname']} {$guide['lname']}",0,1);

$pdf->Cell(50,8,"Expertise:",0,0);
$pdf->Cell(0,8,"{$guide['expertise']}",0,1);

$pdf->Cell(50,8,"Languages:",0,0);
$pdf->Cell(0,8,"{$guide['languages']}",0,1);

$pdf->Cell(50,8,"Rate:",0,0);
$rate_text = "₱".number_format($guide['rate'],2);
$rate_text .= $guide['is_negotiable'] ? " (Negotiable)" : "";
$pdf->Cell(0,8,$rate_text,0,1);

$pdf->Cell(50,8,"Availability:",0,0);
$pdf->Cell(0,8,"{$guide['availability']}",0,1);

$pdf->Cell(50,8,"Status:",0,0);
$pdf->Cell(0,8,ucfirst($guide['status']),0,1);

$pdf->Ln(10);

// Hire Requests Table
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,"Hire Requests",0,1);

$pdf->SetFont('Arial','B',10);
$pdf->Cell(40,8,"User",1);
$pdf->Cell(40,8,"Tour Dates",1);
$pdf->Cell(30,8,"Total Payment",1);
$pdf->Cell(30,8,"Amount Paid",1);
$pdf->Cell(30,8,"Remaining",1);
$pdf->Cell(20,8,"Status",1);
$pdf->Ln();

$pdf->SetFont('Arial','',10);
if($hire_requests){
    foreach($hire_requests as $r){
        $stmt = $conn->prepare("SELECT IFNULL(SUM(amount),0) as paid FROM hire_payments WHERE hire_request_id=?");
        $stmt->execute([$r['id']]);
        $amount_paid = $stmt->fetchColumn();
        $remaining = $r['total_payment'] - $amount_paid;

        $tour_dates = date("M d, Y", strtotime($r['tour_start_date'])) . " - " . date("M d, Y", strtotime($r['tour_end_date']));

        $pdf->Cell(40,8,"{$r['fname']} {$r['lname']}",1);
        $pdf->Cell(40,8,$tour_dates,1);
        $pdf->Cell(30,8,"₱".number_format($r['total_payment'],2),1);
        $pdf->Cell(30,8,"₱".number_format($amount_paid,2),1);
        $pdf->Cell(30,8,"₱".number_format($remaining,2),1);
        $pdf->Cell(20,8,ucfirst($r['status']),1);
        $pdf->Ln();
    }
}else{
    $pdf->Cell(190,8,"No hire requests.",1,1,'C');
}

$pdf->Ln(10);

// Custom Requests Table
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,"Custom Requests",0,1);

$pdf->SetFont('Arial','B',10);
$pdf->Cell(40,8,"User",1);
$pdf->Cell(50,8,"Place",1);
$pdf->Cell(50,8,"Tour Date",1);
$pdf->Cell(50,8,"Status",1);
$pdf->Ln();

$pdf->SetFont('Arial','',10);
if($custom_requests){
    foreach($custom_requests as $cr){
        $tour_date = date("M d, Y", strtotime($cr['day_start'] ?? $cr['day'])) . " - " . date("M d, Y", strtotime($cr['day_end'] ?? $cr['day']));

        $pdf->Cell(40,8,$cr['user_name'],1);
        $pdf->Cell(50,8,$cr['place'],1);
        $pdf->Cell(50,8,$tour_date,1);
        $pdf->Cell(50,8,ucfirst($cr['status']),1);
        $pdf->Ln();
    }
}else{
    $pdf->Cell(190,8,"No custom requests.",1,1,'C');
}

// Output PDF
$pdf->Output("I","Guide_Report_{$guide['fname']}_{$guide['lname']}.pdf");

?>
