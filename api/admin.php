<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/User.php';
include_once '../models/WasteReport.php';
include_once '../models/CollectionPoint.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'GET') {
    if (isset($_GET['action'])) {
        switch($_GET['action']) {
            case 'pending_reports':
                getPendingReports();
                break;
            case 'all_users':
                getAllUsers();
                break;
            case 'dashboard_stats':
                getDashboardStats();
                break;
            case 'collection_points':
                getCollectionPoints();
                break;
            default:
                echo json_encode(array("success" => false, "message" => "Invalid action"));
        }
    }
} elseif ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    
    if (isset($data->action)) {
        switch($data->action) {
            case 'update_report_status':
                updateReportStatus($data);
                break;
            case 'add_collection_point':
                addCollectionPoint($data);
                break;
            default:
                echo json_encode(array("success" => false, "message" => "Invalid action"));
        }
    }
}

function getPendingReports() {
    global $db;
    $wasteReport = new WasteReport($db);
    
    $stmt = $wasteReport->getPendingReports();
    $reports = array();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $reports[] = $row;
    }
    
    echo json_encode(array("success" => true, "reports" => $reports));
}

function getAllUsers() {
    global $db;
    $user = new User($db);
    
    $stmt = $user->getAllUsers();
    $users = array();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $users[] = $row;
    }
    
    echo json_encode(array("success" => true, "users" => $users));
}

function getDashboardStats() {
    global $db;
    
    // Get total users
    $query = "SELECT COUNT(*) as total_users FROM users";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get total collection points
    $query = "SELECT COUNT(*) as total_points FROM collection_points";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $points = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get pending reports
    $query = "SELECT COUNT(*) as pending_reports FROM waste_reports WHERE status = 'pending'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $reports = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get collection rate (simulated)
    $collection_rate = 98;
    
    echo json_encode(array(
        "success" => true,
        "stats" => array(
            "total_users" => $users['total_users'],
            "total_points" => $points['total_points'],
            "pending_reports" => $reports['pending_reports'],
            "collection_rate" => $collection_rate
        )
    ));
}

function getCollectionPoints() {
    global $db;
    $collectionPoint = new CollectionPoint($db);
    
    $stmt = $collectionPoint->getAllPoints();
    $points = array();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $points[] = $row;
    }
    
    echo json_encode(array("success" => true, "points" => $points));
}

function updateReportStatus($data) {
    global $db;
    $wasteReport = new WasteReport($db);
    
    if ($wasteReport->updateStatus($data->report_id, $data->status)) {
        echo json_encode(array("success" => true, "message" => "Report status updated"));
    } else {
        echo json_encode(array("success" => false, "message" => "Unable to update report status"));
    }
}

function addCollectionPoint($data) {
    global $db;
    $collectionPoint = new CollectionPoint($db);
    
    $collectionPoint->name = $data->name;
    $collectionPoint->type = $data->type;
    $collectionPoint->latitude = $data->latitude;
    $collectionPoint->longitude = $data->longitude;
    $collectionPoint->address = $data->address;
    $collectionPoint->capacity = $data->capacity;
    
    if ($collectionPoint->create()) {
        echo json_encode(array("success" => true, "message" => "Collection point added successfully"));
    } else {
        echo json_encode(array("success" => false, "message" => "Unable to add collection point"));
    }
}
?>