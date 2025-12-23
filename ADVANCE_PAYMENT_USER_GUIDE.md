# Advance Payment System - User Guide

## For Employees

### How to Request an Advance Payment

1. **Navigate to Advance Payment**
   - Click "Advance Payment" in the sidebar
   - Or click "New Request" button from dashboard

2. **Fill Out the Request Form**
   - **Amount**: Enter the amount you need (max: your latest net pay)
   - **Reason**: Select from:
     - Emergency
     - Medical
     - Family
     - Education
     - Other
   - **Additional Notes**: Explain your situation (optional but recommended)

3. **Submit Request**
   - Click "Submit Request" button
   - You'll see a confirmation message
   - Request appears as "Pending" in your dashboard

4. **Track Your Request**
   - **Dashboard**: See recent requests with status
   - **Advance History**: View complete history of all requests
     - Pending requests
     - Approved requests
     - Rejected requests (with admin's reason)
     - Deducted requests (already paid)

### Important Notes

- **Eligibility**: You need 3+ months employment to be eligible
- **Emergency Approval**: Admin can approve even if you're not eligible yet
- **Deduction**: Approved advances are deducted from your **next Saturday payment**
- **Payment Day**: All employees receive payments on **Saturday** (6th day)
- **Rest Day**: Sunday is your rest day

### Status Meanings

| Status | Meaning |
|--------|---------|
| **Pending** | Waiting for admin approval |
| **Approved** | Admin approved, will deduct from next Saturday |
| **Rejected** | Admin rejected (reason provided) |
| **Deducted** | Already deducted from your payroll |

---

## For Administrators

### How to Manage Advance Payments

1. **View Pending Requests**
   - Check dashboard for "Pending Advance Payment Requests" section
   - Or click "Advance Payments" in sidebar

2. **Review Request Details**
   - Employee name and code
   - Employment tenure (months)
   - Amount requested
   - Reason provided
   - Employee's notes
   - Eligibility status

3. **Make a Decision**

   **To Approve:**
   - Click "Approve" button
   - Confirm in modal dialog
   - Advance will be deducted from next Saturday's payment

   **To Reject:**
   - Click "Reject" button
   - Enter rejection reason (optional but recommended)
   - Employee will see reason in their history

   **For Ineligible Employees:**
   - Click "Emergency" button (if available)
   - Confirms emergency approval
   - Also grants employee future eligibility

4. **Track All Requests**
   - Use filter buttons: Pending, Approved, Rejected
   - View statistics: total amounts, counts by status
   - See approval/rejection dates

### Admin Dashboard Notifications

- **Pending Requests Count**: Shows in notification bell
- **Quick View**: Recent pending requests on dashboard
- **Review Button**: Direct link to management page

### Important Admin Notes

- **Eligibility Check**: System shows if employee has 3+ months employment
- **Emergency Approvals**: Use for genuine hardship cases
- **Rejection Reasons**: Always provide reason for transparency
- **Deduction Timing**: Approved advances deduct from **next Saturday only**
- **Payment Day**: Fixed to Saturday for all employees

---

## System Rules

### Payment Schedule
- **Payment Day**: Every Saturday (6th day of week)
- **Rest Day**: Every Sunday (7th day of week)
- **Deduction Timing**: Approved advances deducted from next Saturday payment

### Eligibility
- **Standard**: 3+ months employment
- **Emergency**: Admin can override for less than 3 months
- **Future Eligibility**: Emergency approval grants future eligibility

### Request Limits
- **Amount**: Cannot exceed latest net pay
- **Frequency**: No limit on number of requests
- **Status**: Can have multiple pending/approved requests

### Deduction Process
1. Admin approves advance
2. Amount marked for deduction
3. Next Saturday payroll calculated
4. Advance amount deducted from net pay
5. Status changed to "Deducted"
6. Employee receives reduced payment

---

## Troubleshooting

### Employee Issues

**Q: I can't submit a request**
- A: Check that amount is greater than 0 and less than your latest net pay
- A: Ensure you've selected a reason

**Q: My request was rejected, why?**
- A: Check your history page - admin provided a reason
- A: Contact admin for clarification

**Q: When will my advance be paid?**
- A: Approved advances are deducted from your **next Saturday payment**
- A: You'll receive reduced payment that Saturday

**Q: Can I request an advance if I'm new?**
- A: You can submit a request, but admin must approve it as emergency
- A: You'll be eligible automatically after 3 months

### Admin Issues

**Q: How do I approve an emergency advance?**
- A: Click "Emergency" button on pending request
- A: Confirm in modal - this also grants future eligibility

**Q: Can I change my decision?**
- A: Currently, decisions are final
- A: Contact system admin if correction needed

**Q: Where do I see deduction history?**
- A: Check payroll records and employee payslips
- A: Deductions show in payroll calculations

---

## Quick Links

### For Employees
- Advance Payment Request: `/employee/advance_payment_request.php`
- Advance History: `/employee/advance_payment_history.php`
- Dashboard: `/employee/dashboard.php`

### For Admins
- Advance Payments Management: `/admin/advance_payments_management.php`
- Payment Schedule: `/admin/payment_schedule.php`
- Dashboard: `/admin/dashboard.php`

---

## Support

For technical issues or questions:
1. Check this guide first
2. Review your request history
3. Contact your system administrator
4. Check system notifications for updates
