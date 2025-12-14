<?php
session_start();
require_once "../classes/database.php";

if(!isset($_SESSION['user_id'])){
    exit("Unauthorized access.");
}

$db = new Database();
$conn = $db->connect();

$hire_id = $_GET['hire_id'] ?? null;
$custom_id = $_GET['custom_id'] ?? null;

if(!$hire_id && !$custom_id){
    exit("Invalid request.");
}

// Adjust path as needed
require_once "../fpdf186/fpdf.php"; 

class ReceiptPDF extends FPDF {
    
    // 1. COMPACT HEADER (Teal)
    function Header() {
        $this->SetFillColor(0, 128, 128); // Teal
        // Header is shorter (20mm) to fit the small paper size
        $this->Rect(0, 0, $this->GetPageWidth(), 22, 'F'); 

        $this->SetY(5);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial','B',16); // Slightly smaller title
        $this->Cell(0, 8, 'Zamboanga City Tour Receipt', 0, 1, 'C');
        
        $this->SetFont('Arial','I',9);
        $this->Cell(0, 5, "Experience Asia's Latin City", 0, 1, 'C');
        $this->Ln(8); // Space after header
    }

    // 2. COMPACT FOOTER
    function Footer() {
        $this->SetY(-12); // Position 12mm from bottom
        $this->SetFont('Arial','I',7); // Smaller font for footer
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 5, 'Zamboanga City Tours | Generated on ' . date('M d, Y h:i A'), 0, 0, 'C');
    }

    // 3. ROW HELPER (Compact)
    function ReceiptRow($label, $value, $isBoldValue = false) {
        $this->SetFont('Arial','B',9); // Label Font
        $this->SetTextColor(80, 80, 80);
        $this->Cell(40, 6, $label, 0, 0, 'L'); // Reduced height to 6mm

        // Value Styling
        if($isBoldValue) $this->SetFont('Arial','B',9);
        else $this->SetFont('Arial','',9);
        
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 6, $value, 0, 1, 'R'); // Right aligned
        
        // Faint line
        $this->SetDrawColor(240, 240, 240);
        $this->Line(10, $this->GetY(), $this->GetPageWidth()-10, $this->GetY());
    }

    // 4. MULTI-LINE HELPER (For Message/Description)
    function MultiLineRow($label, $value) {
        $this->Ln(1);
        $this->SetFont('Arial','B',9);
        $this->SetTextColor(0, 128, 128); // Teal
        $this->Cell(0, 5, strtoupper($label), 0, 1, 'L');
        
        $this->SetFont('Arial','',8); // Smaller font for long messages
        $this->SetTextColor(0, 0, 0);
        // MultiCell allows wrapping
        $this->MultiCell(0, 4, $value, 0, 'L'); 
        $this->Ln(2);
    }

    // 5. SECTION TITLE HELPER
    function SectionTitle($title) {
        $this->Ln(3);
        $this->SetFont('Arial','B',9);
        $this->SetTextColor(0, 128, 128);
        $this->Cell(0, 6, strtoupper($title), 0, 1, 'L');
        $this->SetDrawColor(0, 128, 128);
        $this->Line($this->GetX(), $this->GetY(), $this->GetPageWidth()-10, $this->GetY());
        $this->Ln(1);
    }
    
    // 6. STATUS BADGE
    function StatusBadge($status) {
        // Position badge to the right
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(0, 128, 128); 
        $this->SetTextColor(255, 255, 255);
        
        // Calculate X position to align right
        $pageWidth = $this->GetPageWidth();
        $badgeWidth = 40;
        $xPos = $pageWidth - $badgeWidth - 10; // 10mm margin
        
        $this->SetX($xPos);
        $this->Cell($badgeWidth, 8, strtoupper($status), 0, 1, 'C', true);
    }
}

// --- SETUP PDF SIZE (8.5 x 4.25 inches) ---
$width_in = 8.5; 
$height_in = 4.25;
$pdf = new ReceiptPDF('P','mm', array($width_in * 25.4, $height_in * 25.4));
$pdf->SetMargins(10, 10, 10); // Standard 10mm margins
$pdf->SetAutoPageBreak(true, 5); // Break page 5mm from bottom
$pdf->AddPage();

// --- LOGIC: HIRE REQUEST ---
if($hire_id){
    $stmt = $conn->prepare("SELECT hr.*, u.fname AS user_fname, u.lname AS user_lname, g.id AS guide_id, gu.fname AS guide_fname, gu.lname AS guide_lname
                            FROM hire_requests hr
                            JOIN guides g ON hr.guide_id = g.id
                            JOIN users gu ON g.user_id = gu.id
                            JOIN users u ON hr.user_id = u.id
                            WHERE hr.id = ?");
    $stmt->execute([$hire_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$data) exit("Hire request not found.");

    $stmt2 = $conn->prepare("SELECT IFNULL(SUM(amount),0) AS paid FROM hire_payments WHERE hire_request_id=?");
    $stmt2->execute([$hire_id]);
    $amount_paid = $stmt2->fetchColumn();

    // Section 1: Info
    $pdf->SectionTitle("Tour Details");
    $pdf->ReceiptRow('Guest:', $data['user_fname'].' '.$data['user_lname']);
    $pdf->ReceiptRow('Guide:', $data['guide_fname'].' '.$data['guide_lname']);
    $pdf->ReceiptRow('Dates:', date("M d", strtotime($data['tour_start_date'])) . ' - ' . date("M d, Y", strtotime($data['tour_end_date'])));

    // Section 2: Note (Only if exists)
    if(!empty($data['message'])) {
        // Truncate message if it's extremely long to fit receipt
        $msg = (strlen($data['message']) > 150) ? substr($data['message'],0,150)."..." : $data['message'];
        $pdf->MultiLineRow('Note', $msg);
    }

    // Section 3: Payment
    $pdf->SectionTitle("Payment");
    $pdf->ReceiptRow('Total:', number_format($data['total_payment'], 2));
    $pdf->ReceiptRow('Paid:', number_format($amount_paid, 2));
    
    $balance = $data['total_payment'] - $amount_paid;
    if($balance > 0) $pdf->SetTextColor(200, 0, 0); 
    $pdf->ReceiptRow('Balance:', number_format($balance, 2), true);
    $pdf->SetTextColor(0,0,0);

    $pdf->StatusBadge($data['status']);
}

// --- LOGIC: CUSTOM REQUEST ---
if($custom_id){
    $stmt = $conn->prepare("SELECT cr.*, u.fname AS user_fname, u.lname AS user_lname
                            FROM custom_requests cr
                            JOIN users u ON cr.user_id = u.id
                            WHERE cr.id = ?");
    $stmt->execute([$custom_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$data) exit("Custom request not found.");

    // Section 1: Info
    $pdf->SectionTitle("Custom Tour");
    $pdf->ReceiptRow('Guest:', $data['user_fname'].' '.$data['user_lname']);
    $pdf->ReceiptRow('Place:', $data['place']);
    $pdf->ReceiptRow('Date:', date("M d, Y", strtotime($data['day_start'] ?? $data['day'])));

    // Section 2: Desc
    if(!empty($data['description'])) {
         $desc = (strlen($data['description']) > 150) ? substr($data['description'],0,150)."..." : $data['description'];
        $pdf->MultiLineRow('Itinerary', $desc);
    }

    // Section 3: Payment
    $pdf->SectionTitle("Payment");
    $pdf->ReceiptRow('Mode:', ucfirst($data['payment_mode']));
    $pdf->ReceiptRow('Total:', number_format($data['payment'], 2));

    $pdf->StatusBadge($data['status']);
}

$pdf->Output('I', 'receipt.pdf');
?>