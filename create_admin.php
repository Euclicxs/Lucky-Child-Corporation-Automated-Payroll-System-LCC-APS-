<?php
require_once 'config/database.php';

// Admin credentials
$username = 'admin';
$password = 'admin123'; // Change this to a secure password
$employee_code = 'ADMIN001';
$role = 'admin';

// Hash the password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

try {
    // Check if admin already exists
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    $existing = $check->fetch();
    
    if ($existing) {
        // Update existing admin
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->execute([$hashedPassword, $username]);
        echo "<h2 style='color: green;'>✓ Admin password updated successfully!</h2>";
    } else {
        // Create new admin
        $stmt = $pdo->prepare("INSERT INTO users (employee_code, username, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$employee_code, $username, $hashedPassword, $role]);
        echo "<h2 style='color: green;'>✓ Admin user created successfully!</h2>";
    }
    
    echo "<p><strong>Login Credentials:</strong></p>";
    echo "<p>Username: <code>$username</code></p>";
    echo "<p>Password: <code>$password</code></p>";
    echo "<p><a href='index.php'>Go to Login</a></p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>✗ Error: " . $e->getMessage() . "</h2>";
}
?>
