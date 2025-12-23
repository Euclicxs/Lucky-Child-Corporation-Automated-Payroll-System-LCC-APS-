<?php
require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Add Full-Time Employment Tracking</title>";
echo "<style>";
echo "body { font-family: Arial; margin: 20px; background: #f5f5f5; }";
echo ".container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }";
echo "h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }";
echo "h3 { color: #555; margin-top: 20px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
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
echo "<h2>Full-Time Employment Tracking Setup</h2>";

try {
    // Step 1: Add employment_type column
    echo "<div class='step'>";
    echo "<h3>Step 1: Adding Employment Type Column</h3>";
    
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN employment_type VARCHAR(50) DEFAULT 'Full-Time' AFTER status");
        echo "<p class='success'>✓ Added employment_type column</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "<p class='info'>ℹ employment_type column already exists</p>";
        } else {
            throw $e;
        }
    }
    echo "</div>";
    
    // Step 2: Add contract_start_date column
    echo "<div class='step'>";
    echo "<h3>Step 2: Adding Contract Start Date Column</h3>";
    
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN contract_start_date DATE AFTER employment_type");
        echo "<p class='success'>✓ Added contract_start_date column</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "<p class='info'>ℹ contract_start_date column already exists</p>";
        } else {
            throw $e;
        }
    }
    echo "</div>";
    
    // Step 3: Add contract_end_date column (for future use)
    echo "<div class='step'>";
    echo "<h3>Step 3: Adding Contract End Date Column</h3>";
    
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN contract_end_date DATE AFTER contract_start_date");
        echo "<p class='success'>✓ Added contract_end_date column</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "<p class='info'>ℹ contract_end_date column already exists</p>";
        } else {
            throw $e;
        }
    }
    echo "</div>";
    
    // Step 4: Add contract_terms column
    echo "<div class='step'>";
    echo "<h3>Step 4: Adding Contract Terms Column</h3>";
    
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN contract_terms TEXT AFTER contract_end_date");
        echo "<p class='success'>✓ Added contract_terms column</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "<p class='info'>ℹ contract_terms column already exists</p>";
        } else {
            throw $e;
        }
    }
    echo "</div>";
    
    // Step 5: Update all existing employees to Full-Time
    echo "<div class='step'>";
    echo "<h3>Step 5: Setting All Employees as Full-Time</h3>";
    
    $result = $pdo->query("UPDATE employees SET employment_type = 'Full-Time' WHERE employment_type IS NULL OR employment_type = ''");
    $updated = $result->rowCount();
    echo "<p class='success'>✓ Updated $updated employees to Full-Time status</p>";
    echo "</div>";
    
    // Step 6: Verify table structure
    echo "<div class='step'>";
    echo "<h3>Step 6: Verifying Updated Table Structure</h3>";
    
    $result = $pdo->query("SHOW COLUMNS FROM employees");
    $columns = $result->fetchAll();
    
    echo "<p>Current columns in employees table:</p>";
    echo "<table>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        $highlight = in_array($col['Field'], ['employment_type', 'contract_start_date', 'contract_end_date', 'contract_terms']) ? 'style="background: #e8f5e9;"' : '';
        echo "<tr $highlight>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // Step 7: Show employee summary
    echo "<div class='step'>";
    echo "<h3>Step 7: Employee Employment Status Summary</h3>";
    
    $result = $pdo->query("
        SELECT 
            employment_type,
            COUNT(*) as count
        FROM employees
        GROUP BY employment_type
    ");
    $summary = $result->fetchAll();
    
    echo "<table>";
    echo "<tr><th>Employment Type</th><th>Count</th></tr>";
    foreach ($summary as $row) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['employment_type']) . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // Step 8: Show all employees with employment info
    echo "<div class='step'>";
    echo "<h3>Step 8: All Employees with Employment Information</h3>";
    
    $result = $pdo->query("
        SELECT 
            employee_code,
            first_name,
            last_name,
            department,
            employment_type,
            contract_start_date,
            contract_end_date,
            status
        FROM employees
        ORDER BY employee_code
    ");
    $employees = $result->fetchAll();
    
    echo "<p>Total employees: " . count($employees) . "</p>";
    echo "<table>";
    echo "<tr><th>Code</th><th>Name</th><th>Department</th><th>Employment Type</th><th>Contract Start</th><th>Contract End</th><th>Status</th></tr>";
    foreach ($employees as $emp) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($emp['employee_code']) . "</td>";
        echo "<td>" . htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) . "</td>";
        echo "<td>" . htmlspecialchars($emp['department']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($emp['employment_type']) . "</strong></td>";
        echo "<td>" . ($emp['contract_start_date'] ? date('M d, Y', strtotime($emp['contract_start_date'])) : '-') . "</td>";
        echo "<td>" . ($emp['contract_end_date'] ? date('M d, Y', strtotime($emp['contract_end_date'])) : '-') . "</td>";
        echo "<td>" . htmlspecialchars($emp['status']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // Final status
    echo "<div class='step' style='background: #e8f5e9; border-left-color: #4caf50;'>";
    echo "<h3 style='color: #2e7d32;'>✓ Full-Time Employment Tracking Setup Complete!</h3>";
    echo "<p><strong>What was added:</strong></p>";
    echo "<ul>";
    echo "<li>employment_type - Tracks employment classification (Full-Time, Part-Time, Contractual)</li>";
    echo "<li>contract_start_date - Date employee contract began</li>";
    echo "<li>contract_end_date - Date contract ends (if applicable)</li>";
    echo "<li>contract_terms - Additional contract terms/notes</li>";
    echo "</ul>";
    echo "<p><strong>Current Status:</strong></p>";
    echo "<ul>";
    echo "<li>All " . count($employees) . " employees are marked as Full-Time</li>";
    echo "<li>Ready for payroll compliance tracking</li>";
    echo "<li>Can be updated in employee form</li>";
    echo "</ul>";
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
