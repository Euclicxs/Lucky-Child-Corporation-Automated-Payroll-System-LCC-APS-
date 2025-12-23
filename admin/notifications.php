<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Get all notification counts
$pendingLeaves = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE status = 'Pending'");
$pendingLeaves->execute();
$pendingLeavesCount = $pendingLeaves->fetchColumn();

$payroll = $pdo->prepare("SELECT COUNT(*) FROM payroll WHERE status = 'Pending'");
$payroll->execute();
$pendingPayrollCount = $payroll->fetchColumn();

$approved = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE status = 'Approved'");
$approved->execute();
$approvedLeavesCount = $approved->fetchColumn();

$paid = $pdo->prepare("SELECT COUNT(*) FROM payroll WHERE status = 'Paid'");
$paid->execute();
$paidPayrollCount = $paid->fetchColumn();

$today = date('Y-m-d');
$absent = $pdo->prepare("SELECT COUNT(DISTINCT employee_id) FROM attendance WHERE date = ? AND time_in IS NULL");
$absent->execute([$today]);
$todayAbsentCount = $absent->fetchColumn();

$present = $pdo->prepare("SELECT COUNT(DISTINCT employee_id) FROM attendance WHERE date = ? AND time_in IS NOT NULL");
$present->execute([$today]);
$todayPresentCount = $present->fetchColumn();

$inactive = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE status = 'Inactive'");
$inactive->execute();
$inactiveEmployeesCount = $inactive->fetchColumn();

$totalNotifications = $pendingLeavesCount + $pendingPayrollCount + $approvedLeavesCount + $paidPayrollCount + $todayAbsentCount + $todayPresentCount + $inactiveEmployeesCount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Notifications - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .notification-card {
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }
        .notification-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transform: translateX(5px);
        }
        .notification-card.warning {
            border-left-color: #ffc107;
        }
        .notification-card.danger {
            border-left-color: #dc3545;
        }
        .notification-card.success {
            border-left-color: #28a745;
        }
        .notification-card.info {
            border-left-color: #17a2b8;
        }
        .notification-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .notification-icon {
            font-size: 1.5rem;
            margin-right: 10px;
        }
        .notification-item {
            padding: 12px;
            background: #f8f9fa;
            border-radius: 6px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notification-item:last-child {
            margin-bottom: 0;
        }
        .notification-item-info {
            flex: 1;
        }
        .notification-item-badge {
            margin-left: 10px;
        }
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-top: 25px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        .action-link {
            text-decoration: none;
            color: #007bff;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .action-link:hover {
            color: #0056b3;
        }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-bell me-2"></i>All Notifications</h2>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>

        <?php if ($totalNotifications === 0): ?>
        <div class="card">
            <div class="card-body">
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <h5>No Notifications</h5>
                    <p class="text-muted">Everything is up to date. Great job!</p>
                </div>
            </div>
        </div>
        <?php else: ?>

        <!-- Inactive Employees -->
        <?php if ($inactiveEmployeesCount > 0): ?>
        <div class="card notification-card danger">
            <div class="card-body">
                <div class="notification-header">
                    <div>
                        <i class="fas fa-user-slash notification-icon text-danger"></i>
                        <strong>Inactive Employees (<?= $inactiveEmployeesCount ?>)</strong>
                    </div>
                    <span class="badge bg-danger"><?= $inactiveEmployeesCount ?></span>
                </div>
                <p class="text-muted small mb-3">Employees who haven't been present for more than 3 days</p>
                <?php 
                try {
                    $inactiveEmps = $pdo->prepare("
                        SELECT id, employee_code, first_name, last_name, status
                        FROM employees
                        WHERE status = 'Inactive'
                        ORDER BY first_name
                    ");
                    $inactiveEmps->execute();
                    $inactiveList = $inactiveEmps->fetchAll();
                    
                    foreach ($inactiveList as $ie) {
                        echo '<div class="notification-item">';
                        echo '<div class="notification-item-info">';
                        echo '<i class="fas fa-user-slash text-danger me-2"></i>';
                        echo '<strong>' . htmlspecialchars($ie['first_name'] . ' ' . $ie['last_name']) . '</strong>';
                        echo '<br><small class="text-muted">' . htmlspecialchars($ie['employee_code']) . '</small>';
                        echo '</div>';
                        echo '<a href="employees.php" class="action-link notification-item-badge">View Profile</a>';
                        echo '</div>';
                    }
                } catch (PDOException $e) {}
                ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Today's Absent Employees -->
        <?php if ($todayAbsentCount > 0): ?>
        <div class="card notification-card danger">
            <div class="card-body">
                <div class="notification-header">
                    <div>
                        <i class="fas fa-times-circle notification-icon text-danger"></i>
                        <strong>Absent Today (<?= $todayAbsentCount ?>)</strong>
                    </div>
                    <span class="badge bg-danger"><?= $todayAbsentCount ?></span>
                </div>
                <p class="text-muted small mb-3">Employees who haven't checked in today</p>
                <?php 
                try {
                    $today = date('Y-m-d');
                    $absentEmps = $pdo->prepare("
                        SELECT DISTINCT e.id, e.employee_code, e.first_name, e.last_name
                        FROM employees e
                        LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = ?
                        WHERE a.time_in IS NULL AND e.status = 'Active'
                        ORDER BY e.first_name
                    ");
                    $absentEmps->execute([$today]);
                    $absentList = $absentEmps->fetchAll();
                    
                    foreach ($absentList as $ae) {
                        echo '<div class="notification-item">';
                        echo '<div class="notification-item-info">';
                        echo '<i class="fas fa-times-circle text-danger me-2"></i>';
                        echo '<strong>' . htmlspecialchars($ae['first_name'] . ' ' . $ae['last_name']) . '</strong>';
                        echo '<br><small class="text-muted">' . htmlspecialchars($ae['employee_code']) . '</small>';
                        echo '</div>';
                        echo '<a href="leave_calendar.php?employee_id=' . $ae['id'] . '" class="action-link notification-item-badge">Check Leave</a>';
                        echo '</div>';
                    }
                } catch (PDOException $e) {}
                ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Today's Present Employees -->
        <?php if ($todayPresentCount > 0): ?>
        <div class="card notification-card success">
            <div class="card-body">
                <div class="notification-header">
                    <div>
                        <i class="fas fa-check-circle notification-icon text-success"></i>
                        <strong>Present Today (<?= $todayPresentCount ?>)</strong>
                    </div>
                    <span class="badge bg-success"><?= $todayPresentCount ?></span>
                </div>
                <p class="text-muted small mb-3">Employees who have checked in today</p>
                <?php 
                try {
                    $today = date('Y-m-d');
                    $presentEmps = $pdo->prepare("
                        SELECT DISTINCT e.id, e.employee_code, e.first_name, e.last_name, a.time_in
                        FROM employees e
                        JOIN attendance a ON e.id = a.employee_id AND a.date = ?
                        WHERE a.time_in IS NOT NULL
                        ORDER BY a.time_in DESC
                    ");
                    $presentEmps->execute([$today]);
                    $presentList = $presentEmps->fetchAll();
                    
                    foreach ($presentList as $pe) {
                        echo '<div class="notification-item">';
                        echo '<div class="notification-item-info">';
                        echo '<i class="fas fa-check-circle text-success me-2"></i>';
                        echo '<strong>' . htmlspecialchars($pe['first_name'] . ' ' . $pe['last_name']) . '</strong>';
                        echo '<br><small class="text-muted">' . htmlspecialchars($pe['employee_code']) . ' - Checked in at ' . date('H:i', strtotime($pe['time_in'])) . '</small>';
                        echo '</div>';
                        echo '</div>';
                    }
                } catch (PDOException $e) {}
                ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Pending Absence Requests -->
        <?php if ($pendingLeavesCount > 0): ?>
        <div class="card notification-card warning">
            <div class="card-body">
                <div class="notification-header">
                    <div>
                        <i class="fas fa-file-alt notification-icon text-warning"></i>
                        <strong>Pending Absence Requests (<?= $pendingLeavesCount ?>)</strong>
                    </div>
                    <span class="badge bg-warning"><?= $pendingLeavesCount ?></span>
                </div>
                <p class="text-muted small mb-3">Employees waiting for absence approval</p>
                <?php 
                try {
                    $pendingLeaveReqs = $pdo->prepare("
                        SELECT lr.*, e.employee_code, e.first_name, e.last_name 
                        FROM leave_requests lr
                        JOIN employees e ON lr.employee_id = e.id
                        WHERE lr.status = 'Pending'
                        ORDER BY lr.created_at DESC
                    ");
                    $pendingLeaveReqs->execute();
                    $leaveReqs = $pendingLeaveReqs->fetchAll();
                    
                    if (empty($leaveReqs)) {
                        echo '<p class="text-muted small">No pending requests</p>';
                    } else {
                        foreach ($leaveReqs as $lr) {
                            echo '<div class="notification-item">';
                            echo '<div class="notification-item-info">';
                            echo '<i class="fas fa-hourglass-half text-warning me-2"></i>';
                            echo '<strong>' . htmlspecialchars($lr['first_name'] . ' ' . $lr['last_name']) . '</strong>';
                            echo '<br><small class="text-muted">' . htmlspecialchars($lr['leave_type']) . ' - ' . date('M d, Y', strtotime($lr['start_date'])) . ' to ' . date('M d, Y', strtotime($lr['end_date'])) . '</small>';
                            echo '</div>';
                            echo '<a href="leave_requests.php" class="action-link notification-item-badge">Review</a>';
                            echo '</div>';
                        }
                    }
                } catch (PDOException $e) {}
                ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Approved Absence Requests -->
        <?php if ($approvedLeavesCount > 0): ?>
        <div class="card notification-card success">
            <div class="card-body">
                <div class="notification-header">
                    <div>
                        <i class="fas fa-check-circle notification-icon text-success"></i>
                        <strong>Approved Absence Requests (<?= $approvedLeavesCount ?>)</strong>
                    </div>
                    <span class="badge bg-success"><?= $approvedLeavesCount ?></span>
                </div>
                <p class="text-muted small mb-3">Absence requests that have been approved</p>
                <?php 
                try {
                    $approvedLeaveReqs = $pdo->prepare("
                        SELECT lr.*, e.employee_code, e.first_name, e.last_name 
                        FROM leave_requests lr
                        JOIN employees e ON lr.employee_id = e.id
                        WHERE lr.status = 'Approved'
                        ORDER BY lr.created_at DESC 
                    ");
                    $approvedLeaveReqs->execute();
                    $approvedList = $approvedLeaveReqs->fetchAll();
                    
                    foreach ($approvedList as $al) {
                        echo '<div class="notification-item">';
                        echo '<div class="notification-item-info">';
                        echo '<i class="fas fa-check-circle text-success me-2"></i>';
                        echo '<strong>' . htmlspecialchars($al['first_name'] . ' ' . $al['last_name']) . '</strong>';
                        echo '<br><small class="text-muted">' . htmlspecialchars($al['leave_type']) . ' - ' . date('M d, Y', strtotime($al['start_date'])) . ' to ' . date('M d, Y', strtotime($al['end_date'])) . '</small>';
                        echo '</div>';
                        echo '</div>';
                    }
                } catch (PDOException $e) {}
                ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Pending Payroll -->
        <?php if ($pendingPayrollCount > 0): ?>
        <div class="card notification-card warning">
            <div class="card-body">
                <div class="notification-header">
                    <div>
                        <i class="fas fa-money-bill-wave notification-icon text-warning"></i>
                        <strong>Pending Payroll (<?= $pendingPayrollCount ?>)</strong>
                    </div>
                    <span class="badge bg-warning"><?= $pendingPayrollCount ?></span>
                </div>
                <p class="text-muted small mb-3">Payroll records ready to be processed and paid</p>
                <?php 
                try {
                    $pendingPayrollReqs = $pdo->prepare("
                        SELECT p.*, e.employee_code, e.first_name, e.last_name 
                        FROM payroll p
                        JOIN employees e ON p.employee_id = e.id
                        WHERE p.status = 'Pending'
                        ORDER BY p.period_end DESC
                    ");
                    $pendingPayrollReqs->execute();
                    $payrollReqs = $pendingPayrollReqs->fetchAll();
                    
                    if (empty($payrollReqs)) {
                        echo '<p class="text-muted small">No pending payroll</p>';
                    } else {
                        foreach ($payrollReqs as $pr) {
                            echo '<div class="notification-item">';
                            echo '<div class="notification-item-info">';
                            echo '<i class="fas fa-hourglass-half text-warning me-2"></i>';
                            echo '<strong>' . htmlspecialchars($pr['first_name'] . ' ' . $pr['last_name']) . '</strong>';
                            echo '<br><small class="text-muted">₱' . number_format($pr['net_pay'], 2) . ' - Period ending ' . date('M d, Y', strtotime($pr['period_end'])) . '</small>';
                            echo '</div>';
                            echo '<span class="badge bg-warning notification-item-badge">Pending</span>';
                            echo '</div>';
                        }
                    }
                } catch (PDOException $e) {}
                ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Paid Payroll -->
        <?php if ($paidPayrollCount > 0): ?>
        <div class="card notification-card success">
            <div class="card-body">
                <div class="notification-header">
                    <div>
                        <i class="fas fa-check-circle notification-icon text-success"></i>
                        <strong>Paid Payroll (<?= $paidPayrollCount ?>)</strong>
                    </div>
                    <span class="badge bg-success"><?= $paidPayrollCount ?></span>
                </div>
                <p class="text-muted small mb-3">Payroll records that have been paid</p>
                <?php 
                try {
                    $paidPayrollReqs = $pdo->prepare("
                        SELECT p.*, e.employee_code, e.first_name, e.last_name 
                        FROM payroll p
                        JOIN employees e ON p.employee_id = e.id
                        WHERE p.status = 'Paid'
                        ORDER BY p.period_end DESC 
                    ");
                    $paidPayrollReqs->execute();
                    $paidPayrolls = $paidPayrollReqs->fetchAll();
                    
                    foreach ($paidPayrolls as $pp) {
                        echo '<div class="notification-item">';
                        echo '<div class="notification-item-info">';
                        echo '<i class="fas fa-check-circle text-success me-2"></i>';
                        echo '<strong>' . htmlspecialchars($pp['first_name'] . ' ' . $pp['last_name']) . '</strong>';
                        echo '<br><small class="text-muted">₱' . number_format($pp['net_pay'], 2) . ' - Period ending ' . date('M d, Y', strtotime($pp['period_end'])) . '</small>';
                        echo '</div>';
                        echo '<span class="badge bg-success notification-item-badge">Paid</span>';
                        echo '</div>';
                    }
                } catch (PDOException $e) {}
                ?>
            </div>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
