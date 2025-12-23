<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Get selected employee
$selectedEmployeeId = $_GET['employee_id'] ?? null;
$selectedEmployee = null;
$payrollRecords = [];
$totalEarnings = 0;
$totalDeductions = 0;
$totalNetPay = 0;

// Get all employees for dropdown (remove duplicates)
$employeesStmt = $pdo->prepare("SELECT DISTINCT id, employee_code, first_name, last_name, department FROM employees ORDER BY first_name");
$employeesStmt->execute();
$employees = $employeesStmt->fetchAll();

// If employee is selected, get their payslips
if ($selectedEmployeeId) {
    $empStmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $empStmt->execute([$selectedEmployeeId]);
    $selectedEmployee = $empStmt->fetch();
    
    if ($selectedEmployee) {
        $payrollStmt = $pdo->prepare("
            SELECT * FROM payroll 
            WHERE employee_id = ? 
            ORDER BY period_end DESC
        ");
        $payrollStmt->execute([$selectedEmployeeId]);
        $payrollRecords = $payrollStmt->fetchAll();
        
        // Calculate totals
        foreach ($payrollRecords as $record) {
            $totalEarnings += $record['gross_pay'];
            $totalDeductions += $record['total_deductions'];
            $totalNetPay += $record['net_pay'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Payslips - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; }
        .main-container { margin-left: 250px; padding: 20px; }
        .card { border: none; border-radius: 8px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); }
        .card-header { background-color: #f3f4f6; border-bottom: 1px solid #e5e7eb; font-weight: 600; }
        .table { font-size: 13px; }
        .table th { background-color: #f9fafb; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #374151; border-bottom: 2px solid #e5e7eb; }
        .table td { vertical-align: middle; padding: 12px; }
        .table tbody tr:hover { background-color: #f9fafb; }
        .badge { padding: 4px 8px; font-size: 11px; }
        .amount { font-weight: 600; text-align: right; }
        .stats-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        .stat-item { text-align: center; }
        .stat-label { font-size: 12px; opacity: 0.9; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-value { font-size: 24px; font-weight: 700; margin-top: 5px; }
        .employee-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .employee-header h3 { margin: 0; font-weight: 700; }
        .employee-header p { margin: 5px 0 0 0; opacity: 0.9; }
        .filter-section { background-color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); }
        .payslip-detail-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e5e7eb; }
        .payslip-detail-row:last-child { border-bottom: none; }
        .payslip-detail-label { color: #6b7280; font-size: 12px; }
        .payslip-detail-value { font-weight: 600; color: #1f2937; }
        .modal-body { max-height: 70vh; overflow-y: auto; }
        .earnings-section { color: #059669; }
        .deductions-section { color: #dc2626; }
        .net-pay-section { color: #16a34a; font-weight: 700; }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-container">
        <div class="mb-4">
            <h2><i class="fas fa-file-invoice-dollar me-2"></i>Employee Payslips History</h2>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label"><i class="fas fa-filter me-2"></i>Department</label>
                    <select id="departmentFilter" class="form-select" onchange="filterByDepartment()">
                        <option value="">All Departments</option>
                        <option value="Operations">Operations</option>
                        <option value="Planters">Planters</option>
                        <option value="Office">Office</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><i class="fas fa-search me-2"></i>Search Employee</label>
                    <input type="text" id="employeeSearch" class="form-control" placeholder="Search by code, name, or department...">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-secondary w-100" onclick="clearSearch()">
                        <i class="fas fa-times me-2"></i>Clear
                    </button>
                </div>
            </div>
            <div id="searchResults" style="margin-top: 15px; display: none;">
                <div class="list-group" id="resultsList" style="max-height: 300px; overflow-y: auto;"></div>
            </div>
        </div>

        <?php if ($selectedEmployee): ?>
            <!-- Employee Header -->
            <div class="employee-header">
                <div class="row">
                    <div class="col-md-6">
                        <h3><?= htmlspecialchars($selectedEmployee['first_name'] . ' ' . $selectedEmployee['last_name']) ?></h3>
                        <p><strong>Code:</strong> <?= htmlspecialchars($selectedEmployee['employee_code']) ?></p>
                    </div>
                    <div class="col-md-3">
                        <p><strong>Department:</strong> <?= htmlspecialchars($selectedEmployee['department']) ?></p>
                    </div>
                    <div class="col-md-3">
                        <p><strong>Position:</strong> <?= htmlspecialchars($selectedEmployee['position']) ?></p>
                    </div>
                </div>
            </div>

            <?php if (empty($payrollRecords)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No payslips available for this employee yet.
                </div>
            <?php else: ?>
                <!-- Summary Stats -->
                <div class="stats-card">
                    <div class="row">
                        <div class="col-md-3 stat-item">
                            <div class="stat-label">Total Payslips</div>
                            <div class="stat-value"><?= count($payrollRecords) ?></div>
                        </div>
                        <div class="col-md-3 stat-item">
                            <div class="stat-label">Total Earnings</div>
                            <div class="stat-value">₱<?= number_format($totalEarnings, 0) ?></div>
                        </div>
                        <div class="col-md-3 stat-item">
                            <div class="stat-label">Total Deductions</div>
                            <div class="stat-value">₱<?= number_format($totalDeductions, 0) ?></div>
                        </div>
                        <div class="col-md-3 stat-item">
                            <div class="stat-label">Total Net Pay</div>
                            <div class="stat-value">₱<?= number_format($totalNetPay, 0) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Payslips Table -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-list me-2"></i>Payslip Records
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    <th class="amount">Basic Pay</th>
                                    <th class="amount">Allowance</th>
                                    <th class="amount">Overtime</th>
                                    <th class="amount">Gross Pay</th>
                                    <th class="amount">Deductions</th>
                                    <th class="amount">Net Pay</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payrollRecords as $payroll): ?>
                                <tr>
                                    <td>
                                        <strong><?= date('M d', strtotime($payroll['period_start'])) ?> - <?= date('M d, Y', strtotime($payroll['period_end'])) ?></strong>
                                    </td>
                                    <td class="amount">₱<?= number_format($payroll['basic_pay'], 2) ?></td>
                                    <td class="amount">₱<?= number_format($payroll['allowance'], 2) ?></td>
                                    <td class="amount">₱<?= number_format($payroll['overtime_pay'], 2) ?></td>
                                    <td class="amount earnings-section">₱<?= number_format($payroll['gross_pay'], 2) ?></td>
                                    <td class="amount deductions-section">₱<?= number_format($payroll['total_deductions'], 2) ?></td>
                                    <td class="amount net-pay-section">₱<?= number_format($payroll['net_pay'], 2) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $payroll['status'] === 'Paid' ? 'success' : 'warning' ?>">
                                            <?= $payroll['status'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#payslipModal<?= $payroll['id'] ?>" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>

                                <!-- Payslip Detail Modal -->
                                <div class="modal fade" id="payslipModal<?= $payroll['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">
                                                    <i class="fas fa-file-invoice-dollar me-2"></i>
                                                    Payslip Details - <?= date('M d, Y', strtotime($payroll['period_start'])) ?> to <?= date('M d, Y', strtotime($payroll['period_end'])) ?>
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <!-- Employee Info -->
                                                <div class="mb-4">
                                                    <h6 class="text-muted mb-2">Employee Information</h6>
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <p><strong>Name:</strong> <?= htmlspecialchars($selectedEmployee['first_name'] . ' ' . $selectedEmployee['last_name']) ?></p>
                                                            <p><strong>Code:</strong> <?= htmlspecialchars($selectedEmployee['employee_code']) ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <p><strong>Department:</strong> <?= htmlspecialchars($selectedEmployee['department']) ?></p>
                                                            <p><strong>Position:</strong> <?= htmlspecialchars($selectedEmployee['position']) ?></p>
                                                        </div>
                                                    </div>
                                                </div>

                                                <hr>

                                                <!-- Earnings -->
                                                <div class="mb-4">
                                                    <h6 class="earnings-section mb-3"><i class="fas fa-plus-circle me-2"></i>Earnings</h6>
                                                    <div class="payslip-detail-row">
                                                        <span class="payslip-detail-label">Basic Pay</span>
                                                        <span class="payslip-detail-value">₱<?= number_format($payroll['basic_pay'], 2) ?></span>
                                                    </div>
                                                    <?php if ($payroll['allowance'] > 0): ?>
                                                    <div class="payslip-detail-row">
                                                        <span class="payslip-detail-label">Allowance</span>
                                                        <span class="payslip-detail-value">₱<?= number_format($payroll['allowance'], 2) ?></span>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($payroll['overtime_pay'] > 0): ?>
                                                    <div class="payslip-detail-row">
                                                        <span class="payslip-detail-label">Overtime Pay</span>
                                                        <span class="payslip-detail-value">₱<?= number_format($payroll['overtime_pay'], 2) ?></span>
                                                    </div>
                                                    <?php endif; ?>
                                                    <div class="payslip-detail-row" style="border-bottom: 2px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 12px;">
                                                        <span class="payslip-detail-label"><strong>Gross Pay</strong></span>
                                                        <span class="payslip-detail-value"><strong>₱<?= number_format($payroll['gross_pay'], 2) ?></strong></span>
                                                    </div>
                                                </div>

                                                <!-- Deductions -->
                                                <div class="mb-4">
                                                    <h6 class="deductions-section mb-3"><i class="fas fa-minus-circle me-2"></i>Deductions</h6>
                                                    <?php if ($payroll['sss_deduction'] > 0): ?>
                                                    <div class="payslip-detail-row">
                                                        <span class="payslip-detail-label">SSS Deduction</span>
                                                        <span class="payslip-detail-value">-₱<?= number_format($payroll['sss_deduction'], 2) ?></span>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($payroll['pagibig_deduction'] > 0): ?>
                                                    <div class="payslip-detail-row">
                                                        <span class="payslip-detail-label">Pag-IBIG Deduction</span>
                                                        <span class="payslip-detail-value">-₱<?= number_format($payroll['pagibig_deduction'], 2) ?></span>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($payroll['philhealth_deduction'] > 0): ?>
                                                    <div class="payslip-detail-row">
                                                        <span class="payslip-detail-label">PhilHealth Deduction</span>
                                                        <span class="payslip-detail-value">-₱<?= number_format($payroll['philhealth_deduction'], 2) ?></span>
                                                    </div>
                                                    <?php endif; ?>
                                                    <div class="payslip-detail-row" style="border-bottom: 2px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 12px;">
                                                        <span class="payslip-detail-label"><strong>Total Deductions</strong></span>
                                                        <span class="payslip-detail-value"><strong>₱<?= number_format($payroll['total_deductions'], 2) ?></strong></span>
                                                    </div>
                                                </div>

                                                <!-- Net Pay -->
                                                <div class="alert alert-success mb-0">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <strong>Net Pay</strong>
                                                        <h4 class="mb-0">₱<?= number_format($payroll['net_pay'], 2) ?></h4>
                                                    </div>
                                                </div>

                                                <hr class="my-3">

                                                <!-- Payment Status -->
                                                <div>
                                                    <h6 class="text-muted mb-2">Payment Status</h6>
                                                    <p>
                                                        <strong>Status:</strong> 
                                                        <span class="badge bg-<?= $payroll['status'] === 'Paid' ? 'success' : 'warning' ?>">
                                                            <?= $payroll['status'] ?>
                                                        </span>
                                                    </p>
                                                    <?php if ($payroll['status'] === 'Paid' && $payroll['paid_at']): ?>
                                                    <p><strong>Paid Date:</strong> <?= date('F d, Y h:i A', strtotime($payroll['paid_at'])) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let allEmployees = <?= json_encode($employees) ?>;
        let filteredEmployees = allEmployees;

        function filterByDepartment() {
            const selectedDept = document.getElementById('departmentFilter').value;
            
            if (selectedDept === '') {
                filteredEmployees = allEmployees;
            } else {
                filteredEmployees = allEmployees.filter(emp => emp.department === selectedDept);
            }
            
            // Clear search when department changes
            document.getElementById('employeeSearch').value = '';
            document.getElementById('searchResults').style.display = 'none';
        }

        function filterEmployees() {
            const query = document.getElementById('employeeSearch').value.toLowerCase().trim();
            const resultsList = document.getElementById('resultsList');
            const searchResults = document.getElementById('searchResults');
            
            if (query.length < 1) {
                searchResults.style.display = 'none';
                return;
            }
            
            const filtered = filteredEmployees.filter(emp => 
                emp.employee_code.toLowerCase().includes(query) ||
                (emp.first_name + ' ' + emp.last_name).toLowerCase().includes(query) ||
                emp.department.toLowerCase().includes(query)
            );
            
            if (filtered.length === 0) {
                resultsList.innerHTML = '<div class="list-group-item text-muted">No employees found</div>';
                searchResults.style.display = 'block';
                return;
            }
            
            resultsList.innerHTML = filtered.map(emp => `
                <a href="?employee_id=${emp.id}" class="list-group-item list-group-item-action">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <strong>${emp.employee_code}</strong> - ${emp.first_name} ${emp.last_name}
                            <br>
                            <small class="text-muted">${emp.department}</small>
                        </div>
                        <i class="fas fa-arrow-right text-primary"></i>
                    </div>
                </a>
            `).join('');
            searchResults.style.display = 'block';
        }

        function clearSearch() {
            document.getElementById('employeeSearch').value = '';
            document.getElementById('departmentFilter').value = '';
            document.getElementById('searchResults').style.display = 'none';
            filteredEmployees = allEmployees;
            window.location.href = '?';
        }

        // Allow Enter key to search
        document.getElementById('employeeSearch').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                filterEmployees();
            }
        });

        // Auto-search on input
        document.getElementById('employeeSearch').addEventListener('input', function() {
            if (this.value.length > 0) {
                filterEmployees();
            } else {
                document.getElementById('searchResults').style.display = 'none';
            }
        });
    </script>
</body>
</html>
