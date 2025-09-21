<?php
/**
 * Test script to check backend functionality
 */

header('Content-Type: application/json');

echo "<h2>Testing Backend Functionality</h2>";

// Test database connection
echo "<h3>1. Testing Database Connection</h3>";
try {
    require_once 'php/db.php';
    
    if ($conn === null || $conn->connect_error) {
        echo "<p style='color: red;'>❌ Database connection failed</p>";
    } else {
        echo "<p style='color: green;'>✅ Database connection successful</p>";
        
        // Test programs query
        echo "<h3>2. Testing Programs Query</h3>";
        $programs_query = "SELECT * FROM programs WHERE status = 'active' ORDER BY program_name";
        $result = $conn->query($programs_query);
        
        if ($result) {
            echo "<p style='color: green;'>✅ Programs query successful</p>";
            echo "<p>Found " . $result->num_rows . " programs:</p>";
            echo "<ul>";
            while ($row = $result->fetch_assoc()) {
                echo "<li>ID: {$row['id']}, Name: {$row['program_name']}</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color: red;'>❌ Programs query failed: " . $conn->error . "</p>";
        }
        
        // Test subjects query
        echo "<h3>3. Testing Subjects Query</h3>";
        $subjects_query = "SELECT s.*, p.program_name 
                          FROM subjects s 
                          LEFT JOIN programs p ON s.program_id = p.id 
                          WHERE s.status = 'active' 
                          ORDER BY s.subject_name";
        $result = $conn->query($subjects_query);
        
        if ($result) {
            echo "<p style='color: green;'>✅ Subjects query successful</p>";
            echo "<p>Found " . $result->num_rows . " subjects:</p>";
            echo "<ul>";
            while ($row = $result->fetch_assoc()) {
                echo "<li>ID: {$row['id']}, Code: {$row['subject_code']}, Name: {$row['subject_name']}, Program: {$row['program_name']}</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color: red;'>❌ Subjects query failed: " . $conn->error . "</p>";
        }
        
        // Test grade components query
        echo "<h3>4. Testing Grade Components Query</h3>";
        $components_query = "SELECT * FROM grade_components ORDER BY component_name";
        $result = $conn->query($components_query);
        
        if ($result) {
            echo "<p style='color: green;'>✅ Grade components query successful</p>";
            echo "<p>Found " . $result->num_rows . " grade components:</p>";
            echo "<ul>";
            while ($row = $result->fetch_assoc()) {
                echo "<li>ID: {$row['id']}, Name: {$row['component_name']}</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color: red;'>❌ Grade components query failed: " . $conn->error . "</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<h3>5. Testing Backend API Endpoint</h3>";
echo "<p>Try accessing: <a href='php/module_2_grade_weightening_backend.php' target='_blank'>php/module_2_grade_weightening_backend.php</a></p>";
echo "<p>Try accessing: <a href='php/module_1_pre_requisite_backend.php' target='_blank'>php/module_1_pre_requisite_backend.php</a></p>";

?>
