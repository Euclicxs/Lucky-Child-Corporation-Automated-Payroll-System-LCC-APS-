# Half-Day System - Quick Reference Card

## Installation
```bash
1. Open: http://localhost/Lucky%20Child/new%20payroll/add_half_day_support.php
2. Verify columns added to attendance table
3. Start using the system
```

## Key Thresholds
| Metric | Value |
|--------|-------|
| Half-Day Threshold | < 4 hours |
| Full Day Threshold | ≥ 4 hours |
| Half-Day Deduction | 50% of daily rate |
| Standard Work Hours | 8 hours/day |

## Daily Rates by Department
| Department | Full Day | Half Day | Hourly |
|------------|----------|----------|--------|
| Office | ₱510 | ₱255 | ₱63.75 |
| Operations (with Op) | ₱250 | ₱125 | ₱31.25 |
| Operations (no Op) | ₱300 | ₱150 | ₱37.50 |
| Planters | Variable | 50% | Variable |

## Overtime Rates
| Department | Rate |
|------------|------|
| Office | ₱79.69/hr (₱510÷8×1.25) |
| Operations | (Daily Salary÷8)×1.5 |
| Planters | (Daily Wage÷8)×1.5 |

## Payroll Formula
```
Basic Pay = (Full Days × Daily Rate) + (Half Days × Daily Rate × 0.5)
Overtime Pay = Overtime Hours × Overtime Rate
Gross Pay = Basic Pay + Overtime Pay
Deductions = SSS + Pag-IBIG + PhilHealth
Net Pay = Gross Pay - Deductions
```

## Example Calculations

### Full Week (Office)
```
5 full days + 1 half day
= (5 × ₱510) + (1 × ₱255)
= ₱2,550 + ₱255
= ₱2,805
```

### Mixed Week (Office)
```
4 full days + 2 half days + 2 overtime hours
Basic = (4 × ₱510) + (2 × ₱255) = ₱2,550
Overtime = 2 × ₱79.69 = ₱159.38
Gross = ₱2,709.38
```

### Pro-Rata (2.5 hours)
```
Hourly Rate = ₱510 ÷ 8 = ₱63.75
Pay = ₱63.75 × 2.5 = ₱159.38
```

## Database Columns
```sql
attendance.half_day          -- TINYINT(1) [0=full, 1=half]
attendance.hours_worked      -- DECIMAL(5,2) [actual hours]
payroll_records.half_days    -- INT [count of half-days]
payroll_records.days_worked  -- DECIMAL(5,2) [total days]
```

## Helper Functions
```php
calculateHalfDay($timeIn, $timeOut)
  → ['is_half_day' => bool, 'hours_worked' => float]

calculateHalfDayRate($dailyRate)
  → float (50% of daily rate)

calculateProRataRate($dailyRate, $hoursWorked)
  → float (pro-rata rate)

calculateBasicPayWithHalfDays($dailyRate, $fullDays, $halfDays)
  → float (total basic pay)

getAttendanceSummary($pdo, $empId, $start, $end)
  → ['full_days' => int, 'half_days' => int, ...]
```

## Common Scenarios

### Scenario 1: Full Day
```
Time In:  08:00:00
Time Out: 17:00:00
Hours:    9 hours
Result:   Full day (₱510)
```

### Scenario 2: Half Day
```
Time In:  08:00:00
Time Out: 11:30:00
Hours:    3.5 hours
Result:   Half day (₱255)
```

### Scenario 3: Undertimed
```
Time In:  08:00:00
Time Out: 10:30:00
Hours:    2.5 hours
Result:   Pro-rata (₱159.38)
```

### Scenario 4: Overtime
```
Time In:  08:00:00
Time Out: 18:00:00
Hours:    10 hours
Result:   Full day (₱510) + 2 hrs OT (₱159.38)
```

## Payroll Calculator UI

### Office Department Columns
1. Employee
2. Full Days
3. Half Days
4. Daily Rate
5. Basic Pay
6. Overtime Hours
7. Overtime Rate
8. Overtime Pay
9. Gross Pay

### Calculation Rules Display
```
Full Day: ₱510 | Half Day (< 4 hrs): ₱255 (50% deduction)
Pro-rata: If undertimed, pay = (₱510 ÷ 8 hours) × actual hours worked
Gross Pay = (Full Days × ₱510) + (Half Days × ₱255) + Overtime
```

## Files Reference

| File | Purpose |
|------|---------|
| `includes/payroll_helpers.php` | Helper functions |
| `add_half_day_support.php` | Migration script |
| `admin/attendance.php` | Attendance recording (modified) |
| `admin/payroll_calculator.php` | Payroll UI (modified) |
| `admin/process_payroll.php` | Payroll processing (modified) |
| `HALF_DAY_SYSTEM.md` | Detailed documentation |
| `SETUP_HALF_DAY.md` | Setup guide |
| `PAYROLL_CALCULATION_FLOW.md` | Flow diagrams |

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Half-day not detected | Check time_in/time_out format (HH:MM:SS) |
| Wrong calculation | Verify full_days and half_days in payroll_calculator |
| Missing columns | Run migration: add_half_day_support.php |
| Payroll not saving | Check database permissions |
| Overtime wrong | Verify overtime_hours in attendance table |

## SQL Queries

### Get Half-Day Summary
```sql
SELECT 
    SUM(CASE WHEN half_day = 0 THEN 1 ELSE 0 END) as full_days,
    SUM(CASE WHEN half_day = 1 THEN 1 ELSE 0 END) as half_days
FROM attendance
WHERE employee_id = ? AND date BETWEEN ? AND ?;
```

### Calculate Basic Pay
```sql
SELECT 
    (SUM(CASE WHEN half_day = 0 THEN 1 ELSE 0 END) * 510) +
    (SUM(CASE WHEN half_day = 1 THEN 1 ELSE 0 END) * 255) as basic_pay
FROM attendance
WHERE employee_id = ? AND date BETWEEN ? AND ?;
```

### Get Payroll Details
```sql
SELECT * FROM payroll_records
WHERE employee_id = ? AND period_start = ? AND period_end = ?;
```

## Key Points to Remember

✓ Half-day = less than 4 hours of work
✓ Half-day rate = 50% of daily rate
✓ Pro-rata = hourly rate × actual hours
✓ Overtime calculated separately
✓ System auto-detects half-days
✓ Works with all departments
✓ Maintains audit trail
✓ Backward compatible

## Support Resources

- **Setup**: SETUP_HALF_DAY.md
- **Details**: HALF_DAY_SYSTEM.md
- **Flow**: PAYROLL_CALCULATION_FLOW.md
- **Code**: includes/payroll_helpers.php
- **Migration**: add_half_day_support.php

## Contact

For issues or questions:
1. Check the documentation files
2. Review payroll_records table for calculation details
3. Check attendance table for half_day and hours_worked values
4. Review browser console for errors
