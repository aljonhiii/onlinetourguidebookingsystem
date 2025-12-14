<?php
session_start();
require_once "../classes/database.php";

// --- ADDED: PHPMailer Dependencies ---
require '../vendor/autoload.php'; 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// -------------------------------------

// Only logged-in users can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'user') {
    header("Location: ../log-in/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new Database();
    $conn = $db->connect();

    // Collect POST data
    $user_id = $_POST['user_id'];
    $guide_id = $_POST['guide_id'] ?? '';
    $place = trim($_POST['place'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $tour_start_date = $_POST['tour_start_date'] ?? '';
    $tour_end_date = $_POST['tour_end_date'] ?? '';
    $hours_per_day = $_POST['hours_per_day'] ?? '';
    $payment = $_POST['payment'] ?? '';
    $payment_mode = $_POST['payment_mode'] ?? '';

    // Save old inputs
    $_SESSION['form_old'] = $_POST;

    // Validate required fields
    $errors = [];
    if (!$place) $errors['place'] = "Place is required.";
    if (!$message) $errors['message'] = "Message is required.";
    if (!$tour_start_date) $errors['tour_start_date'] = "Start date is required.";
    if (!$tour_end_date) $errors['tour_end_date'] = "End date is required.";
    if (!$hours_per_day) $errors['hours_per_day'] = "Hours per day is required.";
    if (!$payment) $errors['payment'] = "Payment amount is required.";
    if (!$payment_mode) $errors['payment_mode'] = "Payment mode is required.";
    if (!$guide_id) $errors['guide_id'] = "Guide selection is required.";

    if (!empty($errors)) {
        $_SESSION['form_error'] = $errors;
        $_SESSION['error'] = "Please fill in all required fields.";
        header("Location: custom-request.php");
        exit;
    }

    // Validate numeric values
    if (!is_numeric($hours_per_day) || $hours_per_day <= 0) $hours_per_day = 1;
    if (!is_numeric($payment) || $payment <= 0) $payment = 0;

    // Validate dates
    $today = date('Y-m-d');
    if ($tour_start_date < $today || $tour_end_date < $today) {
        $_SESSION['error'] = "Tour dates cannot be in the past.";
        header("Location: custom-request.php");
        exit;
    }
    if ($tour_end_date < $tour_start_date) {
        $_SESSION['error'] = "Tour end date cannot be before start date.";
        header("Location: custom-request.php");
        exit;
    }

    try {
        // Check if guide is already booked
        $stmt = $conn->prepare("
            SELECT COUNT(*) FROM custom_requests
            WHERE guide_id = ? AND status = 'accepted'
            AND ((tour_start_date <= ? AND tour_end_date >= ?) OR (tour_start_date <= ? AND tour_end_date >= ?))
        ");
        $stmt->execute([$guide_id, $tour_start_date, $tour_start_date, $tour_end_date, $tour_end_date]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = "This guide is already booked for the selected dates.";
            header("Location: custom-request.php");
            exit;
        }

        // Calculate total days and total payment
        $start = new DateTime($tour_start_date);
        $end = new DateTime($tour_end_date);
        $total_days = $start->diff($end)->days + 1;
        $total_payment = $hours_per_day * $payment * $total_days;

        // Insert into custom_requests table
        $stmt = $conn->prepare("
            INSERT INTO custom_requests
            (user_id, guide_id, message, place, tour_start_date, tour_end_date, hours_per_day, payment, total_payment, payment_mode, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([
            $user_id,
            $guide_id,
            $message,
            $place,
            $tour_start_date,
            $tour_end_date,
            $hours_per_day,
            $payment,
            $total_payment,
            $payment_mode
        ]);
        
        // Get the ID of the new request for the notification link
        $request_id = $conn->lastInsertId();

        if (!empty($guide_id)) {
            // 1. Get Guide's User ID AND Email details
            // We join tables to get the email address immediately
            $guideStmt = $conn->prepare("
                SELECT g.user_id, u.email, u.fname, u.lname 
                FROM guides g 
                JOIN users u ON g.user_id = u.id 
                WHERE g.id = ?
            ");
            $guideStmt->execute([$guide_id]);
            $guideData = $guideStmt->fetch(PDO::FETCH_ASSOC);

            if ($guideData) {
                $target_guide_user_id = $guideData['user_id'];
                $guide_email = $guideData['email'];
                $guide_name = $guideData['fname'];

                // Get Sender Name for the message
                $userStmt = $conn->prepare("SELECT fname, lname FROM users WHERE id = ?");
                $userStmt->execute([$user_id]);
                $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
                $sender_name = $userData ? $userData['fname'] . ' ' . $userData['lname'] : 'A user';

                // 2. Insert into guide_notifications table (Internal)
                $notif_msg = "New Custom Request from $sender_name for a trip to $place.";
                $notifStmt = $conn->prepare("
                    INSERT INTO guide_notifications (user_id, request_id, type, message, is_read) 
                    VALUES (?, ?, 'custom', ?, 0)
                ");
                $notifStmt->execute([$target_guide_user_id, $request_id, $notif_msg]);

                // -----------------------------------------------------------
                // --- 3. SEND PROFESSIONAL EMAIL TO GUIDE ---
                // -----------------------------------------------------------
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'ae202403715@wmsu.edu.ph'; 
                    $mail->Password   = 'zxhv xzgy wtzb meii'; 
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;

                    $mail->setFrom('ae202403715@wmsu.edu.ph', 'Zamboanga Tour System');
                    $mail->addAddress($guide_email, $guide_name);

                    // Variables for Email
                    $ref_id = "REQ-" . date("Y") . "-" . str_pad($request_id, 4, '0', STR_PAD_LEFT);
                    $timestamp = date("F j, Y, g:i a");
                    $login_link = "http://localhost/mysystem/log-in/login.php";
                    $fmt_start = date("M d, Y", strtotime($tour_start_date));
                    $fmt_end = date("M d, Y", strtotime($tour_end_date));
                    $fmt_total = number_format($total_payment, 2);

                    $mail->isHTML(true);
                    $mail->Subject = "[New Booking] Custom Tour Request - Ref: $ref_id";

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
                                                <h2 style='margin: 0; color: #333333; font-size: 20px;'>New Booking Proposal</h2>
                                                <p style='margin: 5px 0 0; color: #999999; font-size: 12px;'>Reference ID: $ref_id</p>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td style='padding: 30px 40px;'>
                                                <p style='margin: 0 0 20px; font-size: 15px; color: #555555;'>Hello <strong>$guide_name</strong>,</p>
                                                
                                                <p style='margin: 0 0 20px; font-size: 15px; color: #555555; line-height: 1.6;'>
                                                    A client (<strong>$sender_name</strong>) has submitted a custom tour proposal for your review.<br>
                                                    Please verify the details below and log in to Accept or Reject.
                                                </p>

                                                <table width='100%' style='background-color: #f9f9f9; padding: 20px; border-left: 3px solid #008080; margin-bottom: 25px;'>
                                                    <tr>
                                                        <td style='font-size: 13px; color: #777; padding: 5px 0;'>Destination:</td>
                                                        <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right;'>$place</td>
                                                    </tr>
                                                    <tr>
                                                        <td style='font-size: 13px; color: #777; padding: 5px 0;'>Dates:</td>
                                                        <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right;'>$fmt_start — $fmt_end</td>
                                                    </tr>
                                                    <tr>
                                                        <td style='font-size: 13px; color: #777; padding: 5px 0;'>Hourly Offer:</td>
                                                        <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right;'>₱$payment / hr</td>
                                                    </tr>
                                                    <tr>
                                                        <td style='font-size: 13px; color: #777; padding: 5px 0;'>Est. Total Earnings:</td>
                                                        <td style='font-size: 14px; color: #008080; font-weight: bold; text-align: right;'>₱$fmt_total</td>
                                                    </tr>
                                                    
                                                    <tr>
                                                        <td colspan='2' style='padding-top: 15px;'>
                                                            <p style='font-size: 11px; color: #999; margin: 0 0 5px; text-transform: uppercase;'>Client Message:</p>
                                                            <div style='background: #fff; border: 1px solid #e0e0e0; padding: 10px; font-size: 13px; font-style: italic; color: #555; border-radius: 4px;'>
                                                                \"$message\"
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </table>

                                                <div style='text-align: center; width: 100%;'>
                                                    <a href='$login_link' style='background-color: #333333; color: #ffffff; padding: 12px 25px; text-decoration: none; font-size: 14px; font-weight: bold; border-radius: 4px;'>Login to Dashboard</a>
                                                </div>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td style='background-color: #fbfbfb; padding: 20px 40px; text-align: center; border-top: 1px solid #f0f0f0;'>
                                                <p style='margin: 0; font-size: 11px; color: #999999;'>
                                                    Automated System Notification<br>
                                                    &copy; " . date('Y') . " Zamboanga Tour System.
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
                    // Fail silently so the user request still goes through
                }
                // --- END EMAIL LOGIC ---
            }
        }

        $_SESSION['success'] = "Your custom tour request has been sent successfully!";
        unset($_SESSION['form_old']);
        header("Location: custom-request.php");
        exit;

    } catch (PDOException $e) {
        $_SESSION['error'] = "Error submitting request: " . $e->getMessage();
        header("Location: custom-request.php");
        exit;
    }

} else {
    header("Location: custom-request.php");
    exit;
}
?>