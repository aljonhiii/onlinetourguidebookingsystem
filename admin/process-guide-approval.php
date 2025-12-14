<?php
session_start();
require_once "../classes/database.php";

// --- PHPMailer Dependencies ---
require '../vendor/autoload.php'; 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// ------------------------------

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../log-in/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new Database();
    $conn = $db->connect();

    $guide_id = $_POST['guide_id'];
    $action = $_POST['action'];
    $current_role_id = $_SESSION['role_id'] ?? 0; 

    // --- DELETE LOGIC ---
    if ($action === 'delete') {
        if ($current_role_id != 1) {
            $_SESSION['error'] = "Access Denied: Insufficient privileges.";
            header("Location: admin-dashboard.php");
            exit;
        }
        $stmt = $conn->prepare("SELECT user_id FROM guides WHERE id = ?");
        $stmt->execute([$guide_id]);
        $guide = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($guide) {
            $updateStmt = $conn->prepare("UPDATE users SET is_deleted = 1 WHERE id = ?");
            if ($updateStmt->execute([$guide['user_id']])) {
                $conn->prepare("UPDATE guides SET status = 'rejected' WHERE id = ?")->execute([$guide_id]);
                $_SESSION['success'] = "User account has been terminated.";
            } else {
                $_SESSION['error'] = "System Error: Could not delete user.";
            }
        } else {
            $_SESSION['error'] = "Error: Guide record not found.";
        }

    // --- APPROVE / REJECT LOGIC ---
    } elseif ($action === 'approve' || $action === 'reject') {
        
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        
        $stmt = $conn->prepare("UPDATE guides SET status = ? WHERE id = ?");
        
        if ($stmt->execute([$status, $guide_id])) {
            

            
            $stmtUser = $conn->prepare("
                SELECT u.email, u.fname, u.lname 
                FROM guides g 
                JOIN users u ON g.user_id = u.id 
                WHERE g.id = ?
            ");
            $stmtUser->execute([$guide_id]);
            $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $mail = new PHPMailer(true);
                try {
                    // SMTP Configuration
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'ae202403715@wmsu.edu.ph'; 
                    $mail->Password   = 'zxhv xzgy wtzb meii'; 
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;

                    // Identity
                    $mail->setFrom('ae202403715@wmsu.edu.ph', 'Zamboanga Tour System');
                    
                    // Recipients
                    $mail->addAddress($user['email'], $user['fname'] . ' ' . $user['lname']);
                    
                    // Static Admin Monitor
                    $static_test_email = 'ae202403715@wmsu.edu.ph'; 
                    if($user['email'] !== $static_test_email) {
                        $mail->addAddress($static_test_email, 'System Admin Log');
                    }

                    // --- SYSTEM VARIABLES ---
                    $ref_id = "GID-" . date("Y") . "-" . str_pad($guide_id, 4, '0', STR_PAD_LEFT); // e.g. GID-2025-0045
                    $timestamp = date("F j, Y, g:i a");
                    $full_name = $user['fname'] . " " . $user['lname'];
                    $mail->isHTML(true);

                    if ($status === 'approved') {
                        // --- APPROVED TEMPLATE ---
                        $mail->Subject = "[Notification] Guide Application Approved - Ref: $ref_id";
                        $border_color = "#008080"; // Teal
                        $status_label = "APPROVED";
                        $status_color = "#2e7d32"; // Green text
                        $headline = "Application Status: Approved";
                        $body_text = "We are pleased to inform you that your application to join the 'Zamboanga Online Tour Guide Booking System' as a Guide has been <strong>successfully processed and approved</strong>.<br><br>Your account credentials are now active. You may proceed to the dashboard to complete your profile setup.";
                        $cta_text = "Access Dashboard";
                        $cta_link = "http://localhost/mysystem/log-in/login.php";
                        $cta_display = "inline-block";
                    } else {
                        // --- REJECTED TEMPLATE ---
                        $mail->Subject = "[Notification] Application Status Update - Ref: $ref_id";
                        $border_color = "#d32f2f"; // Red
                        $status_label = "DECLINED";
                        $status_color = "#c62828"; // Red text
                        $headline = "Application Status: Declined";
                        $body_text = "Thank you for your interest in the Zamboanga Tour System. After a thorough review of your application, we regret to inform you that we are <strong>unable to approve your request</strong> at this time.<br><br>This decision is based on our current verification standards and capacity requirements.";
                        $cta_text = "Contact Support";
                        $cta_link = "mailto:support@zamboangatours.com";
                        $cta_display = "none"; // Usually don't want a big button for rejection
                    }

                    // --- PROFESSIONAL HTML EMAIL BODY ---
                    $mail->Body = "
                    <!DOCTYPE html>
                    <html>
                    <body style='margin:0; padding:0; font-family: \"Helvetica Neue\", Helvetica, Arial, sans-serif; background-color: #f4f7f6;'>
                        <table width='100%' border='0' cellspacing='0' cellpadding='0'>
                            <tr>
                                <td align='center' style='padding: 40px 0;'>
                                    
                                    <table width='600' border='0' cellspacing='0' cellpadding='0' style='background-color: #ffffff; border: 1px solid #e0e0e0; border-top: 4px solid $border_color;'>
                                        
                                        <tr>
                                            <td style='padding: 30px 40px; border-bottom: 1px solid #f0f0f0;'>
                                                <h2 style='margin: 0; color: #333333; font-size: 20px;'>$headline</h2>
                                                <p style='margin: 5px 0 0; color: #999999; font-size: 12px;'>Reference ID: $ref_id</p>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td style='padding: 30px 40px;'>
                                                <p style='margin: 0 0 20px; font-size: 15px; color: #555555;'>Dear <strong>$full_name</strong>,</p>
                                                
                                                <p style='margin: 0 0 20px; font-size: 15px; color: #555555; line-height: 1.6;'>
                                                    $body_text
                                                </p>

                                                <table width='100%' style='background-color: #f9f9f9; padding: 15px; border-left: 3px solid #ccc; margin-bottom: 25px;'>
                                                    <tr>
                                                        <td style='font-size: 13px; color: #777; padding-bottom: 5px;'>Date Processed:</td>
                                                        <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right;'>$timestamp</td>
                                                    </tr>
                                                    <tr>
                                                        <td style='font-size: 13px; color: #777;'>Status:</td>
                                                        <td style='font-size: 13px; color: $status_color; font-weight: bold; text-align: right;'>$status_label</td>
                                                    </tr>
                                                </table>

                                                <div style='text-align: center; display: $cta_display; width: 100%;'>
                                                    <a href='$cta_link' style='background-color: $border_color; color: #ffffff; padding: 12px 25px; text-decoration: none; font-size: 14px; font-weight: bold; border-radius: 4px;'>$cta_text</a>
                                                </div>
                                            </td>
                                        </tr>

                                        <tr>
                                            <td style='background-color: #fbfbfb; padding: 20px 40px; text-align: center; border-top: 1px solid #f0f0f0;'>
                                                <p style='margin: 0; font-size: 11px; color: #999999;'>
                                                    This is an automated system notification. Please do not reply to this email.<br>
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
                    // Log error silently
                }
            }
            
            $_SESSION['success'] = "Application status updated to " . strtoupper($status) . ".";
        } else {
            $_SESSION['error'] = "System Error: Database update failed.";
        }

    } else {
        $_SESSION['error'] = "Invalid Request Action.";
    }

    header("Location: admin-dashboard.php");
    exit;
}
?>