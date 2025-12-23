<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Get all advance payment requests
$filter = $_GET['filter'] ?? 'pending';
$where = '';

if ($filter === 'pending') {
    $where = "WHERE ap.status = 'Pending'";
} elseif ($filter === 'approved') {
    $where = "WHERE ap.status = 'Approved'";
} elseif ($filter === 'rejected') {
    $where = "WHERE ap.status = 'Rejected'";
}

$stmt = $pdo->prepare("
    SELECT ap.*, e.employee_code, e.first_name, e.last_name, e.hiring_date, e.department
    FROM advance_payments ap
    JOIN employees e ON ap.employee_id = e.id
    $where
    ORDER BY ap.requested_at DESC
");
$stmt->execute();
$advances = $stmt->fetchAll();

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending,
        COUNT(CASE WHEN status = 'Approved' THEN 1 END) as approved,
        COUNT(CASE WHEN status = 'Rejected' THEN 1 END) as rejected,
        SUM(CASE WHEN status = 'Approved' THEN amount ELSE 0 END) as total_approved
    FROM advance_payments
");
$stats = $statsStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advance Payments Management - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h2><i class="fas fa-money-bill-wave me-2"></i>Advance Payments Management</h2>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Pending</h5>
                        <h2 class="text-warning"><?= $stats['pending'] ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Approved</h5>
                        <h2 class="text-success"><?= $stats['approved'] ?></h2>
                        <small>₱<?= number_format($stats['total_approved'] ?? 0, 2) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Rejected</h5>
                        <h2 class="text-danger"><?= $stats['rejected'] ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Total</h5>
                        <h2><?= $stats['pending'] + $stats['approved'] + $stats['rejected'] ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="?filter=pending" class="btn btn-<?= $filter === 'pending' ? 'primary' : 'outline-primary' ?>">
                        <i class="fas fa-hourglass-half me-1"></i>Pending (<?= $stats['pending'] ?>)
                    </a>
                    <a href="?filter=approved" class="btn btn-<?= $filter === 'approved' ? 'success' : 'outline-success' ?>">
                        <i class="fas fa-check-circle me-1"></i>Approved (<?= $stats['approved'] ?>)
                    </a>
                    <a href="?filter=rejected" class="btn btn-<?= $filter === 'rejected' ? 'danger' : 'outline-danger' ?>">
                        <i class="fas fa-times-circle me-1"></i>Rejected (<?= $stats['rejected'] ?>)
                    </a>
                </div>
            </div>
        </div>

        <!-- Requests Table -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Advance Payment Requests</h5>
            </div>
            <div class="card-body">
                <?php if (empty($advances)): ?>
                    <p class="text-muted">No requests found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Employee</th>
                                    <th>Amount</th>
                                    <th>Reason</th>
                                    <th>Tenure</th>
                                    <th>Status</th>
                                    <th>Requested</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($advances as $advance): 
                                    $hireDate = new DateTime($advance['hiring_date']);
                                    $today = new DateTime();
                                    $interval = $today->diff($hireDate);
                                    $monthsEmployed = ($interval->y * 12) + $interval->m;
                                    $isEligible = $monthsEmployed >= 3;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($advance['employee_code']) ?></strong><br>
                                        <small><?= htmlspecialchars($advance['first_name'] . ' ' . $advance['last_name']) ?></small><br>
                                        <small class="text-muted"><?= $advance['department'] ?></small>
                                    </td>
                                    <td><strong>₱<?= number_format($advance['amount'], 2) ?></strong></td>
                                    <td><?= htmlspecialchars($advance['reason']) ?></td>
                                    <td>
                                        <?= $monthsEmployed ?> months
                                        <?php if (!$isEligible): ?>
                                            <br><span class="badge bg-warning">Not Eligible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $advance['status'] === 'Approved' ? 'success' : 
                                            ($advance['status'] === 'Rejected' ? 'danger' : 'warning')
                                        ?>">
                                            <?= $advance['status'] ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y H:i', strtotime($advance['requested_at'])) ?></td>
                                    <td>
                                        <?php if ($advance['status'] === 'Pending'): ?>
                                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approveModal<?= $advance['id'] ?>">
                                                <i class="fas fa-check me-1"></i>Approve
                                            </button>
                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $advance['id'] ?>">
                                                <i class="fas fa-times me-1"></i>Reject
                                            </button>
                                            <?php if (!$isEligible): ?>
                                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#emergencyModal<?= $advance['id'] ?>">
                                                    <i class="fas fa-exclamation me-1"></i>Emergency
                                                </button>
                                            <?php endif; ?>
                                            
                                            <!-- Approve Modal -->
                                            <div class="modal fade" id="approveModal<?= $advance['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-success text-white">
                                                            <h5 class="modal-title">Approve Advance Payment</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p><strong>Employee:</strong> <?= htmlspecialchars($advance['first_name'] . ' ' . $advance['last_name']) ?></p>
                                                            <p><strong>Amount:</strong> ₱<?= number_format($advance['amount'], 2) ?></p>
                                                            <p><strong>Reason:</strong> <?= htmlspecialchars($advance['reason']) ?></p>
                                                            <p><strong>Notes:</strong> <?= htmlspecialchars($advance['notes'] ?? 'None') ?></p>
                                                            <p class="text-muted"><small>This will be deducted from their next Saturday payment.</small></p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <form method="POST" action="advance_payment_process.php" style="display:inline;">
                                                                <input type="hidden" name="advance_id" value="<?= $advance['id'] ?>">
                                                                <input type="hidden" name="action" value="approve">
                                                                <button type="submit" class="btn btn-success">
                                                                    <i class="fas fa-check me-1"></i>Approve
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Reject Modal -->
                                            <div class="modal fade" id="rejectModal<?= $advance['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-danger text-white">
                                                            <h5 class="modal-title">Reject Advance Payment</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form method="POST" action="advance_payment_process.php">
                                                            <div class="modal-body">
                                                                <p><strong>Employee:</strong> <?= htmlspecialchars($advance['first_name'] . ' ' . $advance['last_name']) ?></p>
                                                                <p><strong>Amount:</strong> ₱<?= number_format($advance['amount'], 2) ?></p>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Rejection Reason</label>
                                                                    <textarea name="reject_reason" class="form-control" rows="3" required placeholder="Explain why this request is being rejected..."></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <input type="hidden" name="advance_id" value="<?= $advance['id'] ?>">
                                                                <input type="hidden" name="action" value="reject">
                                                                <button type="submit" class="btn btn-danger">
                                                                    <i class="fas fa-times me-1"></i>Reject
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Emergency Modal -->
                                            <?php if (!$isEligible): ?>
                                            <div class="modal fade" id="emergencyModal<?= $advance['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-info text-white">
                                                            <h5 class="modal-title">Emergency Advance Approval</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p><strong>Employee:</strong> <?= htmlspecialchars($advance['first_name'] . ' ' . $advance['last_name']) ?></p>
                                                            <p><strong>Tenure:</strong> <?= $monthsEmployed ?> months (requires 3 months)</p>
                                                            <p><strong>Amount:</strong> ₱<?= number_format($advance['amount'], 2) ?></p>
                                                            <p class="text-muted"><small>This approval will also grant this employee future advance payment eligibility.</small></p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <form method="POST" action="advance_payment_process.php" style="display:inline;">
                                                                <input type="hidden" name="advance_id" value="<?= $advance['id'] ?>">
                                                                <input type="hidden" name="action" value="emergency_approve">
                                                                <button type="submit" class="btn btn-info">
                                                                    <i class="fas fa-exclamation me-1"></i>Emergency Approve
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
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
