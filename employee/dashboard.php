<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/attendance_status_helper.php';

// Get employee info
try {
    $userStmt = $pdo->prepare("SELECT employee_code FROM users WHERE id = ?");
    $userStmt->execute([$_SESSION['user_id']]);
    $userRecord = $userStmt->fetch();
    
    if (!$userRecord || !$userRecord['employee_code']) {
        die("Error: User record incomplete. Please contact administrator.");
    }
    
    $employeeCode = $userRecord['employee_code'];
    
        $employee = $pdo->prepare("SELECT * FROM employees WHERE employee_code = ?");
        $employee->execute([$employeeCode]);
        $emp = $employee->fetch();

        if (!$emp) {
        $insert = $pdo->prepare("
            INSERT INTO employees (employee_code, first_name, last_name, department, position, hiring_date, birthdate, gender, status, qr_code)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insert->execute([
            $employeeCode,
            $_SESSION['username'] ?? 'Employee',
            'User',
            'General',
            'Staff',
            date('Y-m-d'),
            date('Y-m-d', strtotime('-30 years')),
            'Not Specified',
            'Active',
            null
        ]);
        
        $employee = $pdo->prepare("SELECT * FROM employees WHERE employee_code = ?");
        $employee->execute([$employeeCode]);
        $emp = $employee->fetch();
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Guard: invalidate session if employee is inactive/removed
if ($emp && isset($emp['status']) && strtolower($emp['status']) !== 'active') {
    header('Location: ../auth/logout.php?reason=inactive');
    exit;
}

// Get recent attendance
$attendanceRecords = [];
try {
    $attendance = $pdo->prepare("
        SELECT * FROM attendance 
        WHERE employee_id = ? 
        ORDER BY date DESC
    ");
    $attendance->execute([$emp['id']]);
    $attendanceRaw = $attendance->fetchAll();

    $seenDates = [];
    foreach ($attendanceRaw as $record) {
        if (!isset($seenDates[$record['date']])) {
            $seenDates[$record['date']] = true;
            $attendanceRecords[] = $record;
        }
    }
} catch (PDOException $e) {
    // Table might not exist yet
}

// Get recent payroll
$payrollRecords = [];
try {
    $payroll = $pdo->prepare("
        SELECT * FROM payroll 
        WHERE employee_id = ? 
        ORDER BY period_end DESC
    ");
    $payroll->execute([$emp['id']]);
    $payrollRecords = $payroll->fetchAll();
} catch (PDOException $e) {
    // Table might not exist yet
}

// Get today's attendance
$todayAttendance = null;
try {
    $today = date('Y-m-d');
    $todayAtt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
    $todayAtt->execute([$emp['id'], $today]);
    $todayAttendance = $todayAtt->fetch();
} catch (PDOException $e) {
    // Table might not exist yet
}

// Get pending absence requests
$pendingLeaves = 0;
try {
    $leaveStmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE employee_id = ? AND status = 'Pending'");
    $leaveStmt->execute([$emp['id']]);
    $pendingLeaves = $leaveStmt->fetchColumn();
} catch (PDOException $e) {
    // Table might not exist yet
}

// Get pending payroll
$pendingPayroll = 0;
try {
    $payrollStmt = $pdo->prepare("SELECT COUNT(*) FROM payroll WHERE employee_id = ? AND status = 'Pending'");
    $payrollStmt->execute([$emp['id']]);
    $pendingPayroll = $payrollStmt->fetchColumn();
} catch (PDOException $e) {
    // Table might not exist yet
}

// Get pending advance payments
$pendingAdvances = 0;
try {
    $advanceStmt = $pdo->prepare("SELECT COUNT(*) FROM advance_payments WHERE employee_id = ? AND status = 'Pending'");
    $advanceStmt->execute([$emp['id']]);
    $pendingAdvances = $advanceStmt->fetchColumn();
} catch (PDOException $e) {
    // Table might not exist yet
}

$totalNotifications = $pendingLeaves + $pendingPayroll + $pendingAdvances;

// Calculate total attendance this month
$monthAttendanceCount = 0;
try {
    $monthStart = date('Y-m-01');
    $monthEnd = date('Y-m-t');
    $monthAtt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE employee_id = ? AND date BETWEEN ? AND ?");
    $monthAtt->execute([$emp['id'], $monthStart, $monthEnd]);
    $monthAttendanceCount = $monthAtt->fetchColumn();
} catch (PDOException $e) {
    // Table might not exist yet
}

// Get total earnings this month
$monthEarnings = 0;
try {
    $monthPayroll = $pdo->prepare("SELECT SUM(net_pay) FROM payroll WHERE employee_id = ? AND DATE_FORMAT(period_end, '%Y-%m') = ?");
    $monthPayroll->execute([$emp['id'], date('Y-m')]);
    $monthEarnings = $monthPayroll->fetchColumn() ?? 0;
} catch (PDOException $e) {
    // Table might not exist yet
}

// Get leave requests
$leaveRecords = [];
try {
    $leaveRequests = $pdo->prepare("
        SELECT * FROM leave_requests 
        WHERE employee_id = ? 
        ORDER BY created_at DESC
    ");
    $leaveRequests->execute([$emp['id']]);
    $leaveRecords = $leaveRequests->fetchAll();
} catch (PDOException $e) {
    // Table might not exist yet
}

// Handle leave request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_leave'])) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, reason) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $emp['id'],
            $_POST['leave_type'],
            $_POST['start_date'],
            $_POST['end_date'],
            $_POST['reason']
        ]);
        header('Location: dashboard.php?success=Leave request submitted');
        exit;
    } catch (PDOException $e) {
        $error = "Error submitting leave request. Please run setup first.";
    }
}

// Handle advance payment request submission
$advanceError = null;
$advanceSuccess = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_advance'])) {
    try {
        $amount = floatval($_POST['advance_amount'] ?? 0);
        $reason = $_POST['advance_reason'] ?? '';
        $notes = $_POST['advance_notes'] ?? '';
        
        if ($amount <= 0) {
            $advanceError = "Amount must be greater than 0";
        } elseif (empty($reason)) {
            $advanceError = "Please select a reason";
        } else {
            // Get latest payroll for validation
            $payrollStmt = $pdo->prepare("SELECT net_pay FROM payroll WHERE employee_id = ? ORDER BY period_end DESC LIMIT 1");
            $payrollStmt->execute([$emp['id']]);
            $latestPayroll = $payrollStmt->fetch();
            
            if ($latestPayroll && $amount > $latestPayroll['net_pay']) {
                $advanceError = "Amount cannot exceed your latest net pay (₱" . number_format($latestPayroll['net_pay'], 2) . ")";
            } else {
                // Insert advance payment request
                $insertStmt = $pdo->prepare("
                    INSERT INTO advance_payments (employee_id, amount, reason, notes, status, requested_at)
                    VALUES (?, ?, ?, ?, 'Pending', NOW())
                ");
                $insertStmt->execute([$emp['id'], $amount, $reason, $notes]);
                
                // Use POST-Redirect-GET pattern to prevent form resubmission
                header('Location: ' . $_SERVER['PHP_SELF'] . '?advance_success=1', true, 303);
                exit;
            }
        }
    } catch (PDOException $e) {
        $advanceError = "Error submitting request. Please try again.";
    }
}

$birthdate = $emp['birthdate'] ? date_create($emp['birthdate']) : null;
$age = $birthdate ? date_diff($birthdate, date_create('today'))->y : 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body {
            background-color: #f8fafc;
        }
        .navbar-brand {
            font-weight: 800;
            letter-spacing: 0.4px;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: box-shadow 0.2s ease;
        }
        .card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }
        .card-header {
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
            background-color: transparent;
        }
        .table th {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #6b7280;
            border-bottom: 2px solid #e5e7eb;
        }
        .badge {
            padding: 6px 10px;
            font-size: 11px;
            border-radius: 999px;
        }
        .container-fluid {
            max-width: 1400px;
            margin: 0 auto;
        }
        .row {
            row-gap: 1.5rem;
        }
        .card-body {
            padding: 1.5rem;
        }
        @media (max-width: 768px) {
            .col-md-3, .col-md-6, .col-md-9 {
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <i class="fas fa-building me-2"></i>LCC APS - Employee Portal
            </span>
            <div class="d-flex align-items-center gap-3">
                <!-- Notification Bell -->
                <div class="dropdown">
                    <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-bell fa-lg"></i>
                        <?php if ($totalNotifications > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?= $totalNotifications ?>
                        </span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" style="min-width: 400px; max-height: 500px; overflow-y: auto;">
                        <li><h6 class="dropdown-header"><i class="fas fa-bell me-2"></i>Notifications (<?= $totalNotifications ?>)</h6></li>
                        <li><hr class="dropdown-divider"></li>
                        
                        <!-- Pending Absence Requests -->
                        <?php if ($pendingLeaves > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #fff3cd; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-file-alt me-1"></i>Absence Requests (<?= $pendingLeaves ?> pending)
                        </h6></li>
                        <?php 
                        try {
                            $pendingLeaveReqs = $pdo->prepare("
                                SELECT * FROM leave_requests 
                                WHERE employee_id = ? AND status = 'Pending'
                                ORDER BY created_at DESC
                            ");
                            $pendingLeaveReqs->execute([$emp['id']]);
                            $leaveReqs = $pendingLeaveReqs->fetchAll();
                            
                            if (empty($leaveReqs)) {
                                echo '<li><p class="dropdown-item text-muted mb-0 small">No pending requests</p></li>';
                            } else {
                                foreach ($leaveReqs as $lr) {
                                    echo '<li>';
                                    echo '<a href="absence_requests.php" class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px; text-decoration: none; color: inherit;">';
                                    echo '<div class="d-flex justify-content-between align-items-start">';
                                    echo '<div>';
                                    echo '<i class="fas fa-hourglass-half text-warning me-2"></i>';
                                    echo '<strong>' . htmlspecialchars($lr['leave_type']) . '</strong><br>';
                                    echo '<small class="text-muted">' . date('M d, Y', strtotime($lr['start_date'])) . ' - ' . date('M d, Y', strtotime($lr['end_date'])) . '</small>';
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
                        
                        <!-- Pending Payroll -->
                        <?php if ($pendingPayroll > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #d1ecf1; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-money-bill-wave me-1"></i>Payroll (<?= $pendingPayroll ?> pending)
                        </h6></li>
                        <?php 
                        try {
                            $pendingPayrollReqs = $pdo->prepare("
                                SELECT * FROM payroll 
                                WHERE employee_id = ? AND status = 'Pending'
                                ORDER BY period_end DESC
                            ");
                            $pendingPayrollReqs->execute([$emp['id']]);
                            $payrollReqs = $pendingPayrollReqs->fetchAll();
                            
                            if (empty($payrollReqs)) {
                                echo '<li><p class="dropdown-item text-muted mb-0 small">No pending payroll</p></li>';
                            } else {
                                foreach ($payrollReqs as $pr) {
                                    echo '<li>';
                                    echo '<a href="payslips.php" class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px; text-decoration: none; color: inherit;">';
                                    echo '<div class="d-flex justify-content-between align-items-start">';
                                    echo '<div>';
                                    echo '<i class="fas fa-hourglass-half text-info me-2"></i>';
                                    echo '<strong>Payroll Period</strong><br>';
                                    echo '<small class="text-muted">₱' . number_format($pr['net_pay'], 2) . ' - ' . date('M d, Y', strtotime($pr['period_end'])) . '</small><br>';
                                    echo '<span class="badge bg-warning" style="font-size: 10px;">Pending</span>';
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

                        <!-- Pending Advance Payments -->
                        <?php if ($pendingAdvances > 0): ?>
                        <li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #fff3cd; padding: 8px 12px; margin: 0;">
                            <i class="fas fa-money-bill-wave me-1"></i>Advance Payments (<?= $pendingAdvances ?> pending)
                        </h6></li>
                        <?php 
                        try {
                            $pendingAdvanceReqs = $pdo->prepare("
                                SELECT * FROM advance_payments 
                                WHERE employee_id = ? AND status = 'Pending'
                                ORDER BY requested_at DESC
                            ");
                            $pendingAdvanceReqs->execute([$emp['id']]);
                            $advanceReqs = $pendingAdvanceReqs->fetchAll();
                            
                            if (empty($advanceReqs)) {
                                echo '<li><p class="dropdown-item text-muted mb-0 small">No pending advances</p></li>';
                            } else {
                                foreach ($advanceReqs as $adv) {
                                    echo '<li>';
                                    echo '<div class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px; cursor: default;">';
                                    echo '<div class="d-flex justify-content-between align-items-start">';
                                    echo '<div>';
                                    echo '<i class="fas fa-hourglass-half text-warning me-2"></i>';
                                    echo '<strong>Advance Request</strong><br>';
                                    echo '<small class="text-muted">₱' . number_format($adv['amount'], 2) . ' - ' . htmlspecialchars($adv['reason']) . '</small><br>';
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
                        
                        <!-- Approved Absence Requests -->
                        <?php 
                        try {
                            $approvedLeaveReqs = $pdo->prepare("
                                SELECT * FROM leave_requests 
                                WHERE employee_id = ? AND status = 'Approved'
                                ORDER BY created_at DESC 
                                LIMIT 3
                            ");
                            $approvedLeaveReqs->execute([$emp['id']]);
                            $approvedLeaves = $approvedLeaveReqs->fetchAll();
                            
                            if (!empty($approvedLeaves)) {
                                echo '<li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #d4edda; padding: 8px 12px; margin: 0;">';
                                echo '<i class="fas fa-check-circle me-1"></i>Approved Requests (Recent)';
                                echo '</h6></li>';
                                
                                foreach ($approvedLeaves as $al) {
                                    echo '<li>';
                                    echo '<div class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px;">';
                                    echo '<div class="d-flex justify-content-between align-items-start">';
                                    echo '<div>';
                                    echo '<i class="fas fa-check-circle text-success me-2"></i>';
                                    echo '<strong>' . htmlspecialchars($al['leave_type']) . '</strong><br>';
                                    echo '<small class="text-muted">' . date('M d, Y', strtotime($al['start_date'])) . ' - ' . date('M d, Y', strtotime($al['end_date'])) . '</small>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</li>';
                                }
                                echo '<li><hr class="dropdown-divider"></li>';
                            }
                        } catch (PDOException $e) {}
                        ?>
                        
                        <!-- Approved/Deducted Advance Payments -->
                        <?php 
                        try {
                            $recentAdvances = $pdo->prepare("
                                SELECT * FROM advance_payments 
                                WHERE employee_id = ? AND status IN ('Approved', 'Deducted')
                                ORDER BY requested_at DESC 
                                LIMIT 3
                            ");
                            $recentAdvances->execute([$emp['id']]);
                            $advUpdates = $recentAdvances->fetchAll();
                            
                            if (!empty($advUpdates)) {
                                echo '<li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #d1ecf1; padding: 8px 12px; margin: 0;">';
                                echo '<i class="fas fa-info-circle me-1"></i>Advance Payments (Updates)';
                                echo '</h6></li>';
                                
                                foreach ($advUpdates as $adv) {
                                    $statusColor = $adv['status'] === 'Approved' ? 'success' : 'info';
                                    echo '<li>';
                                    echo '<div class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px;">';
                                    echo '<div class="d-flex justify-content-between align-items-start">';
                                    echo '<div>';
                                    echo '<i class="fas fa-money-bill-wave text-' . $statusColor . ' me-2"></i>';
                                    echo '<strong>' . $adv['status'] . '</strong><br>';
                                    echo '<small class="text-muted">₱' . number_format($adv['amount'], 2) . ' - ' . htmlspecialchars($adv['reason']) . '</small>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</li>';
                                }
                                echo '<li><hr class="dropdown-divider"></li>';
                            }
                        } catch (PDOException $e) {}
                        ?>

                        <!-- Paid Payroll -->
                        <?php 
                        try {
                            $paidPayrollReqs = $pdo->prepare("
                                SELECT * FROM payroll 
                                WHERE employee_id = ? AND status = 'Paid'
                                ORDER BY period_end DESC 
                                LIMIT 3
                            ");
                            $paidPayrollReqs->execute([$emp['id']]);
                            $paidPayrolls = $paidPayrollReqs->fetchAll();
                            
                            if (!empty($paidPayrolls)) {
                                echo '<li><h6 class="dropdown-header" style="font-size: 0.85rem; color: #666; background: #d4edda; padding: 8px 12px; margin: 0;">';
                                echo '<i class="fas fa-check-circle me-1"></i>Paid Payroll (Recent)';
                                echo '</h6></li>';
                                
                                foreach ($paidPayrolls as $pp) {
                                    echo '<li>';
                                    echo '<div class="dropdown-item small p-2" style="background: #f8f9fa; border-radius: 4px; margin: 4px 8px;">';
                                    echo '<div class="d-flex justify-content-between align-items-start">';
                                    echo '<div>';
                                    echo '<i class="fas fa-check-circle text-success me-2"></i>';
                                    echo '<strong>Payroll Paid</strong><br>';
                                    echo '<small class="text-muted">₱' . number_format($pp['net_pay'], 2) . ' - ' . date('M d, Y', strtotime($pp['period_end'])) . '</small><br>';
                                    echo '<span class="badge bg-success" style="font-size: 10px;">Paid</span>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</li>';
                                }
                                echo '<li><hr class="dropdown-divider"></li>';
                            }
                        } catch (PDOException $e) {}
                        ?>
                        
                        <!-- No Notifications -->
                        <?php if ($totalNotifications === 0): ?>
                        <li><p class="dropdown-item text-center text-muted small py-3">
                            <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                            No notifications
                        </p></li>
                        <?php else: ?>
                        <li class="text-center py-2">
                            <a href="absence_requests.php" class="small text-primary" style="text-decoration: none;">
                                <i class="fas fa-list me-1"></i>View All Notifications
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="text-white">
                    <small class="d-block">Welcome back,</small>
                    <strong><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></strong>
                </div>
                <a href="../auth/logout.php" class="btn btn-danger btn-sm">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="mb-4">
            <h2><i class="fas fa-user-circle me-2"></i>My Dashboard</h2>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['advance_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                Advance payment request submitted! Admin will review and notify you.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <?php 
        $todayStatus = getTodayAttendanceStatus($pdo, $emp['id']);
        ?>
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card <?= 'bg-' . ($todayStatus['badge_class'] === 'bg-success' ? 'success' : ($todayStatus['badge_class'] === 'bg-warning' ? 'warning' : ($todayStatus['badge_class'] === 'bg-info' ? 'info' : 'danger'))) ?> text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Today's Status</h6>
                                <h2><?= $todayStatus['status'] ?></h2>
                                <small><?= htmlspecialchars($todayStatus['message']) ?></small>
                            </div>
                            <i class="fas <?= $todayStatus['icon'] ?> fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>This Week Attendance</h6>
                                <h2><?= $monthAttendanceCount ?></h2>
                            </div>
                            <i class="fas fa-calendar-alt fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>A Week Earnings</h6>
                                <h2>₱<?= number_format($monthEarnings, 0) ?></h2>
                            </div>
                            <i class="fas fa-money-bill-wave fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Status</h6>
                                <h2><?= $emp['status'] ?></h2>
                            </div>
                            <i class="fas fa-user-check fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Employee Info & QR Code -->
        <div class="row mb-4">
            <div class="col-md-9">
                <div class="card">
                    <div class="card-header"><i class="fas fa-user me-2"></i>My Information</div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <small class="text-muted d-block mb-1">Employee Code</small>
                                <strong><?= htmlspecialchars($emp['employee_code']) ?></strong>
                            </div>
                            <div class="col-md-3 mb-3">
                                <small class="text-muted d-block mb-1">Full Name</small>
                                <strong><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></strong>
                            </div>
                            <div class="col-md-3 mb-3">
                                <small class="text-muted d-block mb-1">Department</small>
                                <span class="badge bg-info"><?= $emp['department'] ?></span>
                            </div>
                            <div class="col-md-3 mb-3">
                                <small class="text-muted d-block mb-1">Position</small>
                                <strong><?= htmlspecialchars($emp['position']) ?></strong>
                            </div>
                            <div class="col-md-3 mb-3">
                                <small class="text-muted d-block mb-1">Age</small>
                                <strong><?= $age ?> years</strong>
                            </div>
                            <div class="col-md-3 mb-3">
                                <small class="text-muted d-block mb-1">Gender</small>
                                <strong><?= $emp['gender'] ?></strong>
                            </div>
                            <div class="col-md-3 mb-3">
                                <small class="text-muted d-block mb-1">Hiring Date</small>
                                <strong><?= date('M d, Y', strtotime($emp['hiring_date'])) ?></strong>
                            </div>
                            <div class="col-md-3 mb-3">
                                <small class="text-muted d-block mb-1">Status</small>
                                <span class="badge bg-<?= $emp['status'] === 'Active' ? 'success' : ($emp['status'] === 'Inactive' ? 'danger' : 'warning') ?>"><?= $emp['status'] ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header"><i class="fas fa-qrcode me-2"></i>QR Code</div>
                    <div class="card-body text-center">
                        <div id="qrcode" style="display:inline-block; padding: 10px; background: white; border-radius: 8px;"></div>
                        <p class="mt-3 text-muted"><small>Scan for attendance</small></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Records -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-clock me-2"></i>Recent Attendance</span>
                        <a href="leave_calendar.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($attendanceRecords)): ?>
                            <p class="text-muted text-center py-3">No attendance records yet</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Time In</th>
                                            <th>Time Out</th>
                                            <th>Method</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($attendanceRecords, 0, 5) as $att): ?>
                                        <tr>
                                            <td><?= date('M d, Y', strtotime($att['date'])) ?></td>
                                            <td><?= $att['time_in'] ? date('h:i A', strtotime($att['time_in'])) : '-' ?></td>
                                            <td><?= $att['time_out'] ? date('h:i A', strtotime($att['time_out'])) : '-' ?></td>
                                            <td><span class="badge bg-primary"><?= htmlspecialchars($att['method'] ?? 'Manual') ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Payroll Records -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-money-bill-wave me-2"></i>Recent Payroll</span>
                        <a href="payslips.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($payrollRecords)): ?>
                            <p class="text-muted text-center py-3">No payroll records yet</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Gross</th>
                                            <th>Deductions</th>
                                            <th>Net Pay</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($payrollRecords, 0, 5) as $pr): ?>
                                        <tr style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#payrollModal<?= $pr['id'] ?>">
                                            <td><?= date('M d, Y', strtotime($pr['period_end'])) ?></td>
                                            <td>₱<?= number_format($pr['gross_pay'], 0) ?></td>
                                            <td>₱<?= number_format($pr['total_deductions'], 0) ?></td>
                                            <td><strong>₱<?= number_format($pr['net_pay'], 0) ?></strong></td>
                                            <td><span class="badge bg-<?= $pr['status'] === 'Paid' ? 'success' : 'warning' ?>"><?= $pr['status'] ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Absence Requests -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-file-alt me-2"></i>Absence Requests</span>
                <div class="gap-2" style="display: flex; gap: 0.5rem;">
                    <a href="absence_requests.php" class="btn btn-sm btn-info">
                        <i class="fas fa-list me-1"></i>View All
                    </a>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#leaveModal">
                        <i class="fas fa-plus me-1"></i>New Request
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($leaveRecords)): ?>
                    <p class="text-muted text-center py-3">No absence requests yet</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Dates</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($leaveRecords, 0, 5) as $leave): ?>
                                <tr>
                                    <td><?= htmlspecialchars($leave['leave_type']) ?></td>
                                    <td><?= date('M d, Y', strtotime($leave['start_date'])) ?> - <?= date('M d, Y', strtotime($leave['end_date'])) ?></td>
                                    <td><span class="badge bg-<?= $leave['status'] === 'Approved' ? 'success' : ($leave['status'] === 'Rejected' ? 'danger' : 'info') ?>"><?= $leave['status'] ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Advance Payment Requests -->
        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-money-bill-wave me-2"></i>Advance Payment Requests</span>
                <div class="gap-2" style="display: flex; gap: 0.5rem;">
                    <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#advanceHistoryModal">
                        <i class="fas fa-history me-1"></i>History
                    </button>
                    <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#advanceRequestModal">
                        <i class="fas fa-plus me-1"></i>New Request
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php 
                try {
                    $advanceStmt = $pdo->prepare("
                        SELECT * FROM advance_payments 
                        WHERE employee_id = ?
                        ORDER BY requested_at DESC
                        LIMIT 5
                    ");
                    $advanceStmt->execute([$emp['id']]);
                    $advanceRecords = $advanceStmt->fetchAll();
                    
                    if (empty($advanceRecords)): ?>
                        <p class="text-muted text-center py-3">No advance payment requests yet</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Amount</th>
                                        <th>Reason</th>
                                        <th>Requested</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($advanceRecords as $adv): ?>
                                    <tr>
                                        <td><strong>₱<?= number_format($adv['amount'], 2) ?></strong></td>
                                        <td><?= htmlspecialchars($adv['reason']) ?></td>
                                        <td><?= date('M d, Y', strtotime($adv['requested_at'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $adv['status'] === 'Approved' ? 'success' : 
                                                ($adv['status'] === 'Rejected' ? 'danger' : 
                                                ($adv['status'] === 'Deducted' ? 'info' : 'warning'))
                                            ?>">
                                                <?= $adv['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif;
                } catch (PDOException $e) {
                    echo '<p class="text-muted">Advance payment system not yet initialized</p>';
                }
                ?>
            </div>
        </div>
    </div>

    <!-- Payroll Details Modal -->
    <?php foreach ($payrollRecords as $pr): ?>
    <div class="modal fade" id="payrollModal<?= $pr['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-<?= $pr['status'] === 'Paid' ? 'success' : 'info' ?> text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-<?= $pr['status'] === 'Paid' ? 'check-circle' : 'clock' ?> me-2"></i>
                        Payroll Details - <?= $pr['status'] ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-<?= $pr['status'] === 'Paid' ? 'success' : 'warning' ?>">
                        <strong>
                            <i class="fas fa-<?= $pr['status'] === 'Paid' ? 'check-circle' : 'hourglass-half' ?> me-2"></i>
                            <?= $pr['status'] === 'Paid' ? 'Payment Confirmed' : 'Pending Payment' ?>
                        </strong>
                    </div>
                    
                    <p><strong>Period:</strong> <?= date('F d, Y', strtotime($pr['period_start'])) ?> - <?= date('F d, Y', strtotime($pr['period_end'])) ?></p>
                    <hr>
                    
                    <h6 class="text-muted">Earnings</h6>
                    <p><strong>Basic Pay:</strong> ₱<?= number_format($pr['basic_pay'], 2) ?></p>
                    <?php if ($pr['allowance'] > 0): ?>
                    <p><strong>Allowance:</strong> ₱<?= number_format($pr['allowance'], 2) ?></p>
                    <?php endif; ?>
                    <?php if ($pr['overtime_pay'] > 0): ?>
                    <p><strong>Overtime Pay:</strong> ₱<?= number_format($pr['overtime_pay'], 2) ?></p>
                    <?php endif; ?>
                    <p class="border-top pt-2"><strong>Gross Pay:</strong> <strong>₱<?= number_format($pr['gross_pay'], 2) ?></strong></p>
                    <hr>
                    
                    <h6 class="text-muted">Deductions</h6>
                    <?php if ($pr['sss_deduction'] > 0): ?>
                    <p><strong>SSS Deduction:</strong> ₱<?= number_format($pr['sss_deduction'], 2) ?></p>
                    <?php endif; ?>
                    <?php if ($pr['pagibig_deduction'] > 0): ?>
                    <p><strong>Pag-IBIG Deduction:</strong> ₱<?= number_format($pr['pagibig_deduction'], 2) ?></p>
                    <?php endif; ?>
                    <?php if ($pr['philhealth_deduction'] > 0): ?>
                    <p><strong>PhilHealth Deduction:</strong> ₱<?= number_format($pr['philhealth_deduction'], 2) ?></p>
                    <?php endif; ?>
                    <?php 
                    $otherDeductions = $pr['total_deductions'] - ($pr['sss_deduction'] + $pr['pagibig_deduction'] + $pr['philhealth_deduction']);
                    if ($otherDeductions > 0.01): 
                    ?>
                    <p class="text-danger"><strong>Cash Advance / Others:</strong> ₱<?= number_format($otherDeductions, 2) ?></p>
                    <?php endif; ?>
                    <p class="border-top pt-2"><strong>Total Deductions:</strong> ₱<?= number_format($pr['total_deductions'], 2) ?></p>
                    <hr>
                    
                    <div class="alert alert-success">
                        <h5 class="mb-2"><i class="fas fa-money-bill-wave me-2"></i>Net Pay</h5>
                        <h3 class="mb-0">₱<?= number_format($pr['net_pay'], 2) ?></h3>
                    </div>
                    
                    <p><strong>Status:</strong> <span class="badge bg-<?= $pr['status'] === 'Paid' ? 'success' : 'warning' ?>"><?= $pr['status'] ?></span></p>
                    <?php if ($pr['paid_at']): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Payment Received:</strong> <?= date('F d, Y h:i A', strtotime($pr['paid_at'])) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Absence Request Modal -->
    <div class="modal fade" id="leaveModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-file-alt me-2"></i>Submit Absence Request (Excuse Letter)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Absence Type</label>
                            <select name="leave_type" class="form-select" required>
                                <option value="">Select the type of absence</option>
                                <option value="Sick Leave (Medical/Health)">Sick Leave (Medical/Health)</option>
                                <option value="Medical Appointment">Medical Appointment</option>
                                <option value="Family Emergency">Family Emergency</option>
                                <option value="Personal Matter">Personal Matter</option>
                                <option value="Bereavement Leave">Bereavement Leave</option>
                                <option value="Scheduled Day Off">Scheduled Day Off</option>
                                <option value="Other">Other (Please specify in reason)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reason/Excuse</label>
                            <textarea name="reason" class="form-control" rows="3" placeholder="Please provide detailed reason for your absence request"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="submit_leave" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>Submit Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Advance Payment Request Modal -->
    <div class="modal fade" id="advanceRequestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-money-bill-wave me-2"></i>Request Advance Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <?php if ($advanceError): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?= htmlspecialchars($advanceError) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Amount (₱)</label>
                            <input type="number" name="advance_amount" class="form-control" step="0.01" min="0" required>
                            <?php if (!empty($payrollRecords)): ?>
                                <small class="text-muted">Maximum: ₱<?= number_format($payrollRecords[0]['net_pay'], 2) ?> (your latest net pay)</small>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Reason</label>
                            <select name="advance_reason" class="form-select" required>
                                <option value="">Select reason...</option>
                                <option value="Emergency">Emergency</option>
                                <option value="Medical">Medical</option>
                                <option value="Family">Family</option>
                                <option value="Education">Education</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Additional Notes (Optional)</label>
                            <textarea name="advance_notes" class="form-control" rows="3" placeholder="Provide any additional details about your request..."></textarea>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Payment Information:</strong><br>
                            • Payment Day: Every Saturday<br>
                            • Rest Day: Every Sunday<br>
                            • Approved advances will be deducted from your next Saturday payment
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="submit_advance" class="btn btn-warning">
                            <i class="fas fa-paper-plane me-2"></i>Submit Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Advance Payment History Modal -->
    <div class="modal fade" id="advanceHistoryModal" tabindex="-1" style="max-width: 900px;">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-history me-2"></i>Advance Payment History</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height: 600px; overflow-y: auto;">
                    <?php 
                    try {
                        $allAdvancesStmt = $pdo->prepare("
                            SELECT * FROM advance_payments 
                            WHERE employee_id = ?
                            ORDER BY requested_at DESC
                        ");
                        $allAdvancesStmt->execute([$emp['id']]);
                        $allAdvances = $allAdvancesStmt->fetchAll();
                        
                        if (empty($allAdvances)): ?>
                            <p class="text-muted text-center py-3">No advance payment requests yet</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Amount</th>
                                            <th>Reason</th>
                                            <th>Requested</th>
                                            <th>Status</th>
                                            <th>Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($allAdvances as $adv): ?>
                                        <tr>
                                            <td><strong>₱<?= number_format($adv['amount'], 2) ?></strong></td>
                                            <td><?= htmlspecialchars($adv['reason']) ?></td>
                                            <td><?= date('M d, Y', strtotime($adv['requested_at'])) ?></td>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $adv['status'] === 'Approved' ? 'success' : 
                                                    ($adv['status'] === 'Rejected' ? 'danger' : 
                                                    ($adv['status'] === 'Deducted' ? 'info' : 'warning'))
                                                ?>">
                                                    <?= $adv['status'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#advanceDetailModal<?= $adv['id'] ?>">
                                                    View
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif;
                    } catch (PDOException $e) {
                        echo '<p class="text-muted">Error loading history</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Advance Payment Detail Modals -->
    <?php 
    try {
        $detailStmt = $pdo->prepare("
            SELECT * FROM advance_payments 
            WHERE employee_id = ?
            ORDER BY requested_at DESC
        ");
        $detailStmt->execute([$emp['id']]);
        $detailAdvances = $detailStmt->fetchAll();
        
        foreach ($detailAdvances as $adv):
    ?>
    <div class="modal fade" id="advanceDetailModal<?= $adv['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-<?= 
                    $adv['status'] === 'Approved' ? 'success' : 
                    ($adv['status'] === 'Rejected' ? 'danger' : 
                    ($adv['status'] === 'Deducted' ? 'info' : 'warning'))
                ?> text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-money-bill-wave me-2"></i>Advance Payment Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><strong>Amount</strong></label>
                        <p class="form-control-plaintext">₱<?= number_format($adv['amount'], 2) ?></p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><strong>Reason</strong></label>
                        <p class="form-control-plaintext"><?= htmlspecialchars($adv['reason']) ?></p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><strong>Status</strong></label>
                        <p class="form-control-plaintext">
                            <span class="badge bg-<?= 
                                $adv['status'] === 'Approved' ? 'success' : 
                                ($adv['status'] === 'Rejected' ? 'danger' : 
                                ($adv['status'] === 'Deducted' ? 'info' : 'warning'))
                            ?>">
                                <?= $adv['status'] ?>
                            </span>
                        </p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><strong>Requested Date</strong></label>
                        <p class="form-control-plaintext"><?= date('F d, Y H:i A', strtotime($adv['requested_at'])) ?></p>
                    </div>
                    
                    <?php if ($adv['approved_at']): ?>
                    <div class="mb-3">
                        <label class="form-label"><strong>Approved Date</strong></label>
                        <p class="form-control-plaintext"><?= date('F d, Y H:i A', strtotime($adv['approved_at'])) ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($adv['deduction_date'])): ?>
                    <div class="mb-3">
                        <label class="form-label"><strong>Deducted Date</strong></label>
                        <p class="form-control-plaintext"><?= date('F d, Y H:i A', strtotime($adv['deduction_date'])) ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($adv['notes'])): ?>
                    <div class="mb-3">
                        <label class="form-label"><strong>Your Notes</strong></label>
                        <p class="form-control-plaintext"><?= htmlspecialchars($adv['notes']) ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($adv['reject_reason']) && $adv['status'] === 'Rejected'): ?>
                    <div class="alert alert-danger">
                        <label class="form-label"><strong>Rejection Reason</strong></label>
                        <p class="mb-0"><?= htmlspecialchars($adv['reject_reason']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <?php 
        endforeach;
    } catch (PDOException $e) {}
    ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/simple-calendar@1.0.0/simple-calendar.css">
    <script src="https://cdn.jsdelivr.net/npm/simple-calendar@1.0.0/simple-calendar.min.js"></script>
    <script>
        // Generate QR code on page load
        window.addEventListener('load', function() {
            const employeeCode = '<?= htmlspecialchars($emp['employee_code']) ?>';
            const qrcodeContainer = document.getElementById('qrcode');
            
            if (qrcodeContainer && employeeCode) {
                new QRCode(qrcodeContainer, {
                    text: employeeCode,
                    width: 150,
                    height: 150,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
            }
        });
    </script>
</body>
</html>
