# Payroll Calculation Flow - Visual Guide

## System Flow

```
ATTENDANCE RECORD
    ↓
CHECK DATE
    ├─ Is it a holiday? → YES → Multiplier = 2.0x
    ├─ Is it weekday (Mon-Fri)? → YES → Multiplier = 1.5x
    └─ Is it weekend? → YES → Multiplier = 1.0x
    ↓
CHECK ATTENDANCE STATUS
    ├─ Full Day → Pay = Base Rate × Multiplier
    ├─ Half Day (< 4 hrs) → Pay = (Base Rate × 0.5) × Multiplier
    └─ Absent → Pay = ₱0
    ↓
CALCULATE DAILY PAY
    ↓
SUM ALL DAILY PAYS = BASIC PAY
    ↓
ADD ALLOWANCES (Operations only: ₱200)
    ↓
CALCULATE OVERTIME
    Overtime Rate = (Daily Wage ÷ 8) × 1.5
    Overtime Pay = Overtime Hours × Overtime Rate
    ↓
GROSS PAY = BASIC PAY + ALLOWANCE + OVERTIME PAY
    ↓
DEDUCT TAXES & CONTRIBUTIONS
    - SSS
    - Pag-IBIG
    - PhilHealth
    ↓
NET PAY = GROSS PAY - TOTAL DEDUCTIONS
```

---

## Department Calculations

### Operations
```
FOR EACH DAY:
  Base Rate = ₱250 (with op) or ₱300 (no op)
  Day Multiplier = getDayMultiplier(date)
  Daily Pay = Base Rate × Day Multiplier
  
BASIC PAY = SUM(Daily Pay)
GROSS PAY = BASIC PAY + ₱200 (allowance) + OVERTIME
```

### Planters
```
FOR EACH DAY:
  Boxes = Daily boxes packed
  Present = Employees present
  Base Share = (Boxes ÷ Present) × ₱22
  Day Multiplier = getDayMultiplier(date)
  Daily Pay = Base Share × Day Multiplier
  
BASIC PAY = SUM(Daily Pay)
GROSS PAY = BASIC PAY + OVERTIME
```

### Office
```
FOR EACH DAY:
  IF Half Day:
    Base Rate = ₱255
  ELSE:
    Base Rate = ₱510
  Day Multiplier = getDayMultiplier(date)
  Daily Pay = Base Rate × Day Multiplier
  
BASIC PAY = SUM(Daily Pay)
GROSS PAY = BASIC PAY + OVERTIME
```

---

## Multiplier Decision Tree

```
Is Date a Holiday?
├─ YES → Multiplier = 2.0x
└─ NO → Check Day of Week
        ├─ Monday-Friday → Multiplier = 1.5x
        └─ Saturday-Sunday → Multiplier = 1.0x
```

---

## Half-Day Logic

```
IF time_out - time_in < 4 hours:
  Half Day = TRUE
  Pay = (Base Rate × 0.5) × Multiplier
ELSE:
  Half Day = FALSE
  Pay = Base Rate × Multiplier
```

---

## Overtime Logic

```
IF Overtime Hours > 0:
  Overtime Rate = (Daily Wage ÷ 8) × 1.5
  Overtime Pay = Overtime Hours × Overtime Rate
ELSE:
  Overtime Pay = ₱0
```

---

## Example: Office Employee on Holiday Half-Day

```
Date: December 25, 2025 (Christmas - Holiday)
Status: Half-day (worked 3 hours)
Base Rate: ₱510

STEP 1: Check if Holiday
  → YES, December 25 is Christmas
  → Multiplier = 2.0x

STEP 2: Check if Half-Day
  → YES, worked 3 hours (< 4 hours)
  → Half-Day Rate = ₱510 × 0.5 = ₱255

STEP 3: Apply Multiplier
  → Daily Pay = ₱255 × 2.0 = ₱510

RESULT: Employee gets ₱510 for half-day on holiday
```

---

## Example: Planters on Weekday

```
Date: June 9, 2025 (Monday - Weekday)
Boxes: 100
Present Employees: 5
Rate per Box: ₱22

STEP 1: Check if Holiday
  → NO, June 9 is not a holiday
  → Check Day of Week

STEP 2: Check Day of Week
  → Monday (Weekday)
  → Multiplier = 1.5x

STEP 3: Calculate Base Share
  → Base Share = (100 ÷ 5) × ₱22 = ₱440

STEP 4: Apply Multiplier
  → Daily Pay = ₱440 × 1.5 = ₱660

RESULT: Each employee gets ₱660 for the day
```

---

## Example: Operations on Holiday

```
Date: June 12, 2025 (Thursday - Independence Day Holiday)
Status: Full day with operation
Base Rate: ₱250

STEP 1: Check if Holiday
  → YES, June 12 is Independence Day
  → Multiplier = 2.0x

STEP 2: Check Attendance
  → Full day (time_in and time_out recorded)
  → No multiplier to base rate

STEP 3: Apply Multiplier
  → Daily Pay = ₱250 × 2.0 = ₱500

RESULT: Employee gets ₱500 for full day on holiday
```

---

## Database Queries

### Check if Date is Holiday
```sql
SELECT * FROM holidays 
WHERE holiday_date = '2025-12-25' 
AND is_active = 1;
```

### Get All Active Holidays
```sql
SELECT holiday_date, holiday_name, holiday_type 
FROM holidays 
WHERE is_active = 1 
ORDER BY holiday_date;
```

### Get Attendance for Payroll Period
```sql
SELECT date, half_day, time_in, time_out 
FROM attendance 
WHERE employee_id = ? 
AND date BETWEEN ? AND ?
ORDER BY date;
```

---

## Key Formulas

| Scenario | Formula |
|----------|---------|
| Weekday Full Day | Base Rate × 1.5 |
| Holiday Full Day | Base Rate × 2.0 |
| Weekend Full Day | Base Rate × 1.0 |
| Weekday Half Day | (Base Rate × 0.5) × 1.5 |
| Holiday Half Day | (Base Rate × 0.5) × 2.0 |
| Weekend Half Day | (Base Rate × 0.5) × 1.0 |
| Overtime Rate | (Daily Wage ÷ 8) × 1.5 |
| Overtime Pay | Overtime Hours × Overtime Rate |
| Gross Pay | Basic Pay + Allowance + Overtime |
| Net Pay | Gross Pay - Deductions |

---

## Summary

✅ Multipliers applied based on date
✅ Weekday = 1.5x, Holiday = 2.0x, Weekend = 1.0x
✅ Half-days get multiplier applied to half-day rate
✅ Overtime calculated separately
✅ All departments supported
✅ Accurate compensation for all scenarios

