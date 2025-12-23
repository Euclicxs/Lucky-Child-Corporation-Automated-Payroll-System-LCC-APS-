# On Leave Status Removal - Complete

## Changes Made

### 1. Admin Dashboard (`admin/dashboard.php`)
- **Removed:** "On Leave" statistics card from the attendance status section
- **Location:** Line 791-797 (previously)
- **Impact:** Dashboard now displays only: Present, Late, Absent, and Total Active employees

### 2. Attendance Status Helper (`includes/attendance_status_helper.php`)
- **Updated:** Comment in `getTodayAttendanceStats()` function
- **Changed:** Calculation comment from "total - present - late - on_leave" to "total - present - late"
- **Note:** The `on_leave` statistic is still calculated but no longer displayed on the dashboard

## Dashboard Display Before
```
Present | Late | Absent | On Leave | Total Active
```

## Dashboard Display After
```
Present | Late | Absent | Total Active
```

## Why This Change?
- No employees are currently on leave status
- The "On Leave" status is redundant since leave requests are managed separately
- Simplifies the dashboard by removing unused metrics
- Employees on approved leave are still tracked in the leave_requests system

## Notes
- The `on_leave` calculation remains in the helper function for potential future use
- Leave requests are still fully functional and tracked
- Employees can still request and be approved for leave
- The system still recognizes when employees are on approved leave for attendance purposes
