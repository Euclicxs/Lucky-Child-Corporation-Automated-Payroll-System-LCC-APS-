<?php
require_once 'config/database.php';

echo "<!DOCTYPE html><html><head><title>Cleanup Duplicates</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body class='p-4'>";
echo "<div class='container'>";
echo "<h2 class='mb-4'><i class='fas fa-broom'></i> Duplicate Records Cleanup</h2>";

// ========== EMPLOYEES DUPLICATES ==========
echo "<div class='card mb-4'><div class='card-header bg-primary text-white'><h5 class='mb-0'>Employee Duplicates</h5></div><div class='card-body'>";

$empDups = $pdo->query("
    SELECT employee_code, COUNT(*) as count, GROUP_CONCAT(id ORDER BY id) as ids
    FROM employees
    GROUP BY employee_code
    HAVING count > 1
")->fetchAll();

if (empty($empDups)) {
    echo "<p class='text-success mb-0'>✓ No duplicate employees found!</p>";
} else {
    echo "<p class='text-danger'>Found " . count($empDups) . " duplicate employee code(s):</p>";
    
    foreach ($empDups as $dup) {
        echo "<div class='alert alert-warning'>";
        echo "<strong>Employee Code:</strong> " . htmlspecialchars($dup['employee_code']) . " has " . $dup['count'] . " records<br>";
        
        $ids = explode(',', $dup['ids']);
        $keepId = $ids[0]; // Keep the first (oldest) record
        $deleteIds = array_slice($ids, 1);
        
        // Get names for display
        $names = $pdo->prepare("SELECT id, first_name, last_name, created_at FROM employees WHERE id IN (" . $dup['ids'] . ") ORDER BY id");
        $names->execute();
        $empRecords = $names->fetchAll();
        
        foreach ($empRecords as $rec) {
            $status = ($rec['id'] == $keepId) ? "<span class='badge bg-success'>KEEP</span>" : "<span class='badge bg-danger'>DELETE</span>";
            echo "ID {$rec['id']}: {$rec['first_name']} {$rec['last_name']} (Created: {$rec['created_at']}) $status<br>";
        }
        
        // Delete duplicates (update related records first)
        foreach ($deleteIds as $deleteId) {
            // Update attendance records to point to the kept employee
            $pdo->prepare("UPDATE attendance SET employee_id = ? WHERE employee_id = ?")->execute([$keepId, $deleteId]);
            // Update payroll records
            $pdo->prepare("UPDATE payroll SET employee_id = ? WHERE employee_id = ?")->execute([$keepId, $deleteId]);
            // Update leave requests
            $pdo->prepare("UPDATE leave_requests SET employee_id = ? WHERE employee_id = ?")->execute([$keepId, $deleteId]);
            // Delete duplicate user account
            $empCode = $dup['employee_code'];
            // Now delete the duplicate employee
            $pdo->prepare("DELETE FROM employees WHERE id = ?")->execute([$deleteId]);
            echo "<span class='text-success'>→ Deleted employee ID $deleteId, kept ID $keepId</span><br>";
        }
        echo "</div>";
    }
}
echo "</div></div>";

// ========== ATTENDANCE DUPLICATES ==========
echo "<div class='card mb-4'><div class='card-header bg-info text-white'><h5 class='mb-0'>Attendance Duplicates</h5></div><div class='card-body'>";

$attDups = $pdo->query("
    SELECT employee_id, date, COUNT(*) as count, GROUP_CONCAT(id ORDER BY id) as ids
    FROM attendance
    GROUP BY employee_id, date
    HAVING count > 1
")->fetchAll();

if (empty($attDups)) {
    echo "<p class='text-success mb-0'>✓ No duplicate attendance records found!</p>";
} else {
    echo "<p class='text-danger'>Found " . count($attDups) . " duplicate attendance record(s):</p>";
    
    foreach ($attDups as $dup) {
        echo "<div class='alert alert-warning'>";
        
        // Get employee name
        $emp = $pdo->prepare("SELECT employee_code, first_name, last_name FROM employees WHERE id = ?");
        $emp->execute([$dup['employee_id']]);
        $empInfo = $emp->fetch();
        
        echo "<strong>Employee:</strong> " . ($empInfo ? htmlspecialchars($empInfo['employee_code'] . ' - ' . $empInfo['first_name'] . ' ' . $empInfo['last_name']) : 'Unknown') . "<br>";
        echo "<strong>Date:</strong> " . $dup['date'] . " has " . $dup['count'] . " records<br>";
        
        $ids = explode(',', $dup['ids']);
        $keepId = $ids[0];
        $deleteIds = array_slice($ids, 1);
        
        foreach ($deleteIds as $deleteId) {
            $pdo->prepare("DELETE FROM attendance WHERE id = ?")->execute([$deleteId]);
            echo "<span class='text-success'>→ Deleted attendance ID $deleteId, kept ID $keepId</span><br>";
        }
        echo "</div>";
    }
}
echo "</div></div>";

// ========== USER DUPLICATES ==========
echo "<div class='card mb-4'><div class='card-header bg-warning'><h5 class='mb-0'>User Account Duplicates</h5></div><div class='card-body'>";

$userDups = $pdo->query("
    SELECT employee_code, COUNT(*) as count, GROUP_CONCAT(id ORDER BY id) as ids
    FROM users
    WHERE employee_code IS NOT NULL AND employee_code != ''
    GROUP BY employee_code
    HAVING count > 1
")->fetchAll();

if (empty($userDups)) {
    echo "<p class='text-success mb-0'>✓ No duplicate user accounts found!</p>";
} else {
    echo "<p class='text-danger'>Found " . count($userDups) . " duplicate user account(s):</p>";
    
    foreach ($userDups as $dup) {
        $ids = explode(',', $dup['ids']);
        $keepId = $ids[0];
        $deleteIds = array_slice($ids, 1);
        
        echo "<div class='alert alert-warning'>";
        echo "<strong>Employee Code:</strong> " . htmlspecialchars($dup['employee_code']) . "<br>";
        
        foreach ($deleteIds as $deleteId) {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$deleteId]);
            echo "<span class='text-success'>→ Deleted user ID $deleteId, kept ID $keepId</span><br>";
        }
        echo "</div>";
    }
}
echo "</div></div>";

echo "<div class='alert alert-success'><strong>Cleanup Complete!</strong></div>";
echo "<a href='admin/employees.php' class='btn btn-primary me-2'>Go to Employees</a>";
echo "<a href='admin/attendance.php' class='btn btn-info'>Go to Attendance</a>";
echo "</div></body></html>";
?>
