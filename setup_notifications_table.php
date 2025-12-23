<?php
require_once 'config/database.php';

try {
    // Check if notifications table exists
    $checkTable = $pdo->query("SHOW TABLES LIKE 'notifications'")->fetch();
    
    if (!$checkTable) {
        // Create notifications table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                type VARCHAR(50) NOT NULL,
                title VARCHAR(255) NOT NULL,
                message LONGTEXT,
                reference_id INT,
                is_read BOOLEAN DEFAULT FALSE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                read_at DATETIME NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX (user_id),
                INDEX (type),
                INDEX (created_at)
            )
        ");
        echo "✓ Created 'notifications' table<br>";
    } else {
        echo "✓ 'notifications' table already exists<br>";
    }
    
    echo "<br><strong>✓ Notifications table setup complete!</strong>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
