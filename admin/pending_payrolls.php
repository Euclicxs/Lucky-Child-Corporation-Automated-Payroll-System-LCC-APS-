<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Handle Quick Pay
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_employee'])) {
    $payrollId = $_POST['payroll_id'];
    $stmt = $pdo->prepare("UPDATE payroll SET status = 'Paid', paid_at = NOW() WHERE id = ?");
    $stmt->execute([$payrollId]);
    header('Location: pending_payrolls.php?success=Employee paid successfully');
    exit;
}

// Get filters
$search = $_GET['search'] ?? '';
$department = $_GET['department'] ?? '';
$sortBy = $_GET['sort'] ?? 'period_end';
$sortOrder = $_GET['order'] ?? 'DESC';

// Build query
$where = "WHERE p.status = 'Pending'";
$params = [];

if ($search) {
    $where .= " AND (e.employee_code LIKE ? OR e.first_name LIKE ? OR e.last_name LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if ($department) {
    $where .= " AND e.department = ?";
    $params[] = $department;
}

// Validate sort parameters
$validSortFields = ['period_end', 'gross_pay', 'net_pay', 'first_name'];
$validOrders = ['ASC', 'DESC'];
if (!in_array($sortBy, $validSortFields)) $sortBy = 'period_end';
if (!in_array($sortOrder, $validOrders)) $sortOrder = 'DESC';

$query = "
    SELECT p.*, e.employee_code, e.first_name, e.last_name, e.department
    FROM payroll p
    JOIN employees e ON p.employee_id = e.id
    $where
    ORDER BY p.$sortBy $sortOrder
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$pendingPayrolls = $stmt->fetchAll();

$totalCount = count($pendingPayrolls);
$totalGrossPay = array_sum(array_column($pendingPayrolls, 'gross_pay'));
$totalNetPay = array_sum(array_column($pendingPayrolls, 'net_pay'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Payrolls - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-hourglass-half me-2"></i>Pending Payrolls</h2>
            <a href="payroll_calculator.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Back to Calculator
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <h6 class="card-title">Total Pending</h6>
                        <h3 class="mb-0"><?= $totalCount ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6 class="card-title">Total Gross Pay</h6>
                        <h3 class="mb-0">₱<?= number_format($totalGrossPay, 2) ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6 class="card-title">Total Net Pay</h6>
                        <h3 class="mb-0">₱<?= number_format($totalNetPay, 2) ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6 class="card-title">Deductions</h6>
                        <h3 class="mb-0">₱<?= number_format($totalGrossPay - $totalNetPay, 2) ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Search Employee</label>
                        <input type="text" name="search" class="form-control" placeholder="Code or name..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Department</label>
                        <select name="department" class="form-select">
                            <option value="">All Departments</option>
                            <option value="Operations" <?= $department === 'Operations' ? 'selected' : '' ?>>Operations</option>
                            <option value="Planters" <?= $department === 'Planters' ? 'selected' : '' ?>>Planters</option>
                            <option value="Office" <?= $department === 'Office' ? 'selected' : '' ?>>Office</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sort By</label>
                        <select name="sort" class="form-select">
                            <option value="period_end" <?= $sortBy === 'period_end' ? 'selected' : '' ?>>Period End</option>
                            <option value="gross_pay" <?= $sortBy === 'gross_pay' ? 'selected' : '' ?>>Gross Pay</option>
                            <option value="net_pay" <?= $sortBy === 'net_pay' ? 'selected' : '' ?>>Net Pay</option>
                            <option value="first_name" <?= $sortBy === 'first_name' ? 'selected' : '' ?>>Employee Name</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i>Search & Filter
                        </button>
                        <a href="pending_payrolls.php" class="btn btn-secondary">
                            <i class="fas fa-redo me-1"></i>Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Pending Payrolls Table -->
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Pending Payroll Records (<?= $totalCount ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($pendingPayrolls)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No pending payrolls found.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Employee Code</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Period</th>
                                    <th>Gross Pay</th>
                                    <th>Deductions</th>
                                    <th>Net Pay</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingPayrolls as $pr): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($pr['employee_code']) ?></strong></td>
                                    <td><?= htmlspecialchars($pr['first_name'] . ' ' . $pr['last_name']) ?></td>
                                    <td><span class="badge bg-info"><?= htmlspecialchars($pr['department']) ?></span></td>
                                    <td>
                                        <small><?= date('M d', strtotime($pr['period_start'])) ?> - <?= date('M d, Y', strtotime($pr['period_end'])) ?></small>
                                    </td>
                                    <td>₱<?= number_format($pr['gross_pay'], 2) ?></td>
                                    <td>₱<?= number_format($pr['gross_pay'] - $pr['net_pay'], 2) ?></td>
                                    <td><strong class="text-success">₱<?= number_format($pr['net_pay'], 2) ?></strong></td>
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
                            <tfoot>
                                <tr class="table-active">
                                    <td colspan="4"><strong>TOTAL</strong></td>
                                    <td><strong>₱<?= number_format($totalGrossPay, 2) ?></strong></td>
                                    <td><strong>₱<?= number_format($totalGrossPay - $totalNetPay, 2) ?></strong></td>
                                    <td><strong>₱<?= number_format($totalNetPay, 2) ?></strong></td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
