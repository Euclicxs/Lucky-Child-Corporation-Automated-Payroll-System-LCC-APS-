# Absence Type Options - Updated

## Overview
Updated the absence request form with more accurate and specific absence types that align with typical working environments and payroll systems.

## New Absence Type Options

### 1. **Sick Leave (Medical/Health)**
- For employee illness or health-related issues
- Requires medical documentation for extended periods
- Typically paid or partially paid depending on company policy
- Deducts from sick leave balance if applicable

### 2. **Medical Appointment**
- For scheduled doctor visits, dental appointments, etc.
- Can be partial day or full day
- Usually requires appointment confirmation
- May be paid or unpaid depending on duration

### 3. **Family Emergency**
- For urgent family matters (accidents, hospitalization, etc.)
- Requires immediate attention
- Usually approved quickly
- May be paid or unpaid depending on company policy

### 4. **Personal Matter**
- For personal business (legal matters, banking, etc.)
- Requires advance notice when possible
- Usually unpaid
- Limited number per year

### 5. **Bereavement Leave**
- For death of family member
- Typically paid
- Usually 3-5 days allowed
- Requires death certificate or proof

### 6. **Scheduled Day Off**
- For pre-approved time off
- Planned in advance
- May be paid or unpaid
- Requires manager approval

### 7. **Other (Please specify in reason)**
- For any other absence type not listed
- Employee must provide detailed explanation
- Admin reviews and determines appropriate handling
- Flexible for unique situations

## Changes Made

### File: `employee/dashboard.php`
**Changes**:
- Updated label: "Leave Type" → "Absence Type"
- Updated placeholder: "Select the type of absent" → "Select the type of absence"
- Replaced 5 generic options with 7 specific options
- Updated label: "Reason" → "Reason/Excuse"
- Updated placeholder: "Please provide reason for absent" → "Please provide detailed reason for your absence request"

### Absence Type Mapping

| Old Option | New Option | Notes |
|-----------|-----------|-------|
| Sick Leave | Sick Leave (Medical/Health) | More specific |
| Vacation | Removed | Replaced with scheduled options |
| Personal Leave | Personal Matter | More descriptive |
| Emergency Leave | Family Emergency | More specific |
| Other | Other (Please specify) | Kept with clarification |
| N/A | Medical Appointment | New - common absence type |
| N/A | Bereavement Leave | New - important absence type |
| N/A | Scheduled Day Off | New - planned absences |

## Payroll Impact by Type

### Paid Absences
- Sick Leave (with documentation)
- Bereavement Leave
- Scheduled Day Off (if pre-approved)

### Unpaid Absences
- Medical Appointment (partial day)
- Personal Matter
- Other (depends on admin decision)

### Conditional
- Family Emergency (depends on severity and company policy)

## Admin Review Process

When admin reviews absence requests:

1. **Check Absence Type** - Determines if paid or unpaid
2. **Verify Documentation** - For medical/bereavement
3. **Check Dates** - Ensure no conflicts
4. **Review Reason** - Assess legitimacy
5. **Approve/Reject** - Based on policy
6. **Add Notes** - For employee reference

## Employee Guidelines

### When to Use Each Type

**Sick Leave**: "I have flu and cannot work"
**Medical Appointment**: "I have a dentist appointment at 2 PM"
**Family Emergency**: "My parent had an accident and is in hospital"
**Personal Matter**: "I need to handle legal documents"
**Bereavement**: "My grandmother passed away"
**Scheduled Day Off**: "I requested this day off last month"
**Other**: "I need to attend a training course"

## Database Storage

The `leave_requests` table stores the absence type in the `leave_type` column:
- Values: Sick Leave, Medical Appointment, Family Emergency, Personal Matter, Bereavement, Scheduled Day Off, Other
- Used for reporting and payroll calculations
- Displayed in admin review interface

## Reporting

Absence types can be used for:
- Absence statistics by type
- Payroll deduction calculations
- Employee absence patterns
- Policy compliance tracking
- HR analytics

## Future Enhancements

1. **Absence Quotas** - Set limits per type per year
2. **Auto-Approval** - Certain types auto-approved
3. **Documentation Upload** - Attach medical certificates
4. **Notification** - Email notifications for approvals
5. **Absence Balance** - Track remaining absences
6. **Recurring Absences** - Handle regular appointments
7. **Absence Reports** - Generate absence analytics

## Example Scenarios

### Scenario 1: Sick Leave
- Employee: "I have fever and cannot work"
- Type: Sick Leave (Medical/Health)
- Duration: 1 day
- Status: Pending → Approved
- Payroll: Paid (with medical cert)

### Scenario 2: Medical Appointment
- Employee: "Dentist appointment at 2 PM"
- Type: Medical Appointment
- Duration: Half day (2 PM onwards)
- Status: Pending → Approved
- Payroll: Unpaid (partial day)

### Scenario 3: Family Emergency
- Employee: "Parent hospitalized, need to be there"
- Type: Family Emergency
- Duration: 2 days
- Status: Pending → Approved
- Payroll: Paid (emergency leave)

### Scenario 4: Bereavement
- Employee: "Grandfather passed away, funeral on Friday"
- Type: Bereavement Leave
- Duration: 3 days
- Status: Pending → Approved
- Payroll: Paid (bereavement leave)

## Summary

The new absence type options provide:
- **Clarity**: Specific types for different situations
- **Accuracy**: Better payroll calculations
- **Flexibility**: Covers most common scenarios
- **Documentation**: Clear reason tracking
- **Compliance**: Aligns with HR policies
