<?php
require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Complete Absence Type Fix</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo ".container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }";
echo "h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }";
echo "h3 { color: #555; margin-top: 20px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo ".info { color: #0066cc; }";
echo "table { width: 100%; border-collapse: collapse; margin: 10px 0; }";
echo "table, th, td { border: 1px solid #ddd; }";
echo "th, td { padding: 10px; text-align: left; }";
echo "th { background: #f0f0f0; }";
echo "ul { margin: 10px 0; padding-left: 20px; }";
echo "li { margin: 5px 0; }";
echo ".step { background: #f9f9f9; padding: 15px; margin: 10px 0; border-left: 4px solid #007bff; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";
echo "<h2>Complete Absence Type Database Fix</h2>";

try {
    // STEP 1: Check current state
    echo "<div class='step'>";
    echo "<h3>Step 1: Checking Current Database State</h3>";
    
    $result = $pdo->query("SHOW COLUMNS FROM leave_requests WHERE Field = 'leave_type'");
    $column = $result->fetch();
    echo "<p><strong>Current leave_type column type:</strong> <span class='info'>" . htmlspecialchars($column['Type']) . "</span></p>";
    
    if (strpos($column['Type'], 'varchar') !== false || strpos($column['Type'], 'VARCHAR') !== false) {
        echo "<p class='success'>✓ Column is already VARCHAR - Good!</p>";
    } else {
        echo "<p class='warning'>⚠ Column is ENUM - Will convert to VARCHAR</p>";
    }
    echo "</div>";
    
    // STEP 2: Convert column type
    echo "<div class='step'>";
    echo "<h3>Step 2: Converting Column Type to VARCHAR</h3>";
    
    try {
        $pdo->exec("ALTER TABLE leave_requests MODIFY leave_type VARCHAR(100) NOT NULL");
        echo "<p class='success'>✓ Successfully modified leave_type column to VARCHAR(100)</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'already') !== false) {
            echo "<p class='success'>✓ Column already supports VARCHAR - No changes needed</p>";
        } else {
            throw $e;
        }
    }
    echo "</div>";
    
    // STEP 3: Migrate old values
    echo "<div class='step'>";
    echo "<h3>Step 3: Migrating Old Absence Types to New Ones</h3>";
    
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
            echo "<p><span class='success'>✓</span> Updated $rowCount record(s): '$oldValue' → '$newValue'</p>";
            $totalUpdated += $rowCount;
        }
    }
    
    if ($totalUpdated === 0) {
        echo "<p class='info'>ℹ No old records found to migrate (database may be fresh)</p>";
    } else {
        echo "<p class='success'>✓ Total records migrated: $totalUpdated</p>";
    }
    echo "</div>";
    
    // STEP 4: Verify current state
    echo "<div class='step'>";
    echo "<h3>Step 4: Verifying Current Absence Types in Database</h3>";
    
    $result = $pdo->query("SELECT DISTINCT leave_type FROM leave_requests ORDER BY leave_type");
    $types = $result->fetchAll();
    
    if (empty($types)) {
        echo "<p class='info'>ℹ No absence requests in database yet (this is normal for fresh setup)</p>";
    } else {
        echo "<p><strong>Current types in database:</strong></p>";
        echo "<ul>";
        foreach ($types as $row) {
            echo "<li>" . htmlspecialchars($row['leave_type']) . "</li>";
        }
        echo "</ul>";
    }
    echo "</div>";
    
    // STEP 5: Show expected types
    echo "<div class='step'>";
    echo "<h3>Step 5: Expected Absence Types</h3>";
    
    $expectedTypes = [
        'Sick Leave (Medical/Health)',
        'Medical Appointment',
        'Family Emergency',
        'Personal Matter',
        'Bereavement Leave',
        'Scheduled Day Off',
        'Other'
    ];
    
    echo "<p><strong>These 7 types should now be available:</strong></p>";
    echo "<ul>";
    foreach ($expectedTypes as $type) {
        echo "<li>" . htmlspecialchars($type) . "</li>";
    }
    echo "</ul>";
    echo "</div>";
    
    // STEP 6: Show sample records
    echo "<div class='step'>";
    echo "<h3>Step 6: Recent Absence Requests (Last 5)</h3>";
    
    $result = $pdo->query("
        SELECT lr.id, lr.employee_id, lr.leave_type, lr.start_date, lr.end_date, lr.status, e.first_name, e.last_name
        FROM leave_requests lr
        LEFT JOIN employees e ON lr.employee_id = e.id
        ORDER BY lr.created_at DESC
        LIMIT 5
    ");
    $records = $result->fetchAll();
    
    if (empty($records)) {
        echo "<p class='info'>ℹ No absence requests found yet</p>";
    } else {
        echo "<table>";
        echo "<tr><th>ID</th><th>Employee</th><th>Absence Type</th><th>Dates</th><th>Status</th></tr>";
        foreach ($records as $rec) {
            $empName = ($rec['first_name'] && $rec['last_name']) ? $rec['first_name'] . ' ' . $rec['last_name'] : 'Unknown';
            echo "<tr>";
            echo "<td>" . htmlspecialchars($rec['id']) . "</td>";
            echo "<td>" . htmlspecialchars($empName) . "</td>";
            echo "<td>" . htmlspecialchars($rec['leave_type']) . "</td>";
            echo "<td>" . htmlspecialchars($rec['start_date']) . " to " . htmlspecialchars($rec['end_date']) . "</td>";
            echo "<td>" . htmlspecialchars($rec['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    echo "</div>";
    
    // FINAL STATUS
    echo "<div class='step' style='background: #e8f5e9; border-left-color: #4caf50;'>";
    echo "<h3 style='color: #2e7d32;'>✓ Fix Complete!</h3>";
    echo "<p>The database has been successfully updated. You can now:</p>";
    echo "<ul>";
    echo "<li>Submit absence requests with all 7 types</li>";
    echo "<li>View absence types correctly on employee dashboard</li>";
    echo "<li>View absence types correctly on admin dashboard</li>";
    echo "<li>All new submissions will use the correct absence types</li>";
    echo "</ul>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<ol>";
    echo "<li>Go to Employee Dashboard and submit a new absence request</li>";
    echo "<li>Select different absence types from the dropdown</li>";
    echo "<li>Verify they display correctly in the table</li>";
    echo "<li>Check admin dashboard to verify admin view also shows types correctly</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div class='step' style='background: #ffebee; border-left-color: #f44336;'>";
    echo "<h3 style='color: #c62828;'>✗ Error Occurred</h3>";
    echo "<p class='error'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "</div>";
echo "</body>";
echo "</html>";
?>
