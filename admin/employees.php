<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Create uploads directory if it doesn't exist
$uploadsDir = '../uploads/employees/';
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
}

// Handle Add Employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee'])) {
    // Validate required fields
    $requiredFields = ['first_name', 'last_name', 'gender', 'birthdate', 'department', 'position', 'hiring_date'];
    $validationError = null;
    
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            $validationError = "All fields are required. Missing: " . str_replace('_', ' ', $field);
            break;
        }
    }
    
    // Check if photo is provided
    $photoProvided = (isset($_POST['photo_data']) && !empty($_POST['photo_data'])) || 
                     (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK);
    
    if (!$photoProvided) {
        $validationError = "Employee photo is required. Please upload or take a photo.";
    }
    
    if ($validationError) {
        $error = $validationError;
    } else {
        $code = 'EMP' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $photoPath = null;
        $photoSaveError = null;
        
        // Handle camera photo (base64)
        if (isset($_POST['photo_data']) && !empty($_POST['photo_data'])) {
            $imageData = str_replace('data:image/png;base64,', '', $_POST['photo_data']);
            $imageData = str_replace(' ', '+', $imageData);
            $decodedImage = base64_decode($imageData);
            
            $filename = $code . '_' . time() . '.png';
            $filepath = $uploadsDir . $filename;
            
            if (file_put_contents($filepath, $decodedImage)) {
                $photoPath = 'uploads/employees/' . $filename;
            } else {
                $photoSaveError = 'Failed to save camera photo';
            }
        }
        // Handle photo upload
        elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $photoFile = $_FILES['photo'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            
            if (in_array($photoFile['type'], $allowedTypes)) {
                $filename = $code . '_' . time() . '.' . pathinfo($photoFile['name'], PATHINFO_EXTENSION);
                $filepath = $uploadsDir . $filename;
                
                if (move_uploaded_file($photoFile['tmp_name'], $filepath)) {
                    $photoPath = 'uploads/employees/' . $filename;
                } else {
                    $photoSaveError = 'Failed to move uploaded photo';
                }
            } else {
                $photoSaveError = 'Invalid photo file type';
            }
        }
        
        // Insert employee
        try {
            $stmt = $pdo->prepare("INSERT INTO employees (employee_code, first_name, last_name, gender, birthdate, department, position, hiring_date, basic_salary, photo_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $code,
                $_POST['first_name'],
                $_POST['last_name'],
                $_POST['gender'],
                $_POST['birthdate'],
                $_POST['department'],
                $_POST['position'],
                $_POST['hiring_date'],
                $_POST['basic_salary'] ?? 0,
                $photoPath,
                'Active'
            ]);
        } catch (PDOException $e) {
            error_log('employees insert error: ' . $e->getMessage());
            throw $e;
        }
        
        if ($photoSaveError) {
            error_log('Employee photo not saved for ' . $code . ': ' . $photoSaveError);
        }
        
        // Create user account with employee_code as password
        $password = password_hash($code, PASSWORD_DEFAULT);
        $baseUsername = strtolower($_POST['first_name'] . '.' . $_POST['last_name']);
        $username = $baseUsername;
        $suffix = 1;
        $checkUser = $pdo->prepare("SELECT 1 FROM users WHERE username = ?");
        while (true) {
            $checkUser->execute([$username]);
            if ($checkUser->fetchColumn() === false) {
                break;
            }
            $suffix++;
            $username = $baseUsername . $suffix;
        }

        $stmt = $pdo->prepare("INSERT INTO users (employee_code, username, password, role) VALUES (?, ?, ?, 'employee')");
        $stmt->execute([$code, $username, $password]);
        
        header('Location: employees.php?success=Employee added successfully');
        exit;
    }
}

// Handle Delete (fallback - soft delete)
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("UPDATE employees SET status = 'Inactive' WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: employees.php?success=Employee removed (Inactive)');
    exit;
}

// Search
$search = $_GET['search'] ?? '';
$params = [];
$filterSql = '';
if (!empty($search)) {
    $filterSql = " AND (first_name LIKE ? OR last_name LIKE ? OR employee_code LIKE ? OR department LIKE ?)";
    $params = array_fill(0, 4, "%$search%");
}
 
$activeStmt = $pdo->prepare("SELECT * FROM employees WHERE status = 'Active' $filterSql ORDER BY created_at DESC");
$activeStmt->execute($params);
$activeEmployees = $activeStmt->fetchAll();
 
$inactiveStmt = $pdo->prepare("SELECT * FROM employees WHERE status = 'Inactive' $filterSql ORDER BY created_at DESC");
$inactiveStmt->execute($params);
$inactiveEmployees = $inactiveStmt->fetchAll();

// Calculate days present for each active employee
foreach ($activeEmployees as &$emp) {
    $daysStmt = $pdo->prepare("SELECT COUNT(*) as days_present FROM attendance WHERE employee_id = ? AND time_in IS NOT NULL");
    $daysStmt->execute([$emp['id']]);
    $result = $daysStmt->fetch();
    $emp['days_present'] = $result['days_present'] ?? 0;
}
unset($emp);
 
// Calculate days present for each inactive employee
foreach ($inactiveEmployees as &$emp) {
    $daysStmt = $pdo->prepare("SELECT COUNT(*) as days_present FROM attendance WHERE employee_id = ? AND time_in IS NOT NULL");
    $daysStmt->execute([$emp['id']]);
    $result = $daysStmt->fetch();
    $emp['days_present'] = $result['days_present'] ?? 0;
}
unset($emp);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-users me-2"></i>Employee List</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus me-2"></i>Add Employee
            </button>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Search -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-10">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, code, or department..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Active Employees -->
        <div class="card mb-4">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-user-check me-2"></i>Active Employees (<?= count($activeEmployees) ?>)</h5>
                <button type="button" class="btn btn-outline-light btn-sm" id="viewAllActiveBtn">View All</button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="activeTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Age</th>
                                <th>Department</th>
                                <th>Position</th>
                                <th>Hiring Date</th>
                                <th>QR Code</th>
                                <th>Status</th>
                                <th>Days Present</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeEmployees as $emp): 
                                $age = date_diff(date_create($emp['birthdate']), date_create('today'))->y;
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($emp['employee_code']) ?></strong></td>
                                <td><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
                                <td>
                                    <i class="fas fa-<?= $emp['gender'] === 'Male' ? 'mars text-primary' : 'venus text-danger' ?>"></i>
                                    <?= $emp['gender'] ?>
                                </td>
                                <td><?= $age ?></td>
                                <td><span class="badge bg-info"><?= $emp['department'] ?></span></td>
                                <td><?= htmlspecialchars($emp['position']) ?></td>
                                <td><?= date('M d, Y', strtotime($emp['hiring_date'])) ?></td>
                                <td>
                                    <a href="qr_generator.php?emp_id=<?= $emp['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                </td>
                                <td>
                                    <span class="badge bg-success">Active</span>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?= $emp['days_present'] ?> days</span>
                                </td>
                                <td>
                                    <a href="edit_employee.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-warning" title="Edit Employee">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger remove-employee-btn" data-emp-id="<?= $emp['id'] ?>" title="Remove (Set Inactive)">
                                        <i class="fas fa-user-slash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Inactive Employees -->
        <div class="card">
            <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-user-slash me-2"></i>Inactive Employees (<?= count($inactiveEmployees) ?>)</h5>
                <button type="button" class="btn btn-outline-light btn-sm" id="viewAllInactiveBtn">View All</button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="inactiveTable">
                        <thead class="table-dark">
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Gender</th>
                                <th>Age</th>
                                <th>Department</th>
                                <th>Position</th>
                                <th>Hiring Date</th>
                                <th>QR Code</th>
                                <th>Status</th>
                                <th>Days Present</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inactiveEmployees as $emp): 
                                $age = date_diff(date_create($emp['birthdate']), date_create('today'))->y;
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($emp['employee_code']) ?></strong></td>
                                <td><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
                                <td>
                                    <i class="fas fa-<?= $emp['gender'] === 'Male' ? 'mars text-primary' : 'venus text-danger' ?>"></i>
                                    <?= $emp['gender'] ?>
                                </td>
                                <td><?= $age ?></td>
                                <td><span class="badge bg-info"><?= $emp['department'] ?></span></td>
                                <td><?= htmlspecialchars($emp['position']) ?></td>
                                <td><?= date('M d, Y', strtotime($emp['hiring_date'])) ?></td>
                                <td>
                                    <a href="qr_generator.php?emp_id=<?= $emp['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                </td>
                                <td>
                                    <span class="badge bg-danger">Inactive</span>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?= $emp['days_present'] ?> days</span>
                                </td>
                                <td>
                                    <a href="edit_employee.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-warning" title="Edit Employee">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-success activate-employee-btn" data-emp-id="<?= $emp['id'] ?>" title="Activate Employee">
                                        <i class="fas fa-user-check"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Employee Modal -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Employee</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">First Name</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Birthdate</label>
                                <input type="date" name="birthdate" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Department</label>
                                <select name="department" class="form-select" required id="deptSelect">
                                    <option value="">Select</option>
                                    <option value="Operations">Operations</option>
                                    <option value="Planters">Planters</option>
                                    <option value="Office">Office</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Position</label>
                                <select name="position" class="form-select" required id="positionSelect">
                                    <option value="">Select Position</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Hiring Date</label>
                                <input type="date" name="hiring_date" class="form-control" required>
                            </div>

                            <div class="col-md-6" id="salaryField" style="display:none;">
                                <label class="form-label">Basic Salary (Office only)</label>
                                <input type="number" name="basic_salary" class="form-control" value="510">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Employee Photo <span class="text-danger">*</span></label>
                                <ul class="nav nav-tabs mb-3" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-bs-toggle="tab" href="#uploadTab">Upload</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#cameraTab">Camera</a>
                                    </li>
                                </ul>
                                
                                <div class="tab-content">
                                    <!-- Upload Tab -->
                                    <div id="uploadTab" class="tab-pane fade show active">
                                        <input type="file" name="photo" class="form-control" accept="image/*" id="photoInput" required>
                                        <small class="text-muted">Upload a photo (JPG, PNG, GIF) - Required</small>
                                        <div id="photoPreview" class="mt-2" style="display:none;">
                                            <img id="previewImg" src="" alt="Preview" style="max-width: 150px; border-radius: 8px;">
                                        </div>
                                    </div>
                                    
                                    <!-- Camera Tab -->
                                    <div id="cameraTab" class="tab-pane fade">
                                        <div class="text-center">
                                            <video id="cameraVideo" width="100%" height="auto" style="border: 2px solid #007bff; border-radius: 8px; background: #000; display:none; margin-bottom: 10px;"></video>
                                            <canvas id="cameraCanvas" width="100%" height="auto" style="border: 2px solid #28a745; border-radius: 8px; background: #f8f9fa; display:none; margin-bottom: 10px;"></canvas>
                                            <div id="cameraLoading" class="spinner-border text-primary" role="status" style="display:none;">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <button type="button" class="btn btn-info w-100 mb-2" id="startCameraBtn">
                                                <i class="fas fa-camera me-2"></i>Start Camera
                                            </button>
                                            <div id="cameraButtonsGroup" style="display:none;">
                                                <button type="button" class="btn btn-success w-100 mb-2" id="capturePhotoBtn">
                                                    <i class="fas fa-camera-retro me-2"></i>Take Photo
                                                </button>
                                                <button type="button" class="btn btn-secondary w-100 mb-2" id="stopCameraBtn">
                                                    <i class="fas fa-stop me-2"></i>Stop Camera
                                                </button>
                                            </div>
                                            <button type="button" class="btn btn-warning w-100" id="retakeCameraBtn" style="display:none;">
                                                <i class="fas fa-redo me-2"></i>Retake Photo
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <input type="hidden" name="photo_data" id="photoData" value="">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_employee" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let addEmployeeCameraStream = null;

        // Position options by department
        const positionsByDepartment = {
            'Operations': ['Mechanics', 'Carpenter', 'Welder', 'Operator', 'Driver'],
            'Planters': ['Banana Packer', 'Crew'],
            'Office': ['Secretary', 'Cook']
        };

        // Wait for DOM to load
        document.addEventListener('DOMContentLoaded', function() {
            // Department selector
            const deptSelect = document.getElementById('deptSelect');
            const positionSelect = document.getElementById('positionSelect');
            
            if (deptSelect) {
                deptSelect.addEventListener('change', function() {
                    // Show/hide salary field for Office department
                    document.getElementById('salaryField').style.display = this.value === 'Office' ? 'block' : 'none';
                    
                    // Update position options
                    updatePositionOptions(this.value);
                });
            }

            // Photo preview
            const photoInput = document.getElementById('photoInput');
            if (photoInput) {
                photoInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            document.getElementById('previewImg').src = event.target.result;
                            document.getElementById('photoPreview').style.display = 'block';
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            // Camera button listeners
            const startBtn = document.getElementById('startCameraBtn');
            const captureBtn = document.getElementById('capturePhotoBtn');
            const stopBtn = document.getElementById('stopCameraBtn');
            const retakeBtn = document.getElementById('retakeCameraBtn');

            if (startBtn) startBtn.addEventListener('click', startAddEmployeeCamera);
            if (captureBtn) captureBtn.addEventListener('click', captureAddEmployeePhoto);
            if (stopBtn) stopBtn.addEventListener('click', stopAddEmployeeCamera);
            if (retakeBtn) retakeBtn.addEventListener('click', retakeAddEmployeePhoto);
        });

        // Soft-remove employee via API (no page refresh)
        document.addEventListener('DOMContentLoaded', function () {
            function showBanner(type, message) {
                const container = document.querySelector('.main-content');
                const alert = document.createElement('div');
                alert.className = `alert alert-${type} alert-dismissible fade show`;
                alert.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'} me-2"></i>${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
                container.insertBefore(alert, container.firstChild);
                setTimeout(() => {
                    alert.classList.remove('show');
                }, 5000);
            }

            document.querySelectorAll('.remove-employee-btn').forEach(btn => {
                btn.addEventListener('click', async function () {
                    const row = this.closest('tr');
                    const empId = this.getAttribute('data-emp-id');
                    if (!empId) return;
                    if (!confirm('Remove this employee? This will set status to Inactive.')) return;

                    const original = this.innerHTML;
                    this.disabled = true;
                    this.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>`;

                    try {
                        const res = await fetch('../api/delete_employee.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ employee_id: parseInt(empId, 10) })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            const statusCell = row.querySelector('td:nth-child(9) .badge');
                            if (statusCell) {
                                statusCell.classList.remove('bg-success');
                                statusCell.classList.add('bg-danger');
                                statusCell.textContent = 'Inactive';
                            }
                            // add Activate button if missing
                            const actionsCell = row.querySelector('td:nth-child(11)');
                            if (actionsCell && !row.querySelector('.activate-employee-btn')) {
                                const btn = document.createElement('button');
                                btn.type = 'button';
                                btn.className = 'btn btn-sm btn-success activate-employee-btn';
                                btn.setAttribute('data-emp-id', empId);
                                btn.title = 'Activate Employee';
                                btn.innerHTML = '<i class="fas fa-user-check"></i>';
                                actionsCell.insertBefore(btn, actionsCell.querySelector('.remove-employee-btn'));
                                // attach handler
                                attachActivateHandler(btn);
                            }
                            showBanner('success', 'Employee set to Inactive');
                        } else {
                            showBanner('danger', data.message || 'Failed to remove employee');
                            this.disabled = false;
                            this.innerHTML = original;
                        }
                    } catch (e) {
                        showBanner('danger', 'Network error. Please try again.');
                        this.disabled = false;
                        this.innerHTML = original;
                    }
                });
            });

            // Activate employee
            function attachActivateHandler(button) {
                button.addEventListener('click', async function () {
                    const row = this.closest('tr');
                    const empId = this.getAttribute('data-emp-id');
                    if (!empId) return;
                    if (!confirm('Activate this employee?')) return;

                    const original = this.innerHTML;
                    this.disabled = true;
                    this.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>`;

                    try {
                        const res = await fetch('../api/activate_employee.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ employee_id: parseInt(empId, 10) })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            const statusCell = row.querySelector('td:nth-child(9) .badge');
                            if (statusCell) {
                                statusCell.classList.remove('bg-danger');
                                statusCell.classList.add('bg-success');
                                statusCell.textContent = 'Active';
                            }
                            // remove activate button as now active
                            this.remove();
                            showBanner('success', 'Employee activated');
                        } else {
                            showBanner('danger', data.message || 'Failed to activate employee');
                            this.disabled = false;
                            this.innerHTML = original;
                        }
                    } catch (e) {
                        showBanner('danger', 'Network error. Please try again.');
                        this.disabled = false;
                        this.innerHTML = original;
                    }
                });
            }

            document.querySelectorAll('.activate-employee-btn').forEach(btn => attachActivateHandler(btn));
        });

        document.addEventListener('DOMContentLoaded', function () {
            function limitRows(tableId, limit) {
                const table = document.getElementById(tableId);
                if (!table) return;
                const rows = table.querySelectorAll('tbody tr');
                rows.forEach((row, idx) => {
                    row.style.display = idx < limit ? '' : 'none';
                });
                return rows.length;
            }
            function setupToggle(btnId, tableId, limit) {
                const btn = document.getElementById(btnId);
                if (!btn) return;
                const count = limitRows(tableId, limit);
                if (count <= limit) {
                    btn.style.display = 'none';
                    return;
                }
                btn.addEventListener('click', function () {
                    const table = document.getElementById(tableId);
                    const rows = table.querySelectorAll('tbody tr');
                    const isAllShown = Array.from(rows).every(r => r.style.display !== 'none');
                    if (isAllShown) {
                        rows.forEach((row, idx) => {
                            row.style.display = idx < limit ? '' : 'none';
                        });
                        this.textContent = 'View All';
                    } else {
                        rows.forEach(row => row.style.display = '');
                        this.textContent = 'View Less';
                    }
                });
            }
            setupToggle('viewAllActiveBtn', 'activeTable', 5);
            setupToggle('viewAllInactiveBtn', 'inactiveTable', 5);
        });

        // Camera functions for Add Employee
        async function startAddEmployeeCamera(e) {
            e.preventDefault();
            try {
                document.getElementById('cameraLoading').style.display = 'block';
                document.getElementById('startCameraBtn').style.display = 'none';
                
                addEmployeeCameraStream = await navigator.mediaDevices.getUserMedia({ 
                    video: { width: 400, height: 300 } 
                });
                
                const video = document.getElementById('cameraVideo');
                video.srcObject = addEmployeeCameraStream;
                video.style.display = 'block';
                
                // Wait for video to load before enabling capture button
                video.onloadedmetadata = function() {
                    video.play();
                    document.getElementById('cameraButtonsGroup').style.display = 'block';
                    document.getElementById('cameraLoading').style.display = 'none';
                };
                
                // Timeout fallback in case onloadedmetadata doesn't fire
                setTimeout(() => {
                    if (document.getElementById('cameraLoading').style.display !== 'none') {
                        document.getElementById('cameraButtonsGroup').style.display = 'block';
                        document.getElementById('cameraLoading').style.display = 'none';
                    }
                }, 2000);
                
            } catch (error) {
                document.getElementById('cameraLoading').style.display = 'none';
                document.getElementById('startCameraBtn').style.display = 'block';
                alert('Error accessing camera: ' + error.message + '\n\nMake sure you allow camera permissions.');
            }
        }

        function captureAddEmployeePhoto(e) {
            e.preventDefault();
            const video = document.getElementById('cameraVideo');
            const canvas = document.getElementById('cameraCanvas');
            const ctx = canvas.getContext('2d');
            
            // Check if video is ready
            if (video.videoWidth === 0 || video.videoHeight === 0) {
                alert('Camera is still loading. Please wait a moment and try again.');
                return;
            }
            
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0);
            
            canvas.style.display = 'block';
            video.style.display = 'none';
            
            document.getElementById('cameraButtonsGroup').style.display = 'none';
            document.getElementById('retakeCameraBtn').style.display = 'block';
            
            document.getElementById('photoData').value = canvas.toDataURL('image/png');
        }

        function retakeAddEmployeePhoto(e) {
            e.preventDefault();
            const video = document.getElementById('cameraVideo');
            const canvas = document.getElementById('cameraCanvas');
            
            canvas.style.display = 'none';
            video.style.display = 'block';
            
            document.getElementById('cameraButtonsGroup').style.display = 'block';
            document.getElementById('retakeCameraBtn').style.display = 'none';
        }

        // Update position options based on selected department
        function updatePositionOptions(department) {
            const positionSelect = document.getElementById('positionSelect');
            const positions = positionsByDepartment[department] || [];
            
            // Clear existing options
            positionSelect.innerHTML = '<option value="">Select Position</option>';
            
            // Add new options
            positions.forEach(position => {
                const option = document.createElement('option');
                option.value = position;
                option.textContent = position;
                positionSelect.appendChild(option);
            });
        }

        function stopAddEmployeeCamera(e) {
            e.preventDefault();
            if (addEmployeeCameraStream) {
                addEmployeeCameraStream.getTracks().forEach(track => track.stop());
            }
            document.getElementById('cameraVideo').style.display = 'none';
            document.getElementById('cameraCanvas').style.display = 'none';
            document.getElementById('startCameraBtn').style.display = 'block';
            document.getElementById('cameraButtonsGroup').style.display = 'none';
            document.getElementById('retakeCameraBtn').style.display = 'none';
        }
    </script>
</body>
</html>
