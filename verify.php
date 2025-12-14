<?php
require_once "../classes/database.php";

if (!isset($_GET['token'])) {
    die("Invalid verification link.");
}

$token = $_GET['token'];
$db = new Database();
$conn = $db->connect();

try {
    // Find the verification token
    $stmt = $conn->prepare("SELECT user_id, expires_at, is_verified FROM email_verifications WHERE token = :token");
    $stmt->bindParam(":token", $token);
    $stmt->execute();
    $verification = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$verification) {
        die("Invalid or expired verification link.");
    }

    if ($verification['is_verified']) {
        die("Your email is already verified. You can log in.");
    }

    // Check if token expired
    if (strtotime($verification['expires_at']) < time()) {
        die("Verification link has expired.");
    }

    // Mark email as verified
    $conn->beginTransaction();

    $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = :user_id");
    $stmt->bindParam(":user_id", $verification['user_id']);
    $stmt->execute();

    // Also mark the token as used
    $stmt = $conn->prepare("UPDATE email_verifications SET is_verified = 1 WHERE token = :token");
    $stmt->bindParam(":token", $token);
    $stmt->execute();

    $conn->commit();

    echo "<h2 style='color:green;'>Your email has been successfully verified!</h2>";
    echo "<p><a href='login.php'>Click here to log in</a></p>";

} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    die("Verification failed. Error: " . $e->getMessage());
}
?>
