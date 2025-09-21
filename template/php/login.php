<?php
session_start();
require 'db.php';  // Make sure to include the correct connection file

// Ensure the POST data exists
if (isset($_POST['email']) && isset($_POST['password'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Prepare the SQL statement
    $stmt = $conn->prepare("SELECT Login_ID, password, is_verified FROM accounts WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($Login_ID, $hashed, $verified);
    $stmt->fetch();
    $stmt->close();

    // Check if the account is verified
    if (!$verified) {
        die("Account not verified.");
    }

    // Verify the password
    if (password_verify($password, $hashed)) {
        // Set session variable for the user
        $_SESSION['Login_ID'] = $Login_ID;  // Store Login_ID for backend use
        $_SESSION['user'] = $email;  // Store email for user identification
        
        echo "Login successful.";

        // Redirect to the dashboard
        header("Location: /merchandising/Template/dashboard.php");
        exit();  // Make sure to call exit() after header() to stop further execution
    } else {
        echo "Invalid credentials.";
    }
} else {
    echo "Please enter both email and password.";
}
?>
