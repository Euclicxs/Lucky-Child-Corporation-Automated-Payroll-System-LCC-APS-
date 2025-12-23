<?php
require_once 'config/database.php';

echo "<h2>Cleaning up duplicate employees...</h2>";

try {
    // First, let's check for duplicates by name and department
    echo "<h3>Step 1: Analyzing duplicates...</h3>";
    
    $duplicateCheck = $pdo->query("
        SELECT first_name, last_name, department, COUNT(*) as count, GROUP_CONCAT(id) as ids
        FROM employees
        GROUP BY first_name, last_name, department
        HAVING count > 1
    ")->fetchAll();
    
    if (count($duplicateCheck) > 0) {
        echo "<p>Found " . count($duplicateCheck) . " duplicate employee(s) by name and department:</p>";
        echo "<ul>";
        foreach ($duplicateCheck as $dup) {
            echo "<li>{$dup['first_name']} {$dup['last_name']} ({$dup['department']}) - IDs: {$dup['ids']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No duplicates found by name and department.</p>";
    }
    
    // Step 1: Create a temporary table with unique employees (keeping the first ID for each name+department)
    echo "<h3>Step 2: Removing duplicates...</h3>";
    
    $pdo->exec("
        CREATE TEMPORARY TABLE temp_keep_employees AS
        SELECT MIN(id) as id FROM employees GROUP BY first_name, last_name, department
    ");
    
    echo "<p>✓ Identified unique employees...</p>";
    
    // Step 2: Delete employees that are NOT in the temp table
    $result = $pdo->exec("
        DELETE FROM employees 
        WHERE id NOT IN (SELECT id FROM temp_keep_employees)
    ");
    
    echo "<p style='color: green;'><strong>✓ Success!</strong> Removed $result duplicate employee records.</p>";
    
    // Step 3: Drop the temporary table
    $pdo->exec("DROP TEMPORARY TABLE temp_keep_employees");
    
    // Verify the cleanup
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM employees");
    $count = $stmt->fetch()['total'];
    
    echo "<p>Total employees remaining: <strong>$count</strong></p>";
    
    // Show all employees
    $employees = $pdo->query("SELECT id, employee_code, first_name, last_name, department FROM employees ORDER BY first_name, last_name")->fetchAll();
    
    echo "<h3>Current Employee List:</h3>";
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'><th>ID</th><th>Code</th><th>Name</th><th>Department</th></tr>";
    
    $rowCount = 0;
    foreach ($employees as $emp) {
        $rowCount++;
        $bgColor = ($rowCount % 2 == 0) ? '#ffffff' : '#f9f9f9';
        echo "<tr style='background-color: $bgColor;'>";
        echo "<td>{$emp['id']}</td>";
        echo "<td><strong>{$emp['employee_code']}</strong></td>";
        echo "<td>{$emp['first_name']} {$emp['last_name']}</td>";
        echo "<td><span style='background-color: #e3f2fd; padding: 4px 8px; border-radius: 4px;'>{$emp['department']}</span></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Verify no more duplicates
    echo "<h3>Step 3: Verification...</h3>";
    $finalDuplicateCheck = $pdo->query("
        SELECT first_name, last_name, department, COUNT(*) as count
        FROM employees
        GROUP BY first_name, last_name, department
        HAVING count > 1
    ")->fetchAll();
    
    if (count($finalDuplicateCheck) == 0) {
        echo "<p style='color: green;'><strong>✓ Verification Complete:</strong> No duplicates remaining!</p>";
    } else {
        echo "<p style='color: orange;'><strong>⚠ Warning:</strong> " . count($finalDuplicateCheck) . " duplicate(s) still found.</p>";
    }
    
    echo "<p style='margin-top: 20px;'>";
    echo "<a href='admin/leave_calendar.php' style='background-color: #4CAF50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-right: 10px;'>Go to Attendance Calendar</a>";
    echo "<a href='admin/qr_generator.php' style='background-color: #2196F3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-right: 10px;'>Go to QR Generator</a>";
    echo "<a href='admin/employees.php' style='background-color: #FF9800; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Go to Employee List</a>";
    echo "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p><a href='javascript:history.back()'>Go Back</a></p>";
}
?>
