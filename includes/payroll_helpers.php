<?php
/**
 * Payroll Helper Functions
 * Handles half-day deductions and pro-rata rate calculations
 */

/**
 * Calculate if attendance is a half-day based on time_in and time_out
 * Half-day is when employee works less than 4 hours (half of 8-hour day)
 * 
 * @param string $timeIn Time in HH:MM:SS format
 * @param string $timeOut Time in HH:MM:SS format
 * @return array ['is_half_day' => bool, 'hours_worked' => float]
 */
function calculateHalfDay($timeIn, $timeOut) {
    if (!$timeIn || !$timeOut) {
        return ['is_half_day' => false, 'hours_worked' => 0];
    }
    
    $timeInObj = DateTime::createFromFormat('H:i:s', $timeIn);
    $timeOutObj = DateTime::createFromFormat('H:i:s', $timeOut);
    
    if (!$timeInObj || !$timeOutObj) {
        return ['is_half_day' => false, 'hours_worked' => 0];
    }
    
    $interval = $timeInObj->diff($timeOutObj);
    $hoursWorked = $interval->h + ($interval->i / 60) + ($interval->s / 3600);
    
    // Half-day threshold is 4 hours (half of standard 8-hour day)
    $isHalfDay = $hoursWorked < 4 && $hoursWorked > 0;
    
    return [
        'is_half_day' => $isHalfDay,
        'hours_worked' => round($hoursWorked, 2)
    ];
}

/**
 * Calculate pro-rata daily rate based on hours worked (Undertime/Partial Day Deduction)
 * Formula: (Daily Rate / Standard Hours) × Hours Worked
 * Example: ₱510 daily rate ÷ 8 hours = ₱63.75/hour × 6 hours worked = ₱382.50
 * 
 * @param float $dailyRate Full daily rate
 * @param float $hoursWorked Hours actually worked
 * @param float $standardHours Standard work hours per day (default 8)
 * @return float Pro-rata rate for the day (undertime deduction applied)
 */
function calculateProRataRate($dailyRate, $hoursWorked, $standardHours = 8) {
    if ($hoursWorked <= 0 || $standardHours <= 0) {
        return 0;
    }
    
    // Calculate hourly rate
    $hourlyRate = $dailyRate / $standardHours;
    
    // Calculate pro-rata pay based on actual hours worked
    $proRataPay = $hourlyRate * $hoursWorked;
    
    return round($proRataPay, 2);
}

/**
 * Calculate undertime deduction (when employee works less than standard 8 hours)
 * Formula: (Daily Rate / Standard Hours) × Hours Worked
 * This applies pro-rata deduction based on actual hours worked
 * 
 * @param float $dailyRate Full daily rate
 * @param float $hoursWorked Hours actually worked (must be >= 4 and < 8)
 * @param float $standardHours Standard work hours per day (default 8)
 * @return array ['undertime_hours' => float, 'undertime_deduction' => float, 'pay_for_day' => float]
 */
function calculateUndertimeDeduction($dailyRate, $hoursWorked, $standardHours = 8) {
    // Undertime only applies if worked >= 4 hours and < 8 hours
    if ($hoursWorked < 4 || $hoursWorked >= $standardHours) {
        return [
            'undertime_hours' => 0,
            'undertime_deduction' => 0,
            'pay_for_day' => $hoursWorked >= $standardHours ? $dailyRate : calculateProRataRate($dailyRate, $hoursWorked, $standardHours)
        ];
    }
    
    $undertimeHours = $standardHours - $hoursWorked;
    $hourlyRate = $dailyRate / $standardHours;
    $undertimeDeduction = $hourlyRate * $undertimeHours;
    $payForDay = calculateProRataRate($dailyRate, $hoursWorked, $standardHours);
    
    return [
        'undertime_hours' => round($undertimeHours, 2),
        'undertime_deduction' => round($undertimeDeduction, 2),
        'pay_for_day' => round($payForDay, 2)
    ];
}

/**
 * Calculate total days worked including half-days
 * Half-days count as 0.5 days
 * 
 * @param int $fullDays Number of full days worked
 * @param int $halfDays Number of half-days worked
 * @return float Total days worked
 */
function calculateTotalDaysWorked($fullDays, $halfDays) {
    return $fullDays + ($halfDays * 0.5);
}

/**
 * Calculate basic pay with half-day deductions
 * 
 * @param float $dailyRate Daily rate
 * @param int $fullDays Full days worked
 * @param int $halfDays Half-days worked
 * @return float Basic pay
 */
function calculateBasicPayWithHalfDays($dailyRate, $fullDays, $halfDays) {
    $fullDaysPay = $dailyRate * $fullDays;
    $halfDaysPay = calculateHalfDayRate($dailyRate) * $halfDays;
    
    return round($fullDaysPay + $halfDaysPay, 2);
}

/**
 * Calculate overtime rate based on daily rate
 * Overtime is typically 1.5x the hourly rate
 * 
 * @param float $dailyRate Daily rate
 * @param float $overtimeMultiplier Overtime multiplier (default 1.5)
 * @param float $standardHours Standard work hours per day (default 8)
 * @return float Overtime rate per hour
 */
function calculateOvertimeRate($dailyRate, $overtimeMultiplier = 1.5, $standardHours = 8) {
    $hourlyRate = $dailyRate / $standardHours;
    return round($hourlyRate * $overtimeMultiplier, 2);
}

/**
 * Calculate total overtime pay
 * 
 * @param float $overtimeHours Total overtime hours
 * @param float $dailyRate Daily rate
 * @param float $overtimeMultiplier Overtime multiplier (default 1.5)
 * @param float $standardHours Standard work hours per day (default 8)
 * @return float Total overtime pay
 */
function calculateOvertimePay($overtimeHours, $dailyRate, $overtimeMultiplier = 1.5, $standardHours = 8) {
    $overtimeRate = calculateOvertimeRate($dailyRate, $overtimeMultiplier, $standardHours);
    return round($overtimeHours * $overtimeRate, 2);
}

/**
 * Get attendance summary for a period including half-day count
 * 
 * @param PDO $pdo Database connection
 * @param int $employeeId Employee ID
 * @param string $startDate Start date (Y-m-d)
 * @param string $endDate End date (Y-m-d)
 * @return array Summary with full_days, half_days, total_hours
 */
function getAttendanceSummary(PDO $pdo, $employeeId, $startDate, $endDate) {
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN half_day = 0 AND time_in IS NOT NULL THEN 1 ELSE 0 END) as full_days,
            SUM(CASE WHEN half_day = 1 THEN 1 ELSE 0 END) as half_days,
            SUM(CASE WHEN hours_worked IS NOT NULL THEN hours_worked ELSE 0 END) as total_hours,
            SUM(overtime_hours) as total_overtime
        FROM attendance
        WHERE employee_id = ? AND date BETWEEN ? AND ?
    ");
    $stmt->execute([$employeeId, $startDate, $endDate]);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'full_days' => (int)($result['full_days'] ?? 0),
        'half_days' => (int)($result['half_days'] ?? 0),
        'total_hours' => (float)($result['total_hours'] ?? 0),
        'total_overtime' => (float)($result['total_overtime'] ?? 0),
        'total_days_worked' => calculateTotalDaysWorked(
            (int)($result['full_days'] ?? 0),
            (int)($result['half_days'] ?? 0)
        )
    ];
}

/**
 * Detect and update half-day status for an attendance record
 * 
 * @param PDO $pdo Database connection
 * @param int $attendanceId Attendance record ID
 * @param string $timeIn Time in (HH:MM:SS)
 * @param string $timeOut Time out (HH:MM:SS)
 * @return bool Success status
 */
function updateHalfDayStatus(PDO $pdo, $attendanceId, $timeIn, $timeOut) {
    $halfDayData = calculateHalfDay($timeIn, $timeOut);
    
    $stmt = $pdo->prepare("
        UPDATE attendance 
        SET half_day = ?, hours_worked = ?
        WHERE id = ?
    ");
    
    return $stmt->execute([
        $halfDayData['is_half_day'] ? 1 : 0,
        $halfDayData['hours_worked'] > 0 ? $halfDayData['hours_worked'] : null,
        $attendanceId
    ]);
}

/**
 * Check if a date is a Philippine holiday
 * 
 * @param PDO $pdo Database connection
 * @param string $date Date in Y-m-d format
 * @return array ['is_holiday' => bool, 'holiday_name' => string, 'holiday_type' => string]
 */
function isPhilippineHoliday(PDO $pdo, $date) {
    $stmt = $pdo->prepare("
        SELECT holiday_name, holiday_type 
        FROM holidays 
        WHERE holiday_date = ? AND is_active = 1
    ");
    $stmt->execute([$date]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        return [
            'is_holiday' => true,
            'holiday_name' => $result['holiday_name'],
            'holiday_type' => $result['holiday_type']
        ];
    }
    
    return [
        'is_holiday' => false,
        'holiday_name' => null,
        'holiday_type' => null
    ];
}

/**
 * Get day multiplier based on date (weekday vs holiday)
 * Weekday: 1.5x
 * Holiday: 2.0x
 * 
 * @param PDO $pdo Database connection
 * @param string $date Date in Y-m-d format
 * @return array ['multiplier' => float, 'is_holiday' => bool, 'day_type' => string]
 */
function getDayMultiplier(PDO $pdo, $date) {
    $holidayInfo = isPhilippineHoliday($pdo, $date);
    
    if ($holidayInfo['is_holiday']) {
        return [
            'multiplier' => 2.0,
            'is_holiday' => true,
            'day_type' => 'Holiday (' . $holidayInfo['holiday_name'] . ')'
        ];
    }
    
    // Check if it's a weekday (Monday-Friday = 1-5, Saturday-Sunday = 6-7)
    $dayOfWeek = date('N', strtotime($date)); // 1=Monday, 7=Sunday
    
    if ($dayOfWeek >= 1 && $dayOfWeek <= 5) {
        return [
            'multiplier' => 1.5,
            'is_holiday' => false,
            'day_type' => 'Weekday'
        ];
    }
    
    // Weekend (Saturday/Sunday) - no multiplier
    return [
        'multiplier' => 1.0,
        'is_holiday' => false,
        'day_type' => 'Weekend'
    ];
}

/**
 * Calculate pay with day multiplier (weekday/holiday) and undertime deduction
 * Applies pro-rata calculation for undertime (< 8 hours worked)
 * 
 * @param float $baseRate Base daily rate
 * @param float $multiplier Day multiplier (1.0, 1.5, or 2.0)
 * @param bool $isHalfDay Whether it's a half-day (< 4 hours)
 * @param float $hoursWorked Hours actually worked (for undertime calculation)
 * @param float $standardHours Standard work hours per day (default 8)
 * @return array ['pay' => float, 'calculation_type' => string, 'details' => string]
 */
function calculatePayWithMultiplier($baseRate, $multiplier, $isHalfDay = false, $hoursWorked = 0, $standardHours = 8) {
    // If no hours worked provided, use legacy logic
    if ($hoursWorked <= 0) {
        $rate = $baseRate * $multiplier;
        
        if ($isHalfDay) {
            $rate = $rate * 0.5; // Half-day is 50% of the multiplied rate
        }
        
        return [
            'pay' => round($rate, 2),
            'calculation_type' => $isHalfDay ? 'half-day' : 'full-day',
            'details' => ''
        ];
    }
    
    // New logic: Calculate based on actual hours worked
    if ($hoursWorked < 4) {
        // Less than 4 hours = half-day (50% of daily rate)
        $rate = ($baseRate * 0.5) * $multiplier;
        return [
            'pay' => round($rate, 2),
            'calculation_type' => 'half-day',
            'details' => "Half-day ({$hoursWorked}h < 4h) × {$multiplier} multiplier"
        ];
    } elseif ($hoursWorked < $standardHours) {
        // 4-8 hours = undertime (pro-rata deduction)
        $proRataPay = calculateProRataRate($baseRate, $hoursWorked, $standardHours);
        $rate = $proRataPay * $multiplier;
        $undertimeHours = $standardHours - $hoursWorked;
        return [
            'pay' => round($rate, 2),
            'calculation_type' => 'undertime',
            'details' => "Undertime ({$hoursWorked}h worked, {$undertimeHours}h short) × {$multiplier} multiplier"
        ];
    } else {
        // 8+ hours = full day
        $rate = $baseRate * $multiplier;
        return [
            'pay' => round($rate, 2),
            'calculation_type' => 'full-day',
            'details' => "Full-day ({$hoursWorked}h ≥ 8h) × {$multiplier} multiplier"
        ];
    }
}

/**
 * Get attendance summary with day multipliers for a period
 * 
 * @param PDO $pdo Database connection
 * @param int $employeeId Employee ID
 * @param string $startDate Start date (Y-m-d)
 * @param string $endDate End date (Y-m-d)
 * @return array Summary with breakdown by day type
 */
function getAttendanceSummaryWithMultipliers(PDO $pdo, $employeeId, $startDate, $endDate) {
    $stmt = $pdo->prepare("
        SELECT 
            date,
            half_day,
            time_in,
            time_out,
            hours_worked,
            overtime_hours
        FROM attendance
        WHERE employee_id = ? AND date BETWEEN ? AND ?
        ORDER BY date
    ");
    $stmt->execute([$employeeId, $startDate, $endDate]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $summary = [
        'weekday_full_days' => 0,
        'weekday_half_days' => 0,
        'holiday_full_days' => 0,
        'holiday_half_days' => 0,
        'weekend_full_days' => 0,
        'weekend_half_days' => 0,
        'total_hours' => 0,
        'total_overtime' => 0,
        'details' => []
    ];
    
    foreach ($records as $record) {
        $dayInfo = getDayMultiplier($pdo, $record['date']);
        $dayType = $dayInfo['day_type'];
        
        if ($record['half_day']) {
            if ($dayInfo['is_holiday']) {
                $summary['holiday_half_days']++;
            } elseif ($dayType === 'Weekday') {
                $summary['weekday_half_days']++;
            } else {
                $summary['weekend_half_days']++;
            }
        } else if ($record['time_in']) {
            if ($dayInfo['is_holiday']) {
                $summary['holiday_full_days']++;
            } elseif ($dayType === 'Weekday') {
                $summary['weekday_full_days']++;
            } else {
                $summary['weekend_full_days']++;
            }
        }
        
        if ($record['hours_worked']) {
            $summary['total_hours'] += $record['hours_worked'];
        }
        
        if ($record['overtime_hours']) {
            $summary['total_overtime'] += $record['overtime_hours'];
        }
        
        $summary['details'][] = [
            'date' => $record['date'],
            'day_type' => $dayType,
            'is_half_day' => (bool)$record['half_day'],
            'multiplier' => $dayInfo['multiplier']
        ];
    }
    
    return $summary;
}

?>
