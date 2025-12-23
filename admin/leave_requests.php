<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Handle absence request approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_leave'])) {
    $requestId = $_POST['leave_id'];
    $newStatus = $_POST['status'];
    
    // Check if request has already been updated (status is not Pending)
    $checkStmt = $pdo->prepare("SELECT status, employee_id FROM leave_requests WHERE id = ?");
    $checkStmt->execute([$requestId]);
    $currentRequest = $checkStmt->fetch();
    
    if ($currentRequest && $currentRequest['status'] === 'Pending') {
        $stmt = $pdo->prepare("
            UPDATE leave_requests 
            SET status = ?, admin_notes = ? 
            WHERE id = ?
        ");
        $stmt->execute([$newStatus, $_POST['admin_notes'] ?? null, $requestId]);

        // Ensure employee status stays Active when leave is approved
        if ($newStatus === 'Approved') {
            $updateEmp = $pdo->prepare("UPDATE employees SET status = 'Active' WHERE id = ?");
            $updateEmp->execute([$currentRequest['employee_id']]);
        }

        header('Location: leave_requests.php?success=Absence request updated');
        exit;
    } else {
        header('Location: leave_requests.php?error=This request has already been reviewed and cannot be updated again');
        exit;
    }
}

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_request'])) {
    $requestId = $_POST['request_id'];
    
    $stmt = $pdo->prepare("DELETE FROM leave_requests WHERE id = ?");
    $stmt->execute([$requestId]);
    
    header('Location: leave_requests.php?success=Absence request deleted successfully');
    exit;
}

// Get all leave requests with employee info
$filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

$query = "
    SELECT lr.*, e.employee_code, e.first_name, e.last_name, e.department
    FROM leave_requests lr
    JOIN employees e ON lr.employee_id = e.id
    WHERE 1=1
";

$params = [];

if ($filter !== 'all') {
    $query .= " AND lr.status = ?";
    $params[] = $filter;
}

if (!empty($search)) {
    $query .= " AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_code LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$query .= " ORDER BY lr.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$leaveRequests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absence Requests - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-file-alt me-2"></i>Absence Requests (Excuse Letters)</h2>
        </div>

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

        <!-- Search and Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row mb-3 g-3">
                    <div class="col-md-4">
                        <label class="form-label"><i class="fas fa-filter me-2"></i>Department</label>
                        <select id="departmentFilter" class="form-select" onchange="filterByDepartment()">
                            <option value="">All Departments</option>
                            <option value="Operations">Operations</option>
                            <option value="Planters">Planters</option>
                            <option value="Office">Office</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-search me-2"></i>Search Employee</label>
                        <form method="GET" class="d-flex gap-2">
                            <input type="text" name="search" class="form-control" placeholder="Search by employee name or code..." value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i>Search
                            </button>
                            <?php if (!empty($search)): ?>
                            <a href="leave_requests.php" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i>Clear
                            </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                <div class="btn-group" role="group">
                    <a href="?status=all<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-<?= $filter === 'all' ? 'primary' : 'outline-primary' ?>">
                        All (<?= count($leaveRequests) ?>)
                    </a>
                    <a href="?status=Pending<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-<?= $filter === 'Pending' ? 'warning' : 'outline-warning' ?>">
                        Pending
                    </a>
                    <a href="?status=Approved<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-<?= $filter === 'Approved' ? 'success' : 'outline-success' ?>">
                        Approved
                    </a>
                    <a href="?status=Rejected<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-<?= $filter === 'Rejected' ? 'danger' : 'outline-danger' ?>">
                        Rejected
                    </a>
                </div>
            </div>
        </div>

        <!-- Absence Requests Table -->
        <div class="card">
            <div class="card-body">
                <?php if (empty($leaveRequests)): ?>
                    <p class="text-muted text-center py-4">No absence requests found</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Employee</th>
                                    <th>Department</th>
                                    <th>Absence Type</th>
                                    <th>Dates</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leaveRequests as $leave): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($leave['employee_code']) ?></strong><br>
                                        <small><?= htmlspecialchars($leave['first_name'] . ' ' . $leave['last_name']) ?></small>
                                    </td>
                                    <td><span class="badge bg-info"><?= $leave['department'] ?></span></td>
                                    <td><?= htmlspecialchars($leave['leave_type']) ?></td>
                                    <td>
                                        <?= date('M d, Y', strtotime($leave['start_date'])) ?> - 
                                        <?= date('M d, Y', strtotime($leave['end_date'])) ?>
                                    </td>
                                    <td><small><?= htmlspecialchars(substr($leave['reason'] ?? '', 0, 50)) ?></small></td>
                                    <td>
                                        <span class="badge bg-<?= $leave['status'] === 'Approved' ? 'success' : ($leave['status'] === 'Rejected' ? 'danger' : 'warning') ?>">
                                            <?= $leave['status'] ?>
                                        </span>
                                    </td>
                                    <td><small><?= date('M d, Y', strtotime($leave['created_at'])) ?></small></td>
                                    <td>
                                        <?php if ($leave['status'] === 'Pending'): ?>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#leaveModal<?= $leave['id'] ?>">
                                            <i class="fas fa-edit me-1"></i>Review
                                        </button>
                                        <?php else: ?>
                                        <button class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#viewModal<?= $leave['id'] ?>" title="View Details">
                                            <i class="fas fa-eye me-1"></i>View
                                        </button>
                                        <?php endif; ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this request?');">
                                            <input type="hidden" name="request_id" value="<?= $leave['id'] ?>">
                                            <button type="submit" name="delete_request" class="btn btn-sm btn-outline-danger" title="Delete Request">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                <!-- Review Modal (for Pending requests) -->
                                <div class="modal fade" id="leaveModal<?= $leave['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">Review Absence Request (Excuse Letter)</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <p><strong>Employee:</strong> <?= htmlspecialchars($leave['first_name'] . ' ' . $leave['last_name']) ?></p>
                                                    <p><strong>Absence Type:</strong> <?= htmlspecialchars($leave['leave_type']) ?></p>
                                                    <p><strong>Dates:</strong> <?= date('F d, Y', strtotime($leave['start_date'])) ?> - <?= date('F d, Y', strtotime($leave['end_date'])) ?></p>
                                                    <p><strong>Reason/Excuse:</strong> <?= htmlspecialchars($leave['reason'] ?? 'N/A') ?></p>
                                                    <hr>
                                                    <div class="mb-3">
                                                        <label class="form-label">Status</label>
                                                        <select name="status" class="form-select" required>
                                                            <option value="Pending" <?= $leave['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                            <option value="Approved" <?= $leave['status'] === 'Approved' ? 'selected' : '' ?>>Approved</option>
                                                            <option value="Rejected" <?= $leave['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Admin Notes</label>
                                                        <textarea name="admin_notes" class="form-control" rows="3" placeholder="Add notes for employee"><?= htmlspecialchars($leave['admin_notes'] ?? '') ?></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    <input type="hidden" name="leave_id" value="<?= $leave['id'] ?>">
                                                    <button type="submit" name="update_leave" class="btn btn-primary">
                                                        <i class="fas fa-save me-2"></i>Update Status
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- View Modal (for already reviewed requests) -->
                                <div class="modal fade" id="viewModal<?= $leave['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-<?= $leave['status'] === 'Approved' ? 'success' : 'danger' ?> text-white">
                                                <h5 class="modal-title">
                                                    <i class="fas fa-<?= $leave['status'] === 'Approved' ? 'check-circle' : 'times-circle' ?> me-2"></i>
                                                    Absence Request - <?= $leave['status'] ?>
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="alert alert-<?= $leave['status'] === 'Approved' ? 'success' : 'danger' ?>">
                                                    <strong>This request has already been reviewed and cannot be updated again.</strong>
                                                </div>
                                                <p><strong>Employee:</strong> <?= htmlspecialchars($leave['first_name'] . ' ' . $leave['last_name']) ?></p>
                                                <p><strong>Absence Type:</strong> <?= htmlspecialchars($leave['leave_type']) ?></p>
                                                <p><strong>Dates:</strong> <?= date('F d, Y', strtotime($leave['start_date'])) ?> - <?= date('F d, Y', strtotime($leave['end_date'])) ?></p>
                                                <p><strong>Reason/Excuse:</strong> <?= htmlspecialchars($leave['reason'] ?? 'N/A') ?></p>
                                                <hr>
                                                <p><strong>Status:</strong> <span class="badge bg-<?= $leave['status'] === 'Approved' ? 'success' : 'danger' ?>"><?= $leave['status'] ?></span></p>
                                                <?php if ($leave['admin_notes']): ?>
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
    <script>
        function filterByDepartment() {
            const selectedDept = document.getElementById('departmentFilter').value;
            const rows = document.querySelectorAll('table tbody tr');
            
            rows.forEach(row => {
                const deptBadge = row.querySelector('.badge.bg-info')?.textContent.trim() || '';
                
                if (selectedDept === '' || deptBadge === selectedDept) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
