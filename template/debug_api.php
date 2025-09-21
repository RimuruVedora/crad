<?php
/**
 * Debug script to test API responses
 */

echo "<h2>API Debug Tool</h2>";

// Test the grade weighting backend
echo "<h3>Testing Grade Weighting Backend</h3>";
echo "<p>URL: php/module_2_grade_weightening_backend.php</p>";

// Capture the output
ob_start();
$response = file_get_contents('http://localhost/crad/template/php/module_2_grade_weightening_backend.php');
$output = ob_get_clean();

echo "<h4>Response:</h4>";
echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
echo htmlspecialchars($response);
echo "</pre>";

// Check if it's valid JSON
$json_data = json_decode($response, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "<p style='color: green;'>✅ Valid JSON response</p>";
    echo "<h4>Parsed Data:</h4>";
    echo "<pre style='background: #e8f5e8; padding: 10px; border: 1px solid #4CAF50;'>";
    print_r($json_data);
    echo "</pre>";
} else {
    echo "<p style='color: red;'>❌ Invalid JSON response</p>";
    echo "<p>JSON Error: " . json_last_error_msg() . "</p>";
    
    // Check if it starts with HTML
    if (strpos(trim($response), '<') === 0) {
        echo "<p style='color: orange;'>⚠️ Response appears to be HTML instead of JSON</p>";
    }
}

// Test prerequisites backend
echo "<hr>";
echo "<h3>Testing Prerequisites Backend</h3>";
echo "<p>URL: php/module_1_pre_requisite_backend.php</p>";

$response2 = file_get_contents('http://localhost/crad/template/php/module_1_pre_requisite_backend.php');

echo "<h4>Response:</h4>";
echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
echo htmlspecialchars($response2);
echo "</pre>";

$json_data2 = json_decode($response2, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "<p style='color: green;'>✅ Valid JSON response</p>";
} else {
    echo "<p style='color: red;'>❌ Invalid JSON response</p>";
    echo "<p>JSON Error: " . json_last_error_msg() . "</p>";
}

// Test database connection directly
echo "<hr>";
echo "<h3>Testing Database Connection</h3>";
try {
    require_once 'php/db.php';
    
    if ($conn === null || $conn->connect_error) {
        echo "<p style='color: red;'>❌ Database connection failed</p>";
        if ($conn && $conn->connect_error) {
            echo "<p>Error: " . $conn->connect_error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Database connection successful</p>";
        
        // Test a simple query
        $result = $conn->query("SELECT COUNT(*) as count FROM programs");
        if ($result) {
            $row = $result->fetch_assoc();
            echo "<p>Programs table has " . $row['count'] . " records</p>";
        } else {
            echo "<p style='color: red;'>❌ Query failed: " . $conn->error . "</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
}
?>
