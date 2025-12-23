<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','office_admin'])) {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

$isOfficeAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'office_admin';
$selectedDept = $_GET['department'] ?? '';
$statusFilter = $_GET['status'] ?? 'all';

// Weekly date handling - default to current week (Monday to Sunday)
$selectedWeekStart = $_GET['week_start'] ?? date('Y-m-d', strtotime('monday this week'));
$selectedWeekEnd = date('Y-m-d', strtotime($selectedWeekStart . ' +6 days'));

// Handle Pay Employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_employee'])) {
    $payrollId = $_POST['payroll_id'];
    $stmt = $pdo->prepare("UPDATE payroll SET status = 'Paid', paid_at = NOW() WHERE id = ?");
    $stmt->execute([$payrollId]);
    header('Location: reports.php?department=' . urlencode($selectedDept) . '&week_start=' . urlencode($selectedWeekStart) . '&status=' . urlencode($statusFilter) . '&success=Employee marked as paid');
    exit;
}

// Get payroll records for selected department and week
$query = "
    SELECT p.*, e.employee_code, e.first_name, e.last_name, e.department
    FROM payroll p
    JOIN employees e ON p.employee_id = e.id
    WHERE p.period_start = ? AND p.period_end = ?
";

$params = [$selectedWeekStart, $selectedWeekEnd];

if ($isOfficeAdmin) {
    $selectedDept = 'Office';
}
if ($selectedDept) {
    $query .= " AND e.department = ?";
    $params[] = $selectedDept;
}

if ($statusFilter !== 'all') {
    $query .= " AND p.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY p.period_start DESC";

$payroll = $pdo->prepare($query);
$payroll->execute($params);
$payrollRecords = $payroll->fetchAll();

// Calculate totals and get attendance count for each employee
$totalGross = 0;
$totalDeductions = 0;
$totalNet = 0;

foreach ($payrollRecords as &$record) {
    $totalGross += $record['gross_pay'];
    $totalDeductions += $record['total_deductions'];
    $totalNet += $record['net_pay'];
    
    // Get attendance count for this employee in the selected week
    $attendanceStmt = $pdo->prepare("
        SELECT COUNT(*) as attendance_count
        FROM attendance
        WHERE employee_id = ? AND date BETWEEN ? AND ?
    ");
    $attendanceStmt->execute([$record['employee_id'], $selectedWeekStart, $selectedWeekEnd]);
    $attendanceCount = $attendanceStmt->fetch();
    $record['attendance_count'] = $attendanceCount['attendance_count'] ?? 0;
}
unset($record);

// Generate week options for dropdown (last 12 weeks)
$weekOptions = [];
for ($i = 0; $i < 12; $i++) {
    $weekStart = date('Y-m-d', strtotime("monday this week -$i weeks"));
    $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
    $weekOptions[] = [
        'start' => $weekStart,
        'end' => $weekEnd,
        'label' => date('M d', strtotime($weekStart)) . ' - ' . date('M d, Y', strtotime($weekEnd))
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Reports - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-chart-bar me-2"></i>Payroll Reports</h2>
            <div class="btn-group">
                <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#allDeductionsModal">
                    <i class="fas fa-list me-2"></i>View All Deductions
                </button>
                <button class="btn btn-primary" onclick="window.print()">
                    <i class="fas fa-print me-2"></i>Print Report
                </button>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <?php if (!$isOfficeAdmin): ?>
                    <div class="col-md-4">
                        <label class="form-label">Department</label>
                        <select name="department" class="form-select" onchange="this.form.submit()">
                            <option value="">All Departments</option>
                            <option value="Operations" <?= $selectedDept === 'Operations' ? 'selected' : '' ?>>Operations</option>
                            <option value="Planters" <?= $selectedDept === 'Planters' ? 'selected' : '' ?>>Planters</option>
                            <option value="Office" <?= $selectedDept === 'Office' ? 'selected' : '' ?>>Office</option>
                        </select>
                    </div>
                    <?php else: ?>
                    <div class="col-md-4">
                        <label class="form-label">Department</label>
                        <input type="text" class="form-control" value="Office" disabled>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-4">
                        <label class="form-label">Week</label>
                        <select name="week_start" class="form-select" onchange="this.form.submit()">
                            <?php foreach ($weekOptions as $week): ?>
                            <option value="<?= $week['start'] ?>" <?= $selectedWeekStart === $week['start'] ? 'selected' : '' ?>>
                                <?= $week['label'] ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" onchange="this.form.submit()">
                            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                            <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="Paid" <?= $statusFilter === 'Paid' ? 'selected' : '' ?>>Paid</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6>Total Gross Pay</h6>
                        <h3>₱<?= number_format($totalGross, 2) ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h6>Total Deductions</h6>
                        <h3>₱<?= number_format($totalDeductions, 2) ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6>Total Net Pay</h6>
                        <h3>₱<?= number_format($totalNet, 2) ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Filter Bar -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="input-group">
                    <span class="input-group-text bg-light">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" id="searchInput" class="form-control" placeholder="Search by employee code or name...">
                </div>
            </div>
        </div>

        <!-- Payroll Records -->
        <div class="card">
            <div class="card-header">
                <h5><?= $selectedDept ? htmlspecialchars($selectedDept) . ' Department' : 'All Departments' ?> - Week of <?= date('M d', strtotime($selectedWeekStart)) ?> to <?= date('M d, Y', strtotime($selectedWeekEnd)) ?></h5>
            </div>
            <div class="card-body">
                <?php if (empty($payrollRecords)): ?>
                    <p class="text-muted">No payroll records found</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Employee Code</th>
                                    <th>Name</th>
                                    <th>Date</th>
                                    <th>Attendance Days</th>
                                    <th>Basic Pay</th>
                                    <th>Allowance</th>
                                    <th>Overtime</th>
                                    <th>Gross Pay</th>
                                    <th>Deductions</th>
                                    <th>Net Pay</th>
                                    <th>Status</th>
                                    <th>Paid Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payrollRecords as $record): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($record['employee_code']) ?></strong></td>
                                    <td><?= htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) ?></td>
                                    <td><?= $record['created_at'] ? date('M d, Y', strtotime($record['created_at'])) : date('M d, Y', strtotime($record['period_end'])) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $record['attendance_count'] > 0 ? 'success' : 'danger' ?>">
                                            <?= $record['attendance_count'] ?> days
                                        </span>
                                    </td>
                                    <td>₱<?= number_format($record['basic_pay'], 2) ?></td>
                                    <td>₱<?= number_format($record['allowance'], 2) ?></td>
                                    <td>₱<?= number_format($record['overtime_pay'], 2) ?></td>
                                    <td><strong>₱<?= number_format($record['gross_pay'], 2) ?></strong></td>
                                    <td>₱<?= number_format($record['total_deductions'], 2) ?></td>
                                    <td><strong class="text-success">₱<?= number_format($record['net_pay'], 2) ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?= $record['status'] === 'Paid' ? 'success' : 'warning' ?>">
                                            <?= $record['status'] ?>
                                        </span>
                                    </td>
                                    <td><?= $record['paid_at'] ? date('M d, Y', strtotime($record['paid_at'])) : '-' ?></td>
                                    <td>
                                        <?php if ($record['status'] === 'Pending'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="payroll_id" value="<?= $record['id'] ?>">
                                                <button type="submit" name="pay_employee" class="btn btn-sm btn-success" onclick="return confirm('Mark as paid?')">
                                                    <i class="fas fa-check"></i> Pay
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted text-sm">Paid</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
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
            
            if (visibleCount === 0 && tableRows.length > 0) {
                if (!noResultsRow) {
                    noResultsRow = document.createElement('tr');
                    noResultsRow.id = 'noResultsRow';
                    noResultsRow.innerHTML = '<td colspan="12" class="text-center text-muted py-3">No results found</td>';
                    tbody.appendChild(noResultsRow);
                }
                noResultsRow.style.display = '';
            } else if (noResultsRow) {
                noResultsRow.style.display = 'none';
            }
        });
    </script>
    <style>
        /* Scrollable table body */
        .table-responsive {
            max-height: 600px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 0.25rem;
        }

        .table-responsive table {
            margin-bottom: 0;
        }

        .table-responsive thead {
            position: sticky;
            top: 0;
            z-index: 10;
        }

        /* Scrollbar styling */
        .table-responsive::-webkit-scrollbar {
            width: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>

    <!-- All Deductions Modal -->
    <div class="modal fade" id="allDeductionsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Payroll Details - <?= $selectedDept ?> Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if (empty($payrollRecords)): ?>
                        <p class="text-muted">No payroll data available</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>Employee</th>
                                        <th class="text-end">Basic Pay</th>
                                        <th class="text-end">Allowance</th>
                                        <th class="text-end">Overtime</th>
                                        <th class="text-end">Gross Pay</th>
                                        <th class="text-end">SSS</th>
                                        <th class="text-end">Pag-IBIG</th>
                                        <th class="text-end">PhilHealth</th>
                                        <th class="text-end">Total Deductions</th>
                                        <th class="text-end">Net Pay</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $totalBasicPay = 0;
                                    $totalAllowance = 0;
                                    $totalOvertime = 0;
                                    $totalGrossPay = 0;
                                    $totalSSS = 0;
                                    $totalPagIBIG = 0;
                                    $totalPhilHealth = 0;
                                    $totalDeductions = 0;
                                    $totalNetPay = 0;
                                    
                                    foreach ($payrollRecords as $record): 
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($record['employee_code']) ?></strong><br>
                                            <small><?= htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) ?></small>
                                        </td>
                                        <td class="text-end">₱<?= number_format($record['basic_pay'], 2) ?></td>
                                        <td class="text-end">₱<?= number_format($record['allowance'], 2) ?></td>
                                        <td class="text-end">₱<?= number_format($record['overtime_pay'], 2) ?></td>
                                        <td class="text-end"><strong>₱<?= number_format($record['gross_pay'], 2) ?></strong></td>
                                        <td class="text-end">₱<?= number_format($record['sss_deduction'], 2) ?></td>
                                        <td class="text-end">₱<?= number_format($record['pagibig_deduction'], 2) ?></td>
                                        <td class="text-end">₱<?= number_format($record['philhealth_deduction'], 2) ?></td>
                                        <td class="text-end">₱<?= number_format($record['total_deductions'], 2) ?></td>
                                        <td class="text-end"><strong class="text-success">₱<?= number_format($record['net_pay'], 2) ?></strong></td>
                                    </tr>
                                    <?php 
                                    $totalBasicPay += $record['basic_pay'];
                                    $totalAllowance += $record['allowance'];
                                    $totalOvertime += $record['overtime_pay'];
                                    $totalGrossPay += $record['gross_pay'];
                                    $totalSSS += $record['sss_deduction'];
                                    $totalPagIBIG += $record['pagibig_deduction'];
                                    $totalPhilHealth += $record['philhealth_deduction'];
                                    $totalDeductions += $record['total_deductions'];
                                    $totalNetPay += $record['net_pay'];
                                    endforeach; 
                                    ?>
                                    <tr class="table-active">
                                        <td><strong>Total</strong></td>
                                        <td class="text-end"><strong>₱<?= number_format($totalBasicPay, 2) ?></strong></td>
                                        <td class="text-end"><strong>₱<?= number_format($totalAllowance, 2) ?></strong></td>
                                        <td class="text-end"><strong>₱<?= number_format($totalOvertime, 2) ?></strong></td>
                                        <td class="text-end"><strong class="text-info">₱<?= number_format($totalGrossPay, 2) ?></strong></td>
                                        <td class="text-end"><strong>₱<?= number_format($totalSSS, 2) ?></strong></td>
                                        <td class="text-end"><strong>₱<?= number_format($totalPagIBIG, 2) ?></strong></td>
                                        <td class="text-end"><strong>₱<?= number_format($totalPhilHealth, 2) ?></strong></td>
                                        <td class="text-end"><strong class="text-warning">₱<?= number_format($totalDeductions, 2) ?></strong></td>
                                        <td class="text-end"><strong class="text-success">₱<?= number_format($totalNetPay, 2) ?></strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style media="print">
        .sidebar { display: none; }
        .main-content { margin-left: 0; }
        .btn { display: none; }
        .table-responsive { max-height: none; overflow: visible; }
    </style>
</body>
</html>
