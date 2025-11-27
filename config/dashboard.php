<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    sendResponse(false, 'Please login to access dashboard');
}

$user_id = $_GET['user_id'] ?? $_SESSION['user']['id'];
$database = new Database();
$db = $database->getConnection();

// Get user's reports
$query = "SELECT * FROM reports WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get stats
$query = "SELECT COUNT(*) as total_reports FROM reports WHERE user_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$total_reports = $stmt->fetch(PDO::FETCH_ASSOC)['total_reports'];

$query = "SELECT COUNT(*) as pending_reports FROM reports WHERE user_id = ? AND status = 'pending'";
$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$pending_reports = $stmt->fetch(PDO::FETCH_ASSOC)['pending_reports'];

$data = [
    'recent_reports' => $reports,
    'stats' => [
        'total_reports' => $total_reports,
        'pending_reports' => $pending_reports,
        'resolved_reports' => $total_reports - $pending_reports
    ]
];

sendResponse(true, 'Dashboard data retrieved', $data);
?>