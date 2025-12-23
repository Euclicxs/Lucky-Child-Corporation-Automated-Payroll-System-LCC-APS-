<?php
/**
 * DELETE Employee (Soft Removal)
 * Endpoint: POST /api/delete_employee.php  (accepts JSON { employee_id })
 * Behavior:
 * - Requires authenticated admin
 * - Uses a DB transaction for consistency
 * - Soft-removes employee by setting employees.status = 'Inactive'
 * - Prevents future login via login check on employees.status
 * - Returns JSON { success, message }
 * 
 * Troubleshooting:
 * - 403: Ensure you are logged in as admin
 * - 400: Provide a valid employee_id
 * - 404: Employee not found
 * - 409: Employee already inactive
 * - 500: Database error (check server logs)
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

// Parse JSON body
$input = json_decode(file_get_contents('php://input'), true);
$employeeId = intval($input['employee_id'] ?? 0);

if ($employeeId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid employee_id']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Lock row for update to prevent concurrent removals
    $lock = $pdo->prepare("SELECT id, employee_code, status FROM employees WHERE id = ? FOR UPDATE");
    $lock->execute([$employeeId]);
    $emp = $lock->fetch();

    if (!$emp) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Employee not found']);
        exit;
    }

    if (strtolower($emp['status']) === 'inactive') {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Employee already inactive']);
        exit;
    }

    // Soft remove: set status to Inactive
    $upd = $pdo->prepare("UPDATE employees SET status = 'Inactive' WHERE id = ?");
    $upd->execute([$employeeId]);

    // Optional: revoke any active sessions via activity log or notification system:
    // Frontend guards will enforce logout on next request

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Employee removed (soft delete)']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>
