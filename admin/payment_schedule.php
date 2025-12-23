<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/auto_setup_advance_payments.php';

// Get current payment settings
$settingsStmt = $pdo->query("SELECT * FROM payroll_settings LIMIT 1");
$settings = $settingsStmt->fetch();

// If no settings exist, create default
if (!$settings) {
    $pdo->exec("INSERT INTO payroll_settings (payment_day) VALUES (6)");
    $settingsStmt = $pdo->query("SELECT * FROM payroll_settings LIMIT 1");
    $settings = $settingsStmt->fetch();
}

$paymentDay = $settings['payment_day'] ?? 6;

// ENFORCE: Payment day is ALWAYS Saturday (6th day) for all employees
// This ensures consistent payment at end of work week (Sunday is rest day)
if ($paymentDay != 6) {
    $stmt = $pdo->prepare("UPDATE payroll_settings SET payment_day = 6 LIMIT 1");
    $stmt->execute();
    $paymentDay = 6;
}

// Handle update (disabled - payment day is fixed to Saturday)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment_day'])) {
    $success = "✓ Payment day is FIXED to Saturday (6th day) for all employees. This ensures consistent payment at the end of the work week, with Sunday as the rest day.";
}

// Calculate next payment date
$dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$today = new DateTime();
$currentDayOfWeek = intval($today->format('N')); // 1 = Monday, 7 = Sunday

$daysUntilPayment = ($paymentDay - $currentDayOfWeek + 7) % 7;
if ($daysUntilPayment === 0) {
    $daysUntilPayment = 7;
}

$nextPaymentDate = clone $today;
$nextPaymentDate->modify("+$daysUntilPayment days");

// Get employees and their payment eligibility
$employeesStmt = $pdo->prepare("
    SELECT e.*, 
           COUNT(DISTINCT a.date) as days_present,
           SUM(p.net_pay) as total_pending_pay
    FROM employees e
    LEFT JOIN attendance a ON e.id = a.employee_id AND a.date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    LEFT JOIN payroll p ON e.id = p.employee_id AND p.status = 'Pending'
    WHERE e.status = 'Active'
    GROUP BY e.id
    ORDER BY e.first_name
");
$employeesStmt->execute();
$employees = $employeesStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Schedule - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h2><i class="fas fa-calendar-check me-2"></i>Payment Schedule</h2>

        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Payment Day Settings (FIXED) -->
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Payment Day Settings (FIXED)</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info mb-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Payment Day is Fixed to Saturday (6th Day)</strong><br>
                    All employees receive their payments on Saturday at the end of the work week. Sunday is the designated rest day.
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label"><strong>Fixed Payment Day</strong></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-calendar-check text-success"></i></span>
                            <input type="text" class="form-control" value="Saturday (Day 6)" disabled>
                        </div>
                        <small class="text-muted">This setting cannot be changed. All employees are paid on Saturday.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><strong>Rest Day</strong></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-bed text-info"></i></span>
                            <input type="text" class="form-control" value="Sunday (Day 7)" disabled>
                        </div>
                        <small class="text-muted">Employees rest on Sunday. No work scheduled.</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Next Payment Information -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body text-center">
                        <h5 class="card-title">Current Payment Day</h5>
                        <h2 class="text-primary"><?= $dayNames[$paymentDay - 1] ?></h2>
                        <small class="text-muted">Day <?= $paymentDay ?> of the week</small>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body text-center">
                        <h5 class="card-title">Next Payment Date</h5>
                        <h2 class="text-success"><?= $nextPaymentDate->format('M d, Y') ?></h2>
                        <small class="text-muted"><?= $daysUntilPayment ?> day<?= $daysUntilPayment !== 1 ? 's' : '' ?> away</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Rules -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Payment Rules & Schedule</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6><i class="fas fa-check-circle text-success me-2"></i>Payment Schedule</h6>
                        <ul class="mb-0">
                            <li><strong>Payment Day:</strong> Every Saturday (6th day of week)</li>
                            <li><strong>Rest Day:</strong> Every Sunday (7th day of week)</li>
                            <li><strong>Frequency:</strong> Weekly payments for all employees</li>
                            <li><strong>Consistency:</strong> Same day every week for all departments</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fas fa-money-bill-wave text-warning me-2"></i>Advance Payments</h6>
                        <ul class="mb-0">
                            <li><strong>Eligibility:</strong> 3+ months tenure or admin approval</li>
                            <li><strong>Deduction:</strong> From next Saturday's payment</li>
                            <li><strong>Emergency:</strong> Admin can override tenure requirement</li>
                            <li><strong>Maximum:</strong> Limited to latest net pay amount</li>
                        </ul>
                    </div>
                </div>
                <div class="alert alert-success mb-0">
                    <i class="fas fa-calendar-check me-2"></i>
                    <strong>All employees receive payments on Saturday</strong> at the end of the work week, ensuring consistent and fair payment distribution across all departments and positions.
                </div>
            </div>
        </div>

        <!-- Employee Payment Status -->
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-users me-2"></i>Employee Payment Status</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Days Present (This Week)</th>
                                <th>Pending Payment</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($emp['employee_code']) ?></strong><br>
                                    <small><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($emp['department']) ?></td>
                                <td><?= $emp['days_present'] ?? 0 ?> days</td>
                                <td>
                                    <?php if ($emp['total_pending_pay']): ?>
                                        <strong>₱<?= number_format($emp['total_pending_pay'], 2) ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($emp['total_pending_pay']): ?>
                                        <span class="badge bg-warning">Pending Payment</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Paid</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
