# Reset Attendance to Absent - Instructions

## Option 1: Using phpMyAdmin (Easiest)

1. Open phpMyAdmin in your browser: `http://localhost/phpmyadmin`
2. Select your database
3. Click on the `attendance` table
4. Click the "SQL" tab
5. Copy and paste this SQL command:

```sql
DELETE FROM attendance WHERE date = CURDATE();
```

6. Click "Go" to execute

This will delete all attendance records for today, making all employees appear as absent.

## Option 2: Using the Reset Script

1. Open your browser and navigate to:
```
http://localhost/Lucky%20Child/new%20payroll/reset_attendance_to_absent.php
```

2. The script will delete all attendance records for today and show a success message

## Option 3: Manual Database Query

If you have direct database access, run this query:

```sql
DELETE FROM attendance WHERE date = '2025-12-21';
```

Replace `2025-12-21` with today's date if different.

## What This Does

- Deletes all attendance records for today
- All employees will show as "Absent" in the attendance system
- Employees can scan their QR codes again to record new attendance

## Verify the Change

After running the reset, you can verify by checking:
- Admin Dashboard - attendance counts should show all employees as absent
- Attendance Calendar - today should show no attendance records
