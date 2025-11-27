<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';
include_once '../models/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    
    if (isset($data->action)) {
        switch($data->action) {
            case 'register':
                registerUser($data);
                break;
            case 'login':
                loginUser($data);
                break;
            default:
                echo json_encode(array("success" => false, "message" => "Invalid action"));
        }
    }
}

function registerUser($data) {
    global $user;
    
    // Validation
    if (!isset($data->name) || !isset($data->email) || !isset($data->password)) {
        echo json_encode(array("success" => false, "message" => "All fields are required"));
        return;
    }
    
    // Check if user already exists
    if ($user->emailExists($data->email)) {
        echo json_encode(array("success" => false, "message" => "Email already exists"));
        return;
    }
    
    // Set user properties
    $user->name = $data->name;
    $user->email = $data->email;
    $user->password = password_hash($data->password, PASSWORD_DEFAULT);
    $user->role = isset($data->role) ? $data->role : 'user';
    $user->staff_id = isset($data->staff_id) ? $data->staff_id : null;
    
    // Admin registration validation
    if ($user->role == 'admin' && (!isset($data->admin_code) || $data->admin_code != 'ADMIN123')) {
        echo json_encode(array("success" => false, "message" => "Invalid admin registration code"));
        return;
    }
    
    // Staff registration validation
    if ($user->role == 'staff' && (!isset($data->staff_code) || $data->staff_code != 'STAFF123')) {
        echo json_encode(array("success" => false, "message" => "Invalid staff registration code"));
        return;
    }
    
    // Create user
    if ($user->create()) {
        $user_data = array(
            "id" => $user->id,
            "name" => $user->name,
            "email" => $user->email,
            "role" => $user->role
        );
        echo json_encode(array("success" => true, "message" => "User registered successfully", "user" => $user_data));
    } else {
        echo json_encode(array("success" => false, "message" => "Unable to register user"));
    }
}

function loginUser($data) {
    global $user;
    
    if (!isset($data->email) || !isset($data->password)) {
        echo json_encode(array("success" => false, "message" => "Email and password are required"));
        return;
    }
    
    $user->email = $data->email;
    $user_exists = $user->emailExists($data->email);
    
    if ($user_exists && password_verify($data->password, $user->password)) {
        $user_data = array(
            "id" => $user->id,
            "name" => $user->name,
            "email" => $user->email,
            "role" => $user->role
        );
        echo json_encode(array("success" => true, "message" => "Login successful", "user" => $user_data));
    } else {
        echo json_encode(array("success" => false, "message" => "Invalid email or password"));
    }
}
?>