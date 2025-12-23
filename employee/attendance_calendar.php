<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    http_response_code(401);
    exit;
}

require_once '../config/database.php';

$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

// Get employee ID from user
$userStmt = $pdo->prepare("SELECT employee_code FROM users WHERE id = ?");
$userStmt->execute([$_SESSION['user_id']]);
$userRecord = $userStmt->fetch();

if (!$userRecord) {
    http_response_code(404);
    exit;
}

$empStmt = $pdo->prepare("SELECT id FROM employees WHERE employee_code = ?");
$empStmt->execute([$userRecord['employee_code']]);
$empId = $empStmt->fetchColumn();

if (!$empId) {
    http_response_code(404);
    exit;
}

// Get attendance records for the month
$startDate = "$year-$month-01";
$endDate = date('Y-m-t', strtotime($startDate));

// Get employee's hiring date
$empStmt = $pdo->prepare("SELECT hiring_date FROM employees WHERE id = ?");
$empStmt->execute([$empId]);
$empData = $empStmt->fetch(PDO::FETCH_ASSOC);
$hiringDate = $empData['hiring_date'] ?? null;

// Get all attendance records (only from hiring date onwards)
$stmt = $pdo->prepare("
    SELECT date, time_in, time_out
    FROM attendance
    WHERE employee_id = ? AND date BETWEEN ? AND ? AND date >= ?
    ORDER BY date
");
$stmt->execute([$empId, $startDate, $endDate, $hiringDate]);
$attendanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all approved leave requests that overlap with this month (only from hiring date onwards)
$leaveStmt = $pdo->prepare("
    SELECT start_date, end_date
    FROM leave_requests
    WHERE employee_id = ? AND status = 'Approved'
    AND start_date >= ?
    AND (
        (start_date BETWEEN ? AND ?) OR 
        (end_date BETWEEN ? AND ?) OR 
        (start_date <= ? AND end_date >= ?)
    )
");
$leaveStmt->execute([$empId, $hiringDate, $startDate, $endDate, $startDate, $endDate, $startDate, $endDate]);
$leaveRecords = $leaveStmt->fetchAll(PDO::FETCH_ASSOC);

$officeStartTime = '08:00:00';
$calendarData = [];

// Build leave dates map
$leaveDates = [];
foreach ($leaveRecords as $leave) {
    $current = new DateTime($leave['start_date']);
    $end = new DateTime($leave['end_date']);
    while ($current <= $end) {
        $leaveDates[$current->format('Y-m-d')] = true;
        $current->modify('+1 day');
    }
}

// Build attendance data
foreach ($attendanceRecords as $record) {
    $date = $record['date'];
    $status = 'absent';
    
    if (isset($leaveDates[$date])) {
        $status = 'leave';
    } elseif ($record['time_in']) {
        $status = ($record['time_in'] > $officeStartTime) ? 'late' : 'present';
    }
    
    $calendarData[$date] = $status;
}

// Add leave dates that don't have attendance records
foreach ($leaveDates as $date => $val) {
    if (!isset($calendarData[$date])) {
        $calendarData[$date] = 'leave';
    }
}

header('Content-Type: application/json');
echo json_encode($calendarData);
?>
