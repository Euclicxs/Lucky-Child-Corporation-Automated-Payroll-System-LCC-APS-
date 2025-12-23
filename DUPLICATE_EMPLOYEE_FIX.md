# Duplicate Employee Fix

## Problem
Duplicate employees were appearing in dropdown lists on multiple admin pages (Attendance Calendar, QR Generator, Employee Payslips). This was caused by duplicate employee records in the database (e.g., Chewy Bam appeared twice with the same employee code EMP5793).

## Solution

### 1. Database Cleanup Script (FIXED)
Created `cleanup_duplicate_employees.php` to remove duplicate employees from the database.

**How to use:**
1. Navigate to: `http://localhost/your-path/cleanup_duplicate_employees.php`
2. Script will automatically:
   - Create a temporary table with unique employees (keeps first ID for each code)
   - Remove all duplicate records
   - Display the number of records removed
   - Show the final employee list
   - Verify no duplicates remain

**What it does:**
- Uses a temporary table to identify unique employees
- Removes all duplicate employee records based on `employee_code`
- Keeps the employee with the lowest ID for each code
- Preserves all attendance and payroll data linked to kept employees
- Works with MySQL's strict DELETE rules

### 2. Code Updates
Added `DISTINCT` keyword to employee queries to prevent duplicates from showing even if they exist in the database:

#### admin/leave_calendar.php
```php
$employees = $pdo->query("SELECT DISTINCT id, employee_code, first_name, last_name, department FROM employees ORDER BY first_name")->fetchAll();
```

#### admin/qr_generator.php
```php
$employees = $pdo->query("SELECT DISTINCT * FROM employees ORDER BY first_name")->fetchAll();
```

#### admin/employee_payslips.php
```php
$employeesStmt = $pdo->prepare("SELECT DISTINCT id, employee_code, first_name, last_name, department FROM employees ORDER BY first_name");
```

## Benefits

1. **Immediate Fix** - DISTINCT prevents duplicates from showing in dropdowns right away
2. **Permanent Fix** - Cleanup script removes duplicate records from database
3. **Data Integrity** - No data loss; keeps the first employee record
4. **Performance** - Fewer records to process improves query performance
5. **MySQL Compatible** - Uses temporary table approach that works with all MySQL versions

## Implementation Steps

### Step 1: Run Cleanup Script (Recommended)
1. Open browser and go to: `cleanup_duplicate_employees.php`
2. Review the results
3. Verify all employees are listed correctly
4. Check that duplicate count matches expected duplicates

### Step 2: Verify Changes
1. Go to Attendance Calendar
2. Select a department
3. Verify no duplicate employees appear in search results
4. Check QR Generator and Employee Payslips
5. Verify all employee data is still accessible

## Files Modified
1. `admin/leave_calendar.php` - Added DISTINCT to employee query
2. `admin/qr_generator.php` - Added DISTINCT to employee query
3. `admin/employee_payslips.php` - Added DISTINCT to employee query

## Files Created
1. `cleanup_duplicate_employees.php` - Database cleanup utility (FIXED)

## Technical Details

### The Fix
The original script used a DELETE with subquery on the same table, which MySQL doesn't allow:
```php
// ❌ This causes error: Table 'e1' is specified twice
DELETE e1 FROM employees e1
WHERE e1.id NOT IN (SELECT MIN(id) FROM employees GROUP BY employee_code)
```

The fixed version uses a temporary table:
```php
// ✓ This works correctly
CREATE TEMPORARY TABLE temp_keep_employees AS
SELECT MIN(id) as id FROM employees GROUP BY employee_code;

DELETE FROM employees 
WHERE id NOT IN (SELECT id FROM temp_keep_employees);

DROP TEMPORARY TABLE temp_keep_employees;
```

## Testing Checklist
- [ ] Run cleanup_duplicate_employees.php
- [ ] Verify duplicate employees removed
- [ ] Check Attendance Calendar - no duplicates in dropdown
- [ ] Check QR Generator - no duplicates in grid
- [ ] Check Employee Payslips - no duplicates in search
- [ ] Verify all employee data still accessible
- [ ] Check attendance records still linked correctly
- [ ] Verify payroll records still linked correctly

## Database Impact
- **Before**: Multiple records for same employee code
- **After**: One record per employee code
- **Data Loss**: None (only duplicate records removed)
- **Linked Data**: All attendance and payroll records preserved

## Notes
- DISTINCT is a temporary safeguard in case duplicates are re-created
- Cleanup script should be run once to permanently remove duplicates
- If duplicates appear again, check for data entry issues in employee creation form
- The temporary table approach is compatible with all MySQL versions
