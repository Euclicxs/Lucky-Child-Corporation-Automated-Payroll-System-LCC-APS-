<?php
require_once '../config/database.php';

$code = $_GET['code'] ?? null;

if (!$code) {
    echo json_encode(['success' => false, 'message' => 'Employee code required']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, employee_code, first_name, last_name FROM employees WHERE employee_code = ?");
$stmt->execute([$code]);
$employee = $stmt->fetch();

if ($employee) {
    echo json_encode([
        'success' => true,
        'code' => $employee['employee_code'],
        'name' => $employee['first_name'] . ' ' . $employee['last_name']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Employee not found']);
}
?>
