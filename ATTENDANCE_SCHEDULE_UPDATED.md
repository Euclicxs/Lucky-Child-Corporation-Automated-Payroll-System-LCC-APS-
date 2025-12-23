# Attendance Schedule - Updated Configuration

## New Attendance Schedule

The attendance system has been updated with the following time-based rules:

### Status Definitions

| Status | Time In | Condition |
|--------|---------|-----------|
| **Present** | On or before 8:00 AM | Employee arrives at or before 8:00 AM |
| **Late** | 8:00 AM - 10:00 AM | Employee arrives between 8:00 AM and 10:00 AM |
| **Absent** | After 10:00 AM or No Record | Employee arrives after 10:00 AM or has no attendance record |

## Implementation Details

### Time Thresholds
- **Work Start Time**: 8:00 AM
- **Late Cutoff**: 8:00 AM (anything after this is late)
- **Absent Cutoff**: 10:00 AM (anything after this is absent)

### Logic Flow

1. **Check for Attendance Record**
   - If no record exists → Absent
   - If record exists → Check time_in

2. **Evaluate Time In**
   - `time_in <= 08:00:00` → Present ✓
   - `08:00:00 < time_in <= 10:00:00` → Late ⏰
   - `time_in > 10:00:00` → Absent ✗

3. **Check for Leave**
   - If employee has approved leave → On Leave (overrides attendance status)

## Dashboard Display

The admin dashboard now shows:
- **Present**: Employees who scanned in at or before 8:00 AM
- **Late**: Employees who scanned in between 8:00 AM and 10:00 AM
- **Absent**: Employees who scanned in after 10:00 AM or have no attendance record
- **Total Active**: All active employees

## Statistics Calculation

```
Present = COUNT(employees with time_in <= 08:00:00)
Late = COUNT(employees with 08:00:00 < time_in <= 10:00:00)
Absent = COUNT(employees with time_in > 10:00:00 OR no attendance record)
On Leave = COUNT(employees with approved leave)
Total = Present + Late + Absent + On Leave
```

## Files Updated

- `includes/attendance_status_helper.php` - Core attendance logic
  - `getAttendanceStatus()` - Determines individual employee status
  - `getTodayAttendanceStats()` - Calculates daily statistics
  - `getAllEmployeesTodayStatus()` - Gets status for all employees

## Testing the New Schedule

### Test Case 1: Present
- Employee scans at 7:45 AM
- Status: **Present** ✓

### Test Case 2: Late
- Employee scans at 8:30 AM
- Status: **Late** ⏰

### Test Case 3: Absent
- Employee scans at 10:15 AM
- Status: **Absent** ✗

### Test Case 4: No Attendance
- Employee doesn't scan
- Status: **Absent** ✗

## Notes

- The system automatically calculates attendance status based on QR code scan time
- Employees can still scan after 10:00 AM, but will be marked as Absent
- Leave requests override attendance status
- All times are in 24-hour format (HH:MM:SS)
