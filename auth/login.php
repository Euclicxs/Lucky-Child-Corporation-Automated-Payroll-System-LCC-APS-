<?php
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        if (!in_array($user['role'], ['admin', 'office_admin']) && !empty($user['employee_code'])) {
            $empStmt = $pdo->prepare("SELECT status FROM employees WHERE employee_code = ? LIMIT 1");
            $empStmt->execute([$user['employee_code']]);
            $emp = $empStmt->fetch();
            if (!$emp || strtolower($emp['status']) !== 'active') {
                header('Location: ../index.php?error=Your account is inactive or removed');
                exit;
            }
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['employee_code'] = $user['employee_code'];
        
        header('Location: ' . (in_array($user['role'], ['admin', 'office_admin']) ? '../admin/dashboard.php' : '../employee/dashboard.php'));
        exit;
    } else {
        header('Location: ../index.php?error=Invalid username or password');
        exit;
    }
}
header('Location: ../index.php');
?>
