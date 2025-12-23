<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Fixed period: Dec 09-15, 2025
$periodStart = '2025-12-09';
$periodEnd = '2025-12-15';
$payoutDay = 'Thursday'; // 4th day of the week

// Get payroll settings from database
$ratePerBox = 22;
$overtimeMultiplier = 1.5;
$payoutCycleDays = 3;

try {
    $payrollSettings = $pdo->query("SELECT * FROM payroll_settings LIMIT 1")->fetch();
    if ($payrollSettings) {
        $ratePerBox = $payrollSettings['rate_per_box'] ?? 22;
        $overtimeMultiplier = $payrollSettings['overtime_multiplier'] ?? 1.5;
        $payoutCycleDays = $payrollSettings['payout_cycle_days'] ?? 3;
    }
} catch (PDOException $e) {
    // Table doesn't exist, use defaults
}

// Get all active planters
$planters = $pdo->prepare("
    SELECT e.*, u.username 
    FROM employees e 
    LEFT JOIN users u ON e.employee_code = u.employee_code
    WHERE e.department = 'Planters' AND e.status = 'Active' 
    ORDER BY e.first_name
");
$planters->execute();
$planters = $planters->fetchAll();

// Get attendance for planters in the period
$attendanceData = [];
foreach ($planters as $planter) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as days_present,
            SUM(overtime_hours) as total_overtime
        FROM attendance 
        WHERE employee_id = ? AND date BETWEEN ? AND ?
    ");
    $stmt->execute([$planter['id'], $periodStart, $periodEnd]);
    $att = $stmt->fetch();
    $attendanceData[$planter['id']] = [
        'days_present' => $att['days_present'] ?? 0,
        'overtime_hours' => $att['total_overtime'] ?? 0
    ];
}

// Get total boxes packed in the period
$productionStmt = $pdo->prepare("
    SELECT SUM(total_boxes) as total_boxes 
    FROM planters_production 
    WHERE date BETWEEN ? AND ?
");
$productionStmt->execute([$periodStart, $periodEnd]);
$production = $productionStmt->fetch();
$totalBoxes = $production['total_boxes'] ?? 0;

// Count planters with attendance
$plantersWithAttendance = 0;
foreach ($attendanceData as $data) {
    if ($data['days_present'] > 0) {
        $plantersWithAttendance++;
    }
}

// Calculate payroll for each planter
$payrollData = [];
$totalGrossPay = 0;
$totalDeductions = 0;
$totalNetPay = 0;

// Get deductions
$deductionsResult = $pdo->query("SELECT name, amount FROM deductions WHERE is_active = 1")->fetchAll(PDO::FETCH_KEY_PAIR);

foreach ($planters as $planter) {
    $daysPresent = $attendanceData[$planter['id']]['days_present'];
    $overtimeHours = $attendanceData[$planter['id']]['overtime_hours'];
    
    // Get attendance dates for this planter
    $datesStmt = $pdo->prepare("
        SELECT DISTINCT date FROM attendance
        WHERE employee_id = ? AND date BETWEEN ? AND ?
        ORDER BY date
    ");
    $datesStmt->execute([$planter['id'], $periodStart, $periodEnd]);
    $attendanceDates = $datesStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Calculate daily pay using formula: (Total boxes ÷ present employees per day) × rate per box
    $basicPay = 0;
    
    foreach ($attendanceDates as $date) {
        // Get total boxes packed on this date
        $boxesOnDateStmt = $pdo->prepare("
            SELECT total_boxes FROM planters_production WHERE date = ?
        ");
        $boxesOnDateStmt->execute([$date]);
        $boxesOnDate = $boxesOnDateStmt->fetchColumn() ?? 0;
        
        // Get number of employees present on this date
        $employeesOnDateStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT employee_id) FROM attendance
            WHERE employee_id IN (SELECT id FROM employees WHERE department = 'Planters' AND status = 'Active')
            AND date = ?
        ");
        $employeesOnDateStmt->execute([$date]);
        $employeesOnDate = $employeesOnDateStmt->fetchColumn() ?? 1;
        
        // Daily pay for this employee on this date = (Total Boxes ÷ Present Employees) × Rate per Box
        $dailyPayForDate = ($boxesOnDate / $employeesOnDate) * $ratePerBox;
        $basicPay += $dailyPayForDate;
    }
    
    // Calculate pay with overtime multiplier
    $overtimeRate = $basicPay > 0 && $daysPresent > 0 ? ($basicPay / $daysPresent / 8) * $overtimeMultiplier : 0;
    $overtimePay = $overtimeHours * $overtimeRate;
    $grossPay = $basicPay + $overtimePay;
    
    // Calculate deductions
    $deductionDetails = [];
    $totalDeductionsForEmployee = 0;
    foreach ($deductionsResult as $name => $amount) {
        $deductionDetails[$name] = $amount;
        $totalDeductionsForEmployee += $amount;
    }
    
    $netPay = $grossPay - $totalDeductionsForEmployee;
    
    $payrollData[] = [
        'employee' => $planter,
        'daysPresent' => $daysPresent,
        'overtimeHours' => $overtimeHours,
        'ratePerBox' => $ratePerBox,
        'basicPay' => $basicPay,
        'overtimePay' => $overtimePay,
        'grossPay' => $grossPay,
        'deductions' => $deductionDetails,
        'totalDeductions' => $totalDeductionsForEmployee,
        'netPay' => $netPay
    ];
    
    $totalGrossPay += $grossPay;
    $totalDeductions += $totalDeductionsForEmployee;
    $totalNetPay += $netPay;
}

// Handle export to CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="Planters_Payroll_Dec09-15_2025.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, ['LCC APS - PLANTERS PAYROLL REPORT']);
    fputcsv($output, ['Period: December 09-15, 2025']);
    fputcsv($output, ['Payout Day: Thursday']);
    fputcsv($output, ['Total Boxes Packed: ' . $totalBoxes]);
    fputcsv($output, ['Planters with Attendance: ' . $plantersWithAttendance]);
    fputcsv($output, []);
    
    // Column headers
    fputcsv($output, [
        'Employee Code',
        'Name',
        'Days Present',
        'Rate per Box',
        'Daily Pay (Σ per day)',
        'Overtime Hours',
        'Overtime Pay',
        'Gross Pay',
        'SSS Deduction',
        'Pag-IBIG Deduction',
        'PhilHealth Deduction',
        'Total Deductions',
        'Net Pay'
    ]);
    
    // Data rows
    foreach ($payrollData as $pr) {
        fputcsv($output, [
            $pr['employee']['employee_code'],
            $pr['employee']['first_name'] . ' ' . $pr['employee']['last_name'],
            $pr['daysPresent'],
            number_format($pr['ratePerBox'], 2),
            number_format($pr['basicPay'], 2),
            $pr['overtimeHours'],
            number_format($pr['overtimePay'], 2),
            number_format($pr['grossPay'], 2),
            number_format($pr['deductions']['SSS'] ?? 0, 2),
            number_format($pr['deductions']['Pag-IBIG'] ?? 0, 2),
            number_format($pr['deductions']['PhilHealth'] ?? 0, 2),
            number_format($pr['totalDeductions'], 2),
            number_format($pr['netPay'], 2)
        ]);
    }
    
    // Totals
    fputcsv($output, []);
    fputcsv($output, [
        'TOTAL',
        '',
        '',
        '',
        '',
        '',
        '',
        number_format($totalGrossPay, 2),
        '',
        '',
        '',
        number_format($totalDeductions, 2),
        number_format($totalNetPay, 2)
    ]);
    
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planters Payroll Report - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .report-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .summary-card {
            background: #f8f9fa;
            border-left: 4px solid #28a745;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .summary-card h6 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }
        .summary-card .value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #28a745;
        }
        .table-total {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .print-btn {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="report-header">
            <h2><i class="fas fa-leaf me-2"></i>Planters Payroll Report</h2>
            <p class="mb-0">Period: December 09-15, 2025 | Payout Day: Thursday</p>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="summary-card">
                    <h6>Total Boxes Packed</h6>
                    <div class="value" id="totalBoxes"><?= number_format($totalBoxes) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card">
                    <h6>Planters with Attendance <small class="text-muted">(Live)</small></h6>
                    <div class="value" id="plantersCount"><?= $plantersWithAttendance ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card">
                    <h6>Total Gross Pay</h6>
                    <div class="value" id="totalGrossPay">₱<?= number_format($totalGrossPay, 2) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card">
                    <h6>Total Net Pay</h6>
                    <div class="value" id="totalNetPay">₱<?= number_format($totalNetPay, 2) ?></div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="print-btn">
            <a href="?export=csv" class="btn btn-success me-2">
                <i class="fas fa-download me-2"></i>Export to CSV
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print me-2"></i>Print Report
            </button>
        </div>

        <!-- Payroll Table -->
        <div class="card">
            <div class="card-header bg-success text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-table me-2"></i>Detailed Payroll Breakdown</h5>
                    <div style="width: 300px;">
                        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search by code or name...">
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-dark">
                            <tr>
                                <th>Employee Code</th>
                                <th>Name</th>
                                <th>Days Present</th>
                                <th>Rate/Box</th>
                                <th>Daily Pay <small>(Σ per day)</small></th>
                                <th>OT Hours</th>
                                <th>OT Pay</th>
                                <th>Gross Pay</th>
                                <th>Deductions</th>
                                <th>Net Pay</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payrollData as $pr): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($pr['employee']['employee_code']) ?></strong></td>
                                <td><?= htmlspecialchars($pr['employee']['first_name'] . ' ' . $pr['employee']['last_name']) ?></td>
                                <td><?= $pr['daysPresent'] ?></td>
                                <td>₱<?= number_format($pr['ratePerBox'], 2) ?></td>
                                <td>₱<?= number_format($pr['basicPay'], 2) ?></td>
                                <td><?= $pr['overtimeHours'] ?></td>
                                <td>₱<?= number_format($pr['overtimePay'], 2) ?></td>
                                <td><strong>₱<?= number_format($pr['grossPay'], 2) ?></strong></td>
                                <td>
                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#deductModal<?= $pr['employee']['id'] ?>">
                                        ₱<?= number_format($pr['totalDeductions'], 2) ?>
                                    </button>
                                </td>
                                <td><strong class="text-success">₱<?= number_format($pr['netPay'], 2) ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-total">
                                <td colspan="5" class="text-end">TOTAL:</td>
                                <td>₱<?= number_format($totalGrossPay, 2) ?></td>
                                <td></td>
                                <td>₱<?= number_format($totalGrossPay, 2) ?></td>
                                <td>₱<?= number_format($totalDeductions, 2) ?></td>
                                <td>₱<?= number_format($totalNetPay, 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Deductions Modals -->
        <?php foreach ($payrollData as $pr): ?>
        <div class="modal fade" id="deductModal<?= $pr['employee']['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-sm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Deductions - <?= htmlspecialchars($pr['employee']['first_name'] . ' ' . $pr['employee']['last_name']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <table class="table table-sm">
                            <?php foreach ($pr['deductions'] as $name => $amount): ?>
                            <tr>
                                <td><?= $name ?></td>
                                <td class="text-end">₱<?= number_format($amount, 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="table-active">
                                <td><strong>Total</strong></td>
                                <td class="text-end"><strong>₱<?= number_format($pr['totalDeductions'], 2) ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search filter functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('tbody tr');
            let visibleCount = 0;

            tableRows.forEach(row => {
                const code = row.cells[0].textContent.toLowerCase();
                const name = row.cells[1].textContent.toLowerCase();
                
                if (code.includes(searchTerm) || name.includes(searchTerm)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Show message if no results
            const tbody = document.querySelector('tbody');
            let noResultsRow = document.getElementById('noResultsRow');
            
            if (visibleCount === 0) {
                if (!noResultsRow) {
                    noResultsRow = document.createElement('tr');
                    noResultsRow.id = 'noResultsRow';
                    noResultsRow.innerHTML = '<td colspan="10" class="text-center text-muted py-3">No results found</td>';
                    tbody.appendChild(noResultsRow);
                }
                noResultsRow.style.display = '';
            } else if (noResultsRow) {
                noResultsRow.style.display = 'none';
            }
        });

        // Real-time attendance counter
        function updateAttendanceCount() {
            fetch('get_realtime_attendance.php?period_start=<?= $periodStart ?>&period_end=<?= $periodEnd ?>')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('plantersCount').textContent = data.planters_count;
                    document.getElementById('totalBoxes').textContent = data.total_boxes.toLocaleString();
                    document.getElementById('totalGrossPay').textContent = '₱' + parseFloat(data.total_gross_pay).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    document.getElementById('totalNetPay').textContent = '₱' + parseFloat(data.total_net_pay).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                })
                .catch(error => console.error('Error updating attendance:', error));
        }

        // Update every 10 seconds
        setInterval(updateAttendanceCount, 10000);
        
        // Initial update on page load
        document.addEventListener('DOMContentLoaded', updateAttendanceCount);
    </script>
</body>
</html>
