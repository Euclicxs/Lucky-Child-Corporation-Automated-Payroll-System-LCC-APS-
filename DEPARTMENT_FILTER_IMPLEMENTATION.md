# Department Filter Implementation

## Overview
Added department filtering functionality to four admin pages, allowing admins to filter employees by department (Operations, Planters, Office) or view all departments.

## Pages Updated

### 1. QR Code Generator (`admin/qr_generator.php`)
**Features:**
- Department dropdown filter (All, Operations, Planters, Office)
- Employee search by code or name
- Real-time filtering combining both search and department
- Displays matching QR codes in grid

**How it works:**
- Select department from dropdown
- Type employee code or name in search
- QR codes filter to show only matching employees
- Both filters work together (AND logic)

### 2. Attendance Calendar (`admin/leave_calendar.php`)
**Features:**
- Department dropdown filter
- Employee search with dropdown results
- Department filter clears search when changed
- Shows department in search results
- Clear button resets both filters

**How it works:**
- Select department to filter employee list
- Type to search within selected department
- Click employee from dropdown to view calendar
- Clear button resets all filters

### 3. Absence Requests (`admin/leave_requests.php`)
**Features:**
- Department dropdown filter
- Employee search by name or code
- Filters absence request table by department
- Works with existing status filters (All, Pending, Approved, Rejected)

**How it works:**
- Select department to filter requests
- Search for employee by name or code
- Table shows only requests from selected department
- Status buttons work independently

### 4. Employee Payslips History (`admin/employee_payslips.php`)
**Features:**
- Department dropdown filter
- Employee search with dropdown results
- Shows department in search results
- Real-time filtering as you type
- Clear button resets all filters

**How it works:**
- Select department from dropdown
- Type employee code or name
- Dropdown shows matching employees with department
- Click to view payslips for selected employee

## Technical Implementation

### Department Filter Dropdown
```html
<select id="departmentFilter" class="form-select">
    <option value="">All Departments</option>
    <option value="Operations">Operations</option>
    <option value="Planters">Planters</option>
    <option value="Office">Office</option>
</select>
```

### JavaScript Logic
- **QR Generator**: Combines search and department filters with AND logic
- **Attendance Calendar**: Filters employee list by department, updates search results
- **Absence Requests**: Filters table rows by department badge
- **Employee Payslips**: Filters employee list by department, updates search results

### Filter Behavior
- **"All Departments"** option shows all employees
- Selecting a department filters the employee list
- Search works within the selected department
- Clearing filters resets to show all employees
- Department filter takes precedence over search

## User Experience

### QR Code Generator
1. Select department (or leave as "All")
2. Type employee code or name
3. QR codes update in real-time
4. Click employee to generate large QR code

### Attendance Calendar
1. Select department
2. Search for employee
3. Click from dropdown to view calendar
4. Use Clear button to reset

### Absence Requests
1. Select department
2. Search for employee (optional)
3. View filtered absence requests
4. Use status buttons to filter by status

### Employee Payslips
1. Select department
2. Search for employee
3. Click from dropdown to view payslips
4. Use Clear button to reset

## Integration Points

### Search + Department Filter
- Both filters work together
- Department filter narrows employee list
- Search works within filtered list
- Clear button resets both

### Existing Functionality
- QR Generator: Maintains print functionality
- Attendance Calendar: Maintains month/year navigation
- Absence Requests: Maintains status filters
- Employee Payslips: Maintains payslip display

## Database Queries
- All filters are client-side (JavaScript)
- No additional database queries needed
- Uses existing employee data already loaded
- Improves performance by filtering in browser

## Responsive Design
- Department filter and search stack on mobile
- Dropdown results scrollable on small screens
- Clear button always accessible
- Touch-friendly button sizes

## Testing Checklist
- [ ] Department filter shows all departments
- [ ] Department filter shows only selected department
- [ ] Search works within selected department
- [ ] "All Departments" option shows all employees
- [ ] Clear button resets both filters
- [ ] Search results show department name
- [ ] QR codes filter correctly
- [ ] Attendance calendar filters correctly
- [ ] Absence requests filter correctly
- [ ] Employee payslips filter correctly
- [ ] Mobile responsive on all pages
- [ ] No existing functionality broken

## Files Modified
1. `admin/qr_generator.php` - Added department filter and combined search logic
2. `admin/leave_calendar.php` - Added department filter with search integration
3. `admin/leave_requests.php` - Added department filter to table
4. `admin/employee_payslips.php` - Added department filter with search integration
