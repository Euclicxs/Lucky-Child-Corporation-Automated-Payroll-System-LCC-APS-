<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Handle Update Deductions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_deductions'])) {
    foreach ($_POST['deduction_amount'] as $id => $amount) {
        $stmt = $pdo->prepare("UPDATE deductions SET amount = ? WHERE id = ?");
        $stmt->execute([$amount, $id]);
    }
    header('Location: settings.php?success=Deductions updated');
    exit;
}

// Handle Add Deduction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_deduction'])) {
    $stmt = $pdo->prepare("INSERT INTO deductions (name, amount) VALUES (?, ?)");
    $stmt->execute([$_POST['deduction_name'], $_POST['deduction_amount']]);
    header('Location: settings.php?success=Deduction added');
    exit;
}

// Handle Delete Deduction
if (isset($_GET['delete_deduction'])) {
    $stmt = $pdo->prepare("DELETE FROM deductions WHERE id = ?");
    $stmt->execute([$_GET['delete_deduction']]);
    header('Location: settings.php?success=Deduction deleted');
    exit;
}

// Get all deductions
$deductions = $pdo->query("SELECT * FROM deductions ORDER BY name")->fetchAll();

// Get payroll settings
$payrollSettings = null;
try {
    $payrollSettings = $pdo->query("SELECT * FROM payroll_settings LIMIT 1")->fetch();
    if (!$payrollSettings) {
        // Create default settings if they don't exist
        $pdo->exec("INSERT INTO payroll_settings (rate_per_box, overtime_multiplier, payout_cycle_days) VALUES (22, 1.5, 3)");
        $payrollSettings = $pdo->query("SELECT * FROM payroll_settings LIMIT 1")->fetch();
    }
} catch (PDOException $e) {
    // Table doesn't exist yet, create it
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS payroll_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                rate_per_box DECIMAL(10, 2) DEFAULT 22.00,
                overtime_multiplier DECIMAL(3, 1) DEFAULT 1.5,
                payout_cycle_days INT DEFAULT 3,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
        $pdo->exec("INSERT INTO payroll_settings (rate_per_box, overtime_multiplier, payout_cycle_days) VALUES (22, 1.5, 3)");
        $payrollSettings = $pdo->query("SELECT * FROM payroll_settings LIMIT 1")->fetch();
    } catch (PDOException $e2) {
        // Fallback to default values
        $payrollSettings = [
            'rate_per_box' => 22,
            'overtime_multiplier' => 1.5,
            'payout_cycle_days' => 3
        ];
    }
}

// Handle Update Payroll Settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payroll_settings'])) {
    $stmt = $pdo->prepare("UPDATE payroll_settings SET rate_per_box = ?, overtime_multiplier = ?, payout_cycle_days = ?");
    $stmt->execute([$_POST['rate_per_box'], $_POST['overtime_multiplier'], $_POST['payout_cycle_days']]);
    header('Location: settings.php?success=Payroll settings updated');
    exit;
}

// Get operations status for today
$today = date('Y-m-d');

// Create employee_operations table if it doesn't exist
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS employee_operations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            date DATE NOT NULL,
            has_operation TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_emp_date (employee_id, date),
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        )
    ");
} catch (PDOException $e) {
    // Table might already exist
}

// Handle Update Operations Status (per employee)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_employee_operation'])) {
    $empId = $_POST['employee_id'];
    $hasOp = $_POST['has_operation'] === 'yes' ? 1 : 0;
    $stmt = $pdo->prepare("INSERT INTO employee_operations (employee_id, date, has_operation) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE has_operation = ?");
    $stmt->execute([$empId, $today, $hasOp, $hasOp]);
    header('Location: settings.php?success=Operation status updated for employee');
    exit;
}

// Get per-employee operation status for today
$empOpStatus = [];
$opStatusQuery = $pdo->prepare("SELECT employee_id, has_operation FROM employee_operations WHERE date = ?");
$opStatusQuery->execute([$today]);
foreach ($opStatusQuery->fetchAll() as $row) {
    $empOpStatus[$row['employee_id']] = $row['has_operation'];
}

// Get planters production for today
$production = $pdo->prepare("SELECT total_boxes FROM planters_production WHERE date = ?");
$production->execute([$today]);
$production = $production->fetch();

// Get count of planters present today
$plantersPresent = $pdo->prepare("
    SELECT COUNT(DISTINCT a.employee_id) as count
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE e.department = 'Planters' AND e.status = 'Active' AND a.date = ?
");
$plantersPresent->execute([$today]);
$plantersPresent = $plantersPresent->fetch()['count'] ?? 0;

// Get names of planters present today
$presentPlanters = $pdo->prepare("
    SELECT DISTINCT e.employee_code, e.first_name, e.last_name
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE e.department = 'Planters' AND e.status = 'Active' AND a.date = ?
    ORDER BY e.first_name, e.last_name
");
$presentPlanters->execute([$today]);
$presentPlanters = $presentPlanters->fetchAll();

// Get names of operations employees present today
$presentOperations = $pdo->prepare("
    SELECT DISTINCT e.employee_code, e.first_name, e.last_name, e.position
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE e.department = 'Operations' AND e.status = 'Active' AND a.date = ?
    ORDER BY e.first_name, e.last_name
");
$presentOperations->execute([$today]);
$presentOperations = $presentOperations->fetchAll();

// Handle Update Planters Production
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_production'])) {
    $stmt = $pdo->prepare("INSERT INTO planters_production (date, total_boxes) VALUES (?, ?) ON DUPLICATE KEY UPDATE total_boxes = ?");
    $stmt->execute([$today, $_POST['total_boxes'], $_POST['total_boxes']]);
    header('Location: settings.php?success=Production updated');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h2><i class="fas fa-cog me-2"></i>Settings</h2>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Payroll Calculation Rules -->
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5><i class="fas fa-calculator me-2"></i>Payroll Calculation Rules</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="mb-3">Calculation Formula:</h6>
                        <ul style="font-size: 0.95rem; line-height: 1.8;">
                            <li><strong>Total Payroll:</strong> Sum of (Total Boxes per Day ÷ Present Employees per Day × Rate per Box)</li>
                            <li><strong>Individual Pay:</strong> Per-day share applied only on days with attendance</li>
                            <li><strong>Overtime:</strong> 1.5x multiplier on overtime hours</li>
                            <li><strong>Payout Cycle:</strong> 1-3 working days</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="mb-3">Current Settings:</h6>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Rate per Box (₱)</label>
                                <input type="number" name="rate_per_box" class="form-control" value="<?= $payrollSettings['rate_per_box'] ?>" step="0.01" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Overtime Multiplier</label>
                                <input type="number" name="overtime_multiplier" class="form-control" value="<?= $payrollSettings['overtime_multiplier'] ?>" step="0.1" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Payout Cycle (Days)</label>
                                <input type="number" name="payout_cycle_days" class="form-control" value="<?= $payrollSettings['payout_cycle_days'] ?>" min="1" max="7" required>
                            </div>
                            <button type="submit" name="update_payroll_settings" class="btn btn-success btn-sm">
                                <i class="fas fa-save me-2"></i>Update Settings
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Deductions Management -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="fas fa-money-bill me-2"></i>Deductions Configuration</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="table-responsive mb-3">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Deduction Name</th>
                                            <th>Amount</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($deductions as $ded): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($ded['name']) ?></td>
                                            <td>
                                                <input type="number" name="deduction_amount[<?= $ded['id'] ?>]" class="form-control form-control-sm" value="<?= $ded['amount'] ?>" step="0.01">
                                            </td>
                                            <td>
                                                <a href="?delete_deduction=<?= $ded['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this deduction?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <button type="submit" name="update_deductions" class="btn btn-primary btn-sm">
                                <i class="fas fa-save me-2"></i>Update Deductions
                            </button>
                        </form>

                        <hr>

                        <h6 class="mt-4">Add New Deduction</h6>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Deduction Name</label>
                                <input type="text" name="deduction_name" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Amount</label>
                                <input type="number" name="deduction_amount" class="form-control" step="0.01" required>
                            </div>
                            <button type="submit" name="add_deduction" class="btn btn-success btn-sm">
                                <i class="fas fa-plus me-2"></i>Add Deduction
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Operations & Production -->
            <div class="col-md-6 mb-4">
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5><i class="fas fa-industry me-2"></i>Operations Status - <?= date('F d, Y') ?></h5>
                    </div>
                    <div class="card-body">

                        <!-- Operations Employees List -->
                        <h6 class="mb-3"><i class="fas fa-cogs me-2"></i>Present Operations Staff Today</h6>
                        <?php if (count($presentOperations) > 0): ?>
                            <div class="list-group">
                                <?php foreach ($presentOperations as $staff): 
                                    // Get employee ID for this staff member
                                    $staffIdQuery = $pdo->prepare("SELECT id FROM employees WHERE employee_code = ?");
                                    $staffIdQuery->execute([$staff['employee_code']]);
                                    $staffId = $staffIdQuery->fetchColumn();
                                    $staffHasOp = isset($empOpStatus[$staffId]) ? $empOpStatus[$staffId] : null;
                                ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars($staff['employee_code']) ?> • <?= htmlspecialchars($staff['position']) ?></small>
                                            </div>
                                            <div style="display: flex; gap: 6px;">
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="employee_id" value="<?= $staffId ?>">
                                                    <input type="hidden" name="has_operation" value="yes">
                                                    <button type="submit" name="update_employee_operation" class="btn <?= $staffHasOp === 1 ? 'btn-success' : 'btn-outline-success' ?> btn-sm" style="white-space: nowrap; font-size: 0.8rem; padding: 4px 10px;">
                                                        <i class="fas fa-check me-1"></i>With Op
                                                    </button>
                                                </form>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="employee_id" value="<?= $staffId ?>">
                                                    <input type="hidden" name="has_operation" value="no">
                                                    <button type="submit" name="update_employee_operation" class="btn <?= $staffHasOp === 0 ? 'btn-danger' : 'btn-outline-danger' ?> btn-sm" style="white-space: nowrap; font-size: 0.8rem; padding: 4px 10px;">
                                                        <i class="fas fa-times me-1"></i>No Op
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle me-2"></i>No operations staff present today
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body p-0">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 20px; border-bottom: 1px solid #e9ecef;">
                            <h3 style="margin: 0; font-weight: 600; color: #333;"><?= date('M d, Y') ?></h3>
                            <span style="background-color: #e9ecef; color: #666; padding: 6px 12px; border-radius: 20px; font-size: 0.9rem;"><?= $plantersPresent ?> present</span>
                        </div>
                        <form method="POST" style="padding: 20px;">
                            <div class="mb-3">
                                <input type="number" name="total_boxes" class="form-control form-control-lg" value="<?= $production['total_boxes'] ?? 0 ?>" required style="font-size: 1.5rem; padding: 12px; border: 1px solid #ddd; border-radius: 6px;">
                            </div>
                            <div style="color: #999; font-size: 0.95rem; margin-bottom: 15px;">Boxes ÷ present × rate per box</div>
                            <button type="submit" name="update_production" class="btn btn-primary" style="padding: 10px 20px; font-size: 1rem;">
                                <i class="fas fa-save me-2"></i>Update Production
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Present Planters List -->
                <div class="card mt-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Present Planters Today</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($presentPlanters) > 0): ?>
                            <div class="list-group">
                                <?php foreach ($presentPlanters as $planter): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($planter['first_name'] . ' ' . $planter['last_name']) ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars($planter['employee_code']) ?></small>
                                            </div>
                                            <span class="badge bg-success">Present</span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle me-2"></i>No planters present today
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
