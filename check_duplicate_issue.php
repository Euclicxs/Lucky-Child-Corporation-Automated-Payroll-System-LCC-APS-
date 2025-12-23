<?php
require_once 'config/database.php';

// Check for Chewy Bam and Alfreedo Daya
$stmt = $pdo->query("SELECT id, employee_code, first_name, last_name FROM employees WHERE last_name IN ('Bam', 'Daya') ORDER BY id");
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "=== Employees with last name Bam or Daya ===\n";
foreach ($results as $row) {
    echo "ID: {$row['id']} | Code: {$row['employee_code']} | Name: {$row['first_name']} {$row['last_name']}\n";
}

// Check for duplicate employee codes
echo "\n=== Checking for duplicate employee codes ===\n";
$stmt = $pdo->query("SELECT employee_code, COUNT(*) as count FROM employees GROUP BY employee_code HAVING count > 1");
$duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($duplicates) > 0) {
    foreach ($duplicates as $dup) {
        echo "Code: {$dup['employee_code']} appears {$dup['count']} times\n";
        $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM employees WHERE employee_code = ?");
        $stmt->execute([$dup['employee_code']]);
        $emps = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($emps as $emp) {
            echo "  - ID: {$emp['id']} | {$emp['first_name']} {$emp['last_name']}\n";
        }
    }
} else {
    echo "No duplicate employee codes found.\n";
}
?>
