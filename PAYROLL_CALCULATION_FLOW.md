# Payroll Calculation Flow with Half-Day Deductions

## System Flow Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                    ATTENDANCE RECORDING                         │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  Employee clocks in/out                                        │
│         ↓                                                       │
│  System receives time_in and time_out                          │
│         ↓                                                       │
│  calculateHalfDay(time_in, time_out)                           │
│         ↓                                                       │
│  ┌─────────────────────────────────────────┐                   │
│  │ Calculate hours worked                  │                   │
│  │ hours = (time_out - time_in) / 3600     │                   │
│  └─────────────────────────────────────────┘                   │
│         ↓                                                       │
│  ┌─────────────────────────────────────────┐                   │
│  │ Is hours < 4?                           │                   │
│  │ YES → half_day = 1                      │                   │
│  │ NO  → half_day = 0                      │                   │
│  └─────────────────────────────────────────┘                   │
│         ↓                                                       │
│  Save to attendance table:                                     │
│  - half_day (0 or 1)                                           │
│  - hours_worked (decimal)                                      │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

## Payroll Calculation Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                  PAYROLL CALCULATION                            │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  1. SELECT attendance records for period                        │
│     WHERE employee_id = ? AND date BETWEEN ? AND ?              │
│         ↓                                                       │
│  2. Count full_days and half_days                              │
│     full_days = COUNT(WHERE half_day = 0)                      │
│     half_days = COUNT(WHERE half_day = 1)                      │
│         ↓                                                       │
│  3. Calculate basic pay                                        │
│     ┌──────────────────────────────────────┐                   │
│     │ OFFICE DEPARTMENT                    │                   │
│     │ daily_rate = ₱510                    │                   │
│     │ half_day_rate = ₱510 × 0.5 = ₱255   │                   │
│     │                                      │                   │
│     │ basic_pay = (full_days × ₱510) +    │                   │
│     │             (half_days × ₱255)      │                   │
│     └──────────────────────────────────────┘                   │
│         ↓                                                       │
│  4. Calculate overtime pay                                     │
│     overtime_rate = (₱510 ÷ 8) × 1.25 = ₱79.69/hr             │
│     overtime_pay = overtime_hours × ₱79.69                     │
│         ↓                                                       │
│  5. Calculate gross pay                                        │
│     gross_pay = basic_pay + overtime_pay                       │
│         ↓                                                       │
│  6. Calculate deductions                                       │
│     total_deductions = SSS + Pag-IBIG + PhilHealth             │
│         ↓                                                       │
│  7. Calculate net pay                                          │
│     net_pay = gross_pay - total_deductions                     │
│         ↓                                                       │
│  8. Save to payroll table                                      │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

## Example Calculation

### Scenario: Office Employee - 1 Week Period

```
ATTENDANCE RECORDS:
┌──────────┬──────────┬──────────┬────────────┬──────────────┐
│   Date   │ Time In  │ Time Out │   Hours    │  Half-Day?   │
├──────────┼──────────┼──────────┼────────────┼──────────────┤
│ Mon 1/15 │ 08:00:00 │ 17:00:00 │ 9.0 hours  │ NO (Full)    │
│ Tue 1/16 │ 08:00:00 │ 17:00:00 │ 9.0 hours  │ NO (Full)    │
│ Wed 1/17 │ 08:00:00 │ 11:30:00 │ 3.5 hours  │ YES (Half)   │
│ Thu 1/18 │ 08:00:00 │ 17:00:00 │ 9.0 hours  │ NO (Full)    │
│ Fri 1/19 │ 08:00:00 │ 17:00:00 │ 9.0 hours  │ NO (Full)    │
└──────────┴──────────┴──────────┴────────────┴──────────────┘

SUMMARY:
- Full Days: 4
- Half Days: 1
- Total Hours: 39.5 hours
- Overtime: 1.5 hours (from 9+9+3.5+9+9 = 39.5, minus 40 standard = -0.5, so 0 overtime)

CALCULATION:
Step 1: Basic Pay
  Full Days:  4 × ₱510 = ₱2,040
  Half Days:  1 × ₱255 = ₱255
  ─────────────────────────
  Basic Pay = ₱2,295

Step 2: Overtime Pay
  Overtime Rate = (₱510 ÷ 8) × 1.25 = ₱79.69/hr
  Overtime Hours = 0 (worked 39.5 hrs, standard is 40 hrs)
  Overtime Pay = 0 × ₱79.69 = ₱0

Step 3: Gross Pay
  Gross Pay = ₱2,295 + ₱0 = ₱2,295

Step 4: Deductions
  SSS:        ₱100.00
  Pag-IBIG:   ₱100.00
  PhilHealth: ₱50.00
  ─────────────────────
  Total:      ₱250.00

Step 5: Net Pay
  Net Pay = ₱2,295 - ₱250 = ₱2,045

FINAL PAYROLL:
┌──────────────────────┬──────────┐
│ Basic Pay            │ ₱2,295   │
│ Overtime Pay         │ ₱0       │
│ Gross Pay            │ ₱2,295   │
│ SSS Deduction        │ ₱100     │
│ Pag-IBIG Deduction   │ ₱100     │
│ PhilHealth Deduction │ ₱50      │
│ Total Deductions     │ ₱250     │
│ NET PAY              │ ₱2,045   │
└──────────────────────┴──────────┘
```

## Pro-Rata Calculation Example

### Scenario: Employee Works Only 2.5 Hours

```
ATTENDANCE:
- Time In:  08:00:00
- Time Out: 10:30:00
- Hours Worked: 2.5 hours

DETECTION:
- 2.5 hours < 4 hours → Half-day detected
- half_day = 1
- hours_worked = 2.5

CALCULATION OPTIONS:

Option 1: Standard Half-Day (50% Deduction)
  Pay = ₱510 × 0.5 = ₱255

Option 2: Pro-Rata (Based on Actual Hours)
  Hourly Rate = ₱510 ÷ 8 = ₱63.75/hour
  Pay = ₱63.75 × 2.5 = ₱159.38

RESULT:
- Standard half-day: ₱255
- Pro-rata: ₱159.38
- Difference: ₱95.62 (more generous with pro-rata)
```

## Multi-Department Comparison

```
SAME EMPLOYEE - DIFFERENT DEPARTMENTS

OFFICE DEPARTMENT:
  Daily Rate: ₱510
  Half-Day Rate: ₱255 (50%)
  Overtime: ₱79.69/hr (₱510÷8×1.25)

OPERATIONS DEPARTMENT:
  With Operation: ₱250/day
  Half-Day: ₱125 (50%)
  Without Operation: ₱300/day
  Half-Day: ₱150 (50%)
  Overtime: (Daily Salary ÷ 8) × 1.5

PLANTERS DEPARTMENT:
  Daily Rate: Variable (based on boxes ÷ present employees)
  Half-Day: 50% of daily rate
  Overtime: (Daily Wage ÷ 8) × 1.5
```

## Database Query Examples

### Get Attendance Summary with Half-Days

```sql
SELECT 
    employee_id,
    SUM(CASE WHEN half_day = 0 AND time_in IS NOT NULL THEN 1 ELSE 0 END) as full_days,
    SUM(CASE WHEN half_day = 1 THEN 1 ELSE 0 END) as half_days,
    SUM(hours_worked) as total_hours,
    SUM(overtime_hours) as total_overtime
FROM attendance
WHERE employee_id = ? AND date BETWEEN ? AND ?
GROUP BY employee_id;
```

### Calculate Basic Pay with Half-Days

```sql
SELECT 
    employee_id,
    (SUM(CASE WHEN half_day = 0 THEN 1 ELSE 0 END) * 510) +
    (SUM(CASE WHEN half_day = 1 THEN 1 ELSE 0 END) * 255) as basic_pay
FROM attendance
WHERE employee_id = ? AND date BETWEEN ? AND ?
GROUP BY employee_id;
```

### Get Payroll Records with Half-Day Details

```sql
SELECT 
    pr.employee_id,
    e.first_name,
    e.last_name,
    pr.days_worked,
    pr.half_days,
    pr.basic_pay,
    pr.overtime_pay,
    pr.gross_pay,
    pr.net_pay
FROM payroll_records pr
JOIN employees e ON pr.employee_id = e.id
WHERE pr.period_start = ? AND pr.period_end = ?
ORDER BY e.first_name;
```

## Key Formulas

### Half-Day Detection
```
IF hours_worked < 4 THEN
    half_day = 1
ELSE
    half_day = 0
END
```

### Basic Pay Calculation
```
basic_pay = (full_days × daily_rate) + (half_days × daily_rate × 0.5)
```

### Pro-Rata Calculation
```
pro_rata_rate = (daily_rate ÷ 8) × hours_worked
```

### Overtime Calculation
```
overtime_rate = (daily_rate ÷ 8) × overtime_multiplier
overtime_pay = overtime_hours × overtime_rate
```

### Gross Pay
```
gross_pay = basic_pay + overtime_pay
```

### Net Pay
```
net_pay = gross_pay - total_deductions
```

## System Integration Points

```
┌──────────────────────────────────────────────────────────────┐
│                    ATTENDANCE SYSTEM                         │
│  (Records time_in, time_out, detects half-days)              │
└────────────────────────┬─────────────────────────────────────┘
                         │
                         ↓
┌──────────────────────────────────────────────────────────────┐
│                  PAYROLL CALCULATOR                          │
│  (Displays full_days, half_days, calculates basic pay)       │
└────────────────────────┬─────────────────────────────────────┘
                         │
                         ↓
┌──────────────────────────────────────────────────────────────┐
│                  PAYROLL PROCESSOR                           │
│  (Processes payroll with half-day deductions)                │
└────────────────────────┬─────────────────────────────────────┘
                         │
                         ↓
┌──────────────────────────────────────────────────────────────┐
│                   PAYROLL RECORDS                            │
│  (Stores detailed calculation for audit trail)               │
└──────────────────────────────────────────────────────────────┘
```

## Testing Checklist

- [ ] Half-day detected for < 4 hours
- [ ] Full day recorded for ≥ 4 hours
- [ ] Half-day rate = 50% of daily rate
- [ ] Basic pay calculated correctly with half-days
- [ ] Overtime calculated separately
- [ ] Gross pay = basic + overtime
- [ ] Deductions applied correctly
- [ ] Net pay = gross - deductions
- [ ] Payroll records saved with correct values
- [ ] Multiple half-days in period calculated correctly
- [ ] Pro-rata calculation works (if implemented)
- [ ] All departments (Office, Operations, Planters) work correctly
