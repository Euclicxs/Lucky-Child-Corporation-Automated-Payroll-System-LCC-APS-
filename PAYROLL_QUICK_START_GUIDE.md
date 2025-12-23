# Payroll System - Quick Start Guide

## 🎯 Overview
The payroll system has been consolidated into a single, powerful management interface. All payroll operations are now handled through the **Payroll Calculator** page.

## 📍 How to Access

### From Dashboard
1. Click **Dashboard** in the sidebar
2. Look for the **"Pending Payroll"** alert box (if there are pending payrolls)
3. Click **"Process Payroll"** button
4. You'll be taken to the Payroll Calculator

### From Sidebar
1. Click **Payroll Calculator** in the left sidebar
2. You'll see the Payroll Calculator interface

## 🔄 Workflow

### Step 1: View Pending Payrolls
When you open the Payroll Calculator:
- If there are pending payrolls, you'll see a **yellow alert** at the top
- Shows count of pending payroll records
- Click **"View"** to jump to the pending payrolls section

### Step 2: Process Pending Payrolls
In the **Pending Payroll Records** section:
- See all pending payrolls (up to 10 shown)
- Each row shows:
  - Employee code and name
  - Pay period (start - end date)
  - Gross pay amount
  - Net pay amount
  - Status badge (Pending)
  - **Pay** button

### Step 3: Mark as Paid
1. Click the **Pay** button for any employee
2. Confirm the action when prompted
3. The payroll will be marked as "Paid"
4. Success message will appear
5. Pending count will update automatically

### Step 4: Calculate New Payroll
After processing pending payrolls, you can calculate new ones:

1. **Select Department**
   - Operations
   - Planters
   - Office

2. **Select Reference Date**
   - Choose the date for payroll calculation
   - System automatically calculates the period

3. **Review Calculation Rules**
   - Each department has specific rules displayed
   - Shows multipliers, rates, and deductions

4. **Enter Data** (if needed)
   - For Operations: Days with/without operation
   - For Planters: Daily box counts
   - For Office: Full days and half days

5. **Calculate & Process**
   - Click **"Calculate & Process Payroll"** button
   - System processes and saves to database
   - You'll be redirected back to calculator with success message

## 💡 Key Features

### Pending Payrolls Dashboard
- **Real-time count** of pending payrolls
- **Quick action buttons** to mark as paid
- **Employee details** for verification
- **Pay period information** for reference

### Department-Specific Calculations

#### Operations Department
- Base rates: ₱250/day (with operation) or ₱300/day (no operation)
- Weekly allowance: ₱200
- Multipliers: Weekday 1.5x, Holiday 2.0x, Weekend 1.0x
- Overtime: (Daily Wage ÷ 8) × 1.5 per hour

#### Planters Department
- Rate per box: ₱22 (configurable in Settings)
- Daily share: (Total Boxes ÷ Present Employees) × Rate per Box
- Multipliers: Weekday 1.5x, Holiday 2.0x, Weekend 1.0x
- Overtime: (Daily Wage ÷ 8) × 1.5 per hour

#### Office Department
- Daily rate: ₱510
- Multipliers: Weekday 1.5x, Holiday 2.0x, Weekend 1.0x
- Overtime: (Daily Wage ÷ 8) × 1.25 per hour

### Advanced Features
- ✅ Half-day deduction support
- ✅ Overtime calculations
- ✅ Day multipliers (weekday, holiday, weekend)
- ✅ Automatic attendance integration
- ✅ Deduction management
- ✅ Real-time calculations

## 📊 Other Payroll Pages

### Payroll Reports
- Access from sidebar: **Payroll Reports**
- View historical payroll data
- Generate reports by department and period

### Planters Payroll Report
- Specialized report for Planters department
- Fixed period view (Dec 09-15, 2025)
- CSV export functionality
- Real-time attendance updates

### Employee Payslips
- Access from sidebar: **Employee Payslips**
- View individual payslips
- Print or download payslips

## ⚙️ Settings

To configure payroll settings:
1. Click **Settings** in the sidebar
2. Look for **Payroll Settings** section
3. Adjust:
   - Rate per box (Planters)
   - Overtime multiplier
   - Deductions (SSS, Pag-IBIG, PhilHealth)

## 🔍 Troubleshooting

### No pending payrolls showing?
- Check if payroll records exist in the database
- Verify payroll status is "Pending"
- Try refreshing the page

### Calculations not matching?
- Verify attendance records are correct
- Check day multipliers (holidays, weekends)
- Review deduction amounts in Settings
- Check for half-day entries

### Can't mark as paid?
- Ensure you have admin privileges
- Check database connection
- Try refreshing and trying again

## 📝 Tips & Best Practices

1. **Process Pending Payrolls First**
   - Always check and process pending payrolls before calculating new ones
   - This keeps the system organized

2. **Verify Attendance Data**
   - Ensure attendance records are accurate before calculating payroll
   - Check for missing or duplicate entries

3. **Review Calculations**
   - Always review calculated amounts before finalizing
   - Verify multipliers are applied correctly

4. **Keep Settings Updated**
   - Update payroll settings if rates change
   - Maintain accurate deduction amounts

5. **Regular Backups**
   - Ensure database backups are performed regularly
   - Keep payroll records for audit purposes

## 🎓 System Architecture

```
Payroll Calculator (Main Hub)
├── Pending Payrolls Dashboard
│   ├── View pending records
│   └── Quick pay actions
├── Department Selection
│   ├── Operations
│   ├── Planters
│   └── Office
├── Calculation Engine
│   ├── Attendance integration
│   ├── Multiplier system
│   ├── Overtime calculations
│   └── Deduction management
└── Process & Save
    ├── Database updates
    └── Success confirmation
```

## 📞 Support

For issues or questions:
1. Check the troubleshooting section above
2. Review payroll documentation files
3. Verify database and system settings
4. Contact system administrator

---

**Last Updated:** December 21, 2025
**System Status:** ✅ Operational
**Version:** 2.0 (Consolidated)
