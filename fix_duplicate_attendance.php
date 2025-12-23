<?php
require_once 'config/database.php';

// Remove duplicate attendance records, keeping only the first one for each employee-date combination
$stmt = $pdo->prepare("
    DELETE FROM attendance 
    WHERE id NOT IN (
        SELECT MIN(id) 
        FROM (
            SELECT MIN(id) as id 
            FROM attendance 
            GROUP BY employee_id, date
        ) as temp
    )
");

$stmt->execute();
$deletedCount = $pdo->query("SELECT ROW_COUNT()")->fetchColumn();

echo "Deleted $deletedCount duplicate attendance records.<br>";

// Verify the unique constraint is in place
$constraints = $pdo->query("SHOW KEYS FROM attendance WHERE Key_name = 'unique_attendance'")->fetchAll();
if (count($constraints) > 0) {
    echo "Unique constraint is in place.<br>";
} else {
    echo "Adding unique constraint...<br>";
    $pdo->exec("ALTER TABLE attendance ADD UNIQUE KEY unique_attendance (employee_id, date)");
    echo "Unique constraint added.<br>";
}

echo "Fix completed!";
?>
