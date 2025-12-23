<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/payroll_helpers.php';

// Get employee info
$userStmt = $pdo->prepare("SELECT employee_code FROM users WHERE id = ?");
$userStmt->execute([$_SESSION['user_id']]);
$userRecord = $userStmt->fetch();

$employee = $pdo->prepare("SELECT * FROM employees WHERE employee_code = ?");
$employee->execute([$userRecord['employee_code']]);
$emp = $employee->fetch();

// Get current month and year
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

// Get attendance records for the employee
$startDate = "$year-$month-01";
$endDate = date('Y-m-t', strtotime($startDate));

$attendanceStmt = $pdo->prepare("
    SELECT date, time_in, time_out, method
    FROM attendance 
    WHERE employee_id = ? 
    AND date BETWEEN ? AND ?
    ORDER BY date
");
$attendanceStmt->execute([$emp['id'], $startDate, $endDate]);
$attendanceRecords = $attendanceStmt->fetchAll();

// Get holidays for the month
$holidaysStmt = $pdo->prepare("
    SELECT holiday_date, holiday_name
    FROM holidays
    WHERE holiday_date BETWEEN ? AND ? AND is_active = 1
    ORDER BY holiday_date
");
$holidaysStmt->execute([$startDate, $endDate]);
$holidays = $holidaysStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Try to get half_day data if columns exist
$halfDayData = [];
try {
    $halfStmt = $pdo->prepare("
        SELECT date, half_day, hours_worked
        FROM attendance
        WHERE employee_id = ? AND date BETWEEN ? AND ?
    ");
    $halfStmt->execute([$emp['id'], $startDate, $endDate]);
    $halfDayData = $halfStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Columns don't exist yet, that's okay
}

// Calculate attendance statistics
$presentCount = 0;
$lateCount = 0;
$absentCount = 0;
$officeStartTime = '08:00:00';

// Build calendar data
$calendarData = [];
foreach ($attendanceRecords as $record) {
    $date = $record['date'];
    $status = 'absent';
    $details = [];
    
    // Get multiplier for this date
    $multiplierInfo = getDayMultiplier($pdo, $date);
    $multiplier = $multiplierInfo['multiplier'];
    $dayType = $multiplierInfo['day_type'];
    
    if ($record['time_in']) {
        if ($record['time_in'] > $officeStartTime) {
            $status = 'late';
            $lateCount++;
        } else {
            $status = 'present';
            $presentCount++;
        }
        $details['time_in'] = $record['time_in'];
        $details['time_out'] = $record['time_out'];
        $details['method'] = $record['method'] ?? 'Manual';
        $details['multiplier'] = $multiplier;
        $details['day_type'] = $dayType;
    } else {
        $absentCount++;
    }
    
    $calendarData[$date] = [
        'status' => $status,
        'details' => $details,
        'multiplier' => $multiplier,
        'day_type' => $dayType
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Calendar - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; }
        .calendar-container { max-width: 100%; overflow-x: auto; }
        .calendar-day { text-align: center; padding: 12px; position: relative; min-height: 80px; font-size: 12px; word-wrap: break-word; }
        .calendar-day.present { background-color: #d4edda; border: 2px solid #28a745; }
        .calendar-day.late { background-color: #fff3cd; border: 2px solid #ffc107; }
        .calendar-day.absent { background-color: #f8d7da; border: 2px solid #dc3545; }
        .calendar-day.holiday { background-color: #e7d4f5; border: 2px solid #9b59b6; }
        .calendar-day.other { background-color: #f0f0f0; }
        .holiday-badge { font-size: 9px; background: #9b59b6; color: white; padding: 2px 4px; border-radius: 3px; display: inline-block; margin-top: 2px; }
        .calendar-day strong { display: block; margin-bottom: 5px; font-size: 14px; }
        .calendar-day small { display: block; font-size: 10px; }
        .calendar-legend { display: flex; gap: 20px; margin-top: 20px; flex-wrap: wrap; }
        .legend-item { display: flex; align-items: center; gap: 8px; }
        .legend-color { width: 25px; height: 25px; border-radius: 3px; border: 2px solid #333; }
        .nav-month { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .nav-month button { padding: 8px 15px; }
        .table { table-layout: fixed; width: 100%; }
        .table th, .table td { padding: 10px 8px; font-size: 13px; word-wrap: break-word; overflow-wrap: break-word; vertical-align: middle; }
        .table th { background-color: #f8f9fa; font-weight: 600; text-align: center; }
        .table td { text-align: center; }
        .badge { font-size: 11px; padding: 4px 6px; white-space: nowrap; }
        @media (max-width: 768px) {
            .table th, .table td { padding: 8px 4px; font-size: 11px; }
            .badge { font-size: 9px; padding: 3px 5px; }
            .nav-month { flex-direction: column; }
            .nav-month button { width: 100%; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <i class="fas fa-building me-2"></i>LCC APS - Attendance Calendar
            </span>
            <div class="d-flex align-items-center gap-3">
                <div class="text-white">
                    <small class="d-block">Welcome back,</small>
                    <strong><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></strong>
                </div>
                <a href="dashboard.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
                <a href="../auth/logout.php" class="btn btn-danger btn-sm">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="mb-4">
            <h2><i class="fas fa-calendar-alt me-2"></i>My Attendance Calendar</h2>
        </div>

        <!-- Search Bar -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" id="dateSearch" class="form-control" placeholder="Search by date (YYYY-MM-DD) or status (Present, Late, Absent)...">
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Present</h6>
                                <h2><?= $presentCount ?></h2>
                            </div>
                            <i class="fas fa-check-circle fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Late</h6>
                                <h2><?= $lateCount ?></h2>
                            </div>
                            <i class="fas fa-clock fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Absent</h6>
                                <h2><?= $absentCount ?></h2>
                            </div>
                            <i class="fas fa-times-circle fa-3x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Calendar -->
        <div class="card mb-4">
            <div class="card-header">
                <div class="nav-month">
                    <div>
                        <button id="prevBtn" class="btn btn-sm btn-outline-primary" onclick="previousMonth()">
                            <i class="fas fa-chevron-left me-2"></i>Previous
                        </button>
                    </div>
                    <h5 class="mb-0" id="monthYearDisplay"><?= date('F Y', strtotime("$year-$month-01")) ?></h5>
                    <div>
                        <button id="nextBtn" class="btn btn-sm btn-outline-primary" onclick="nextMonth()">
                            Next<i class="fas fa-chevron-right ms-2"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="calendar-container">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th class="text-center">Sunday</th>
                                <th class="text-center">Monday</th>
                                <th class="text-center">Tuesday</th>
                                <th class="text-center">Wednesday</th>
                                <th class="text-center">Thursday</th>
                                <th class="text-center">Friday</th>
                                <th class="text-center">Saturday</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $date = new DateTime("$year-$month-01");
                            $daysInMonth = (int)$date->format('t');
                            $firstDay = (int)$date->format('w');
                            
                            $dayCounter = 0;
                            echo '<tr>';
                            
                            // Empty cells for days before month starts
                            for ($i = 0; $i < $firstDay; $i++) {
                                echo '<td class="calendar-day other"></td>';
                                $dayCounter++;
                            }
                            
                            // Days of the month
                            for ($day = 1; $day <= $daysInMonth; $day++) {
                                $dateStr = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                                
                                $statusClass = 'other';
                                $statusText = '';
                                $statusIcon = '';
                                $timeInfo = '';
                                $isHoliday = false;
                                $holidayName = '';
                                
                                // Check if it's a holiday
                                if (isset($holidays[$dateStr])) {
                                    $isHoliday = true;
                                    $holidayName = $holidays[$dateStr];
                                    $statusClass = 'holiday';
                                    $statusText = 'Holiday';
                                    $statusIcon = 'fa-star';
                                }
                                
                                if (isset($calendarData[$dateStr]) && !$isHoliday) {
                                    $data = $calendarData[$dateStr];
                                    $status = $data['status'];
                                    $details = $data['details'];
                                    
                                    switch ($status) {
                                        case 'present':
                                            $statusClass = 'present';
                                            $statusText = 'Present';
                                            $statusIcon = 'fa-check-circle';
                                            $timeInfo = isset($details['time_in']) ? date('H:i', strtotime($details['time_in'])) : '';
                                            break;
                                        case 'late':
                                            $statusClass = 'late';
                                            $statusText = 'Late';
                                            $statusIcon = 'fa-clock';
                                            $timeInfo = isset($details['time_in']) ? date('H:i', strtotime($details['time_in'])) : '';
                                            break;
                                        case 'absent':
                                            $statusClass = 'absent';
                                            $statusText = 'Absent';
                                            $statusIcon = 'fa-times-circle';
                                            break;
                                    }
                                }
                                
                                echo '<td class="calendar-day ' . $statusClass . '" title="' . htmlspecialchars($statusText . ($isHoliday ? ' - ' . $holidayName : '')) . '">';
                                echo '<strong>' . $day . '</strong>';
                                if ($statusText && $statusClass !== 'other') {
                                    echo '<div style="font-size: 11px; margin-top: 3px;">';
                                    echo '<i class="fas ' . $statusIcon . '" style="margin-right: 2px;"></i>';
                                    echo '<small>' . htmlspecialchars($statusText) . '</small>';
                                    if ($timeInfo) {
                                        echo '<div style="font-size: 9px; margin-top: 2px;">' . htmlspecialchars($timeInfo) . '</div>';
                                    }
                                    if ($isHoliday) {
                                        echo '<div class="holiday-badge">' . htmlspecialchars($holidayName) . '</div>';
                                    }
                                    echo '</div>';
                                }
                                echo '</td>';
                                
                                $dayCounter++;
                                if ($dayCounter % 7 == 0 && $day < $daysInMonth) {
                                    echo '</tr><tr>';
                                }
                            }
                            
                            // Empty cells for days after month ends
                            while ($dayCounter % 7 != 0) {
                                echo '<td class="calendar-day other"></td>';
                                $dayCounter++;
                            }
                            
                            echo '</tr>';
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="calendar-legend">
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #d4edda; border: 2px solid #28a745;"></div>
                        <span>Present</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #fff3cd; border: 2px solid #ffc107;"></div>
                        <span>Late</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #f8d7da; border: 2px solid #dc3545;"></div>
                        <span>Absent</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #e7d4f5; border: 2px solid #9b59b6;"></div>
                        <span>Holiday</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Details -->
        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-list me-2"></i>Attendance Details - <?= date('F Y', strtotime("$year-$month-01")) ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($calendarData)): ?>
                    <p class="text-muted text-center py-4">No attendance records for this month</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th>Status</th>
                                    <th>Time In</th>
                                    <th>Time Out</th>
                                    <th>Method</th>
                                    <th>Day Type</th>
                                    <th>Multiplier</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                ksort($calendarData);
                                foreach ($calendarData as $dateStr => $data):
                                    $dateObj = new DateTime($dateStr);
                                    $status = $data['status'];
                                    $details = $data['details'];
                                    
                                    $statusBadge = '';
                                    $holidayInfo = '';
                                    
                                    // Check if it's a holiday
                                    if (isset($holidays[$dateStr])) {
                                        $holidayInfo = '<br><small class="text-muted">Holiday: ' . htmlspecialchars($holidays[$dateStr]) . '</small>';
                                    }
                                    
                                    switch ($status) {
                                        case 'present':
                                            $statusBadge = '<span class="badge bg-success">Present</span>';
                                            break;
                                        case 'late':
                                            $statusBadge = '<span class="badge bg-warning">Late</span>';
                                            break;
                                        case 'absent':
                                            $statusBadge = '<span class="badge bg-danger">Absent</span>';
                                            break;
                                    }
                                ?>
                                <tr>
                                    <td><?= date('M d, Y', strtotime($dateStr)) ?></td>
                                    <td><?= $dateObj->format('l') ?></td>
                                    <td><?= $statusBadge ?><?= $holidayInfo ?></td>
                                    <td><?= isset($details['time_in']) ? date('H:i', strtotime($details['time_in'])) : '-' ?></td>
                                    <td><?= isset($details['time_out']) ? date('H:i', strtotime($details['time_out'])) : '-' ?></td>
                                    <td><span class="badge bg-primary"><?= htmlspecialchars($data['details']['method'] ?? 'Manual') ?></span></td>
                                    <td>
                                        <?php 
                                        $dayTypeLabel = $data['day_type'] === 'holiday' ? 'Holiday' : 'Regular';
                                        $dayTypeBadgeColor = $data['day_type'] === 'holiday' ? 'bg-warning' : 'bg-secondary';
                                        ?>
                                        <span class="badge <?= $dayTypeBadgeColor ?>"><?= $dayTypeLabel ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?= number_format($data['multiplier'], 1) ?>x</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('dateSearch').addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase().trim();
            const rows = document.querySelectorAll('table tbody tr');
            
            rows.forEach(row => {
                const date = row.cells[0]?.textContent.toLowerCase() || '';
                const status = row.cells[2]?.textContent.toLowerCase() || '';
                
                if (query === '' || date.includes(query) || status.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Global variables for calendar navigation
        let currentMonth = <?= $month ?>;
        let currentYear = <?= $year ?>;
        const hiringDate = new Date('<?= $emp['hiring_date'] ?>');
        const hiringMonth = hiringDate.getMonth() + 1;
        const hiringYear = hiringDate.getFullYear();
        const hiringDay = hiringDate.getDate();

        // Initialize button states on page load
        window.addEventListener('load', function() {
            updateButtonStates();
        });

        function updateButtonStates() {
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            const now = new Date();
            const currentMonthNum = now.getMonth() + 1;
            const currentYearNum = now.getFullYear();
            
            // Disable Previous button if at hiring month/year or before
            const isAtHiringMonth = (currentYear === hiringYear && currentMonth === hiringMonth);
            const isBeforeHiringMonth = (currentYear < hiringYear || (currentYear === hiringYear && currentMonth < hiringMonth));
            
            if (isAtHiringMonth || isBeforeHiringMonth) {
                prevBtn.disabled = true;
                prevBtn.classList.add('disabled');
                prevBtn.style.opacity = '0.5';
                prevBtn.style.cursor = 'not-allowed';
                prevBtn.title = 'Cannot view before hiring date (' + hiringDate.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }) + ')';
            } else {
                prevBtn.disabled = false;
                prevBtn.classList.remove('disabled');
                prevBtn.style.opacity = '1';
                prevBtn.style.cursor = 'pointer';
                prevBtn.title = 'View previous month';
            }
            
            // Disable Next button if at current month/year or after
            const isAtCurrentMonth = (currentYear === currentYearNum && currentMonth === currentMonthNum);
            const isAfterCurrentMonth = (currentYear > currentYearNum || (currentYear === currentYearNum && currentMonth > currentMonthNum));
            
            if (isAtCurrentMonth || isAfterCurrentMonth) {
                nextBtn.disabled = true;
                nextBtn.classList.add('disabled');
                nextBtn.style.opacity = '0.5';
                nextBtn.style.cursor = 'not-allowed';
                nextBtn.title = 'Cannot view future months';
            } else {
                nextBtn.disabled = false;
                nextBtn.classList.remove('disabled');
                nextBtn.style.opacity = '1';
                nextBtn.style.cursor = 'pointer';
                nextBtn.title = 'View next month';
            }
        }

        function previousMonth() {
            const prevBtn = document.getElementById('prevBtn');
            
            // Check if button is disabled
            if (prevBtn.disabled) {
                return;
            }
            
            let newMonth = currentMonth;
            let newYear = currentYear;
            
            if (newMonth === 1) {
                newMonth = 12;
                newYear--;
            } else {
                newMonth--;
            }
            
            // Check if the new date is before hiring date
            if (newYear < hiringYear || (newYear === hiringYear && newMonth < hiringMonth)) {
                return;
            }
            
            currentMonth = newMonth;
            currentYear = newYear;
            navigateToMonth();
        }

        function nextMonth() {
            const nextBtn = document.getElementById('nextBtn');
            const now = new Date();
            const currentMonthNum = now.getMonth() + 1;
            const currentYearNum = now.getFullYear();
            
            // Check if button is disabled
            if (nextBtn.disabled) {
                return;
            }
            
            let newMonth = currentMonth;
            let newYear = currentYear;
            
            if (newMonth === 12) {
                newMonth = 1;
                newYear++;
            } else {
                newMonth++;
            }
            
            // Check if the new date is after current month
            if (newYear > currentYearNum || (newYear === currentYearNum && newMonth > currentMonthNum)) {
                return;
            }
            
            currentMonth = newMonth;
            currentYear = newYear;
            navigateToMonth();
        }

        function navigateToMonth() {
            const month = String(currentMonth).padStart(2, '0');
            const year = currentYear;
            window.location.href = `?month=${month}&year=${year}`;
        }
    </script>
</body>
</html>
