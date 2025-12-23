<?php
/**
 * Auto-setup for Advance Payments System
 * This file is included in payment_schedule.php and advance_payments_management.php
 * It automatically creates tables and columns if they don't exist
 */

function setupAdvancePaymentSystem($pdo) {
    try {
        // Check if advance_payments table exists
        $tableCheck = $pdo->query("SHOW TABLES LIKE 'advance_payments'")->fetch();
        
        if (!$tableCheck) {
            // Create advance_payments table
            $pdo->exec("
                CREATE TABLE advance_payments (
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
            ");
        }
        
        // Check if employment_tenure_months column exists in employees table
        $columnCheck = $pdo->query("SHOW COLUMNS FROM employees LIKE 'employment_tenure_months'")->fetch();
        if (!$columnCheck) {
            $pdo->exec("ALTER TABLE employees ADD COLUMN employment_tenure_months INT DEFAULT 0");
        }
        
        // Check if advance_payment_allowed column exists in employees table
        $columnCheck = $pdo->query("SHOW COLUMNS FROM employees LIKE 'advance_payment_allowed'")->fetch();
        if (!$columnCheck) {
            $pdo->exec("ALTER TABLE employees ADD COLUMN advance_payment_allowed BOOLEAN DEFAULT FALSE");
        }
        
        // Check if payment_day column exists in payroll_settings table
        $columnCheck = $pdo->query("SHOW COLUMNS FROM payroll_settings LIKE 'payment_day'")->fetch();
        if (!$columnCheck) {
            $pdo->exec("ALTER TABLE payroll_settings ADD COLUMN payment_day INT DEFAULT 6");
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("Advance Payment Setup Error: " . $e->getMessage());
        return false;
    }
}

// Run setup if not already done
if (!isset($_SESSION['advance_payment_setup_done'])) {
    setupAdvancePaymentSystem($pdo);
    $_SESSION['advance_payment_setup_done'] = true;
}
?>
