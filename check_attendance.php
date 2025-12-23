<?php
require_once 'config/database.php';

// Get all attendance records for today
$selectedDate = $_GET['date'] ?? date('Y-m-d');

echo "<h2>Attendance Records for $selectedDate</h2>";
echo "<p>Database Query Results:</p>";

$stmt = $pdo->prepare("
    SELECT a.id, a.employee_id, a.date, a.time_in, a.time_out, a.method, 
           e.employee_code, e.first_name, e.last_name
    FROM attendance a 
    JOIN employees e ON a.employee_id = e.id 
    WHERE a.date = ? 
    ORDER BY a.id ASC
");
$stmt->execute([$selectedDate]);
$records = $stmt->fetchAll();

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Employee ID</th><th>Code</th><th>Name</th><th>Date</th><th>Time In</th><th>Time Out</th><th>Method</th></tr>";

foreach ($records as $r) {
    echo "<tr>";
    echo "<td>" . $r['id'] . "</td>";
    echo "<td>" . $r['employee_id'] . "</td>";
    echo "<td>" . $r['employee_code'] . "</td>";
    echo "<td>" . $r['first_name'] . " " . $r['last_name'] . "</td>";
    echo "<td>" . $r['date'] . "</td>";
    echo "<td>" . $r['time_in'] . "</td>";
    echo "<td>" . $r['time_out'] . "</td>";
    echo "<td>" . $r['method'] . "</td>";
    echo "</tr>";
}

echo "</table>";
echo "<p><strong>Total Records: " . count($records) . "</strong></p>";

// Check for duplicates
echo "<h3>Checking for Duplicates:</h3>";
$dupCheck = $pdo->prepare("
    SELECT employee_id, date, COUNT(*) as count
    FROM attendance
    WHERE date = ?
    GROUP BY employee_id, date
    HAVING count > 1
");
$dupCheck->execute([$selectedDate]);
$dups = $dupCheck->fetchAll();

if (empty($dups)) {
    echo "<p style='color: green;'>✓ No duplicates found!</p>";
} else {
    echo "<p style='color: red;'>✗ Duplicates found:</p>";
    foreach ($dups as $dup) {
        echo "<p>Employee ID " . $dup['employee_id'] . " has " . $dup['count'] . " records on " . $dup['date'] . "</p>";
    }
}
?>
