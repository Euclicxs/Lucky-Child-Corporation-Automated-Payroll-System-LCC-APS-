<?php
require_once 'config/database.php';

try {
    // Convert all "On Leave" status to "Inactive"
    $stmt = $pdo->prepare("UPDATE employees SET status = 'Inactive' WHERE LOWER(status) = 'on leave'");
    $stmt->execute();
    $count = $stmt->rowCount();
    
    echo "✓ Migration complete! Converted $count employees from 'On Leave' to 'Inactive' status.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
