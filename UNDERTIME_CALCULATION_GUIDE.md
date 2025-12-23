# Undertime Calculation System

## Overview
Undertime is now properly calculated based on actual hours worked. The system applies pro-rata deductions when employees work less than the standard 8-hour workday.

## Calculation Formula

### Hourly Rate Calculation
```
Hourly Rate = Daily Rate ÷ 8 hours
```

### Pro-Rata Pay (Undertime)
```
Pay for Day = (Daily Rate ÷ 8) × Hours Worked
```

### Example Calculations

#### Example 1: Office Employee (Daily Rate: ₱510)
- **Scenario**: Employee works 6 hours on a regular weekday
- **Hourly Rate**: ₱510 ÷ 8 = ₱63.75/hour
- **Pro-Rata Pay**: ₱63.75 × 6 hours = ₱382.50
- **Undertime Deduction**: ₱63.75 × 2 hours = ₱127.50
- **With 1.5x Weekday Multiplier**: ₱382.50 × 1.5 = ₱573.75

#### Example 2: Operations Employee (Daily Rate: ₱250 with operation)
- **Scenario**: Employee works 5 hours on a holiday
- **Hourly Rate**: ₱250 ÷ 8 = ₱31.25/hour
- **Pro-Rata Pay**: ₱31.25 × 5 hours = ₱156.25
- **Undertime Deduction**: ₱31.25 × 3 hours = ₱93.75
- **With 2.0x Holiday Multiplier**: ₱156.25 × 2.0 = ₱312.50

## Attendance Classification

| Hours Worked | Classification | Calculation |
|---|---|---|
| < 4 hours | Half-Day | 50% of daily rate × multiplier |
| 4-8 hours | Undertime | Pro-rata (hourly rate × hours worked) × multiplier |
| ≥ 8 hours | Full Day | Daily rate × multiplier |

## Implementation Details

### Functions Updated

1. **`calculateProRataRate($dailyRate, $hoursWorked, $standardHours = 8)`**
   - Calculates pro-rata pay based on actual hours worked
   - Formula: (Daily Rate ÷ Standard Hours) × Hours Worked

2. **`calculateUndertimeDeduction($dailyRate, $hoursWorked, $standardHours = 8)`**
   - Returns undertime hours, deduction amount, and pay for day
   - Only applies when 4 ≤ hours worked < 8

3. **`calculatePayWithMultiplier($baseRate, $multiplier, $isHalfDay, $hoursWorked, $standardHours)`**
   - Enhanced to accept actual hours worked
   - Automatically classifies as half-day, undertime, or full-day
   - Applies day multiplier (1.5x weekday, 2.0x holiday)
   - Returns detailed calculation breakdown

### Payroll Processing

All three departments now use undertime calculation:

- **Operations**: Uses actual hours_worked from attendance records
- **Office**: Uses actual hours_worked from attendance records  
- **Planters**: Uses daily box distribution with multipliers (no undertime as they're paid per box)

## Database Requirements

The `attendance` table must have:
- `hours_worked` column (DECIMAL or FLOAT) - stores actual hours worked
- `half_day` column (BOOLEAN) - auto-set based on hours_worked < 4

## Payroll Calculation Flow

```
For each attendance record:
1. Get hours_worked from attendance table
2. Get day multiplier (1.5x weekday, 2.0x holiday)
3. Classify attendance:
   - If hours < 4 → Half-day (50% of daily rate)
   - If 4 ≤ hours < 8 → Undertime (pro-rata calculation)
   - If hours ≥ 8 → Full day (100% of daily rate)
4. Apply day multiplier to classified rate
5. Sum all daily pays for basic pay
6. Add overtime pay (if any)
7. Deduct SSS, Pag-IBIG, PhilHealth
8. Calculate net pay
```

## Example Payroll Period (Office Department)

**Employee**: John Doe | **Daily Rate**: ₱510

| Date | Day Type | Hours | Classification | Calculation | Pay |
|---|---|---|---|---|---|
| 2025-01-06 | Weekday | 8 | Full Day | ₱510 × 1.5 | ₱765.00 |
| 2025-01-07 | Weekday | 6 | Undertime | (₱510÷8)×6 × 1.5 | ₱573.75 |
| 2025-01-08 | Holiday | 8 | Full Day | ₱510 × 2.0 | ₱1,020.00 |
| 2025-01-09 | Weekday | 3 | Half-Day | (₱510×0.5) × 1.5 | ₱382.50 |
| 2025-01-10 | Weekday | 7 | Undertime | (₱510÷8)×7 × 1.5 | ₱669.38 |
| | | | **Basic Pay** | | **₱3,410.63** |
| | | | **Overtime** (2 hrs) | ₱95.63 × 2 | **₱191.25** |
| | | | **Gross Pay** | | **₱3,601.88** |

## Notes

- Undertime deductions are automatic based on `hours_worked` field
- Half-day threshold remains < 4 hours
- Multipliers apply to all classifications (half-day, undertime, full-day)
- Overtime is calculated separately at 1.5x hourly rate
- All calculations are rounded to 2 decimal places
