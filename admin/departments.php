<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

$departments = ['Operations', 'Planters', 'Office'];
$deptData = [];

foreach ($departments as $dept) {
    $employees = $pdo->prepare("SELECT * FROM employees WHERE department = ? ORDER BY first_name");
    $employees->execute([$dept]);
    $deptData[$dept] = $employees->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departments - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h2><i class="fas fa-sitemap me-2"></i>Departments</h2>
        
        <ul class="nav nav-tabs mb-4" role="tablist">
            <?php foreach ($departments as $i => $dept): ?>
            <li class="nav-item">
                <a class="nav-link <?= $i === 0 ? 'active' : '' ?>" data-bs-toggle="tab" href="#<?= strtolower($dept) ?>">
                    <i class="fas fa-building me-2"></i><?= $dept ?>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>

        <div class="tab-content">
            <?php foreach ($departments as $i => $dept): ?>
            <div id="<?= strtolower($dept) ?>" class="tab-pane fade <?= $i === 0 ? 'show active' : '' ?>">
                <div class="card">
                    <div class="card-header">
                        <h5><?= $dept ?> Department - <?= count($deptData[$dept]) ?> Employees</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($deptData[$dept])): ?>
                            <p class="text-muted">No employees in this department</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Code</th>
                                            <th>Name</th>
                                            <th>Position</th>
                                            <th>Age</th>
                                            <th>Hiring Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($deptData[$dept] as $emp):
                                            $age = date_diff(date_create($emp['birthdate']), date_create('today'))->y;
                                        ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($emp['employee_code']) ?></strong></td>
                                            <td><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
                                            <td><?= htmlspecialchars($emp['position']) ?></td>
                                            <td><?= $age ?></td>
                                            <td><?= date('M d, Y', strtotime($emp['hiring_date'])) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $emp['status'] === 'Active' ? 'success' : 'danger' ?>">
                                                    <?= $emp['status'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="edit_employee.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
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
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
