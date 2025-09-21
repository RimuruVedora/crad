<?php
session_start();
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_SESSION["email_to_verify"])) {
        echo "<script>alert('Session expired. Please register again.'); window.location.href = '../';</script>";
        exit();
    }

    $entered_code = trim($_POST['auth_code']);
    $email = $_SESSION["email_to_verify"];

    // Fetch the correct code from the database to validate
    $stmt = $conn->prepare("SELECT auth_code FROM accounts WHERE email = ? AND is_verified = 0");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($stored_code);
    $stmt->fetch();
    $stmt->close();

    if ($entered_code === $stored_code) {
        // Update user as verified
        $update_stmt = $conn->prepare("UPDATE accounts SET is_verified = 1 WHERE email = ?");
        $update_stmt->bind_param("s", $email);
        if ($update_stmt->execute()) {
            unset($_SESSION["verification_code"]);
            unset($_SESSION["email_to_verify"]);

            echo "<script>
                     alert('Your email has been verified successfully!');
                    window.location.href = '../login.html?showLogin=true';
                     </script>";
        } else {
            echo "<script>alert('Failed to update verification status.');</script>";
        }
        $update_stmt->close();
    } else {
        echo "<script>alert('Invalid verification code. Please try again.'); window.location.href = '../';</script>";
    }
}
?>
