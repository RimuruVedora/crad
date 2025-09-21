<?php
/**
 * Setup Script for Subject-Specific Grade Components
 * This script will update your existing database to support subject-specific grade components
 */

require_once 'template/php/db.php';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Subject-Specific Grade Components</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 p-8">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Setup Subject-Specific Grade Components</h1>
        
        <div class="bg-white p-6 rounded-lg shadow-md mb-6">
            <h2 class="text-xl font-semibold mb-4">Database Migration Status</h2>
            
            <?php
            $steps = [];
            $allSuccess = true;
            
            try {
                // Step 1: Check if subject_id column exists
                $result = $conn->query("SHOW COLUMNS FROM grade_components LIKE 'subject_id'");
                if ($result->num_rows == 0) {
                    // Add subject_id column
                    $conn->query("ALTER TABLE grade_components ADD COLUMN subject_id INT NULL AFTER description");
                    $conn->query("ALTER TABLE grade_components ADD CONSTRAINT fk_grade_components_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE");
                    $steps[] = ['step' => 'Add subject_id column', 'status' => 'success', 'message' => 'Column added successfully'];
                } else {
                    $steps[] = ['step' => 'Add subject_id column', 'status' => 'info', 'message' => 'Column already exists'];
                }
                
                // Step 2: Check if unique constraint exists
                $result = $conn->query("SHOW INDEX FROM grade_components WHERE Key_name = 'unique_component_per_subject'");
                if ($result->num_rows == 0) {
                    try {
                        $conn->query("ALTER TABLE grade_components ADD CONSTRAINT unique_component_per_subject UNIQUE (component_name, subject_id)");
                        $steps[] = ['step' => 'Add unique constraint', 'status' => 'success', 'message' => 'Constraint added successfully'];
                    } catch (Exception $e) {
                        $steps[] = ['step' => 'Add unique constraint', 'status' => 'warning', 'message' => 'Constraint may already exist or there are duplicate entries'];
                    }
                } else {
                    $steps[] = ['step' => 'Add unique constraint', 'status' => 'info', 'message' => 'Constraint already exists'];
                }
                
                // Step 3: Check if index exists
                $result = $conn->query("SHOW INDEX FROM grade_components WHERE Key_name = 'idx_grade_components_subject'");
                if ($result->num_rows == 0) {
                    $conn->query("CREATE INDEX idx_grade_components_subject ON grade_components(subject_id)");
                    $steps[] = ['step' => 'Add performance index', 'status' => 'success', 'message' => 'Index created successfully'];
                } else {
                    $steps[] = ['step' => 'Add performance index', 'status' => 'info', 'message' => 'Index already exists'];
                }
                
                // Step 4: Update existing components to be templates
                $conn->query("UPDATE grade_components SET subject_id = NULL WHERE subject_id IS NULL OR subject_id = 0");
                $steps[] = ['step' => 'Update existing components', 'status' => 'success', 'message' => 'Existing components marked as templates'];
                
                // Step 5: Create subject-specific components for existing subjects
                $subjects = $conn->query("SELECT id, subject_code, subject_name FROM subjects WHERE status = 'active'");
                $subjectCount = 0;
                
                while ($subject = $subjects->fetch_assoc()) {
                    $subject_id = $subject['id'];
                    $subject_code = $subject['subject_code'];
                    
                    // Check if subject already has components
                    $existing = $conn->query("SELECT COUNT(*) as count FROM grade_components WHERE subject_id = $subject_id");
                    $existingRow = $existing->fetch_assoc();
                    
                    if ($existingRow['count'] == 0) {
                        // Copy default components for this subject
                        $copyQuery = "INSERT INTO grade_components (component_name, description, subject_id, is_default)
                                     SELECT component_name, CONCAT(description, ' for $subject_code'), $subject_id, FALSE
                                     FROM grade_components 
                                     WHERE subject_id IS NULL AND is_default = TRUE";
                        $conn->query($copyQuery);
                        $subjectCount++;
                    }
                }
                
                $steps[] = ['step' => 'Create subject-specific components', 'status' => 'success', 'message' => "Components created for $subjectCount subjects"];
                
                // Step 6: Verify the setup
                $templateCount = $conn->query("SELECT COUNT(*) as count FROM grade_components WHERE subject_id IS NULL")->fetch_assoc()['count'];
                $specificCount = $conn->query("SELECT COUNT(*) as count FROM grade_components WHERE subject_id IS NOT NULL")->fetch_assoc()['count'];
                
                $steps[] = ['step' => 'Verification', 'status' => 'success', 'message' => "Setup complete: $templateCount template components, $specificCount subject-specific components"];
                
            } catch (Exception $e) {
                $steps[] = ['step' => 'Database Migration', 'status' => 'error', 'message' => 'Error: ' . $e->getMessage()];
                $allSuccess = false;
            }
            
            // Display results
            foreach ($steps as $step) {
                $iconClass = '';
                $colorClass = '';
                
                switch ($step['status']) {
                    case 'success':
                        $iconClass = 'fas fa-check-circle';
                        $colorClass = 'text-green-600';
                        break;
                    case 'info':
                        $iconClass = 'fas fa-info-circle';
                        $colorClass = 'text-blue-600';
                        break;
                    case 'warning':
                        $iconClass = 'fas fa-exclamation-triangle';
                        $colorClass = 'text-yellow-600';
                        break;
                    case 'error':
                        $iconClass = 'fas fa-times-circle';
                        $colorClass = 'text-red-600';
                        $allSuccess = false;
                        break;
                }
                
                echo "<div class='flex items-center mb-2'>";
                echo "<i class='$iconClass $colorClass mr-3'></i>";
                echo "<div>";
                echo "<span class='font-medium'>{$step['step']}</span>";
                echo "<div class='text-sm text-gray-600'>{$step['message']}</div>";
                echo "</div>";
                echo "</div>";
            }
            ?>
        </div>
        
        <?php if ($allSuccess): ?>
        <div class="bg-green-50 border border-green-200 p-6 rounded-lg mb-6">
            <h3 class="text-lg font-semibold text-green-800 mb-2">
                <i class="fas fa-check-circle mr-2"></i>Setup Complete!
            </h3>
            <p class="text-green-700 mb-4">Your database has been successfully updated to support subject-specific grade components.</p>
            <div class="space-x-4">
                <a href="template/module_2_grade_weightening.php" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 inline-block">
                    <i class="fas fa-arrow-right mr-2"></i>Go to Grade Weighting Module
                </a>
                <a href="test_grade_components.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 inline-block">
                    <i class="fas fa-vial mr-2"></i>Test the New Features
                </a>
            </div>
        </div>
        <?php else: ?>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg mb-6">
            <h3 class="text-lg font-semibold text-red-800 mb-2">
                <i class="fas fa-exclamation-triangle mr-2"></i>Setup Issues Detected
            </h3>
            <p class="text-red-700 mb-4">There were some issues during the setup. Please check the error messages above and try running the setup again.</p>
            <button onclick="location.reload()" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
                <i class="fas fa-redo mr-2"></i>Retry Setup
            </button>
        </div>
        <?php endif; ?>
        
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold mb-4">What's New?</h3>
            <ul class="space-y-2 text-gray-700">
                <li><i class="fas fa-star text-yellow-500 mr-2"></i>Each subject now has its own grade components</li>
                <li><i class="fas fa-star text-yellow-500 mr-2"></i>No more shared components between subjects</li>
                <li><i class="fas fa-star text-yellow-500 mr-2"></i>Proper modal dialogs instead of browser alerts</li>
                <li><i class="fas fa-star text-yellow-500 mr-2"></i>Better validation and error handling</li>
                <li><i class="fas fa-star text-yellow-500 mr-2"></i>Improved user experience with modern UI</li>
            </ul>
        </div>
    </div>
</body>
</html>
