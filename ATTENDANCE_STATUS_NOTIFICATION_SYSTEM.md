# Attendance Status Notification System

## Overview
A comprehensive real-time attendance status notification system that accurately tracks and displays whether employees are **Present (On Time)**, **Late**, or **Absent** on both admin and employee dashboards.

## Features Implemented

### 1. Attendance Status Helper (`includes/attendance_status_helper.php`)
Core utility functions for determining attendance status:

#### `getAttendanceStatus($pdo, $employeeId, $date)`
- Determines if an employee is Present, Late, Absent, or On Leave
- Checks time-in records against 8:00 AM work start time
- Returns detailed status information including:
  - `status`: Present, Late, Absent, or On Leave
  - `time_in`: Time employee clocked in
  - `time_out`: Time employee clocked out
  - `is_late`: Boolean flag for late arrivals
  - `message`: Human-readable status message
  - `badge_class`: Bootstrap badge color class
  - `icon`: Font Awesome icon class

#### `getTodayAttendanceStats($pdo)`
- Provides summary statistics for the current day:
  - Total present (on time)
  - Total late
  - Total absent
  - Total on leave
  - Total active employees

#### `getAllEmployeesTodayStatus($pdo, $limit)`
- Returns list of all employees with their attendance status
- Sorted by status priority (absent, late, present, on leave)
- Useful for dashboard displays

### 2. Admin Dashboard Enhancements

**New Section: "Today's Attendance Status"**

Located on the main admin dashboard, displays:

#### Summary Cards (5 columns)
- **Present**: Employees who clocked in on time (before 8:00 AM)
- **Late**: Employees who clocked in after 8:00 AM
- **Absent**: Employees with no attendance record and no approved leave
- **On Leave**: Employees with approved leave requests
- **Total Active**: Total active employees in the system

#### Employee Attendance Table
Shows up to 8 employees with:
- Employee code and name
- Current status badge (color-coded)
- Time in (with late indicator if applicable)
- Time out (if available)
- Detailed message (e.g., "On time - 07:45 AM" or "Arrived late at 08:30 AM")

**Color Coding:**
- 🟢 Green: Present (on time)
- 🟡 Yellow: Late
- 🔴 Red: Absent
- 🔵 Blue: On Leave

### 3. Employee Dashboard Enhancements

**Updated "Today's Status" Card**

Replaces the simple checkmark with detailed status information:

- **Dynamic Color**: Card color changes based on status
  - Green for Present
  - Yellow for Late
  - Red for Absent
  - Blue for On Leave
- **Status Label**: Clear text showing current status
- **Time Information**: Displays exact time in/out
- **Status Message**: Contextual message explaining the status

Examples:
- ✓ Present - "On time - 07:45 AM"
- ⏰ Late - "Arrived late at 08:30 AM"
- ✗ Absent - "No attendance record"
- 📅 On Leave - "Employee is on approved leave"

### 4. Attendance Status Logic

**Status Determination:**

1. **Check for Attendance Record**
   - If no record exists, check for approved leave
   - If on approved leave → Status: "On Leave"
   - If no record and no leave → Status: "Absent"

2. **If Attendance Record Exists**
   - Compare time_in with 8:00 AM work start time
   - If time_in ≤ 8:00 AM → Status: "Present"
   - If time_in > 8:00 AM → Status: "Late"

3. **Additional Information**
   - Calculate minutes late (if applicable)
   - Include time_out if available
   - Generate contextual message

## Database Queries Used

### Present Employees (On Time)
```sql
SELECT COUNT(DISTINCT e.id) FROM employees e
JOIN attendance a ON e.id = a.employee_id
WHERE e.status = 'Active' AND a.date = ? AND a.time_in IS NOT NULL
AND TIME(a.time_in) <= '08:00:00'
```

### Late Employees
```sql
SELECT COUNT(DISTINCT e.id) FROM employees e
JOIN attendance a ON e.id = a.employee_id
WHERE e.status = 'Active' AND a.date = ? AND a.time_in IS NOT NULL
AND TIME(a.time_in) > '08:00:00'
```

### On Leave Employees
```sql
SELECT COUNT(DISTINCT e.id) FROM employees e
JOIN leave_requests lr ON e.id = lr.employee_id
WHERE e.status = 'Active' AND lr.start_date <= ? AND lr.end_date >= ?
AND lr.status = 'Approved'
```

## Files Modified

1. **admin/dashboard.php**
   - Added `require_once '../includes/attendance_status_helper.php'`
   - Added "Today's Attendance Status" section with summary cards and employee table
   - Displays real-time attendance data

2. **employee/dashboard.php**
   - Added `require_once '../includes/attendance_status_helper.php'`
   - Updated "Today's Status" card with dynamic status information
   - Shows accurate attendance status with time details

## Files Created

1. **includes/attendance_status_helper.php**
   - Core helper functions for attendance status determination
   - Reusable across the application

## Usage Examples

### Get Today's Status for an Employee
```php
$status = getTodayAttendanceStatus($pdo, $employeeId);
echo $status['status']; // "Present", "Late", "Absent", or "On Leave"
echo $status['message']; // "On time - 07:45 AM"
echo $status['badge_class']; // "bg-success", "bg-warning", etc.
```

### Get Today's Statistics
```php
$stats = getTodayAttendanceStats($pdo);
echo $stats['present']; // Number of present employees
echo $stats['late']; // Number of late employees
echo $stats['absent']; // Number of absent employees
```

### Get All Employees' Status
```php
$employees = getAllEmployeesTodayStatus($pdo, 10);
foreach ($employees as $emp) {
    echo $emp['first_name'] . ': ' . $emp['status'];
}
```

## Accuracy Features

✓ **Time-Based Logic**: Uses actual time_in records, not just presence/absence
✓ **Leave Integration**: Considers approved leave requests
✓ **Real-Time Updates**: Queries database each page load for current data
✓ **Timezone Aware**: Uses configured timezone (Asia/Manila)
✓ **Flexible Work Hours**: Easily adjustable work start time (currently 8:00 AM)
✓ **Detailed Tracking**: Captures both time_in and time_out

## Future Enhancements

- Add configurable work start time per department
- Implement grace period for late arrivals (e.g., 5-minute buffer)
- Add historical attendance trends
- Implement automated notifications for late arrivals
- Add attendance reports and analytics
- Support for shift-based work hours
- Integration with payroll for late deductions

## Testing Checklist

- [ ] Admin dashboard shows correct attendance counts
- [ ] Employee dashboard shows accurate personal status
- [ ] Late employees are correctly identified
- [ ] On-leave employees are properly categorized
- [ ] Absent employees are correctly flagged
- [ ] Time displays are accurate
- [ ] Color coding matches status
- [ ] Messages are contextually appropriate
- [ ] Works across different dates
- [ ] Handles edge cases (no records, multiple leaves, etc.)
