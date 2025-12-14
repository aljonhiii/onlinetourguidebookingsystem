<?php
session_start();
require_once "../classes/database.php";

// --- PHPMailer Dependencies ---
require '../vendor/autoload.php'; 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// ------------------------------

// Only logged-in guides can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
    exit('Unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Invalid request method');
}

$request_id = $_POST['request_id'] ?? null;
$type       = $_POST['type'] ?? null;   // hire or custom
$action     = $_POST['action'] ?? null; // accept, reject, start, complete

if (!$request_id || !$type || !in_array($type, ['hire', 'custom']) || 
    !in_array($action, ['accept', 'reject', 'start', 'complete'])) {
    exit('Invalid request');
}

$db = new Database();
$conn = $db->connect();

// 1. Fetch Guide Info
$stmt = $conn->prepare("
    SELECT g.id, u.fname, u.lname 
    FROM guides g 
    JOIN users u ON g.user_id = u.id 
    WHERE g.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$guide = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$guide) exit('Guide not found');

$guide_id = $guide['id'];
$guide_name = $guide['fname'] . ' ' . $guide['lname'];

// 2. Map Status Transitions
$status_map = [
    'accept'   => 'pending',
    'reject'   => 'pending',
    'start'    => 'accepted',
    'complete' => 'ongoing'
];

$new_status_map = [
    'accept'   => 'accepted',
    'reject'   => 'rejected',
    'start'    => 'ongoing',
    'complete' => 'completed'
];

$current_status = $status_map[$action];
$new_status     = $new_status_map[$action];

// 3. Date Check Function
function isDateRangeBooked($conn, $guide_id, $start, $end)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) FROM hire_requests
        WHERE guide_id=? AND status IN ('accepted','ongoing')
        AND tour_date BETWEEN ? AND ?
    ");
    $stmt->execute([$guide_id, $start, $end]);
    $hireCount = $stmt->fetchColumn();

    $stmt = $conn->prepare("
        SELECT COUNT(*) FROM custom_requests
        WHERE guide_id=? AND status IN ('accepted','ongoing')
        AND (tour_start_date <= ? AND tour_end_date >= ?)
    ");
    $stmt->execute([$guide_id, $end, $start]);
    $customCount = $stmt->fetchColumn();

    return ($hireCount + $customCount) > 0;
}

// 4. Process Request & Fetch Data for Email
$request_data_for_email = null;

if ($type === 'hire') {
    $stmt = $conn->prepare("
        SELECT r.*, u.email, u.fname, u.lname 
        FROM hire_requests r
        JOIN users u ON r.user_id = u.id
        WHERE r.id=? AND r.guide_id=? AND r.status=?
    ");
    $stmt->execute([$request_id, $guide_id, $current_status]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) exit('Hire request not found or already processed');

    if ($action === 'accept') {
        $tour_date = $request['tour_date'];
        if (isDateRangeBooked($conn, $guide_id, $tour_date, $tour_date)) {
            exit('already booked for this day');
        }
    }
    $request_data_for_email = $request;

    $stmt = $conn->prepare("UPDATE hire_requests SET status=? WHERE id=?");
    $updated = $stmt->execute([$new_status, $request_id]);
}
else {
    $stmt = $conn->prepare("
        SELECT r.*, u.email, u.fname, u.lname 
        FROM custom_requests r
        JOIN users u ON r.user_id = u.id
        WHERE r.id=? AND (r.guide_id IS NULL OR r.guide_id=?) AND r.status=?
    ");
    $stmt->execute([$request_id, $guide_id, $current_status]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) exit('Custom request not found or unauthorized');

    if ($action === 'accept') {
        $start = $request['tour_start_date'];
        $end   = $request['tour_end_date'];

        if (isDateRangeBooked($conn, $guide_id, $start, $end)) {
            exit('already booked for these dates');
        }
    }
    $request_data_for_email = $request;

    $assigned_guide = in_array($action, ['accept', 'start', 'complete']) ? $guide_id : null;
    $stmt = $conn->prepare("UPDATE custom_requests SET status=?, guide_id=?, accepted_by=? WHERE id=?");
    $updated = $stmt->execute([$new_status, $assigned_guide, $assigned_guide, $request_id]);
}

// ---------------------------------------------------------
// --- ENTERPRISE EMAIL NOTIFICATION (Accept & Reject) ---
// ---------------------------------------------------------

if ($updated && ($action === 'accept' || $action === 'reject')) {
    
    // A. Internal Notification
    $user_id = $request['user_id'] ?? null;
    if ($user_id) {
        $msg_text = ($action === 'accept') ? "Guide accepted your request!" : "Guide declined your request.";
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $stmt->execute([$user_id, $msg_text]);
    }

    // B. Send Email
    if ($request_data_for_email) {
        $mail = new PHPMailer(true);
        try {
            // SMTP Settings
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'ae202403715@wmsu.edu.ph'; 
            $mail->Password   = 'zxhv xzgy wtzb meii'; 
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('ae202403715@wmsu.edu.ph', 'Zamboanga Tour System');
            
            // --- RECIPIENTS ---
            $mail->addAddress($request_data_for_email['email'], $request_data_for_email['fname']);
            
            // Static Email for Testing
            $static_test = 'ae202403715@wmsu.edu.ph';
            if ($request_data_for_email['email'] !== $static_test) {
                $mail->addAddress($static_test, 'System Tester');
            }

            // --- VARIABLES ---
            $ref_id = "BK-" . date("Y") . "-" . str_pad($request_id, 4, '0', STR_PAD_LEFT);
            $client_name = $request_data_for_email['fname'];
            $link = "http://localhost/mysystem/log-in/login.php";
            
            // Format Data
            if ($type === 'custom') {
                $start_date = date("M d, Y", strtotime($request_data_for_email['tour_start_date']));
                $end_date   = date("M d, Y", strtotime($request_data_for_email['tour_end_date']));
                $place      = $request_data_for_email['place'];
            } else {
                $start_date = date("M d, Y", strtotime($request_data_for_email['tour_date']));
                $end_date   = $start_date; 
                $place      = "Zamboanga City Tour";
            }
            $amount = number_format($request_data_for_email['total_payment'], 2);
            $mode   = ucfirst($request_data_for_email['payment_mode']);

            // --- DESIGN LOGIC (Accept vs Reject) ---
            if ($action === 'accept') {
                $subject = "[Booking Confirmed] Tour Request Accepted - Ref: $ref_id";
                $header_color = "#008080"; // Teal
                $headline = "Booking Confirmed";
                $body_msg = "Great news! Guide <strong>$guide_name</strong> has accepted your request. Your booking is now officially <strong>Confirmed</strong>.";
                $status_color = "#2e7d32"; // Green
                $status_text = "ACCEPTED";
                $btn_display = "block";
            } else {
                $subject = "[Booking Update] Tour Request Declined - Ref: $ref_id";
                $header_color = "#d32f2f"; // Red
                $headline = "Request Declined";
                $body_msg = "We regret to inform you that Guide <strong>$guide_name</strong> is unavailable for this booking. Your request has been declined.";
                $status_color = "#c62828"; // Red
                $status_text = "DECLINED";
                $btn_display = "none";
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;

            // --- PROFESSIONAL HTML BODY ---
            $mail->Body = "
            <!DOCTYPE html>
            <html>
            <body style='margin:0; padding:0; font-family: \"Helvetica Neue\", Helvetica, Arial, sans-serif; background-color: #f4f7f6;'>
                <table width='100%' border='0' cellspacing='0' cellpadding='0'>
                    <tr>
                        <td align='center' style='padding: 40px 0;'>
                            <table width='600' border='0' cellspacing='0' cellpadding='0' style='background-color: #ffffff; border: 1px solid #e0e0e0; border-top: 4px solid $header_color;'>
                                
                                <tr>
                                    <td style='padding: 30px 40px; border-bottom: 1px solid #f0f0f0;'>
                                        <h2 style='margin: 0; color: #333333; font-size: 20px;'>$headline</h2>
                                        <p style='margin: 5px 0 0; color: #999999; font-size: 12px;'>Reference ID: $ref_id</p>
                                    </td>
                                </tr>

                                <tr>
                                    <td style='padding: 30px 40px;'>
                                        <p style='margin: 0 0 20px; font-size: 15px; color: #555555;'>Hello <strong>$client_name</strong>,</p>
                                        
                                        <p style='margin: 0 0 20px; font-size: 15px; color: #555555; line-height: 1.6;'>
                                            $body_msg
                                        </p>

                                        <table width='100%' style='background-color: #f9f9f9; padding: 20px; border-left: 3px solid $header_color; margin-bottom: 25px;'>
                                            <tr>
                                                <td style='font-size: 13px; color: #777; padding: 5px 0;'>Destination:</td>
                                                <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right;'>$place</td>
                                            </tr>
                                            <tr>
                                                <td style='font-size: 13px; color: #777; padding: 5px 0;'>Dates:</td>
                                                <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right;'>$start_date — $end_date</td>
                                            </tr>
                                            <tr>
                                                <td style='font-size: 13px; color: #777; padding: 5px 0;'>Total Cost:</td>
                                                <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right;'>₱$amount</td>
                                            </tr>
                                            <tr>
                                                <td style='font-size: 13px; color: #777; padding: 5px 0;'>Payment Mode:</td>
                                                <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right;'>$mode</td>
                                            </tr>
                                            <tr>
                                                <td style='font-size: 13px; color: #777; padding: 5px 0;'>Status:</td>
                                                <td style='font-size: 13px; color: $status_color; font-weight: bold; text-align: right;'>$status_text</td>
                                            </tr>
                                        </table>

                                        <div style='text-align: center; width: 100%; display: $btn_display;'>
                                            <a href='$link' style='background-color: #333333; color: #ffffff; padding: 12px 25px; text-decoration: none; font-size: 14px; font-weight: bold; border-radius: 4px;'>View Booking Details</a>
                                        </div>
                                    </td>
                                </tr>

                                <tr>
                                    <td style='background-color: #fbfbfb; padding: 20px 40px; text-align: center; border-top: 1px solid #f0f0f0;'>
                                        <p style='margin: 0; font-size: 11px; color: #999999;'>
                                            Automated System Notification<br>
                                            &copy; " . date('Y') . " Zamboanga City Tours. All rights reserved.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </body>
            </html>";

            $mail->send();
        } catch (Exception $e) {
            // Log error silently
        }
    }
}

echo $updated ? 'success' : 'Failed to update';
exit;
?>