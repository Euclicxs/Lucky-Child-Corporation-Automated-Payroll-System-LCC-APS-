<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','office_admin'])) {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';
require_once '../includes/payroll_helpers.php';

$officeStartTime = '08:00:00'; // Standard start time used for status determination

function updateEmployeeStatus(PDO $pdo, int $employeeId, ?string $timeIn, string $officeStartTime): void {
    if (!$timeIn) {
        return; // Skip if no time_in captured yet
    }
    $status = ($timeIn > $officeStartTime) ? 'Late' : 'Active';
    $stmt = $pdo->prepare("UPDATE employees SET status = ? WHERE id = ?");
    $stmt->execute([$status, $employeeId]);
}



// Get attendance records for today or selected date
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$isOfficeAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'office_admin';
if ($isOfficeAdmin) {
    $attendance = $pdo->prepare("
        SELECT a.*, e.employee_code, e.first_name, e.last_name, e.department, e.position, e.id as employee_id
        FROM attendance a 
        JOIN employees e ON a.employee_id = e.id 
        WHERE a.date = ? AND e.department = ?
        ORDER BY a.time_in DESC
    ");
    $attendance->execute([$selectedDate, 'Office']);
} else {
    $attendance = $pdo->prepare("
        SELECT a.*, e.employee_code, e.first_name, e.last_name, e.department, e.position, e.id as employee_id
        FROM attendance a 
        JOIN employees e ON a.employee_id = e.id 
        WHERE a.date = ? 
        ORDER BY a.time_in DESC
    ");
    $attendance->execute([$selectedDate]);
}
$attendance = $attendance->fetchAll();

// Calculate overtime for each record
$standardWorkHours = 8; // Standard 8-hour workday
$presentEndTime = '08:30:00';
$lateCutoffTime = '10:00:00';
foreach ($attendance as &$record) {
    if ($record['time_in'] && $record['time_out']) {
        $timeIn = strtotime($record['time_in']);
        $timeOut = strtotime($record['time_out']);
        $hoursWorked = ($timeOut - $timeIn) / 3600; // Convert seconds to hours
        $record['calculated_overtime'] = max(0, $hoursWorked - $standardWorkHours);
    } else {
        $record['calculated_overtime'] = 0;
    }
}
unset($record);

// Get all employees for dropdown
$employees = [];
if ($isOfficeAdmin) {
    $stmt = $pdo->prepare("SELECT id, employee_code, first_name, last_name, department, position FROM employees WHERE department = ? ORDER BY first_name");
    $stmt->execute(['Office']);
    $employees = $stmt->fetchAll();
} else {
    $employees = $pdo->query("SELECT id, employee_code, first_name, last_name, department, position FROM employees ORDER BY first_name")->fetchAll();
}

// Calculate attendance statistics for the selected date
$totalEmployees = count($employees);
$presentCount = 0;
$lateCount = 0;
$absentCount = 0;

foreach ($attendance as $record) {
    if ($record['time_in']) {
        if ($record['time_in'] > $lateCutoffTime) {
            // Arrived after 10:00 AM -> Absent
        } elseif ($record['time_in'] > $presentEndTime) {
            $lateCount++;
        } else {
            $presentCount++;
        }
    }
}

$nowTime = date('H:i:s');
if ($selectedDate === date('Y-m-d')) {
    if ($nowTime <= '10:00:00') {
        $absentCount = 0;
    } else {
        $absentCount = max(0, $totalEmployees - $presentCount - $lateCount);
    }
} else {
    $absentCount = max(0, $totalEmployees - $presentCount - $lateCount);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-clock me-2"></i>Attendance Management</h2>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Date Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Select Date</label>
                        <input type="date" name="date" class="form-control" value="<?= $selectedDate ?>" onchange="this.form.submit()">
                    </div>
                </form>
            </div>
        </div>

        <!-- Attendance Statistics Chart -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Attendance Distribution - <?= date('F d, Y', strtotime($selectedDate)) ?></h5>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-4 text-center">
                        <div class="p-3 bg-success bg-opacity-10 rounded">
                            <h6 class="text-muted">Present</h6>
                            <h3 class="text-success"><?= $presentCount ?></h3>
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="p-3 bg-warning bg-opacity-10 rounded">
                            <h6 class="text-muted">Late</h6>
                            <h3 class="text-warning"><?= $lateCount ?></h3>
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="p-3 bg-danger bg-opacity-10 rounded">
                            <h6 class="text-muted">Absent</h6>
                            <h3 class="text-danger"><?= $absentCount ?></h3>
                        </div>
                    </div>
                </div>
                <div style="position: relative; height: 300px;">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Attendance Records -->
        <div class="card">
            <div class="card-header">
                <h5>Attendance Records - <?= date('F d, Y', strtotime($selectedDate)) ?></h5>
            </div>
            <div class="card-body">
                <?php if (empty($attendance)): ?>
                    <p class="text-muted">No attendance records for this date</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Employee Code</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Position</th>
                                    <th>Present Date</th>
                                    <th>Status</th>
                                    <th>Time In</th>
                                    <th>Time Out</th>
                                    <th>Method</th>
                                    <th>Overtime Hours</th>
                                    <th>QR Code</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance as $record): 
                                    // Derive per-record status for display
                                    $statusLabel = 'Present';
                                    $statusClass = 'success';
                                    
                                    if (!$record['time_in']) {
                                        $statusLabel = 'Absent';
                                        $statusClass = 'danger';
                                    } elseif ($record['time_in'] > $lateCutoffTime) {
                                        $statusLabel = 'Absent';
                                        $statusClass = 'danger';
                                    } elseif ($record['time_in'] > $presentEndTime) {
                                        $statusLabel = 'Late';
                                        $statusClass = 'warning';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div style="width: 40px; height: 40px; border-radius: 50%; background: #007bff; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                                <?= substr($record['first_name'], 0, 1) . substr($record['last_name'], 0, 1) ?>
                                            </div>
                                            <strong><?= htmlspecialchars($record['employee_code']) ?></strong>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) ?></td>
                                    <td><span class="badge bg-info"><?= $record['department'] ?></span></td>
                                    <td><?= htmlspecialchars($record['position']) ?></td>
                                    <td><?= date('M d, Y', strtotime($record['date'])) ?></td>
                                    <td><span class="badge bg-<?= $statusClass ?>"><?= $statusLabel ?></span></td>
                                    <td><?= $record['time_in'] ? date('h:i A', strtotime($record['time_in'])) : '-' ?></td>
                                    <td><?= $record['time_out'] ? date('h:i A', strtotime($record['time_out'])) : '-' ?></td>
                                    <td>
                                        <span class="badge bg-secondary"><?= $record['method'] ?></span>
                                    </td>
                                    <td>
                                        <?php if ($record['calculated_overtime'] > 0): ?>
                                            <span class="badge bg-warning text-dark"><?= round($record['calculated_overtime'], 2) ?> hrs</span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" onclick="viewQRCode('<?= htmlspecialchars($record['employee_code']) ?>', '<?= htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) ?>')">
                                            <i class="fas fa-qrcode me-1"></i>View
                                        </button>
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

    <!-- QR Code View Modal -->
    <div class="modal fade" id="qrViewModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-qrcode me-2"></i>Employee QR Code</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="qrCodeContainer" style="display:inline-block; padding: 20px; background: white; border-radius: 8px;"></div>
                    <div id="qrCodeInfo" class="mt-3">
                        <p><strong>Employee Code:</strong> <span id="qrCodeEmpCode"></span></p>
                        <p><strong>Name:</strong> <span id="qrCodeEmpName"></span></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success" onclick="downloadQRFromModal()">
                        <i class="fas fa-download me-2"></i>Download
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.js"></script>
    <script src="https://unpkg.com/html5-qrcode" defer></script>
    <script>
        // Initialize Attendance Chart
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('attendanceChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Present', 'Late', 'Absent'],
                        datasets: [{
                            label: 'Employee Count',
                            data: [<?= $presentCount ?>, <?= $lateCount ?>, <?= $absentCount ?>],
                            backgroundColor: [
                            'rgba(40, 167, 69, 0.8)',
                            'rgba(255, 193, 7, 0.8)',
                            'rgba(220, 53, 69, 0.8)'
                            ],
                            borderColor: [
                            'rgba(40, 167, 69, 1)',
                            'rgba(255, 193, 7, 1)',
                            'rgba(220, 53, 69, 1)'
                            ],
                            borderWidth: 2,
                            borderRadius: 5
                        }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        });

        let liveStream = null;
        let scanningActive = false;
        let captureInterval = null;
        let qrScanner = null;
        let qrScanActive = false;
        let modelsLoaded = false;
        let attendanceSubmitted = false;
        let lastEAR = null;
        let lastNosePosition = null;
        let livenessConfirmed = false;
        let blinkDetected = false;
        let movementDetected = false;
        let smileDetected = false;

        // Update employee photo preview
        function updateEmployeePhoto() {
            const empCode = document.getElementById('empSelect').value;
            
            if (!empCode) {
                document.getElementById('photoPreview').style.display = 'none';
                return;
            }
            
            fetch('get_employee_photo.php?code=' + encodeURIComponent(empCode))
                .then(response => response.json())
                .then(data => {
                    if (data.photo_path) {
                        document.getElementById('empPhoto').src = '../' + data.photo_path;
                        document.getElementById('photoPreview').style.display = 'block';
                    } else {
                        document.getElementById('photoPreview').style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Error fetching photo:', error);
                    document.getElementById('photoPreview').style.display = 'none';
                });
        }

        // Load face-api models from CDN
        async function loadFaceApiModels() {
            if (modelsLoaded) return true;
            
            const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model/';
            try {
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                    faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                    faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
                ]);
                modelsLoaded = true;
                return true;
            } catch (error) {
                console.error('Error loading face-api models:', error);
                return false;
            }
        }

        // Live Face Scanner with Automatic Recognition
        async function startFaceLiveScanner() {
            try {
                document.getElementById('scanLoading').style.display = 'block';
                document.getElementById('startScanBtn').style.display = 'none';
                
                // Load models first
                const modelsReady = await loadFaceApiModels();
                if (!modelsReady) {
                    throw new Error('Failed to load face recognition models');
                }
                
                liveStream = await navigator.mediaDevices.getUserMedia({ 
                    video: { width: 500, height: 375, facingMode: 'user' } 
                });
                
                const video = document.getElementById('liveVideo');
                video.srcObject = liveStream;
                video.style.display = 'block';
                video.play();
                
                document.getElementById('stopScanBtn').style.display = 'inline-block';
                document.getElementById('scanLoading').style.display = 'none';
                
                const resultDiv = document.getElementById('scanResult');
                resultDiv.className = 'alert alert-info';
                resultDiv.innerHTML = '<i class="fas fa-face-smile me-2"></i>Scanning for face... Position your face clearly in the frame.';
                resultDiv.style.display = 'block';
                
                scanningActive = true;
                livenessConfirmed = false;
                blinkDetected = false;
                movementDetected = false;
                smileDetected = false;
                lastEAR = null;
                lastNosePosition = null;
                
                // Capture and match face every 2 seconds
                captureInterval = setInterval(captureFaceForMatching, 2000);
                
            } catch (error) {
                document.getElementById('scanLoading').style.display = 'none';
                document.getElementById('startScanBtn').style.display = 'inline-block';
                const resultDiv = document.getElementById('scanResult');
                resultDiv.className = 'alert alert-danger';
                resultDiv.innerHTML = '<i class="fas fa-times-circle me-2"></i><strong>Camera Error:</strong><br>' + error.message + '<br><br><em>Please use Manual Entry tab to record attendance.</em>';
                resultDiv.style.display = 'block';
            }
        }

        async function captureFaceForMatching() {
            if (!scanningActive || attendanceSubmitted) return;
            
            try {
                const video = document.getElementById('liveVideo');
                
                const detections = await faceapi
                    .detectAllFaces(video, new faceapi.TinyFaceDetectorOptions())
                    .withFaceLandmarks()
                    .withFaceDescriptors();
                
                const resultDiv = document.getElementById('scanResult');
                
                if (!detections || detections.length === 0) {
                    resultDiv.className = 'alert alert-warning';
                    resultDiv.innerHTML = '<i class="fas fa-search me-2"></i>Scanning... No face detected. Please position your face in the frame.';
                    resultDiv.style.display = 'block';
                    return;
                }

                if (detections.length > 1) {
                    resultDiv.className = 'alert alert-danger';
                    resultDiv.innerHTML = '<i class="fas fa-user-slash me-2"></i>Multiple faces detected. Only one person should be in frame.';
                    resultDiv.style.display = 'block';
                    return;
                }
                
                const detection = detections[0];
                const descriptor = detection.descriptor;
                const landmarks = detection.landmarks;

                // Basic liveness: blink OR head movement OR smile
                const currentEAR = computeEyeAspectRatio(landmarks);
                const mouthOpenRatio = computeMouthOpenRatio(landmarks);
                const nose = landmarks.getNose();
                const currentNose = nose && nose.length ? nose[0] : null;

                if (currentEAR && lastEAR !== null && currentEAR < 0.18 && lastEAR > 0.22) {
                    blinkDetected = true;
                }
                lastEAR = currentEAR ?? lastEAR;

                if (currentNose && lastNosePosition) {
                    const dx = currentNose.x - lastNosePosition.x;
                    const dy = currentNose.y - lastNosePosition.y;
                    const movementMag = Math.sqrt(dx * dx + dy * dy);
                    if (movementMag > 5) {
                        movementDetected = true;
                    }
                }
                if (currentNose) {
                    lastNosePosition = currentNose;
                }

                if (mouthOpenRatio && mouthOpenRatio > 0.55) {
                    smileDetected = true;
                }

                livenessConfirmed = blinkDetected || movementDetected || smileDetected;

                if (!livenessConfirmed) {
                    resultDiv.className = 'alert alert-info';
                    resultDiv.innerHTML = '<i class="fas fa-eye me-2"></i>Liveness check: blink, smile, or move your head slightly.';
                    resultDiv.style.display = 'block';
                    return;
                }

                const descriptorArray = Array.from(descriptor);
                
                const formData = new FormData();
                formData.append('descriptor', JSON.stringify(descriptorArray));
                formData.append('face_count', '1');
                formData.append('liveness_passed', '1');
                
                fetch('match_face.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        resultDiv.className = 'alert alert-success';
                        resultDiv.innerHTML = '<i class="fas fa-check-circle me-2"></i><strong>Match Found!</strong><br>' +
                            'Employee: ' + data.name + '<br>' +
                            'Code: ' + data.employee_code + '<br>' +
                            'Confidence: ' + data.confidence + '%<br><br>' +
                            '<em>Recording attendance...</em>';
                        resultDiv.style.display = 'block';
                        
                        stopFaceLiveScanner();
                        scanningActive = false;
                        recordAttendanceForEmployee(data.employee_code, 'Face Recognition');
                    } else {
                        resultDiv.className = 'alert alert-warning';
                        resultDiv.innerHTML = '<i class="fas fa-search me-2"></i>Scanning...<br>' +
                            (data.bestMatch ? 'Best match: ' + data.bestMatch.name + ' (' + data.bestMatch.confidence + '%)' : 'No match under threshold yet');
                        resultDiv.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error matching face:', error);
                    resultDiv.className = 'alert alert-danger';
                    resultDiv.innerHTML = '<i class="fas fa-times-circle me-2"></i>Matching failed. Please try again.';
                    resultDiv.style.display = 'block';
                });
                
            } catch (error) {
                console.error('Error detecting face:', error);
            }
        }

        function euclideanDistance(p1, p2) {
            const dx = p1.x - p2.x;
            const dy = p1.y - p2.y;
            return Math.sqrt(dx * dx + dy * dy);
        }

        function eyeAspectRatio(eye) {
            if (!eye || eye.length < 6) return null;
            const A = euclideanDistance(eye[1], eye[5]);
            const B = euclideanDistance(eye[2], eye[4]);
            const C = euclideanDistance(eye[0], eye[3]);
            return (A + B) / (2.0 * C);
        }

        function computeEyeAspectRatio(landmarks) {
            if (!landmarks) return null;
            const left = landmarks.getLeftEye();
            const right = landmarks.getRightEye();
            const leftEar = eyeAspectRatio(left);
            const rightEar = eyeAspectRatio(right);
            if (leftEar === null || rightEar === null) return null;
            return (leftEar + rightEar) / 2;
        }

        function computeMouthOpenRatio(landmarks) {
            if (!landmarks) return null;
            const mouth = landmarks.getMouth();
            if (!mouth || mouth.length < 8) return null;
            const vertical = euclideanDistance(mouth[13], mouth[19]);
            const horizontal = euclideanDistance(mouth[12], mouth[16]);
            if (horizontal === 0) return null;
            return vertical / horizontal;
        }

        function recordAttendanceForEmployee(employeeCode, method = 'Face Recognition') {
            // Prevent duplicate submissions
            if (attendanceSubmitted) {
                return;
            }
            attendanceSubmitted = true;
            
            // Get current time from server instead of client
            fetch('get_server_time.php')
                .then(response => response.json())
                .then(data => {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="add_attendance" value="1">
                        <input type="hidden" name="employee_code" value="${employeeCode}">
                        <input type="hidden" name="date" value="${data.date}">
                        <input type="hidden" name="time_in" value="${data.time}">
                        <input type="hidden" name="method" value="${method}">
                        <input type="hidden" name="auto_scan" value="1">
                        <input type="hidden" name="overtime_hours" value="0">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                    document.body.removeChild(form);
                })
                .catch(error => {
                    console.error('Error getting server time:', error);
                    attendanceSubmitted = false;
                    alert('Error recording attendance. Please try again.');
                });
        }

        function stopFaceLiveScanner() {
            scanningActive = false;
            
            if (captureInterval) {
                clearInterval(captureInterval);
            }
            
            if (liveStream) {
                liveStream.getTracks().forEach(track => track.stop());
            }
            
            document.getElementById('liveVideo').style.display = 'none';
            document.getElementById('startScanBtn').style.display = 'inline-block';
            document.getElementById('stopScanBtn').style.display = 'none';
        }
        
        // Reset attendance submission flag when modal is closed
        document.addEventListener('DOMContentLoaded', function() {
            const addModal = document.getElementById('addModal');
            if (addModal) {
                addModal.addEventListener('hidden.bs.modal', function() {
                    attendanceSubmitted = false;
                    scanningActive = false;
                    qrScanActive = false;
                    stopFaceLiveScanner();
                    stopQrScanner();
                });
            }
            
            // Prevent double submission on manual entry form
            const manualForm = document.querySelector('#manualTab form');
            if (manualForm) {
                manualForm.addEventListener('submit', function(e) {
                    if (attendanceSubmitted) {
                        e.preventDefault();
                        return false;
                    }
                    attendanceSubmitted = true;
                    // Re-enable the flag after 2 seconds in case of error
                    setTimeout(() => {
                        attendanceSubmitted = false;
                    }, 2000);
                });
            }
        });

        // QR Scanner
        async function startQrScanner() {
            const placeholder = document.getElementById('qrPlaceholder');
            const readerEl = document.getElementById('qrReader');
            const resultDiv = document.getElementById('qrScanResult');
            const startBtn = document.getElementById('startQrBtn');
            const stopBtn = document.getElementById('stopQrBtn');

            if (!window.Html5Qrcode) {
                resultDiv.className = 'alert alert-danger';
                resultDiv.textContent = 'QR scanner library not loaded.';
                resultDiv.style.display = 'block';
                return;
            }

            try {
                resultDiv.style.display = 'none';
                placeholder.style.display = 'none';
                readerEl.style.display = 'block';
                startBtn.style.display = 'none';
                stopBtn.style.display = 'inline-block';

                qrScanner = new Html5Qrcode('qrReader');
                qrScanActive = true;
                await qrScanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 250, height: 250 } },
                    decodedText => {
                        if (!qrScanActive || attendanceSubmitted) return;
                        qrScanActive = false;
                        stopQrScanner();
                        resultDiv.className = 'alert alert-success';
                        resultDiv.innerHTML = '<i class="fas fa-check-circle me-2"></i>QR detected: ' + decodedText + '<br><em>Recording attendance...</em>';
                        resultDiv.style.display = 'block';
                        recordAttendanceForEmployee(decodedText.trim(), 'QR Code');
                    },
                    errorMessage => {
                        // Ignore continuous decode errors
                    }
                );
            } catch (err) {
                resultDiv.className = 'alert alert-danger';
                resultDiv.textContent = 'Could not start QR scanner: ' + err.message;
                resultDiv.style.display = 'block';
                placeholder.style.display = 'block';
                readerEl.style.display = 'none';
                startBtn.style.display = 'inline-block';
                stopBtn.style.display = 'none';
            }
        }

        function stopQrScanner() {
            qrScanActive = false;
            const readerEl = document.getElementById('qrReader');
            const placeholder = document.getElementById('qrPlaceholder');
            const startBtn = document.getElementById('startQrBtn');
            const stopBtn = document.getElementById('stopQrBtn');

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
    </script>
</body>
</html>
