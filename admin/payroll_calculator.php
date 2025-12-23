<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/payroll_helpers.php';

// Handle Quick Pay from Pending Payrolls
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_employee'])) {
    $payrollId = $_POST['payroll_id'];
    $stmt = $pdo->prepare("UPDATE payroll SET status = 'Paid', paid_at = NOW() WHERE id = ?");
    $stmt->execute([$payrollId]);
    header('Location: payroll_calculator.php?success=Employee paid successfully');
    exit;
}

$selectedDept = $_GET['department'] ?? 'Operations';
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Get payroll settings from database
$payrollSettings = $pdo->query("SELECT * FROM payroll_settings LIMIT 1")->fetch();
$ratePerBox = $payrollSettings['rate_per_box'] ?? 22;
$overtimeMultiplier = $payrollSettings['overtime_multiplier'] ?? 1.5;

// Calculate period dates (Planters follow a shorter 1-4 working day cycle)
$periodLength = ($selectedDept === 'Planters') ? 4 : 7;
$periodStart = date('Y-m-d', strtotime($selectedDate . ' -' . ($periodLength - 1) . ' days'));
$periodEnd = $selectedDate;

// Get employees in department who have attendance in the period
$deptFilter = $selectedDept ? "AND e.department = ?" : "";
$employees = $pdo->prepare("
    SELECT DISTINCT e.* 
    FROM employees e
    INNER JOIN attendance a ON e.id = a.employee_id
    WHERE (e.status = 'Active' OR e.status = 'Late')
    $deptFilter
    AND a.date BETWEEN ? AND ?
    ORDER BY e.first_name
");
$params = $selectedDept ? [$selectedDept, $periodStart, $periodEnd] : [$periodStart, $periodEnd];
$employees->execute($params);
$employees = $employees->fetchAll();

// Get deductions
$deductionsResult = $pdo->query("SELECT name, amount FROM deductions WHERE is_active = 1")->fetchAll(PDO::FETCH_KEY_PAIR);

// Get overtime hours and attendance for each employee in the period
$overtimeData = [];
$attendanceData = [];
$operationDaysWithOp = [];
$operationDaysWithoutOp = [];

// Get pending cash advances for each employee
$cashAdvances = [];
foreach ($employees as $emp) {
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM advance_payments WHERE employee_id = ? AND status = 'Approved'");
    $stmt->execute([$emp['id']]);
    $cashAdvances[$emp['id']] = $stmt->fetchColumn() ?: 0;
}

foreach ($employees as $emp) {
    // Get attendance records with time_in, time_out, half_day status to calculate overtime and days worked
    $stmt = $pdo->prepare("
        SELECT time_in, time_out, overtime_hours, half_day, hours_worked
        FROM attendance 
        WHERE employee_id = ? AND date BETWEEN ? AND ?
    ");
    $stmt->execute([$emp['id'], $periodStart, $periodEnd]);
    $attendanceRecords = $stmt->fetchAll();
    
    $totalOvertime = 0;
    $fullDays = 0;
    $halfDays = 0;
    $standardWorkHours = 8;
    
    foreach ($attendanceRecords as $record) {
        // Count full days vs half days
        if ($record['half_day']) {
            $halfDays++;
        } else {
            $fullDays++;
        }
        
        // If overtime_hours is stored, use it; otherwise calculate from time_in/time_out
        if ($record['overtime_hours'] > 0) {
            $totalOvertime += $record['overtime_hours'];
        } elseif ($record['time_in'] && $record['time_out']) {
            $timeIn = strtotime($record['time_in']);
            $timeOut = strtotime($record['time_out']);
            $hoursWorked = ($timeOut - $timeIn) / 3600;
            $totalOvertime += max(0, $hoursWorked - $standardWorkHours);
        }
    }
    
    $overtimeData[$emp['id']] = round($totalOvertime, 2);
    $attendanceData[$emp['id']] = ['full_days' => $fullDays, 'half_days' => $halfDays, 'total_records' => count($attendanceRecords)];
    
    // Get operation days for Operations department employees
    if ($selectedDept === 'Operations') {
        $opStmt = $pdo->prepare("
            SELECT 
                SUM(CASE WHEN has_operation = 1 THEN 1 ELSE 0 END) as with_op,
                SUM(CASE WHEN has_operation = 0 THEN 1 ELSE 0 END) as without_op
            FROM employee_operations 
            WHERE employee_id = ? AND date BETWEEN ? AND ?
        ");
        $opStmt->execute([$emp['id'], $periodStart, $periodEnd]);
        $opResult = $opStmt->fetch();
        $operationDaysWithOp[$emp['id']] = $opResult['with_op'] ?? 0;
        $operationDaysWithoutOp[$emp['id']] = $opResult['without_op'] ?? 0;
    }
}

// Planters: gather daily attendance map for per-day payroll calculation
$planterDailyAttendance = [];
$planterAttendanceByDate = [];
$planterAttendanceByEmployee = [];
$planterPeriodDates = [];
if ($selectedDept === 'Planters') {
    $stmt = $pdo->prepare("
        SELECT date, employee_id 
        FROM attendance 
        WHERE employee_id IN (SELECT id FROM employees WHERE department = 'Planters' AND (status = 'Active' OR status = 'Late') )
        AND date BETWEEN ? AND ?
    ");
    $stmt->execute([$periodStart, $periodEnd]);
    foreach ($stmt as $row) {
        $date = $row['date'];
        $empId = (int)$row['employee_id'];
        $planterDailyAttendance[$date] = ($planterDailyAttendance[$date] ?? 0) + 1;
        $planterAttendanceByDate[$date][] = $empId;
        $planterAttendanceByEmployee[$empId][] = $date;
    }

    // Build list of dates in current period for daily box inputs
    $cursor = $periodStart;
    while (strtotime($cursor) <= strtotime($periodEnd)) {
        $planterPeriodDates[] = $cursor;
        $cursor = date('Y-m-d', strtotime($cursor . ' +1 day'));
    }

    // Override attendance counts with per-day records for planters
    foreach ($employees as $emp) {
        $empId = (int)$emp['id'];
        $attendanceData[$empId] = isset($planterAttendanceByEmployee[$empId]) ? count(array_unique($planterAttendanceByEmployee[$empId])) : 0;
    }
}

// For Planters: count how many unique planters were present during the period
$presentPlantersCount = 0;
if ($selectedDept === 'Planters') {
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT employee_id) as present_count 
        FROM attendance 
        WHERE employee_id IN (
            SELECT id FROM employees WHERE department = 'Planters' AND (status = 'Active' OR status = 'Late')
        ) 
        AND date BETWEEN ? AND ?
    ");
    $stmt->execute([$periodStart, $periodEnd]);
    $result = $stmt->fetch();
    $presentPlantersCount = $result['present_count'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Calculator - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-calculator me-2"></i>Payroll Calculator</h2>
            <?php 
            $pendingCount = $pdo->query("SELECT COUNT(*) FROM payroll WHERE status = 'Pending'")->fetchColumn();
            if ($pendingCount > 0):
            ?>
            <div class="alert alert-warning mb-0" style="flex: 1; margin-left: 20px;">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong><?= $pendingCount ?> Pending Payroll<?= $pendingCount !== 1 ? 's' : '' ?></strong>
                <a href="#pendingPayrolls" class="btn btn-sm btn-warning ms-2">View</a>
            </div>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Pending Payrolls Section (Preview - 5 rows) -->
        <?php if ($pendingCount > 0): ?>
        <div class="card mb-4 border-warning" id="pendingPayrolls">
            <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-hourglass-half me-2"></i>Pending Payroll Records (<?= $pendingCount ?>)</h5>
                <a href="pending_payrolls.php" class="btn btn-sm btn-warning">
                    <i class="fas fa-eye me-1"></i>View All
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Employee</th>
                                <th>Period</th>
                                <th>Gross Pay</th>
                                <th>Net Pay</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $pending = $pdo->query("
                                SELECT p.*, e.employee_code, e.first_name, e.last_name 
                                FROM payroll p
                                JOIN employees e ON p.employee_id = e.id
                                WHERE p.status = 'Pending'
                                ORDER BY p.period_end DESC
                                LIMIT 5
                            ")->fetchAll();
                            foreach ($pending as $pr):
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($pr['employee_code']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($pr['first_name'] . ' ' . $pr['last_name']) ?></small>
                                </td>
                                <td><?= date('M d, Y', strtotime($pr['period_start'])) ?> - <?= date('M d, Y', strtotime($pr['period_end'])) ?></td>
                                <td>₱<?= number_format($pr['gross_pay'], 2) ?></td>
                                <td><strong>₱<?= number_format($pr['net_pay'], 2) ?></strong></td>
                                <td><span class="badge bg-warning">Pending</span></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="payroll_id" value="<?= $pr['id'] ?>">
                                        <button type="submit" name="pay_employee" class="btn btn-sm btn-success" onclick="return confirm('Mark as paid?')">
                                            <i class="fas fa-check me-1"></i>Pay
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Department & Date Selection -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <select name="department" class="form-select" onchange="this.form.submit()">
                            <option value="">All Departments</option>
                            <option value="Operations" <?= $selectedDept === 'Operations' ? 'selected' : '' ?>>Operations</option>
                            <option value="Planters" <?= $selectedDept === 'Planters' ? 'selected' : '' ?>>Planters</option>
                            <option value="Office" <?= $selectedDept === 'Office' ? 'selected' : '' ?>>Office</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reference Date</label>
                        <input type="date" name="date" class="form-control" value="<?= $selectedDate ?>" onchange="this.form.submit()">
                    </div>
                </form>
            </div>
        </div>

        <!-- Department-Specific Calculation Forms -->
        <?php if ($selectedDept === 'Operations'): ?>
            <!-- OPERATIONS CALCULATION -->
            <div class="card mb-4">
                <div class="card-header bg-warning text-dark">
                    <h5><i class="fas fa-industry me-2"></i>Operations Department - Payroll Calculation</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Calculation Rules:</strong>
                        <ul class="mb-0">
                            <li>Base Rates: ₱250/day (with operation) or ₱300/day (no operation)</li>
                            <li>Weekday (Mon-Fri): 1.5x multiplier</li>
                            <li>Holiday: 2.0x multiplier</li>
                            <li>Weekend (Sat-Sun): 1.0x (no multiplier)</li>
                            <li>Half Day (< 4 hrs): (Base Rate × 0.5) × multiplier</li>
                            <li>Absent: ₱0 (No work, no pay)</li>
                            <li>Weekly Allowance: ₱200</li>
                            <li>Overtime: (Daily Wage ÷ 8) × 1.5 per hour</li>
                            <li>Gross Pay = Basic Pay (with multipliers) + Allowance + Overtime Pay</li>
                        </ul>
                    </div>

                    <form method="POST" action="process_payroll.php">
                        <input type="hidden" name="department" value="Operations">
                        <input type="hidden" name="reference_date" value="<?= $selectedDate ?>">
                        
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Days with Operation (₱250)</th>
                                        <th>Days without Operation (₱300)</th>
                                        <th>Weekly Allowance</th>
                                        <th>Overtime Hours</th>
                                        <th>Overtime Rate (₱/hr)</th>
                                        <th>Basic Pay</th>
                                        <th>Cash Advance</th>
                                        <th>Gross Pay</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($employees as $emp): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($emp['employee_code']) ?></strong><br>
                                            <small><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></small>
                                            <input type="hidden" name="employee_id[]" value="<?= $emp['id'] ?>">
                                        </td>
                                        <td>
                                            <input type="number" name="ops_with_operation[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="<?= $operationDaysWithOp[$emp['id']] ?? 0 ?>" min="0" max="7" step="1">
                                        </td>
                                        <td>
                                            <input type="number" name="ops_without_operation[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="<?= $operationDaysWithoutOp[$emp['id']] ?? 0 ?>" min="0" max="7" step="1">
                                        </td>
                                        <td>
                                            <input type="number" name="ops_allowance[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="200" step="0.01">
                                        </td>
                                        <td>
                                            <input type="number" name="ops_overtime[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="<?= $overtimeData[$emp['id']] ?>" step="0.5" readonly>
                                            <small class="text-muted">(auto-calculated)</small>
                                        </td>
                                        <td>
                                            <input type="number" name="ops_overtime_rate[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                            <small class="text-muted">(daily_salary÷8×1.5)</small>
                                        </td>
                                        <td>
                                            <input type="number" name="ops_basic[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="ops_cash_advance[<?= $emp['id'] ?>]" class="form-control form-control-sm text-danger" value="<?= $cashAdvances[$emp['id']] ?>" step="0.01" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="ops_gross[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calculator me-2"></i>Calculate & Process Payroll
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif ($selectedDept === 'Planters'): ?>
            <!-- PLANTERS CALCULATION -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5><i class="fas fa-boxes me-2"></i>Planters Department - Payroll Calculation</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Calculation Rules:</strong> <a href="settings.php" class="float-end btn btn-sm btn-outline-success"><i class="fas fa-cog me-1"></i>Edit in Settings</a>
                        <ul class="mb-0">
                            <li>Rate per Box: <strong>₱<?= number_format($ratePerBox, 2) ?></strong></li>
                            <li>Daily Share = (Total Boxes ÷ Present Employees) × Rate per Box × Day Multiplier</li>
                            <li>Weekday (Mon-Fri): 1.5x multiplier</li>
                            <li>Holiday: 2.0x multiplier</li>
                            <li>Weekend (Sat-Sun): 1.0x (no multiplier)</li>
                            <li>Half Day (< 4 hrs): (Base Rate × 0.5) × multiplier</li>
                            <li>Absent: ₱0 (No work, no pay)</li>
                            <li>Overtime: (Daily Wage ÷ 8) × <?= $overtimeMultiplier ?> per hour</li>
                            <li>Gross Pay = Basic Pay + Allowance + Overtime Pay</li>
                        </ul>
                    </div>

                    <form method="POST" action="process_payroll.php">
                        <input type="hidden" name="department" value="Planters">
                        <input type="hidden" name="reference_date" value="<?= $selectedDate ?>">
                        
                        <div class="mb-4">
                            <label class="form-label"><strong>Daily Box Counts (per-day calculation)</strong></label>
                            <div class="row">
                                <?php foreach ($planterPeriodDates as $date): 
                                    $presentCount = $planterDailyAttendance[$date] ?? 0;
                                ?>
                                <div class="col-md-4 mb-3">
                                    <div class="border rounded p-3 h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fw-bold"><?= date('M d, Y', strtotime($date)) ?></span>
                                            <span class="text-muted small"><?= $presentCount ?> present</span>
                                        </div>
                                        <input type="number" name="daily_boxes[<?= $date ?>]" class="form-control" value="0" min="0" step="1" data-boxes-for="<?= $date ?>">
                                        <input type="hidden" name="daily_present[<?= $date ?>]" value="<?= $presentCount ?>" data-present-for="<?= $date ?>">
                                        <small class="text-muted">Boxes ÷ present × rate per box</small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="text-muted">Present counts auto-loaded from attendance for <?= date('M d', strtotime($periodStart)) ?> to <?= date('M d, Y', strtotime($periodEnd)) ?>.</small>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Days Present</th>
                                        <th>Daily Pay</th>
                                        <th>Period Earnings</th>
                                        <th>Overtime Hours</th>
                                        <th>Overtime Rate (₱/hr)</th>
                                        <th>Overtime Pay</th>
                                        <th>Cash Advance</th>
                                        <th>Gross Pay</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($employees as $emp): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($emp['employee_code']) ?></strong><br>
                                            <small><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></small>
                                            <input type="hidden" name="employee_id[]" value="<?= $emp['id'] ?>">
                                        </td>
                                        <td>
                                            <input type="number" name="planters_days_present[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="<?= $attendanceData[$emp['id']]['total_records'] ?? 0 ?>" min="0" max="7" step="1" readonly>
                                            <small class="text-muted">(auto-calculated)</small>
                                        </td>
                                        <td>
                                            <input type="number" name="planters_daily_wage[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                            <small class="text-muted">((boxes ÷ present) × rate)</small>
                                        </td>
                                        <td>
                                            <input type="number" name="planters_period_earnings[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="planters_overtime[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="<?= $overtimeData[$emp['id']] ?>" step="0.5" readonly>
                                            <small class="text-muted">(auto-calculated)</small>
                                        </td>
                                        <td>
                                            <input type="number" name="planters_overtime_rate[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                            <small class="text-muted">(daily_wage÷8×1.5)</small>
                                        </td>
                                        <td>
                                            <input type="number" name="planters_overtime_pay[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="planters_cash_advance[<?= $emp['id'] ?>]" class="form-control form-control-sm text-danger" value="<?= $cashAdvances[$emp['id']] ?>" step="0.01" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="planters_gross[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calculator me-2"></i>Calculate & Process Payroll
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif ($selectedDept === 'Office'): ?>
            <!-- OFFICE CALCULATION -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5><i class="fas fa-building me-2"></i>Office Department - Payroll Calculation</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Calculation Rules:</strong>
                        <ul class="mb-0">
                            <li>Base Daily Rate: ₱510</li>
                            <li>Weekday (Mon-Fri): 1.5x multiplier → ₱510 × 1.5 = ₱765/day</li>
                            <li>Holiday: 2.0x multiplier → ₱510 × 2.0 = ₱1,020/day</li>
                            <li>Weekend (Sat-Sun): 1.0x (no multiplier) → ₱510/day</li>
                            <li>Half Day (< 4 hrs): ₱255 × multiplier</li>
                            <li>Absent: ₱0 (No work, no pay)</li>
                            <li>Overtime: (Daily Wage ÷ 8) × <?= $overtimeMultiplier ?> per hour</li>
                            <li>Gross Pay = Basic Pay (with multipliers) + Overtime Pay</li>
                        </ul>
                    </div>

                    <form method="POST" action="process_payroll.php">
                        <input type="hidden" name="department" value="Office">
                        <input type="hidden" name="reference_date" value="<?= $selectedDate ?>">
                        
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Full Days</th>
                                        <th>Half Days</th>
                                        <th>Daily Rate</th>
                                        <th>Basic Pay</th>
                                        <th>Overtime Hours</th>
                                        <th>Overtime Rate (₱/hr)</th>
                                        <th>Overtime Pay</th>
                                        <th>Cash Advance</th>
                                        <th>Gross Pay</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($employees as $emp): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($emp['employee_code']) ?></strong><br>
                                            <small><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></small>
                                            <input type="hidden" name="employee_id[]" value="<?= $emp['id'] ?>">
                                        </td>
                                        <td>
                                            <input type="number" name="office_full_days[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="<?= $attendanceData[$emp['id']]['full_days'] ?? 0 ?>" min="0" max="7" step="1">
                                        </td>
                                        <td>
                                            <input type="number" name="office_half_days[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="<?= $attendanceData[$emp['id']]['half_days'] ?? 0 ?>" min="0" max="7" step="1">
                                        </td>
                                        <td>
                                            <input type="number" name="office_daily_rate[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="510" step="0.01" readonly>
                                            <small class="text-muted">(daily rate)</small>
                                        </td>
                                        <td>
                                            <input type="number" name="office_basic[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="office_overtime[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="<?= $overtimeData[$emp['id']] ?>" step="0.5" readonly>
                                            <small class="text-muted">(auto-calculated)</small>
                                        </td>
                                        <td>
                                            <input type="number" name="office_overtime_rate[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="95.63" step="0.01" readonly>
                                            <small class="text-muted">(510÷8×1.5)</small>
                                        </td>
                                        <td>
                                            <input type="number" name="office_overtime_pay[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="office_cash_advance[<?= $emp['id'] ?>]" class="form-control form-control-sm text-danger" value="<?= $cashAdvances[$emp['id']] ?>" step="0.01" readonly>
                                        </td>
                                        <td>
                                            <input type="number" name="office_gross[<?= $emp['id'] ?>]" class="form-control form-control-sm" value="0" step="0.01" readonly>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calculator me-2"></i>Calculate & Process Payroll
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const planterAttendanceByDate = <?= $selectedDept === 'Planters' ? json_encode($planterAttendanceByDate) : '{}' ?>;
        const overtimeMultiplier = <?= $overtimeMultiplier ?>;

        // Auto-calculate fields based on inputs
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('input[type="number"]');
            inputs.forEach(input => {
                input.addEventListener('change', calculatePayroll);
                input.addEventListener('keyup', calculatePayroll);
            });
        });

        function calculatePayroll() {
            const dept = document.querySelector('input[name="department"]').value;
            
            if (dept === 'Operations') {
                calculateOperations();
            } else if (dept === 'Planters') {
                calculatePlanters();
            } else if (dept === 'Office') {
                calculateOffice();
            }
        }

        function calculateOperations() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach(row => {
                const withOp = parseFloat(row.querySelector('input[name*="[ops_with_operation"]').value) || 0;
                const withoutOp = parseFloat(row.querySelector('input[name*="[ops_without_operation"]').value) || 0;
                const allowance = parseFloat(row.querySelector('input[name*="[ops_allowance"]').value) || 0;
                const overtime = parseFloat(row.querySelector('input[name*="[ops_overtime"]').value) || 0;

                const basicPay = (withOp * 250) + (withoutOp * 300);
                const totalDays = withOp + withoutOp;
                const dailySalary = totalDays > 0 ? basicPay / totalDays : 0;
                const overtimeRate = (dailySalary / 8) * 1.5;
                const overtimePay = overtime * overtimeRate;
                const grossPay = basicPay + allowance + overtimePay;

                row.querySelector('input[name*="[ops_overtime_rate"]').value = overtimeRate.toFixed(2);
                row.querySelector('input[name*="[ops_basic"]').value = basicPay.toFixed(2);
                row.querySelector('input[name*="[ops_gross"]').value = grossPay.toFixed(2);
            });
        }

        function calculatePlanters() {
            const ratePerBox = <?= $ratePerBox ?>;
            const attendanceByDate = typeof planterAttendanceByDate !== 'undefined' ? planterAttendanceByDate : {};
            const perDayShare = {};

            const boxInputs = document.querySelectorAll('[data-boxes-for]');
            boxInputs.forEach(input => {
                const date = input.dataset.boxesFor;
                const boxes = parseFloat(input.value) || 0;
                const presentInput = document.querySelector(`[data-present-for="${date}"]`);
                const present = presentInput ? parseFloat(presentInput.value) || 0 : 0;
                perDayShare[date] = present > 0 ? (boxes / present) * ratePerBox : 0;
            });
            
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach(row => {
                const empId = parseInt(row.querySelector('input[name="employee_id[]"]').value, 10);
                let daysPresent = 0;
                let periodEarnings = 0;

                Object.keys(perDayShare).forEach(date => {
                    const presentList = attendanceByDate[date] || [];
                    if (presentList.includes(empId)) {
                        periodEarnings += perDayShare[date];
                        daysPresent += 1;
                    }
                });

                const daysPresentInput = row.querySelector('input[name*="[planters_days_present"]');
                if (daysPresentInput) {
                    daysPresentInput.value = daysPresent;
                }

                const overtime = parseFloat(row.querySelector('input[name*="[planters_overtime"]').value) || 0;
                const dailyWage = daysPresent > 0 ? (periodEarnings / daysPresent) : 0;
                const overtimeRate = (dailyWage / 8) * 1.5;
                const overtimePay = overtime * overtimeRate;
                const grossPay = periodEarnings + overtimePay;

                row.querySelector('input[name*="[planters_daily_wage"]').value = dailyWage.toFixed(2);
                row.querySelector('input[name*="[planters_period_earnings"]').value = periodEarnings.toFixed(2);
                row.querySelector('input[name*="[planters_overtime_rate"]').value = overtimeRate.toFixed(2);
                row.querySelector('input[name*="[planters_overtime_pay"]').value = overtimePay.toFixed(2);
                row.querySelector('input[name*="[planters_gross"]').value = grossPay.toFixed(2);
            });
        }

        function calculateOffice() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach(row => {
                const fullDays = parseFloat(row.querySelector('input[name*="[office_full_days"]').value) || 0;
                const halfDays = parseFloat(row.querySelector('input[name*="[office_half_days"]').value) || 0;
                const overtime = parseFloat(row.querySelector('input[name*="[office_overtime"]').value) || 0;
                const dailyRate = 510;
                const overtimeRate = (510 / 8) * overtimeMultiplier;

                const basicPay = (fullDays * dailyRate) + (halfDays * dailyRate * 0.5);
                const overtimePay = overtime * overtimeRate;
                const grossPay = basicPay + overtimePay;

                row.querySelector('input[name*="[office_basic"]').value = basicPay.toFixed(2);
                row.querySelector('input[name*="[office_overtime_rate"]').value = overtimeRate.toFixed(2);
                row.querySelector('input[name*="[office_overtime_pay"]').value = overtimePay.toFixed(2);
                row.querySelector('input[name*="[office_gross"]').value = grossPay.toFixed(2);
            });
        }
    </script>
</body>
</html>
