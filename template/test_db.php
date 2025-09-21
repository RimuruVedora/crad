<?php
// Simple database connection test
require_once 'php/db.php';

echo "<h2>Database Connection Test</h2>";

// Test connection
if ($conn === null) {
    echo "<p style='color: red;'>Connection failed: Database connection is null</p>";
    echo "<p>Please check your database configuration in php/db.php</p>";
    exit;
} elseif ($conn->connect_error) {
    echo "<p style='color: red;'>Connection failed: " . $conn->connect_error . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>Connected successfully to database: " . $db . "</p>";
}

// Test if database exists
$result = $conn->query("SHOW DATABASES LIKE 'crad_sms'");
if ($result->num_rows > 0) {
    echo "<p style='color: green;'>Database 'crad_sms' exists</p>";
} else {
    echo "<p style='color: red;'>Database 'crad_sms' does not exist</p>";
    echo "<p>Please create the database using the SQL file: database/crad_database.sql</p>";
}

// Test tables
$tables = ['programs', 'subjects', 'prerequisites', 'grade_components', 'grade_weightings'];
echo "<h3>Table Check:</h3>";
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✓ Table '$table' exists</p>";
        
        // Count records
        $count_result = $conn->query("SELECT COUNT(*) as count FROM $table");
        $count = $count_result->fetch_assoc()['count'];
        echo "<p style='margin-left: 20px;'>Records: $count</p>";
    } else {
        echo "<p style='color: red;'>✗ Table '$table' missing</p>";
    }
}

// Test API endpoints
echo "<h3>API Test:</h3>";
echo "<p><a href='php/module_1_pre_requisite_backend.php' target='_blank'>Test Module 1 API</a></p>";
echo "<p><a href='php/module_2_grade_weightening_backend.php' target='_blank'>Test Module 2 API</a></p>";

$conn->close();
?>
