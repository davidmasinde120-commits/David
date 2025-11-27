<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $database = new Database();
    $db = $database->getConnection();

    // Check if user is logged in
    if (!isset($_SESSION['user'])) {
        sendResponse(false, 'Please login to submit reports');
    }

    switch ($action) {
        case 'report_issue':
            handleIssueReport($db);
            break;
        case 'request_collection':
            handleCollectionRequest($db);
            break;
        default:
            sendResponse(false, 'Invalid action');
    }
} else {
    sendResponse(false, 'Invalid request method');
}

function handleIssueReport($db) {
    $user_id = $_POST['user_id'] ?? '';
    $location = $_POST['location'] ?? '';
    $issue_type = $_POST['issue_type'] ?? '';
    $urgency = $_POST['urgency'] ?? '';
    $description = $_POST['description'] ?? '';

    if (empty($location) || empty($issue_type) || empty($urgency) || empty($description)) {
        sendResponse(false, 'All fields are required');
    }

    // Generate reference ID
    $reference_id = 'SWN-' . strtoupper(uniqid());

    $query = "INSERT INTO reports (user_id, type, location, issue_type, urgency, description, reference_id, status, created_at) 
              VALUES (?, 'issue', ?, ?, ?, ?, ?, 'pending', NOW())";
    $stmt = $db->prepare($query);
    
    try {
        $stmt->execute([$user_id, $location, $issue_type, $urgency, $description, $reference_id]);
        sendResponse(true, 'Issue reported successfully', ['reference_id' => $reference_id]);
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to submit report: ' . $e->getMessage());
    }
}

function handleCollectionRequest($db) {
    $user_id = $_POST['user_id'] ?? '';
    $request_type = $_POST['request_type'] ?? '';
    $preferred_date = $_POST['preferred_date'] ?? '';
    $estimated_quantity = $_POST['estimated_quantity'] ?? '';
    $contact_number = $_POST['contact_number'] ?? '';

    if (empty($request_type) || empty($preferred_date) || empty($estimated_quantity) || empty($contact_number)) {
        sendResponse(false, 'All fields are required');
    }

    // Generate reference ID
    $reference_id = 'SWN-' . strtoupper(uniqid());

    $query = "INSERT INTO reports (user_id, type, request_type, preferred_date, estimated_quantity, contact_number, reference_id, status, created_at) 
              VALUES (?, 'collection', ?, ?, ?, ?, ?, 'pending', NOW())";
    $stmt = $db->prepare($query);
    
    try {
        $stmt->execute([$user_id, $request_type, $preferred_date, $estimated_quantity, $contact_number, $reference_id]);
        sendResponse(true, 'Collection request submitted successfully', ['reference_id' => $reference_id]);
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to submit collection request: ' . $e->getMessage());
    }
}
?>