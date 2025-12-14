<?php
require_once "../classes/database.php";
// Adjust the path to FPDF if necessary
require_once "../fpdf186/fpdf.php";

if (!isset($_GET['custom_id'])) {
    die("Custom request ID is required.");
}

$custom_id = intval($_GET['custom_id']);

$db = new Database();
$conn = $db->connect();

// Fetch custom request
$stmt = $conn->prepare("SELECT cr.*, CONCAT(u.fname,' ',u.lname) AS user_name 
                        FROM custom_requests cr 
                        JOIN users u ON cr.user_id = u.id 
                        WHERE cr.id = ?");
$stmt->execute([$custom_id]);
$cr = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cr) {
    die("Custom request not found.");
}

// --- DEFINE THE PDF CLASS (Same Style as Previous) ---
class ReceiptPDF extends FPDF {
    
    // 1. COMPACT HEADER (Teal)
    function Header() {
        $this->SetFillColor(0, 128, 128); // Teal
        $this->Rect(0, 0, $this->GetPageWidth(), 22, 'F'); 

        $this->SetY(5);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial','B',16);
        $this->Cell(0, 8, 'Custom Request Receipt', 0, 1, 'C');
        
        $this->SetFont('Arial','I',9);
        $this->Cell(0, 5, "Experience Asia's Latin City", 0, 1, 'C');
        $this->Ln(8); 
    }

    // 2. COMPACT FOOTER
    function Footer() {
        $this->SetY(-12);
        $this->SetFont('Arial','I',7);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 5, 'Zamboanga City Tours | Generated on ' . date('M d, Y h:i A'), 0, 0, 'C');
    }

    // 3. ROW HELPER
    function ReceiptRow($label, $value, $isBoldValue = false) {
        $this->SetFont('Arial','B',9);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(40, 6, $label, 0, 0, 'L');

        if($isBoldValue) $this->SetFont('Arial','B',9);
        else $this->SetFont('Arial','',9);
        
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 6, $value, 0, 1, 'R'); 
        
        $this->SetDrawColor(240, 240, 240);
        $this->Line(10, $this->GetY(), $this->GetPageWidth()-10, $this->GetY());
    }

    // 4. MULTI-LINE HELPER
    function MultiLineRow($label, $value) {
        $this->Ln(1);
        $this->SetFont('Arial','B',9);
        $this->SetTextColor(0, 128, 128);
        $this->Cell(0, 5, strtoupper($label), 0, 1, 'L');
        
        $this->SetFont('Arial','',8);
        $this->SetTextColor(0, 0, 0);
        $this->MultiCell(0, 4, $value, 0, 'L'); 
        $this->Ln(2);
    }

    // 5. SECTION TITLE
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
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(0, 128, 128); 
        $this->SetTextColor(255, 255, 255);
        
        $pageWidth = $this->GetPageWidth();
        $badgeWidth = 40;
        $xPos = $pageWidth - $badgeWidth - 10;
        
        $this->SetX($xPos);
        $this->Cell($badgeWidth, 8, strtoupper($status), 0, 1, 'C', true);
    }
}

// --- PDF SETUP (8.5 x 4.25 inches) ---
$width_in = 8.5; 
$height_in = 4.25;
$pdf = new ReceiptPDF('P','mm', array($width_in * 25.4, $height_in * 25.4));
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 5);
$pdf->AddPage();

// --- DATA RENDERING ---

// 1. Tour Details
$pdf->SectionTitle("Custom Tour Information");
$pdf->ReceiptRow('Guest Name:', $cr['user_name']);
$pdf->ReceiptRow('Destination:', $cr['place']);

// Handle Date Formatting safely
$start = isset($cr['tour_start_date']) ? date("M d, Y", strtotime($cr['tour_start_date'])) : "TBD";
$end   = isset($cr['tour_end_date'])   ? date("M d, Y", strtotime($cr['tour_end_date']))   : "TBD";
$pdf->ReceiptRow('Duration:', "$start - $end");

// 2. Description / Itinerary
if(!empty($cr['description'])) {
    // Truncate if extremely long to fit receipt size
    $desc = (strlen($cr['description']) > 200) ? substr($cr['description'],0,200)."..." : $cr['description'];
    $pdf->MultiLineRow('Description / Itinerary', $desc);
}

// 3. Cost Breakdown
$pdf->SectionTitle("Cost Breakdown");
$pdf->ReceiptRow('Hours Per Day:', $cr['hours_per_day'] . " Hours");
$pdf->ReceiptRow('Rate Per Hour:', 'PHP ' . number_format($cr['payment'], 2));

// 4. Payment Summary
$pdf->SectionTitle("Payment Details");
$pdf->ReceiptRow('Total Amount:', 'PHP ' . number_format($cr['total_payment'], 2));

// Calculate Paid and Remaining
// Ensure values exist to avoid errors
$amount_paid = isset($cr['amount_paid']) ? $cr['amount_paid'] : 0;
$remaining = $cr['total_payment'] - $amount_paid;

$pdf->ReceiptRow('Amount Paid:', 'PHP ' . number_format($amount_paid, 2));

// Highlight Balance
if($remaining > 0) $pdf->SetTextColor(200, 0, 0); // Red if unpaid
else $pdf->SetTextColor(0, 128, 0); // Green if fully paid

$pdf->ReceiptRow('Remaining Bal:', 'PHP ' . number_format($remaining, 2), true);
$pdf->SetTextColor(0,0,0); // Reset

$pdf->ReceiptRow('Payment Mode:', $cr['payment_mode']);

// 5. Status Badge
$pdf->StatusBadge($cr['status']);

$pdf->Output();
?>