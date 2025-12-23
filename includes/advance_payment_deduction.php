<?php
/**
 * Advance Payment Deduction Handler
 * Automatically deducts approved advance payments from next Saturday's payroll
 */

function applyAdvancePaymentDeductions($pdo, $employeeId, $payrollId) {
    try {
        // Get approved advance payments for this employee
        $advStmt = $pdo->prepare("
            SELECT * FROM advance_payments 
            WHERE employee_id = ? AND status = 'Approved' AND deducted_at IS NULL
            ORDER BY approved_at ASC
        ");
        $advStmt->execute([$employeeId]);
        $advances = $advStmt->fetchAll();
        
        if (empty($advances)) {
            return ['success' => true, 'deducted' => 0, 'message' => 'No advances to deduct'];
        }
        
        // Get current payroll record
        $payStmt = $pdo->prepare("SELECT * FROM payroll WHERE id = ?");
        $payStmt->execute([$payrollId]);
        $payroll = $payStmt->fetch();
        
        if (!$payroll) {
            return ['success' => false, 'message' => 'Payroll record not found'];
        }
        
        $totalDeduction = 0;
        $deductedAdvances = [];
        
        // Calculate total deductions
        foreach ($advances as $advance) {
            $totalDeduction += $advance['amount'];
            $deductedAdvances[] = $advance['id'];
        }
        
        // Update payroll with deductions
        $newNetPay = $payroll['net_pay'] - $totalDeduction;
        $newTotalDeductions = $payroll['total_deductions'] + $totalDeduction;
        
        $updateStmt = $pdo->prepare("
            UPDATE payroll 
            SET total_deductions = ?, net_pay = ?, advance_payment_deduction = ?
            WHERE id = ?
        ");
        $updateStmt->execute([$newTotalDeductions, $newNetPay, $totalDeduction, $payrollId]);
        
        // Mark advances as deducted
        foreach ($deductedAdvances as $advId) {
            $markStmt = $pdo->prepare("
                UPDATE advance_payments 
                SET status = 'Deducted', deducted_at = NOW()
                WHERE id = ?
            ");
            $markStmt->execute([$advId]);
        }
        
        return [
            'success' => true,
            'deducted' => count($deductedAdvances),
            'amount' => $totalDeduction,
            'message' => 'Advance payments deducted successfully'
        ];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

/**
 * Get pending advance payments for an employee
 */
function getPendingAdvances($pdo, $employeeId) {
    $stmt = $pdo->prepare("
        SELECT * FROM advance_payments 
        WHERE employee_id = ? AND status IN ('Pending', 'Approved')
        ORDER BY requested_at DESC
    ");
    $stmt->execute([$employeeId]);
    return $stmt->fetchAll();
}

/**
 * Get advance payment history for an employee
 */
function getAdvancePaymentHistory($pdo, $employeeId) {
    $stmt = $pdo->prepare("
        SELECT * FROM advance_payments 
        WHERE employee_id = ?
        ORDER BY requested_at DESC
    ");
    $stmt->execute([$employeeId]);
    return $stmt->fetchAll();
}

/**
 * Get total deducted advances for an employee
 */
function getTotalDeductedAdvances($pdo, $employeeId) {
    $stmt = $pdo->prepare("
        SELECT SUM(amount) as total FROM advance_payments 
        WHERE employee_id = ? AND status = 'Deducted'
    ");
    $stmt->execute([$employeeId]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}
?>
