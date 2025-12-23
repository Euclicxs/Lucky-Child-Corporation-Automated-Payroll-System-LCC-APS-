<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','office_admin'])) {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/attendance_status_helper.php';

// Sync inactive employees before pulling dashboard stats
// Only mark as inactive if no attendance AND no approved leave in last 3 days
$pdo->exec("
    UPDATE employees e SET status = 'Inactive' 
    WHERE e.id NOT IN (
        SELECT DISTINCT employee_id FROM attendance 
        WHERE date >= DATE_SUB(CURDATE(), INTERVAL 3 DAY)
    ) 
    AND e.id NOT IN (
        SELECT DISTINCT employee_id FROM leave_requests
        WHERE status = 'Approved' 
        AND end_date >= DATE_SUB(CURDATE(), INTERVAL 3 DAY)
    )
    AND e.status = 'Active'
");
// Ensure all employees have a status value
$pdo->exec("UPDATE employees SET status = 'Active' WHERE status IS NULL OR status = ''");

// Get statistics
$isOfficeAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'office_admin';
if ($isOfficeAdmin) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE department = ?");
    $stmt->execute(['Office']);
    $totalEmployees = $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE LOWER(status) = 'active' AND department = ?");
    $stmt->execute(['Office']);
    $activeCount = $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE LOWER(status) = 'inactive' AND department = ?");
    $stmt->execute(['Office']);
    $inactiveCount = $stmt->fetchColumn();
} else {
    $totalEmployees = $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
    $activeCount = $pdo->query("SELECT COUNT(*) FROM employees WHERE LOWER(status) = 'active'")->fetchColumn();
    $inactiveCount = $pdo->query("SELECT COUNT(*) FROM employees WHERE LOWER(status) = 'inactive'")->fetchColumn();
}

// Get pending advance payments
$pendingAdvances = 0;
try {
    $advStmt = $pdo->prepare("SELECT COUNT(*) FROM advance_payments WHERE status = 'Pending'");
    $advStmt->execute();
    $pendingAdvances = $advStmt->fetchColumn();
} catch (PDOException $e) {}

// Handle advance payment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_action'])) {
    try {
        $pdo->beginTransaction();
        
        $advanceId = $_POST['advance_id'] ?? 0;
        $action = $_POST['advance_action'] ?? '';
        
        // Get advance details
        $advStmt = $pdo->prepare("
            SELECT ap.*, e.id as emp_id, e.first_name, e.last_name, e.employee_code
            FROM advance_payments ap
            JOIN employees e ON ap.employee_id = e.id
            WHERE ap.id = ?
        ");
        $advStmt->execute([$advanceId]);
        $advance = $advStmt->fetch();
        
        if ($advance) {
            if ($action === 'approve') {
                $updateStmt = $pdo->prepare("
                    UPDATE advance_payments 
                    SET status = 'Approved', admin_approval = TRUE, approved_at = NOW()
                    WHERE id = ?
                ");
                $updateStmt->execute([$advanceId]);
                
                $notifMsg = "✓ Your advance payment request of ₱" . number_format($advance['amount'], 2) . " has been APPROVED. It will be deducted from your next Saturday payment.";
            } elseif ($action === 'reject') {
                $rejectReason = $_POST['reject_reason'] ?? 'No reason provided';
                $updateStmt = $pdo->prepare("
                    UPDATE advance_payments 
                    SET status = 'Rejected', approved_at = NOW(), reject_reason = ?
                    WHERE id = ?
                ");
                $updateStmt->execute([$rejectReason, $advanceId]);
                
                $notifMsg = "✗ Your advance payment request of ₱" . number_format($advance['amount'], 2) . " has been REJECTED. Reason: " . $rejectReason;
            } elseif ($action === 'emergency_approve') {
                $updateStmt = $pdo->prepare("
                    UPDATE advance_payments 
                    SET status = 'Approved', admin_approval = TRUE, approved_at = NOW()
                    WHERE id = ?
                ");
                $updateStmt->execute([$advanceId]);
                
                $eligStmt = $pdo->prepare("UPDATE employees SET advance_payment_allowed = TRUE WHERE id = ?");
                $eligStmt->execute([$advance['emp_id']]);
                
                $notifMsg = "✓ Your advance payment request of ₱" . number_format($advance['amount'], 2) . " has been APPROVED (Emergency). It will be deducted from your next Saturday payment.";
            }
            
            // Send notification to employee
            $empNotifStmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, reference_id, created_at)
                SELECT id, 'advance_payment_decision', 'Advance Payment Decision', ?, ?, NOW()
                FROM users WHERE employee_code = ?
            ");
            $empNotifStmt->execute([$notifMsg, $advanceId, $advance['employee_code']]);
        }
        
        $pdo->commit();
        header('Location: dashboard.php?success=Advance payment processed');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $advanceError = $e->getMessage();
    }
}

// Age distribution
// Department counts
$deptCounts = $pdo->query("SELECT department, COUNT(*) as count FROM employees GROUP BY department")->fetchAll(PDO::FETCH_KEY_PAIR);

// Recent employees
$recentEmployees = $pdo->query("SELECT * FROM employees ORDER BY created_at DESC LIMIT 10")->fetchAll();



// Check inactive employees (absent > 2 days)
// Only mark as inactive if no attendance AND no approved leave in last 3 days
$pdo->exec("
    UPDATE employees e SET status = 'Inactive' 
    WHERE e.id NOT IN (
        SELECT DISTINCT employee_id FROM attendance 
        WHERE date >= DATE_SUB(CURDATE(), INTERVAL 3 DAY)
    ) 
    AND e.id NOT IN (
        SELECT DISTINCT employee_id FROM leave_requests
        WHERE status = 'Approved' 
        AND end_date >= DATE_SUB(CURDATE(), INTERVAL 3 DAY)
    )
    AND e.status = 'Active'
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h2>
            <div class="d-flex align-items-center gap-3">
                <!-- Notification Bell -->
                <div class="dropdown">
                    <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-bell fa-lg"></i>
                        <?php 
                        $pendingLeaves = 0;
                        $pendingPayroll = 0;
                        $approvedLeaves = 0;
                        $paidPayroll = 0;
                        $todayAbsent = 0;
                        $todayPresent = 0;
                        $inactiveEmployees = 0;
                        
                        try {
                            $leaves = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE status = 'Pending'");
                            $leaves->execute();
                            $pendingLeaves = $leaves->fetchColumn();
                            
                            $payroll = $pdo->prepare("SELECT COUNT(*) FROM payroll WHERE status = 'Pending'");
                            $payroll->execute();
                            $pendingPayroll = $payroll->fetchColumn();
                            
                            $approved = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE status = 'Approved'");
                            $approved->execute();
                            $approvedLeaves = $approved->fetchColumn();
                            
                            $paid = $pdo->prepare("SELECT COUNT(*) FROM payroll WHERE status = 'Paid'");
                            $paid->execute();
                            $paidPayroll = $paid->fetchColumn();
                            
                            $today = date('Y-m-d');
                            $absent = $pdo->prepare("SELECT COUNT(DISTINCT employee_id) FROM attendance WHERE date = ? AND time_in IS NULL");
                            $absent->execute([$today]);
                            $todayAbsent = $absent->fetchColumn();
                            
                            $present = $pdo->prepare("SELECT COUNT(DISTINCT employee_id) FROM attendance WHERE date = ? AND time_in IS NOT NULL");
                            $present->execute([$today]);
                            $todayPresent = $present->fetchColumn();
                            
                            $inactive = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE status = 'Inactive'");
                            $inactive->execute();
                            $inactiveEmployees = $inactive->fetchColumn();
                        } catch (PDOException $e) {}
                        
                        $totalNotifications = $pendingLeaves + $pendingPayroll + $approvedLeaves + $paidPayroll + $todayAbsent + $todayPresent + $inactiveEmployees;
                        ?>
                        <?php if ($totalNotifications > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?= $totalNotifications ?>
                        </span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" style="min-width: 500px; max-height: 650px; overflow-y: auto;">
                        <li><h6 class="dropdown-header"><i class="fas fa-bell me-2"></i>Notifications (<?= $totalNotifications ?>)</h6></li>
                        <li><hr class="dropdown-divider"></li>
                        
                        <!-- Employee Status - Inactive -->
                        <?php if ($inactiveEmployees > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #f8d7da; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-user-slash me-1"></i>Inactive Employees (<?= $inactiveEmployees ?>)
                        </h6></li>
                        <?php 
                        try {
                            $inactiveEmps = $pdo->prepare("
                                SELECT id, employee_code, first_name, last_name, status
                                FROM employees
                                WHERE status = 'Inactive'
                                ORDER BY first_name
                                LIMIT 5
                            ");
                            $inactiveEmps->execute();
                            $inactiveList = $inactiveEmps->fetchAll();
                            
                            foreach ($inactiveList as $ie) {
                                echo '<li>';
                                echo '<a href="employees.php" class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px; text-decoration: none; color: inherit;">';
                                echo '<div class="d-flex justify-content-between align-items-start">';
                                echo '<div>';
                                echo '<i class="fas fa-user-slash text-danger me-2"></i>';
                                echo '<strong>' . htmlspecialchars($ie['first_name'] . ' ' . $ie['last_name']) . '</strong><br>';
                                echo '<small class="text-muted">' . htmlspecialchars($ie['employee_code']) . '</small>';
                                echo '</div>';
                                echo '</div>';
                                echo '</a>';
                                echo '</li>';
                            }
                        } catch (PDOException $e) {}
                        ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        
                        <!-- Today's Attendance - Absent -->
                        <?php if ($todayAbsent > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #f8d7da; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-times-circle me-1"></i>Absent Today (<?= $todayAbsent ?>)
                        </h6></li>
                        <?php 
                        try {
                            $today = date('Y-m-d');
                            $absentEmps = $pdo->prepare("
                                SELECT DISTINCT e.id, e.employee_code, e.first_name, e.last_name
                                FROM employees e
                                LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = ?
                                WHERE a.time_in IS NULL AND e.status = 'Active'
                                ORDER BY e.first_name
                                LIMIT 5
                            ");
                            $absentEmps->execute([$today]);
                            $absentList = $absentEmps->fetchAll();
                            
                            foreach ($absentList as $ae) {
                                echo '<li>';
                                echo '<a href="leave_calendar.php?employee_id=' . $ae['id'] . '" class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px; text-decoration: none; color: inherit;">';
                                echo '<div class="d-flex justify-content-between align-items-start">';
                                echo '<div>';
                                echo '<i class="fas fa-times-circle text-danger me-2"></i>';
                                echo '<strong>' . htmlspecialchars($ae['first_name'] . ' ' . $ae['last_name']) . '</strong><br>';
                                echo '<small class="text-muted">' . htmlspecialchars($ae['employee_code']) . '</small>';
                                echo '</div>';
                                echo '</div>';
                                echo '</a>';
                                echo '</li>';
                            }
                        } catch (PDOException $e) {}
                        ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        
                        <!-- Today's Attendance - Present -->
                        <?php if ($todayPresent > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #d4edda; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-check-circle me-1"></i>Present Today (<?= $todayPresent ?>)
                        </h6></li>
                        <?php 
                        try {
                            $today = date('Y-m-d');
                            $presentEmps = $pdo->prepare("
                                SELECT DISTINCT e.id, e.employee_code, e.first_name, e.last_name, a.time_in
                                FROM employees e
                                JOIN attendance a ON e.id = a.employee_id AND a.date = ?
                                WHERE a.time_in IS NOT NULL
                                ORDER BY a.time_in DESC
                                LIMIT 5
                            ");
                            $presentEmps->execute([$today]);
                            $presentList = $presentEmps->fetchAll();
                            
                            foreach ($presentList as $pe) {
                                echo '<li>';
                                echo '<div class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px;">';
                                echo '<div class="d-flex justify-content-between align-items-start">';
                                echo '<div>';
                                echo '<i class="fas fa-check-circle text-success me-2"></i>';
                                echo '<strong>' . htmlspecialchars($pe['first_name'] . ' ' . $pe['last_name']) . '</strong><br>';
                                echo '<small class="text-muted">' . htmlspecialchars($pe['employee_code']) . ' - ' . date('H:i', strtotime($pe['time_in'])) . '</small>';
                                echo '</div>';
                                echo '</div>';
                                echo '</div>';
                                echo '</li>';
                            }
                        } catch (PDOException $e) {}
                        ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        
                        <!-- Pending Absence Requests -->
                        <?php if ($pendingLeaves > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #fff3cd; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-file-alt me-1"></i>Absence Requests (<?= $pendingLeaves ?> pending)
                        </h6></li>
                        <?php 
                        try {
                            $pendingLeaveReqs = $pdo->prepare("
                                SELECT lr.*, e.employee_code, e.first_name, e.last_name 
                                FROM leave_requests lr
                                JOIN employees e ON lr.employee_id = e.id
                                WHERE lr.status = 'Pending'
                                ORDER BY lr.created_at DESC
                                LIMIT 5
                            ");
                            $pendingLeaveReqs->execute();
                            $leaveReqs = $pendingLeaveReqs->fetchAll();
                            
                            if (empty($leaveReqs)) {
                                echo '<li><p class="dropdown-item text-muted mb-0 small">No pending requests</p></li>';
                            } else {
                                foreach ($leaveReqs as $lr) {
                                    echo '<li>';
                                    echo '<a href="leave_requests.php" class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px; text-decoration: none; color: inherit;">';
                                    echo '<div class="d-flex justify-content-between align-items-start">';
                                    echo '<div>';
                                    echo '<i class="fas fa-hourglass-half text-warning me-2"></i>';
                                    echo '<strong>' . htmlspecialchars($lr['first_name'] . ' ' . $lr['last_name']) . '</strong><br>';
                                    echo '<small class="text-muted">' . htmlspecialchars($lr['leave_type']) . ' - ' . date('M d, Y', strtotime($lr['start_date'])) . '</small>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</a>';
                                    echo '</li>';
                                }
                            }
                        } catch (PDOException $e) {}
                        ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        
                        <!-- Approved Absence Requests -->
                        <?php if ($approvedLeaves > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #d4edda; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-check-circle me-1"></i>Approved Requests (<?= $approvedLeaves ?> total)
                        </h6></li>
                        <?php 
                        try {
                            $approvedLeaveReqs = $pdo->prepare("
                                SELECT lr.*, e.employee_code, e.first_name, e.last_name 
                                FROM leave_requests lr
                                JOIN employees e ON lr.employee_id = e.id
                                WHERE lr.status = 'Approved'
                                ORDER BY lr.created_at DESC 
                                LIMIT 3
                            ");
                            $approvedLeaveReqs->execute();
                            $approvedList = $approvedLeaveReqs->fetchAll();
                            
                            foreach ($approvedList as $al) {
                                echo '<li>';
                                echo '<div class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px;">';
                                echo '<div class="d-flex justify-content-between align-items-start">';
                                echo '<div>';
                                echo '<i class="fas fa-check-circle text-success me-2"></i>';
                                echo '<strong>' . htmlspecialchars($al['first_name'] . ' ' . $al['last_name']) . '</strong><br>';
                                echo '<small class="text-muted">' . htmlspecialchars($al['leave_type']) . ' - ' . date('M d, Y', strtotime($al['start_date'])) . '</small>';
                                echo '</div>';
                                echo '</div>';
                                echo '</div>';
                                echo '</li>';
                            }
                        } catch (PDOException $e) {}
                        ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        
                        <!-- Pending Payroll -->
                        <?php if ($pendingPayroll > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #fff3cd; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-money-bill-wave me-1"></i>Payroll (<?= $pendingPayroll ?> pending)
                        </h6></li>
                        <?php 
                        try {
                            $pendingPayrollReqs = $pdo->prepare("
                                SELECT p.*, e.employee_code, e.first_name, e.last_name 
                                FROM payroll p
                                JOIN employees e ON p.employee_id = e.id
                                WHERE p.status = 'Pending'
                                ORDER BY p.period_end DESC
                                LIMIT 5
                            ");
                            $pendingPayrollReqs->execute();
                            $payrollReqs = $pendingPayrollReqs->fetchAll();
                            
                            if (empty($payrollReqs)) {
                                echo '<li><p class="dropdown-item text-muted mb-0 small">No pending payroll</p></li>';
                            } else {
                                foreach ($payrollReqs as $pr) {
                                    echo '<li>';
                                    echo '<div class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px; cursor: default;">';
                                    echo '<div class="d-flex justify-content-between align-items-start">';
                                    echo '<div>';
                                    echo '<i class="fas fa-hourglass-half text-warning me-2"></i>';
                                    echo '<strong>' . htmlspecialchars($pr['first_name'] . ' ' . $pr['last_name']) . '</strong><br>';
                                    echo '<small class="text-muted">₱' . number_format($pr['net_pay'], 2) . ' - ' . date('M d, Y', strtotime($pr['period_end'])) . '</small><br>';
                                    echo '<span class="badge bg-warning" style="font-size: 10px;">Pending</span>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</li>';
                                }
                            }
                        } catch (PDOException $e) {}
                        ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        
                        <!-- Paid Payroll -->
                        <?php if ($paidPayroll > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #d4edda; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-check-circle me-1"></i>Paid Payroll (<?= $paidPayroll ?> total)
                        </h6></li>
                        <?php 
                        try {
                            $paidPayrollReqs = $pdo->prepare("
                                SELECT p.*, e.employee_code, e.first_name, e.last_name 
                                FROM payroll p
                                JOIN employees e ON p.employee_id = e.id
                                WHERE p.status = 'Paid'
                                ORDER BY p.period_end DESC 
                                LIMIT 3
                            ");
                            $paidPayrollReqs->execute();
                            $paidPayrolls = $paidPayrollReqs->fetchAll();
                            
                            foreach ($paidPayrolls as $pp) {
                                echo '<li>';
                                echo '<div class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px; cursor: default;">';
                                echo '<div class="d-flex justify-content-between align-items-start">';
                                echo '<div>';
                                echo '<i class="fas fa-check-circle text-success me-2"></i>';
                                echo '<strong>' . htmlspecialchars($pp['first_name'] . ' ' . $pp['last_name']) . '</strong><br>';
                                echo '<small class="text-muted">₱' . number_format($pp['net_pay'], 2) . ' - ' . date('M d, Y', strtotime($pp['period_end'])) . '</small><br>';
                                echo '<span class="badge bg-success" style="font-size: 10px;">Paid</span>';
                                echo '</div>';
                                echo '</div>';
                                echo '</div>';
                                echo '</li>';
                            }
                        } catch (PDOException $e) {}
                        ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        
                        <!-- No Notifications -->
                        <?php if ($totalNotifications === 0): ?>
                        <li><p class="dropdown-item text-center text-muted small py-3">
                            <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                            No notifications
                        </p></li>
                        <?php else: ?>
                        <li class="text-center py-2 border-top">
                            <a href="notifications.php" class="small text-primary" style="text-decoration: none; font-weight: 600;">
                                <i class="fas fa-list me-1"></i>View All Notifications
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <span class="text-muted">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></span>
            </div>
        </div>

        <!-- Pending Notifications Alert -->
        <?php 
        $pendingAdvances = 0;
        try {
            $advStmt = $pdo->prepare("SELECT COUNT(*) FROM advance_payments WHERE status = 'Pending'");
            $advStmt->execute();
            $pendingAdvances = $advStmt->fetchColumn();
        } catch (PDOException $e) {}
        ?>
        
        <?php if ($pendingLeaves > 0 || $pendingPayroll > 0 || $pendingAdvances > 0): ?>
        <div class="row mb-4">
            <?php if ($pendingLeaves > 0): ?>
            <div class="col-md-6">
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-calendar-times me-2"></i>
                    <strong><?= $pendingLeaves ?> Pending Leave Request<?= $pendingLeaves > 1 ? 's' : '' ?></strong>
                    <p class="mb-2">Employees are waiting for leave approval.</p>
                    <a href="leave_requests.php" class="btn btn-sm btn-warning">Review Requests</a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($pendingPayroll > 0): ?>
            <div class="col-md-6">
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="fas fa-money-bill-wave me-2"></i>
                    <strong><?= $pendingPayroll ?> Pending Payroll<?= $pendingPayroll > 1 ? 's' : '' ?></strong>
                    <p class="mb-2">Payroll records are ready to be processed and paid.</p>
                    <a href="payroll_calculator.php" class="btn btn-sm btn-info">Process Payroll</a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($pendingAdvances > 0): ?>
            <div class="col-md-6">
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-money-bill-wave me-2"></i>
                    <strong><?= $pendingAdvances ?> Pending Advance Payment Request<?= $pendingAdvances > 1 ? 's' : '' ?></strong>
                    <p class="mb-2">Employees are requesting advance payments. Review and approve/reject.</p>
                    <a href="advance_payments_management.php" class="btn btn-sm btn-warning">Review Requests</a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Advance Payment Processing Section -->
        <?php if ($pendingAdvances > 0): ?>
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Process Advance Payment Requests (<?= $pendingAdvances ?>)</h5>
            </div>
            <div class="card-body">
                <?php 
                try {
                    $pendingAdvStmt = $pdo->prepare("
                        SELECT ap.*, e.employee_code, e.first_name, e.last_name, e.hiring_date, e.department
                        FROM advance_payments ap
                        JOIN employees e ON ap.employee_id = e.id
                        WHERE ap.status = 'Pending'
                        ORDER BY ap.requested_at DESC
                    ");
                    $pendingAdvStmt->execute();
                    $pendingAdvList = $pendingAdvStmt->fetchAll();
                    
                    if (!empty($pendingAdvList)):
                    ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Employee</th>
                                    <th>Amount</th>
                                    <th>Reason</th>
                                    <th>Tenure</th>
                                    <th>Eligibility</th>
                                    <th>Requested</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingAdvList as $adv): 
                                    $hireDate = new DateTime($adv['hiring_date']);
                                    $today = new DateTime();
                                    $interval = $today->diff($hireDate);
                                    $monthsEmployed = ($interval->y * 12) + $interval->m;
                                    $isEligible = $monthsEmployed >= 3;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($adv['employee_code']) ?></strong><br>
                                        <small><?= htmlspecialchars($adv['first_name'] . ' ' . $adv['last_name']) ?></small><br>
                                        <small class="text-muted"><?= $adv['department'] ?></small>
                                    </td>
                                    <td><strong>₱<?= number_format($adv['amount'], 2) ?></strong></td>
                                    <td><?= htmlspecialchars($adv['reason']) ?><br><small class="text-muted"><?= htmlspecialchars($adv['notes'] ?? '') ?></small></td>
                                    <td><?= $monthsEmployed ?> months</td>
                                    <td>
                                        <?php if ($isEligible): ?>
                                            <span class="badge bg-success">Eligible</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Not Eligible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M d, Y H:i', strtotime($adv['requested_at'])) ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approveModal<?= $adv['id'] ?>">
                                            <i class="fas fa-check me-1"></i>Approve
                                        </button>
                                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $adv['id'] ?>">
                                            <i class="fas fa-times me-1"></i>Reject
                                        </button>
                                        <?php if (!$isEligible): ?>
                                            <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#emergencyModal<?= $adv['id'] ?>">
                                                <i class="fas fa-exclamation me-1"></i>Emergency
                                            </button>
                                        <?php endif; ?>
                                        
                                        <!-- Approve Modal -->
                                        <div class="modal fade" id="approveModal<?= $adv['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-success text-white">
                                                        <h5 class="modal-title">Approve Advance Payment</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <p><strong>Employee:</strong> <?= htmlspecialchars($adv['first_name'] . ' ' . $adv['last_name']) ?></p>
                                                            <p><strong>Amount:</strong> ₱<?= number_format($adv['amount'], 2) ?></p>
                                                            <p><strong>Reason:</strong> <?= htmlspecialchars($adv['reason']) ?></p>
                                                            <p><strong>Notes:</strong> <?= htmlspecialchars($adv['notes'] ?? 'None') ?></p>
                                                            <p class="text-muted"><small>This will be deducted from their next Saturday payment.</small></p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <input type="hidden" name="advance_id" value="<?= $adv['id'] ?>">
                                                            <input type="hidden" name="advance_action" value="approve">
                                                            <button type="submit" class="btn btn-success">
                                                                <i class="fas fa-check me-1"></i>Approve
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Reject Modal -->
                                        <div class="modal fade" id="rejectModal<?= $adv['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-danger text-white">
                                                        <h5 class="modal-title">Reject Advance Payment</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <p><strong>Employee:</strong> <?= htmlspecialchars($adv['first_name'] . ' ' . $adv['last_name']) ?></p>
                                                            <p><strong>Amount:</strong> ₱<?= number_format($adv['amount'], 2) ?></p>
                                                            <div class="mb-3">
                                                                <label class="form-label">Rejection Reason</label>
                                                                <textarea name="reject_reason" class="form-control" rows="3" required placeholder="Explain why this request is being rejected..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <input type="hidden" name="advance_id" value="<?= $adv['id'] ?>">
                                                            <input type="hidden" name="advance_action" value="reject">
                                                            <button type="submit" class="btn btn-danger">
                                                                <i class="fas fa-times me-1"></i>Reject
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Emergency Modal -->
                                        <?php if (!$isEligible): ?>
                                        <div class="modal fade" id="emergencyModal<?= $adv['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-info text-white">
                                                        <h5 class="modal-title">Emergency Advance Approval</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <p><strong>Employee:</strong> <?= htmlspecialchars($adv['first_name'] . ' ' . $adv['last_name']) ?></p>
                                                            <p><strong>Tenure:</strong> <?= $monthsEmployed ?> months (requires 3 months)</p>
                                                            <p><strong>Amount:</strong> ₱<?= number_format($adv['amount'], 2) ?></p>
                                                            <p class="text-muted"><small>This approval will also grant this employee future advance payment eligibility.</small></p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <input type="hidden" name="advance_id" value="<?= $adv['id'] ?>">
                                                            <input type="hidden" name="advance_action" value="emergency_approve">
                                                            <button type="submit" class="btn btn-info">
                                                                <i class="fas fa-exclamation me-1"></i>Emergency Approve
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif;
                } catch (PDOException $e) {}
                ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Total Employees</h6>
                                <h2><?= $totalEmployees ?></h2>
                            </div>
                            <i class="fas fa-users fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Active</h6>
                                <h2><?= $activeCount ?></h2>
                            </div>
                            <i class="fas fa-user-check fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Inactive</h6>
                                <h2><?= $inactiveCount ?></h2>
                            </div>
                            <i class="fas fa-user-times fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Departments</h6>
                                <h2>3</h2>
                            </div>
                            <i class="fas fa-sitemap fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Attendance Status -->
        <?php 
        $attendanceStats = getTodayAttendanceStats($pdo, ($isOfficeAdmin ? 'Office' : null));
        $todayEmployees = getAllEmployeesTodayStatus($pdo, 8, ($isOfficeAdmin ? 'Office' : null));
        ?>
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Today's Attendance Status - <?= date('F d, Y') ?></h5>
                    </div>
                    <div class="card-body">
                        <!-- Attendance Stats Summary -->
                        <div class="row mb-4">
                            <div class="col-md-2">
                                <div class="text-center p-3 bg-light rounded">
                                    <h6 class="text-muted mb-2">Present</h6>
                                    <h3 class="text-success mb-0"><?= $attendanceStats['present'] ?></h3>
                                    <small class="text-muted">On time</small>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center p-3 bg-light rounded">
                                    <h6 class="text-muted mb-2">Late</h6>
                                    <h3 class="text-warning mb-0"><?= $attendanceStats['late'] ?></h3>
                                    <small class="text-muted">Arrived late</small>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center p-3 bg-light rounded">
                                    <h6 class="text-muted mb-2">Absent</h6>
                                    <h3 class="text-danger mb-0"><?= $attendanceStats['absent'] ?></h3>
                                    <small class="text-muted">No record</small>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center p-3 bg-light rounded">
                                    <h6 class="text-muted mb-2">Total Active</h6>
                                    <h3 class="text-primary mb-0"><?= $attendanceStats['total_active'] ?></h3>
                                    <small class="text-muted">Employees</small>
                                </div>
                            </div>
                        </div>

                        <!-- Employee Attendance List -->
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Status</th>
                                        <th>Time In</th>
                                        <th>Time Out</th>
                                        <th>Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($todayEmployees)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                                            No attendance records yet
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($todayEmployees as $emp): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($emp['employee_code']) ?></strong><br>
                                                <small class="text-muted"><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge <?= $emp['badge_class'] ?>">
                                                    <i class="fas <?= $emp['icon'] ?> me-1"></i><?= $emp['status'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($emp['time_in']): ?>
                                                    <strong><?= date('H:i A', strtotime($emp['time_in'])) ?></strong>
                                                    <?php if ($emp['is_late']): ?>
                                                        <br><small class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i>Late</small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($emp['time_out']): ?>
                                                    <strong><?= date('H:i A', strtotime($emp['time_out'])) ?></strong>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small><?= htmlspecialchars($emp['message']) ?></small>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><i class="fas fa-user-check me-2"></i>Status Distribution</div>
                    <div class="card-body p-3">
                        <canvas id="statusChart" style="height: 260px;"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><i class="fas fa-building me-2"></i>Department Distribution</div>
                    <div class="card-body p-3">
                        <canvas id="deptChart" style="height: 260px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Advance Payments -->
        <?php 
        $pendingAdvances = 0;
        try {
            $advStmt = $pdo->prepare("SELECT COUNT(*) FROM advance_payments WHERE status = 'Pending'");
            $advStmt->execute();
            $pendingAdvances = $advStmt->fetchColumn();
        } catch (PDOException $e) {}
        
        if ($pendingAdvances > 0):
        ?>
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Pending Advance Payment Requests (<?= $pendingAdvances ?>)</h5>
            </div>
            <div class="card-body">
                <?php 
                try {
                    $pendingAdvStmt = $pdo->prepare("
                        SELECT ap.*, e.employee_code, e.first_name, e.last_name, e.hiring_date
                        FROM advance_payments ap
                        JOIN employees e ON ap.employee_id = e.id
                        WHERE ap.status = 'Pending'
                        ORDER BY ap.requested_at DESC
                        LIMIT 5
                    ");
                    $pendingAdvStmt->execute();
                    $pendingAdvList = $pendingAdvStmt->fetchAll();
                    
                    if (!empty($pendingAdvList)):
                    ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Employee</th>
                                    <th>Amount</th>
                                    <th>Reason</th>
                                    <th>Requested</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingAdvList as $adv): 
                                    $hireDate = new DateTime($adv['hiring_date']);
                                    $today = new DateTime();
                                    $interval = $today->diff($hireDate);
                                    $monthsEmployed = ($interval->y * 12) + $interval->m;
                                    $isEligible = $monthsEmployed >= 3;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($adv['employee_code']) ?></strong><br>
                                        <small><?= htmlspecialchars($adv['first_name'] . ' ' . $adv['last_name']) ?></small>
                                    </td>
                                    <td><strong>₱<?= number_format($adv['amount'], 2) ?></strong></td>
                                    <td><?= htmlspecialchars($adv['reason']) ?></td>
                                    <td><?= date('M d, Y', strtotime($adv['requested_at'])) ?></td>
                                    <td>
                                        <a href="advance_payments_management.php" class="btn btn-sm btn-primary">
                                            <i class="fas fa-check me-1"></i>Review
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="advance_payments_management.php" class="btn btn-warning">
                            <i class="fas fa-list me-1"></i>View All Pending Requests
                        </a>
                    </div>
                    <?php endif;
                } catch (PDOException $e) {}
                ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Employee List -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-list me-2"></i>Employees</span>
                <a href="employees.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Age</th>
                                <th>Department</th>
                                <th>Hiring Date</th>
                                <th>QR Code</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentEmployees as $emp): 
                                $age = date_diff(date_create($emp['birthdate']), date_create('today'))->y;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($emp['employee_code']) ?></td>
                                <td><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
                                <td><?= $age ?></td>
                                <td><span class="badge bg-secondary"><?= $emp['department'] ?></span></td>
                                <td><?= date('M d, Y', strtotime($emp['hiring_date'])) ?></td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary" href="qr_generator.php?emp_id=<?= $emp['id'] ?>">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                </td>
                                <?php 
                                    $statusKey = strtolower(trim($emp['status'] ?? ''));
                                    if ($statusKey === '') {
                                        $statusKey = 'active';
                                    }
                                    $statusClass = 'secondary';
                                    if ($statusKey === 'active') $statusClass = 'success';
                                    elseif ($statusKey === 'inactive') $statusClass = 'danger';
                                    $statusLabel = ucwords($statusKey);
                                ?>
                                <td>
                                    <span class="badge bg-<?= $statusClass ?>">
                                        <?= $statusLabel ?>
                                    </span>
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
    <style>
        .calendar-container { max-width: 100%; }
        .calendar-day { text-align: center; padding: 8px; position: relative; }
        .calendar-day.present { background-color: #d4edda; border: 1px solid #28a745; }
        .calendar-day.late { background-color: #fff3cd; border: 1px solid #ffc107; }
        .calendar-day.absent { background-color: #f8d7da; border: 1px solid #dc3545; }
        .calendar-day.leave { background-color: #d1ecf1; border: 1px solid #17a2b8; }
        .calendar-day.other { background-color: #e2e3e5; }
        .calendar-legend { display: flex; gap: 15px; margin-top: 15px; flex-wrap: wrap; }
        .legend-item { display: flex; align-items: center; gap: 5px; }
        .legend-color { width: 20px; height: 20px; border-radius: 3px; }
    </style>
    <script>
        // Active vs Inactive Chart
        new Chart(document.getElementById('statusChart'), {
            type: 'pie',
            data: {
                labels: ['Active', 'Inactive'],
                datasets: [{
                    label: 'Employees',
                    data: [<?= $activeCount ?>, <?= $inactiveCount ?>],
                    backgroundColor: ['#28a745', '#dc3545']
                }]
            },
            options: {
                plugins: {
                    legend: { position: 'bottom' }
                },
                maintainAspectRatio: false
            }
        });

        // Department Chart
        new Chart(document.getElementById('deptChart'), {
            type: 'pie',
            data: {
                labels: ['Operations', 'Planters', 'Office'],
                datasets: [{
                    data: [<?= $deptCounts['Operations'] ?? 0 ?>, <?= $deptCounts['Planters'] ?? 0 ?>, <?= $deptCounts['Office'] ?? 0 ?>],
                    backgroundColor: ['#f39c12', '#27ae60', '#9b59b6']
                }]
            }
            ,
            options: {
                plugins: {
                    legend: { position: 'bottom' }
                },
                maintainAspectRatio: false
            }
        });
    </script>
</body>
</html>
