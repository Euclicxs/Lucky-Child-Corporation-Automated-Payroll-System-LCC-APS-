# Complete Removal of "On Leave" Status

## Overview
Completely removed all "On Leave" status references from the system. Any employees with "On Leave" status have been converted to "Inactive".

## Files Modified

### 1. `admin/leave_requests.php`
**Changes**:
- Removed the code that updated employee status to "On Leave" when a leave request was approved
- Leave requests are now only tracked in the `leave_requests` table
- Employee status is no longer affected by leave approvals

**Before**:
```php
if ($newStatus === 'Approved') {
    $markOnLeave = $pdo->prepare("
        UPDATE employees e
        JOIN leave_requests lr ON lr.employee_id = e.id
        SET e.status = 'On Leave'
        WHERE lr.id = ?
    ");
    $markOnLeave->execute([$_POST['leave_id']]);
}
```

**After**: Code removed entirely

### 2. `admin/attendance.php`
**Changes**:
- Removed the query that fetched approved leave requests
- Removed the `has_approved_leave` flag from attendance records
- Removed the "On Leave" status display logic
- Simplified attendance status to only show: Active, Absent, Late
- Fixed statistics calculation to not account for leave count

**Removed Code**:
- `$leaveStmt` query for approved leaves
- `$approvedLeavesMap` array
- `$record['has_approved_leave']` assignment
- "On Leave" status check in display logic
- `$leaveCount` variable
- `$activeEmployeeCount` calculation

### 3. `admin/dashboard.php` (Previously Updated)
**Changes**:
- Removed `$onLeaveCount` query
- Removed "On Leave" from employee status pie chart
- Removed "On Leave" from calendar legend
- Simplified status display to only Active/Inactive

## Files Created

### 1. `migrate_on_leave_status.php`
**Purpose**: Database migration script to convert existing "On Leave" statuses
**Usage**: Run once to migrate data
```bash
php migrate_on_leave_status.php
```

**What it does**:
- Finds all employees with "On Leave" status
- Converts them to "Inactive" status
- Reports number of employees converted

## Employee Status System (After Changes)

### Valid Statuses
1. **Active** - Employee is currently working
2. **Inactive** - Employee is not working (includes those on leave)

### Status Determination
- Employees are marked **Active** by default
- Employees are marked **Inactive** if:
  - They have no attendance records in the last 3 days
  - They were previously on leave (now converted to Inactive)

## Attendance Display (After Changes)

### Attendance Statuses
1. **Present** - Employee clocked in on time
2. **Late** - Employee clocked in after office start time
3. **Absent** - Employee has no time_in record

### No Longer Displayed
- "On Leave" status (removed completely)

## Leave Request System (After Changes)

### What Still Works
- Employees can still submit leave requests
- Admins can still approve/reject leave requests
- Leave requests are tracked in `leave_requests` table
- Approved leaves are visible in the leave calendar

### What Changed
- Approving a leave request NO LONGER changes employee status
- Employee status remains independent of leave approvals
- Leave information is only in `leave_requests` table, not in employee status

## Database Impact

### Before Migration
- Employees could have status: "Active", "Inactive", or "On Leave"
- Leave approvals updated employee status

### After Migration
- Employees can only have status: "Active" or "Inactive"
- All "On Leave" statuses converted to "Inactive"
- Leave approvals no longer affect employee status

## Migration Steps

1. **Backup Database** (Recommended)
   ```sql
   -- Create backup
   ```

2. **Run Migration Script**
   ```bash
   php migrate_on_leave_status.php
   ```

3. **Verify Changes**
   ```sql
   SELECT COUNT(*) FROM employees WHERE LOWER(status) = 'on leave';
   -- Should return 0
   ```

## Testing Checklist

- [ ] Run migration script
- [ ] Verify no "On Leave" statuses remain in database
- [ ] Test leave request approval (should not change employee status)
- [ ] Test attendance recording
- [ ] Verify admin dashboard displays correctly
- [ ] Verify attendance page displays correctly
- [ ] Check employee list shows only Active/Inactive

## Rollback (If Needed)

If you need to restore "On Leave" functionality:
1. Restore database from backup
2. Revert code changes from git history
3. Re-run original leave status update logic

## Summary

The system now uses a simpler two-status model:
- **Active**: Employee is working
- **Inactive**: Employee is not working (includes leave, absence, etc.)

Leave requests are tracked separately in the `leave_requests` table and do not affect employee status.
