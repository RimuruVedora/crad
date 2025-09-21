<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "crad_sms";
$port = 3306; // ✅ Your custom MySQL port

try {
    $conn = new mysqli($host, $user, $pass, $db, $port);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Connection successful - no output needed for API calls
    
} catch (Exception $e) {
    // Don't echo error message for API calls - let the calling script handle it
    $conn = null;
}
?>
