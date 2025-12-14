<?php
session_start();
require_once "../classes/database.php";
require '../vendor/autoload.php'; // PHPMailer autoload
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Restrict access to logged-in users
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'user') {
    header("Location: ../log-in/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new Database();
    $conn = $db->connect();

    $user_id = $_SESSION['user_id'];
    $guide_id = $_POST['guide_id'] ?? null;
    $message = trim($_POST['message'] ?? '');
    $payment = $_POST['payment'] ?? null;
    $hours_per_day = $_POST['hours_per_day'] ?? 8;
    $payment_mode = $_POST['payment_mode'] ?? null;
    $tour_start_date = $_POST['tour_start_date'] ?? null;
    $tour_end_date = $_POST['tour_end_date'] ?? null;

    // Calculate total payment
    $total_payment = 0;
    if ($tour_start_date && $tour_end_date && is_numeric($payment) && is_numeric($hours_per_day)) {
        $start = new DateTime($tour_start_date);
        $end = new DateTime($tour_end_date);
        $days = $end->diff($start)->days + 1; // inclusive of start and end date
        $total_payment = $payment * $hours_per_day * $days;
    }

    $errors = [];

    // Validate required fields
    if (!$guide_id || !$message || !$payment || !$payment_mode || !$tour_start_date || !$tour_end_date) {
        $errors[] = "Please fill in all required fields including tour dates.";
    }

    // Validate tour dates
    $today = date('Y-m-d');
    if ($tour_start_date && $tour_start_date < $today) {
        $errors[] = "Tour start date cannot be in the past.";
    }
    if ($tour_end_date && $tour_end_date < $tour_start_date) {
        $errors[] = "Tour end date cannot be before the start date.";
    }

    // Validate payment
    if (!is_numeric($payment) || $payment <= 0) {
        $errors[] = "Payment must be a positive number.";
    }
    if (!is_numeric($hours_per_day) || $hours_per_day <= 0) {
        $errors[] = "Hours per day must be a positive number.";
    }

    // Stop if errors exist
    if (!empty($errors)) {
        $_SESSION['error'] = implode(" ", $errors);
        header("Location: hire-a-guide.php");
        exit;
    }

    try {
        // 1. Insert hire request
        $stmt = $conn->prepare("
            INSERT INTO hire_requests 
            (user_id, guide_id, message, tour_start_date, tour_end_date, hours_per_day, payment, total_payment, payment_mode, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$user_id, $guide_id, $message, $tour_start_date, $tour_end_date, $hours_per_day, $payment, $total_payment, $payment_mode]);
        
        // Get the ID of the request we just created
        $request_id = $conn->lastInsertId();


        // Get the Guide's User ID (to know who to notify)
        $guideStmt = $conn->prepare("SELECT user_id FROM guides WHERE id = ?");
        $guideStmt->execute([$guide_id]);
        $guideData = $guideStmt->fetch(PDO::FETCH_ASSOC);

        if ($guideData) {
            $guide_user_id = $guideData['user_id'];
            $sender_name = $_SESSION['fname'] . ' ' . $_SESSION['lname'];
            $notif_msg = "New Hire Request from $sender_name. Check your bookings.";

            // Insert into guide_notifications table
            $notifStmt = $conn->prepare("
                INSERT INTO guide_notifications (user_id, request_id, type, message, is_read) 
                VALUES (?, ?, 'hire', ?, 0)
            ");
            $notifStmt->execute([$guide_user_id, $request_id, $notif_msg]);
        }



        // Fetch guide details for Email
        $stmt = $conn->prepare("
            SELECT u.email, u.fname, u.lname 
            FROM guides g
            JOIN users u ON g.user_id = u.id
            WHERE g.id = ?
        ");
        $stmt->execute([$guide_id]);
        $guide = $stmt->fetch(PDO::FETCH_ASSOC);

       if ($guide) {
            // Send email to guide (PHPMailer)
            $mail = new PHPMailer(true);
            try {
                // Server Settings
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'ae202403715@wmsu.edu.ph'; 
                $mail->Password   = 'uobxbdncxuntchbb'; 
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;

                $mail->setFrom('ae202403715@wmsu.edu.ph', 'Zamboanga Tour System');
                $mail->addAddress($guide['email'], $guide['fname'].' '.$guide['lname']);

                // --- SYSTEM VARIABLES ---
                // Generate a professional Reference ID based on time
                $ref_id = "REQ-" . date("Ymd") . "-" . strtoupper(substr(uniqid(), -4));
                $timestamp = date("F j, Y, g:i a");
                $login_url = "http://localhost/mysystem/log-in/login.php";

                // --- DATA PREPARATION ---
                $startDate = date("M d, Y", strtotime($tour_start_date));
                $endDate   = date("M d, Y", strtotime($tour_end_date));
                $guideName = $guide['fname'];
                
                $mail->isHTML(true);
                $mail->Subject = "[Action Required] New Booking Request - Ref: $ref_id";
                
                // --- PROFESSIONAL HTML BODY ---
                $mail->Body = "
                <!DOCTYPE html>
                <html>
                <body style='margin:0; padding:0; font-family: \"Helvetica Neue\", Helvetica, Arial, sans-serif; background-color: #f4f7f6;'>
                    <table width='100%' border='0' cellspacing='0' cellpadding='0'>
                        <tr>
                            <td align='center' style='padding: 40px 0;'>
                                
                                <table width='600' border='0' cellspacing='0' cellpadding='0' style='background-color: #ffffff; border: 1px solid #e0e0e0; border-top: 4px solid #008080;'>
                                    
                                    <tr>
                                        <td style='padding: 30px 40px; border-bottom: 1px solid #f0f0f0;'>
                                            <h2 style='margin: 0; color: #333333; font-size: 20px;'>New Booking Request</h2>
                                            <p style='margin: 5px 0 0; color: #999999; font-size: 12px;'>Reference ID: $ref_id</p>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td style='padding: 30px 40px;'>
                                            <p style='margin: 0 0 20px; font-size: 15px; color: #555555;'>Dear <strong>$guideName</strong>,</p>
                                            
                                            <p style='margin: 0 0 20px; font-size: 15px; color: #555555; line-height: 1.6;'>
                                                You have received a new tour booking request. A client is interested in hiring your services for an upcoming trip.<br>
                                                <strong>Action Required:</strong> Please review the details below and Accept or Reject via your dashboard.
                                            </p>

                                            <table width='100%' style='background-color: #f9f9f9; padding: 20px; border-left: 3px solid #008080; margin-bottom: 25px;'>
                                                
                                                <tr>
                                                    <td style='font-size: 13px; color: #777; padding: 8px 0; border-bottom: 1px solid #eee;'>Tour Dates:</td>
                                                    <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 8px 0; border-bottom: 1px solid #eee;'>$startDate — $endDate</td>
                                                </tr>
                                                <tr>
                                                    <td style='font-size: 13px; color: #777; padding: 8px 0; border-bottom: 1px solid #eee;'>Rate Details:</td>
                                                    <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 8px 0; border-bottom: 1px solid #eee;'>₱$payment / hr ($hours_per_day hrs/day)</td>
                                                </tr>
                                                <tr>
                                                    <td style='font-size: 13px; color: #777; padding: 8px 0; border-bottom: 1px solid #eee;'>Total Payment:</td>
                                                    <td style='font-size: 14px; color: #008080; font-weight: bold; text-align: right; padding: 8px 0; border-bottom: 1px solid #eee;'>₱$total_payment <span style='font-size:11px; color:#999; font-weight:normal;'>($payment_mode)</span></td>
                                                </tr>
                                                
                                                <tr>
                                                    <td colspan='2' style='padding-top: 15px;'>
                                                        <p style='font-size: 11px; color: #999; margin: 0 0 5px; text-transform: uppercase;'>Client Message:</p>
                                                        <div style='background: #fff; border: 1px solid #e0e0e0; padding: 10px; font-size: 13px; font-style: italic; color: #555; border-radius: 4px;'>
                                                            \"$message\"
                                                        </div>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style='font-size: 13px; color: #777; padding: 15px 0 0;'>Request Time:</td>
                                                    <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 15px 0 0;'>$timestamp</td>
                                                </tr>
                                            </table>

                                            <div style='text-align: center; width: 100%;'>
                                                <a href='$login_url' style='background-color: #333333; color: #ffffff; padding: 12px 25px; text-decoration: none; font-size: 14px; font-weight: bold; border-radius: 4px;'>Login to Dashboard</a>
                                            </div>
                                            
                                            <p style='text-align: center; font-size: 12px; color: #999; margin-top: 20px;'>
                                                Please respond promptly to secure this booking.
                                            </p>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td style='background-color: #fbfbfb; padding: 20px 40px; text-align: center; border-top: 1px solid #f0f0f0;'>
                                            <p style='margin: 0; font-size: 11px; color: #999999;'>
                                                Automated System Notification<br>
                                                &copy; " . date('Y') . " Zamboanga Tour System. All rights reserved.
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
                // Log error if needed
            }
        }

        $_SESSION['success'] = "Your request has been sent successfully! The guide has been notified.";

    } catch (PDOException $e) {
        $_SESSION['error'] = "Error submitting request: " . $e->getMessage();
    }

    header("Location: hire-a-guide.php");
    exit;
}
?>