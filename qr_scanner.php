<?php
session_start();
require_once 'config/database.php';

// Handle attendance recording via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['employee_code'])) {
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
    <title>QR Scanner - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://unpkg.com/html5-qrcode" defer></script>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .scanner-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            max-width: 500px;
            width: 100%;
        }
        .scanner-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .scanner-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 10px;
        }
        .scanner-header p {
            color: #6b7280;
            font-size: 14px;
        }
        .scanner-icon {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 15px;
        }
        #qrReader {
            width: 100%;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        #qrPlaceholder {
            border: 3px dashed #e5e7eb;
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            color: #9ca3af;
            margin-bottom: 20px;
            background-color: #f9fafb;
        }
        #qrPlaceholder i {
            font-size: 48px;
            margin-bottom: 15px;
            display: block;
            color: #d1d5db;
        }
        .btn-scanner {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }
        .btn-start {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }
        .btn-start:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
            color: white;
        }
        .btn-stop {
            background-color: #ef4444;
            border: none;
            color: white;
        }
        .btn-stop:hover {
            background-color: #dc2626;
            color: white;
        }
        .result-message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .result-success {
            background-color: #d1fae5;
            border: 1px solid #6ee7b7;
            color: #065f46;
        }
        .result-error {
            background-color: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
        }
        .employee-info {
            background-color: #f3f4f6;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }
        .employee-info h6 {
            color: #6b7280;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .employee-name {
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
        }
        .employee-code {
            font-size: 14px;
            color: #6b7280;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
        }
        .badge-time-in {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .badge-time-out {
            background-color: #fef3c7;
            color: #92400e;
        }
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }
        .loading-box {
            background: white;
            padding: 50px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        .spinner {
            border: 4px solid #f3f4f6;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .loading-box h3 {
            color: #1f2937;
            margin-bottom: 10px;
            font-weight: 700;
        }
        .loading-box p {
            color: #6b7280;
            margin: 0;
        }
        .cooldown-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .cooldown-box {
            background: white;
            padding: 40px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        .cooldown-box i {
            font-size: 48px;
            color: #10b981;
            margin-bottom: 15px;
            display: block;
        }
        .cooldown-box h3 {
            color: #1f2937;
            margin-bottom: 10px;
            font-weight: 700;
        }
        .cooldown-box p {
            color: #6b7280;
            margin-bottom: 20px;
        }
        .cooldown-timer {
            font-size: 56px;
            font-weight: 700;
            color: #667eea;
            margin: 20px 0;
        }
        .scanner-disabled {
            opacity: 0.6;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="scanner-container">
        <div class="scanner-header">
            <div class="scanner-icon">
                <i class="fas fa-qrcode"></i>
            </div>
            <h1>QR Scanner</h1>
            <p>Scan your QR code to record attendance</p>
        </div>

        <div id="qrScanResult" class="result-message"></div>

        <div class="mb-3">
            <label class="form-label"><i class="fas fa-search me-2"></i>Search Employee</label>
            <input type="text" id="employeeSearch" class="form-control" placeholder="Search by code or name...">
            <div id="searchResults" class="list-group mt-2" style="display: none; max-height: 200px; overflow-y: auto;"></div>
        </div>

        <div id="employeeInfo" class="employee-info">
            <h6>Employee</h6>
            <div class="employee-name" id="employeeName"></div>
            <div class="employee-code" id="employeeCode"></div>
            <div id="statusBadge"></div>
        </div>

        <div id="qrReader" style="display:none;"></div>
        <div id="qrPlaceholder">
            <i class="fas fa-camera-retro"></i>
            <p>Click "Start Scanner" to begin scanning</p>
        </div>

        <button type="button" class="btn btn-scanner btn-start" id="startBtn" onclick="startScanner()">
            <i class="fas fa-play me-2"></i>Start Scanner
        </button>
        <button type="button" class="btn btn-scanner btn-stop" id="stopBtn" onclick="stopScanner()" style="display:none;">
            <i class="fas fa-stop me-2"></i>Stop Scanner
        </button>

        <div class="back-link">
            <a href="index.php">
                <i class="fas fa-arrow-left me-2"></i>Back to Login
            </a>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-box">
            <div class="spinner"></div>
            <h3>Processing Attendance</h3>
            <p>Please wait...</p>
        </div>
    </div>

    <!-- Cooldown Overlay -->
    <div class="cooldown-overlay" id="cooldownOverlay">
        <div class="cooldown-box">
            <i class="fas fa-check-circle"></i>
            <h3>Attendance Recorded!</h3>
            <p>Please wait before scanning again</p>
            <div class="cooldown-timer" id="cooldownTimer">3</div>
            <p style="font-size: 12px; color: #9ca3af;">Scanning will resume automatically</p>
        </div>
    </div>

    <script>
        let qrScanner = null;
        let scanActive = false;
        let lastScannedCode = null;
        let scanCooldown = false;
        let allEmployees = [];
        let cooldownTimeRemaining = 0;
        let cooldownInterval = null;
        let processingRequest = false;

        window.addEventListener('load', function() {
            loadEmployees();
        });

        function loadEmployees() {
            fetch('api/get_employees_list.php')
                .then(response => response.json())
                .then(data => { allEmployees = data; })
                .catch(error => console.error('Error loading employees:', error));
        }

        document.getElementById('employeeSearch').addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase().trim();
            const resultsDiv = document.getElementById('searchResults');
            
            if (query.length < 1) {
                resultsDiv.style.display = 'none';
                return;
            }
            
            const filtered = allEmployees.filter(emp => 
                emp.employee_code.toLowerCase().includes(query) ||
                (emp.first_name + ' ' + emp.last_name).toLowerCase().includes(query)
            );
            
            if (filtered.length === 0) {
                resultsDiv.innerHTML = '<div class="list-group-item text-muted">No employees found</div>';
                resultsDiv.style.display = 'block';
                return;
            }
            
            resultsDiv.innerHTML = filtered.map(emp => `
                <button type="button" class="list-group-item list-group-item-action" onclick="selectEmployee('${emp.employee_code}', '${emp.first_name} ${emp.last_name}')">
                    <strong>${emp.employee_code}</strong> - ${emp.first_name} ${emp.last_name}
                </button>
            `).join('');
            resultsDiv.style.display = 'block';
        });

        function selectEmployee(code, name) {
            document.getElementById('employeeSearch').value = code;
            document.getElementById('searchResults').style.display = 'none';
            recordAttendance(code);
        }

        async function startScanner() {
            const placeholder = document.getElementById('qrPlaceholder');
            const readerEl = document.getElementById('qrReader');
            const resultDiv = document.getElementById('qrScanResult');
            const startBtn = document.getElementById('startBtn');
            const stopBtn = document.getElementById('stopBtn');

            if (!window.Html5Qrcode) {
                showResult('QR scanner library not loaded.', false);
                return;
            }

            try {
                resultDiv.style.display = 'none';
                placeholder.style.display = 'none';
                readerEl.style.display = 'block';
                startBtn.style.display = 'none';
                stopBtn.style.display = 'inline-block';

                qrScanner = new Html5Qrcode('qrReader');
                scanActive = true;
                scanCooldown = false;
                processingRequest = false;
                
                await qrScanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 250, height: 250 } },
                    decodedText => {
                        // Block all scans if processing, on cooldown, or scanner not active
                        if (processingRequest || scanCooldown || !scanActive) {
                            return;
                        }
                        
                        const code = decodedText.trim();
                        
                        // Prevent duplicate scans
                        if (code === lastScannedCode) {
                            return;
                        }
                        
                        // Set processing flag IMMEDIATELY
                        processingRequest = true;
                        lastScannedCode = code;
                        
                        // Show loading screen
                        showLoadingScreen();
                        
                        // Record attendance
                        recordAttendance(code);
                    },
                    errorMessage => {}
                );
            } catch (err) {
                showResult('Could not start scanner: ' + err.message, false);
                placeholder.style.display = 'block';
                readerEl.style.display = 'none';
                startBtn.style.display = 'inline-block';
                stopBtn.style.display = 'none';
            }
        }

        function stopScanner() {
            scanActive = false;
            const readerEl = document.getElementById('qrReader');
            const placeholder = document.getElementById('qrPlaceholder');
            const startBtn = document.getElementById('startBtn');
            const stopBtn = document.getElementById('stopBtn');

            if (qrScanner) {
                qrScanner.stop().catch(() => {}).finally(() => {
                    qrScanner.clear().catch(() => {});
                    qrScanner = null;
                });
            }

            readerEl.style.display = 'none';
            placeholder.style.display = 'block';
            startBtn.style.display = 'inline-block';
            stopBtn.style.display = 'none';
        }

        function showLoadingScreen() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            loadingOverlay.style.display = 'flex';
        }

        function hideLoadingScreen() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            loadingOverlay.style.display = 'none';
        }

        function startCooldown() {
            scanCooldown = true;
            cooldownTimeRemaining = 3;
            const overlay = document.getElementById('cooldownOverlay');
            const timerEl = document.getElementById('cooldownTimer');
            const readerEl = document.getElementById('qrReader');
            
            readerEl.classList.add('scanner-disabled');
            overlay.style.display = 'flex';
            timerEl.textContent = cooldownTimeRemaining;
            
            if (cooldownInterval) {
                clearInterval(cooldownInterval);
                cooldownInterval = null;
            }
            
            cooldownInterval = setInterval(() => {
                cooldownTimeRemaining--;
                timerEl.textContent = cooldownTimeRemaining;
                
                if (cooldownTimeRemaining <= 0) {
                    clearInterval(cooldownInterval);
                    cooldownInterval = null;
                    
                    overlay.style.display = 'none';
                    readerEl.classList.remove('scanner-disabled');
                    
                    scanCooldown = false;
                    processingRequest = false;
                    lastScannedCode = null;
                }
            }, 1000);
        }

        function recordAttendance(employeeCode) {
            const formData = new FormData();
            formData.append('employee_code', employeeCode);
            formData.append('method', 'QR Code');

            fetch('qr_scanner.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoadingScreen();
                
                if (data.success) {
                    const type = data.type === 'time_in' ? 'Time In' : 'Time Out';
                    showResult(`✓ ${type} recorded successfully!`, true);
                    fetchEmployeeInfo(employeeCode, data.type);
                    startCooldown();
                } else {
                    showResult('✗ ' + data.message, false);
                    processingRequest = false;
                    scanCooldown = false;
                }
            })
            .catch(error => {
                hideLoadingScreen();
                showResult('Error: ' + error.message, false);
                processingRequest = false;
                scanCooldown = false;
            });
        }

        function fetchEmployeeInfo(employeeCode, type) {
            fetch('api/get_employee.php?code=' + encodeURIComponent(employeeCode))
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const infoDiv = document.getElementById('employeeInfo');
                    const nameEl = document.getElementById('employeeName');
                    const codeEl = document.getElementById('employeeCode');
                    const badgeEl = document.getElementById('statusBadge');
                    
                    nameEl.textContent = data.name;
                    codeEl.textContent = 'Code: ' + data.code;
                    
                    const badgeClass = type === 'time_in' ? 'badge-time-in' : 'badge-time-out';
                    const badgeText = type === 'time_in' ? 'Time In' : 'Time Out';
                    badgeEl.innerHTML = `<span class="status-badge ${badgeClass}">${badgeText}</span>`;
                    
                    infoDiv.style.display = 'block';
                }
            })
            .catch(error => console.error('Error fetching employee info:', error));
        }

        function showResult(message, success) {
            const resultDiv = document.getElementById('qrScanResult');
            resultDiv.className = 'result-message ' + (success ? 'result-success' : 'result-error');
            resultDiv.innerHTML = message;
            resultDiv.style.display = 'block';
        }
    </script>
</body>
</html>
