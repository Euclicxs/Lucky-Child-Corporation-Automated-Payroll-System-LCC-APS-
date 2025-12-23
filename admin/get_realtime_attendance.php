<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
require_once '../config/database.php';

$periodStart = $_GET['period_start'] ?? '2025-12-09';
$periodEnd = $_GET['period_end'] ?? '2025-12-15';

// Get unique planters with attendance in the period
$plantersStmt = $pdo->prepare("
    SELECT COUNT(DISTINCT a.employee_id) as count
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE e.department = 'Planters' AND e.status = 'Active'
    AND a.date BETWEEN ? AND ?
");
$plantersStmt->execute([$periodStart, $periodEnd]);
$plantersCount = $plantersStmt->fetchColumn() ?? 0;

// Get total boxes packed
$boxesStmt = $pdo->prepare("
    SELECT SUM(total_boxes) as total
    FROM planters_production
    WHERE date BETWEEN ? AND ?
");
$boxesStmt->execute([$periodStart, $periodEnd]);
$totalBoxes = $boxesStmt->fetchColumn() ?? 0;

// Get all active planters for payroll calculation
$plantersQuery = $pdo->prepare("
    SELECT e.id FROM employees e
    WHERE e.department = 'Planters' AND e.status = 'Active'
");
$plantersQuery->execute();
$allPlanters = $plantersQuery->fetchAll(PDO::FETCH_COLUMN);

// Calculate total gross and net pay
$totalGrossPay = 0;
$totalNetPay = 0;

// Get deductions
$deductionsResult = $pdo->query("SELECT SUM(amount) as total FROM deductions WHERE is_active = 1")->fetch();
$totalDeductionsPerEmployee = $deductionsResult['total'] ?? 0;

foreach ($allPlanters as $planterId) {
    // Get attendance for this planter
    $attStmt = $pdo->prepare("
        SELECT COUNT(*) as days_present, SUM(overtime_hours) as total_overtime
        FROM attendance
        WHERE employee_id = ? AND date BETWEEN ? AND ?
    ");
    $attStmt->execute([$planterId, $periodStart, $periodEnd]);
    $att = $attStmt->fetch();
    
    $daysPresent = $att['days_present'] ?? 0;
    $overtimeHours = $att['total_overtime'] ?? 0;
    
    if ($daysPresent > 0) {
        // Calculate daily wage
        $dailyWage = $plantersCount > 0 ? ($totalBoxes * 22) / $plantersCount : 0;
        
        // Calculate pay
        $basicPay = $dailyWage * $daysPresent;
        $overtimeRate = $dailyWage > 0 ? ($dailyWage / 8) * 1.5 : 0;
        $overtimePay = $overtimeHours * $overtimeRate;
        $grossPay = $basicPay + $overtimePay;
        $netPay = $grossPay - $totalDeductionsPerEmployee;
        
        $totalGrossPay += $grossPay;
        $totalNetPay += $netPay;
    }
}

header('Content-Type: application/json');
echo json_encode([
    'planters_count' => $plantersCount,
    'total_boxes' => $totalBoxes,
    'total_gross_pay' => $totalGrossPay,
    'total_net_pay' => $totalNetPay,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
