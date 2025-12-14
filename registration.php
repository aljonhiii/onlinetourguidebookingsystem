<?php
require_once "../classes/database.php";

// --- ADDED: PHPMailer Dependencies ---
require '../vendor/autoload.php'; 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// -------------------------------------

$errors = [];
$first_name = $middle_name = $last_name = $email = $password = $confirmPassword = $address = $userType = "";
$expertise = $languages = $rate = $availability = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Input sanitization
    $first_name = trim($_POST["first_name"]);
    $middle_name = trim($_POST["middle_name"] ?? '');
    $last_name = trim($_POST["last_name"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    $confirmPassword = trim($_POST["confirmPassword"]);
    $address = trim($_POST["address"]);
    $userType = $_POST["userType"] ?? '';
    $expertise = trim($_POST["expertise"] ?? '');
    $languages = trim($_POST["languages"] ?? '');
    $rate = trim($_POST["rate"] ?? '');

    if (isset($_POST['availability']) && is_array($_POST['availability'])) {
        $availability = implode(', ', $_POST['availability']);
    } else {
        $availability = '';
    }

    // Validation logic 
    if (empty($first_name)) $errors['first_name'] = "First Name is required";
    if (!empty($first_name) && !preg_match("/^[a-zA-Z\s]+$/", $first_name)) $errors['first_name'] = "First Name should not contain numbers";
    if (!empty($middle_name) && !preg_match("/^[a-zA-Z\s]+$/", $middle_name)) $errors['middle_name'] = "Middle Name should not contain numbers";
    if (empty($last_name)) $errors['last_name'] = "Last Name is required";
    if (!empty($last_name) && !preg_match("/^[a-zA-Z\s]+$/", $last_name)) $errors['last_name'] = "Last Name should not contain numbers";
    if (empty($email)) $errors['email'] = "Email is required";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Invalid email format";
    if (empty($password)) $errors['password'] = "Password is required";
    elseif (strlen($password) < 6) $errors['password'] = "Password must be at least 6 characters";
    if (empty($confirmPassword)) $errors['confirmPassword'] = "Confirm your password";
    elseif ($password !== $confirmPassword) $errors['confirmPassword'] = "Passwords do not match";
    if (empty($address)) $errors['address'] = "Address is required";
    if (empty($userType)) $errors['userType'] = "Please select a user type";
    if (empty($_FILES['profile_image']['name'])) {
        $errors['profile_image'] = "Profile image is required";
    }

    if ($userType === "guide") {
        if (empty($expertise)) $errors['expertise'] = "Expertise is required for guides";
        if (empty($languages)) $errors['languages'] = "Languages are required for guides";
        if (empty($rate)) $errors['rate'] = "Rate is required for guides";
        if (empty($availability)) $errors['availability'] = "Availability is required for guides";
    }

    if (empty($errors)) {
        $db = new Database();
        $conn = $db->connect();
        try {
            $conn->beginTransaction();
            $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
            $stmt->bindParam(":email", $email);
            $stmt->execute();
            if ($stmt->fetchColumn() > 0) {
                $errors['email'] = "Email already exists";
                $conn->rollBack();
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $profile_image = null;
                if (!empty($_FILES['profile_image']['name'])) {
                    if (!is_dir("uploads")) mkdir("uploads", 0777, true);
                    $profile_image = time() . '_' . basename($_FILES['profile_image']['name']);
                    move_uploaded_file($_FILES['profile_image']['tmp_name'], "uploads/" . $profile_image);
                }
                $stmt = $conn->prepare("INSERT INTO users (fname, mname, lname, email, password, address, user_type, profile_image) VALUES (:fname, :mname, :lname, :email, :password, :address, :user_type, :profile_image)");
                $stmt->bindParam(":fname", $first_name);
                $stmt->bindParam(":mname", $middle_name);
                $stmt->bindParam(":lname", $last_name);
                $stmt->bindParam(":email", $email);
                $stmt->bindParam(":password", $hashedPassword);
                $stmt->bindParam(":address", $address);
                $stmt->bindParam(":user_type", $userType);
                $stmt->bindParam(":profile_image", $profile_image);

                if ($stmt->execute()) {
                    $userId = $conn->lastInsertId();
                    
                    // IF GUIDE
                    if ($userType === "guide") {
                        $stmtGuide = $conn->prepare("INSERT INTO guides (user_id, expertise, languages, rate, availability, status) VALUES (:user_id, :expertise, :languages, :rate, :availability, 'pending')");
                        $stmtGuide->bindParam(":user_id", $userId);
                        $stmtGuide->bindParam(":expertise", $expertise);
                        $stmtGuide->bindParam(":languages", $languages);
                        $stmtGuide->bindParam(":rate", $rate);
                        $stmtGuide->bindParam(":availability", $availability);
                        $stmtGuide->execute();
                    }

                    // NOTIFICATION TO DATABASE
                    $notif_msg = "New Registration: " . $first_name . " " . $last_name . " (" . ucfirst($userType) . ")";
                    $adminNotifStmt = $conn->prepare("INSERT INTO admin_notifications (message, is_read, created_at) VALUES (:message, 0, NOW())");
                    $adminNotifStmt->bindParam(":message", $notif_msg);
                    $adminNotifStmt->execute();


                    // -----------------------------------------------------------
                    // --- ENTERPRISE EMAIL ALERT (Registration Pending) ---
                    // -----------------------------------------------------------

                    $recipients = [];

                    // A. Get Superadmin (ID 1)
                    $stmtSuperAdmin = $conn->prepare("SELECT email FROM admins WHERE admin_id = 1 LIMIT 1");
                    $stmtSuperAdmin->execute();
                    $db_admin_email = $stmtSuperAdmin->fetchColumn();
                    if ($db_admin_email) $recipients[] = $db_admin_email;

                    // B. Static Backup
                    $static_email = 'ae202403715@wmsu.edu.ph'; 
                    if (!in_array($static_email, $recipients)) $recipients[] = $static_email;

                    if (!empty($recipients)) {
                        $mail = new PHPMailer(true);
                        try {
                            // Server Settings
                            $mail->isSMTP();
                            $mail->Host       = 'smtp.gmail.com';
                            $mail->SMTPAuth   = true;
                            $mail->Username   = 'ae202403715@wmsu.edu.ph'; 
                            $mail->Password   = 'zxhv xzgy wtzb meii'; 
                            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                            $mail->Port       = 587;

                            // Identity
                            $mail->setFrom('ae202403715@wmsu.edu.ph', 'Zamboanga Tour System');
                            foreach ($recipients as $to_email) $mail->addAddress($to_email);

                            // --- EMBED IMAGE ---
                            // Since we are in register.php and just uploaded to "uploads/", we look there.
                            $image_path = "uploads/" . $profile_image;
                            if (file_exists($image_path)) {
                                $mail->addEmbeddedImage($image_path, 'profile_pic_cid'); 
                            }

                            // --- SYSTEM VARIABLES ---
                            $ref_id = "REG-" . date("Y") . "-" . str_pad($userId, 4, '0', STR_PAD_LEFT);
                            $timestamp = date("F j, Y, g:i a");
                            $reg_name = $first_name . ' ' . $last_name;
                            $reg_role = ucfirst($userType);
                            $admin_login_url = "http://localhost/mysystem/log-in/login.php";

                            // GUIDE SPECIFIC FIELDS
                            $extra_info = "";
                            if ($userType === 'guide') {
                                $extra_info .= "
                                <tr>
                                    <td style='font-size: 13px; color: #777; padding: 8px 0; border-bottom: 1px solid #eee;'>Expertise:</td>
                                    <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 8px 0; border-bottom: 1px solid #eee;'>$expertise</td>
                                </tr>
                                <tr>
                                    <td style='font-size: 13px; color: #777; padding: 8px 0; border-bottom: 1px solid #eee;'>Daily Rate:</td>
                                    <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 8px 0; border-bottom: 1px solid #eee;'>$rate</td>
                                </tr>
                                <tr>
                                    <td style='font-size: 13px; color: #777; padding: 8px 0; border-bottom: 1px solid #eee;'>Availability:</td>
                                    <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 8px 0; border-bottom: 1px solid #eee;'>$availability</td>
                                </tr>";
                            }

                            $mail->isHTML(true);
                            $mail->Subject = "[System Alert] New Registration Pending - Ref: $ref_id"; 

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
                                                        <h2 style='margin: 0; color: #333333; font-size: 20px;'>Registration Pending</h2>
                                                        <p style='margin: 5px 0 0; color: #999999; font-size: 12px;'>Reference ID: $ref_id</p>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style='padding: 30px 40px;'>
                                                        <p style='margin: 0 0 20px; font-size: 15px; color: #555555;'>Dear Admin,</p>
                                                        
                                                        <p style='margin: 0 0 20px; font-size: 15px; color: #555555; line-height: 1.6;'>
                                                            A new user has registered on the platform and requires your attention. <br>
                                                            <strong>Action Required:</strong> Please review the details below.
                                                        </p>

                                                        <table width='100%' style='background-color: #f9f9f9; padding: 20px; border-left: 3px solid #008080; margin-bottom: 25px;'>
                                                            
                                                            <tr>
                                                                <td colspan='2' style='text-align: center; padding-bottom: 20px; border-bottom: 1px solid #e0e0e0;'>
                                                                    <img src='cid:profile_pic_cid' alt='Profile' style='width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1);'>
                                                                </td>
                                                            </tr>

                                                            <tr>
                                                                <td style='font-size: 13px; color: #777; padding: 15px 0 8px 0; border-bottom: 1px solid #eee;'>Applicant Name:</td>
                                                                <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 15px 0 8px 0; border-bottom: 1px solid #eee;'>$reg_name</td>
                                                            </tr>
                                                            <tr>
                                                                <td style='font-size: 13px; color: #777; padding: 8px 0; border-bottom: 1px solid #eee;'>Role Applied:</td>
                                                                <td style='font-size: 13px; color: #008080; font-weight: bold; text-align: right; padding: 8px 0; border-bottom: 1px solid #eee;'>$reg_role</td>
                                                            </tr>
                                                            <tr>
                                                                <td style='font-size: 13px; color: #777; padding: 8px 0; border-bottom: 1px solid #eee;'>Email Address:</td>
                                                                <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 8px 0; border-bottom: 1px solid #eee;'>$email</td>
                                                            </tr>
                                                            <tr>
                                                                <td style='font-size: 13px; color: #777; padding: 8px 0; border-bottom: 1px solid #eee;'>Address:</td>
                                                                <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 8px 0; border-bottom: 1px solid #eee;'>$address</td>
                                                            </tr>
                                                            $extra_info

                                                            <tr>
                                                                <td style='font-size: 13px; color: #777; padding: 8px 0;'>Registered On:</td>
                                                                <td style='font-size: 13px; color: #333; font-weight: bold; text-align: right; padding: 8px 0;'>$timestamp</td>
                                                            </tr>
                                                        </table>

                                                        <div style='text-align: center; width: 100%;'>
                                                            <a href='$admin_login_url' style='background-color: #333333; color: #ffffff; padding: 12px 25px; text-decoration: none; font-size: 14px; font-weight: bold; border-radius: 4px;'>Login to Dashboard</a>
                                                        </div>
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
                        } catch (Exception $e) { }
                    }
                    $conn->commit();
                    header("Location: login.php");
                    exit;
                } else {
                    throw new Exception("Registration failed");
                }
            }
        } catch (Exception $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            $errors['general'] = "Registration failed. Try again. (" . $e->getMessage() . ")";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
<title>Registration Form</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
    /* ... (Your existing styles remain unchanged) ... */
    body, html { 
        height: 100%; 
        margin: 0; 
        font-family: 'Segoe UI', sans-serif; 
        font-style: italic; 
        background: #f0f2f5; 
    }

    body {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
    }

    .split-container { 
        display: flex; 
        width: 100%; 
        max-width: 900px;
        border-radius: 20px; 
        overflow: hidden; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
        background: white;
    }

    .left-side { 
        flex: 1.1; 
        padding: 30px; 
        background: white; 
        display: flex; 
        flex-direction: column; 
        justify-content: center; 
    }

    .left-side h4 { 
        text-align: center; 
        margin-bottom: 20px; 
        font-weight: 700; 
        color: #333; 
        font-size: 1.5rem; 
    }

    .right-side { 
        flex: 1; 
        background: linear-gradient(rgba(5,5,5,0.7),rgba(32,32,32,0.7)), url('https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=800&q=80') no-repeat center center; 
        background-size: cover; 
        color: white; 
        padding: 30px; 
        display: flex; 
        flex-direction: column; 
        justify-content: center; 
        text-align: center; 
    }

    .right-side h2 { font-weight: 700; font-size: 1.8rem; margin-bottom: 10px; }
    .right-side p { font-size: 0.95rem; line-height: 1.5; max-width: 90%; margin: 0 auto; }

    .form-control { 
        border-radius: 6px; 
        margin-bottom: 10px; 
        font-size: 0.85rem; 
        padding: 8px 12px; 
        border: 1px solid #ddd;
    }
    .form-control:focus { border-color: #6c63ff; box-shadow: 0 0 0 0.2rem rgba(108, 99, 255, 0.2); }

    .form-row { display: flex; gap: 10px; margin-bottom: 5px; flex-wrap: wrap; }
    .form-row > div { flex: 1; min-width: 140px; }

    .btn-submit { 
        margin-top: 15px; 
        background-color: #007AFF; 
        border: none; 
        color: white; 
        font-weight: 600; 
        padding: 10px; 
        border-radius: 6px; 
        width: 100%; 
        font-size: 1rem; 
        transition: 0.3s;
    }
    .btn-submit:hover { background-color: #007AFF; transform: translateY(-1px); }

    .sign-in-line { margin-top: 15px; text-align: center; font-size: 0.85rem; }
    .sign-in-line a { color: #007AFF; text-decoration: none; font-weight: bold; }

    .error-msg { color: #dc3545; font-size: 0.75rem; margin-top: -8px; margin-bottom: 8px; }
    
    .toggle-btn { 
        font-size: 0.8rem;
        padding: 6px;
    }

    .availability-grid { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 5px; }
    .availability-grid label {
        background: #f8f9fa; border: 1px solid #dee2e6; padding: 4px 8px;
        border-radius: 5px; font-size: 0.75rem; cursor: pointer;
        display: flex; align-items: center; gap: 5px;
    }

    @media (max-width: 900px) {
        body {
            padding: 15px;
            align-items: flex-start; 
        }

        .split-container {
            flex-direction: column; 
            max-width: 500px; 
            width: 100%;
        }

        .right-side { display: none; } 

        .left-side {
            padding: 25px;
            width: 100%;
        }

        .form-row {
            flex-direction: column; 
            gap: 0;
        }
    }
</style>
</head>
<body>

<div class="split-container">
  <div class="left-side">
    <h4>Create Account</h4>
    <?php if(isset($errors['general'])) echo "<p class='error-msg text-center'>{$errors['general']}</p>"; ?>
    
    <form action="" method="POST" enctype="multipart/form-data">
      <div class="form-row">
        <div>
          <input type="text" class="form-control" name="first_name" placeholder="First Name" value="<?= htmlspecialchars($first_name) ?>">
          <?php if(isset($errors['first_name'])) echo "<div class='error-msg'>{$errors['first_name']}</div>"; ?>
        </div>
        <div>
          <input type="text" class="form-control" name="middle_name" placeholder="Middle Name" value="<?= htmlspecialchars($middle_name) ?>">
        </div>
        <div>
          <input type="text" class="form-control" name="last_name" placeholder="Last Name" value="<?= htmlspecialchars($last_name) ?>">
          <?php if(isset($errors['last_name'])) echo "<div class='error-msg'>{$errors['last_name']}</div>"; ?>
        </div>
      </div>

      <div class="form-row">
        <div>
          <input type="email" class="form-control" name="email" placeholder="Email" value="<?= htmlspecialchars($email) ?>">
          <?php if(isset($errors['email'])) echo "<div class='error-msg'>{$errors['email']}</div>"; ?>
        </div>
        <div>
          <input type="password" class="form-control" name="password" placeholder="Password">
          <?php if(isset($errors['password'])) echo "<div class='error-msg'>{$errors['password']}</div>"; ?>
        </div>
      </div>

      <div class="form-row">
        <div>
          <input type="password" class="form-control" name="confirmPassword" placeholder="Confirm Password">
          <?php if(isset($errors['confirmPassword'])) echo "<div class='error-msg'>{$errors['confirmPassword']}</div>"; ?>
        </div>
      </div>

      <div class="form-row">
        <div>
          <label style="font-size:0.8rem; margin-left:2px; margin-bottom:2px; display:block; color:#666;">Profile Image:</label>
          <input type="file" class="form-control" name="profile_image" accept="image/*" style="padding:5px;">
          <?php if(isset($errors['profile_image'])) echo "<div class='error-msg'>{$errors['profile_image']}</div>"; ?>
        </div>
      </div>

      <textarea class="form-control" name="address" rows="2" placeholder="Address"><?= htmlspecialchars($address) ?></textarea>
      <?php if(isset($errors['address'])) echo "<div class='error-msg'>{$errors['address']}</div>"; ?>

      <div class="form-row mb-2" style="gap: 5px;">
        <button type="button" class="btn btn-outline-primary toggle-btn <?= $userType === 'user' || $userType==='' ? 'active' : '' ?>" data-type="user">User / Tourist</button>
        <button type="button" class="btn btn-outline-primary toggle-btn <?= $userType === 'guide' ? 'active' : '' ?>" data-type="guide">Guide</button>
        <input type="hidden" name="userType" id="userType" value="<?= htmlspecialchars($userType) ?>">
      </div>
      <?php if(isset($errors['userType'])) echo "<div class='error-msg text-center'>{$errors['userType']}</div>"; ?>

      <div id="guideFields" style="display: <?= $userType === 'guide' ? 'block' : 'none' ?>;">
        <div class="form-row">
          <div>
            <input type="text" class="form-control" name="expertise" placeholder="Expertise" value="<?= htmlspecialchars($expertise) ?>">
            <?php if(isset($errors['expertise'])) echo "<div class='error-msg'>{$errors['expertise']}</div>"; ?>
          </div>
          <div>
            <input type="text" class="form-control" name="languages" placeholder="Languages" value="<?= htmlspecialchars($languages) ?>">
            <?php if(isset($errors['languages'])) echo "<div class='error-msg'>{$errors['languages']}</div>"; ?>
          </div>
        </div>

        <div class="form-row">
          <div>
            <input type="number" class="form-control" name="rate" placeholder="Rate/day (PHP)" value="<?= htmlspecialchars($rate) ?>">
            <?php if(isset($errors['rate'])) echo "<div class='error-msg'>{$errors['rate']}</div>"; ?>
          </div>
        </div>
        
        <div class="mb-2">
            <label style="font-size:0.8rem; color:#444; display:block;"><strong>Availability:</strong></label>
            <div class="availability-grid">
                <?php 
                $selectedDays = isset($availability) ? explode(',', $availability) : [];
                $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                foreach ($days as $day): ?>
                    <label>
                        <input type="checkbox" name="availability[]" value="<?= $day ?>" <?= in_array($day, $selectedDays) ? 'checked' : '' ?>> <?= $day ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if(isset($errors['availability'])) echo "<div class='error-msg mt-2'>{$errors['availability']}</div>"; ?>
        </div>
      </div>

      <button type="submit" class="btn btn-submit">Register</button>
    </form>

    <div class="sign-in-line">
      Already have an account? <a href="login.php">Sign in</a>
    </div>
  </div>

  <div class="right-side">
    <h2>Buenvenido na Zamboanga</h2>
    <p>Bene ya explora diamun bunito lugar ei tambien connecta na maga local guides. We’re glad you're here!</p>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
  const toggleButtons = document.querySelectorAll('.toggle-btn');
  const guideFields = document.getElementById('guideFields');
  const userTypeInput = document.getElementById('userType');

  guideFields.style.display = userTypeInput.value === 'guide' ? 'block' : 'none';

  toggleButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      toggleButtons.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      userTypeInput.value = btn.dataset.type;
      guideFields.style.display = btn.dataset.type === 'guide' ? 'block' : 'none';
    });
  });
});
</script>

</body>
</html>