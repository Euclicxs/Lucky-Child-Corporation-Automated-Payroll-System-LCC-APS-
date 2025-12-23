<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/payroll_helpers.php';

$department = $_POST['department'] ?? '';
$referenceDate = $_POST['reference_date'] ?? date('Y-m-d');
$employeeIds = $_POST['employee_id'] ?? [];

// Debug logging
$debugLog = "Department: $department\n";
$debugLog .= "Reference Date: $referenceDate\n";
$debugLog .= "Employee IDs: " . json_encode($employeeIds) . "\n";
$debugLog .= "POST Data: " . json_encode($_POST) . "\n";
error_log($debugLog);

// Get deductions
$deductionsResult = $pdo->query("SELECT name, amount FROM deductions WHERE is_active = 1")->fetchAll(PDO::FETCH_KEY_PAIR);

// Get payroll settings
$settingsQuery = $pdo->query("SELECT rate_per_box, overtime_multiplier FROM payroll_settings LIMIT 1")->fetch();
$ratePerBox = $settingsQuery['rate_per_box'] ?? 22;
$overtimeMultiplier = $settingsQuery['overtime_multiplier'] ?? 1.5;

$periodLength = ($department === 'Planters') ? 3 : 7; // Planters payroll is calculated over 3 days
$periodStart = date('Y-m-d', strtotime($referenceDate . ' -' . ($periodLength - 1) . ' days'));
$periodEnd = $referenceDate;

// Planters: map attendance per day for per-day payroll calculation
$planterAttendanceByDate = [];
if ($department === 'Planters') {
    $stmt = $pdo->prepare("
        SELECT date, employee_id 
        FROM attendance 
        WHERE employee_id IN (SELECT id FROM employees WHERE department = 'Planters' AND status = 'Active')
        AND date BETWEEN ? AND ?
    ");
    $stmt->execute([$periodStart, $periodEnd]);
    foreach ($stmt as $row) {
        $date = $row['date'];
        $empId = (int)$row['employee_id'];
        $planterAttendanceByDate[$date][] = $empId;
    }
}

try {
    $pdo->beginTransaction();

    foreach ($employeeIds as $empId) {
        $grossPay = 0;
        $basicPay = 0;
        $allowance = 0;
        $overtimePay = 0;
        
        $empLog = "\n=== Processing Employee ID: $empId ===\n";

        if ($department === 'Operations') {
            $withOp = floatval($_POST['ops_with_operation'][$empId] ?? 0);
            $withoutOp = floatval($_POST['ops_without_operation'][$empId] ?? 0);
            $allowanceInput = floatval($_POST['ops_allowance'][$empId] ?? 200);
            $overtime = floatval($_POST['ops_overtime'][$empId] ?? 0);

            // Get attendance records to apply day multipliers and undertime deductions
            $attStmt = $pdo->prepare("
                SELECT date, half_day, hours_worked FROM attendance 
                WHERE employee_id = ? AND date BETWEEN ? AND ?
                ORDER BY date
            ");
            $attStmt->execute([$empId, $periodStart, $periodEnd]);
            $attRecords = $attStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $basicPay = 0;
            $empLog .= "Operations Calculation:\n";
            
            foreach ($attRecords as $record) {
                $dayMultiplier = getDayMultiplier($pdo, $record['date']);
                $hoursWorked = floatval($record['hours_worked'] ?? 0);
                
                // Determine base rate (250 with op, 300 without op)
                $baseRate = ($withOp > 0 && $withoutOp > 0) ? 
                    (($withOp * 250 + $withoutOp * 300) / ($withOp + $withoutOp)) : 
                    ($withOp > 0 ? 250 : 300);
                
                // Calculate pay with multiplier and undertime deduction
                $payResult = calculatePayWithMultiplier($baseRate, $dayMultiplier['multiplier'], false, $hoursWorked, 8);
                $dayPay = $payResult['pay'];
                $basicPay += $dayPay;
                
                $empLog .= "  {$record['date']}: {$dayMultiplier['day_type']} - {$payResult['details']} = ₱$dayPay\n";
            }
            
            $totalDays = $withOp + $withoutOp;
            $dailySalary = count($attRecords) > 0 ? $basicPay / count($attRecords) : 0;
            $overtimeRate = ($dailySalary / 8) * $overtimeMultiplier;
            $allowance = $allowanceInput;
            $overtimePay = $overtime * $overtimeRate;
            $grossPay = $basicPay + $allowance + $overtimePay;
            
            $empLog .= "Basic Pay (with multipliers & undertime): ₱$basicPay\n";

        } elseif ($department === 'Planters') {
            $dailyBoxes = $_POST['daily_boxes'] ?? [];
            $dailyPresent = $_POST['daily_present'] ?? [];
            // Rate per box and multiplier are already fetched at top
            $overtime = floatval($_POST['planters_overtime'][$empId] ?? 0);

            $periodEarnings = 0;
            $daysPresent = 0;

            $empLog .= "Planters Calculation:\n";
            $empLog .= "Daily Boxes: " . json_encode($dailyBoxes) . "\n";
            $empLog .= "Daily Present (input): " . json_encode($dailyPresent) . "\n";
            $empLog .= "Overtime Hours: $overtime\n";
            
            // Iterate through each day in the period to avoid missing days
            $cursorDate = $periodStart;
            while ($cursorDate <= $periodEnd) {
                $boxes = floatval($dailyBoxes[$cursorDate] ?? 0);
                $presentCount = floatval($dailyPresent[$cursorDate] ?? 0);
                $presentList = $planterAttendanceByDate[$cursorDate] ?? [];

                // Fallback: if present count not provided, use attendance list count
                if ($presentCount <= 0 && !empty($presentList)) {
                    $presentCount = count($presentList);
                }

                // Skip if employee wasn't present or no present crew recorded
                if ($presentCount <= 0 || !in_array((int)$empId, $presentList, true)) {
                    $cursorDate = date('Y-m-d', strtotime($cursorDate . ' +1 day'));
                    continue;
                }

                // Get day multiplier
                $dayMultiplier = getDayMultiplier($pdo, $cursorDate);
                
                // Calculate per-employee share with multiplier
                $baseShare = ($boxes * $ratePerBox) / $presentCount;
                $multipliedShare = $baseShare * $dayMultiplier['multiplier'];
                $periodEarnings += $multipliedShare;
                $daysPresent++;

                $empLog .= "Date $cursorDate ({$dayMultiplier['day_type']}): boxes=$boxes present=$presentCount " .
                    "base_share=$baseShare × {$dayMultiplier['multiplier']} = $multipliedShare\n";

                $cursorDate = date('Y-m-d', strtotime($cursorDate . ' +1 day'));
            }

            $dailyWage = $daysPresent > 0 ? $periodEarnings / $daysPresent : 0;
            $basicPay = $periodEarnings;
            $overtimeRate = ($dailyWage / 8) * $overtimeMultiplier;
            $overtimePay = $overtime * $overtimeRate;
            $grossPay = $basicPay + $overtimePay;
            
            $empLog .= "Days Present: $daysPresent\n";
            $empLog .= "Rate per Box: $ratePerBox\n";
            $empLog .= "Daily Wage (avg): $dailyWage\n";
            $empLog .= "Basic Pay (with multipliers): $basicPay\n";
            $empLog .= "Overtime Rate: $overtimeRate\n";
            $empLog .= "Overtime Pay: $overtimePay\n";
            $empLog .= "Gross Pay: $grossPay\n";

        } elseif ($department === 'Office') {
            $fullDays = floatval($_POST['office_full_days'][$empId] ?? 0);
            $halfDays = floatval($_POST['office_half_days'][$empId] ?? 0);
            $overtime = floatval($_POST['office_overtime'][$empId] ?? 0);
            $dailyRate = 510;

            // Get attendance records to apply day multipliers and undertime deductions
            $attStmt = $pdo->prepare("
                SELECT date, half_day, hours_worked FROM attendance 
                WHERE employee_id = ? AND date BETWEEN ? AND ?
                ORDER BY date
            ");
            $attStmt->execute([$empId, $periodStart, $periodEnd]);
            $attRecords = $attStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $basicPay = 0;
            $empLog .= "Office Calculation:\n";
            
            foreach ($attRecords as $record) {
                $dayMultiplier = getDayMultiplier($pdo, $record['date']);
                $hoursWorked = floatval($record['hours_worked'] ?? 0);
                
                // Calculate pay with multiplier and undertime deduction
                $payResult = calculatePayWithMultiplier($dailyRate, $dayMultiplier['multiplier'], false, $hoursWorked, 8);
                $dayPay = $payResult['pay'];
                $basicPay += $dayPay;
                
                $empLog .= "  {$record['date']}: {$dayMultiplier['day_type']} - {$payResult['details']} = ₱$dayPay\n";
            }
            
            $overtimeRate = ($dailyRate / 8) * $overtimeMultiplier;
            $overtimePay = $overtime * $overtimeRate;
            $grossPay = $basicPay + $overtimePay;
            
            $empLog .= "Basic Pay (with multipliers & undertime): ₱$basicPay\n";
        }

        // Calculate deductions
        $totalDeductions = 0;
        $sssDeduction = $deductionsResult['SSS'] ?? 0;
        $pagibigDeduction = $deductionsResult['Pag-IBIG'] ?? 0;
        $philhealthDeduction = $deductionsResult['PhilHealth'] ?? 0;

        // Get approved advance payments
        $advancesStmt = $pdo->prepare("SELECT id, amount FROM advance_payments WHERE employee_id = ? AND status = 'Approved'");
        $advancesStmt->execute([$empId]);
        $advances = $advancesStmt->fetchAll();

        $cashAdvanceDeduction = 0;
        $advanceIds = [];
        foreach ($advances as $adv) {
            $cashAdvanceDeduction += $adv['amount'];
            $advanceIds[] = $adv['id'];
        }
        
        $empLog .= "Cash Advance Deduction: ₱$cashAdvanceDeduction\n";

        $totalDeductions = $sssDeduction + $pagibigDeduction + $philhealthDeduction + $cashAdvanceDeduction;

        $netPay = $grossPay - $totalDeductions;

        // Check if payroll record exists
        $existing = $pdo->prepare("SELECT id FROM payroll WHERE employee_id = ? AND period_start = ? AND period_end = ?");
        $existing->execute([$empId, $periodStart, $periodEnd]);
        $existingRecord = $existing->fetch();

        if ($existingRecord) {
            // Update existing record
            $stmt = $pdo->prepare("
                UPDATE payroll 
                SET basic_pay = ?, overtime_pay = ?, allowance = ?, gross_pay = ?, 
                    sss_deduction = ?, pagibig_deduction = ?, philhealth_deduction = ?, 
                    total_deductions = ?, net_pay = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $basicPay, $overtimePay, $allowance, $grossPay,
                $sssDeduction, $pagibigDeduction, $philhealthDeduction,
                $totalDeductions, $netPay, $existingRecord['id']
            ]);
        } else {
            // Create new record
            $stmt = $pdo->prepare("
                INSERT INTO payroll 
                (employee_id, period_start, period_end, basic_pay, overtime_pay, allowance, gross_pay, 
                 sss_deduction, pagibig_deduction, philhealth_deduction, total_deductions, net_pay, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $empId, $periodStart, $periodEnd, $basicPay, $overtimePay, $allowance, $grossPay,
                $sssDeduction, $pagibigDeduction, $philhealthDeduction, $totalDeductions, $netPay
            ]);
        }
        
        // Mark advances as deducted
        if (!empty($advanceIds)) {
            $idsPlaceholder = implode(',', array_map('intval', $advanceIds)); // Sanitize IDs
            $updateAdv = $pdo->prepare("UPDATE advance_payments SET status = 'Deducted', deduction_date = NOW() WHERE id IN ($idsPlaceholder)");
            $updateAdv->execute();
            $empLog .= "Marked advances as deducted: " . json_encode($advanceIds) . "\n";
        }
        
        error_log($empLog);
    }

    $pdo->commit();
    error_log("Payroll processing completed successfully for $department department\n");
    header('Location: payroll_calculator.php?department=' . urlencode($department) . '&date=' . urlencode($referenceDate) . '&success=Payroll calculated successfully');
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: payroll_calculator.php?department=' . urlencode($department) . '&date=' . urlencode($referenceDate) . '&error=' . urlencode($e->getMessage()));
    exit;
}
?>
