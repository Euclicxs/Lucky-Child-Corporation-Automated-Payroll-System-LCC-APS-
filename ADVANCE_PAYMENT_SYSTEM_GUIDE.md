# Advance Payment System - Complete Guide

## 🎯 Overview

The Advance Payment System allows employees to request advance payments on their salary with specific eligibility requirements and admin approval workflows.

## 📋 Key Features

### Payment Schedule
- **Payment Day:** Configurable day of the week (default: Saturday/Day 6)
- **Regular Payments:** Employees receive payroll on the designated payment day
- **Advance Payments:** Can be requested by eligible employees
- **Deductions:** Approved advances are deducted from the next regular payment

### Eligibility Requirements

#### Standard Eligibility
- **Minimum Tenure:** 3 months employment with the company
- **Status:** Active employee
- **No Pending Advances:** Cannot have multiple pending advance requests

#### Emergency Approval
- **Admin Override:** Admin can approve advances for employees with less than 3 months tenure
- **Use Case:** Emergency situations (medical, family, etc.)
- **Process:** Employee requests → Admin reviews → Admin approves with emergency flag

---

## 👥 User Roles & Permissions

### Employee
- ✅ View eligibility status
- ✅ Request advance payments (if eligible)
- ✅ View pending requests
- ✅ View request history
- ❌ Cannot approve own requests
- ❌ Cannot modify requests

### Admin
- ✅ View all advance payment requests
- ✅ Approve advance payments
- ✅ Reject advance payments
- ✅ Grant emergency approval for ineligible employees
- ✅ Set payment day of week
- ✅ View payment schedule
- ✅ Monitor employee payment status

---

## 🔄 Workflow

### Employee Request Process

```
1. Employee navigates to "Advance Payment" page
   ↓
2. System checks eligibility
   ├─ If eligible (3+ months): Show request form
   └─ If not eligible: Show eligibility info + contact admin message
   ↓
3. Employee fills request form
   ├─ Amount (max: latest net pay)
   ├─ Reason (Emergency, Medical, Family, Education, Other)
   └─ Optional notes
   ↓
4. Submit request
   ↓
5. Request status: "Pending" (awaiting admin approval)
```

### Admin Approval Process

```
1. Admin navigates to "Advance Payments" management page
   ↓
2. View pending requests with employee details
   ├─ Employee info
   ├─ Employment tenure
   ├─ Request amount
   ├─ Reason
   └─ Eligibility status
   ↓
3. Admin actions:
   ├─ APPROVE: Request status → "Approved"
   ├─ REJECT: Request status → "Rejected"
   └─ EMERGENCY: Grant advance_payment_allowed flag for ineligible employees
   ↓
4. Approved advances:
   ├─ Status: "Approved"
   ├─ Marked for deduction on next payment
   └─ Employee notified
```

### Payment Deduction Process

```
1. Payment day arrives (configured day of week)
   ↓
2. System processes payroll
   ↓
3. Check for approved advances
   ↓
4. Deduct from net pay
   ├─ Gross Pay: ₱X
   ├─ Deductions: ₱Y
   ├─ Advance Deduction: ₱Z (from approved advance)
   └─ Final Net Pay: ₱(X - Y - Z)
   ↓
5. Update advance status: "Deducted"
   ↓
6. Process payment
```

---

## 🛠️ Setup Instructions

### Step 1: Run Setup Script
```bash
Navigate to: http://localhost/lcc_aps_payroll/setup_advance_payments.php
```

This creates:
- `advance_payments` table
- `employment_tenure_months` column in employees table
- `advance_payment_allowed` column in employees table
- `payment_day` column in payroll_settings table

### Step 2: Configure Payment Day
1. Go to Admin → Payment Schedule
2. Select payment day of week (default: Saturday)
3. Click "Update Payment Day"

### Step 3: Verify Setup
- Check that all tables and columns are created
- Verify payment day is set correctly
- Test with a sample advance payment request

---

## 📊 Database Schema

### advance_payments Table
```sql
CREATE TABLE advance_payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    reason VARCHAR(255),
    status ENUM('Pending', 'Approved', 'Rejected', 'Deducted'),
    admin_approval BOOLEAN DEFAULT FALSE,
    admin_notes TEXT,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approved_at TIMESTAMP NULL,
    deducted_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id)
);
```

### employees Table (New Columns)
```sql
ALTER TABLE employees ADD COLUMN employment_tenure_months INT DEFAULT 0;
ALTER TABLE employees ADD COLUMN advance_payment_allowed BOOLEAN DEFAULT FALSE;
```

### payroll_settings Table (New Column)
```sql
ALTER TABLE payroll_settings ADD COLUMN payment_day INT DEFAULT 6;
```

---

## 🎯 Pages & Features

### Employee Pages

#### `/employee/advance_payment_request.php`
- **Purpose:** Request advance payments
- **Features:**
  - Eligibility status display
  - Employment tenure calculation
  - Request form with amount and reason
  - Maximum amount validation (based on latest net pay)
  - Pending requests history
  - Request status tracking

### Admin Pages

#### `/admin/payment_schedule.php`
- **Purpose:** Manage payment schedule and settings
- **Features:**
  - Set payment day of week
  - View next payment date
  - Display payment rules
  - Monitor employee payment status
  - Show pending payments per employee

#### `/admin/advance_payments_management.php`
- **Purpose:** Manage advance payment requests
- **Features:**
  - View all requests (Pending, Approved, Rejected)
  - Filter by status
  - Approve/Reject requests
  - Grant emergency approval
  - View employee eligibility
  - Statistics dashboard

---

## 💰 Amount Validation

### Maximum Advance Amount
- **Limit:** Latest net pay amount
- **Reason:** Ensures employee can repay from next salary
- **Example:** If latest net pay is ₱5,000, max advance is ₱5,000

### Minimum Amount
- **Limit:** Greater than ₱0
- **Reason:** Prevents zero or negative requests

---

## 📅 Payment Day Configuration

### Available Days
- 1 = Monday
- 2 = Tuesday
- 3 = Wednesday
- 4 = Thursday
- 5 = Friday
- 6 = Saturday (Default)
- 7 = Sunday

### Next Payment Calculation
- System calculates days until next payment day
- Displays countdown to employees
- Used for payment scheduling

---

## 🔐 Security & Validation

### Employee Validation
- ✅ Session verification
- ✅ Role-based access control
- ✅ Employee code matching
- ✅ Tenure calculation verification

### Admin Validation
- ✅ Admin role verification
- ✅ Request ownership verification
- ✅ Amount validation
- ✅ Status transition validation

### Data Protection
- ✅ SQL injection prevention (prepared statements)
- ✅ XSS prevention (htmlspecialchars)
- ✅ CSRF protection (form validation)
- ✅ Audit trail (timestamps)

---

## 📈 Statistics & Reporting

### Admin Dashboard Shows
- **Pending:** Count of pending requests
- **Approved:** Count and total amount of approved advances
- **Deducted:** Count and total amount of deducted advances
- **Rejected:** Count of rejected requests

### Employee Dashboard Shows
- **Eligibility Status:** Current tenure and eligibility
- **Pending Requests:** List of pending/approved requests
- **Request History:** All past requests with status

---

## 🚀 Usage Examples

### Example 1: Eligible Employee Requests Advance

```
Employee: Adrian Alfonsi (EMP9218)
Tenure: 6 months
Status: Eligible ✅

1. Clicks "Advance Payment" in sidebar
2. Sees eligibility status: "Eligible (3+ months)"
3. Fills form:
   - Amount: ₱2,000
   - Reason: Emergency
   - Notes: Car repair needed
4. Submits request
5. Status: "Pending" (awaiting admin approval)

Admin Review:
1. Sees request in "Advance Payments" page
2. Reviews details
3. Clicks "Approve"
4. Status: "Approved"
5. Marked for deduction on next Saturday

Payment Day (Saturday):
1. System processes payroll
2. Finds approved advance: ₱2,000
3. Deducts from net pay
4. Status: "Deducted"
5. Employee receives payment minus advance
```

### Example 2: Ineligible Employee Emergency Request

```
Employee: Stephen Campilan (EMP5135)
Tenure: 1 month
Status: Not Eligible ❌

1. Clicks "Advance Payment" in sidebar
2. Sees: "Not eligible yet. Will be eligible on [date]"
3. Sees message: "Contact admin for emergency approval"

Admin Review:
1. Sees request from Stephen
2. Checks tenure: 1 month (not eligible)
3. Reviews reason: Medical emergency
4. Clicks "Emergency" button
5. Sets: advance_payment_allowed = TRUE
6. Approves request
7. Status: "Approved"

Employee:
1. Receives notification
2. Can now request advances
3. Advance marked for deduction
```

---

## ⚠️ Important Notes

### Tenure Calculation
- Based on `hiring_date` in employees table
- Calculated in months (years × 12 + months)
- Updated in real-time (no manual update needed)

### Advance Deduction
- Deducted from **net pay** (after all deductions)
- Happens automatically on payment day
- Cannot exceed latest net pay amount

### Emergency Approval
- Admin discretion only
- Sets `advance_payment_allowed = TRUE`
- Allows employee to request advances regardless of tenure
- Should be used for genuine emergencies only

### Payment Day
- Applies to all employees
- Can be changed anytime
- Affects all future payments
- Next payment date recalculated automatically

---

## 🔧 Troubleshooting

### Issue: Employee sees "Not Eligible"
**Solution:** Check employment tenure
- Verify hiring date in employees table
- Ensure at least 3 months have passed
- Or request admin emergency approval

### Issue: Advance amount rejected
**Solution:** Check maximum amount
- Latest net pay is the maximum
- Ensure requested amount ≤ latest net pay
- Check if employee has recent payroll record

### Issue: Advance not deducted
**Solution:** Check payment day and status
- Verify payment day is set correctly
- Ensure advance status is "Approved"
- Check if payment day has passed

### Issue: Employee cannot see advance payment page
**Solution:** Check permissions
- Verify employee role is set correctly
- Check session is active
- Verify employee_code matches

---

## 📞 Support

For issues or questions:
1. Check this guide
2. Review database schema
3. Verify setup script ran successfully
4. Check error logs
5. Contact system administrator

---

## 📝 Changelog

### Version 1.0 (Initial Release)
- ✅ Advance payment request system
- ✅ Eligibility checking (3+ months tenure)
- ✅ Emergency approval workflow
- ✅ Admin management interface
- ✅ Payment day configuration
- ✅ Automatic deduction on payment day
- ✅ Complete audit trail

---

**Last Updated:** December 21, 2025
**Status:** ✅ Production Ready
**Version:** 1.0
