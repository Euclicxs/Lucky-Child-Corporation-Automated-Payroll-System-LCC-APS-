<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header('Location: employees.php');
    exit;
}

$employee = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
$employee->execute([$id]);
$employee = $employee->fetch();

if (!$employee) {
    header('Location: employees.php?error=Employee not found');
    exit;
}

// Create uploads directory if it doesn't exist
$uploadsDir = '../uploads/employees/';
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_employee'])) {
    $photoPath = $employee['photo_path'];
    
    // Handle photo upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $photoFile = $_FILES['photo'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        
        if (in_array($photoFile['type'], $allowedTypes)) {
            // Delete old photo if exists
            if ($photoPath && file_exists($photoPath)) {
                unlink($photoPath);
            }
            
            $filename = $employee['employee_code'] . '_' . time() . '.' . pathinfo($photoFile['name'], PATHINFO_EXTENSION);
            $filepath = $uploadsDir . $filename;
            
            if (move_uploaded_file($photoFile['tmp_name'], $filepath)) {
                $photoPath = 'uploads/employees/' . $filename;
            }
        }
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE employees SET first_name = ?, last_name = ?, gender = ?, birthdate = ?, department = ?, position = ?, hiring_date = ?, basic_salary = ?, photo_path = ? WHERE id = ?");
        $stmt->execute([
            $_POST['first_name'],
            $_POST['last_name'],
            $_POST['gender'],
            $_POST['birthdate'],
            $_POST['department'],
            $_POST['position'],
            $_POST['hiring_date'],
            $_POST['basic_salary'] ?? 0,
            $photoPath,
            $id
        ]);
    } catch (PDOException $e) {
        // If photo_path column doesn't exist, update without it
        $stmt = $pdo->prepare("UPDATE employees SET first_name = ?, last_name = ?, gender = ?, birthdate = ?, department = ?, position = ?, hiring_date = ?, basic_salary = ? WHERE id = ?");
        $stmt->execute([
            $_POST['first_name'],
            $_POST['last_name'],
            $_POST['gender'],
            $_POST['birthdate'],
            $_POST['department'],
            $_POST['position'],
            $_POST['hiring_date'],
            $_POST['basic_salary'] ?? 0,
            $id
        ]);
    }
    
    header('Location: employees.php?success=Employee updated successfully');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Employee - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="mb-4">
            <a href="employees.php" class="btn btn-secondary mb-3">
                <i class="fas fa-arrow-left me-2"></i>Back to Employees
            </a>
            <h2><i class="fas fa-user-edit me-2"></i>Edit Employee</h2>
        </div>

        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Employee Code</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($employee['employee_code']) ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <input type="text" class="form-control" value="<?= $employee['status'] ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($employee['first_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($employee['last_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select" required>
                                <option value="Male" <?= $employee['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= $employee['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Birthdate</label>
                            <input type="date" name="birthdate" class="form-control" value="<?= $employee['birthdate'] ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <select name="department" class="form-select" required id="deptSelect">
                                <option value="Operations" <?= $employee['department'] === 'Operations' ? 'selected' : '' ?>>Operations</option>
                                <option value="Planters" <?= $employee['department'] === 'Planters' ? 'selected' : '' ?>>Planters</option>
                                <option value="Office" <?= $employee['department'] === 'Office' ? 'selected' : '' ?>>Office</option>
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
                            <input type="date" name="hiring_date" class="form-control" value="<?= $employee['hiring_date'] ?>" required>
                        </div>
                        <div class="col-md-6" id="salaryField" style="display:<?= $employee['department'] === 'Office' ? 'block' : 'none' ?>;">
                            <label class="form-label">Basic Salary (Office only)</label>
                            <input type="number" name="basic_salary" class="form-control" value="<?= $employee['basic_salary'] ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Employee Photo</label>
                            <input type="file" name="photo" class="form-control" accept="image/*" id="photoInput">
                            <small class="text-muted">Upload a new photo to replace the current one (JPG, PNG, GIF)</small>
                            <?php if ($employee['photo_path']): ?>
                            <div class="mt-2">
                                <p><strong>Current Photo:</strong></p>
                                <img src="../<?= htmlspecialchars($employee['photo_path']) ?>" alt="Employee Photo" style="max-width: 150px; border-radius: 8px;">
                            </div>
                            <?php endif; ?>
                            <div id="photoPreview" class="mt-2" style="display:none;">
                                <p><strong>New Photo Preview:</strong></p>
                                <img id="previewImg" src="" alt="Preview" style="max-width: 150px; border-radius: 8px;">
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" name="update_employee" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Changes
                        </button>
                        <a href="employees.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const positionsByDepartment = {
            'Operations': ['Mechanics', 'Carpenter', 'Welder', 'Operator', 'Driver'],
            'Planters': ['Banana Packer', 'Crew'],
            'Office': ['Secretary', 'Cook']
        };

        function updatePositionOptions(department) {
            const positionSelect = document.getElementById('positionSelect');
            const positions = positionsByDepartment[department] || [];
            const currentPosition = '<?= htmlspecialchars($employee['position']) ?>';
            
            // Clear existing options
            positionSelect.innerHTML = '<option value="">Select Position</option>';
            
            // Add new options
            positions.forEach(position => {
                const option = document.createElement('option');
                option.value = position;
                option.textContent = position;
                if (position === currentPosition) {
                    option.selected = true;
                }
                positionSelect.appendChild(option);
            });
        }

        // Initialize position dropdown on page load
        document.addEventListener('DOMContentLoaded', function() {
            const department = document.getElementById('deptSelect').value;
            updatePositionOptions(department);
        });

        document.getElementById('deptSelect').addEventListener('change', function() {
            updatePositionOptions(this.value);
            document.getElementById('salaryField').style.display = this.value === 'Office' ? 'block' : 'none';
        });

        // Photo preview
        document.getElementById('photoInput').addEventListener('change', function(e) {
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
    </script>
</body>
</html>
