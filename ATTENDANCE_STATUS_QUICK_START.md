# Attendance Status Notification System - Quick Start Guide

## What's New? 🎉

Both admin and employee dashboards now show **real-time attendance status** with accurate tracking of whether employees are:
- ✅ **Present** (On Time)
- ⏰ **Late**
- ❌ **Absent**
- 📅 **On Leave**

---

## For Admins 👨‍💼

### Where to Find It
**Admin Dashboard** → Scroll down to **"Today's Attendance Status"** section

### What You'll See

#### Summary Cards (5 columns)
```
Present: 5    Late: 2    Absent: 1    On Leave: 1    Total: 9
```

#### Employee Table
Shows up to 8 employees with:
- Employee code & name
- Status badge (color-coded)
- Time in/out
- Detailed message

### Color Codes
- 🟢 **Green** = Present (on time)
- 🟡 **Yellow** = Late
- 🔴 **Red** = Absent
- 🔵 **Blue** = On Leave

### Example Messages
- "On time - 07:45 AM"
- "Arrived late at 08:30 AM"
- "No attendance record"
- "Employee is on approved leave"

---

## For Employees 👨‍💻

### Where to Find It
**Employee Dashboard** → First card in "Quick Stats" section

### What You'll See

#### Today's Status Card
- Your current status (Present/Late/Absent/On Leave)
- Time you clocked in
- Time you clocked out (if available)
- Message explaining your status

### Card Colors
- 🟢 **Green** = You're on time
- 🟡 **Yellow** = You're late
- 🔴 **Red** = You're absent
- 🔵 **Blue** = You're on leave

### Example Displays
```
✓ Present
On time - 07:45 AM

⏰ Late
Arrived late at 08:30 AM

✗ Absent
No attendance record

📅 On Leave
Employee is on approved leave
```

---

## How It Works

### Status Determination

1. **Check for attendance record**
   - If no record → Check for approved leave
   - If on leave → Status: "On Leave"
   - If no leave → Status: "Absent"

2. **Compare time with 8:00 AM**
   - If clocked in ≤ 8:00 AM → Status: "Present"
   - If clocked in > 8:00 AM → Status: "Late"

3. **Generate message**
   - Include exact time
   - Add context
   - Provide explanation

---

## Key Features

✅ **Real-Time Updates**
- Updates on each page load
- Always shows current status

✅ **Accurate Tracking**
- Uses actual clock-in times
- Considers approved leave
- Handles all edge cases

✅ **Color-Coded**
- Easy to understand at a glance
- Consistent across dashboards

✅ **Detailed Information**
- Exact times (HH:MM AM/PM)
- Contextual messages
- Employee identification

---

## Work Hours

**Work Start Time: 8:00 AM**

- Clock in at or before 8:00 AM = **Present** ✅
- Clock in after 8:00 AM = **Late** ⏰
- No clock-in record = **Absent** ❌ (unless on approved leave)

---

## Common Questions

### Q: Why does it show "Late" when I clocked in at 8:05 AM?
**A:** Work starts at 8:00 AM. Any clock-in after 8:00 AM is marked as late.

### Q: Why does it show "Absent" when I'm on leave?
**A:** Make sure your leave request is **Approved** and the dates include today.

### Q: How often does the status update?
**A:** The status updates each time you refresh the page. It shows real-time data from the database.

### Q: Can I see my status from yesterday?
**A:** The dashboard shows today's status. For historical data, check the attendance records.

### Q: What if I forgot to clock out?
**A:** The system will show your clock-in time. Contact admin to record your clock-out time.

---

## Admin Tasks

### Viewing Attendance
1. Go to Admin Dashboard
2. Scroll to "Today's Attendance Status"
3. Review summary cards and employee table
4. Click on employee names for more details

### Identifying Issues
- **Red badges** = Absent employees (may need follow-up)
- **Yellow badges** = Late employees (may need counseling)
- **Blue badges** = On leave (expected absence)

### Taking Action
- Click on employee names to view details
- Use leave_requests page to manage approvals
- Use attendance_management page to record manual entries

---

## Employee Tasks

### Checking Your Status
1. Go to Employee Dashboard
2. Look at the first card "Today's Status"
3. See your current status and time information

### Understanding Your Status
- **Green card** = You're on time ✅
- **Yellow card** = You're late ⏰
- **Red card** = You're absent ❌
- **Blue card** = You're on leave 📅

### Taking Action
- If marked absent but you worked: Contact admin
- If marked late: No action needed (automatic)
- If on leave: Make sure your leave request is approved

---

## Technical Details

### Files Involved
- `includes/attendance_status_helper.php` - Core functions
- `admin/dashboard.php` - Admin display
- `employee/dashboard.php` - Employee display

### Database Tables
- `attendance` - Clock-in/out records
- `employees` - Employee information
- `leave_requests` - Leave approvals

### Timezone
- **Asia/Manila** (UTC+8)
- All times use this timezone

---

## Troubleshooting

### Status shows "Absent" but I clocked in
- Check if your clock-in record exists
- Verify the date is correct
- Contact admin if issue persists

### Status shows "On Leave" but I didn't request leave
- Check your leave requests
- Verify the dates are correct
- Contact admin to cancel if needed

### Time shows incorrectly
- Check your system timezone
- Verify the clock-in time in attendance records
- Contact admin if issue persists

### Counts don't match
- Verify all employees have "Active" status
- Check for duplicate records
- Verify leave requests are "Approved"

---

## Tips & Best Practices

✅ **For Admins**
- Check the dashboard daily
- Identify patterns in late arrivals
- Follow up on absent employees
- Use the data for performance reviews

✅ **For Employees**
- Clock in on time
- Check your status regularly
- Report discrepancies to admin
- Keep leave requests updated

---

## Support

For questions or issues:
1. Check this quick start guide
2. Review the detailed documentation
3. Contact your system administrator
4. Check the troubleshooting section

---

## What's Next?

The system will continue to improve with:
- Configurable work hours per department
- Grace periods for late arrivals
- Historical attendance reports
- Automated notifications
- Mobile app integration

---

## Summary

The Attendance Status Notification System provides:
- ✅ Real-time status tracking
- ✅ Accurate present/late/absent/on-leave determination
- ✅ Color-coded visual indicators
- ✅ Detailed time information
- ✅ Admin overview and employee awareness

**Status: Ready to Use** 🚀

---

*Last Updated: December 21, 2025*
*Version: 1.0*
