    <?php
/**
 * Migration script to add half-day support to attendance system
 * This adds the ability to track and calculate half-day deductions
 */
require_once 'config/database.php';

$messages = [];

try {
    // Add half_day column to attendance table if it doesn't exist
    $pdo->exec("ALTER TABLE attendance ADD COLUMN half_day TINYINT(1) DEFAULT 0 AFTER overtime_hours");
    $messages[] = "✓ half_day column added to attendance table!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false || strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ half_day column already exists!";
    } else {
        $messages[] = "Error adding half_day column: " . $e->getMessage();
    }
}

try {
    // Add hours_worked column to track actual hours for pro-rata calculation
    $pdo->exec("ALTER TABLE attendance ADD COLUMN hours_worked DECIMAL(5,2) DEFAULT NULL AFTER half_day");
    $messages[] = "✓ hours_worked column added to attendance table!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false || strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ hours_worked column already exists!";
    } else {
        $messages[] = "Error adding hours_worked column: " . $e->getMessage();
    }
}

try {
    // Create payroll_records table to store calculated payroll details
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payroll_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            period_start DATE NOT NULL,
            period_end DATE NOT NULL,
            department VARCHAR(50),
            days_worked DECIMAL(5,2),
            half_days INT DEFAULT 0,
            basic_pay DECIMAL(10,2),
            allowance DECIMAL(10,2),
            overtime_pay DECIMAL(10,2),
            deductions DECIMAL(10,2),
            gross_pay DECIMAL(10,2),
            net_pay DECIMAL(10,2),
            status ENUM('Draft', 'Processed', 'Paid') DEFAULT 'Draft',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
            INDEX idx_employee_period (employee_id, period_start, period_end),
            INDEX idx_status (status)
        )
    ");
    $messages[] = "✓ payroll_records table created successfully!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ payroll_records table already exists!";
    } else {
        $messages[] = "Error creating payroll_records table: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Half-Day Support Migration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5>Half-Day Support Migration</h5>
            </div>
            <div class="card-body">
                <?php foreach ($messages as $msg): ?>
                    <p><?= $msg ?></p>
                <?php endforeach; ?>
                <hr>
                <p><strong>Migration complete!</strong> The system now supports half-day tracking and pro-rata calculations.</p>
                <a href="admin/attendance.php" class="btn btn-primary">Go to Attendance</a>
            </div>
        </div>
    </div>
</body>
</html>
