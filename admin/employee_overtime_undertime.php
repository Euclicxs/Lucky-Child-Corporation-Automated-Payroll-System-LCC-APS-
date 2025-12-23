<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Get selected period
$selectedPeriod = $_GET['period'] ?? date('Y-m-d', strtotime('monday this week'));
$periodEnd = date('Y-m-d', strtotime($selectedPeriod . ' +6 days'));

// Get all employees with their overtime/undertime data
$employees = $pdo->prepare("
    SELECT e.*, 
           COUNT(DISTINCT a.date) as days_present,
           SUM(CASE WHEN a.overtime_hours > 0 THEN a.overtime_hours ELSE 0 END) as total_overtime,
           SUM(CASE WHEN a.hours_worked < 8 AND a.hours_worked > 0 THEN (8 - a.hours_worked) ELSE 0 END) as total_undertime
    FROM employees e
    LEFT JOIN attendance a ON e.id = a.employee_id AND a.date BETWEEN ? AND ?
    WHERE e.status = 'Active'
    GROUP BY e.id
    ORDER BY e.first_name
");
$employees->execute([$selectedPeriod, $periodEnd]);
$employeeData = $employees->fetchAll();

// Calculate totals
$totalOvertime = 0;
$totalUndertime = 0;
foreach ($employeeData as $emp) {
    $totalOvertime += $emp['total_overtime'] ?? 0;
    $totalUndertime += $emp['total_undertime'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Overtime & Undertime - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h2><i class="fas fa-clock me-2"></i>Employee Overtime & Undertime</h2>

        <!-- Period Selection -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Week Start Date</label>
                        <input type="date" name="period" class="form-control" value="<?= $selectedPeriod ?>" onchange="this.form.submit()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Period</label>
                        <input type="text" class="form-control" value="<?= date('M d, Y', strtotime($selectedPeriod)) ?> - <?= date('M d, Y', strtotime($periodEnd)) ?>" disabled>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total Overtime Hours</h5>
                        <h2 class="text-success"><?= number_format($totalOvertime, 2) ?> hrs</h2>
                        <small class="text-muted">All employees combined</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total Undertime Hours</h5>
                        <h2 class="text-danger"><?= number_format($totalUndertime, 2) ?> hrs</h2>
                        <small class="text-muted">All employees combined</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Active Employees</h5>
                        <h2 class="text-info"><?= count($employeeData) ?></h2>
                        <small class="text-muted">With attendance data</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Employee Details Table -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Employee Overtime & Undertime Details</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Employee Code</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Days Present</th>
                                <th>Overtime Hours</th>
                                <th>Undertime Hours</th>
                                <th>Net Hours</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employeeData as $emp): 
                                $overtime = $emp['total_overtime'] ?? 0;
                                $undertime = $emp['total_undertime'] ?? 0;
                                $netHours = $overtime - $undertime;
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($emp['employee_code']) ?></strong></td>
                                <td><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
                                <td><span class="badge bg-info"><?= htmlspecialchars($emp['department']) ?></span></td>
                                <td><?= $emp['days_present'] ?? 0 ?> days</td>
                                <td>
                                    <?php if ($overtime > 0): ?>
                                        <span class="badge bg-success"><?= number_format($overtime, 2) ?> hrs</span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($undertime > 0): ?>
                                        <span class="badge bg-danger"><?= number_format($undertime, 2) ?> hrs</span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong class="<?= $netHours > 0 ? 'text-success' : ($netHours < 0 ? 'text-danger' : 'text-muted') ?>">
                                        <?= number_format($netHours, 2) ?> hrs
                                    </strong>
                                </td>
                                <td>
                                    <?php if ($netHours > 0): ?>
                                        <span class="badge bg-success">Overtime</span>
                                    <?php elseif ($netHours < 0): ?>
                                        <span class="badge bg-danger">Undertime</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Balanced</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-active">
                                <td colspan="3"><strong>TOTAL</strong></td>
                                <td></td>
                                <td><strong class="text-success"><?= number_format($totalOvertime, 2) ?> hrs</strong></td>
                                <td><strong class="text-danger"><?= number_format($totalUndertime, 2) ?> hrs</strong></td>
                                <td><strong class="<?= ($totalOvertime - $totalUndertime) > 0 ? 'text-success' : 'text-danger' ?>"><?= number_format($totalOvertime - $totalUndertime, 2) ?> hrs</strong></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
