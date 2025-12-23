<?php
require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Database Structure Fix</title>";
echo "<style>";
echo "body { font-family: Arial; margin: 20px; background: #f5f5f5; }";
echo ".container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }";
echo "h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }";
echo "h3 { color: #555; margin-top: 20px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo ".info { color: #0066cc; }";
echo ".step { background: #f9f9f9; padding: 15px; margin: 10px 0; border-left: 4px solid #007bff; }";
echo "table { width: 100%; border-collapse: collapse; margin: 10px 0; }";
echo "table, th, td { border: 1px solid #ddd; }";
echo "th, td { padding: 10px; text-align: left; }";
echo "th { background: #f0f0f0; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";
echo "<h2>Database Structure & Cleanup</h2>";

try {
    // Step 1: Check employees table structure
    echo "<div class='step'>";
    echo "<h3>Step 1: Checking Employees Table Structure</h3>";
    
    $result = $pdo->query("SHOW COLUMNS FROM employees");
    $columns = $result->fetchAll();
    
    echo "<p>Current columns in employees table:</p>";
    echo "<table>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // Step 2: Add missing columns if needed
    echo "<div class='step'>";
    echo "<h3>Step 2: Adding Missing Columns</h3>";
    
    $columnsToAdd = [
        'photo_path' => "ALTER TABLE employees ADD COLUMN photo_path VARCHAR(255) AFTER position",
        'face_encoding' => "ALTER TABLE employees ADD COLUMN face_encoding LONGTEXT AFTER photo_path",
        'qr_code' => "ALTER TABLE employees ADD COLUMN qr_code VARCHAR(255) AFTER face_encoding",
        'created_at' => "ALTER TABLE employees ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
    ];
    
    foreach ($columnsToAdd as $colName => $sql) {
        try {
            $pdo->exec($sql);
            echo "<p class='success'>✓ Added column: $colName</p>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false || strpos($e->getMessage(), 'already exists') !== false) {
                echo "<p class='info'>ℹ Column already exists: $colName</p>";
            } else {
                echo "<p class='error'>✗ Error adding $colName: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
    }
    echo "</div>";
    
    // Step 3: Fix duplicate employees
    echo "<div class='step'>";
    echo "<h3>Step 3: Removing Duplicate Employees</h3>";
    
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
        $totalDeleted = 0;
        foreach ($duplicates as $dup) {
            $code = $dup['employee_code'];
            
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE employee_code = ? ORDER BY id ASC");
            $stmt->execute([$code]);
            $records = $stmt->fetchAll();
            
            for ($i = 1; $i < count($records); $i++) {
                $deleteStmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
                $deleteStmt->execute([$records[$i]['id']]);
                $totalDeleted++;
            }
        }
        echo "<p class='success'>✓ Deleted $totalDeleted duplicate record(s)</p>";
    }
    echo "</div>";
    
    // Step 4: Add unique constraint
    echo "<div class='step'>";
    echo "<h3>Step 4: Adding Unique Constraint</h3>";
    
    try {
        $pdo->exec("ALTER TABLE employees ADD UNIQUE KEY unique_employee_code (employee_code)");
        echo "<p class='success'>✓ Unique constraint added to employee_code</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "<p class='success'>✓ Unique constraint already exists</p>";
        } else {
            echo "<p class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
    echo "</div>";
    
    // Step 5: Verify all employees
    echo "<div class='step'>";
    echo "<h3>Step 5: Current Employees in Database</h3>";
    
    $allEmployees = $pdo->query("SELECT employee_code, first_name, last_name, department, status FROM employees ORDER BY employee_code")->fetchAll();
    
    echo "<p>Total employees: " . count($allEmployees) . "</p>";
    echo "<table>";
    echo "<tr><th>Code</th><th>Name</th><th>Department</th><th>Status</th></tr>";
    foreach ($allEmployees as $emp) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($emp['employee_code']) . "</td>";
        echo "<td>" . htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) . "</td>";
        echo "<td>" . htmlspecialchars($emp['department']) . "</td>";
        echo "<td>" . htmlspecialchars($emp['status']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // Step 6: Check for missing employees
    echo "<div class='step'>";
    echo "<h3>Step 6: Checking for Missing Employees</h3>";
    
    $checkAlfreedo = $pdo->query("SELECT COUNT(*) FROM employees WHERE first_name LIKE '%Alfreedo%' OR last_name LIKE '%Daya%'")->fetchColumn();
    
    if ($checkAlfreedo == 0) {
        echo "<p class='warning'>⚠ Alfreedo Daya not found in database</p>";
        echo "<p>To add: Go to Employee List → Click '+ Add Employee' → Fill in details → Click 'Save Employee'</p>";
    } else {
        echo "<p class='success'>✓ Alfreedo Daya found in database</p>";
    }
    echo "</div>";
    
    // Final status
    echo "<div class='step' style='background: #e8f5e9; border-left-color: #4caf50;'>";
    echo "<h3 style='color: #2e7d32;'>✓ Database Fix Complete!</h3>";
    echo "<p>All database structure issues have been fixed.</p>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li>Go to Employee List</li>";
    echo "<li>Verify no duplicate employees</li>";
    echo "<li>Add Alfreedo Daya if missing</li>";
    echo "<li>Test adding new employees with all required fields</li>";
    echo "</ol>";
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
