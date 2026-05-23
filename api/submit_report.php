<?php
// api/submit-report.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database configuration
require_once '../config/database.php';

// Initialize response
$response = [
    'success' => false,
    'message' => '',
    'report_id' => '',
    'errors' => []
];

try {
    // Check if it's a POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Get raw POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    // If JSON decode failed, try form data
    if ($input === null) {
        $input = $_POST;
    }

    // Validate required fields
    if (!isset($input['incidentType']) || empty(trim($input['incidentType']))) {
        throw new Exception('Incident type is required');
    }

    if (!isset($input['incidentDescription']) || empty(trim($input['incidentDescription']))) {
        throw new Exception('Incident description is required');
    }

    // Initialize database
    $database = new Database();
    $db = $database->getConnection();

    // Get user info from session
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    
    // Get form data with defaults
    $anonymity = isset($input['anonymity']) ? $input['anonymity'] : 'anonymous';
    $incidentType = $input['incidentType'];
    $incidentDate = isset($input['incidentDate']) ? $input['incidentDate'] : null;
    $incidentDescription = trim($input['incidentDescription']);
    $impactStatement = isset($input['impactStatement']) ? trim($input['impactStatement']) : null;
    $supportNeeded = isset($input['supportNeeded']) ? $input['supportNeeded'] : null;
    $location = isset($input['location']) ? trim($input['location']) : null;
    
    // For non-anonymous reports, get contact info
    $contactName = null;
    $contactEmail = null;
    
    if ($anonymity !== 'anonymous') {
        $contactName = isset($input['contactName']) ? trim($input['contactName']) : '';
        $contactEmail = isset($input['contactEmail']) ? trim($input['contactEmail']) : '';
        
        if (empty($contactName) && empty($contactEmail)) {
            throw new Exception('Contact information is required for non-anonymous reports');
        }
    } else {
        // For anonymous reports, use placeholders
        $contactName = 'Anonymous Reporter';
        $contactEmail = 'anonymous@example.com';
    }

    // Generate unique report ID
    $reportId = 'SAFE-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));

    // Insert into reports table
    $sql = "INSERT INTO reports (
        report_id, 
        user_id,
        anonymity_level,
        contact_name,
        contact_email,
        incident_type,
        incident_date,
        incident_description,
        impact_statement,
        support_needed,
        location,
        priority,
        risk_level,
        status,
        created_at,
        updated_at
    ) VALUES (
        :report_id,
        :user_id,
        :anonymity_level,
        :contact_name,
        :contact_email,
        :incident_type,
        :incident_date,
        :incident_description,
        :impact_statement,
        :support_needed,
        :location,
        'medium',
        'medium',
        'submitted',
        NOW(),
        NOW()
    )";

    $stmt = $db->prepare($sql);
    
    // Bind parameters
    $stmt->bindParam(':report_id', $reportId);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':anonymity_level', $anonymity);
    $stmt->bindParam(':contact_name', $contactName);
    $stmt->bindParam(':contact_email', $contactEmail);
    $stmt->bindParam(':incident_type', $incidentType);
    $stmt->bindParam(':incident_date', $incidentDate);
    $stmt->bindParam(':incident_description', $incidentDescription);
    $stmt->bindParam(':impact_statement', $impactStatement);
    $stmt->bindParam(':support_needed', $supportNeeded);
    $stmt->bindParam(':location', $location);

    if ($stmt->execute()) {
        // Get the inserted report ID
        $report_db_id = $db->lastInsertId();
        
        // Handle file uploads if any
        if (isset($_FILES['files']) && !empty($_FILES['files']['name'][0])) {
            $uploadDir = '../uploads/reports/';
            
            // Create directory if it doesn't exist
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileStmt = $db->prepare("INSERT INTO report_attachments (report_id, file_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?)");
            
            foreach ($_FILES['files']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['files']['error'][$key] === UPLOAD_ERR_OK) {
                    $original_name = $_FILES['files']['name'][$key];
                    $file_size = $_FILES['files']['size'][$key];
                    $file_type = $_FILES['files']['type'][$key];
                    
                    // Generate unique filename
                    $file_extension = pathinfo($original_name, PATHINFO_EXTENSION);
                    $unique_filename = $reportId . '_' . uniqid() . '.' . $file_extension;
                    $file_path = $uploadDir . $unique_filename;
                    
                    if (move_uploaded_file($tmp_name, $file_path)) {
                        $fileStmt->execute([
                            $report_db_id,
                            $original_name,
                            $unique_filename,
                            $file_type,
                            $file_size
                        ]);
                    }
                }
            }
        }
        
        $response['success'] = true;
        $response['message'] = 'Report submitted successfully';
        $response['report_id'] = $reportId;
        $response['report_db_id'] = $report_db_id;
        
        // Store in session for tracking
        if ($user_id) {
            $_SESSION['last_report_id'] = $reportId;
            $_SESSION['last_report_time'] = time();
        }
        
    } else {
        throw new Exception('Failed to save report to database: ' . implode(', ', $stmt->errorInfo()));
    }

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Report submission error: ' . $e->getMessage());
}

// Output JSON response
echo json_encode($response);
exit();