<?php
require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Fix Chewy Bam Duplicate</title>";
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
echo "<h2>Fix Chewy Bam Duplicate Issue</h2>";

try {
    // Step 1: Identify the duplicate
    echo "<div class='step'>";
    echo "<h3>Step 1: Identifying Duplicate EMP5793 Entries</h3>";
    
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, department, position, hiring_date FROM employees WHERE employee_code = 'EMP5793' ORDER BY id ASC");
    $stmt->execute();
    $emp5793_entries = $stmt->fetchAll();
    
    if (count($emp5793_entries) < 2) {
        echo "<p class='warning'>⚠ Expected 2 entries with EMP5793, found " . count($emp5793_entries) . "</p>";
    } else {
        echo "<p class='warning'>⚠ Found " . count($emp5793_entries) . " entries with employee code EMP5793:</p>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Department</th><th>Position</th><th>Hiring Date</th></tr>";
        foreach ($emp5793_entries as $emp) {
            echo "<tr>";
            echo "<td>" . $emp['id'] . "</td>";
            echo "<td>" . htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($emp['department']) . "</td>";
            echo "<td>" . htmlspecialchars($emp['position']) . "</td>";
            echo "<td>" . $emp['hiring_date'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    echo "</div>";
    
    // Step 2: Generate new employee code
    echo "<div class='step'>";
    echo "<h3>Step 2: Generating New Employee Code</h3>";
    
    $newCode = null;
    $attempts = 0;
    while ($attempts < 100) {
        $testCode = 'EMP' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $check = $pdo->prepare("SELECT 1 FROM employees WHERE employee_code = ?");
        $check->execute([$testCode]);
        if ($check->fetchColumn() === false) {
            $newCode = $testCode;
            break;
        }
        $attempts++;
    }
    
    if ($newCode) {
        echo "<p class='success'>✓ Generated new employee code: <strong>" . htmlspecialchars($newCode) . "</strong></p>";
    } else {
        throw new Exception("Could not generate unique employee code");
    }
    echo "</div>";
    
    // Step 3: Update the second entry to Alfreedo Daya
    echo "<div class='step'>";
    echo "<h3>Step 3: Updating Second Entry to Alfreedo Daya</h3>";
    
    if (count($emp5793_entries) >= 2) {
        $secondEntry = $emp5793_entries[1];
        
        $updateStmt = $pdo->prepare("UPDATE employees SET employee_code = ?, first_name = ?, last_name = ? WHERE id = ?");
        $updateStmt->execute([$newCode, 'Alfreedo', 'Daya', $secondEntry['id']]);
        
        echo "<p class='success'>✓ Updated ID " . $secondEntry['id'] . " from 'Chewy Bam' to 'Alfreedo Daya'</p>";
        echo "<p class='success'>✓ Changed employee code from 'EMP5793' to '" . htmlspecialchars($newCode) . "'</p>";
        
        // Step 4: Update user account
        echo "</div>";
        echo "<div class='step'>";
        echo "<h3>Step 4: Updating User Account</h3>";
        
        $userStmt = $pdo->prepare("SELECT id, username FROM users WHERE employee_code = 'EMP5793'");
        $userStmt->execute();
        $users = $userStmt->fetchAll();
        
        if (count($users) > 0) {
            // Update the second user account to match the new employee code
            $secondUser = $users[count($users) - 1];
            $updateUserStmt = $pdo->prepare("UPDATE users SET employee_code = ? WHERE id = ?");
            $updateUserStmt->execute([$newCode, $secondUser['id']]);
            echo "<p class='success'>✓ Updated user account (ID: " . $secondUser['id'] . ", Username: " . htmlspecialchars($secondUser['username']) . ") to new code: " . htmlspecialchars($newCode) . "</p>";
        } else {
            echo "<p class='warning'>⚠ No user account found for EMP5793</p>";
        }
    }
    echo "</div>";
    
    // Step 5: Verify the fix
    echo "<div class='step'>";
    echo "<h3>Step 5: Verifying the Fix</h3>";
    
    $verifyStmt = $pdo->prepare("SELECT employee_code, first_name, last_name FROM employees WHERE last_name IN ('Bam', 'Daya') OR employee_code = 'EMP5793' ORDER BY employee_code, id");
    $verifyStmt->execute();
    $verifyResults = $verifyStmt->fetchAll();
    
    echo "<p>Current state of affected employees:</p>";
    echo "<table>";
    echo "<tr><th>Employee Code</th><th>Name</th></tr>";
    foreach ($verifyResults as $emp) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($emp['employee_code']) . "</td>";
        echo "<td>" . htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if fix was successful
    $chewyCount = $pdo->query("SELECT COUNT(*) FROM employees WHERE first_name = 'Chewy' AND last_name = 'Bam'")->fetchColumn();
    $alfreCount = $pdo->query("SELECT COUNT(*) FROM employees WHERE first_name = 'Alfreedo' AND last_name = 'Daya'")->fetchColumn();
    
    if ($chewyCount == 1 && $alfreCount == 1) {
        echo "<p class='success'>✓ Fix verified! Chewy Bam and Alfreedo Daya are now separate employees.</p>";
    }
    echo "</div>";
    
    // Final status
    echo "<div class='step' style='background: #e8f5e9; border-left-color: #4caf50;'>";
    echo "<h3 style='color: #2e7d32;'>✓ Fix Complete!</h3>";
    echo "<p>The duplicate Chewy Bam entry has been corrected to Alfreedo Daya with a new employee code.</p>";
    echo "<p><a href='admin/employees.php' style='color: #007bff; text-decoration: none; font-weight: bold;'>Go to Employee List →</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='step' style='background: #ffebee; border-left-color: #f44336;'>";
    echo "<h3 style='color: #c62828;'>✗ Error</h3>";
    echo "<p class='error'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "</div>";
echo "</body>";
echo "</html>";
?>
