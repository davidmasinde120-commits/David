<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/WasteReport.php';
include_once '../models/CollectionRequest.php';

$database = new Database();
$db = $database->getConnection();
$wasteReport = new WasteReport($db);
$collectionRequest = new CollectionRequest($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    
    if (isset($data->type)) {
        switch($data->type) {
            case 'issue':
                createIssueReport($data);
                break;
            case 'collection':
                createCollectionRequest($data);
                break;
            default:
                echo json_encode(array("success" => false, "message" => "Invalid report type"));
        }
    }
} elseif ($method == 'GET') {
    if (isset($_GET['action']) && $_GET['action'] == 'user_reports') {
        getUserReports($_GET['user_id']);
    }
}

function createIssueReport($data) {
    global $wasteReport;
    
    // Generate reference ID
    $reference_id = 'SWN-' . strtoupper(uniqid());
    
    $wasteReport->user_id = $data->user_id;
    $wasteReport->type = 'issue';
    $wasteReport->location = $data->location;
    $wasteReport->issue_type = $data->issue_type;
    $wasteReport->urgency = $data->urgency;
    $wasteReport->description = $data->description;
    $wasteReport->reference_id = $reference_id;
    
    if ($wasteReport->create()) {
        echo json_encode(array(
            "success" => true, 
            "message" => "Issue reported successfully",
            "reference_id" => $reference_id
        ));
    } else {
        echo json_encode(array("success" => false, "message" => "Unable to submit report"));
    }
}

function createCollectionRequest($data) {
    global $collectionRequest;
    
    // Generate reference ID
    $reference_id = 'COL-' . strtoupper(uniqid());
    
    $collectionRequest->user_id = $data->user_id;
    $collectionRequest->request_type = $data->request_type;
    $collectionRequest->preferred_date = $data->preferred_date;
    $collectionRequest->estimated_quantity = $data->estimated_quantity;
    $collectionRequest->contact_number = $data->contact_number;
    $collectionRequest->hazardous_type = isset($data->hazardous_type) ? $data->hazardous_type : null;
    $collectionRequest->reference_id = $reference_id;
    
    if ($collectionRequest->create()) {
        echo json_encode(array(
            "success" => true, 
            "message" => "Collection request submitted successfully",
            "reference_id" => $reference_id
        ));
    } else {
        echo json_encode(array("success" => false, "message" => "Unable to submit collection request"));
    }
}

function getUserReports($user_id) {
    global $wasteReport;
    
    $stmt = $wasteReport->getUserReports($user_id);
    $reports = array();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $reports[] = $row;
    }
    
    echo json_encode(array("success" => true, "reports" => $reports));
}
?>