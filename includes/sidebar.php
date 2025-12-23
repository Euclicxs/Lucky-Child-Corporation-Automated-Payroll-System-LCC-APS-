<div class="sidebar bg-dark text-white" id="sidebar">

    <div class="sidebar-header text-center py-4 border-bottom border-secondary">
        <i class="fas fa-building fa-2x text-white"></i>
        <h5 class="mt-2 mb-0">Lucky child</h5>
        <small class="text-muted">Payroll System</small>

    </div>

    <nav class="nav flex-column py-3">
        <a href="dashboard.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
        </a>

        <a href="employees.php" class="nav-link text-white
         <?= basename($_SERVER['PHP_SELF']) == 'employees.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-users me-2"></i> Employee List
        </a>

        <a href="departments.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'departments.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-sitemap me-2"></i> Departments
        </a>

        <a href="attendance.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'attendance.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-clock me-2"></i> Attendance
        </a>

        <a href="qr_generator.php" class="nav-link text-white
         <?= basename($_SERVER['PHP_SELF']) == 'qr_generator.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-qrcode me-2"></i> QR Code List
        </a>

        <a href="payroll_calculator.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'payroll_calculator.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-calculator me-2"></i> Payroll Calculator
        </a>

        <a href="reports.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-chart-bar me-2"></i> Payroll Reports
        </a>

        <a href="daily_reports.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'daily_reports.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-calendar-day me-2"></i> Daily Reports
        </a>

        <a href="leave_calendar.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'leave_calendar.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-calendar-alt me-2"></i> Attendance Calendar
        </a>

        <a href="leave_requests.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'leave_requests.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-file-alt me-2"></i> Absence Requests
        </a>

        <a href="employee_payslips.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'employee_payslips.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-file-invoice-dollar me-2"></i> Employee Payslips
        </a>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'employee'): ?>
        <a href="advance_payment_request.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'advance_payment_request.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-money-bill-wave me-2"></i> Advance Payment
        </a>
        <a href="advance_payment_history.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'advance_payment_history.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-history me-2"></i> Advance History
        </a>
        <?php endif; ?>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="payment_schedule.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'payment_schedule.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-calendar-check me-2"></i> Payment Schedule
        </a>

        <a href="advance_payments_management.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'advance_payments_management.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-money-bill-wave me-2"></i> Advance Payments
        </a>

        <a href="employee_overtime_undertime.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'employee_overtime_undertime.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-hourglass-half me-2"></i> Overtime & Undertime
        </a>
        <?php endif; ?>

        <a href="settings.php" class="nav-link text-white 
        <?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-cog me-2"></i> Settings
        </a>

        <hr class="border-secondary">
        <a href="../auth/logout.php" class="nav-link text-white">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>

    </nav>
</div>



<style>

.sidebar{ 
    width: 250px; 
    height: 100vh; 
    position: fixed; 
    left: 0; 
    top: 0; 
    z-index: 100; 
    overflow-y: auto;
    overflow-x: hidden;
    
    /* Linear Gradient Background */
    background: linear-gradient(180deg, #ffcc00, #ff3d00);
}
.sidebar .nav-link { 
    padding: 12px 20px; 
    transition: all 0.3s; 
}
.sidebar .nav-link:hover { 
    background: rgba(255, 255, 255, 0.2);
}
.main-content { 
    margin-left: 250px; 
    padding: 20px; 
    min-height: 100vh; 
    background: #f8f9fa; 
}
.sidebar .nav-link.active {
    background: rgba(0, 0, 0, 0.25) !important;
    border-radius: 6px;
}

/* Invisible scrollbar for sidebar */
.sidebar::-webkit-scrollbar {
    width: 0;
    height: 0;
}

.sidebar {
    scrollbar-width: none;
    -ms-overflow-style: none;
}
</style>
