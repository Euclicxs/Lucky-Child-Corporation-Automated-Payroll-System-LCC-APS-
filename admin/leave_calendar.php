<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/payroll_helpers.php';

// Get current month and year
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');
$employeeId = $_GET['employee_id'] ?? null;

// Get all employees (remove duplicates by employee_code)
$employees = $pdo->query("SELECT DISTINCT id, employee_code, first_name, last_name, department FROM employees ORDER BY first_name")->fetchAll();

// Get selected employee
$selectedEmployee = null;
if ($employeeId) {
    $empStmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $empStmt->execute([$employeeId]);
    $selectedEmployee = $empStmt->fetch();
}

// Get attendance data
$startDate = "$year-$month-01";
$endDate = date('Y-m-t', strtotime($startDate));

$calendarData = [];
$presentCount = 0;
$lateCount = 0;
$absentCount = 0;
$halfDayCount = 0;

if ($selectedEmployee) {
    // Get attendance records for the month
    $stmt = $pdo->prepare("
        SELECT 
            date, 
            time_in, 
            time_out,
            method
        FROM attendance
        WHERE employee_id = ? AND date BETWEEN ? AND ?
        ORDER BY date
    ");
    $stmt->execute([$selectedEmployee['id'], $startDate, $endDate]);
    $attendanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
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
            SELECT 
                date,
                half_day,
                hours_worked
            FROM attendance
            WHERE employee_id = ? AND date BETWEEN ? AND ?
        ");
        $halfStmt->execute([$selectedEmployee['id'], $startDate, $endDate]);
        $halfDayData = $halfStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (Exception $e) {
        // Columns don't exist yet, that's okay
    }
    
    // Build calendar data
    $officeStartTime = '08:00:00';
    foreach ($attendanceRecords as $record) {
        $date = $record['date'];
        $status = 'absent';
        $details = [];
        
        // Get multiplier for this date
        $multiplierInfo = getDayMultiplier($pdo, $date);
        $multiplier = $multiplierInfo['multiplier'];
        $dayType = $multiplierInfo['day_type'];
        
        // Check if half_day data exists for this date
        $isHalfDay = false;
        $hoursWorked = 0;
        if (isset($halfDayData[$date])) {
            $halfInfo = $halfDayData[$date];
            if (is_array($halfInfo)) {
                $isHalfDay = $halfInfo['half_day'] ?? 0;
                $hoursWorked = $halfInfo['hours_worked'] ?? 0;
            }
        }
        
        if ($record['time_in']) {
            if ($isHalfDay) {
                $status = 'half-day';
                $details['hours_worked'] = $hoursWorked;
                $halfDayCount++;
            } elseif ($record['time_in'] > $officeStartTime) {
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
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendace Calendar - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8fafc; }
        .calendar-container { max-width: 100%; overflow-x: auto; }
        .calendar-day { text-align: center; padding: 12px; position: relative; min-height: 80px; font-size: 12px; word-wrap: break-word; }
        .calendar-day.present { background-color: #d4edda; border: 2px solid #28a745; }
        .calendar-day.late { background-color: #fff3cd; border: 2px solid #ffc107; }
        .calendar-day.absent { background-color: #f8d7da; border: 2px solid #dc3545; }
        .calendar-day.half-day { background-color: #e2e3e5; border: 2px solid #6c757d; }
        .calendar-day.holiday { background-color: #e7d4f5; border: 2px solid #9b59b6; }
        .calendar-day.other { background-color: #f0f0f0; }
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
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-calendar-alt me-2"></i>Attendance Calendar</h2>
        </div>

        <!-- Employee Selector -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-user me-2"></i>Search Employee
            </div>
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label"><i class="fas fa-filter me-2"></i>Department</label>
                        <select id="departmentFilter" class="form-select form-select-sm" onchange="filterEmployeesByDept()">
                            <option value="">All Departments</option>
                            <option value="Operations">Operations</option>
                            <option value="Planters">Planters</option>
                            <option value="Office">Office</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label"><i class="fas fa-search me-2"></i>Search Employee</label>
                        <input type="text" id="employeeSearch" class="form-control form-control-sm" placeholder="Search by code or name...">
                        <div id="searchResults" class="list-group mt-2" style="display: none; max-height: 250px; overflow-y: auto; position: absolute; width: 300px; z-index: 1000;"></div>
                    </div>
                    <div class="col-md-4">
                        <button type="button" class="btn btn-secondary btn-sm w-100" onclick="clearEmployeeSelection()">
                            <i class="fas fa-times me-2"></i>Clear Selection
                        </button>
                    </div>
                </div>
                <input type="hidden" id="selectedEmployeeId" value="<?= $employeeId ?>">
                <input type="hidden" name="month" value="<?= $month ?>">
                <input type="hidden" name="year" value="<?= $year ?>">
            </div>
        </div>

        <?php if ($selectedEmployee): ?>
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-2">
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
                <div class="col-md-2">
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
                <div class="col-md-2">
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

                <div class="col-md-2">
                    <div class="card bg-secondary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6>Half-Day</h6>
                                    <h2><?= $halfDayCount ?></h2>
                                </div>
                                <i class="fas fa-hourglass-half fa-3x opacity-50"></i>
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
                            <a href="?employee_id=<?= $employeeId ?>&month=<?= $month == 1 ? 12 : $month - 1 ?>&year=<?= $month == 1 ? $year - 1 : $year ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-chevron-left me-2"></i>Previous
                            </a>
                        </div>
                        <h5 class="mb-0"><?= date('F Y', strtotime("$year-$month-01")) ?></h5>
                        <div>
                            <a href="?employee_id=<?= $employeeId ?>&month=<?= $month == 12 ? 1 : $month + 1 ?>&year=<?= $month == 12 ? $year + 1 : $year ?>" class="btn btn-sm btn-outline-primary">
                                Next<i class="fas fa-chevron-right ms-2"></i>
                            </a>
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
                                            case 'half-day':
                                                $statusClass = 'half-day';
                                                $statusText = 'Half-Day';
                                                $statusIcon = 'fa-hourglass-half';
                                                $timeInfo = isset($details['hours_worked']) ? $details['hours_worked'] . ' hrs' : '';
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
                                            echo '<div style="font-size: 9px; margin-top: 2px; color: #9b59b6;">' . htmlspecialchars($holidayName) . '</div>';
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
                            <div class="legend-color" style="background-color: #e2e3e5; border: 2px solid #6c757d;"></div>
                            <span>Half-Day</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance Details for Month -->
            <div class="card">
                <div class="card-header">
                    <span><i class="fas fa-list me-2"></i>Attendance Details for <?= htmlspecialchars($selectedEmployee['first_name'] . ' ' . $selectedEmployee['last_name']) ?> - <?= date('F Y', strtotime("$year-$month-01")) ?></span>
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
                                        <th>Details</th>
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
                                        $statusIcon = '';
                                        $holidayInfo = '';
                                        
                                        // Check if it's a holiday
                                        if (isset($holidays[$dateStr])) {
                                            $holidayInfo = '<br><small class="text-muted">Holiday: ' . htmlspecialchars($holidays[$dateStr]) . '</small>';
                                        }
                                        
                                        switch ($status) {
                                            case 'present':
                                                $statusBadge = '<span class="badge bg-success">Present</span>';
                                                $statusIcon = 'fa-check-circle';
                                                break;
                                            case 'late':
                                                $statusBadge = '<span class="badge bg-warning">Late</span>';
                                                $statusIcon = 'fa-clock';
                                                break;
                                            case 'absent':
                                                $statusBadge = '<span class="badge bg-danger">Absent</span>';
                                                $statusIcon = 'fa-times-circle';
                                                break;
                                            case 'half-day':
                                                $statusBadge = '<span class="badge bg-secondary">Half-Day</span>';
                                                $statusIcon = 'fa-hourglass-half';
                                                break;
                                        }
                                    ?>
                                    <tr>
                                        <td><?= date('M d, Y', strtotime($dateStr)) ?></td>
                                        <td><?= $dateObj->format('l') ?></td>
                                        <td><?= $statusBadge ?><?= $holidayInfo ?></td>
                                        <td><?= isset($details['time_in']) ? date('H:i', strtotime($details['time_in'])) : '-' ?></td>
                                        <td><?= isset($details['time_out']) ? date('H:i', strtotime($details['time_out'])) : '-' ?></td>
                                        <td><span class="badge bg-primary"><?= htmlspecialchars($details['method'] ?? 'Manual') ?></span></td>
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
                                        <td>
                                            <?php 
                                            if ($status === 'half-day' && isset($details['hours_worked'])) {
                                                echo $details['hours_worked'] . ' hours';
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                Please select an employee to view their attendance calendar.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let allEmployees = <?= json_encode($employees) ?>;
        let filteredEmployees = allEmployees;

        function filterEmployeesByDept() {
            const selectedDept = document.getElementById('departmentFilter').value;
            
            if (selectedDept === '') {
                filteredEmployees = allEmployees;
            } else {
                filteredEmployees = allEmployees.filter(emp => emp.department === selectedDept);
            }
            
            // Clear search when department changes
            document.getElementById('employeeSearch').value = '';
            document.getElementById('searchResults').style.display = 'none';
        }

        document.getElementById('employeeSearch').addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase().trim();
            const resultsList = document.getElementById('searchResults');
            
            if (query.length < 1) {
                resultsList.style.display = 'none';
                return;
            }
            
            const filtered = filteredEmployees.filter(emp => 
                emp.employee_code.toLowerCase().includes(query) ||
                (emp.first_name + ' ' + emp.last_name).toLowerCase().includes(query)
            );
            
            if (filtered.length === 0) {
                resultsList.innerHTML = '<div class="list-group-item text-muted">No employees found</div>';
                resultsList.style.display = 'block';
                return;
            }
            
            resultsList.innerHTML = filtered.map(emp => `
                <a href="?employee_id=${emp.id}&month=<?= $month ?>&year=<?= $year ?>" class="list-group-item list-group-item-action">
                    <strong>${emp.employee_code}</strong> - ${emp.first_name} ${emp.last_name}
                    <br><small class="text-muted">${emp.department}</small>
                </a>
            `).join('');
            resultsList.style.display = 'block';
        });

        function clearEmployeeSelection() {
            document.getElementById('employeeSearch').value = '';
            document.getElementById('departmentFilter').value = '';
            document.getElementById('searchResults').style.display = 'none';
            filteredEmployees = allEmployees;
            window.location.href = `?month=<?= $month ?>&year=<?= $year ?>`;
        }
    </script>
</body>
</html>
