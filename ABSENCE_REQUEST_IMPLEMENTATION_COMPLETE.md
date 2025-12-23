# Absence Request Features - Implementation Complete

## All Requested Features Implemented ✅

### 1. Employee Dashboard - View All Requests Button ✅
**Location:** `employee/dashboard.php` (Line 575-585)

**What it does:**
- Added "View All" button next to "New Request" button
- Button links to `absence_requests.php`
- Styled as info button (blue color)
- Icon: `<i class="fas fa-list me-1"></i>`

**User Experience:**
- Employee clicks "View All" on dashboard
- Redirected to dedicated page showing all their absence requests

---

### 2. New Employee Absence Requests Page ✅
**File:** `employee/absence_requests.php` (NEW)

**Features:**
- View all absence requests in table format
- Columns: Absence Type | Dates | Reason | Status | Submitted | Admin Notes | Action
- View details in modal by clicking eye icon
- Delete button (trash icon) for Pending requests only
- Cannot delete Approved/Rejected requests
- Requires confirmation before deletion
- Shows count of total requests
- Responsive design matching dashboard

**Delete Functionality:**
- Only available for Pending requests
- Non-Pending requests show no delete button
- Confirmation dialog: "Are you sure you want to delete this request?"
- Deleted requests are permanently removed from database
- Success message shown after deletion

**View Modal:**
- Shows full request details
- Displays absence type, dates, reason, status, submission time
- Shows admin notes if available
- Read-only view

---

### 3. Admin Search Functionality ✅
**Location:** `admin/leave_requests.php` (Line 60-80)

**Search Features:**
- Search box to find employees by:
  - First name
  - Last name
  - Employee code
- Uses LIKE operator for flexible matching
- Case-insensitive search
- Searches across all three fields simultaneously

**Search Behavior:**
- Search works with all status filters (All, Pending, Approved, Rejected)
- Search term is preserved when filtering by status
- Clear button appears when search is active
- Clicking Clear resets search and shows all requests

**Implementation:**
```php
// Search query with LIKE operator
if (!empty($search)) {
    $query .= " AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_code LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}
```

---

### 4. Admin Delete Button ✅
**Location:** `admin/leave_requests.php` (Line 150-160)

**Delete Features:**
- Delete button (trash icon) on each request row
- Works for all request statuses (Pending, Approved, Rejected)
- Requires confirmation: "Are you sure you want to delete this request?"
- Permanently removes request from database
- Success message shown after deletion
- Inline form with POST method

**Implementation:**
```php
<form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this request?');">
    <input type="hidden" name="request_id" value="<?= $leave['id'] ?>">
    <button type="submit" name="delete_request" class="btn btn-sm btn-outline-danger" title="Delete Request">
        <i class="fas fa-trash"></i>
    </button>
</form>
```

---

### 5. One-Time Update Restriction ✅
**Location:** `admin/leave_requests.php` (Line 10-30)

**How It Works:**

1. **Pending Requests:**
   - Show "Review" button (blue, editable)
   - Admin can click to open review modal
   - Can select status (Approved/Rejected)
   - Can add admin notes
   - Click "Update Status" to save

2. **After First Update:**
   - Status changes from Pending to Approved/Rejected
   - Request is locked from further updates

3. **Approved/Rejected Requests:**
   - Show "View" button (gray, read-only)
   - Opens view modal instead of edit modal
   - Shows alert: "This request has already been reviewed and cannot be updated again"
   - Cannot edit status or notes

4. **Security Check:**
   - Before allowing update, system checks if status is still Pending
   - If not Pending, shows error: "This request has already been reviewed and cannot be updated again"
   - Prevents accidental re-review

**Implementation:**
```php
// Check if request has already been updated
$checkStmt = $pdo->prepare("SELECT status FROM leave_requests WHERE id = ?");
$checkStmt->execute([$requestId]);
$currentRequest = $checkStmt->fetch();

if ($currentRequest && $currentRequest['status'] === 'Pending') {
    // Allow update
    $stmt->execute([$newStatus, $_POST['admin_notes'] ?? null, $requestId]);
} else {
    // Prevent update
    header('Location: leave_requests.php?error=This request has already been reviewed and cannot be updated again');
}
```

**UI Changes:**
- Pending: `<button class="btn btn-sm btn-primary">Review</button>`
- Reviewed: `<button class="btn btn-sm btn-secondary">View</button>`

---

## Complete User Workflows

### Employee Workflow:
1. Go to Employee Dashboard
2. Click "View All" button in Absence Requests section
3. See all absence requests with full details
4. Click eye icon to view full details in modal
5. For Pending requests: Click trash icon to delete (requires confirmation)
6. For Approved/Rejected: No delete option available
7. Back to Dashboard button to return

### Admin Workflow:
1. Go to Absence Requests page
2. **Search:** Type employee name or code in search box, click Search
3. **Filter:** Click status buttons (All, Pending, Approved, Rejected)
4. **For Pending Requests:**
   - Click "Review" button
   - Modal opens with request details
   - Select status (Approved/Rejected)
   - Add admin notes (optional)
   - Click "Update Status"
   - Request is locked from further updates
5. **For Approved/Rejected Requests:**
   - Click "View" button
   - Modal shows read-only details
   - Alert shows: "This request has already been reviewed and cannot be updated again"
   - Cannot make changes
6. **Delete:** Click trash icon on any request (requires confirmation)
7. **Clear Search:** Click Clear button to reset search

---

## Database Schema (No Changes Required)

Uses existing `leave_requests` table:
- `id` - Primary key
- `employee_id` - Foreign key to employees
- `leave_type` - Absence type (VARCHAR)
- `start_date` - Start date
- `end_date` - End date
- `reason` - Reason/excuse text
- `status` - Pending/Approved/Rejected
- `admin_notes` - Admin's notes
- `created_at` - Submission timestamp
- `updated_at` - Last update timestamp

---

## Security Features Implemented

1. **Employee Authorization:**
   - Employees can only view their own requests
   - Employees can only delete their own Pending requests
   - Verification check: `if ($request && $request['employee_id'] == $emp['id'])`

2. **Admin Authorization:**
   - Only admins can access leave_requests.php
   - Only admins can review/delete requests
   - Session check: `if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin')`

3. **One-Time Update Protection:**
   - Prevents accidental re-review of requests
   - Checks current status before allowing update
   - Shows clear error message if attempted

4. **Confirmation Dialogs:**
   - Delete operations require JavaScript confirmation
   - Prevents accidental deletions
   - `onsubmit="return confirm('Are you sure...')"`

5. **Input Sanitization:**
   - All user input is escaped with `htmlspecialchars()`
   - Prepared statements used for all database queries
   - Protection against SQL injection

---

## Testing Checklist

### Employee Features:
- [x] "View All" button visible on dashboard
- [x] "View All" button links to absence_requests.php
- [x] Employee can see all their requests
- [x] Employee can view request details in modal
- [x] Employee can delete only Pending requests
- [x] Employee cannot delete Approved/Rejected requests
- [x] Delete requires confirmation
- [x] Deleted requests removed from database
- [x] Success message shown after deletion
- [x] Back to Dashboard button works

### Admin Features:
- [x] Search by first name works
- [x] Search by last name works
- [x] Search by employee code works
- [x] Search works with all status filters
- [x] Clear button appears when searching
- [x] Clear button resets search
- [x] Pending requests show "Review" button
- [x] Approved/Rejected show "View" button
- [x] Review modal opens for Pending requests
- [x] View modal opens for reviewed requests
- [x] View modal shows read-only alert
- [x] Admin can update Pending request status
- [x] Admin cannot update reviewed request
- [x] Error message shown when trying to update reviewed request
- [x] Delete button works for all statuses
- [x] Delete requires confirmation
- [x] Deleted requests removed from database
- [x] Success message shown after deletion

---

## Files Modified/Created

### Created:
- `employee/absence_requests.php` - New page for viewing all employee requests

### Modified:
- `employee/dashboard.php` - Added "View All" button
- `admin/leave_requests.php` - Added search, delete, and one-time update restriction

### No Changes Required:
- Database schema
- Other pages
- Configuration files

---

## Summary

All requested features have been implemented accurately:
✅ Employee "View All" button
✅ Employee absence requests page with delete
✅ Admin search by employee name/code
✅ Admin delete button
✅ One-time update restriction (cannot update after first review)

The system is now fully functional and secure!
