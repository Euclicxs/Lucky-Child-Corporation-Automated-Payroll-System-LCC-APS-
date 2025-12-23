<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/auto_setup_advance_payments.php';

// Handle AJAX requests for approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    try {
        $advanceId = intval($_POST['advance_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        
        if (!$advanceId || !$action) {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            exit;
        }
        
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE advance_payments SET status = 'Approved', admin_approval = TRUE, approved_at = NOW() WHERE id = ?");
            $stmt->execute([$advanceId]);
            echo json_encode(['success' => true, 'message' => 'Advance payment approved']);
        } elseif ($action === 'reject') {
            $rejectReason = $_POST['reject_reason'] ?? '';
            $stmt = $pdo->prepare("UPDATE advance_payments SET status = 'Rejected', approved_at = NOW(), reject_reason = ? WHERE id = ?");
            $stmt->execute([$rejectReason, $advanceId]);
            echo json_encode(['success' => true, 'message' => 'Advance payment rejected']);
        } elseif ($action === 'emergency') {
            $employeeId = intval($_POST['employee_id'] ?? 0);
            
            if (!$employeeId) {
                echo json_encode(['success' => false, 'message' => 'Invalid employee']);
                exit;
            }
            
            // Approve the advance
            $stmt = $pdo->prepare("UPDATE advance_payments SET status = 'Approved', admin_approval = TRUE, approved_at = NOW() WHERE id = ?");
            $stmt->execute([$advanceId]);
            
            // Allow emergency advance for this employee
            $stmt = $pdo->prepare("UPDATE employees SET advance_payment_allowed = TRUE WHERE id = ?");
            $stmt->execute([$employeeId]);
            
            echo json_encode(['success' => true, 'message' => 'Emergency advance payment approved']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Get all advance payment requests
$filter = $_GET['filter'] ?? 'pending';
$where = '';
$params = [];

if ($filter === 'pending') {
    $where = "WHERE ap.status = 'Pending'";
} elseif ($filter === 'approved') {
    $where = "WHERE ap.status = 'Approved'";
} elseif ($filter === 'rejected') {
    $where = "WHERE ap.status = 'Rejected'";
}

$stmt = $pdo->prepare("
    SELECT ap.*, e.employee_code, e.first_name, e.last_name, e.hiring_date, e.advance_payment_allowed
    FROM advance_payments ap
    JOIN employees e ON ap.employee_id = e.id
    $where
    ORDER BY ap.requested_at DESC
");
$stmt->execute($params);
$advances = $stmt->fetchAll();

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending,
        COUNT(CASE WHEN status = 'Approved' THEN 1 END) as approved,
        COUNT(CASE WHEN status = 'Rejected' THEN 1 END) as rejected,
        COUNT(CASE WHEN status = 'Deducted' THEN 1 END) as deducted,
        SUM(CASE WHEN status = 'Approved' THEN amount ELSE 0 END) as total_approved,
        SUM(CASE WHEN status = 'Deducted' THEN amount ELSE 0 END) as total_deducted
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

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Pending</h5>
                        <h2 class="text-warning"><?= $stats['pending'] ?></h2>
                        <small class="text-muted">Awaiting approval</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Approved</h5>
                        <h2 class="text-success"><?= $stats['approved'] ?></h2>
                        <small class="text-muted">₱<?= number_format($stats['total_approved'] ?? 0, 2) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Deducted</h5>
                        <h2 class="text-info"><?= $stats['deducted'] ?></h2>
                        <small class="text-muted">₱<?= number_format($stats['total_deducted'] ?? 0, 2) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Rejected</h5>
                        <h2 class="text-danger"><?= $stats['rejected'] ?></h2>
                        <small class="text-muted">Not approved</small>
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
                    <p class="text-muted">No advance payment requests found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Employee</th>
                                    <th>Amount</th>
                                    <th>Reason</th>
                                    <th>Notes</th>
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
                                        <small><?= htmlspecialchars($advance['first_name'] . ' ' . $advance['last_name']) ?></small>
                                    </td>
                                    <td><strong>₱<?= number_format($advance['amount'], 2) ?></strong></td>
                                    <td><?= htmlspecialchars($advance['reason']) ?></td>
                                    <td>
                                        <?php if (!empty($advance['notes'])): ?>
                                            <small><?= htmlspecialchars(substr($advance['notes'], 0, 50)) ?><?= strlen($advance['notes']) > 50 ? '...' : '' ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $monthsEmployed ?> months
                                        <?php if (!$isEligible && !$advance['advance_payment_allowed']): ?>
                                            <br><span class="badge bg-warning">Not Eligible</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $advance['status'] === 'Approved' ? 'success' : 
                                            ($advance['status'] === 'Rejected' ? 'danger' : 
                                            ($advance['status'] === 'Deducted' ? 'info' : 'warning'))
                                        ?>">
                                            <?= $advance['status'] ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($advance['requested_at'])) ?></td>
                                    <td>
                                        <?php if ($advance['status'] === 'Pending'): ?>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal<?= $advance['id'] ?>">
                                                    <i class="fas fa-check me-1"></i>Approve
                                                </button>
                                                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $advance['id'] ?>">
                                                    <i class="fas fa-times me-1"></i>Reject
                                                </button>
                                                <?php if (!$isEligible && !$advance['advance_payment_allowed']): ?>
                                                    <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#emergencyModal<?= $advance['id'] ?>">
                                                        <i class="fas fa-exclamation-triangle me-1"></i>Emergency
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Approve Modal -->
                                            <div class="modal fade" id="approveModal<?= $advance['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-success text-white">
                                                            <h5 class="modal-title">Approve Advance Payment</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p>Approve advance payment of <strong>₱<?= number_format($advance['amount'], 2) ?></strong> for <strong><?= htmlspecialchars($advance['first_name'] . ' ' . $advance['last_name']) ?></strong>?</p>
                                                            <p class="text-muted"><small>This will be deducted from their next Saturday payment.</small></p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="button" class="btn btn-success" onclick="handleApprove(<?= $advance['id'] ?>)">
                                                                <i class="fas fa-check me-1"></i>Approve
                                                            </button>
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
                                                        <div class="modal-body">
                                                            <p>Reject advance payment of <strong>₱<?= number_format($advance['amount'], 2) ?></strong> for <strong><?= htmlspecialchars($advance['first_name'] . ' ' . $advance['last_name']) ?></strong>?</p>
                                                            <div class="mb-3">
                                                                <label class="form-label">Reason for Rejection (optional)</label>
                                                                <textarea id="rejectReason<?= $advance['id'] ?>" class="form-control" rows="3" placeholder="Explain why this request is being rejected..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="button" class="btn btn-danger" onclick="handleReject(<?= $advance['id'] ?>)">
                                                                <i class="fas fa-times me-1"></i>Reject
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Emergency Modal -->
                                            <?php if (!$isEligible && !$advance['advance_payment_allowed']): ?>
                                            <div class="modal fade" id="emergencyModal<?= $advance['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-info text-white">
                                                            <h5 class="modal-title">Emergency Advance Approval</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p>Approve emergency advance payment of <strong>₱<?= number_format($advance['amount'], 2) ?></strong> for <strong><?= htmlspecialchars($advance['first_name'] . ' ' . $advance['last_name']) ?></strong>?</p>
                                                            <p class="text-muted"><small>This employee has only <?= $monthsEmployed ?> months of employment (requires 3 months). This approval will also allow them to request advances in the future.</small></p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="button" class="btn btn-info" onclick="handleEmergency(<?= $advance['id'] ?>, <?= $advance['employee_id'] ?>)">
                                                                <i class="fas fa-exclamation-triangle me-1"></i>Approve Emergency
                                                            </button>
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
    <script>
        function handleApprove(advanceId) {
            if (confirm('Are you sure you want to approve this advance payment?')) {
                submitAction(advanceId, 'approve', null);
            }
        }

        function handleReject(advanceId) {
            const reason = document.getElementById('rejectReason' + advanceId).value;
            if (confirm('Are you sure you want to reject this advance payment?')) {
                submitAction(advanceId, 'reject', reason);
            }
        }

        function handleEmergency(advanceId, employeeId) {
            if (confirm('Are you sure you want to approve this emergency advance payment?')) {
                submitAction(advanceId, 'emergency', null, employeeId);
            }
        }

        function submitAction(advanceId, action, rejectReason = null, employeeId = null) {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('advance_id', advanceId);
            formData.append('action', action);
            if (rejectReason) {
                formData.append('reject_reason', rejectReason);
            }
            if (employeeId) {
                formData.append('employee_id', employeeId);
            }

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Close any open modals
                    const modals = document.querySelectorAll('.modal.show');
                    modals.forEach(modal => {
                        const bsModal = bootstrap.Modal.getInstance(modal);
                        if (bsModal) bsModal.hide();
                    });

                    // Show success message and reload
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-success alert-dismissible fade show';
                    alertDiv.innerHTML = `
                        <i class="fas fa-check-circle me-2"></i>
                        ${data.message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    `;
                    
                    const mainContent = document.querySelector('.main-content');
                    mainContent.insertBefore(alertDiv, mainContent.firstChild);

                    // Determine the new filter based on action
                    let newFilter = 'pending';
                    if (action === 'approve' || action === 'emergency') {
                        newFilter = 'approved';
                    } else if (action === 'reject') {
                        newFilter = 'rejected';
                    }

                    // Reload the page after 1 second with the appropriate filter
                    setTimeout(() => {
                        window.location.href = window.location.pathname + '?filter=' + newFilter;
                    }, 1000);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }
    </script>
</body>
</html>
