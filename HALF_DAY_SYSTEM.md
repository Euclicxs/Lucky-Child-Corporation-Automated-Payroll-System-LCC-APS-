# Half-Day Deduction & Pro-Rata Rate System

## Overview
This system automatically detects and calculates half-day deductions and pro-rata rates for employees who work less than a full day.

## Key Features

### 1. Automatic Half-Day Detection
- **Threshold**: Less than 4 hours of work = Half-day
- **Automatic**: System automatically marks attendance as half-day when time_out is recorded
- **Stored**: Half-day status is saved in the `attendance` table for future reference

### 2. Half-Day Deduction (50% Rate)
- **Full Day Rate**: ₱510 (Office), ₱250-300 (Operations), Variable (Planters)
- **Half-Day Rate**: 50% of full day rate
  - Office: ₱510 → ₱255 (half-day)
  - Operations: ₱250 → ₱125 or ₱300 → ₱150
  - Planters: Calculated based on daily share

### 3. Pro-Rata Calculation (Undertimed)
When an employee works less than 4 hours but more than 0:
```
Pro-rata Rate = (Daily Rate ÷ 8 hours) × Actual Hours Worked
```

**Example**:
- Daily Rate: ₱510
- Hourly Rate: ₱510 ÷ 8 = ₱63.75/hour
- Employee works 2.5 hours
- Pro-rata Pay: ₱63.75 × 2.5 = ₱159.38

### 4. Payroll Calculation Formula

#### Office Department
```
Basic Pay = (Full Days × ₱510) + (Half Days × ₱255)
Overtime Pay = Overtime Hours × (₱510 ÷ 8 × 1.25)
Gross Pay = Basic Pay + Overtime Pay
```

#### Operations Department
```
Basic Pay = (Days with Op × ₱250) + (Days without Op × ₱300)
Overtime Pay = Overtime Hours × (Daily Salary ÷ 8 × 1.5)
Gross Pay = Basic Pay + Allowance + Overtime Pay
```

#### Planters Department
```
Daily Share = (Total Boxes ÷ Present Employees) × Rate per Box
Basic Pay = Sum of daily shares for days present
Overtime Pay = Overtime Hours × (Daily Wage ÷ 8 × 1.5)
Gross Pay = Basic Pay + Overtime Pay
```

## Database Schema

### New Columns in `attendance` Table
```sql
ALTER TABLE attendance ADD COLUMN half_day TINYINT(1) DEFAULT 0;
ALTER TABLE attendance ADD COLUMN hours_worked DECIMAL(5,2) DEFAULT NULL;
```

### New Table: `payroll_records`
Stores detailed payroll calculations for audit trail:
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

## Helper Functions

### `calculateHalfDay($timeIn, $timeOut)`
Determines if attendance is a half-day based on hours worked.

**Returns**:
```php
[
    'is_half_day' => bool,
    'hours_worked' => float
]
```

### `calculateProRataRate($dailyRate, $hoursWorked, $standardHours = 8)`
Calculates pro-rata rate based on actual hours worked.

**Example**:
```php
$proRataRate = calculateProRataRate(510, 2.5); // Returns 159.38
```

### `calculateHalfDayRate($dailyRate)`
Returns 50% of the daily rate.

**Example**:
```php
$halfDayRate = calculateHalfDayRate(510); // Returns 255
```

### `calculateBasicPayWithHalfDays($dailyRate, $fullDays, $halfDays)`
Calculates total basic pay including half-day deductions.

**Example**:
```php
$basicPay = calculateBasicPayWithHalfDays(510, 5, 2); // 5 full days + 2 half days
// Returns: (5 × 510) + (2 × 255) = 3060
```

### `getAttendanceSummary($pdo, $employeeId, $startDate, $endDate)`
Gets attendance summary for a period including half-day count.

**Returns**:
```php
[
    'full_days' => int,
    'half_days' => int,
    'total_hours' => float,
    'total_overtime' => float,
    'total_days_worked' => float
]
```

## Usage Examples

### Recording Attendance with Half-Day Detection
```php
require_once 'includes/payroll_helpers.php';

// When recording attendance
$timeIn = '08:00:00';
$timeOut = '11:30:00'; // 3.5 hours - less than 4 hours

$halfDayData = calculateHalfDay($timeIn, $timeOut);
// Returns: ['is_half_day' => true, 'hours_worked' => 3.5]

// Update attendance record
$stmt = $pdo->prepare("
    UPDATE attendance 
    SET half_day = ?, hours_worked = ?
    WHERE id = ?
");
$stmt->execute([
    $halfDayData['is_half_day'] ? 1 : 0,
    $halfDayData['hours_worked'],
    $attendanceId
]);
```

### Calculating Payroll with Half-Days
```php
// Get attendance summary
$summary = getAttendanceSummary($pdo, $employeeId, $periodStart, $periodEnd);

// Calculate basic pay
$dailyRate = 510;
$basicPay = calculateBasicPayWithHalfDays(
    $dailyRate,
    $summary['full_days'],
    $summary['half_days']
);

// Calculate overtime
$overtimePay = calculateOvertimePay(
    $summary['total_overtime'],
    $dailyRate,
    1.25 // overtime multiplier
);

$grossPay = $basicPay + $overtimePay;
```

## Payroll Calculator UI Updates

### Office Department
The payroll calculator now shows:
- **Full Days**: Number of full days worked
- **Half Days**: Number of half-days worked (< 4 hours)
- **Daily Rate**: ₱510 per full day
- **Basic Pay**: Calculated with half-day deductions
- **Overtime**: Calculated separately
- **Gross Pay**: Total compensation

### Calculation Rules Display
```
Full Day: ₱510 | Half Day (< 4 hrs): ₱255 (50% deduction)
Pro-rata: If undertimed, pay = (₱510 ÷ 8 hours) × actual hours worked
Gross Pay = (Full Days × ₱510) + (Half Days × ₱255) + Overtime
```

## Migration Steps

1. **Run Migration Script**:
   ```bash
   php add_half_day_support.php
   ```
   This will:
   - Add `half_day` column to attendance table
   - Add `hours_worked` column to attendance table
   - Create `payroll_records` table

2. **Update Attendance Recording**:
   - System automatically detects half-days when time_out is recorded
   - No manual action needed for new records

3. **Update Payroll Calculator**:
   - Office department now shows full days and half days separately
   - Calculations automatically include half-day deductions

4. **Process Payroll**:
   - Use updated payroll calculator
   - System calculates with half-day deductions automatically

## Testing

### Test Case 1: Full Day
- Time In: 08:00:00
- Time Out: 17:00:00 (9 hours)
- Expected: Full day (not half-day), overtime 1 hour

### Test Case 2: Half Day
- Time In: 08:00:00
- Time Out: 11:30:00 (3.5 hours)
- Expected: Half day, ₱255 (50% of ₱510)

### Test Case 3: Pro-Rata (Undertimed)
- Time In: 08:00:00
- Time Out: 10:30:00 (2.5 hours)
- Expected: Pro-rata = (₱510 ÷ 8) × 2.5 = ₱159.38

### Test Case 4: Mixed Period
- 5 full days + 2 half days
- Expected: (5 × ₱510) + (2 × ₱255) = ₱3,060

## Troubleshooting

### Half-Day Not Detected
- Check if `hours_worked` column exists in attendance table
- Verify time_in and time_out are in HH:MM:SS format
- Ensure time_out is after time_in

### Incorrect Payroll Calculation
- Verify half_day flag is set correctly in attendance table
- Check that daily rates are correct in payroll_calculator.php
- Review payroll_records table for calculation details

### Missing Columns
- Run migration script: `php add_half_day_support.php`
- Verify columns were created: `DESCRIBE attendance;`

## Support

For issues or questions about the half-day system:
1. Check the payroll_records table for calculation details
2. Review attendance records for half_day and hours_worked values
3. Verify helper functions in includes/payroll_helpers.php
