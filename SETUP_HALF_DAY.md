# Quick Setup Guide: Half-Day Deduction System

## Step 1: Run Migration
Open your browser and navigate to:
```
http://localhost/Lucky%20Child/new%20payroll/add_half_day_support.php
```

This will:
- Add `half_day` column to attendance table
- Add `hours_worked` column to attendance table  
- Create `payroll_records` table for audit trail

## Step 2: Verify Installation
Check that the columns were added:
```sql
DESCRIBE attendance;
```

You should see:
- `half_day` (TINYINT)
- `hours_worked` (DECIMAL)

## Step 3: Start Using Half-Day System

### Recording Attendance
1. Go to **Attendance Management**
2. Click **Record Attendance**
3. Enter employee, date, time_in, and time_out
4. System automatically detects if it's a half-day (< 4 hours)

### Viewing Payroll with Half-Days
1. Go to **Payroll Calculator**
2. Select **Office** department
3. You'll see:
   - **Full Days**: Days worked 4+ hours
   - **Half Days**: Days worked < 4 hours
   - **Basic Pay**: Automatically calculated with 50% deduction for half-days

### Processing Payroll
1. Adjust full days and half days if needed
2. Click **Calculate & Process Payroll**
3. System calculates:
   - Full days at ₱510
   - Half days at ₱255 (50% deduction)
   - Overtime separately

## Key Calculations

### Half-Day Threshold
- **< 4 hours** = Half-day (50% of daily rate)
- **≥ 4 hours** = Full day

### Example Payroll
```
Employee: John Doe
Period: 5 days

Attendance:
- Day 1: 08:00 - 17:00 (9 hrs) = Full day
- Day 2: 08:00 - 17:00 (9 hrs) = Full day
- Day 3: 08:00 - 11:30 (3.5 hrs) = Half day
- Day 4: 08:00 - 17:00 (9 hrs) = Full day
- Day 5: 08:00 - 17:00 (9 hrs) = Full day

Calculation:
- Full Days: 4 × ₱510 = ₱2,040
- Half Days: 1 × ₱255 = ₱255
- Basic Pay: ₱2,295
- Overtime: 4 hrs × ₱79.69 = ₱318.76
- Gross Pay: ₱2,613.76
```

## Files Modified/Created

### New Files
- `includes/payroll_helpers.php` - Helper functions for half-day calculations
- `add_half_day_support.php` - Migration script
- `HALF_DAY_SYSTEM.md` - Detailed documentation
- `SETUP_HALF_DAY.md` - This file

### Modified Files
- `admin/attendance.php` - Added half-day detection
- `admin/payroll_calculator.php` - Added half-day fields to UI
- `admin/process_payroll.php` - Added half-day calculation logic

## Database Changes

### New Columns
```sql
ALTER TABLE attendance ADD COLUMN half_day TINYINT(1) DEFAULT 0;
ALTER TABLE attendance ADD COLUMN hours_worked DECIMAL(5,2) DEFAULT NULL;
```

### New Table
```sql
CREATE TABLE payroll_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    department VARCHAR(50),
    days_worked DECIMAL(5,2),
    half_days INT DEFAULT 0,
    basic_pay DECIMAL(10,2),
    allowance DECIMAL(10,2),
    overtime_pay DECIMAL(10,2),
    deductions DECIMAL(10,2),
    gross_pay DECIMAL(10,2),
    net_pay DECIMAL(10,2),
    status ENUM('Draft', 'Processed', 'Paid') DEFAULT 'Draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);
```

## Testing the System

### Test 1: Record a Half-Day
1. Go to Attendance Management
2. Record attendance:
   - Time In: 08:00:00
   - Time Out: 11:30:00 (3.5 hours)
3. Check attendance table - should show `half_day = 1`

### Test 2: View in Payroll Calculator
1. Go to Payroll Calculator
2. Select Office department
3. Should show:
   - Half Days: 1
   - Basic Pay includes ₱255 (50% of ₱510)

### Test 3: Process Payroll
1. Click Calculate & Process Payroll
2. Verify payroll record shows correct calculation

## Troubleshooting

### Migration Failed
- Check database permissions
- Ensure MySQL user has ALTER TABLE privileges
- Check error message in browser

### Half-Day Not Detected
- Verify time_in and time_out are in HH:MM:SS format
- Check that time_out is after time_in
- Ensure hours_worked column exists

### Payroll Calculation Wrong
- Check attendance records for correct half_day flag
- Verify daily rates in payroll_calculator.php
- Review payroll_records table for details

## Support

For detailed information about the half-day system, see `HALF_DAY_SYSTEM.md`

For questions or issues:
1. Check the payroll_records table for calculation details
2. Review attendance records in the database
3. Check browser console for JavaScript errors
