<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit;
}

require_once '../config/database.php';

$stmt = $pdo->query("SELECT id, employee_code, first_name, last_name FROM employees ORDER BY first_name");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($employees);
?>
