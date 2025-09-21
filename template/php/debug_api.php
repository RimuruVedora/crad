<?php
// Debug API to see what's happening
header('Content-Type: application/json');

try {
    // Test basic PHP
    echo json_encode(['step' => 'PHP working', 'success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage(), 'success' => false]);
}
?>
