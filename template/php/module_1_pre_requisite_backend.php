<?php
/**
 * Module 1: Prerequisites Management Backend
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
        'prerequisites' => []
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
            
            // Get prerequisites
            $prerequisites_query = "SELECT 
                                      s.id as subject_id,
                                      s.subject_code,
                                      s.subject_name,
                                      GROUP_CONCAT(ps.subject_code ORDER BY ps.subject_code SEPARATOR ', ') as prerequisites,
                                      GROUP_CONCAT(pr.prerequisite_subject_id ORDER BY ps.subject_code SEPARATOR ',') as prerequisite_ids
                                    FROM subjects s
                                    LEFT JOIN prerequisites pr ON s.id = pr.subject_id
                                    LEFT JOIN subjects ps ON pr.prerequisite_subject_id = ps.id
                                    WHERE s.status = 'active'
                                    GROUP BY s.id, s.subject_code, s.subject_name
                                    ORDER BY s.subject_name";
            $result = $conn->query($prerequisites_query);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $fallback_data['prerequisites'][] = $row;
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
        case 'prerequisites':
            getPrerequisites($conn);
            break;
        case 'subject_prerequisites':
            getSubjectPrerequisites($conn);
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
        case 'add_prerequisite':
            addPrerequisite($conn, $input);
            break;
        case 'add_subject':
            addSubject($conn, $input);
            break;
        case 'save_all_prerequisites':
            saveAllPrerequisites($conn, $input);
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
        case 'update_prerequisite':
            updatePrerequisite($conn, $input);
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
        case 'remove_prerequisite':
            removePrerequisite($conn);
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
 * Get all prerequisites with subject details
 */
function getPrerequisites($conn) {
    $program_id = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;
    
    $query = "SELECT 
                s.id as subject_id,
                s.subject_code,
                s.subject_name,
                GROUP_CONCAT(ps.subject_code ORDER BY ps.subject_code SEPARATOR ', ') as prerequisites,
                GROUP_CONCAT(pr.prerequisite_subject_id ORDER BY ps.subject_code SEPARATOR ',') as prerequisite_ids
              FROM subjects s
              LEFT JOIN prerequisites pr ON s.id = pr.subject_id
              LEFT JOIN subjects ps ON pr.prerequisite_subject_id = ps.id
              WHERE s.status = 'active'";
    
    if ($program_id > 0) {
        $query .= " AND s.program_id = $program_id";
    }
    
    $query .= " GROUP BY s.id, s.subject_code, s.subject_name
                ORDER BY s.subject_name";
    
    $result = $conn->query($query);
    
    $prerequisites = [];
    while ($row = $result->fetch_assoc()) {
        $prerequisites[] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $prerequisites]);
}

/**
 * Get prerequisites for a specific subject
 */
function getSubjectPrerequisites($conn) {
    $subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
    
    if ($subject_id <= 0) {
        throw new Exception('Subject ID is required');
    }
    
    $query = "SELECT 
                pr.id,
                pr.subject_id,
                pr.prerequisite_subject_id,
                s.subject_code as subject_code,
                s.subject_name as subject_name,
                ps.subject_code as prerequisite_code,
                ps.subject_name as prerequisite_name
              FROM prerequisites pr
              JOIN subjects s ON pr.subject_id = s.id
              JOIN subjects ps ON pr.prerequisite_subject_id = ps.id
              WHERE pr.subject_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $subject_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $prerequisites = [];
    while ($row = $result->fetch_assoc()) {
        $prerequisites[] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $prerequisites]);
}

/**
 * Add a new prerequisite
 */
function addPrerequisite($conn, $input) {
    if (!isset($input['subject_id']) || !isset($input['prerequisite_subject_id'])) {
        throw new Exception('Subject ID and Prerequisite Subject ID are required');
    }
    
    $subject_id = (int)$input['subject_id'];
    $prerequisite_subject_id = (int)$input['prerequisite_subject_id'];
    
    // Check if prerequisite already exists
    $check_query = "SELECT id FROM prerequisites WHERE subject_id = ? AND prerequisite_subject_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $subject_id, $prerequisite_subject_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        throw new Exception('This prerequisite already exists');
    }
    
    // Insert new prerequisite
    $insert_query = "INSERT INTO prerequisites (subject_id, prerequisite_subject_id) VALUES (?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("ii", $subject_id, $prerequisite_subject_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Prerequisite added successfully']);
    } else {
        throw new Exception('Failed to add prerequisite');
    }
}

/**
 * Update a prerequisite
 */
function updatePrerequisite($conn, $input) {
    if (!isset($input['id']) || !isset($input['prerequisite_subject_id'])) {
        throw new Exception('Prerequisite ID and new prerequisite subject ID are required');
    }
    
    $id = (int)$input['id'];
    $prerequisite_subject_id = (int)$input['prerequisite_subject_id'];
    
    $update_query = "UPDATE prerequisites SET prerequisite_subject_id = ? WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ii", $prerequisite_subject_id, $id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Prerequisite updated successfully']);
    } else {
        throw new Exception('Failed to update prerequisite');
    }
}

/**
 * Remove a prerequisite
 */
function removePrerequisite($conn) {
    $prerequisite_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($prerequisite_id <= 0) {
        throw new Exception('Prerequisite ID is required');
    }
    
    $delete_query = "DELETE FROM prerequisites WHERE id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("i", $prerequisite_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Prerequisite removed successfully']);
    } else {
        throw new Exception('Failed to remove prerequisite');
    }
}

/**
 * Save all prerequisites for a subject
 */
function saveAllPrerequisites($conn, $input) {
    if (!isset($input['subject_id']) || !isset($input['prerequisites'])) {
        throw new Exception('Subject ID and prerequisites array are required');
    }
    
    $subject_id = (int)$input['subject_id'];
    $prerequisites = $input['prerequisites'];
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete existing prerequisites for this subject
        $delete_query = "DELETE FROM prerequisites WHERE subject_id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $subject_id);
        $stmt->execute();
        
        // Insert new prerequisites
        if (!empty($prerequisites)) {
            $insert_query = "INSERT INTO prerequisites (subject_id, prerequisite_subject_id) VALUES (?, ?)";
            $stmt = $conn->prepare($insert_query);
            
            foreach ($prerequisites as $prerequisite_id) {
                $prerequisite_id = (int)$prerequisite_id;
                $stmt->bind_param("ii", $subject_id, $prerequisite_id);
                $stmt->execute();
            }
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'All prerequisites saved successfully']);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception('Failed to save prerequisites: ' . $e->getMessage());
    }
}

/**
 * Get all data for initial page load
 */
function getAllData($conn) {
    $data = [
        'programs' => [],
        'subjects' => [],
        'prerequisites' => []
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
    
    // Get prerequisites
    $prerequisites_query = "SELECT 
                              s.id as subject_id,
                              s.subject_code,
                              s.subject_name,
                              GROUP_CONCAT(ps.subject_code ORDER BY ps.subject_code SEPARATOR ', ') as prerequisites,
                              GROUP_CONCAT(pr.prerequisite_subject_id ORDER BY ps.subject_code SEPARATOR ',') as prerequisite_ids
                            FROM subjects s
                            LEFT JOIN prerequisites pr ON s.id = pr.subject_id
                            LEFT JOIN subjects ps ON pr.prerequisite_subject_id = ps.id
                            WHERE s.status = 'active'
                            GROUP BY s.id, s.subject_code, s.subject_name
                            ORDER BY s.subject_name";
    $result = $conn->query($prerequisites_query);
    while ($row = $result->fetch_assoc()) {
        $data['prerequisites'][] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $data]);
}

$conn->close();
?>