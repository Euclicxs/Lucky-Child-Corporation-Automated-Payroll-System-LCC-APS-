# Absence Request Features Update

## Summary of Changes

### 1. Employee Dashboard - View All Requests Button
**File:** `employee/dashboard.php`

Added a "View All" button next to the "New Request" button in the Absence Requests section. This button links to the new dedicated page for viewing all absence requests.

**Changes:**
- Added button with icon: `<i class="fas fa-list me-1"></i>View All`
- Links to: `absence_requests.php`
- Styled as info button (blue)

---

### 2. New Employee Absence Requests Page
**File:** `employee/absence_requests.php` (NEW)

Created a dedicated page for employees to view all their absence requests with full details.

**Features:**
- View all absence requests in a table format
- Search/filter by status (Pending, Approved, Rejected)
- View detailed information in modal
- Delete pending requests only (non-pending requests cannot be deleted)
- Shows absence type, dates, reason, status, submission date, and admin notes
- Responsive design matching the dashboard

**Columns:**
- Absence Type
- Dates (Start - End)
- Reason (truncated)
- Status (badge with color)
- Submitted (date)
- Admin Notes (truncated)
- Action (View/Delete buttons)

**Delete Functionality:**
- Only available for Pending requests
- Requires confirmation before deletion
- Deleted requests are permanently removed

---

### 3. Admin Leave Requests Page - Search Functionality
**File:** `admin/leave_requests.php`

Added employee search functionality to filter absence requests.

**Features:**
- Search box to find employees by:
  - First name
  - Last name
  - Employee code
- Search works with all status filters
- Clear button to reset search
- Search term is preserved when filtering by status

**Search Implementation:**
- Uses LIKE operator for flexible matching
- Case-insensitive search
- Searches across multiple fields simultaneously

---

### 4. Admin Leave Requests Page - Delete Functionality
**File:** `admin/leave_requests.php`

Added delete button to each absence request row.

**Features:**
- Delete button (trash icon) on each row
- Requires confirmation before deletion
- Works for all request statuses
- Deleted requests are permanently removed

---

### 5. Admin Leave Requests Page - One-Time Update Restriction
**File:** `admin/leave_requests.php`

Implemented one-time update restriction to prevent re-reviewing already processed requests.

**How It Works:**
1. When a request is Pending, admin can click "Review" button
2. Admin selects status (Approved/Rejected) and adds notes
3. After clicking "Update Status", the request is updated and status changes
4. Once status is no longer Pending, the "Review" button is replaced with "View" button
5. "View" button shows the request details but cannot be edited
6. If admin tries to update a non-Pending request directly, they get an error message

**UI Changes:**
- Pending requests: Show "Review" button (blue, editable)
- Approved/Rejected requests: Show "View" button (gray, read-only)
- Modal for non-Pending requests shows alert: "This request has already been reviewed and cannot be updated again"

**Error Handling:**
- If someone tries to update a non-Pending request, they get error: "This request has already been reviewed and cannot be updated again"

---

## User Workflow

### Employee Workflow:
1. Employee goes to Dashboard
2. Clicks "View All" button in Absence Requests section
3. Sees all their absence requests with full details
4. Can view details by clicking eye icon
5. Can delete pending requests by clicking trash icon
6. Cannot delete approved/rejected requests

### Admin Workflow:
1. Admin goes to Absence Requests page
2. Can search for employee by name or code
3. Can filter by status (All, Pending, Approved, Rejected)
4. For Pending requests: Click "Review" to approve/reject
5. For Approved/Rejected requests: Click "View" to see details (read-only)
6. Can delete any request using trash icon
7. Once a request is reviewed, it cannot be updated again

---

## Database Considerations

No database schema changes required. All features use existing `leave_requests` table:
- `id` - Request ID
- `employee_id` - Employee reference
- `leave_type` - Absence type
- `start_date` - Start date
- `end_date` - End date
- `reason` - Reason/excuse
- `status` - Pending/Approved/Rejected
- `admin_notes` - Admin's notes
- `created_at` - Submission timestamp

---

## Security Features

1. **Employee Authorization:**
   - Employees can only view/delete their own requests
   - Verification checks employee_id before allowing delete

2. **Admin Authorization:**
   - Only admins can access leave_requests.php
   - Only admins can review/delete requests

3. **One-Time Update:**
   - Prevents accidental re-review of requests
   - Checks current status before allowing update
   - Shows clear error message if attempted

4. **Confirmation Dialogs:**
   - Delete operations require confirmation
   - Prevents accidental deletions

---

## Testing Checklist

- [ ] Employee can see "View All" button on dashboard
- [ ] Employee can click "View All" and see all their requests
- [ ] Employee can view request details in modal
- [ ] Employee can delete only Pending requests
- [ ] Employee cannot delete Approved/Rejected requests
- [ ] Admin can search by first name
- [ ] Admin can search by last name
- [ ] Admin can search by employee code
- [ ] Admin can filter by status while searching
- [ ] Admin can clear search
- [ ] Admin can review Pending requests
- [ ] Admin cannot review already-reviewed requests
- [ ] Admin sees error when trying to update non-Pending request
- [ ] Admin can delete any request
- [ ] Delete confirmation dialog appears
- [ ] Deleted requests are removed from database
- [ ] UI shows correct buttons (Review vs View) based on status
