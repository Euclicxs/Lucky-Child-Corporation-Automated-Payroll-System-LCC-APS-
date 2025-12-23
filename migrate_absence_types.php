<?php
require_once 'config/database.php';

try {
    echo "<h2>Absence Type Migration</h2>";
    echo "<hr>";
    
    // First, convert the column from ENUM to VARCHAR if needed
    try {
        $pdo->exec("ALTER TABLE leave_requests MODIFY leave_type VARCHAR(100) NOT NULL");
        echo "✓ leave_type column converted to VARCHAR<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'already') !== false || strpos($e->getMessage(), 'Duplicate') !== false) {
            echo "✓ leave_type column already supports all absence types<br>";
        } else {
            echo "Note: " . $e->getMessage() . "<br>";
        }
    }
    
    echo "<br>";
    
    // Map old values to new values
    $updates = [
        'Sick Leave' => 'Sick Leave (Medical/Health)',
        'Vacation' => 'Scheduled Day Off',
        'Personal' => 'Personal Matter',
        'Emergency' => 'Family Emergency',
        'Bereavement' => 'Bereavement Leave',
    ];
    
    $count = 0;
    foreach ($updates as $oldValue => $newValue) {
        $stmt = $pdo->prepare("UPDATE leave_requests SET leave_type = ? WHERE leave_type = ?");
        $stmt->execute([$newValue, $oldValue]);
        $rowCount = $stmt->rowCount();
        if ($rowCount > 0) {
            echo "✓ Updated $rowCount record(s): '$oldValue' → '$newValue'<br>";
            $count += $rowCount;
        }
    }
    
    echo "<br>";
    echo "✓ Migration complete! Updated $count total absence type records.<br>";
    echo "<hr>";
    echo "<h3>Current Absence Types in Database:</h3>";
    $result = $pdo->query("SELECT DISTINCT leave_type FROM leave_requests ORDER BY leave_type");
    $types = $result->fetchAll();
    
    if (empty($types)) {
        echo "<p>No absence requests found in database.</p>";
    } else {
        echo "<ul>";
        foreach ($types as $row) {
            echo "<li>" . htmlspecialchars($row['leave_type']) . "</li>";
        }
        echo "</ul>";
    }
    
    echo "<hr>";
    echo "<h3>Expected Absence Types:</h3>";
    $expectedTypes = [
        'Sick Leave (Medical/Health)',
        'Medical Appointment',
        'Family Emergency',
        'Personal Matter',
        'Bereavement Leave',
        'Scheduled Day Off',
        'Other'
    ];
    echo "<ul>";
    foreach ($expectedTypes as $type) {
        echo "<li>" . htmlspecialchars($type) . "</li>";
    }
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
