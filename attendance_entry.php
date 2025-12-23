<?php
session_start();
require_once 'config/database.php';

// Get all employees for dropdown
$employees = [];
try {
    $stmt = $pdo->query("SELECT id, employee_code, first_name, last_name FROM employees ORDER BY first_name, last_name");
    $employees = $stmt->fetchAll();
} catch (PDOException $e) {
    // Table might not exist
}

// Handle manual attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_attendance'])) {
    $employeeId = $_POST['employee_id'];
    $today = date('Y-m-d');
    $now = date('H:i:s');
    
    // Get employee info
    $empStmt = $pdo->prepare("SELECT id FROM employees WHERE id = ?");
    $empStmt->execute([$employeeId]);
    $employee = $empStmt->fetch();
    
    if ($employee) {
        // Check if attendance exists for today
        $checkStmt = $pdo->prepare("SELECT id, time_in, time_out FROM attendance WHERE employee_id = ? AND date = ?");
        $checkStmt->execute([$employeeId, $today]);
        $existing = $checkStmt->fetch();
        
        if (!$existing) {
            // First entry - record time_in
            $insertStmt = $pdo->prepare("
                INSERT INTO attendance (employee_id, date, time_in, method)
                VALUES (?, ?, ?, ?)
            ");
            $insertStmt->execute([$employeeId, $today, $now, 'Manual']);
            $successMessage = 'Time In recorded successfully';
        } elseif ($existing['time_in'] && !$existing['time_out']) {
            // Second entry - record time_out
            $updateStmt = $pdo->prepare("UPDATE attendance SET time_out = ?, method = ? WHERE id = ?");
            $updateStmt->execute([$now, 'Manual', $existing['id']]);
            $successMessage = 'Time Out recorded successfully';
        } else {
            $errorMessage = 'Attendance already completed for today';
        }
    } else {
        $errorMessage = 'Employee not found';
    }
}

// Handle AJAX for employee search
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search_employee'])) {
    $search = $_POST['search_employee'];
    $searchTerm = '%' . $search . '%';
    
    $stmt = $pdo->prepare("
        SELECT id, employee_code, first_name, last_name 
        FROM employees 
        WHERE employee_code LIKE ? OR first_name LIKE ? OR last_name LIKE ?
        ORDER BY first_name, last_name
        LIMIT 10
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $results = $stmt->fetchAll();
    
    echo json_encode($results);
    exit;
}

// Handle QR code attendance recording via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['employee_code']) && !isset($_POST['submit_attendance'])) {
    $employeeCode = $_POST['employee_code'];
    $method = $_POST['method'] ?? 'QR Code';
    
    // Get employee
    $empStmt = $pdo->prepare("SELECT id FROM employees WHERE employee_code = ?");
    $empStmt->execute([$employeeCode]);
    $employee = $empStmt->fetch();
    
    if (!$employee) {
        echo json_encode(['success' => false, 'message' => 'Employee not found']);
        exit;
    }
    
    $employeeId = $employee['id'];
    $today = date('Y-m-d');
    $now = date('H:i:s');
    
    // Check if attendance exists for today
    $checkStmt = $pdo->prepare("SELECT id, time_in, time_out FROM attendance WHERE employee_id = ? AND date = ?");
    $checkStmt->execute([$employeeId, $today]);
    $existing = $checkStmt->fetch();
    
    if (!$existing) {
        // First scan - record time_in
        $insertStmt = $pdo->prepare("
            INSERT INTO attendance (employee_id, date, time_in, method)
            VALUES (?, ?, ?, ?)
        ");
        $insertStmt->execute([$employeeId, $today, $now, $method]);
        echo json_encode(['success' => true, 'message' => 'Time In recorded', 'type' => 'time_in']);
    } elseif ($existing['time_in'] && !$existing['time_out']) {
        // Second scan - record time_out
        $updateStmt = $pdo->prepare("UPDATE attendance SET time_out = ?, method = ? WHERE id = ?");
        $updateStmt->execute([$now, $method, $existing['id']]);
        echo json_encode(['success' => true, 'message' => 'Time Out recorded', 'type' => 'time_out']);
    } else {
        // Already completed
        echo json_encode(['success' => false, 'message' => 'Attendance already completed for today']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Entry - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #ca8a04, #eab308, #facc15);
            min-height: 100vh;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .nav-tabs .nav-link {
            color: #666;
            border: none;
            border-bottom: 3px solid transparent;
            font-weight: 600;
        }
        .nav-tabs .nav-link.active {
            color: #ca8a04;
            border-bottom: 3px solid #ca8a04;
            background: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #ca8a04, #eab308);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #b8860b, #daa520);
        }
        .employee-item {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin: 5px 0;
            cursor: pointer;
            transition: all 0.3s;
        }
        .employee-item:hover {
            background: #f0f0f0;
            border-color: #ca8a04;
        }
        .selected-employee {
            background: #e8f4f8;
            border: 2px solid #ca8a04;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }
        .time-display {
            font-size: 2rem;
            font-weight: bold;
            color: #ca8a04;
            text-align: center;
        }
        .qr-container {
            text-align: center;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-white border-0 p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3 class="mb-1"><i class="fas fa-clock me-2"></i>Attendance Entry</h3>
                                <p class="text-muted mb-0">Current Date: <strong><?= date('F d, Y') ?></strong></p>
                            </div>
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Login
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <?php if (isset($successMessage)): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>
                                <?= htmlspecialchars($successMessage) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($errorMessage)): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?= htmlspecialchars($errorMessage) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Tabs -->
                        <ul class="nav nav-tabs mb-4" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="qr-tab" data-bs-toggle="tab" data-bs-target="#qr-content" type="button" role="tab">
                                    <i class="fas fa-qrcode me-2"></i>QR Scanner
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual-content" type="button" role="tab">
                                    <i class="fas fa-keyboard me-2"></i>Manual Input
                                </button>
                            </li>
                        </ul>

                        <!-- Tab Content -->
                        <div class="tab-content">
                            <!-- QR Scanner Tab -->
                            <div class="tab-pane fade show active" id="qr-content" role="tabpanel">
                                <div class="qr-container">
                                    <div id="qr-reader" style="width: 100%; max-width: 500px; margin: 0 auto;"></div>
                                    <div id="qr-result" class="mt-4"></div>
                                </div>
                            </div>

                            <!-- Manual Input Tab -->
                            <div class="tab-pane fade" id="manual-content" role="tabpanel">
                                <form method="POST">
                                    <div class="mb-4">
                                        <label class="form-label"><i class="fas fa-user me-2"></i>Select or Search Employee</label>
                                        <input type="text" id="employee-search" class="form-control form-control-lg" placeholder="Type employee name or code...">
                                        <div id="search-results" class="mt-2"></div>
                                    </div>

                                    <div id="selected-employee-info" style="display: none;">
                                        <div class="selected-employee">
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <p class="mb-1"><strong>Employee Code:</strong> <span id="emp-code"></span></p>
                                                    <p class="mb-1"><strong>Name:</strong> <span id="emp-name"></span></p>
                                                </div>
                                                <div class="col-md-4 text-end">
                                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearSelection()">
                                                        <i class="fas fa-times me-1"></i>Clear
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-4">
                                            <label class="form-label"><strong>Current Date & Time</strong></label>
                                            <div class="time-display">
                                                <div><?= date('F d, Y') ?></div>
                                                <div id="current-time" style="font-size: 1.5rem;"></div>
                                            </div>
                                        </div>

                                        <input type="hidden" id="employee_id" name="employee_id">
                                        <button type="submit" name="submit_attendance" class="btn btn-primary btn-lg w-100">
                                            <i class="fas fa-check-circle me-2"></i>Record Attendance
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.4/html5-qrcode.min.js"></script>
    <script>
        // Update current time
        function updateTime() {
            const now = new Date();
            document.getElementById('current-time').textContent = now.toLocaleTimeString('en-US', { hour12: true });
        }
        setInterval(updateTime, 1000);
        updateTime();

        // QR Scanner
        let html5QrcodeScanner = null;
        let isProcessing = false;

        document.getElementById('qr-tab').addEventListener('click', function() {
            setTimeout(function() {
                if (!html5QrcodeScanner) {
                    html5QrcodeScanner = new Html5Qrcode("qr-reader");
                    html5QrcodeScanner.start(
                        { facingMode: "environment" },
                        { fps: 10, qrbox: 250 },
                        onQrCodeSuccess,
                        onQrCodeError
                    );
                }
            }, 100);
        });

        function onQrCodeSuccess(decodedText) {
            if (isProcessing) return;
            isProcessing = true;
            
            // Stop scanning temporarily
            if (html5QrcodeScanner) {
                html5QrcodeScanner.pause();
            }

            recordAttendance(decodedText, 'QR Code');
        }

        function onQrCodeError(error) {
            // Ignore errors
        }

        function recordAttendance(employeeCode, method) {
            fetch('attendance_entry.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'employee_code=' + encodeURIComponent(employeeCode) + '&method=' + encodeURIComponent(method)
            })
            .then(response => response.json())
            .then(data => {
                const resultDiv = document.getElementById('qr-result');
                if (data.success) {
                    // Show success message with delay
                    resultDiv.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>' + data.message + '</div>';
                    
                    setTimeout(() => {
                        // Clear message and resume scanning
                        resultDiv.innerHTML = '';
                        isProcessing = false;
                        if (html5QrcodeScanner) {
                            html5QrcodeScanner.resume();
                        }
                    }, 3000); // 3 seconds delay before next scan
                } else {
                    resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>' + data.message + '</div>';
                    
                    setTimeout(() => {
                        // Clear error and resume scanning
                        resultDiv.innerHTML = '';
                        isProcessing = false;
                        if (html5QrcodeScanner) {
                            html5QrcodeScanner.resume();
                        }
                    }, 3000); // 3 seconds delay before next scan
                }
            })
            .catch(err => {
                const resultDiv = document.getElementById('qr-result');
                resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Error processing request</div>';
                
                setTimeout(() => {
                    resultDiv.innerHTML = '';
                    isProcessing = false;
                    if (html5QrcodeScanner) {
                        html5QrcodeScanner.resume();
                    }
                }, 3000);
            });
        }

        // Manual Input - Employee Search
        document.getElementById('employee-search').addEventListener('input', function() {
            const search = this.value.trim();
            if (search.length < 1) {
                document.getElementById('search-results').innerHTML = '';
                return;
            }

            fetch('attendance_entry.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'search_employee=' + encodeURIComponent(search)
            })
            .then(response => response.json())
            .then(data => {
                let html = '';
                data.forEach(emp => {
                    html += '<div class="employee-item" onclick="selectEmployee(' + emp.id + ', \'' + emp.employee_code + '\', \'' + emp.first_name + ' ' + emp.last_name + '\')">';
                    html += '<strong>' + emp.employee_code + '</strong> - ' + emp.first_name + ' ' + emp.last_name;
                    html += '</div>';
                });
                document.getElementById('search-results').innerHTML = html;
            });
        });

        function selectEmployee(id, code, name) {
            document.getElementById('employee_id').value = id;
            document.getElementById('emp-code').textContent = code;
            document.getElementById('emp-name').textContent = name;
            document.getElementById('employee-search').value = name;
            document.getElementById('search-results').innerHTML = '';
            document.getElementById('selected-employee-info').style.display = 'block';
        }

        function clearSelection() {
            document.getElementById('employee_id').value = '';
            document.getElementById('employee-search').value = '';
            document.getElementById('search-results').innerHTML = '';
            document.getElementById('selected-employee-info').style.display = 'none';
        }
    </script>
</body>
</html>
