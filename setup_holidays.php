<?php
require_once 'config/database.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Setup Philippine Holidays</title>";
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
echo "<h2>Philippine Holidays Setup</h2>";

try {
    // Step 1: Drop and recreate holidays table
    echo "<div class='step'>";
    echo "<h3>Step 1: Setting Up Holidays Table</h3>";
    
    try {
        $pdo->exec("DROP TABLE IF EXISTS holidays");
        echo "<p class='info'>ℹ Dropped existing holidays table (if any)</p>";
    } catch (PDOException $e) {
        // Table might not exist, that's fine
    }
    
    $pdo->exec("
        CREATE TABLE holidays (
            id INT AUTO_INCREMENT PRIMARY KEY,
            holiday_date DATE NOT NULL UNIQUE,
            holiday_name VARCHAR(255) NOT NULL,
            holiday_type ENUM('Regular', 'Special', 'National') DEFAULT 'Regular',
            is_active BOOLEAN DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_date (holiday_date),
            INDEX idx_active (is_active)
        )
    ");
    echo "<p class='success'>✓ Holidays table created successfully!</p>";
    echo "</div>";
    
    // Step 2: Insert Philippine holidays for 2025-2026
    echo "<div class='step'>";
    echo "<h3>Step 2: Inserting Philippine Holidays (2025-2026)</h3>";
    
    $holidays = [
        ['2025-01-01', 'New Year\'s Day', 'Regular'],
        ['2025-02-10', 'EDSA Revolution Anniversary', 'Regular'],
        ['2025-02-25', 'EDSA Revolution Day', 'Regular'],
        ['2025-04-09', 'Araw ng Kagitingan', 'Regular'],
        ['2025-04-10', 'Maundy Thursday', 'Regular'],
        ['2025-04-11', 'Good Friday', 'Regular'],
        ['2025-04-12', 'Black Saturday', 'Regular'],
        ['2025-04-13', 'Easter Sunday', 'Regular'],
        ['2025-04-14', 'Easter Monday', 'Regular'],
        ['2025-05-01', 'Labor Day', 'Regular'],
        ['2025-06-12', 'Independence Day', 'Regular'],
        ['2025-08-21', 'Ninoy Aquino Day', 'Regular'],
        ['2025-11-01', 'All Saints\' Day', 'Regular'],
        ['2025-11-30', 'Bonifacio Day', 'Regular'],
        ['2025-12-08', 'Feast of the Immaculate Conception', 'Regular'],
        ['2025-12-25', 'Christmas Day', 'Regular'],
        ['2025-12-26', 'Additional Special Day', 'Special'],
        ['2025-12-30', 'Rizal Day', 'Regular'],
        ['2025-12-31', 'New Year\'s Eve', 'Special'],
        ['2026-01-01', 'New Year\'s Day', 'Regular'],
        ['2026-02-10', 'EDSA Revolution Anniversary', 'Regular'],
        ['2026-02-25', 'EDSA Revolution Day', 'Regular'],
        ['2026-04-09', 'Araw ng Kagitingan', 'Regular'],
        ['2026-03-30', 'Maundy Thursday', 'Regular'],
        ['2026-03-31', 'Good Friday', 'Regular'],
        ['2026-04-01', 'Black Saturday', 'Regular'],
        ['2026-04-02', 'Easter Sunday', 'Regular'],
        ['2026-04-03', 'Easter Monday', 'Regular'],
        ['2026-05-01', 'Labor Day', 'Regular'],
        ['2026-06-12', 'Independence Day', 'Regular'],
        ['2026-08-21', 'Ninoy Aquino Day', 'Regular'],
        ['2026-11-01', 'All Saints\' Day', 'Regular'],
        ['2026-11-30', 'Bonifacio Day', 'Regular'],
        ['2026-12-08', 'Feast of the Immaculate Conception', 'Regular'],
        ['2026-12-25', 'Christmas Day', 'Regular'],
        ['2026-12-30', 'Rizal Day', 'Regular'],
    ];
    
    $inserted = 0;
    $skipped = 0;
    
    foreach ($holidays as $holiday) {
        try {
            $stmt = $pdo->prepare("INSERT INTO holidays (holiday_date, holiday_name, holiday_type) VALUES (?, ?, ?)");
            $stmt->execute($holiday);
            $inserted++;
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $skipped++;
            } else {
                throw $e;
            }
        }
    }
    
    echo "<p class='success'>✓ Inserted $inserted holidays</p>";
    if ($skipped > 0) {
        echo "<p class='info'>ℹ Skipped $skipped duplicate holidays</p>";
    }
    echo "</div>";
    
    // Step 3: Verify holidays table
    echo "<div class='step'>";
    echo "<h3>Step 3: Verifying Holidays</h3>";
    
    $result = $pdo->query("SELECT COUNT(*) as total FROM holidays WHERE is_active = 1");
    $count = $result->fetch()['total'];
    echo "<p class='success'>✓ Total active holidays: $count</p>";
    
    $result = $pdo->query("
        SELECT holiday_date, holiday_name, holiday_type 
        FROM holidays 
        WHERE is_active = 1 
        ORDER BY holiday_date
    ");
    $allHolidays = $result->fetchAll();
    
    echo "<p>Holiday List:</p>";
    echo "<table>";
    echo "<tr><th>Date</th><th>Holiday Name</th><th>Type</th></tr>";
    foreach ($allHolidays as $h) {
        echo "<tr>";
        echo "<td>" . date('M d, Y (l)', strtotime($h['holiday_date'])) . "</td>";
        echo "<td>" . htmlspecialchars($h['holiday_name']) . "</td>";
        echo "<td><span class='badge bg-" . ($h['holiday_type'] === 'Regular' ? 'primary' : 'warning') . "'>" . $h['holiday_type'] . "</span></td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // Step 4: Final status
    echo "<div class='step' style='background: #e8f5e9; border-left-color: #4caf50;'>";
    echo "<h3 style='color: #2e7d32;'>✓ Philippine Holidays Setup Complete!</h3>";
    echo "<p><strong>What was added:</strong></p>";
    echo "<ul>";
    echo "<li>holidays table with Philippine government holidays</li>";
    echo "<li>$count active holidays for 2025-2026</li>";
    echo "<li>Holiday types: Regular (2.0x multiplier) and Special</li>";
    echo "</ul>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ul>";
    echo "<li>Go to Payroll Calculator to test multipliers</li>";
    echo "<li>Select a date range with a holiday</li>";
    echo "<li>Verify multipliers are applied correctly</li>";
    echo "</ul>";
    echo "<p><a href='admin/payroll_calculator.php' style='color: #007bff; text-decoration: none;'>Go to Payroll Calculator →</a></p>";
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
