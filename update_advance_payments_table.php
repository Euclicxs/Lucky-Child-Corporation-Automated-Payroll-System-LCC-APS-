<?php
require_once 'config/database.php';

try {
    // Check if notes column exists, if not add it
    $checkNotes = $pdo->query("SHOW COLUMNS FROM advance_payments LIKE 'notes'");
    if ($checkNotes->rowCount() === 0) {
        $pdo->exec("ALTER TABLE advance_payments ADD COLUMN notes LONGTEXT NULL AFTER reason");
        echo "✓ Added 'notes' column to advance_payments table<br>";
    } else {
        echo "✓ 'notes' column already exists<br>";
    }
    
    // Check if reject_reason column exists, if not add it
    $checkRejectReason = $pdo->query("SHOW COLUMNS FROM advance_payments LIKE 'reject_reason'");
    if ($checkRejectReason->rowCount() === 0) {
        $pdo->exec("ALTER TABLE advance_payments ADD COLUMN reject_reason LONGTEXT NULL AFTER approved_at");
        echo "✓ Added 'reject_reason' column to advance_payments table<br>";
    } else {
        echo "✓ 'reject_reason' column already exists<br>";
    }
    
    // Check if deducted_at column exists, if not add it
    $checkDeductedAt = $pdo->query("SHOW COLUMNS FROM advance_payments LIKE 'deducted_at'");
    if ($checkDeductedAt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE advance_payments ADD COLUMN deducted_at DATETIME NULL AFTER reject_reason");
        echo "✓ Added 'deducted_at' column to advance_payments table<br>";
    } else {
        echo "✓ 'deducted_at' column already exists<br>";
    }
    
    echo "<br><strong>✓ Advance payments table updated successfully!</strong>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
