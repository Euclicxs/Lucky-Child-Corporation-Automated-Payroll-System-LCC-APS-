# Absence Request System (Excuse Letter)

## Overview
Renamed the "Leave Request" system to "Absence Request" system. This represents an excuse letter that employees submit to be excused from work. When approved, the employee is marked as absent (excused) but does not receive payment for that day.

## System Changes

### Terminology Changes
- **Old**: "Leave Request" → **New**: "Absence Request"
- **Old**: "Leave Type" → **New**: "Absence Type"
- **Old**: "On Leave" status → **Removed** (converted to "Inactive")
- **New**: Absence requests are tracked separately from employee status

### How It Works

#### Employee Side
1. Employee submits an "Absence Request" (Excuse Letter)
2. Provides:
   - Absence Type (Sick Leave, Vacation, Personal, Emergency, Other)
   - Start Date
   - End Date
   - Reason/Excuse

#### Admin Side
1. Admin reviews the absence request
2. Can approve or reject
3. If approved:
   - Employee is marked as absent for those dates
   - Employee does NOT receive payment for those days
   - Attendance record shows absence (excused)

#### Payroll Impact
- **Approved Absence**: Employee marked absent, no daily rate paid
- **Rejected Absence**: Employee must have attendance record or marked absent (unexcused)
- **No Payment**: Approved absences result in zero pay for those days

## Files Modified

### 1. `admin/leave_requests.php`
**Changes**:
- Page title: "Leave Requests" → "Absence Requests"
- Heading: Added "(Excuse Letters)" subtitle
- Table header: "Leave Type" → "Absence Type"
- Modal title: "Review Leave Request" → "Review Absence Request (Excuse Letter)"
- Field label: "Reason" → "Reason/Excuse"
- Success message: "Leave request updated" → "Absence request updated"

### 2. `employee/dashboard.php`
**Changes**:
- Notification header: "Leave Requests" → "Absence Requests"
- Section heading: "Leave Requests" → "Absence Requests (Excuse Letters)"
- Modal title: "Submit Leave Request" → "Submit Absence Request (Excuse Letter)"
- Empty state: "No leave requests yet" → "No absence requests yet"
- Icon changed from calendar-times to file-alt

### 3. `includes/sidebar.php`
**Changes**:
- Added new menu item: "Absence Requests"
- Icon: file-alt
- Link: `leave_requests.php`
- Positioned between "Attendance Calendar" and "Employee Payslips"

## Database Structure (Unchanged)

The `leave_requests` table remains the same:
- `id` - Primary key
- `employee_id` - Foreign key
- `leave_type` - Type of absence (Sick Leave, Vacation, etc.)
- `start_date` - First day of absence
- `end_date` - Last day of absence
- `reason` - Reason/excuse for absence
- `status` - Pending, Approved, or Rejected
- `admin_notes` - Admin's notes
- `created_at` - Submission timestamp

## Payroll Calculation

### When Absence is Approved
1. Employee is marked absent for those dates
2. No attendance record exists for those dates
3. Payroll calculator treats as absent days
4. No daily rate is paid for those days
5. Employee receives zero pay for approved absence days

### Example
- Employee daily rate: ₱500
- Approved absence: 2 days
- Payroll impact: -₱1,000 (no payment for those 2 days)

## User Experience

### Employee
1. Click "Absence Requests" section on dashboard
2. Click "New Request" button
3. Fill in absence details
4. Submit excuse letter
5. Wait for admin approval
6. If approved: marked absent (excused) for those dates
7. If rejected: must provide attendance record or marked absent (unexcused)

### Admin
1. Click "Absence Requests" in sidebar
2. Review pending requests
3. Click "Review" button
4. Read employee's excuse
5. Approve or reject
6. Add admin notes if needed
7. Submit decision

## Status Meanings

### Pending
- Employee submitted absence request
- Awaiting admin review
- Employee status not yet affected

### Approved
- Admin approved the excuse
- Employee marked absent (excused) for those dates
- No payment for those days
- Counts as absence in attendance records

### Rejected
- Admin rejected the excuse
- Employee must provide attendance record
- If no attendance: marked absent (unexcused)
- May affect employee rating

## Difference from Leave

### Old "Leave" System
- Employee marked "On Leave" status
- Separate from attendance
- Could still receive payment

### New "Absence Request" System
- Employee marked absent (excused)
- Integrated with attendance
- No payment for approved absences
- Excuse letter required
- Admin approval required

## Benefits

1. **Clear Documentation**: Excuse letters provide reason for absence
2. **Admin Control**: Admin must approve absences
3. **Payroll Accuracy**: No payment for approved absences
4. **Attendance Tracking**: Absences tracked in attendance records
5. **Audit Trail**: All requests logged with timestamps

## Future Enhancements

- Email notifications for request status
- Automatic approval for certain absence types
- Absence quota per employee
- Absence history reports
- Integration with payroll deductions
