<?php
require_once 'config/database.php';

echo "<h2>Attendance Duplicate Cleanup</h2>";

// Find and display duplicates
$dupCheck = $pdo->query("
    SELECT employee_id, date, COUNT(*) as count, GROUP_CONCAT(id) as ids
    FROM attendance
    GROUP BY employee_id, date
    HAVING count > 1
");
$dups = $dupCheck->fetchAll();

if (empty($dups)) {
    echo "<p style='color: green;'>✓ No duplicates found in database!</p>";
} else {
    echo "<p style='color: red;'>Found " . count($dups) . " duplicate(s):</p>";
    
    foreach ($dups as $dup) {
        echo "<p>Employee ID " . $dup['employee_id'] . " on " . $dup['date'] . " has " . $dup['count'] . " records (IDs: " . $dup['ids'] . ")</p>";
        
        // Keep the first record, delete the rest
        $ids = explode(',', $dup['ids']);
        $keepId = $ids[0];
        $deleteIds = array_slice($ids, 1);
        
        foreach ($deleteIds as $deleteId) {
            $pdo->prepare("DELETE FROM attendance WHERE id = ?")->execute([$deleteId]);
            echo "<p style='color: orange;'>  → Deleted record ID $deleteId (kept ID $keepId)</p>";
        }
    }
}

echo "<hr>";
echo "<p><a href='admin/attendance.php'>Back to Attendance</a></p>";
?>
