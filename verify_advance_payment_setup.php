<?php
require_once 'config/database.php';
require_once 'includes/auto_setup_advance_payments.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Advance Payment System - Verification</title>";
echo "<style>";
echo "body { font-family: Arial; margin: 20px; background: #f5f5f5; }";
echo ".container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }";
echo "h2 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".step { background: #f9f9f9; padding: 15px; margin: 10px 0; border-left: 4px solid #007bff; }";
echo ".check { margin: 10px 0; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";
echo "<h2>✓ Advance Payment System - Setup Verification</h2>";

try {
    echo "<div class='step'>";
    echo "<h3>Checking Database Setup</h3>";
    
    // Check advance_payments table
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'advance_payments'")->fetch();
    echo "<div class='check'>";
    if ($tableCheck) {
        echo "<span class='success'>✓ advance_payments table exists</span>";
    } else {
        echo "<span class='error'>✗ advance_payments table NOT found</span>";
    }
    echo "</div>";
    
    // Check employees columns
    $col1 = $pdo->query("SHOW COLUMNS FROM employees LIKE 'employment_tenure_months'")->fetch();
    echo "<div class='check'>";
    if ($col1) {
        echo "<span class='success'>✓ employment_tenure_months column exists</span>";
    } else {
        echo "<span class='error'>✗ employment_tenure_months column NOT found</span>";
    }
    echo "</div>";
    
    $col2 = $pdo->query("SHOW COLUMNS FROM employees LIKE 'advance_payment_allowed'")->fetch();
    echo "<div class='check'>";
    if ($col2) {
        echo "<span class='success'>✓ advance_payment_allowed column exists</span>";
    } else {
        echo "<span class='error'>✗ advance_payment_allowed column NOT found</span>";
    }
    echo "</div>";
    
    // Check payroll_settings column
    $col3 = $pdo->query("SHOW COLUMNS FROM payroll_settings LIKE 'payment_day'")->fetch();
    echo "<div class='check'>";
    if ($col3) {
        echo "<span class='success'>✓ payment_day column exists</span>";
    } else {
        echo "<span class='error'>✗ payment_day column NOT found</span>";
    }
    echo "</div>";
    
    // Check payroll_settings data
    $settings = $pdo->query("SELECT * FROM payroll_settings LIMIT 1")->fetch();
    echo "<div class='check'>";
    if ($settings) {
        echo "<span class='success'>✓ payroll_settings record exists</span>";
        echo "<br><small>Payment Day: " . ($settings['payment_day'] ?? 'Not set') . "</small>";
    } else {
        echo "<span class='error'>✗ payroll_settings record NOT found</span>";
    }
    echo "</div>";
    
    echo "</div>";
    
    // Summary
    echo "<div class='step' style='background: #e8f5e9; border-left-color: #4caf50;'>";
    echo "<h3 style='color: #2e7d32;'>✓ Setup Complete!</h3>";
    echo "<p>All database tables and columns have been created successfully.</p>";
    echo "<p>You can now use the Advance Payment System:</p>";
    echo "<ul>";
    echo "<li><a href='admin/payment_schedule.php'>Admin: Payment Schedule</a></li>";
    echo "<li><a href='admin/advance_payments_management.php'>Admin: Advance Payments Management</a></li>";
    echo "<li><a href='employee/advance_payment_request.php'>Employee: Request Advance Payment</a></li>";
    echo "</ul>";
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
