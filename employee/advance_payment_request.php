<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/auto_setup_advance_payments.php';

// Get employee info
$stmt = $pdo->prepare("SELECT * FROM employees WHERE employee_code = ?");
$stmt->execute([$_SESSION['employee_code']]);
$employee = $stmt->fetch();

if (!$employee) {
    header('Location: ../index.php');
    exit;
}

// Calculate employment tenure
$hireDate = new DateTime($employee['hiring_date']);
$today = new DateTime();
$interval = $today->diff($hireDate);
$monthsEmployed = ($interval->y * 12) + $interval->m;

// Check if employee is eligible for advance payment
$isEligible = $monthsEmployed >= 3;
$canRequestAdvance = $isEligible || $employee['advance_payment_allowed'];

// Get pending advance payments
$pendingStmt = $pdo->prepare("
    SELECT * FROM advance_payments 
    WHERE employee_id = ? AND status IN ('Pending', 'Approved')
    ORDER BY requested_at DESC
");
$pendingStmt->execute([$employee['id']]);
$pendingAdvances = $pendingStmt->fetchAll();

// Get latest payroll for reference (weekly wages)
$payrollStmt = $pdo->prepare("
    SELECT * FROM payroll 
    WHERE employee_id = ? 
    ORDER BY period_end DESC 
    LIMIT 1
");
$payrollStmt->execute([$employee['id']]);
$latestPayroll = $payrollStmt->fetch();

// Calculate maximum advance based on department
$departmentLimits = [
    'Operations' => 0.50,  // 50% of weekly wages
    'Planters' => 0.40,    // 40% of weekly wages
    'Office' => 0.60       // 60% of weekly wages
];

$department = $employee['department'] ?? 'Operations';
$limitPercentage = $departmentLimits[$department] ?? 0.50;
$weeklyWages = $latestPayroll ? $latestPayroll['net_pay'] : 0;
$maxAdvanceAmount = $weeklyWages * $limitPercentage;

// Handle advance payment request
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_advance'])) {
    $amount = floatval($_POST['amount'] ?? 0);
    $reason = $_POST['reason'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if ($amount <= 0) {
        $error = "Amount must be greater than 0";
    } elseif (empty($reason)) {
        $error = "Please provide a reason for the advance payment";
    } elseif (!$latestPayroll) {
        $error = "No payroll record found. Please contact admin.";
    } elseif ($amount > $maxAdvanceAmount) {
        $error = "Advance amount cannot exceed ₱" . number_format($maxAdvanceAmount, 2) . " (" . ($limitPercentage * 100) . "% of weekly wages for " . $department . " department)";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Create advance payment request
            $insertStmt = $pdo->prepare("
                INSERT INTO advance_payments (employee_id, amount, reason, notes, status, requested_at)
                VALUES (?, ?, ?, ?, 'Pending', NOW())
            ");
            $insertStmt->execute([$employee['id'], $amount, $reason, $notes]);
            $advanceId = $pdo->lastInsertId();
            
            // Send notification to all admins
            $adminStmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin'");
            $adminStmt->execute();
            $admins = $adminStmt->fetchAll();
            
            foreach ($admins as $admin) {
                $notifStmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, type, title, message, reference_id, created_at)
                    VALUES (?, 'advance_payment_request', 'New Advance Payment Request', ?, ?, NOW())
                ");
                $notifStmt->execute([
                    $admin['id'],
                    $employee['first_name'] . ' ' . $employee['last_name'] . ' requested ₱' . number_format($amount, 2) . ' advance payment',
                    $advanceId
                ]);
            }
            
            $pdo->commit();
            $success = "Advance payment request submitted successfully. Admin will review your request.";
            
            // Refresh pending advances
            $pendingStmt->execute([$employee['id']]);
            $pendingAdvances = $pendingStmt->fetchAll();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error submitting request: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advance Payment Request - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h2><i class="fas fa-money-bill-wave me-2"></i>Advance Payment Request</h2>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Eligibility Status -->
        <div class="card mb-4">
            <div class="card-header bg-<?= $canRequestAdvance ? 'success' : 'warning' ?> text-white">
                <h5 class="mb-0">
                    <i class="fas fa-<?= $canRequestAdvance ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
                    Eligibility Status & Payment Information
                </h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Employment Duration:</strong> <?= $monthsEmployed ?> months</p>
                        <p><strong>Hire Date:</strong> <?= date('M d, Y', strtotime($employee['hiring_date'])) ?></p>
                        <p><strong>Status:</strong> 
                            <?php if ($isEligible): ?>
                                <span class="badge bg-success">Eligible (3+ months)</span>
                            <?php elseif ($employee['advance_payment_allowed']): ?>
                                <span class="badge bg-info">Admin Approved</span>
                            <?php else: ?>
                                <span class="badge bg-warning">Not Eligible Yet</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Payment Day:</strong> <span class="badge bg-success"><i class="fas fa-calendar-check me-1"></i>Every Saturday</span></p>
                        <p><strong>Rest Day:</strong> <span class="badge bg-info"><i class="fas fa-bed me-1"></i>Every Sunday</span></p>
                        <p><strong>Can Request Advance:</strong> 
                            <span class="badge bg-<?= $canRequestAdvance ? 'success' : 'danger' ?>">
                                <?= $canRequestAdvance ? 'Yes' : 'No' ?>
                            </span>
                        </p>
                    </div>
                </div>
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    All employees receive their regular payments every <strong>Saturday</strong> at the end of the work week. Approved advance payments are deducted from your next Saturday payment.
                </div>
            </div>
        </div>

        <!-- Request Form -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Request Advance Payment</h5>
            </div>
            <div class="card-body">
                <?php if (!$isEligible && !$employee['advance_payment_allowed']): ?>
                <div class="alert alert-warning mb-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Not Eligible Yet</strong><br>
                    You will be eligible on <strong><?= date('M d, Y', strtotime($employee['hiring_date'] . ' +3 months')) ?></strong>. 
                    However, you can still submit a request for admin approval (e.g., for emergency situations).
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Amount (₱)</label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="0" max="<?= $maxAdvanceAmount ?>" required>
                                <?php if ($latestPayroll): ?>
                                    <small class="text-muted">
                                        Weekly Wages: ₱<?= number_format($weeklyWages, 2) ?><br>
                                        Maximum (<?= ($limitPercentage * 100) ?>% for <?= $department ?>): ₱<?= number_format($maxAdvanceAmount, 2) ?>
                                    </small>
                                <?php else: ?>
                                    <small class="text-danger">No payroll record found</small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Reason</label>
                                <select name="reason" class="form-select" required>
                                    <option value="">Select reason...</option>
                                    <option value="Emergency">Emergency</option>
                                    <option value="Medical">Medical</option>
                                    <option value="Family">Family</option>
                                    <option value="Education">Education</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Additional Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Provide any additional details..."></textarea>
                    </div>
                    <button type="submit" name="request_advance" class="btn btn-primary" <?= !$latestPayroll ? 'disabled' : '' ?>>
                        <i class="fas fa-paper-plane me-2"></i>Submit Request
                    </button>
                </form>
            </div>
        </div>

        <!-- Pending Requests -->
        <?php if (!empty($pendingAdvances)): ?>
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-hourglass-half me-2"></i>Your Advance Payment Requests</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Amount</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Requested</th>
                                <th>Approved</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingAdvances as $advance): ?>
                            <tr>
                                <td><strong>₱<?= number_format($advance['amount'], 2) ?></strong></td>
                                <td><?= htmlspecialchars($advance['reason']) ?></td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $advance['status'] === 'Approved' ? 'success' : 
                                        ($advance['status'] === 'Rejected' ? 'danger' : 'warning')
                                    ?>">
                                        <?= $advance['status'] ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($advance['requested_at'])) ?></td>
                                <td><?= $advance['approved_at'] ? date('M d, Y', strtotime($advance['approved_at'])) : '-' ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
