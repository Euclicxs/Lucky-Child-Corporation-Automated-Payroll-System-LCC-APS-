<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Get all employees (remove duplicates)
$employees = $pdo->query("SELECT DISTINCT * FROM employees ORDER BY first_name")->fetchAll();

// Check if employee ID is passed from employees.php
$autoSelectEmpId = isset($_GET['emp_id']) ? (int)$_GET['emp_id'] : null;
$autoSelectEmployee = null;

if ($autoSelectEmpId) {
    foreach ($employees as $emp) {
        if ($emp['id'] == $autoSelectEmpId) {
            $autoSelectEmployee = $emp;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code List - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-qrcode me-2"></i>QR Code List</h2>
        </div>

        <!-- Search and Filter Bar -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-filter me-2"></i>Department</label>
                        <select id="departmentFilter" class="form-select">
                            <option value="">All Departments</option>
                            <option value="Operations">Operations</option>
                            <option value="Planters">Planters</option>
                            <option value="Office">Office</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-search me-2"></i>Search Employee</label>
                        <input type="text" id="employeeSearch" class="form-control" placeholder="Search by code or name...">
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5>QR Code Preview</h5>
                    </div>
                    <div class="card-body text-center">
                        <div id="qrcode" style="display:inline-block; padding: 20px; background: white; border-radius: 8px;"></div>
                        <div id="qrInfo" class="mt-3" style="display:none;">
                            <p><strong>Employee Code:</strong> <span id="qrEmpCode"></span></p>
                            <p><strong>Name:</strong> <span id="qrEmpName"></span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- All QR Codes for Printing -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5>All Employee QR Codes</h5>
                    </div>
                    <div class="card-body" id="allQRCodes" style="max-height: 600px; overflow-y: auto;">
                        <div class="row g-3" id="qrGrid">
                            <?php foreach ($employees as $emp): ?>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body text-center p-2">
                                        <div class="qr-container" id="qr-<?= $emp['id'] ?>" style="display:inline-block;"></div>
                                        <p class="mt-2 mb-0"><small><strong><?= htmlspecialchars($emp['employee_code']) ?></strong></small></p>
                                        <p class="mb-0"><small><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></small></p>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Generate QR codes for all employees on page load
        window.addEventListener('load', function() {
            const employees = <?= json_encode($employees) ?>;
            employees.forEach(emp => {
                const qrData = emp.employee_code;
                const container = document.getElementById('qr-' + emp.id);
                if (container) {
                    new QRCode(container, {
                        text: qrData,
                        width: 120,
                        height: 120,
                        colorDark: "#000000",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.H
                    });
                }
            });

            // Auto-generate QR if employee was passed from employees.php
            <?php if ($autoSelectEmployee): ?>
            setTimeout(() => {
                generateQRForEmployee(<?= $autoSelectEmployee['id'] ?>, '<?= htmlspecialchars($autoSelectEmployee['employee_code']) ?>', '<?= htmlspecialchars($autoSelectEmployee['first_name'] . ' ' . $autoSelectEmployee['last_name']) ?>');
            }, 500);
            <?php endif; ?>

            // Setup search functionality
            setupSearch();
        });

        function setupSearch() {
            const searchInput = document.getElementById('employeeSearch');
            const departmentFilter = document.getElementById('departmentFilter');
            const qrGrid = document.getElementById('qrGrid');
            const employees = <?= json_encode($employees) ?>;

            function filterCards() {
                const query = searchInput.value.toLowerCase().trim();
                const selectedDept = departmentFilter.value;
                const cards = qrGrid.querySelectorAll('.col-md-6');

                cards.forEach(card => {
                    const empCode = card.querySelector('strong')?.textContent.toLowerCase() || '';
                    const empName = card.querySelector('small:last-child')?.textContent.toLowerCase() || '';
                    
                    // Find employee data
                    const employee = employees.find(e => e.employee_code === empCode.toUpperCase());
                    const empDept = employee?.department || '';
                    
                    // Check search match
                    const searchMatch = query === '' || empCode.includes(query) || empName.includes(query);
                    
                    // Check department match
                    const deptMatch = selectedDept === '' || empDept === selectedDept;
                    
                    if (searchMatch && deptMatch) {
                        card.style.display = '';
                    } else {
                        card.style.display = 'none';
                    }
                });
            }

            searchInput.addEventListener('input', filterCards);
            departmentFilter.addEventListener('change', filterCards);
        }

        function generateQRForEmployee(empId, empCode, empName) {
            // Clear previous QR
            document.getElementById('qrcode').innerHTML = '';
            
            // Generate new QR
            new QRCode(document.getElementById('qrcode'), {
                text: empCode,
                width: 250,
                height: 250,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });

            // Show info
            document.getElementById('qrEmpCode').textContent = empCode;
            document.getElementById('qrEmpName').textContent = empName;
            document.getElementById('qrInfo').style.display = 'block';

            // Save QR code to database
            setTimeout(() => {
                const canvas = document.querySelector('#qrcode canvas');
                if (canvas) {
                    const qrImage = canvas.toDataURL('image/png');
                    
                    // Send to server to save
                    fetch('save_qr.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'employee_id=' + empId + '&qr_code=' + encodeURIComponent(qrImage)
                    })
                    .catch(error => console.error('Error:', error));
                }
            }, 500);
        }

        
    </script>
    <style media="print">body{display:none}</style>
</body>
</html>
