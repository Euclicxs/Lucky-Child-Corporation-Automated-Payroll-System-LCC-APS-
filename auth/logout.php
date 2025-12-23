<?php
session_start();

// Get user info before destroying session (for logging)
$userId = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? 'Unknown';
$role = $_SESSION['role'] ?? 'Unknown';

// Log the logout action
if ($userId) {
    try {
        require_once '../config/database.php';
        $logStmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $logStmt->execute([
            $userId,
            'LOGOUT',
            "User $username ($role) logged out",
            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    } catch (Exception $e) {
        // Log table might not exist, continue with logout
        error_log("Logout logging failed: " . $e->getMessage());
    }
}

// Clear all session variables
$_SESSION = [];

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page with success message
header('Location: ../index.php?logout=success');
exit;
?>
