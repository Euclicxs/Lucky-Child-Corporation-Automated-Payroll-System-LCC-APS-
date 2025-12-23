<?php
/**
 * Attendance Status Helper
 * Determines if an employee is Present, Late, or Absent
 */

/**
 * Get attendance status for an employee on a specific date
 * 
 * @param PDO $pdo Database connection
 * @param int $employeeId Employee ID
 * @param string $date Date in Y-m-d format (default: today)
 * @return array Status information with keys: status, time_in, time_out, is_late, message
 */
function getAttendanceStatus($pdo, $employeeId, $date = null) {
    if ($date === null) {
        $date = date('Y-m-d');
    }
    
    $result = [
        'status' => 'Absent',
        'time_in' => null,
        'time_out' => null,
        'is_late' => false,
        'message' => 'No attendance record',
        'badge_class' => 'bg-danger',
        'icon' => 'fa-times-circle'
    ];
    
    try {
        // Get attendance record
        $stmt = $pdo->prepare("
            SELECT time_in, time_out FROM attendance 
            WHERE employee_id = ? AND date = ?
        ");
        $stmt->execute([$employeeId, $date]);
        $attendance = $stmt->fetch();
        
        if (!$attendance) {
            // Check if employee has a leave request for this date
            $leaveStmt = $pdo->prepare("
                SELECT status FROM leave_requests 
                WHERE employee_id = ? 
                AND start_date <= ? AND end_date >= ?
                AND status IN ('Approved', 'Pending')
                LIMIT 1
            ");
            $leaveStmt->execute([$employeeId, $date, $date]);
            $leave = $leaveStmt->fetch();
            
            if ($leave) {
                $result['status'] = 'On Leave';
                $result['message'] = 'Employee is on approved leave';
                $result['badge_class'] = 'bg-info';
                $result['icon'] = 'fa-calendar-check';
            }
            return $result;
        }
        
        // Employee has attendance record
        if ($attendance['time_in']) {
            $result['time_in'] = $attendance['time_in'];
            $result['time_out'] = $attendance['time_out'];
            
            // Check attendance status based on time
            $timeInObj = new DateTime($attendance['time_in']);
            $presentStartTime = new DateTime($date . ' 08:00:00');
            $presentEndTime = new DateTime($date . ' 08:30:00');
            $lateEndTime = new DateTime($date . ' 10:00:00');
            
            // If time_in is after 10:00 AM, mark as Absent
            if ($timeInObj > $lateEndTime) {
                $result['status'] = 'Absent';
                $result['message'] = 'Arrived after 10:00 AM - Marked as Absent';
                $result['badge_class'] = 'bg-danger';
                $result['icon'] = 'fa-times-circle';
            }
            // If time_in is between 8:30 AM and 10:00 AM, mark as Late
            elseif ($timeInObj > $presentEndTime) {
                $result['is_late'] = true;
                $result['status'] = 'Late';
                $result['message'] = 'Arrived late at ' . $timeInObj->format('H:i A');
                $result['badge_class'] = 'bg-warning';
                $result['icon'] = 'fa-clock';
            }
            // If time_in is between 8:00 AM and 8:30 AM (inclusive), mark as Present
            elseif ($timeInObj >= $presentStartTime && $timeInObj <= $presentEndTime) {
                $result['status'] = 'Present';
                $result['message'] = 'On time - ' . $timeInObj->format('H:i A');
                $result['badge_class'] = 'bg-success';
                $result['icon'] = 'fa-check-circle';
            }
            // If time_in is before 8:00 AM, mark as Present
            else {
                $result['status'] = 'Present';
                $result['message'] = 'On time - ' . $timeInObj->format('H:i A');
                $result['badge_class'] = 'bg-success';
                $result['icon'] = 'fa-check-circle';
            }
            
            // Add time out info if available
            if ($attendance['time_out']) {
                $timeOutObj = new DateTime($attendance['time_out']);
                $result['message'] .= ' to ' . $timeOutObj->format('H:i A');
            }
        }
        
    } catch (PDOException $e) {
        // Database error
        $result['message'] = 'Error checking attendance';
    }
    
    return $result;
}

/**
 * Get today's attendance status for an employee
 */
function getTodayAttendanceStatus($pdo, $employeeId) {
    return getAttendanceStatus($pdo, $employeeId, date('Y-m-d'));
}

/**
 * Get attendance statistics for today
 */
function getTodayAttendanceStats($pdo, $department = null) {
    $stats = [
        'present' => 0,
        'late' => 0,
        'absent' => 0,
        'on_leave' => 0,
        'total_active' => 0
    ];
    
    try {
        $today = date('Y-m-d');
        if ($department) {
            $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE status = 'Active' AND department = ?");
            $totalStmt->execute([$department]);
            $stats['total_active'] = $totalStmt->fetchColumn();
        } else {
            $totalStmt = $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'Active'");
            $stats['total_active'] = $totalStmt->fetchColumn();
        }
        if ($department) {
            $presentStmt = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) FROM employees e
                JOIN attendance a ON e.id = a.employee_id
                WHERE e.status = 'Active' AND e.department = ? AND a.date = ? AND a.time_in IS NOT NULL
                AND TIME(a.time_in) >= '08:00:00' AND TIME(a.time_in) <= '08:30:00'
            ");
            $presentStmt->execute([$department, $today]);
        } else {
            $presentStmt = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) FROM employees e
                JOIN attendance a ON e.id = a.employee_id
                WHERE e.status = 'Active' AND a.date = ? AND a.time_in IS NOT NULL
                AND TIME(a.time_in) >= '08:00:00' AND TIME(a.time_in) <= '08:30:00'
            ");
            $presentStmt->execute([$today]);
        }
        $stats['present'] = $presentStmt->fetchColumn();
        if ($department) {
            $lateStmt = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) FROM employees e
                JOIN attendance a ON e.id = a.employee_id
                WHERE e.status = 'Active' AND e.department = ? AND a.date = ? AND a.time_in IS NOT NULL
                AND TIME(a.time_in) > '08:30:00' AND TIME(a.time_in) <= '10:00:00'
            ");
            $lateStmt->execute([$department, $today]);
        } else {
            $lateStmt = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) FROM employees e
                JOIN attendance a ON e.id = a.employee_id
                WHERE e.status = 'Active' AND a.date = ? AND a.time_in IS NOT NULL
                AND TIME(a.time_in) > '08:30:00' AND TIME(a.time_in) <= '10:00:00'
            ");
            $lateStmt->execute([$today]);
        }
        $stats['late'] = $lateStmt->fetchColumn();
        if ($department) {
            $leaveStmt = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) FROM employees e
                JOIN leave_requests lr ON e.id = lr.employee_id
                WHERE e.status = 'Active' AND e.department = ? AND lr.start_date <= ? AND lr.end_date >= ?
                AND lr.status = 'Approved'
            ");
            $leaveStmt->execute([$department, $today, $today]);
        } else {
            $leaveStmt = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) FROM employees e
                JOIN leave_requests lr ON e.id = lr.employee_id
                WHERE e.status = 'Active' AND lr.start_date <= ? AND lr.end_date >= ?
                AND lr.status = 'Approved'
            ");
            $leaveStmt->execute([$today, $today]);
        }
        $stats['on_leave'] = $leaveStmt->fetchColumn();
        if ($department) {
            $absentStmt = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) FROM employees e
                LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = ?
                LEFT JOIN leave_requests lr ON e.id = lr.employee_id 
                    AND lr.start_date <= ? AND lr.end_date >= ?
                    AND lr.status = 'Approved'
                WHERE e.status = 'Active' AND e.department = ?
                AND lr.id IS NULL
                AND (a.id IS NULL OR TIME(a.time_in) > '10:00:00')
            ");
            $absentStmt->execute([$today, $today, $today, $department]);
        } else {
            $absentStmt = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) FROM employees e
                LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = ?
                LEFT JOIN leave_requests lr ON e.id = lr.employee_id 
                    AND lr.start_date <= ? AND lr.end_date >= ?
                    AND lr.status = 'Approved'
                WHERE e.status = 'Active' 
                AND lr.id IS NULL
                AND (a.id IS NULL OR TIME(a.time_in) > '10:00:00')
            ");
            $absentStmt->execute([$today, $today, $today]);
        }
        $stats['absent'] = $absentStmt->fetchColumn();
    } catch (PDOException $e) {
    }
    
    return $stats;
}

/**
 * Get attendance status for all employees today
 */
function getAllEmployeesTodayStatus($pdo, $limit = 10, $department = null) {
    $employees = [];
    
    try {
        $today = date('Y-m-d');
        if ($department) {
            $stmt = $pdo->prepare("
                SELECT e.id, e.employee_code, e.first_name, e.last_name, 
                       a.time_in, a.time_out,
                       lr.status as leave_status
                FROM employees e
                LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = ?
                LEFT JOIN leave_requests lr ON e.id = lr.employee_id 
                    AND lr.start_date <= ? AND lr.end_date >= ?
                    AND lr.status = 'Approved'
                WHERE e.status = 'Active' AND e.department = ?
                ORDER BY CASE 
                    WHEN a.time_in IS NULL AND lr.status IS NULL THEN 0
                    WHEN a.time_in IS NOT NULL AND TIME(a.time_in) > '10:00:00' THEN 0
                    WHEN a.time_in IS NOT NULL AND TIME(a.time_in) > '08:30:00' THEN 1
                    WHEN a.time_in IS NOT NULL THEN 2
                    ELSE 3
                END,
                e.first_name, e.last_name
                LIMIT ?
            ");
            $stmt->execute([$today, $today, $today, $department, $limit]);
        } else {
            $stmt = $pdo->prepare("
                SELECT e.id, e.employee_code, e.first_name, e.last_name, 
                       a.time_in, a.time_out,
                       lr.status as leave_status
                FROM employees e
                LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = ?
                LEFT JOIN leave_requests lr ON e.id = lr.employee_id 
                    AND lr.start_date <= ? AND lr.end_date >= ?
                    AND lr.status = 'Approved'
                WHERE e.status = 'Active'
                ORDER BY CASE 
                    WHEN a.time_in IS NULL AND lr.status IS NULL THEN 0
                    WHEN a.time_in IS NOT NULL AND TIME(a.time_in) > '10:00:00' THEN 0
                    WHEN a.time_in IS NOT NULL AND TIME(a.time_in) > '08:30:00' THEN 1
                    WHEN a.time_in IS NOT NULL THEN 2
                    ELSE 3
                END,
                e.first_name, e.last_name
                LIMIT ?
            ");
            $stmt->execute([$today, $today, $today, $limit]);
        }
        $results = $stmt->fetchAll();
        
        foreach ($results as $emp) {
            $status = getAttendanceStatus($pdo, $emp['id'], $today);
            $employees[] = array_merge($emp, $status);
        }
        
    } catch (PDOException $e) {
        // Return empty array on error
    }
    
    return $employees;
}
?>
