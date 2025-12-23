<?php
require_once 'config/database.php';

echo "<h2>Absence Types Test</h2>";
echo "<hr>";

// Check table structure
echo "<h3>1. Table Structure</h3>";
$result = $pdo->query("SHOW COLUMNS FROM leave_requests");
$columns = $result->fetchAll();
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
foreach ($columns as $col) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
    echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
    echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
    echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
    echo "<td>" . htmlspecialchars($col['Default']) . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr>";

// Check existing records
echo "<h3>2. Existing Absence Requests</h3>";
$result = $pdo->query("SELECT id, employee_id, leave_type, start_date, end_date, status FROM leave_requests ORDER BY created_at DESC LIMIT 10");
$records = $result->fetchAll();

if (empty($records)) {
    echo "<p style='color: orange;'>No absence requests found in database.</p>";
} else {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Employee ID</th><th>Leave Type</th><th>Start Date</th><th>End Date</th><th>Status</th></tr>";
    foreach ($records as $rec) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($rec['id']) . "</td>";
        echo "<td>" . htmlspecialchars($rec['employee_id']) . "</td>";
        echo "<td>" . htmlspecialchars($rec['leave_type']) . "</td>";
        echo "<td>" . htmlspecialchars($rec['start_date']) . "</td>";
        echo "<td>" . htmlspecialchars($rec['end_date']) . "</td>";
        echo "<td>" . htmlspecialchars($rec['status']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<hr>";

// Check distinct types
echo "<h3>3. Distinct Absence Types</h3>";
$result = $pdo->query("SELECT DISTINCT leave_type FROM leave_requests ORDER BY leave_type");
$types = $result->fetchAll();

if (empty($types)) {
    echo "<p style='color: orange;'>No distinct types found.</p>";
} else {
    echo "<ul>";
    foreach ($types as $type) {
        echo "<li>" . htmlspecialchars($type['leave_type']) . "</li>";
    }
    echo "</ul>";
}

echo "<hr>";

// Test form submission
echo "<h3>4. Test Form Submission</h3>";
echo "<form method='POST'>";
echo "<label>Test Absence Type:</label><br>";
echo "<select name='test_type'>";
echo "<option value='Sick Leave (Medical/Health)'>Sick Leave (Medical/Health)</option>";
echo "<option value='Medical Appointment'>Medical Appointment</option>";
echo "<option value='Family Emergency'>Family Emergency</option>";
echo "<option value='Personal Matter'>Personal Matter</option>";
echo "<option value='Bereavement Leave'>Bereavement Leave</option>";
echo "<option value='Scheduled Day Off'>Scheduled Day Off</option>";
echo "<option value='Other'>Other</option>";
echo "</select><br><br>";
echo "<button type='submit' name='test_submit'>Test Insert</button>";
echo "</form>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_submit'])) {
    try {
        // Get first employee
        $empResult = $pdo->query("SELECT id FROM employees LIMIT 1");
        $emp = $empResult->fetch();
        
        if ($emp) {
            $stmt = $pdo->prepare("
                INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, reason, status)
                VALUES (?, ?, ?, ?, ?, 'Pending')
            ");
            $stmt->execute([
                $emp['id'],
                $_POST['test_type'],
                date('Y-m-d'),
                date('Y-m-d', strtotime('+1 day')),
                'Test record'
            ]);
            echo "<p style='color: green;'><strong>✓ Test record inserted successfully!</strong></p>";
            echo "<p>Type: " . htmlspecialchars($_POST['test_type']) . "</p>";
        } else {
            echo "<p style='color: red;'>No employees found in database.</p>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

?>
