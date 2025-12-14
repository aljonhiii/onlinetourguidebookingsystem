<?php
session_start();
require_once "../classes/database.php";
require '../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
    header("Location: ../log-in/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['request_id'])) {
    $request_id = $_POST['request_id'];
    $guide_id = $_SESSION['user_id'];

    $db = new Database();
    $conn = $db->connect();

    // Fetch User Details
    $stmt = $conn->prepare("
        SELECT u.email, u.fname, u.lname, h.id
        FROM hire_requests h
        JOIN users u ON u.id = h.user_id
        WHERE h.id = :id AND h.guide_id = :guide_id
    ");
    $stmt->bindValue(':id', $request_id, PDO::PARAM_INT);
    $stmt->bindValue(':guide_id', $guide_id, PDO::PARAM_INT);
    $stmt->execute();
    $hire = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$hire) {
        $_SESSION['error'] = "Request not found or unauthorized.";
        header("Location: guide-dashboard.php");
        exit;
    }

    // Update Status to Accepted
    $update = $conn->prepare("
        UPDATE hire_requests 
        SET status = 'accepted', accepted_by = :guide_id 
        WHERE id = :id
    ");
    $update->bindValue(':guide_id', $guide_id, PDO::PARAM_INT);
    $update->bindValue(':id', $request_id, PDO::PARAM_INT);
    $update->execute();

    // --- SEND EMAIL ---
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'ae202403715@wmsu.edu.ph'; // your Gmail
        $mail->Password = 'zxhv xzgy wtzb meii'; // Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('ae202403715@wmsu.edu.ph', 'Zamboanga City Guide Booking');
        $mail->addAddress($hire['email'], $hire['fname'] . ' ' . $hire['lname']);

        $mail->isHTML(true);
        $mail->Subject = 'Booking Update: Request Accepted!';
        
        // --- PROFESSIONAL "SUCCESS" DESIGN ---
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 40px 0;'>
                <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.1);'>
                    
                    <div style='background-color: #008080; padding: 30px; text-align: center;'>
                        <h2 style='color: #ffffff; margin: 0; font-size: 24px;'>Booking Accepted!</h2>
                    </div>

                    <div style='padding: 40px 30px; text-align: center; color: #333333;'>
                        
                        <div style='display: inline-block; width: 60px; height: 60px; background-color: #e8f5e9; border-radius: 50%; color: #2e7d32; font-size: 30px; line-height: 60px; margin-bottom: 20px;'>
                            ✓
                        </div>

                        <p style='font-size: 18px; margin: 0 0 10px; color: #008080;'><strong>Hi {$hire['fname']},</strong></p>
                        
                        <p style='line-height: 1.6; color: #555; font-size: 15px;'>
                            We are pleased to inform you that your guide has officially <strong>accepted</strong> your hire request!
                        </p>
                        
                        <p style='line-height: 1.6; color: #555; font-size: 15px;'>
                            Your tour is now confirmed. You can now communicate with your guide to finalize the meeting place and time.
                        </p>

                        <div style='margin-top: 30px;'>
                            <a href='http://localhost/mysystem/user/my-requests.php' style='background-color: #008080; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px; display: inline-block;'>View Booking Details</a>
                        </div>
                    </div>
                    
                    <div style='background-color: #eeeeee; padding: 15px; text-align: center; font-size: 11px; color: #888;'>
                        &copy; " . date('Y') . " Zamboanga City Tours. All rights reserved.
                    </div>
                </div>
            </div>
        ";

        $mail->send();
        $_SESSION['success'] = "Request accepted and email sent successfully!";
    } catch (Exception $e) {
        $_SESSION['error'] = "Accepted, but email failed: {$mail->ErrorInfo}";
    }

    header("Location: guide-dashboard.php");
    exit;
}
?>