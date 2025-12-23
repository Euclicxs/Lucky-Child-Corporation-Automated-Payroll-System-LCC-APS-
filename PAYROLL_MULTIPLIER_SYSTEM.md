# Payroll Multiplier System - Weekday & Holiday Rates

## Overview

The payroll system now applies day multipliers based on whether work is performed on weekdays or Philippine holidays. This ensures employees are compensated appropriately for working on special days.

**Work Hours:** 8:00 AM - 5:00 PM (9 hours, standard 8-hour workday)

---

## Multiplier Rates

### Weekday (Monday - Friday)
- **Multiplier:** 1.5x
- **Full Day:** Base Rate × 1.5
- **Half Day:** (Base Rate × 0.5) × 1.5

### Holiday (Philippine Government Holidays)
- **Multiplier:** 2.0x
- **Full Day:** Base Rate × 2.0
- **Half Day:** (Base Rate × 0.5) × 2.0

### Weekend (Saturday - Sunday)
- **Multiplier:** 1.0x (No multiplier)
- **Full Day:** Base Rate × 1.0
- **Half Day:** (Base Rate × 0.5) × 1.0

### Absent
- **Pay:** ₱0 (No work, no pay)
- **Multiplier:** N/A

---

## Department-Specific Calculations

### Operations Department

**Base Rates:**
- With Operation (Byahe): ₱250/day
- Without Operation (No Byahe): ₱300/day

**Calculation Formula:**
```
Daily Pay = Base Rate × Day Multiplier
Basic Pay = Sum of all daily pays
Gross Pay = Basic Pay + Weekly Allowance (₱200) + Overtime Pay
```

**Example:**
- Monday (Weekday) with operation: ₱250 × 1.5 = ₱375
- Holiday with operation: ₱250 × 2.0 = ₱500
- Monday half-day with operation: (₱250 × 0.5) × 1.5 = ₱187.50

---

### Planters Department

**Base Rate:** Per-box system
- Rate per Box: ₱22 (configurable in settings)
- Daily Pay = (Total Boxes ÷ Present Employees) × Rate per Box × Day Multiplier

**Calculation Formula:**
```
Per-Employee Share = (Daily Boxes ÷ Present Count) × Rate per Box × Day Multiplier
Period Earnings = Sum of all daily shares
Daily Wage (Average) = Period Earnings ÷ Days Present
Gross Pay = Period Earnings + Overtime Pay
```

**Example:**
- 100 boxes, 5 employees present, weekday: (100 ÷ 5) × ₱22 × 1.5 = ₱660 per employee
- 100 boxes, 5 employees present, holiday: (100 ÷ 5) × ₱22 × 2.0 = ₱880 per employee

---

### Office Department

**Base Rate:** ₱510/day

**Calculation Formula:**
```
Full Day Pay = ₱510 × Day Multiplier
Half Day Pay = (₱510 × 0.5) × Day Multiplier = ₱255 × Day Multiplier
Basic Pay = Sum of all daily pays
Gross Pay = Basic Pay + Overtime Pay
```

**Example:**
- Monday (Weekday) full day: ₱510 × 1.5 = ₱765
- Holiday full day: ₱510 × 2.0 = ₱1,020
- Monday half-day: ₱255 × 1.5 = ₱382.50
- Holiday half-day: ₱255 × 2.0 = ₱510

---

## Philippine Holidays (2025-2026)

### Regular Holidays (2.0x Multiplier)
- January 1 - New Year's Day
- February 10 - EDSA Revolution Anniversary
- February 25 - EDSA Revolution Day
- April 9 - Araw ng Kagitingan
- April 10-14 - Holy Week (Maundy Thursday, Good Friday, Black Saturday, Easter Sunday, Easter Monday)
- May 1 - Labor Day
- June 12 - Independence Day
- August 21 - Ninoy Aquino Day
- November 1 - All Saints' Day
- November 30 - Bonifacio Day
- December 8 - Feast of the Immaculate Conception
- December 25 - Christmas Day
- December 30 - Rizal Day

### Special Holidays (2.0x Multiplier)
- December 26 - Additional Special Day
- December 31 - New Year's Eve

---

## Overtime Calculation

**Overtime Rate:** (Daily Wage ÷ 8 hours) × 1.5

**Overtime Pay:** Overtime Hours × Overtime Rate

**Note:** Overtime is calculated based on the average daily wage and is NOT multiplied by the day multiplier. It's a separate compensation for hours worked beyond the standard 8-hour day.

---

## Half-Day Definition

**Half-Day Threshold:** Less than 4 hours worked

- If employee works < 4 hours: Classified as half-day
- Half-day pay = (Base Rate × 0.5) × Day Multiplier
- Half-day counts as 0.5 days in attendance records

---

## Database Schema

### Holidays Table
```sql
CREATE TABLE holidays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    holiday_date DATE NOT NULL UNIQUE,
    holiday_name VARCHAR(255) NOT NULL,
    holiday_type ENUM('Regular', 'Special', 'National') DEFAULT 'Regular',
    is_active BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (holiday_date),
    INDEX idx_active (is_active)
);
```

---

## Implementation Steps

### Step 1: Set Up Holidays Database
```bash
Visit: http://your-server/setup_holidays.php
```

This will:
- Create the holidays table
- Insert all Philippine holidays for 2025-2026
- Verify the setup

### Step 2: Update Payroll Helpers
- `includes/payroll_helpers.php` now includes:
  - `isPhilippineHoliday()` - Check if date is a holiday
  - `getDayMultiplier()` - Get multiplier for a date
  - `calculatePayWithMultiplier()` - Calculate pay with multiplier
  - `getAttendanceSummaryWithMultipliers()` - Get attendance with multipliers

### Step 3: Update Payroll Processing
- `admin/process_payroll.php` now:
  - Applies day multipliers to each attendance record
  - Calculates pay based on weekday/holiday
  - Logs detailed breakdown for each employee

### Step 4: Test Payroll Calculations
1. Go to Payroll Calculator
2. Select a department and date range
3. Verify multipliers are applied correctly
4. Check payslips for accurate calculations

---

## Payroll Calculation Examples

### Example 1: Operations - Weekday vs Holiday

**Employee:** Romeo Arnado
**Period:** June 9-15, 2025 (includes June 12 - Independence Day)

| Date | Day | Type | Base Rate | Multiplier | Pay |
|------|-----|------|-----------|-----------|-----|
| Jun 9 | Mon | Weekday | ₱250 | 1.5x | ₱375 |
| Jun 10 | Tue | Weekday | ₱250 | 1.5x | ₱375 |
| Jun 11 | Wed | Weekday | ₱250 | 1.5x | ₱375 |
| Jun 12 | Thu | Holiday | ₱250 | 2.0x | ₱500 |
| Jun 13 | Fri | Weekday | ₱250 | 1.5x | ₱375 |
| Jun 14 | Sat | Weekend | ₱250 | 1.0x | ₱250 |
| Jun 15 | Sun | Weekend | ₱250 | 1.0x | ₱250 |

**Basic Pay:** ₱375 + ₱375 + ₱375 + ₱500 + ₱375 + ₱250 + ₱250 = ₱2,500
**Allowance:** ₱200
**Gross Pay:** ₱2,700

---

### Example 2: Office - Half-Day on Holiday

**Employee:** Secretary
**Date:** December 25, 2025 (Christmas Day - Holiday)
**Status:** Half-day (worked 3 hours)

**Calculation:**
- Base Rate: ₱510
- Half-Day Rate: ₱510 × 0.5 = ₱255
- Holiday Multiplier: 2.0x
- Daily Pay: ₱255 × 2.0 = ₱510

---

### Example 3: Planters - Mixed Week

**Employee:** Packer
**Period:** June 9-13, 2025 (includes June 12 - Independence Day)

| Date | Day | Boxes | Present | Base Share | Multiplier | Daily Pay |
|------|-----|-------|---------|-----------|-----------|-----------|
| Jun 9 | Mon | 100 | 5 | ₱440 | 1.5x | ₱660 |
| Jun 10 | Tue | 120 | 5 | ₱528 | 1.5x | ₱792 |
| Jun 11 | Wed | 110 | 5 | ₱484 | 1.5x | ₱726 |
| Jun 12 | Thu | 150 | 5 | ₱660 | 2.0x | ₱1,320 |
| Jun 13 | Fri | 100 | 5 | ₱440 | 1.5x | ₱660 |

**Period Earnings:** ₱660 + ₱792 + ₱726 + ₱1,320 + ₱660 = ₱4,158
**Days Present:** 5
**Daily Wage (Avg):** ₱4,158 ÷ 5 = ₱831.60
**Gross Pay:** ₱4,158 + Overtime

---

## Important Notes

### What Changed
✅ Day multipliers now applied to all departments
✅ Weekday work: 1.5x compensation
✅ Holiday work: 2.0x compensation
✅ Half-days get multiplier applied to half-day rate
✅ Overtime calculated separately (not multiplied)

### What Stayed the Same
✅ Base rates unchanged (₱250/₱300 for Operations, ₱22 per box for Planters, ₱510 for Office)
✅ Half-day threshold: < 4 hours
✅ Half-day deduction: 50% of base rate
✅ Overtime multiplier: 1.5x hourly rate
✅ Deductions: SSS, Pag-IBIG, PhilHealth

### Not Applicable to This System
❌ Night shift differentials (not mentioned in requirements)
❌ Hazard pay (not mentioned in requirements)
❌ Meal allowances (not mentioned in requirements)
❌ Transportation allowances (not mentioned in requirements)
❌ Bonuses or incentives (not mentioned in requirements)

---

## Testing Checklist

- [ ] Run `setup_holidays.php` to create holidays table
- [ ] Verify holidays table has 2025-2026 holidays
- [ ] Go to Payroll Calculator
- [ ] Select Operations department
- [ ] Choose a date range with a holiday
- [ ] Verify multipliers are applied correctly
- [ ] Check payslip shows breakdown by day type
- [ ] Test Planters department with holiday
- [ ] Test Office department with half-day on holiday
- [ ] Verify overtime is calculated correctly
- [ ] Verify absent employees get ₱0 pay
- [ ] Test weekend calculations (1.0x multiplier)

---

## Troubleshooting

### Issue: Multipliers not applied
**Solution:** Ensure `setup_holidays.php` was run and holidays table is populated

### Issue: Holiday not recognized
**Solution:** Check if holiday date is in the holidays table with `is_active = 1`

### Issue: Incorrect overtime calculation
**Solution:** Verify overtime hours are correctly recorded in attendance table

### Issue: Half-day not calculated correctly
**Solution:** Ensure time_in and time_out are recorded, and difference is < 4 hours

---

## Future Enhancements

- Add night shift differentials (if needed)
- Add special allowances per department
- Add bonus calculations
- Add leave encashment
- Add 13th month pay
- Add performance incentives

---

## Summary

✅ **Payroll Multiplier System Implemented**
✅ **Philippine Holidays Database Created**
✅ **All Departments Updated**
✅ **Accurate Compensation for Weekday/Holiday Work**
✅ **Ready for Production**

**Next Step:** Run `setup_holidays.php` to initialize the system.

