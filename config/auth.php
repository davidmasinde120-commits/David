<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $database = new Database();
    $db = $database->getConnection();

    switch ($action) {
        case 'register':
            handleRegister($db);
            break;
        case 'login':
            handleLogin($db);
            break;
        case 'forgot_password':
            handleForgotPassword($db);
            break;
        default:
            sendResponse(false, 'Invalid action');
    }
} else {
    sendResponse(false, 'Invalid request method');
}

function handleRegister($db) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $admin_code = $_POST['admin_code'] ?? '';
    $staff_code = $_POST['staff_code'] ?? '';
    $staff_id = $_POST['staff_id'] ?? '';

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        sendResponse(false, 'All fields are required');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, 'Invalid email format');
    }

    if (strlen($password) < 6) {
        sendResponse(false, 'Password must be at least 6 characters long');
    }

    // Check if email already exists
    $query = "SELECT id FROM users WHERE email = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() > 0) {
        sendResponse(false, 'Email already registered');
    }

    // Role-specific validation
    if ($role === 'admin' && $admin_code !== 'admin123') {
        sendResponse(false, 'Invalid admin registration code');
    }

    if ($role === 'staff' && $staff_code !== 'staff123') {
        sendResponse(false, 'Invalid staff registration code');
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $query = "INSERT INTO users (name, email, password, role, staff_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $db->prepare($query);
    
    try {
        $stmt->execute([$name, $email, $hashed_password, $role, $staff_id]);
        $user_id = $db->lastInsertId();
        
        // Get user data (without password)
        $query = "SELECT id, name, email, role, staff_id, created_at FROM users WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $_SESSION['user'] = $user;
        sendResponse(true, 'Registration successful', ['user' => $user]);
    } catch (PDOException $e) {
        sendResponse(false, 'Registration failed: ' . $e->getMessage());
    }
}

function handleLogin($db) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        sendResponse(false, 'Email and password are required');
    }

    $query = "SELECT * FROM users WHERE email = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        sendResponse(false, 'Invalid email or password');
    }

    // Remove password from user data
    unset($user['password']);
    $_SESSION['user'] = $user;
    
    sendResponse(true, 'Login successful', ['user' => $user]);
}

function handleForgotPassword($db) {
    $email = $_POST['email'] ?? '';
    
    if (empty($email)) {
        sendResponse(false, 'Email is required');
    }

    // Check if email exists
    $query = "SELECT id FROM users WHERE email = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() === 0) {
        sendResponse(false, 'Email not found');
    }

    // In a real application, you would:
    // 1. Generate a reset token
    // 2. Send email with reset link
    // 3. Store token in database with expiration
    
    sendResponse(true, 'Password reset instructions have been sent to your email');
}
?>