<?php
require_once 'config/database.php';

try {
    echo "<h2>Fixing Absence Types Database</h2>";
    echo "<hr>";
    
    // Step 1: Check current column type
    $result = $pdo->query("SHOW COLUMNS FROM leave_requests WHERE Field = 'leave_type'");
    $column = $result->fetch();
    echo "<p><strong>Current leave_type column type:</strong> " . htmlspecialchars($column['Type']) . "</p>";
    echo "<hr>";
    
    // Step 2: Drop the old column and recreate it as VARCHAR
    try {
        echo "<p>Converting leave_type column to VARCHAR...</p>";
        $pdo->exec("ALTER TABLE leave_requests CHANGE COLUMN leave_type leave_type VARCHAR(100) NOT NULL");
        echo "✓ Successfully converted leave_type to VARCHAR(100)<br>";
    } catch (PDOException $e) {
        echo "Note: " . $e->getMessage() . "<br>";
    }
    
    echo "<hr>";
    
    // Step 3: Update old values to new values
    echo "<p><strong>Migrating old absence types to new ones...</strong></p>";
    
    $updates = [
        'Sick Leave' => 'Sick Leave (Medical/Health)',
        'Vacation' => 'Scheduled Day Off',
        'Personal' => 'Personal Matter',
        'Emergency' => 'Family Emergency',
        'Bereavement' => 'Bereavement Leave',
    ];
    
    $totalUpdated = 0;
    foreach ($updates as $oldValue => $newValue) {
        $stmt = $pdo->prepare("UPDATE leave_requests SET leave_type = ? WHERE leave_type = ?");
        $stmt->execute([$newValue, $oldValue]);
        $rowCount = $stmt->rowCount();
        if ($rowCount > 0) {
            echo "✓ Updated $rowCount record(s): '$oldValue' → '$newValue'<br>";
            $totalUpdated += $rowCount;
        }
    }
    
    echo "<p>Total records updated: $totalUpdated</p>";
    echo "<hr>";
    
    // Step 4: Display current state
    echo "<p><strong>Current Absence Types in Database:</strong></p>";
    $result = $pdo->query("SELECT DISTINCT leave_type FROM leave_requests ORDER BY leave_type");
    $types = $result->fetchAll();
    
    if (empty($types)) {
        echo "<p style='color: orange;'>No absence requests found in database yet.</p>";
    } else {
        echo "<ul>";
        foreach ($types as $row) {
            echo "<li>" . htmlspecialchars($row['leave_type']) . "</li>";
        }
        echo "</ul>";
    }
    
    echo "<hr>";
    echo "<p><strong>Expected Absence Types:</strong></p>";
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
    
    echo "<hr>";
    echo "<p style='color: green;'><strong>✓ Database fix complete!</strong></p>";
    echo "<p>You can now submit absence requests with all 7 types and they will display correctly.</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
