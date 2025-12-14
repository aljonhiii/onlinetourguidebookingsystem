<?php
session_start();
require_once "../classes/database.php";
require '../vendor/autoload.php'; // PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Only guides can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
    exit('error');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('error');
}

// Get POST data
$request_id = $_POST['request_id'] ?? null;
$action     = $_POST['action'] ?? null;

if (!$request_id || !in_array($action, ['accept','reject'])) {
    exit('error');
}

// Connect to DB
$db = new Database();
$conn = $db->connect();

// Fetch guide ID
$stmt = $conn->prepare("SELECT id FROM guides WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$guide = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$guide) exit('error');
$guide_id = $guide['id'];

// Determine new status
$new_status = $action === 'accept' ? 'accepted' : 'rejected';
$accepted_by = $action === 'accept' ? $guide_id : null;

// Update custom request (allow unassigned requests)
$stmt = $conn->prepare("
    UPDATE custom_requests
    SET status = ?, accepted_by = ?, guide_id = ?
    WHERE id = ? AND status = 'pending' AND (guide_id IS NULL OR guide_id = 0 OR guide_id = ?)
");
$stmt->execute([$new_status, $accepted_by, $guide_id, $request_id, $guide_id]);

if($stmt->rowCount() === 0){
    // Debug info if no row updated
    $stmt2 = $conn->prepare("SELECT * FROM custom_requests WHERE id = ?");
    $stmt2->execute([$request_id]);
    $request_debug = $stmt2->fetch(PDO::FETCH_ASSOC);
    exit("No rows updated. Current request data: " . json_encode($request_debug));
}

/// Send email only if accepted
if($action === 'accept'){
    $stmt2 = $conn->prepare("
        SELECT u.email, u.fname, u.lname 
        FROM custom_requests cr 
        JOIN users u ON cr.user_id = u.id 
        WHERE cr.id = ?
    ");
    $stmt2->execute([$request_id]);
    $user = $stmt2->fetch(PDO::FETCH_ASSOC);

    if($user){
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'ae202403715@wmsu.edu.ph';
            $mail->Password = 'zxhv xzgy wtzb meii'; // Your app password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('ae202403715@wmsu.edu.ph','Zamboanga City Guide Booking');
            $mail->addAddress($user['email'], $user['fname'].' '.$user['lname']);
            
            $mail->isHTML(true);
            $mail->Subject = "Good News! Your Request is Accepted"; // More engaging subject
            
            // --- PROFESSIONAL ACCEPTANCE DESIGN ---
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

                        <p style='font-size: 18px; margin: 0 0 10px; color: #008080;'><strong>Hi {$user['fname']},</strong></p>
                        
                        <p style='line-height: 1.6; color: #555; font-size: 15px;'>
                            Great news! The tour guide has reviewed and <strong>accepted</strong> your custom tour request.
                        </p>
                        
                        <p style='line-height: 1.6; color: #555; font-size: 15px;'>
                            Your tour is now confirmed pending any final arrangements. Please log in to view the full details and communicate with your guide.
                        </p>

                        <div style='margin-top: 30px;'>
                            <a href='http://localhost/mysystem/user/my-requests.php' style='background-color: #008080; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px; display: inline-block;'>View Booking Details</a>
                        </div>
                    </div>
                    
                    <div style='background-color: #eeeeee; padding: 15px; text-align: center; font-size: 11px; color: #888;'>
                        &copy; " . date('Y') . " Zamboanga City Tours. All rights reserved.
                    </div>
                </div>
            </div>";
            
            $mail->send();
        } catch(Exception $e){
            // Log error if needed
        }
    }
}

echo 'success';
exit;
?>
