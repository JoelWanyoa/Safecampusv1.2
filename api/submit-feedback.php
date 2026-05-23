<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Ensure user is logged in
if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    $user = getCurrentUser($db);
    
    // Check if user is a student/user
    if ($user['role'] !== 'student' && $user['role'] !== 'user') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Only students can submit feedback.']);
        exit();
    }
    
    $report_id = isset($_POST['report_id']) ? (int)$_POST['report_id'] : 0;
    $counselor_id = isset($_POST['counselor_id']) ? (int)$_POST['counselor_id'] : 0;
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $feedback = isset($_POST['feedback']) ? trim($_POST['feedback']) : '';
    
    // Validation
    if ($report_id <= 0 || $counselor_id <= 0 || $rating < 1 || $rating > 5) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid input data.']);
        exit();
    }
    
    // Verify report belongs to user and is resolved/closed
    $stmt = $db->prepare("SELECT id, status, assigned_to FROM reports WHERE id = ? AND user_id = ?");
    $stmt->execute([$report_id, $user['id']]);
    $report = $stmt->fetch();
    
    if (!$report) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Report not found or unauthorized.']);
        exit();
    }
    
    if (!in_array($report['status'], ['resolved', 'closed'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Feedback can only be submitted for resolved or closed reports.']);
        exit();
    }
    
    if ($report['assigned_to'] != $counselor_id) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Counselor mismatch.']);
        exit();
    }
    
    try {
        // Insert rating
        $insert_sql = "INSERT INTO counselor_ratings (report_id, student_id, counselor_id, rating, feedback) VALUES (?, ?, ?, ?, ?)";
        $insert_stmt = $db->prepare($insert_sql);
        $insert_stmt->execute([$report_id, $user['id'], $counselor_id, $rating, $feedback]);
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully.']);
        exit();
    } catch (PDOException $e) {
        // Handle duplicate entry gracefully
        if ($e->getCode() == 23000) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'You have already submitted feedback for this report.']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit();
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}
