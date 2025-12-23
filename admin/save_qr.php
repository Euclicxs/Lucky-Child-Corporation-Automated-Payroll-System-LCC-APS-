<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$employeeId = $_POST['employee_id'] ?? null;
$qrCode = $_POST['qr_code'] ?? null;

if (!$employeeId || !$qrCode) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing employee_id or qr_code']);
    exit;
}

try {
    // Save QR code to database
    $stmt = $pdo->prepare("UPDATE employees SET qr_code = ? WHERE id = ?");
    $stmt->execute([$qrCode, $employeeId]);
    
    echo json_encode(['success' => true, 'message' => 'QR code saved successfully']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
