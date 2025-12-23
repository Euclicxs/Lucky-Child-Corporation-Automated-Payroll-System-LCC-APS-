<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../config/database.php';

header('Content-Type: application/json');

// Return current server time in the configured timezone
echo json_encode([
    'date' => date('Y-m-d'),
    'time' => date('H:i:s')
]);
?>
