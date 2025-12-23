<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}
require_once '../config/database.php';

$empCode = $_GET['code'] ?? '';

if (!$empCode) {
    echo json_encode(['photo_path' => null]);
    exit;
}

$stmt = $pdo->prepare("SELECT photo_path FROM employees WHERE employee_code = ?");
$stmt->execute([$empCode]);
$result = $stmt->fetch();

echo json_encode([
    'photo_path' => $result['photo_path'] ?? null
]);
?>
