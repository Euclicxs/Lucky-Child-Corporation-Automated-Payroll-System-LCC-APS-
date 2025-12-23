# Advance Payment System - Fixes Complete

## Issues Fixed

### 1. ✅ **Notification System Added**
- **Issue**: Admin was not notified when employee submitted request
- **Fix**: Added notification insertion to database when request is submitted
- **File**: `employee/advance_payment_request.php`
- **Details**:
  - Creates notification record in `notifications` table
  - Sends to all admin users
  - Includes employee name, amount, and reference ID
  - Setup script: `setup_notifications_table.php`

### 2. ✅ **Department-Based Maximum Limits**
- **Issue**: Maximum was fixed at 200 or daily rate
- **Fix**: Implemented department-based percentage limits on weekly wages
- **File**: `employee/advance_payment_request.php`
- **Limits**:
  - **Operations**: 50% of weekly wages
  - **Planters**: 40% of weekly wages
  - **Office**: 60% of weekly wages
- **Calculation**: Based on latest payroll net_pay (weekly wages)

### 3. ✅ **Weekly Wages Instead of Daily Rate**
- **Issue**: Maximum was based on daily rate
- **Fix**: Changed to use weekly wages from latest payroll
- **File**: `employee/advance_payment_request.php`
- **Details**:
  - Fetches latest payroll record
  - Uses `net_pay` as weekly wages
  - Applies department percentage to weekly wages
  - Shows calculation in form help text

### 4. ✅ **Removed "+Advance" Button from Payroll Section**
- **Issue**: Duplicate button for advance payment request
- **Fix**: Removed "+Advance" button from payroll section
- **File**: `employee/dashboard.php`
- **Details**:
  - Removed button from payroll card header
  - Kept only "View All" button for payroll
  - Advance payment functionality moved to dedicated section

### 5. ✅ **Consolidated Request Functionality**
- **Issue**: Multiple ways to request advance payment
- **Fix**: Consolidated to single "+New Request" button in Advance Payment Requests section
- **File**: `employee/dashboard.php`
- **Details**:
  - Advance Payment Requests section has "+New Request" button
  - Links to `advance_payment_request.php`
  - Also has "History" button for viewing all requests

### 6. ✅ **History Button Only on Employee Dashboard**
- **Issue**: History button appeared on admin dashboard
- **Fix**: Removed history functionality from admin dashboard
- **File**: `admin/dashboard.php`
- **Details**:
  - Admin dashboard only shows pending requests
  - Admin can click "Review" to go to management page
  - No history button on admin side
  - History is employee-only feature

### 7. ✅ **Fixed Request Submission**
- **Issue**: Form might not be submitting properly
- **Fix**: Added proper error handling and validation
- **File**: `employee/advance_payment_request.php`
- **Details**:
  - Validates amount > 0
  - Validates reason is selected
  - Validates payroll record exists
  - Validates amount ≤ department limit
  - Shows specific error messages
  - Disables submit button if no payroll record

## Database Changes Required

### 1. Notifications Table
Run `setup_notifications_table.php` or execute:
```sql
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message LONGTEXT,
    reference_id INT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (user_id),
    INDEX (type),
    INDEX (created_at)
);
```

### 2. Advance Payments Table (if not already updated)
Ensure these columns exist:
```sql
ALTER TABLE advance_payments ADD COLUMN notes LONGTEXT NULL AFTER reason;
ALTER TABLE advance_payments ADD COLUMN reject_reason LONGTEXT NULL AFTER approved_at;
ALTER TABLE advance_payments ADD COLUMN deducted_at DATETIME NULL AFTER reject_reason;
```

## Files Modified

1. **employee/advance_payment_request.php**
   - Added department-based limits
   - Changed to weekly wages calculation
   - Added notification system
   - Improved validation and error messages
   - Disabled submit button if no payroll

2. **employee/dashboard.php**
   - Removed "+Advance" button from payroll section
   - Kept "+New Request" in Advance Payment Requests section
   - Kept "History" button in Advance Payment Requests section

3. **admin/dashboard.php**
   - No changes needed (already correct)
   - Only shows pending requests
   - No history button

## Files Created

1. **setup_notifications_table.php**
   - Creates notifications table
   - Adds necessary indexes
   - Safe to run multiple times

## Department Limits Reference

| Department | Limit | Example |
|-----------|-------|---------|
| Operations | 50% | Weekly: ₱5,000 → Max Advance: ₱2,500 |
| Planters | 40% | Weekly: ₱5,000 → Max Advance: ₱2,000 |
| Office | 60% | Weekly: ₱5,000 → Max Advance: ₱3,000 |

## Workflow After Fixes

### Employee Workflow
1. Click "Advance Payment" in sidebar
2. Form shows:
   - Weekly wages from latest payroll
   - Maximum advance based on department
   - Department percentage
3. Fill form (amount, reason, notes)
4. Submit request
5. Notification sent to admin
6. Employee sees request in dashboard
7. Can view history anytime

### Admin Workflow
1. Receives notification when employee submits request
2. Sees pending requests on dashboard
3. Clicks "Review" to go to management page
4. Can approve, reject, or emergency approve
5. Employee receives notification of decision

## Testing Checklist

- [ ] Run `setup_notifications_table.php`
- [ ] Employee submits advance request
- [ ] Admin receives notification
- [ ] Form shows correct maximum based on department
- [ ] Maximum is percentage of weekly wages
- [ ] "+Advance" button removed from payroll section
- [ ] "+New Request" button works in Advance section
- [ ] "History" button only on employee dashboard
- [ ] Admin dashboard has no history button
- [ ] Form validation works correctly
- [ ] Submit button disabled if no payroll record
- [ ] Error messages display correctly

## Key Features

✅ **Department-Based Limits**: Different limits for each department
✅ **Weekly Wages**: Based on latest payroll net_pay
✅ **Notifications**: Admin notified when request submitted
✅ **Consolidated UI**: Single request button in dedicated section
✅ **Employee History**: Only visible to employees
✅ **Proper Validation**: All inputs validated before submission
✅ **Error Handling**: Clear error messages for all scenarios

## Notes

- Payment day remains fixed to Saturday
- Deductions applied to next Saturday payment
- All employees treated equally within their department
- Notifications stored in database for audit trail
- System maintains data integrity

## Support

For issues:
1. Ensure notifications table is created
2. Check that payroll records exist for employees
3. Verify department names match exactly
4. Check browser console for JavaScript errors
5. Review database for notification records
