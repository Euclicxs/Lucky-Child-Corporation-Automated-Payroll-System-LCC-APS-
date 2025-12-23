<?php
require_once 'config/database.php';

$today = date('Y-m-d');

try {
    // Delete all attendance records for today
    $stmt = $pdo->prepare("DELETE FROM attendance WHERE date = ?");
    $stmt->execute([$today]);
    
    $deletedCount = $stmt->rowCount();
    
    echo "✓ Success! Deleted $deletedCount attendance records for today ($today).\n";
    echo "All employees are now marked as absent for today.\n";
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
?>
