<?php
session_start();
require 'db.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require '../PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST["name"];
    $email = $_POST["email"];
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);
    $code = rand(100000, 999999);

    // Check if email exists
    $check_stmt = $conn->prepare("SELECT Login_ID FROM accounts WHERE email = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        echo "Email already registered.";
        exit();
    }
    $check_stmt->close();

    // Insert user
    $stmt = $conn->prepare("INSERT INTO accounts (name, email, password, auth_code, is_verified) VALUES (?, ?, ?, ?, 0)");
    $stmt->bind_param("ssss", $name, $email, $password, $code);
    
    if ($stmt->execute()) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'maginghotdogpano@gmail.com'; // Replace with your Gmail
            $mail->Password = 'eefb cbip bkhp fskj'; // Replace with your app password
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('your-email@gmail.com', 'Your Name');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Verification Code';
            $mail->Body    = "Your verification code is: <b>$code</b>";
            $mail->AltBody = "Your verification code is: $code";

            $mail->send();

            $_SESSION["email_to_verify"] = $email;
            $_SESSION["verification_code"] = $code;

            echo "verification-sent";
        } catch (Exception $e) {
            echo "Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        echo "Error inserting user: " . $stmt->error;
    }

    $stmt->close();
}
?>
