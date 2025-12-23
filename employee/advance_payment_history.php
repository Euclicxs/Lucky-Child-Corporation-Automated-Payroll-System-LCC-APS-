<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Get employee info
$stmt = $pdo->prepare("SELECT * FROM employees WHERE employee_code = ?");
$stmt->execute([$_SESSION['employee_code']]);
$employee = $stmt->fetch();

if (!$employee) {
    header('Location: ../index.php');
    exit;
}

// Get all advance payment requests (history)
$historyStmt = $pdo->prepare("
    SELECT * FROM advance_payments 
    WHERE employee_id = ?
    ORDER BY requested_at DESC
");
$historyStmt->execute([$employee['id']]);
$allAdvances = $historyStmt->fetchAll();

// Separate by status
$pending = array_filter($allAdvances, fn($a) => $a['status'] === 'Pending');
$approved = array_filter($allAdvances, fn($a) => $a['status'] === 'Approved');
$rejected = array_filter($allAdvances, fn($a) => $a['status'] === 'Rejected');
$deducted = array_filter($allAdvances, fn($a) => $a['status'] === 'Deducted');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advance Payment History - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h2><i class="fas fa-history me-2"></i>Advance Payment History</h2>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Pending</h5>
                        <h2 class="text-warning"><?= count($pending) ?></h2>
                        <small class="text-muted">Awaiting approval</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Approved</h5>
                        <h2 class="text-success"><?= count($approved) ?></h2>
                        <small class="text-muted">₱<?= number_format(array_sum(array_column($approved, 'amount')), 2) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Deducted</h5>
                        <h2 class="text-info"><?= count($deducted) ?></h2>
                        <small class="text-muted">₱<?= number_format(array_sum(array_column($deducted, 'amount')), 2) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Rejected</h5>
                        <h2 class="text-danger"><?= count($rejected) ?></h2>
                        <small class="text-muted">Not approved</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Requests -->
        <?php if (!empty($pending)): ?>
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-hourglass-half me-2"></i>Pending Requests (<?= count($pending) ?>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Amount</th>
                                <th>Reason</th>
                                <th>Notes</th>
                                <th>Requested</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending as $advance): ?>
                            <tr>
                                <td><strong>₱<?= number_format($advance['amount'], 2) ?></strong></td>
                                <td><?= htmlspecialchars($advance['reason']) ?></td>
                                <td>
                                    <?php if (!empty($advance['notes'])): ?>
                                        <small><?= htmlspecialchars(substr($advance['notes'], 0, 50)) ?><?= strlen($advance['notes']) > 50 ? '...' : '' ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('M d, Y H:i', strtotime($advance['requested_at'])) ?></td>
                                <td><span class="badge bg-warning">Pending</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Approved Requests -->
        <?php if (!empty($approved)): ?>
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>Approved Requests (<?= count($approved) ?>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Amount</th>
                                <th>Reason</th>
                                <th>Notes</th>
                                <th>Requested</th>
                                <th>Approved</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($approved as $advance): ?>
                            <tr>
                                <td><strong>₱<?= number_format($advance['amount'], 2) ?></strong></td>
                                <td><?= htmlspecialchars($advance['reason']) ?></td>
                                <td>
                                    <?php if (!empty($advance['notes'])): ?>
                                        <small><?= htmlspecialchars(substr($advance['notes'], 0, 50)) ?><?= strlen($advance['notes']) > 50 ? '...' : '' ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('M d, Y', strtotime($advance['requested_at'])) ?></td>
                                <td><?= $advance['approved_at'] ? date('M d, Y', strtotime($advance['approved_at'])) : '-' ?></td>
                                <td><span class="badge bg-success">Approved</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Deducted Requests -->
        <?php if (!empty($deducted)): ?>
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Deducted from Payroll (<?= count($deducted) ?>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Amount</th>
                                <th>Reason</th>
                                <th>Requested</th>
                                <th>Approved</th>
                                <th>Deducted</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($deducted as $advance): ?>
                            <tr>
                                <td><strong>₱<?= number_format($advance['amount'], 2) ?></strong></td>
                                <td><?= htmlspecialchars($advance['reason']) ?></td>
                                <td><?= date('M d, Y', strtotime($advance['requested_at'])) ?></td>
                                <td><?= $advance['approved_at'] ? date('M d, Y', strtotime($advance['approved_at'])) : '-' ?></td>
                                <td><?= $advance['deduction_date'] ? date('M d, Y', strtotime($advance['deduction_date'])) : '-' ?></td>
                                <td><span class="badge bg-info">Deducted</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Rejected Requests -->
        <?php if (!empty($rejected)): ?>
        <div class="card mb-4">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="fas fa-times-circle me-2"></i>Rejected Requests (<?= count($rejected) ?>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Amount</th>
                                <th>Reason</th>
                                <th>Requested</th>
                                <th>Rejection Reason</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rejected as $advance): ?>
                            <tr>
                                <td><strong>₱<?= number_format($advance['amount'], 2) ?></strong></td>
                                <td><?= htmlspecialchars($advance['reason']) ?></td>
                                <td><?= date('M d, Y', strtotime($advance['requested_at'])) ?></td>
                                <td>
                                    <?php if (!empty($advance['reject_reason'])): ?>
                                        <small><?= htmlspecialchars($advance['reject_reason']) ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-danger">Rejected</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- No History -->
        <?php if (empty($allAdvances)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            You have no advance payment requests yet. <a href="advance_payment_request.php">Submit a request</a>
        </div>
        <?php endif; ?>

        <div class="mt-4">
            <a href="advance_payment_request.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>New Request
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
