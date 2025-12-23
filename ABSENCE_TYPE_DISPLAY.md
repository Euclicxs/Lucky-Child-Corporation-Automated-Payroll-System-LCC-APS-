# Absence Type Display with Icons and Colors

## Overview
Updated both employee and admin dashboards to display absence types with appropriate icons and color-coded badges for quick visual identification.

## Absence Type Display Mapping

### 1. Sick Leave (Medical/Health)
- **Icon**: Hospital User (fa-hospital-user)
- **Color**: Red (bg-danger)
- **Meaning**: Employee is ill or has health issues

### 2. Medical Appointment
- **Icon**: Stethoscope (fa-stethoscope)
- **Color**: Yellow/Warning (bg-warning)
- **Meaning**: Scheduled medical/dental appointment

### 3. Family Emergency
- **Icon**: Exclamation Triangle (fa-exclamation-triangle)
- **Color**: Red (bg-danger)
- **Meaning**: Urgent family situation requiring immediate attention

### 4. Personal Matter
- **Icon**: User Tie (fa-user-tie)
- **Color**: Blue (bg-info)
- **Meaning**: Personal business or administrative matters

### 5. Bereavement Leave
- **Icon**: Heart Broken (fa-heart-broken)
- **Color**: Dark (bg-dark)
- **Meaning**: Death of family member

### 6. Scheduled Day Off
- **Icon**: Calendar Check (fa-calendar-check)
- **Color**: Green (bg-success)
- **Meaning**: Pre-approved time off

### 7. Other
- **Icon**: Question Circle (fa-question-circle)
- **Color**: Gray (bg-secondary)
- **Meaning**: Other absence types not listed

## Employee Dashboard Display

### Absence Requests Table
- **Column 1**: Absence Type with icon and color badge
- **Column 2**: Date range (Start - End)
- **Column 3**: Status (Pending/Approved/Rejected)
- **Column 4**: View Details button

### Example Display
```
🏥 Sick Leave (Medical/Health)  | Dec 20 - Dec 21, 2025 | Approved | 👁️
🩺 Medical Appointment          | Dec 22, 2025          | Pending  | 👁️
⚠️ Family Emergency             | Dec 23 - Dec 24, 2025 | Rejected | 👁️
```

### Modal Details
- Shows absence type with icon and color badge
- Displays dates, reason, and status
- Shows admin notes if available
- Submission timestamp

## Admin Dashboard Display

### Absence Requests Table
- **Column 1**: Employee Code and Name
- **Column 2**: Department
- **Column 3**: Absence Type with icon and color badge
- **Column 4**: Date range
- **Column 5**: Reason (first 50 characters)
- **Column 6**: Status badge
- **Column 7**: Submission date
- **Column 8**: Review button

### Example Display
```
EMP001 John Doe | Operations | 🏥 Sick Leave (Medical/Health) | Dec 20-21 | Approved
EMP002 Jane Smith | Sales | 🩺 Medical Appointment | Dec 22 | Pending
EMP003 Bob Johnson | HR | ⚠️ Family Emergency | Dec 23-24 | Rejected
```

### Modal Details
- Shows employee info
- Displays absence type with icon and color badge
- Shows dates and reason/excuse
- Status selection dropdown
- Admin notes field
- Update button

## Color Coding Benefits

### Quick Visual Identification
- **Red (Danger)**: Urgent situations (Sick Leave, Family Emergency)
- **Yellow (Warning)**: Medical appointments
- **Green (Success)**: Planned time off
- **Blue (Info)**: Personal matters
- **Dark**: Bereavement
- **Gray**: Other/Unknown

### Admin Workflow
- Quickly identify urgent absences (red badges)
- Spot planned time off (green badges)
- Distinguish medical appointments (yellow badges)
- Categorize personal matters (blue badges)

## Files Modified

### 1. `employee/dashboard.php`
**Changes**:
- Added absence type icon and color logic
- Updated table to display absence type with badge
- Updated modal to show absence type with badge
- Changed modal title from "Leave Request" to "Absence Request"

**Code Added**:
```php
switch($leave['leave_type']) {
    case 'Sick Leave (Medical/Health)':
        $absenceIcon = 'fa-hospital-user';
        $absenceBadgeClass = 'bg-danger';
        break;
    // ... other cases
}
```

### 2. `admin/leave_requests.php`
**Changes**:
- Added absence type icon and color logic
- Updated table to display absence type with badge
- Updated modal to show absence type with badge
- Consistent with employee dashboard display

**Code Added**:
- Same switch statement for icon/color mapping
- Badge display in table and modal

## User Experience Improvements

### For Employees
1. **Clear Type Identification**: Instantly see what type of absence
2. **Visual Hierarchy**: Important absences stand out (red)
3. **Quick Scanning**: Color coding allows quick review
4. **Organized View**: All absence requests in one table

### For Admins
1. **Priority Identification**: Red badges show urgent items
2. **Quick Review**: Color coding helps prioritize reviews
3. **Consistent Display**: Same styling across all views
4. **Better Organization**: Easier to manage multiple requests

## Icon Meanings

| Icon | Meaning | Used For |
|------|---------|----------|
| 🏥 Hospital User | Medical/Health | Sick Leave |
| 🩺 Stethoscope | Medical | Medical Appointment |
| ⚠️ Exclamation | Urgent | Family Emergency |
| 👔 User Tie | Professional | Personal Matter |
| 💔 Heart Broken | Loss | Bereavement |
| ✅ Calendar Check | Approved | Scheduled Day Off |
| ❓ Question | Unknown | Other |

## Status Badges (Separate from Absence Type)

### Pending
- **Color**: Blue (bg-info)
- **Meaning**: Awaiting admin review

### Approved
- **Color**: Green (bg-success)
- **Meaning**: Admin approved the absence

### Rejected
- **Color**: Red (bg-danger)
- **Meaning**: Admin rejected the absence

## Display Examples

### Employee Dashboard
```
Absence Requests (Excuse Letters)

Type                              | Dates                    | Status    | Action
🏥 Sick Leave (Medical/Health)   | Dec 20 - Dec 21, 2025   | Approved  | 👁️
🩺 Medical Appointment            | Dec 22, 2025            | Pending   | 👁️
⚠️ Family Emergency               | Dec 23 - Dec 24, 2025   | Rejected  | 👁️
👔 Personal Matter                | Dec 25, 2025            | Pending   | 👁️
```

### Admin Dashboard
```
Absence Requests

Employee          | Dept       | Type                              | Dates        | Reason | Status    | Submitted  | Action
EMP001 John Doe   | Operations | 🏥 Sick Leave (Medical/Health)   | Dec 20-21    | Flu    | Approved  | Dec 19    | Review
EMP002 Jane Smith | Sales      | 🩺 Medical Appointment            | Dec 22       | Dental | Pending   | Dec 20    | Review
EMP003 Bob Johnson| HR         | ⚠️ Family Emergency               | Dec 23-24    | Parent | Rejected  | Dec 20    | Review
```

## Future Enhancements

1. **Absence Statistics**: Show count by type
2. **Filtering**: Filter by absence type
3. **Reports**: Generate reports by absence type
4. **Trends**: Show absence patterns by type
5. **Notifications**: Different alerts for different types
6. **Auto-Approval**: Auto-approve certain types
7. **Quotas**: Set limits per type per year

## Summary

The absence type display system now provides:
- **Visual Clarity**: Icons and colors for quick identification
- **Better Organization**: Organized display of all absence types
- **Improved Workflow**: Easier for admins to review and process
- **Professional Appearance**: Color-coded, organized interface
- **Accessibility**: Icons help users quickly understand absence types
