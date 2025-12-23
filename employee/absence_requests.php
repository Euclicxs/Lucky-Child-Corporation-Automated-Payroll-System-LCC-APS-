<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Get employee info
$userStmt = $pdo->prepare("SELECT employee_code FROM users WHERE id = ?");
$userStmt->execute([$_SESSION['user_id']]);
$userRecord = $userStmt->fetch();
$employeeCode = $userRecord['employee_code'];

$employee = $pdo->prepare("SELECT * FROM employees WHERE employee_code = ?");
$employee->execute([$employeeCode]);
$emp = $employee->fetch();

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_request'])) {
    $requestId = $_POST['request_id'];
    
    // Verify the request belongs to this employee
    $verify = $pdo->prepare("SELECT employee_id FROM leave_requests WHERE id = ?");
    $verify->execute([$requestId]);
    $request = $verify->fetch();
    
    if ($request && $request['employee_id'] == $emp['id']) {
        $stmt = $pdo->prepare("DELETE FROM leave_requests WHERE id = ?");
        $stmt->execute([$requestId]);
        header('Location: absence_requests.php?success=Request deleted successfully');
        exit;
    }
}

// Get all absence requests for this employee
$leaveRequests = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM leave_requests 
        WHERE employee_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$emp['id']]);
    $leaveRequests = $stmt->fetchAll();
} catch (PDOException $e) {
    // Table might not exist yet
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Absence Requests - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
        }
        .navbar-brand {
            font-weight: 800;
            letter-spacing: 0.4px;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        .card-header {
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
            background-color: transparent;
        }
        .table th {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #6b7280;
            border-bottom: 2px solid #e5e7eb;
        }
        .badge {
            padding: 6px 10px;
            font-size: 11px;
            border-radius: 999px;
        }
        .container-fluid {
            max-width: 1400px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <i class="fas fa-building me-2"></i>LCC APS - Employee Portal
            </span>
            <div class="d-flex align-items-center gap-3">
                <div class="text-white">
                    <small class="d-block">Welcome back,</small>
                    <strong><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></strong>
                </div>
                <a href="dashboard.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
                <a href="../auth/logout.php" class="btn btn-danger btn-sm">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="mb-4">
            <h2><i class="fas fa-file-alt me-2"></i>My Absence Requests</h2>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Absence Requests Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-list me-2"></i>All Absence Requests</span>
                <span class="badge bg-primary"><?= count($leaveRequests) ?> requests</span>
            </div>
            <div class="card-body">
                <?php if (empty($leaveRequests)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No absence requests yet</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Absence Type</th>
                                    <th>Dates</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th>Admin Notes</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leaveRequests as $leave): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($leave['leave_type']) ?></strong>
                                    </td>
                                    <td>
                                        <small><?= date('M d, Y', strtotime($leave['start_date'])) ?> - <?= date('M d, Y', strtotime($leave['end_date'])) ?></small>
                                    </td>
                                    <td>
                                        <small><?= htmlspecialchars(substr($leave['reason'] ?? '', 0, 40)) ?><?= strlen($leave['reason'] ?? '') > 40 ? '...' : '' ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $leave['status'] === 'Approved' ? 'success' : ($leave['status'] === 'Rejected' ? 'danger' : 'warning') ?>">
                                            <?= $leave['status'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?= date('M d, Y', strtotime($leave['created_at'])) ?></small>
                                    </td>
                                    <td>
                                        <small><?= htmlspecialchars(substr($leave['admin_notes'] ?? 'N/A', 0, 30)) ?><?= strlen($leave['admin_notes'] ?? '') > 30 ? '...' : '' ?></small>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#viewModal<?= $leave['id'] ?>" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($leave['status'] === 'Pending'): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this request?');">
                                            <input type="hidden" name="request_id" value="<?= $leave['id'] ?>">
                                            <button type="submit" name="delete_request" class="btn btn-sm btn-outline-danger" title="Delete Request">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <!-- View Modal -->
                                <div class="modal fade" id="viewModal<?= $leave['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-<?= $leave['status'] === 'Approved' ? 'success' : ($leave['status'] === 'Rejected' ? 'danger' : 'warning') ?> text-white">
                                                <h5 class="modal-title">
                                                    <i class="fas fa-<?= $leave['status'] === 'Approved' ? 'check-circle' : ($leave['status'] === 'Rejected' ? 'times-circle' : 'clock') ?> me-2"></i>
                                                    Absence Request Details
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p><strong>Absence Type:</strong> <?= htmlspecialchars($leave['leave_type']) ?></p>
                                                <p><strong>Dates:</strong> <?= date('F d, Y', strtotime($leave['start_date'])) ?> - <?= date('F d, Y', strtotime($leave['end_date'])) ?></p>
                                                <p><strong>Reason:</strong> <?= htmlspecialchars($leave['reason'] ?? 'N/A') ?></p>
                                                <hr>
                                                <p><strong>Status:</strong> <span class="badge bg-<?= $leave['status'] === 'Approved' ? 'success' : ($leave['status'] === 'Rejected' ? 'danger' : 'warning') ?>"><?= $leave['status'] ?></span></p>
                                                <p><strong>Submitted:</strong> <?= date('F d, Y h:i A', strtotime($leave['created_at'])) ?></p>
                                                <?php if ($leave['admin_notes']): ?>
                                                <hr>
                                                <p><strong>Admin Notes:</strong></p>
                                                <p class="bg-light p-2 rounded"><?= htmlspecialchars($leave['admin_notes']) ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
