<?php
/**
 * Attendance Calendar API
 * Returns accurate attendance status for each day: present, late, absent, or leave
 */
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

require_once '../config/database.php';

$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');
$employeeId = $_GET['employee_id'] ?? null;

// For admin view - get all employees or specific employee
// For employee view - get only their own data
if ($_SESSION['role'] === 'admin' && $employeeId) {
    $empId = (int)$employeeId;
} elseif ($_SESSION['role'] === 'employee') {
    $userStmt = $pdo->prepare("SELECT employee_code FROM users WHERE id = ?");
    $userStmt->execute([$_SESSION['user_id']]);
    $userRecord = $userStmt->fetch();
    $empStmt = $pdo->prepare("SELECT id FROM employees WHERE employee_code = ?");
    $empStmt->execute([$userRecord['employee_code']]);
    $empId = $empStmt->fetchColumn();
} else {
    http_response_code(403);
    exit;
}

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

// Standard office start time
$officeStartTime = '08:00:00';

// Get all attendance records for the month (only from hiring date onwards)
$stmt = $pdo->prepare("
    SELECT 
        date, 
        time_in, 
        time_out,
        half_day,
        hours_worked
    FROM attendance
    WHERE employee_id = ? AND date BETWEEN ? AND ? AND date >= ?
    ORDER BY date
");
$stmt->execute([$empId, $startDate, $endDate, $hiringDate]);
$attendanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all approved leave requests that overlap with this month (only from hiring date onwards)
$leaveStmt = $pdo->prepare("
    SELECT start_date, end_date, leave_type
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

$calendarData = [];

// Build leave dates map
$leaveDates = [];
foreach ($leaveRecords as $leave) {
    $current = new DateTime($leave['start_date']);
    $end = new DateTime($leave['end_date']);
    while ($current <= $end) {
        $leaveDates[$current->format('Y-m-d')] = $leave['leave_type'];
        $current->modify('+1 day');
    }
}

// Build attendance data with accurate status
foreach ($attendanceRecords as $record) {
    $date = $record['date'];
    $status = 'absent';
    $details = [];
    
    // Check if employee is on approved leave
    if (isset($leaveDates[$date])) {
        $status = 'leave';
        $details['leave_type'] = $leaveDates[$date];
    } 
    // Check if employee has time_in recorded
    elseif ($record['time_in']) {
        // Determine if present or late based on time_in
        if ($record['time_in'] > $officeStartTime) {
            $status = 'late';
            $details['time_in'] = $record['time_in'];
            $details['time_out'] = $record['time_out'];
        } else {
            $status = 'present';
            $details['time_in'] = $record['time_in'];
            $details['time_out'] = $record['time_out'];
        }
        
        // Add half-day information if applicable
        if ($record['half_day']) {
            $details['half_day'] = true;
            $details['hours_worked'] = $record['hours_worked'];
        }
    } 
    // No time_in and not on leave = absent
    else {
        $status = 'absent';
    }
    
    $calendarData[$date] = [
        'status' => $status,
        'details' => $details
    ];
}

// Fill in all dates in the month (from hiring date onwards)
$currentDate = new DateTime(max($startDate, $hiringDate));
$endDateObj = new DateTime($endDate);

while ($currentDate <= $endDateObj) {
    $dateStr = $currentDate->format('Y-m-d');
    
    // Only add if not already in calendar data
    if (!isset($calendarData[$dateStr])) {
        // Check if it's a weekend (Saturday = 6, Sunday = 0)
        $dayOfWeek = $currentDate->format('w');
        
        if ($dayOfWeek == 0 || $dayOfWeek == 6) {
            // Weekend
            $calendarData[$dateStr] = [
                'status' => 'weekend',
                'details' => []
            ];
        } else {
            // Weekday with no attendance record and not on leave = absent
            if (isset($leaveDates[$dateStr])) {
                $calendarData[$dateStr] = [
                    'status' => 'leave',
                    'details' => ['leave_type' => $leaveDates[$dateStr]]
                ];
            } else {
                $calendarData[$dateStr] = [
                    'status' => 'absent',
                    'details' => []
                ];
            }
        }
    }
    
    $currentDate->modify('+1 day');
}

// Sort by date
ksort($calendarData);

header('Content-Type: application/json');
echo json_encode($calendarData);
?>
