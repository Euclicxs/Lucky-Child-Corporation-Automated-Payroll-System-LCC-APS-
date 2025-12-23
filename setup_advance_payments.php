<?php
require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Setup Advance Payments</title>";
echo "<style>";
echo "body { font-family: Arial; margin: 20px; background: #f5f5f5; }";
echo ".container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }";
echo "h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".step { background: #f9f9f9; padding: 15px; margin: 10px 0; border-left: 4px solid #007bff; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";
echo "<h2>Advance Payments System Setup</h2>";

try {
    // Step 1: Create advance_payments table
    echo "<div class='step'>";
    echo "<h3>Step 1: Creating advance_payments table</h3>";
    
    $createTable = "
    CREATE TABLE IF NOT EXISTS advance_payments (
        id INT PRIMARY KEY AUTO_INCREMENT,
        employee_id INT NOT NULL,
        amount DECIMAL(10, 2) NOT NULL,
        reason VARCHAR(255),
        status ENUM('Pending', 'Approved', 'Rejected', 'Deducted') DEFAULT 'Pending',
        admin_approval BOOLEAN DEFAULT FALSE,
        admin_notes TEXT,
        requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        approved_at TIMESTAMP NULL,
        deducted_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
        INDEX idx_employee (employee_id),
        INDEX idx_status (status),
        INDEX idx_requested_at (requested_at)
    )
    ";
    
    $pdo->exec($createTable);
    echo "<p class='success'>✓ advance_payments table created successfully</p>";
    echo "</div>";
    
    // Step 2: Add employment_tenure_months column to employees table
    echo "<div class='step'>";
    echo "<h3>Step 2: Adding employment_tenure_months to employees table</h3>";
    
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN employment_tenure_months INT DEFAULT 0");
        echo "<p class='success'>✓ employment_tenure_months column added</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "<p class='success'>✓ employment_tenure_months column already exists</p>";
        } else {
            throw $e;
        }
    }
    echo "</div>";
    
    // Step 3: Add advance_payment_allowed column to employees table
    echo "<div class='step'>";
    echo "<h3>Step 3: Adding advance_payment_allowed to employees table</h3>";
    
    try {
        $pdo->exec("ALTER TABLE employees ADD COLUMN advance_payment_allowed BOOLEAN DEFAULT FALSE");
        echo "<p class='success'>✓ advance_payment_allowed column added</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "<p class='success'>✓ advance_payment_allowed column already exists</p>";
        } else {
            throw $e;
        }
    }
    echo "</div>";
    
    // Step 4: Add payment_day column to payroll_settings
    echo "<div class='step'>";
    echo "<h3>Step 4: Adding payment_day to payroll_settings</h3>";
    
    try {
        $pdo->exec("ALTER TABLE payroll_settings ADD COLUMN payment_day INT DEFAULT 6");
        echo "<p class='success'>✓ payment_day column added (default: 6th day of week)</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "<p class='success'>✓ payment_day column already exists</p>";
        } else {
            throw $e;
        }
    }
    echo "</div>";
    
    // Step 5: Verify tables
    echo "<div class='step'>";
    echo "<h3>Step 5: Verifying setup</h3>";
    
    $tables = $pdo->query("SHOW TABLES LIKE 'advance_payments'")->fetchAll();
    if (!empty($tables)) {
        echo "<p class='success'>✓ advance_payments table verified</p>";
    }
    
    $columns = $pdo->query("SHOW COLUMNS FROM employees LIKE 'employment_tenure_months'")->fetchAll();
    if (!empty($columns)) {
        echo "<p class='success'>✓ employment_tenure_months column verified</p>";
    }
    
    $columns = $pdo->query("SHOW COLUMNS FROM employees LIKE 'advance_payment_allowed'")->fetchAll();
    if (!empty($columns)) {
        echo "<p class='success'>✓ advance_payment_allowed column verified</p>";
    }
    
    echo "</div>";
    
    // Final status
    echo "<div class='step' style='background: #e8f5e9; border-left-color: #4caf50;'>";
    echo "<h3 style='color: #2e7d32;'>✓ Setup Complete!</h3>";
    echo "<p>Advance payments system is ready to use.</p>";
    echo "<p><a href='admin/dashboard.php' style='color: #007bff; text-decoration: none;'>Go to Dashboard →</a></p>";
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
