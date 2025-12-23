<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Get employee info
$userStmt = $pdo->prepare("SELECT employee_code FROM users WHERE id = ?");
$userStmt->execute([$_SESSION['user_id']]);
$userRecord = $userStmt->fetch();

$employee = $pdo->prepare("SELECT * FROM employees WHERE employee_code = ?");
$employee->execute([$userRecord['employee_code']]);
$emp = $employee->fetch();

// Get all payroll records for this employee, ordered by most recent first
$payrollStmt = $pdo->prepare("
    SELECT * FROM payroll 
    WHERE employee_id = ? 
    ORDER BY period_end DESC
");
$payrollStmt->execute([$emp['id']]);
$payrollRecords = $payrollStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslips - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08); }
        .card:hover { box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12); }
        .card-header { border-bottom: 1px solid #e5e7eb; font-weight: 600; background-color: transparent; }
        .table th { font-size: 12px; text-transform: uppercase; letter-spacing: 0.3px; color: #6b7280; border-bottom: 2px solid #e5e7eb; }
        .badge { padding: 6px 10px; font-size: 11px; border-radius: 999px; }
        .payslip-amount { font-weight: 600; color: #1f2937; }
        .payslip-row { padding: 12px 0; border-bottom: 1px solid #e5e7eb; }
        .payslip-row:last-child { border-bottom: none; }
        .payslip-label { color: #6b7280; font-size: 14px; }
        .payslip-value { font-weight: 600; color: #1f2937; font-size: 14px; }
        .net-pay-section { background-color: #f0fdf4; border: 2px solid #22c55e; border-radius: 8px; padding: 16px; margin-top: 16px; }
        .net-pay-label { color: #16a34a; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
        .net-pay-amount { color: #16a34a; font-size: 28px; font-weight: 700; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <i class="fas fa-building me-2"></i>LCC APS - Payslips
            </span>
            <div class="d-flex align-items-center gap-3">
                <div class="text-white">
                    <small class="d-block">Welcome back,</small>
                    <strong><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></strong>
                </div>
                <a href="dashboard.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
                <a href="../auth/logout.php" class="btn btn-danger btn-sm">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="mb-4">
            <h2><i class="fas fa-file-invoice-dollar me-2"></i>My Payslips</h2>
        </div>

        <?php if (empty($payrollRecords)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                No payslips available yet. Payslips will appear here once your payroll has been processed.
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($payrollRecords as $payroll): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>
                                <i class="fas fa-calendar me-2"></i>
                                <?= date('M d, Y', strtotime($payroll['period_start'])) ?> - <?= date('M d, Y', strtotime($payroll['period_end'])) ?>
                            </span>
                            <span class="badge bg-<?= $payroll['status'] === 'Paid' ? 'success' : 'warning' ?>">
                                <?= $payroll['status'] ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <!-- Earnings Section -->
                            <h6 class="text-muted mb-3"><i class="fas fa-plus-circle me-2"></i>Earnings</h6>
                            
                            <div class="payslip-row">
                                <div class="payslip-label">Basic Pay</div>
                                <div class="payslip-value">₱<?= number_format($payroll['basic_pay'], 2) ?></div>
                            </div>
                            
                            <?php if ($payroll['allowance'] > 0): ?>
                            <div class="payslip-row">
                                <div class="payslip-label">Allowance</div>
                                <div class="payslip-value">₱<?= number_format($payroll['allowance'], 2) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($payroll['overtime_pay'] > 0): ?>
                            <div class="payslip-row">
                                <div class="payslip-label">Overtime Pay</div>
                                <div class="payslip-value">₱<?= number_format($payroll['overtime_pay'], 2) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="payslip-row" style="border-bottom: 2px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 12px;">
                                <div class="payslip-label"><strong>Gross Pay</strong></div>
                                <div class="payslip-value"><strong>₱<?= number_format($payroll['gross_pay'], 2) ?></strong></div>
                            </div>
                            
                            <!-- Deductions Section -->
                            <h6 class="text-muted mb-3"><i class="fas fa-minus-circle me-2"></i>Deductions</h6>
                            
                            <?php if ($payroll['sss_deduction'] > 0): ?>
                            <div class="payslip-row">
                                <div class="payslip-label">SSS Deduction</div>
                                <div class="payslip-value text-danger">-₱<?= number_format($payroll['sss_deduction'], 2) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($payroll['pagibig_deduction'] > 0): ?>
                            <div class="payslip-row">
                                <div class="payslip-label">Pag-IBIG Deduction</div>
                                <div class="payslip-value text-danger">-₱<?= number_format($payroll['pagibig_deduction'], 2) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($payroll['philhealth_deduction'] > 0): ?>
                            <div class="payslip-row">
                                <div class="payslip-label">PhilHealth Deduction</div>
                                <div class="payslip-value text-danger">-₱<?= number_format($payroll['philhealth_deduction'], 2) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php 
                            $otherDeductions = $payroll['total_deductions'] - ($payroll['sss_deduction'] + $payroll['pagibig_deduction'] + $payroll['philhealth_deduction']);
                            if ($otherDeductions > 0.01): 
                            ?>
                            <div class="payslip-row">
                                <div class="payslip-label">Cash Advance / Others</div>
                                <div class="payslip-value text-danger">-₱<?= number_format($otherDeductions, 2) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Net Pay Section -->
                            <div class="net-pay-section">
                                <div class="net-pay-label">Net Pay</div>
                                <div class="net-pay-amount">₱<?= number_format($payroll['net_pay'], 2) ?></div>
                            </div>
                            
                            <!-- Payment Status -->
                            <div class="mt-3">
                                <?php if ($payroll['status'] === 'Paid' && $payroll['paid_at']): ?>
                                    <div class="alert alert-success mb-0">
                                        <i class="fas fa-check-circle me-2"></i>
                                        <strong>Paid on:</strong> <?= date('F d, Y h:i A', strtotime($payroll['paid_at'])) ?>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning mb-0">
                                        <i class="fas fa-hourglass-half me-2"></i>
                                        <strong>Status:</strong> Pending Payment
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
