<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','office_admin'])) {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
$officeStartTime = '08:00:00';

function updateEmployeeStatus(PDO $pdo, int $employeeId, ?string $timeIn, string $officeStartTime): void {
    if (!$timeIn) {
        return;
    }
    $status = ($timeIn > $officeStartTime) ? 'Late' : 'Active';
    $stmt = $pdo->prepare("UPDATE employees SET status = ? WHERE id = ?");
    $stmt->execute([$status, $employeeId]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_attendance'])) {
    $employeeStmt = $pdo->prepare("SELECT id FROM employees WHERE employee_code = ?");
    $employeeStmt->execute([$_POST['employee_code']]);
    $employee = $employeeStmt->fetch(PDO::FETCH_ASSOC);

    if ($employee) {
        $employeeId = (int)$employee['id'];
        $autoScan = isset($_POST['auto_scan']) && $_POST['auto_scan'] === '1';
        $method = $_POST['method'] ?? 'Manual Entry';
        $date = $_POST['date'];
        $timeIn = $_POST['time_in'] ?? null;
        $timeOut = $_POST['time_out'] ?? null;
        $overtimeHours = $_POST['overtime_hours'] ?? 0;

        $existingStmt = $pdo->prepare("SELECT id, time_in, time_out FROM attendance WHERE employee_id = ? AND date = ? LIMIT 1");
        $existingStmt->execute([$employeeId, $date]);
        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

        $statusTime = null;
        $blocked = false;

        if ($autoScan) {
            $scanTime = $timeIn;

            if (!$existing) {
                $insert = $pdo->prepare("INSERT INTO attendance (employee_id, date, time_in, time_out, method, overtime_hours) VALUES (?, ?, ?, NULL, ?, ?)");
                $insert->execute([$employeeId, $date, $scanTime, $method, $overtimeHours]);
                $statusTime = $scanTime;
            } elseif ($existing['time_in'] && !$existing['time_out']) {
                $updateOut = $pdo->prepare("UPDATE attendance SET time_out = ?, method = ?, overtime_hours = ? WHERE id = ?");
                $updateOut->execute([$scanTime, $method, $overtimeHours, $existing['id']]);
                $statusTime = $existing['time_in'];
            } elseif (!$existing['time_in']) {
                $updateIn = $pdo->prepare("UPDATE attendance SET time_in = ?, method = ?, overtime_hours = ? WHERE id = ?");
                $updateIn->execute([$scanTime, $method, $overtimeHours, $existing['id']]);
                $statusTime = $scanTime;
            } else {
                $blocked = true;
                $statusTime = $existing['time_in'];
            }
        } else {
            if ($existing) {
                $newTimeIn = $timeIn ?: $existing['time_in'];
                $newTimeOut = $timeOut ?: $existing['time_out'];
                $update = $pdo->prepare("UPDATE attendance SET time_in = ?, time_out = ?, method = ?, overtime_hours = ? WHERE id = ?");
                $update->execute([$newTimeIn, $newTimeOut, $method, $overtimeHours, $existing['id']]);
                $statusTime = $newTimeIn;
            } else {
                $insert = $pdo->prepare("INSERT INTO attendance (employee_id, date, time_in, time_out, method, overtime_hours) VALUES (?, ?, ?, ?, ?, ?)");
                $insert->execute([$employeeId, $date, $timeIn, $timeOut, $method, $overtimeHours]);
                $statusTime = $timeIn;
            }
        }

        if ($blocked) {
            header('Location: attendance_management.php?error=Attendance already completed for this date');
            exit;
        }

        updateEmployeeStatus($pdo, $employeeId, $statusTime, $officeStartTime);
        header('Location: attendance_management.php?success=Attendance recorded');
        exit;
    }

    header('Location: attendance_management.php?error=Employee not found');
    exit;
}

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$isOfficeAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'office_admin';
if ($isOfficeAdmin) {
    $attendance = $pdo->prepare("SELECT a.*, e.employee_code, e.first_name, e.last_name, e.department, e.position, e.id as employee_id FROM attendance a JOIN employees e ON a.employee_id = e.id WHERE a.date = ? AND e.department = ? ORDER BY a.time_in DESC");
    $attendance->execute([$selectedDate, 'Office']);
} else {
    $attendance = $pdo->prepare("SELECT a.*, e.employee_code, e.first_name, e.last_name, e.department, e.position, e.id as employee_id FROM attendance a JOIN employees e ON a.employee_id = e.id WHERE a.date = ? ORDER BY a.time_in DESC");
    $attendance->execute([$selectedDate]);
}
$attendance = $attendance->fetchAll();

$leaveStmt = $pdo->prepare("SELECT employee_id FROM leave_requests WHERE status = 'Approved' AND ? BETWEEN start_date AND end_date");
$leaveStmt->execute([$selectedDate]);
$approvedLeaves = $leaveStmt->fetchAll(PDO::FETCH_COLUMN);
$approvedLeavesMap = array_flip($approvedLeaves);

$standardWorkHours = 8;
foreach ($attendance as &$record) {
    if ($record['time_in'] && $record['time_out']) {
        $timeIn = strtotime($record['time_in']);
        $timeOut = strtotime($record['time_out']);
        $hoursWorked = ($timeOut - $timeIn) / 3600;
        $record['calculated_overtime'] = max(0, $hoursWorked - $standardWorkHours);
    } else {
        $record['calculated_overtime'] = 0;
    }
    $record['has_approved_leave'] = isset($approvedLeavesMap[$record['employee_id']]);
}
unset($record);

$employees = $pdo->query("SELECT id, employee_code, first_name, last_name, department, position FROM employees ORDER BY first_name")->fetchAll();

$totalEmployees = count($employees);
$leaveCount = count($approvedLeaves);
$presentCount = 0;
$lateCount = 0;
$absentCount = 0;

foreach ($attendance as $record) {
    if ($record['time_in']) {
        if ($record['time_in'] > $officeStartTime) {
            $lateCount++;
        } else {
            $presentCount++;
        }
    }
}

$activeEmployeeCount = max(0, $totalEmployees - $leaveCount);
$absentCount = max(0, $activeEmployeeCount - $presentCount - $lateCount);
?>
