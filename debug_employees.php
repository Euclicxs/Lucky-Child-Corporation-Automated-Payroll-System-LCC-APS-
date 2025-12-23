<?php
require_once 'config/database.php';

echo "<h2>Employee Records Debug</h2>";
echo "<style>table{border-collapse:collapse;width:100%}th,td{border:1px solid #ddd;padding:8px;text-align:left}th{background:#333;color:#fff}</style>";

// Get ALL employees with their IDs
$employees = $pdo->query("SELECT id, employee_code, first_name, last_name, department, position, status, created_at FROM employees ORDER BY employee_code, id")->fetchAll();

echo "<p>Total records: " . count($employees) . "</p>";

echo "<table>";
echo "<tr><th>ID</th><th>Employee Code</th><th>Code (HEX)</th><th>Name</th><th>Department</th><th>Position</th><th>Status</th><th>Created</th><th>Action</th></tr>";

foreach ($employees as $emp) {
    // Show hex to detect hidden characters
    $codeHex = bin2hex($emp['employee_code']);
    echo "<tr>";
    echo "<td><strong>{$emp['id']}</strong></td>";
    echo "<td>{$emp['employee_code']}</td>";
    echo "<td style='font-size:10px;color:#999'>{$codeHex}</td>";
    echo "<td>{$emp['first_name']} {$emp['last_name']}</td>";
    echo "<td>{$emp['department']}</td>";
    echo "<td>{$emp['position']}</td>";
    echo "<td>{$emp['status']}</td>";
    echo "<td>{$emp['created_at']}</td>";
    echo "<td><a href='?delete={$emp['id']}' onclick=\"return confirm('Delete ID {$emp['id']}?')\">Delete</a></td>";
    echo "</tr>";
}
echo "</table>";

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM employees WHERE id = ?")->execute([$id]);
    echo "<script>window.location.href='debug_employees.php';</script>";
}

echo "<hr><a href='admin/employees.php'>Back to Employees</a>";
?>
