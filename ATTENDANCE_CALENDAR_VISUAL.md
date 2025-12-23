# Attendance Calendar - Visual Guide

## Calendar Layout

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                         ATTENDANCE CALENDAR                                 │
│                                                                             │
│  Employee: [John Doe - Select Employee ▼]                                 │
│                                                                             │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │ Statistics for January 2025                                         │   │
│  ├─────────────────────────────────────────────────────────────────────┤   │
│  │ Present: 18  │ Late: 2  │ Absent: 1  │ On Leave: 3  │ Half-Day: 2 │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
│                                                                             │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │ ◀ Previous    January 2025    Next ▶                               │   │
│  ├─────────────────────────────────────────────────────────────────────┤   │
│  │ Sun │ Mon │ Tue │ Wed │ Thu │ Fri │ Sat │                         │   │
│  ├─────┼─────┼─────┼─────┼─────┼─────┼─────┤                         │   │
│  │     │     │     │     │     │  1  │  2  │                         │   │
│  │     │     │     │     │     │ ✓   │     │                         │   │
│  │     │     │     │     │     │08:15│     │                         │   │
│  ├─────┼─────┼─────┼─────┼─────┼─────┼─────┤                         │   │
│  │  3  │  4  │  5  │  6  │  7  │  8  │  9  │                         │   │
│  │     │ ✓   │ 🕐  │ ✓   │ ✓   │ ⏳  │     │                         │   │
│  │     │08:10│08:45│08:00│08:05│3.5h │     │                         │   │
│  ├─────┼─────┼─────┼─────┼─────┼─────┼─────┤                         │   │
│  │ 10  │ 11  │ 12  │ 13  │ 14  │ 15  │ 16  │                         │   │
│  │ ✓   │ ✓   │ 📅  │ 📅  │ 📅  │ ✓   │ ✗   │                         │   │
│  │08:00│08:00│Sick │Sick │Sick │08:00│     │                         │   │
│  ├─────┼─────┼─────┼─────┼─────┼─────┼─────┤                         │   │
│  │ 17  │ 18  │ 19  │ 20  │ 21  │ 22  │ 23  │                         │   │
│  │ ✓   │ ✓   │ ✓   │ 🕐  │ ✓   │ ⏳  │     │                         │   │
│  │08:00│08:00│08:00│08:30│08:00│2.5h │     │                         │   │
│  └─────┴─────┴─────┴─────┴─────┴─────┴─────┘                         │   │
│                                                                             │
│  Legend:                                                                    │
│  ┌──────────────┐ ┌──────────────┐ ┌──────────────┐ ┌──────────────┐     │
│  │ ✓ Present    │ │ 🕐 Late      │ │ ✗ Absent     │ │ 📅 On Leave  │     │
│  │ (Green)      │ │ (Yellow)     │ │ (Red)        │ │ (Blue)       │     │
│  └──────────────┘ └──────────────┘ └──────────────┘ └──────────────┘     │
│  ┌──────────────┐                                                         │
│  │ ⏳ Half-Day  │                                                         │
│  │ (Gray)       │                                                         │
│  └──────────────┘                                                         │
│                                                                             │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │ Attendance Details for John Doe - January 2025                      │   │
│  ├─────────────────────────────────────────────────────────────────────┤   │
│  │ Date      │ Day       │ Status    │ Time In │ Time Out │ Details   │   │
│  ├───────────┼───────────┼───────────┼─────────┼──────────┼───────────┤   │
│  │ Jan 01    │ Wednesday │ Present   │ 08:15   │ 17:00    │ -         │   │
│  │ Jan 02    │ Thursday  │ Absent    │ -       │ -        │ -         │   │
│  │ Jan 03    │ Friday    │ Present   │ 08:10   │ 17:00    │ -         │   │
│  │ Jan 04    │ Saturday  │ -         │ -       │ -        │ -         │   │
│  │ Jan 05    │ Sunday    │ -         │ -       │ -        │ -         │   │
│  │ Jan 06    │ Monday    │ Present   │ 08:00   │ 17:00    │ -         │   │
│  │ Jan 07    │ Tuesday   │ Late      │ 08:45   │ 17:00    │ -         │   │
│  │ Jan 08    │ Wednesday │ Present   │ 08:00   │ 17:00    │ -         │   │
│  │ Jan 09    │ Thursday  │ Half-Day  │ 08:00   │ 11:30    │ 3.5 hours │   │
│  │ Jan 10    │ Friday    │ Present   │ 08:00   │ 17:00    │ -         │   │
│  │ Jan 13    │ Monday    │ On Leave  │ -       │ -        │ Sick Leave│   │
│  │ Jan 14    │ Tuesday   │ On Leave  │ -       │ -        │ Sick Leave│   │
│  │ Jan 15    │ Wednesday │ On Leave  │ -       │ -        │ Sick Leave│   │
│  │ Jan 16    │ Thursday  │ Present   │ 08:00   │ 17:00    │ -         │   │
│  │ Jan 17    │ Friday    │ Absent    │ -       │ -        │ -         │   │
│  │ Jan 20    │ Monday    │ Late      │ 08:30   │ 17:00    │ -         │   │
│  │ Jan 21    │ Tuesday   │ Present   │ 08:00   │ 17:00    │ -         │   │
│  │ Jan 22    │ Wednesday │ Half-Day  │ 08:00   │ 10:30    │ 2.5 hours │   │
│  └───────────┴───────────┴───────────┴─────────┴──────────┴───────────┘   │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘
```

## Status Indicators

### Present (Green)
```
┌─────────────────┐
│       15        │
│ ✓ Present       │
│ 08:15           │
└─────────────────┘
```
- Employee arrived on time (≤ 08:00:00)
- Shows time in
- Green background

### Late (Yellow)
```
┌─────────────────┐
│       20        │
│ 🕐 Late         │
│ 08:45           │
└─────────────────┘
```
- Employee arrived after 08:00:00
- Shows time in
- Yellow background

### Absent (Red)
```
┌─────────────────┐
│       17        │
│ ✗ Absent        │
│                 │
└─────────────────┘
```
- No attendance record
- No time in/out
- Red background

### On Leave (Blue)
```
┌─────────────────┐
│       13        │
│ 📅 Sick Leave   │
│                 │
└─────────────────┘
```
- Approved leave request
- Shows leave type
- Blue background

### Half-Day (Gray)
```
┌─────────────────┐
│       09        │
│ ⏳ Half-Day     │
│ 3.5 hrs         │
└─────────────────┘
```
- Worked less than 4 hours
- Shows hours worked
- Gray background

## Statistics Cards

```
┌──────────────────┐  ┌──────────────────┐  ┌──────────────────┐
│ Present          │  │ Late             │  │ Absent           │
│ 18               │  │ 2                │  │ 1                │
│ ✓                │  │ 🕐               │  │ ✗                │
│ (Green)          │  │ (Yellow)         │  │ (Red)            │
└──────────────────┘  └──────────────────┘  └──────────────────┘

┌──────────────────┐  ┌──────────────────┐
│ On Leave         │  │ Half-Day         │
│ 3                │  │ 2                │
│ 📅               │  │ ⏳               │
│ (Blue)           │  │ (Gray)           │
└──────────────────┘  └──────────────────┘
```

## Navigation

```
◀ Previous    January 2025    Next ▶
```
- Click Previous to go to previous month
- Click Next to go to next month
- Shows current month and year

## Employee Selection

```
Select Employee: [John Doe - 001 ▼]
```
- Dropdown to select any employee
- Shows employee code and name
- Calendar updates when selected

## Color Legend

| Status | Color | Hex | RGB |
|--------|-------|-----|-----|
| Present | Green | #d4edda | 212, 237, 218 |
| Late | Yellow | #fff3cd | 255, 243, 205 |
| Absent | Red | #f8d7da | 248, 215, 218 |
| On Leave | Blue | #cfe2ff | 207, 226, 255 |
| Half-Day | Gray | #e2e3e5 | 226, 227, 229 |

## Icons Used

| Icon | Meaning |
|------|---------|
| ✓ | Present |
| 🕐 | Late |
| ✗ | Absent |
| 📅 | On Leave |
| ⏳ | Half-Day |

## Detailed Table Columns

1. **Date**: Full date (Jan 01, 2025)
2. **Day**: Day of week (Monday, Tuesday, etc.)
3. **Status**: Attendance status with badge
4. **Time In**: Time employee clocked in (HH:MM)
5. **Time Out**: Time employee clocked out (HH:MM)
6. **Hours/Details**: 
   - For half-day: Hours worked (e.g., 3.5 hours)
   - For on leave: Leave type (e.g., Sick Leave)
   - For others: Dash (-)

## Features

✅ **Month Navigation**: Previous/Next buttons
✅ **Employee Selection**: Dropdown selector
✅ **Statistics**: Quick overview of attendance
✅ **Color Coding**: Easy visual identification
✅ **Icons**: Clear status indicators
✅ **Time Display**: Shows time in/out
✅ **Half-Day Info**: Shows hours worked
✅ **Leave Info**: Shows leave type
✅ **Detailed Table**: Complete attendance records
✅ **Responsive**: Works on all screen sizes

## Usage Tips

1. **Quick Overview**: Check statistics cards for monthly summary
2. **Visual Scan**: Use colors to quickly identify patterns
3. **Detailed Check**: Scroll to table for specific information
4. **Month Navigation**: Use Previous/Next to check other months
5. **Employee Comparison**: Switch employees to compare attendance

## Example Scenarios

### Scenario 1: Checking Employee Attendance
1. Select employee from dropdown
2. View calendar for current month
3. Check statistics for overview
4. Scroll to table for details

### Scenario 2: Finding Late Arrivals
1. Look for yellow cells in calendar
2. Check time in column in table
3. Identify pattern of late arrivals

### Scenario 3: Tracking Half-Days
1. Look for gray cells in calendar
2. Check hours worked in table
3. Verify half-day deductions in payroll

### Scenario 4: Verifying Leave
1. Look for blue cells in calendar
2. Check leave type in table
3. Confirm against leave requests

## Mobile View

The calendar is responsive and works on mobile devices:
- Calendar cells stack appropriately
- Table scrolls horizontally
- Statistics cards stack vertically
- Navigation buttons remain accessible

## Accessibility

- Color-coded with icons for clarity
- Text labels for all statuses
- Hover tooltips on calendar cells
- Keyboard navigation support
- Screen reader friendly

## Performance

- Loads attendance data for selected month
- Efficient database queries
- Minimal data transfer
- Fast rendering
- Smooth navigation between months
