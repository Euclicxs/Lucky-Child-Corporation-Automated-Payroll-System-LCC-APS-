# Payroll Multiplier System - Quick Start Guide

## What's New?

Your payroll system now applies **day multipliers** based on when work is performed:

- **Weekday (Mon-Fri):** 1.5x pay
- **Holiday:** 2.0x pay
- **Weekend (Sat-Sun):** 1.0x pay (no multiplier)
- **Absent:** ₱0 (no work, no pay)

---

## Setup (One-Time)

### Step 1: Initialize Holidays Database
Visit: `http://your-server/setup_holidays.php`

This creates the holidays table and loads all Philippine holidays for 2025-2026.

### Step 2: Verify Setup
- Check that holidays table is created
- Verify 2025-2026 holidays are loaded
- Ready to use!

---

## How It Works

### Operations Department

**Base Rates:**
- With Operation: ₱250/day
- No Operation: ₱300/day

**Examples:**
| Scenario | Calculation | Pay |
|----------|-------------|-----|
| Monday with op | ₱250 × 1.5 | ₱375 |
| Holiday with op | ₱250 × 2.0 | ₱500 |
| Half-day Monday | (₱250 × 0.5) × 1.5 | ₱187.50 |
| Half-day Holiday | (₱250 × 0.5) × 2.0 | ₱250 |

---

### Planters Department

**Base Rate:** Per-box system (₱22/box default)

**Examples:**
| Scenario | Calculation | Pay per Employee |
|----------|-------------|------------------|
| 100 boxes, 5 present, Monday | (100÷5) × ₱22 × 1.5 | ₱660 |
| 100 boxes, 5 present, Holiday | (100÷5) × ₱22 × 2.0 | ₱880 |

---

### Office Department

**Base Rate:** ₱510/day

**Examples:**
| Scenario | Calculation | Pay |
|----------|-------------|-----|
| Monday full day | ₱510 × 1.5 | ₱765 |
| Holiday full day | ₱510 × 2.0 | ₱1,020 |
| Half-day Monday | ₱255 × 1.5 | ₱382.50 |
| Half-day Holiday | ₱255 × 2.0 | ₱510 |

---

## Philippine Holidays (2025-2026)

**Key Holidays:**
- Jan 1 - New Year's Day
- Feb 10, 25 - EDSA Revolution
- Apr 9-14 - Holy Week
- May 1 - Labor Day
- Jun 12 - Independence Day
- Aug 21 - Ninoy Aquino Day
- Nov 1, 30 - All Saints', Bonifacio Day
- Dec 8, 25, 30 - Christmas, Rizal Day

All holidays get **2.0x multiplier**.

---

## Using the Payroll Calculator

### Step 1: Select Department & Date
1. Go to **Payroll Calculator**
2. Choose department (Operations, Planters, or Office)
3. Select reference date

### Step 2: Review Calculation Rules
- Rules now show multiplier information
- Weekday: 1.5x
- Holiday: 2.0x
- Weekend: 1.0x

### Step 3: Enter Attendance Data
- For Operations: Days with/without operation
- For Planters: Daily box counts
- For Office: Full days and half days

### Step 4: Calculate & Process
- Click "Calculate & Process Payroll"
- System applies multipliers automatically
- Payroll is saved to database

### Step 5: View Payslips
- Go to **Payroll** section
- View employee payslips
- See breakdown by day type

---

## Key Points

✅ **Multipliers applied automatically** - No manual calculation needed
✅ **Weekday work pays 1.5x** - Monday-Friday
✅ **Holiday work pays 2.0x** - Government holidays
✅ **Half-days get multiplier** - (Base × 0.5) × multiplier
✅ **Absent = ₱0** - No work, no pay
✅ **Overtime separate** - Calculated on average daily wage
✅ **All departments updated** - Operations, Planters, Office

---

## Common Questions

**Q: Do weekends get multiplier?**
A: No, weekends (Sat-Sun) are 1.0x (no multiplier).

**Q: What about half-days on holidays?**
A: Half-day on holiday = (Base × 0.5) × 2.0

**Q: Is overtime multiplied?**
A: No, overtime is calculated separately at 1.5x hourly rate.

**Q: What if employee is absent?**
A: Absent = ₱0 (no work, no pay).

**Q: Can I add more holidays?**
A: Yes, go to database and add to holidays table.

**Q: What if a holiday falls on weekend?**
A: Holiday multiplier (2.0x) takes precedence.

---

## Troubleshooting

**Issue:** Multipliers not showing in payroll
- **Fix:** Run `setup_holidays.php` first

**Issue:** Holiday not recognized
- **Fix:** Check holidays table has the date with `is_active = 1`

**Issue:** Incorrect calculation
- **Fix:** Verify attendance records have correct dates and times

**Issue:** Half-day not calculated
- **Fix:** Ensure time_in and time_out are recorded (< 4 hours = half-day)

---

## Files Modified

- ✅ `includes/payroll_helpers.php` - Added multiplier functions
- ✅ `admin/process_payroll.php` - Apply multipliers to calculations
- ✅ `admin/payroll_calculator.php` - Updated UI with multiplier info
- ✅ `setup_holidays.php` - New file for holidays setup

---

## Next Steps

1. Run `setup_holidays.php`
2. Go to Payroll Calculator
3. Test with a date range including a holiday
4. Verify calculations are correct
5. Process payroll as usual

---

## Summary

Your payroll system now accurately compensates employees for:
- **Weekday work:** 1.5x base rate
- **Holiday work:** 2.0x base rate
- **Weekend work:** 1.0x base rate
- **Half-days:** Multiplier applied to half-day rate
- **Absences:** ₱0 (no work, no pay)

**Ready to use!** 🎉

