<?php
require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Fix Employee Duplicates</title>";
echo "<style>";
echo "body { font-family: Arial; margin: 20px; background: #f5f5f5; }";
echo ".container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }";
echo "h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo "table { width: 100%; border-collapse: collapse; margin: 20px 0; }";
echo "table, th, td { border: 1px solid #ddd; }";
echo "th, td { padding: 10px; text-align: left; }";
echo "th { background: #f0f0f0; }";
echo ".step { background: #f9f9f9; padding: 15px; margin: 10px 0; border-left: 4px solid #007bff; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";
echo "<h2>Employee Database Cleanup</h2>";

try {
    // Step 1: Find duplicates
    echo "<div class='step'>";
    echo "<h3>Step 1: Finding Duplicate Employees</h3>";
    
    $result = $pdo->query("
        SELECT employee_code, COUNT(*) as count 
        FROM employees 
        GROUP BY employee_code 
        HAVING count > 1
    ");
    $duplicates = $result->fetchAll();
    
    if (empty($duplicates)) {
        echo "<p class='success'>✓ No duplicate employee codes found!</p>";
    } else {
        echo "<p class='warning'>⚠ Found " . count($duplicates) . " duplicate employee code(s):</p>";
        echo "<table>";
        echo "<tr><th>Employee Code</th><th>Count</th></tr>";
        foreach ($duplicates as $dup) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($dup['employee_code']) . "</td>";
            echo "<td>" . $dup['count'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    echo "</div>";
    
    // Step 2: Remove duplicates (keep first, delete rest)
    echo "<div class='step'>";
    echo "<h3>Step 2: Removing Duplicate Records</h3>";
    
    $totalDeleted = 0;
    foreach ($duplicates as $dup) {
        $code = $dup['employee_code'];
        
        // Get all records with this code
        $stmt = $pdo->prepare("SELECT id FROM employees WHERE employee_code = ? ORDER BY id ASC");
        $stmt->execute([$code]);
        $records = $stmt->fetchAll();
        
        // Keep first, delete rest
        for ($i = 1; $i < count($records); $i++) {
            $deleteStmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
            $deleteStmt->execute([$records[$i]['id']]);
            $totalDeleted++;
            echo "<p class='success'>✓ Deleted duplicate record for " . htmlspecialchars($code) . " (ID: " . $records[$i]['id'] . ")</p>";
        }
    }
    
    if ($totalDeleted > 0) {
        echo "<p class='success'>✓ Total duplicate records deleted: $totalDeleted</p>";
    }
    echo "</div>";
    
    // Step 3: Check for missing employees
    echo "<div class='step'>";
    echo "<h3>Step 3: Checking All Employees</h3>";
    
    $allEmployees = $pdo->query("SELECT employee_code, first_name, last_name FROM employees ORDER BY employee_code")->fetchAll();
    
    echo "<p>Total employees in database: " . count($allEmployees) . "</p>";
    echo "<table>";
    echo "<tr><th>Code</th><th>Name</th></tr>";
    foreach ($allEmployees as $emp) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($emp['employee_code']) . "</td>";
        echo "<td>" . htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // Step 4: Add missing employee if needed
    echo "<div class='step'>";
    echo "<h3>Step 4: Checking for Missing Employees</h3>";
    
    $checkAlfreedo = $pdo->query("SELECT COUNT(*) FROM employees WHERE first_name LIKE '%Alfreedo%' OR last_name LIKE '%Daya%'")->fetchColumn();
    
    if ($checkAlfreedo == 0) {
        echo "<p class='warning'>⚠ Alfreedo Daya not found in database</p>";
        echo "<p>To add Alfreedo Daya, use the 'Add Employee' button in the Employee List page.</p>";
    } else {
        echo "<p class='success'>✓ Alfreedo Daya found in database</p>";
    }
    echo "</div>";
    
    // Step 5: Verify unique constraint
    echo "<div class='step'>";
    echo "<h3>Step 5: Adding Unique Constraint</h3>";
    
    try {
        $pdo->exec("ALTER TABLE employees ADD UNIQUE KEY unique_employee_code (employee_code)");
        echo "<p class='success'>✓ Unique constraint added to employee_code</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "<p class='success'>✓ Unique constraint already exists</p>";
        } else {
            echo "<p class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
    echo "</div>";
    
    // Final status
    echo "<div class='step' style='background: #e8f5e9; border-left-color: #4caf50;'>";
    echo "<h3 style='color: #2e7d32;'>✓ Cleanup Complete!</h3>";
    echo "<p>Database has been cleaned up. All duplicate employees have been removed.</p>";
    echo "<p><a href='admin/employees.php' style='color: #007bff; text-decoration: none;'>Go to Employee List →</a></p>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div class='step' style='background: #ffebee; border-left-color: #f44336;'>";
    echo "<h3 style='color: #c62828;'>✗ Error</h3>";
    echo "<p class='error'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "</div>";
echo "</body>";
echo "</html>";
?>
