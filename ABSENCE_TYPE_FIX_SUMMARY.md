# Absence Type Display Fix - Complete Solution

## Problem Identified
The absence types were not displaying correctly on both employee and admin dashboards. Only "Sick Leave" and "Other" were showing, while other types (Medical Appointment, Personal Matter, Bereavement Leave, etc.) were not appearing.

### Root Causes
1. **Form Option Values Mismatch**: The form had mismatched value attributes
   - Example: `<option value="Sick Leave">Sick Leave (Medical/Health)</option>` stored "Sick Leave" but displayed "Sick Leave (Medical/Health)"
   - Example: `<option value="Bereavement">Bereavement Leave</option>` stored "Bereavement" but displayed "Bereavement Leave"

2. **Database Schema Limitation**: The `leave_requests` table used ENUM type with only old values:
   ```sql
   leave_type ENUM('Sick Leave', 'Vacation', 'Personal', 'Emergency', 'Other')
   ```
   This prevented storing new absence type values like "Medical Appointment", "Family Emergency", etc.

3. **Old Database Values**: Existing records in the database still contained old values that didn't match the new form options.

## Solutions Implemented

### 1. Fixed Form Option Values (employee/dashboard.php)
Updated all form options to use the correct values that match what should be displayed:

```php
<option value="Sick Leave (Medical/Health)">Sick Leave (Medical/Health)</option>
<option value="Medical Appointment">Medical Appointment</option>
<option value="Family Emergency">Family Emergency</option>
<option value="Personal Matter">Personal Matter</option>
<option value="Bereavement Leave">Bereavement Leave</option>
<option value="Scheduled Day Off">Scheduled Day Off</option>
<option value="Other">Other (Please specify in reason)</option>
```

### 2. Updated Database Schema (setup_database.php)
Changed the `leave_type` column from ENUM to VARCHAR(100) to support unlimited absence types:

```php
// Before:
leave_type ENUM('Sick Leave', 'Vacation', 'Personal', 'Emergency', 'Other') NOT NULL

// After:
leave_type VARCHAR(100) NOT NULL
```

Added automatic conversion for existing databases:
```php
ALTER TABLE leave_requests MODIFY leave_type VARCHAR(100) NOT NULL
```

### 3. Enhanced Migration Script (migrate_absence_types.php)
Updated the migration script to:
- Automatically convert the column from ENUM to VARCHAR
- Map old values to new values:
  - 'Sick Leave' → 'Sick Leave (Medical/Health)'
  - 'Vacation' → 'Scheduled Day Off'
  - 'Personal' → 'Personal Matter'
  - 'Emergency' → 'Family Emergency'
  - 'Bereavement' → 'Bereavement Leave'
- Display current and expected absence types for verification

## How to Apply the Fix

### Step 1: Run Setup Script
Visit `setup_database.php` in your browser to:
- Convert the `leave_type` column from ENUM to VARCHAR
- Prepare the database for new absence types

### Step 2: Run Migration Script
Visit `migrate_absence_types.php` in your browser to:
- Convert all existing old absence type values to new values
- Verify the migration was successful

### Step 3: Verify
- Log in as an employee
- Submit a new absence request and select different absence types
- Check that all 7 types display correctly:
  1. Sick Leave (Medical/Health)
  2. Medical Appointment
  3. Family Emergency
  4. Personal Matter
  5. Bereavement Leave
  6. Scheduled Day Off
  7. Other

- Check admin dashboard to verify absence types display correctly in the table and modal

## Files Modified
1. `employee/dashboard.php` - Fixed form option values
2. `setup_database.php` - Changed ENUM to VARCHAR and added conversion logic
3. `migrate_absence_types.php` - Enhanced migration script with better reporting

## Display Logic (No Changes Needed)
The display logic in both dashboards is correct and requires no changes:
- Employee dashboard: `<?= htmlspecialchars($leave['leave_type']) ?>`
- Admin dashboard: `<?= htmlspecialchars($leave['leave_type']) ?>`

These simply display whatever value is stored in the database, which will now be the correct new values after migration.

## Testing Checklist
- [ ] Run setup_database.php
- [ ] Run migrate_absence_types.php
- [ ] Create new absence request with each type
- [ ] Verify all types display in employee dashboard table
- [ ] Verify all types display in admin dashboard table
- [ ] Verify all types display in admin modal
- [ ] Verify notification bell shows correct absence type
