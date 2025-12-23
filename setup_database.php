<?php
require_once 'config/database.php';

$messages = [];

try {
    // Remove duplicate employees (keep the first one for each employee_code)
    $pdo->exec("
        DELETE e1 FROM employees e1
        WHERE e1.id NOT IN (
            SELECT MIN(id) FROM employees
            GROUP BY employee_code
        )
    ");
    $messages[] = "✓ Duplicate employees removed!";
} catch (PDOException $e) {
    $messages[] = "Note: " . $e->getMessage();
}

try {
    // Add unique constraint on employee_code to prevent future duplicates
    $pdo->exec("ALTER TABLE employees ADD UNIQUE KEY unique_employee_code (employee_code)");
    $messages[] = "✓ Unique constraint added to employee_code!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate key') !== false || strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ Unique constraint already exists on employee_code!";
    } else {
        $messages[] = "Note: " . $e->getMessage();
    }
}

try {
    // Add photo_path column if it doesn't exist
    $pdo->exec("ALTER TABLE employees ADD COLUMN photo_path VARCHAR(255) AFTER position");
    $messages[] = "✓ photo_path column added successfully!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false || strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ photo_path column already exists!";
    } else {
        $messages[] = "Error adding photo_path: " . $e->getMessage();
    }
}

try {
    // Add face_encoding column if it doesn't exist
    $pdo->exec("ALTER TABLE employees ADD COLUMN face_encoding LONGTEXT AFTER photo_path");
    $messages[] = "✓ face_encoding column added successfully!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false || strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ face_encoding column already exists!";
    } else {
        $messages[] = "Error adding face_encoding: " . $e->getMessage();
    }
}

try {
    // Create leave_requests table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS leave_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            leave_type VARCHAR(100) NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            reason TEXT,
            status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
            admin_notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        )
    ");
    $messages[] = "✓ leave_requests table created successfully!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ leave_requests table already exists!";
    } else {
        $messages[] = "Error creating leave_requests table: " . $e->getMessage();
    }
}

try {
    // Convert leave_type column from ENUM to VARCHAR if needed
    $pdo->exec("ALTER TABLE leave_requests MODIFY leave_type VARCHAR(100) NOT NULL");
    $messages[] = "✓ leave_type column converted to VARCHAR!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'already') !== false || strpos($e->getMessage(), 'Duplicate') !== false) {
        $messages[] = "✓ leave_type column already supports all absence types!";
    } else {
        $messages[] = "Note: " . $e->getMessage();
    }
}

try {
    // First, drop existing unique constraint if it exists
    $pdo->exec("ALTER TABLE attendance DROP INDEX IF EXISTS unique_employee_date");
    $messages[] = "✓ Removed old unique constraint (if existed)";
} catch (PDOException $e) {
    // Constraint might not exist, that's fine
}

try {
    // Remove ALL duplicate attendance records (keep the first one for each employee-date combination)
    $pdo->exec("
        DELETE a1 FROM attendance a1
        WHERE a1.id NOT IN (
            SELECT MIN(id) FROM attendance
            GROUP BY employee_id, date
        )
    ");
    $messages[] = "✓ All duplicate attendance records removed!";
} catch (PDOException $e) {
    $messages[] = "Note: " . $e->getMessage();
}

try {
    // Add unique constraint to attendance table to prevent future duplicates
    $pdo->exec("ALTER TABLE attendance ADD UNIQUE KEY unique_employee_date (employee_id, date)");
    $messages[] = "✓ Unique constraint added to attendance table!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate key') !== false || strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ Unique constraint already exists on attendance table!";
    } else {
        $messages[] = "Note: " . $e->getMessage();
    }
}

try {
    // Set default status for employees with NULL status
    $pdo->exec("UPDATE employees SET status = 'Active' WHERE status IS NULL OR status = ''");
    $messages[] = "✓ Default status set for employees!";
} catch (PDOException $e) {
    $messages[] = "Note: " . $e->getMessage();
}

try {
    // Create payroll_settings table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payroll_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            rate_per_box DECIMAL(10, 2) DEFAULT 22.00,
            overtime_multiplier DECIMAL(3, 1) DEFAULT 1.5,
            payout_cycle_days INT DEFAULT 3,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    $messages[] = "✓ payroll_settings table created successfully!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ payroll_settings table already exists!";
    } else {
        $messages[] = "Error creating payroll_settings table: " . $e->getMessage();
    }
}

try {
    // Insert default payroll settings if table is empty
    $count = $pdo->query("SELECT COUNT(*) FROM payroll_settings")->fetchColumn();
    if ($count == 0) {
        $pdo->exec("INSERT INTO payroll_settings (rate_per_box, overtime_multiplier, payout_cycle_days) VALUES (22.00, 1.5, 3)");
        $messages[] = "✓ Default payroll settings inserted!";
    }
} catch (PDOException $e) {
    $messages[] = "Note: " . $e->getMessage();
}

try {
    // Create activity_logs table for audit trail
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            action VARCHAR(50) NOT NULL,
            details TEXT,
            ip_address VARCHAR(45),
            user_agent VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_user_id (user_id),
            INDEX idx_action (action),
            INDEX idx_created_at (created_at)
        )
    ");
    $messages[] = "✓ activity_logs table created successfully!";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'already exists') !== false) {
        $messages[] = "✓ activity_logs table already exists!";
    } else {
        $messages[] = "Note: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5>Database Setup</h5>
            </div>
            <div class="card-body">
                <?php foreach ($messages as $msg): ?>
                    <p><?= $msg ?></p>
                <?php endforeach; ?>
                <hr>
                <p><strong>Setup complete!</strong> You can now use the attendance system with face recognition.</p>
                <a href="admin/attendance.php" class="btn btn-primary">Go to Attendance</a>
            </div>
        </div>
    </div>
</body>
</html>

