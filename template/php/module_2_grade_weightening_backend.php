<?php
/**
 * Module 2: Grade Weighting Management Backend
 * CRAD Student Management System
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Suppress PHP errors from being displayed
error_reporting(0);
ini_set('display_errors', 0);

try {
    require_once 'db.php';
    
    // Test database connection
    if ($conn === null || $conn->connect_error) {
        throw new Exception("Database connection failed");
    }
} catch (Exception $e) {
    // Return fallback data if database fails - try to get data from database if connection is available
    $fallback_data = [
        'programs' => [],
        'subjects' => [],
        'grade_components' => [],
        'published_weightings' => []
    ];
    
    // If we have a connection but queries failed, try to get data anyway
    if ($conn !== null && !$conn->connect_error) {
        try {
            // Get programs
            $programs_query = "SELECT * FROM programs WHERE status = 'active' ORDER BY program_name";
            $result = $conn->query($programs_query);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $fallback_data['programs'][] = $row;
                }
            }
            
            // Get subjects
            $subjects_query = "SELECT s.*, p.program_name 
                               FROM subjects s 
                               LEFT JOIN programs p ON s.program_id = p.id 
                               WHERE s.status = 'active' 
                               ORDER BY s.subject_name";
            $result = $conn->query($subjects_query);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $fallback_data['subjects'][] = $row;
                }
            }
            
            // Get grade components (default templates only for fallback)
            $components_query = "SELECT * FROM grade_components WHERE subject_id IS NULL ORDER BY component_name";
            $result = $conn->query($components_query);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $fallback_data['grade_components'][] = $row;
                }
            }
            
            // Get published weightings
            $weightings_query = "SELECT 
                                   gw.id,
                                   gw.program_id,
                                   gw.subject_id,
                                   gw.component_id,
                                   gw.weight_percentage,
                                   p.program_name,
                                   s.subject_name,
                                   s.subject_code,
                                   gc.component_name
                                 FROM grade_weightings gw
                                 JOIN programs p ON gw.program_id = p.id
                                 JOIN subjects s ON gw.subject_id = s.id
                                 JOIN grade_components gc ON gw.component_id = gc.id
                                 WHERE gw.status = 'published'
                                 ORDER BY p.program_name, s.subject_name, gc.component_name";
            $result = $conn->query($weightings_query);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $fallback_data['published_weightings'][] = $row;
                }
            }
        } catch (Exception $db_error) {
            // If database queries fail, we'll return empty arrays
            error_log("Database query error in fallback: " . $db_error->getMessage());
        }
    }
    
    echo json_encode([
        'success' => true,
        'data' => $fallback_data,
        'message' => 'Using fallback data due to: ' . $e->getMessage()
    ]);
    exit;
}

// Get the request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    switch ($method) {
        case 'GET':
            handleGetRequest($conn, $action);
            break;
        case 'POST':
            handlePostRequest($conn, $action);
            break;
        case 'PUT':
            handlePutRequest($conn, $action);
            break;
        case 'DELETE':
            handleDeleteRequest($conn, $action);
            break;
        default:
            throw new Exception('Method not allowed');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * Handle GET requests
 */
function handleGetRequest($conn, $action) {
    switch ($action) {
        case 'programs':
            getPrograms($conn);
            break;
        case 'subjects':
            getSubjects($conn);
            break;
        case 'grade_components':
            getGradeComponents($conn);
            break;
        case 'grade_weightings':
            getGradeWeightings($conn);
            break;
        case 'weighting_draft':
            getWeightingDraft($conn);
            break;
        case 'published_weightings':
            getPublishedWeightings($conn);
            break;
        default:
            getAllData($conn);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($conn, $action) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'create_draft':
            createWeightingDraft($conn, $input);
            break;
        case 'save_weighting':
            saveGradeWeighting($conn, $input);
            break;
        case 'publish_weighting':
            publishGradeWeighting($conn, $input);
            break;
        case 'add_component':
            addGradeComponent($conn, $input);
            break;
        default:
            throw new Exception('Invalid action');
    }
}

/**
 * Handle PUT requests
 */
function handlePutRequest($conn, $action) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'update_weighting':
            updateGradeWeighting($conn, $input);
            break;
        case 'update_component':
            updateGradeComponent($conn, $input);
            break;
        default:
            throw new Exception('Invalid action');
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($conn, $action) {
    switch ($action) {
        case 'delete_weighting':
            deleteGradeWeighting($conn);
            break;
        case 'delete_weighting_set':
            deleteWeightingSet($conn);
            break;
        case 'delete_component':
            deleteGradeComponent($conn);
            break;
        default:
            throw new Exception('Invalid action');
    }
}

/**
 * Get all programs
 */
function getPrograms($conn) {
    $query = "SELECT * FROM programs WHERE status = 'active' ORDER BY program_name";
    $result = $conn->query($query);
    
    $programs = [];
    while ($row = $result->fetch_assoc()) {
        $programs[] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $programs]);
}

/**
 * Get subjects by program
 */
function getSubjects($conn) {
    $program_id = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;
    
    $query = "SELECT s.*, p.program_name 
              FROM subjects s 
              LEFT JOIN programs p ON s.program_id = p.id 
              WHERE s.status = 'active'";
    
    if ($program_id > 0) {
        $query .= " AND s.program_id = $program_id";
    }
    
    $query .= " ORDER BY s.subject_name";
    
    $result = $conn->query($query);
    
    $subjects = [];
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $subjects]);
}

/**
 * Get grade components (subject-specific or default templates)
 */
function getGradeComponents($conn) {
    $subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
    
    if ($subject_id > 0) {
        // Get subject-specific components first, then default templates as fallback
        $query = "SELECT * FROM grade_components 
                  WHERE (subject_id = ? OR subject_id IS NULL) 
                  ORDER BY subject_id DESC, component_name";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $subject_id);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        // Get only default templates when no subject specified
        $query = "SELECT * FROM grade_components WHERE subject_id IS NULL ORDER BY component_name";
        $result = $conn->query($query);
    }
    
    $components = [];
    while ($row = $result->fetch_assoc()) {
        $components[] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $components]);
}

/**
 * Get grade weightings for a specific program and subject
 */
function getGradeWeightings($conn) {
    $program_id = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;
    $subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    
    $query = "SELECT 
                gw.id,
                gw.program_id,
                gw.subject_id,
                gw.component_id,
                gw.weight_percentage,
                gw.status,
                gw.created_by,
                gw.created_at,
                gw.updated_at,
                p.program_name,
                s.subject_name,
                s.subject_code,
                gc.component_name,
                gc.description as component_description
              FROM grade_weightings gw
              JOIN programs p ON gw.program_id = p.id
              JOIN subjects s ON gw.subject_id = s.id
              JOIN grade_components gc ON gw.component_id = gc.id
              WHERE 1=1";
    
    if ($program_id > 0) {
        $query .= " AND gw.program_id = $program_id";
    }
    
    if ($subject_id > 0) {
        $query .= " AND gw.subject_id = $subject_id";
    }
    
    if (!empty($status)) {
        $query .= " AND gw.status = '$status'";
    }
    
    $query .= " ORDER BY gw.program_id, gw.subject_id, gc.component_name";
    
    $result = $conn->query($query);
    
    $weightings = [];
    while ($row = $result->fetch_assoc()) {
        $weightings[] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $weightings]);
}

/**
 * Get weighting draft for a specific program and subject
 */
function getWeightingDraft($conn) {
    $program_id = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;
    $subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
    
    if ($program_id <= 0 || $subject_id <= 0) {
        throw new Exception('Program ID and Subject ID are required');
    }
    
    $query = "SELECT 
                gw.id,
                gw.component_id,
                gw.weight_percentage,
                gc.component_name,
                gc.description as component_description
              FROM grade_weightings gw
              JOIN grade_components gc ON gw.component_id = gc.id
              WHERE gw.program_id = ? AND gw.subject_id = ? AND gw.status = 'draft'
              ORDER BY gc.component_name";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $program_id, $subject_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $draft = [];
    $total_percentage = 0;
    
    while ($row = $result->fetch_assoc()) {
        $draft[] = $row;
        $total_percentage += $row['weight_percentage'];
    }
    
    echo json_encode([
        'success' => true, 
        'data' => $draft,
        'total_percentage' => $total_percentage
    ]);
}

/**
 * Create a new weighting draft
 */
function createWeightingDraft($conn, $input) {
    if (!isset($input['program_id']) || !isset($input['subject_id'])) {
        throw new Exception('Program ID and Subject ID are required');
    }
    
    $program_id = (int)$input['program_id'];
    $subject_id = (int)$input['subject_id'];
    $created_by = isset($input['created_by']) ? $input['created_by'] : 'system';
    
    // Check if draft already exists
    $check_query = "SELECT COUNT(*) as count FROM grade_weightings 
                    WHERE program_id = ? AND subject_id = ? AND status = 'draft'";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $program_id, $subject_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['count'] > 0) {
        // Draft already exists, return existing draft
        getWeightingDraft($conn);
        return;
    }
    
    // First, ensure subject has its own grade components by copying from templates if needed
    $conn->begin_transaction();
    
    try {
        // Check if subject already has components
        $existing_query = "SELECT COUNT(*) as count FROM grade_components WHERE subject_id = ?";
        $stmt = $conn->prepare($existing_query);
        $stmt->bind_param("i", $subject_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] == 0) {
            // Copy default template components for this subject
            $copy_query = "INSERT INTO grade_components (component_name, description, subject_id, is_default)
                          SELECT component_name, CONCAT(description, ' for subject ID ', ?), ?, FALSE
                          FROM grade_components 
                          WHERE subject_id IS NULL AND is_default = TRUE";
            $stmt = $conn->prepare($copy_query);
            $stmt->bind_param("ii", $subject_id, $subject_id);
            $stmt->execute();
        }
        
        // Get subject-specific components for creating draft
        $comp_query = "SELECT id, component_name FROM grade_components WHERE subject_id = ? ORDER BY component_name";
        $stmt = $conn->prepare($comp_query);
        $stmt->bind_param("i", $subject_id);
        $stmt->execute();
        $comp_result = $stmt->get_result();
        
        $default_percentages = [
            'Attendance/Participation' => 10.00,
            'Quiz/Assignment' => 20.00,
            'Project' => 30.00,
            'Final Exam' => 40.00
        ];
        
        while ($comp_row = $comp_result->fetch_assoc()) {
            $component_id = $comp_row['id'];
            $component_name = $comp_row['component_name'];
            $percentage = isset($default_percentages[$component_name]) ? $default_percentages[$component_name] : 0.00;
            
            // Insert draft weighting
            $insert_query = "INSERT INTO grade_weightings 
                            (program_id, subject_id, component_id, weight_percentage, status, created_by) 
                            VALUES (?, ?, ?, ?, 'draft', ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("iiids", $program_id, $subject_id, $component_id, $percentage, $created_by);
            $stmt->execute();
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Draft created successfully']);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception('Failed to create draft: ' . $e->getMessage());
    }
}

/**
 * Save grade weighting (update draft)
 */
function saveGradeWeighting($conn, $input) {
    if (!isset($input['program_id']) || !isset($input['subject_id']) || !isset($input['weightings'])) {
        throw new Exception('Program ID, Subject ID, and weightings array are required');
    }
    
    $program_id = (int)$input['program_id'];
    $subject_id = (int)$input['subject_id'];
    $weightings = $input['weightings'];
    $created_by = isset($input['created_by']) ? $input['created_by'] : 'system';
    
    // Validate total percentage
    $total_percentage = 0;
    foreach ($weightings as $weighting) {
        $total_percentage += (float)$weighting['percentage'];
    }
    
    if (abs($total_percentage - 100.0) > 0.01) {
        throw new Exception('Total percentage must equal 100%');
    }
    
    $conn->begin_transaction();
    
    try {
        // Delete existing draft weightings
        $delete_query = "DELETE FROM grade_weightings 
                        WHERE program_id = ? AND subject_id = ? AND status = 'draft'";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("ii", $program_id, $subject_id);
        $stmt->execute();
        
        // Insert new weightings
        $insert_query = "INSERT INTO grade_weightings 
                        (program_id, subject_id, component_id, weight_percentage, status, created_by) 
                        VALUES (?, ?, ?, ?, 'draft', ?)";
        $stmt = $conn->prepare($insert_query);
        
        foreach ($weightings as $weighting) {
            $component_id = (int)$weighting['component_id'];
            $percentage = (float)$weighting['percentage'];
            
            $stmt->bind_param("iiids", $program_id, $subject_id, $component_id, $percentage, $created_by);
            $stmt->execute();
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Weightings saved successfully']);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception('Failed to save weightings: ' . $e->getMessage());
    }
}

/**
 * Publish grade weighting (change status from draft to published)
 */
function publishGradeWeighting($conn, $input) {
    if (!isset($input['program_id']) || !isset($input['subject_id'])) {
        throw new Exception('Program ID and Subject ID are required');
    }
    
    $program_id = (int)$input['program_id'];
    $subject_id = (int)$input['subject_id'];
    
    $conn->begin_transaction();
    
    try {
        // Archive existing published weightings
        $archive_query = "UPDATE grade_weightings 
                         SET status = 'archived' 
                         WHERE program_id = ? AND subject_id = ? AND status = 'published'";
        $stmt = $conn->prepare($archive_query);
        $stmt->bind_param("ii", $program_id, $subject_id);
        $stmt->execute();
        
        // Publish draft weightings
        $publish_query = "UPDATE grade_weightings 
                         SET status = 'published' 
                         WHERE program_id = ? AND subject_id = ? AND status = 'draft'";
        $stmt = $conn->prepare($publish_query);
        $stmt->bind_param("ii", $program_id, $subject_id);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            throw new Exception('No draft weightings found to publish');
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Weightings published successfully']);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception('Failed to publish weightings: ' . $e->getMessage());
    }
}

/**
 * Add a new grade component (subject-specific)
 */
function addGradeComponent($conn, $input) {
    if (!isset($input['component_name']) || !isset($input['subject_id'])) {
        throw new Exception('Component name and subject ID are required');
    }
    
    $component_name = trim($input['component_name']);
    $description = isset($input['description']) ? trim($input['description']) : '';
    $subject_id = (int)$input['subject_id'];
    
    if (empty($component_name)) {
        throw new Exception('Component name cannot be empty');
    }
    
    if ($subject_id <= 0) {
        throw new Exception('Valid subject ID is required');
    }
    
    // Check if component already exists for this subject
    $check_query = "SELECT id FROM grade_components WHERE component_name = ? AND subject_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("si", $component_name, $subject_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        throw new Exception('Component with this name already exists for this subject');
    }
    
    // Insert new subject-specific component
    $insert_query = "INSERT INTO grade_components (component_name, description, subject_id) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("ssi", $component_name, $description, $subject_id);
    
    if ($stmt->execute()) {
        $component_id = $conn->insert_id;
        echo json_encode([
            'success' => true, 
            'message' => 'Component added successfully',
            'component_id' => $component_id
        ]);
    } else {
        throw new Exception('Failed to add component');
    }
}

/**
 * Update grade weighting
 */
function updateGradeWeighting($conn, $input) {
    if (!isset($input['id']) || !isset($input['weight_percentage'])) {
        throw new Exception('Weighting ID and percentage are required');
    }
    
    $id = (int)$input['id'];
    $weight_percentage = (float)$input['weight_percentage'];
    
    if ($weight_percentage < 0 || $weight_percentage > 100) {
        throw new Exception('Weight percentage must be between 0 and 100');
    }
    
    $update_query = "UPDATE grade_weightings SET weight_percentage = ? WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("di", $weight_percentage, $id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Weighting updated successfully']);
    } else {
        throw new Exception('Failed to update weighting');
    }
}

/**
 * Delete grade weighting
 */
function deleteGradeWeighting($conn) {
    $weighting_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($weighting_id <= 0) {
        throw new Exception('Weighting ID is required');
    }
    
    $delete_query = "DELETE FROM grade_weightings WHERE id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("i", $weighting_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Weighting deleted successfully']);
    } else {
        throw new Exception('Failed to delete weighting');
    }
}

/**
 * Delete entire weighting set for a program and subject
 */
function deleteWeightingSet($conn) {
    $program_id = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;
    $subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
    
    if ($program_id <= 0 || $subject_id <= 0) {
        throw new Exception('Program ID and Subject ID are required');
    }
    
    $conn->begin_transaction();
    
    try {
        // Archive the published weightings instead of deleting
        $archive_query = "UPDATE grade_weightings 
                         SET status = 'archived' 
                         WHERE program_id = ? AND subject_id = ? AND status = 'published'";
        $stmt = $conn->prepare($archive_query);
        $stmt->bind_param("ii", $program_id, $subject_id);
        $stmt->execute();
        
        if ($stmt->affected_rows === 0) {
            throw new Exception('No published weightings found to delete');
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Grade weighting configuration archived successfully']);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception('Failed to delete weighting set: ' . $e->getMessage());
    }
}

/**
 * Get published weightings grouped by program and subject
 */
function getPublishedWeightings($conn) {
    $query = "SELECT 
                gw.id,
                gw.program_id,
                gw.subject_id,
                gw.component_id,
                gw.weight_percentage,
                gw.created_at,
                gw.updated_at,
                p.program_name,
                p.program_code,
                s.subject_name,
                s.subject_code,
                gc.component_name,
                gc.description as component_description
              FROM grade_weightings gw
              JOIN programs p ON gw.program_id = p.id
              JOIN subjects s ON gw.subject_id = s.id
              JOIN grade_components gc ON gw.component_id = gc.id
              WHERE gw.status = 'published'
              ORDER BY p.program_name, s.subject_name, gc.component_name";
    
    $result = $conn->query($query);
    
    $weightings = [];
    $grouped = [];
    
    while ($row = $result->fetch_assoc()) {
        $key = $row['program_id'] . '_' . $row['subject_id'];
        
        if (!isset($grouped[$key])) {
            $grouped[$key] = [
                'program_id' => $row['program_id'],
                'subject_id' => $row['subject_id'],
                'program_name' => $row['program_name'],
                'program_code' => $row['program_code'],
                'subject_name' => $row['subject_name'],
                'subject_code' => $row['subject_code'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
                'components' => []
            ];
        }
        
        $grouped[$key]['components'][] = [
            'id' => $row['id'],
            'component_id' => $row['component_id'],
            'component_name' => $row['component_name'],
            'component_description' => $row['component_description'],
            'weight_percentage' => $row['weight_percentage']
        ];
        
        // Update the latest updated_at time
        if ($row['updated_at'] > $grouped[$key]['updated_at']) {
            $grouped[$key]['updated_at'] = $row['updated_at'];
        }
    }
    
    // Convert to indexed array
    foreach ($grouped as $weighting) {
        $weightings[] = $weighting;
    }
    
    echo json_encode(['success' => true, 'data' => $weightings]);
}

/**
 * Get all data for initial page load
 */
function getAllData($conn) {
    $data = [
        'programs' => [],
        'subjects' => [],
        'grade_components' => [],
        'published_weightings' => []
    ];
    
    // Get programs
    $programs_query = "SELECT * FROM programs WHERE status = 'active' ORDER BY program_name";
    $result = $conn->query($programs_query);
    while ($row = $result->fetch_assoc()) {
        $data['programs'][] = $row;
    }
    
    // Get subjects
    $subjects_query = "SELECT s.*, p.program_name 
                       FROM subjects s 
                       LEFT JOIN programs p ON s.program_id = p.id 
                       WHERE s.status = 'active' 
                       ORDER BY s.subject_name";
    $result = $conn->query($subjects_query);
    while ($row = $result->fetch_assoc()) {
        $data['subjects'][] = $row;
    }
    
    // Get grade components (default templates only for initial load)
    $components_query = "SELECT * FROM grade_components WHERE subject_id IS NULL ORDER BY component_name";
    $result = $conn->query($components_query);
    while ($row = $result->fetch_assoc()) {
        $data['grade_components'][] = $row;
    }
    
    // Get published weightings
    $weightings_query = "SELECT 
                           gw.id,
                           gw.program_id,
                           gw.subject_id,
                           gw.component_id,
                           gw.weight_percentage,
                           p.program_name,
                           s.subject_name,
                           s.subject_code,
                           gc.component_name
                         FROM grade_weightings gw
                         JOIN programs p ON gw.program_id = p.id
                         JOIN subjects s ON gw.subject_id = s.id
                         JOIN grade_components gc ON gw.component_id = gc.id
                         WHERE gw.status = 'published'
                         ORDER BY p.program_name, s.subject_name, gc.component_name";
    $result = $conn->query($weightings_query);
    while ($row = $result->fetch_assoc()) {
        $data['published_weightings'][] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $data]);
}

$conn->close();
?>