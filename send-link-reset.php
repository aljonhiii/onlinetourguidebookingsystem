<?php
require '../classes/database.php';
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$db = new Database();
$conn = $db->connect(); 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];

    // Check if user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

   if ($user) {
        // 1. Generate Token & Expiry
        $token = bin2hex(random_bytes(50));
        $expiry = date("Y-m-d H:i:s", strtotime('+1 hour'));

        // 2. Update Database
        $stmt = $conn->prepare("UPDATE users SET reset_token = :token, token_expiry = :expiry WHERE id = :id");
        $stmt->bindValue(':token', $token, PDO::PARAM_STR);
        $stmt->bindValue(':expiry', $expiry, PDO::PARAM_STR);
        $stmt->bindValue(':id', $user['id'], PDO::PARAM_INT);
        $stmt->execute();

        // 3. Prepare Link & System Variables
        $reset_link = "http://localhost/mysystem/log-in/reset-password.php?token=$token";
        
        // Generate a "Security Reference ID" for professional look
        $ref_id = "PWD-" . date("Y") . "-" . strtoupper(substr($token, 0, 6));
        $timestamp = date("F j, Y, g:i a");
        $user_email = $email; // Assuming $email is the var holding the address

        // 4. Send Email via PHPMailer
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

            // Headers
            $mail->setFrom('ae202403715@wmsu.edu.ph', 'Zamboanga Tour Security');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = "[Security] Password Reset Request - Ref: $ref_id";
            
            // --- ENTERPRISE EMAIL DESIGN ---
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
                                        <h2 style='margin: 0; color: #333333; font-size: 20px;'>Security Notification</h2>
                                        <p style='margin: 5px 0 0; color: #999999; font-size: 12px;'>Reference ID: $ref_id</p>
                                    </td>
                                </tr>

                                <tr>
                                    <td style='padding: 30px 40px;'>
                                        <p style='margin: 0 0 20px; font-size: 15px; color: #555555;'>Hello,</p>
                                        
                                        <p style='margin: 0 0 20px; font-size: 15px; color: #555555; line-height: 1.6;'>
                                            We received a request to reset the password for the account associated with <strong>$user_email</strong>.
                                        </p>

                                        <div style='text-align: center; margin: 35px 0;'>
                                            <a href='$reset_link' style='background-color: #008080; color: #ffffff; padding: 14px 28px; text-decoration: none; font-size: 16px; font-weight: bold; border-radius: 4px; box-shadow: 0 2px 5px rgba(0,128,128,0.2);'>Reset Password</a>
                                        </div>

                                        <table width='100%' style='background-color: #fff8f8; border: 1px solid #ffcdd2; border-radius: 4px; padding: 15px; margin-bottom: 25px;'>
                                            <tr>
                                                <td style='font-size: 13px; color: #d32f2f;'>
                                                    <strong>Important:</strong> This link is valid for <strong>1 hour</strong> only. If you did not request a password reset, please ignore this email or contact support if you have concerns.
                                                </td>
                                            </tr>
                                        </table>

                                        <p style='font-size: 12px; color: #999; margin-top: 30px; border-top: 1px solid #eee; padding-top: 10px;'>
                                            <strong>Request Time:</strong> $timestamp <br>
                                            <strong>Secure Link:</strong> <a href='$reset_link' style='color: #008080; word-break: break-all;'>$reset_link</a>
                                        </p>
                                    </td>
                                </tr>

                                <tr>
                                    <td style='background-color: #fbfbfb; padding: 20px 40px; text-align: center; border-top: 1px solid #f0f0f0;'>
                                        <p style='margin: 0; font-size: 11px; color: #999999;'>
                                            This is an automated security alert.<br>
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
            echo "Reset link sent! Check your email.";
        } catch (Exception $e) {
            echo "Could not send email: {$mail->ErrorInfo}";
        }
    }
}

?>
