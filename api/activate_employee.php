<?php
/**
 * Activate Employee (Restore Access)
 * Endpoint: POST /api/activate_employee.php  (JSON { employee_id })
 * Requires: Admin session
 * Behavior:
 * - Transaction with row lock to avoid concurrent updates
 * - Sets employees.status = 'Active'
 * - Returns JSON { success, message }
 */
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden: Admin access required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$employeeId = intval($input['employee_id'] ?? 0);

if ($employeeId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid employee_id']);
    exit;
}

try {
    $pdo->beginTransaction();

    $lock = $pdo->prepare("SELECT id, employee_code, status FROM employees WHERE id = ? FOR UPDATE");
    $lock->execute([$employeeId]);
    $emp = $lock->fetch();

    if (!$emp) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Employee not found']);
        exit;
    }

    if (strtolower($emp['status']) === 'active') {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Employee already active']);
        exit;
    }

    $upd = $pdo->prepare("UPDATE employees SET status = 'Active' WHERE id = ?");
    $upd->execute([$employeeId]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Employee activated']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>
